{{--
    Reopens a distribution the employee app completed because it found the station's stock empty (stock_empty) while
    fuel was left. The one exception to "no going back" of the status; a distribution the admin completed stays closed.
    Needs distributions.status_functions and distributions.limit_functions.
--}}
<script>
    // Bookings per transaction: each one takes up to 4 reads and 1 write
    var REOPEN_RUN_SIZE = 50;

    function distributionCanReopen(data) {
        return data.status === 'completed' && data.completedReason === 'stock_empty';
    }

    /**
     * The active bookings of the distribution, checked one by one: a customer who has an active booking at another open
     * distribution keeps that one and loses this one, every other customer is pointed back at this one.
     * Running it twice is harmless. Returns the registrations that are kept.
     */
    async function keepOrCancelBookings(distributionId) {
        var distributionRef = database.collection('distributions').doc(distributionId);
        var ids = (await activeRegistrationsQuery(distributionId).get()).docs.map(function (doc) { return doc.id; });
        var kept = [];
        for (var i = 0; i < ids.length; i += REOPEN_RUN_SIZE) {
            var run = ids.slice(i, i + REOPEN_RUN_SIZE);
            kept = kept.concat(await database.runTransaction(async function (transaction) {
                var distributionSnapshot = await transaction.get(distributionRef);
                if (!distributionSnapshot.exists) {
                    throw new Error("{{ trans('lang.distribution_not_found') }}");
                }
                var distribution = distributionSnapshot.data();

                // Every read before the first write
                var bookings = await Promise.all(run.map(async function (id) {
                    var registrationRef = database.collection('booking_registrations').doc(id);
                    var registrationSnapshot = await transaction.get(registrationRef);
                    if (!registrationSnapshot.exists || BOOKING_ACTIVE_STATUSES.indexOf(registrationSnapshot.data().status) === -1) {
                        return null;
                    }
                    var registration = registrationSnapshot.data();
                    var customerRef = database.collection('booking_customers').doc(registration.customerId);
                    var customerSnapshot = await transaction.get(customerRef);
                    var customer = customerSnapshot.exists ? customerSnapshot.data() : {};
                    var bookedElsewhere = false;
                    if (customer.activeDistributionId && customer.activeDistributionId !== distributionId) {
                        var other = await Promise.all([
                            transaction.get(database.collection('distributions').doc(customer.activeDistributionId)),
                            transaction.get(database.collection('booking_registrations')
                                .doc(customer.activeRegistrationId || (customer.activeDistributionId + '_' + registration.customerId)))
                        ]);
                        bookedElsewhere = other[0].exists && distributionCanCancel(other[0].data().status) &&
                            other[1].exists && BOOKING_ACTIVE_STATUSES.indexOf(other[1].data().status) !== -1;
                    }
                    return {
                        id: id, registration: registration, registrationRef: registrationRef, customerRef: customerRef,
                        bookedElsewhere: bookedElsewhere,
                        pointsHere: customer.activeDistributionId === distributionId && customer.activeRegistrationId === id
                    };
                }));

                var now = firebase.firestore.FieldValue.serverTimestamp();
                var registeredByDay = Object.assign({}, distribution.registeredByDay || {});
                var cancelledPositions = (distribution.cancelledPositions || []).slice();
                var cancelled = 0;
                var keptHere = [];
                bookings.forEach(function (booking) {
                    if (!booking) {
                        return;
                    }
                    if (!booking.bookedElsewhere) {
                        if (!booking.pointsHere) {
                            transaction.set(booking.customerRef, {
                                customerId: booking.registration.customerId,
                                activeDistributionId: distributionId,
                                activeRegistrationId: booking.id,
                                updatedAt: now
                            }, { merge: true });
                        }
                        keptHere.push(booking.registration);
                        return;
                    }
                    transaction.update(booking.registrationRef, { status: 'cancelled', cancelledAt: now });
                    cancelled++;
                    if (cancelledPositions.indexOf(booking.registration.position) === -1) {
                        cancelledPositions.push(booking.registration.position);
                    }
                    // The spot is free again for the day the booking was made
                    var registeredAt = booking.registration.registeredAt;
                    var day = registeredAt && registeredAt.toDate ? burundiDay(registeredAt.toDate()) : '';
                    if (registeredByDay[day] > 0) {
                        registeredByDay[day]--;
                    }
                });
                if (cancelled > 0) {
                    transaction.update(distributionRef, {
                        registeredCount: Math.max(0, (parseInt(distribution.registeredCount, 10) || 0) - cancelled),
                        cancelledCount: (parseInt(distribution.cancelledCount, 10) || 0) + cancelled,
                        cancelledPositions: cancelledPositions,
                        registeredByDay: registeredByDay,
                        updatedAt: now
                    });
                }
                return keptHere;
            }));
        }
        return kept;
    }

    /**
     * Completed (stock empty) back to In progress. The bookings are checked while the distribution is still closed, so
     * a failure there leaves it closed and Reopen can run again; they are checked once more after it is open, for
     * customers who booked elsewhere in between. Then the kept customers are told.
     * Returns { kept, errors }; throws when the distribution can't be reopened.
     */
    async function reopenDistribution(distributionId) {
        var distributionRef = database.collection('distributions').doc(distributionId);
        var notReopenable = "{{ trans('lang.distribution_reopen_error') }}";
        var snapshot = await distributionRef.get();
        if (!snapshot.exists || !distributionCanReopen(snapshot.data())) {
            throw new Error(notReopenable);
        }
        var distribution = snapshot.data();

        // One open distribution per station and fuel: a newer one may have been made since
        var open = await database.collection('distributions').where('ownerId', '==', distribution.ownerId)
            .where('status', 'in', DISTRIBUTION_OPEN_STATUSES).get();
        if (open.docs.some(function (doc) { return doc.data().fuelTypeId === distribution.fuelTypeId; })) {
            throw new Error("{{ trans('lang.distribution_reopen_open_error') }}"
                .replace(':fuel', function () { return distribution.fuelTypeName || ''; }));
        }

        await keepOrCancelBookings(distributionId);
        await database.runTransaction(async function (transaction) {
            var current = await transaction.get(distributionRef);
            if (!current.exists || !distributionCanReopen(current.data())) {
                throw new Error(notReopenable);
            }
            var data = current.data();
            var now = firebase.firestore.FieldValue.serverTimestamp();
            var update = {
                status: 'in_progress',
                statusUpdatedAt: now,
                updatedAt: now,
                statusUpdatedBy: DISTRIBUTION_ADMIN_ID,
                reopenedAt: now,
                reopenedBy: DISTRIBUTION_ADMIN_ID,
                completedAt: firebase.firestore.FieldValue.delete(),
                completedReason: firebase.firestore.FieldValue.delete()
            };
            // The time it was closed doesn't count for the booking validity: with the old start, every booking of a
            // distribution started more than bookingExpiryHours ago would lapse as soon as it is reopened
            if (data.distributionStartedAt && data.distributionStartedAt.toMillis && data.completedAt && data.completedAt.toMillis) {
                var closedFor = Math.max(0, Date.now() - data.completedAt.toMillis());
                update.distributionStartedAt = firebase.firestore.Timestamp.fromDate(new Date(data.distributionStartedAt.toMillis() + closedFor));
            }
            transaction.update(distributionRef, update);
        });
        logFirebaseActivity('#' + distributionId + ' {{ trans("lang.distribution") }} : {{ trans("lang.distribution_reopen") }}');

        var summary = { kept: 0, errors: [] };
        try {
            var kept = await keepOrCancelBookings(distributionId);
            summary.kept = kept.length;
            await sendBookingNotifications(kept, distributionId, BOOKING_PUSH_TEXTS.resumed, distribution.stationName || '', summary.errors);
        } catch (error) {
            console.error(error);
            summary.errors.push(error.message);
        }
        return summary;
    }
</script>
