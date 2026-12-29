{{--
    What can still be done for the customers booked at a closed distribution:
    - Reopen one the employee app completed because it found the station's stock empty (stock_empty) while fuel was
      left. The one exception to "no going back" of the status; a distribution the admin completed stays closed.
    - Put them back on the waiting list of the station and fuel, so that the next import (F7) registers them.
    Needs distributions.status_functions, distributions.limit_functions and distributions.waitlist_functions.
--}}
<script>
    // Bookings per transaction: each one takes up to 4 reads and 1 write
    var REOPEN_RUN_SIZE = 50;
    // Each customer put back on the waiting list takes up to 6 reads and 3 writes (a transaction holds at most 500)
    var WAITLIST_RETURN_RUN_SIZE = 40;

    // Sent in English, as the other booking texts, with the type the customer app uses for its waiting list
    var WAITLIST_RETURNED_TEXT = {
        type: 'booking_waiting',
        title: 'Back on the waiting list',
        body: '@station: the distribution ended before your turn. You are back on the waiting list and will be notified when you are registered for a distribution.'
    };

    function distributionCanReopen(data) {
        return data.status === 'completed' && data.completedReason === 'stock_empty';
    }

    // The distribution's counters after the given bookings are cancelled: their spots are free again, also for the day
    // each booking was made
    function cancelledBookingsUpdate(distribution, registrations, now) {
        var registeredByDay = Object.assign({}, distribution.registeredByDay || {});
        var cancelledPositions = (distribution.cancelledPositions || []).slice();
        registrations.forEach(function (registration) {
            if (cancelledPositions.indexOf(registration.position) === -1) {
                cancelledPositions.push(registration.position);
            }
            var registeredAt = registration.registeredAt;
            var day = registeredAt && registeredAt.toDate ? burundiDay(registeredAt.toDate()) : '';
            if (registeredByDay[day] > 0) {
                registeredByDay[day]--;
            }
        });
        return {
            registeredCount: Math.max(0, (parseInt(distribution.registeredCount, 10) || 0) - registrations.length),
            cancelledCount: (parseInt(distribution.cancelledCount, 10) || 0) + registrations.length,
            cancelledPositions: cancelledPositions,
            registeredByDay: registeredByDay,
            updatedAt: now
        };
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
                var cancelled = [];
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
                    cancelled.push(booking.registration);
                });
                if (cancelled.length > 0) {
                    transaction.update(distributionRef, cancelledBookingsUpdate(distribution, cancelled, now));
                }
                return keptHere;
            }));
        }
        return kept;
    }

    /**
     * Completed (stock empty) back to In progress. The bookings are checked while the distribution is still closed, so
     * a failure there leaves it closed and Reopen can run again. Once it is open the kept customers are told, and only
     * then the bookings are checked once more, for customers who booked elsewhere in between: on an open distribution
     * that check competes with the bookings and serves of the apps and can fail, and must not hold the notice back.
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
                completedReason: firebase.firestore.FieldValue.delete(),
                resumedNotifiedAt: firebase.firestore.FieldValue.delete()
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
            summary.kept = await notifyDistributionResumed(distributionId, distribution.stationName || '', summary.errors);
        } catch (error) {
            console.error(error);
            summary.errors.push(error.message);
        }
        try {
            await keepOrCancelBookings(distributionId);
        } catch (error) {
            console.error(error);
            summary.errors.push(error.message);
        }
        return summary;
    }

    // Reopened, but the customers were not told (the page was closed, or the sending failed)
    function distributionResumedNoticeMissing(data) {
        return data.status === 'in_progress' && !!data.reopenedAt && !data.resumedNotifiedAt;
    }

    // "Distribution resumed" to every customer still booked; resumedNotifiedAt records that it was sent. Returns how many
    async function notifyDistributionResumed(distributionId, stationName, errors) {
        var registrations = (await activeRegistrationsQuery(distributionId).get()).docs.map(function (doc) { return doc.data(); });
        await sendBookingNotifications(registrations, distributionId, BOOKING_PUSH_TEXTS.resumed, stationName, errors);
        await database.collection('distributions').doc(distributionId).update({
            resumedNotifiedAt: firebase.firestore.FieldValue.serverTimestamp()
        });
        return registrations.length;
    }

    // Has the customer booked somewhere else after this booking, and not cancelled it? Then they are served there, or were
    async function bookedAgainSince(registration) {
        var millis = function (timestamp) { return timestamp && timestamp.toMillis ? timestamp.toMillis() : 0; };
        var snapshot = await database.collection('booking_registrations').where('customerId', '==', registration.customerId).get();
        return snapshot.docs.some(function (doc) {
            var other = doc.data();
            return other.distributionId !== registration.distributionId && other.status !== 'cancelled' &&
                millis(other.registeredAt) > millis(registration.registeredAt);
        });
    }

    /**
     * One transaction: the given bookings of a closed distribution back on the waiting list. Skipped, and left as they
     * are: customers booked or waiting elsewhere, and customers whose vehicle now takes another fuel.
     * lastPosition: the highest position ever given on the list. Returns the registrations put back.
     */
    async function returnRunToWaitlist(distributionId, registrationIds, lastPosition) {
        var distributionRef = database.collection('distributions').doc(distributionId);
        return database.runTransaction(async function (transaction) {
            var distributionSnapshot = await transaction.get(distributionRef);
            if (!distributionSnapshot.exists) {
                throw new Error("{{ trans('lang.distribution_not_found') }}");
            }
            var distribution = distributionSnapshot.data();
            if (distributionCanCancel(distribution.status)) {
                throw new Error("{{ trans('lang.waitlist_return_open_error') }}");
            }
            var listId = waitlistId(distribution.ownerId, distribution.fuelTypeId);
            var listRef = database.collection('station_waitlists').doc(listId);
            var listSnapshot = await transaction.get(listRef);
            var list = listSnapshot.exists ? listSnapshot.data() : {};

            // Every read before the first write
            var bookings = await Promise.all(registrationIds.map(async function (id) {
                var registrationRef = database.collection('booking_registrations').doc(id);
                var registrationSnapshot = await transaction.get(registrationRef);
                if (!waitlistActiveRegistration(registrationSnapshot)) {
                    return null;
                }
                var registration = registrationSnapshot.data();
                var entryId = listId + '_' + registration.customerId;
                var customerRef = database.collection('booking_customers').doc(registration.customerId);
                var entryRef = database.collection('booking_waiting').doc(entryId);
                var snapshots = await Promise.all([
                    transaction.get(customerRef),
                    transaction.get(entryRef),
                    transaction.get(database.collection('users').doc(registration.customerId))
                ]);
                var customer = snapshots[0].exists ? snapshots[0].data() : {};
                var entry = snapshots[1].exists ? snapshots[1].data() : {};
                var user = snapshots[2].exists ? snapshots[2].data() : {};
                if (entry.status === 'waiting' || !user.fuelTypeId || user.fuelTypeId !== distribution.fuelTypeId) {
                    return null;
                }
                if (customer.activeRegistrationId && customer.activeRegistrationId !== id && waitlistActiveRegistration(
                    await transaction.get(database.collection('booking_registrations').doc(customer.activeRegistrationId)))) {
                    return null;
                }
                if (customer.activeWaitingId && customer.activeWaitingId !== entryId) {
                    var otherEntry = await transaction.get(database.collection('booking_waiting').doc(customer.activeWaitingId));
                    if (otherEntry.exists && otherEntry.data().status === 'waiting') {
                        return null;
                    }
                }
                return {
                    registration: registration, registrationRef: registrationRef, customerRef: customerRef, entryRef: entryRef,
                    // Registered here from the waiting list: the same place again
                    place: entry.status === 'moved' && entry.distributionId === distributionId ? entry : null,
                    user: user
                };
            }));
            bookings = bookings.filter(function (booking) { return booking; });
            if (!bookings.length) {
                return [];
            }

            var now = firebase.firestore.FieldValue.serverTimestamp();
            var position = Math.max(parseInt(list.positionCounter, 10) || 0, lastPosition);
            bookings.forEach(function (booking) {
                var registration = booking.registration;
                // As the customer app writes a waiting entry
                transaction.set(booking.entryRef, {
                    id: booking.entryRef.id,
                    listId: listId,
                    ownerId: distribution.ownerId,
                    cityId: distribution.cityId || '',
                    stationName: distribution.stationName || '',
                    stationAddress: distribution.stationAddress || '',
                    stationImage: distribution.stationImage || null,
                    fuelTypeId: distribution.fuelTypeId,
                    fuelTypeName: distribution.fuelTypeName || '',
                    customerId: registration.customerId,
                    customerName: registration.customerName || '',
                    vehicleNumber: booking.user.vehicleNumber || registration.vehicleNumber || '',
                    vehicleTypeId: booking.user.vehicleId || registration.vehicleTypeId || '',
                    fcmToken: registration.fcmToken || booking.user.fcmToken || '',
                    position: booking.place ? booking.place.position : ++position,
                    waitingSince: booking.place ? booking.place.waitingSince : now,
                    status: 'waiting',
                    cancelledAt: null,
                    movedAt: null,
                    distributionId: null,
                    registrationId: null
                });
                transaction.update(booking.registrationRef, { status: 'cancelled', cancelledAt: now, waitlistReturnedAt: now });
                transaction.set(booking.customerRef, {
                    customerId: registration.customerId,
                    activeDistributionId: null,
                    activeRegistrationId: null,
                    activeWaitingId: booking.entryRef.id,
                    updatedAt: now
                }, { merge: true });
            });
            transaction.set(listRef, {
                id: listId,
                ownerId: distribution.ownerId,
                cityId: distribution.cityId || '',
                stationName: distribution.stationName || '',
                fuelTypeId: distribution.fuelTypeId,
                fuelTypeName: distribution.fuelTypeName || '',
                positionCounter: position,
                waitingCount: (parseInt(list.waitingCount, 10) || 0) + bookings.length,
                updatedAt: now
            }, { merge: true });
            var returned = bookings.map(function (booking) { return booking.registration; });
            transaction.update(distributionRef, cancelledBookingsUpdate(distribution, returned, now));
            return returned;
        });
    }

    /**
     * Puts the customers still booked at a closed distribution back on the waiting list of its station and fuel:
     * registered from that list, they get their old place back; the others go to the end, by queue number.
     * Their bookings here end, so running it twice is harmless. Each one is notified.
     * Returns { returned, left, openDistributionId (the station's open one of this fuel with free spots, or null), errors }.
     */
    async function returnBookingsToWaitlist(distributionId) {
        var summary = { returned: 0, left: 0, openDistributionId: null, errors: [] };
        var snapshot = await database.collection('distributions').doc(distributionId).get();
        if (!snapshot.exists) {
            throw new Error("{{ trans('lang.distribution_not_found') }}");
        }
        var distribution = snapshot.data();
        if (distributionCanCancel(distribution.status)) {
            throw new Error("{{ trans('lang.waitlist_return_open_error') }}");
        }

        // Also of customers no longer waiting: some get their old place back, and the list's own counter can be behind
        var lastPosition = (await database.collection('booking_waiting')
            .where('listId', '==', waitlistId(distribution.ownerId, distribution.fuelTypeId)).get()).docs.reduce(function (last, doc) {
            return Math.max(last, parseInt(doc.data().position, 10) || 0);
        }, 0);
        var registrations = waitlistSort((await activeRegistrationsQuery(distributionId).get()).docs.map(function (doc) {
            return Object.assign({}, doc.data(), { id: doc.id });
        }));
        for (var i = 0; i < registrations.length; i += WAITLIST_RETURN_RUN_SIZE) {
            var run = registrations.slice(i, i + WAITLIST_RETURN_RUN_SIZE);
            var bookedAgain = await Promise.all(run.map(bookedAgainSince));
            var ids = run.filter(function (registration, index) { return !bookedAgain[index]; }).map(function (registration) { return registration.id; });
            var returned = ids.length ? await returnRunToWaitlist(distributionId, ids, lastPosition) : [];
            summary.returned += returned.length;
            summary.left += run.length - returned.length;
            // A failed notification never undoes a waiting place
            try {
                await sendBookingNotifications(returned, distributionId, WAITLIST_RETURNED_TEXT, distribution.stationName || '', summary.errors);
            } catch (error) {
                console.error(error);
                summary.errors.push(error.message);
            }
        }

        if (summary.returned > 0) {
            logFirebaseActivity('#' + distributionId + ' {{ trans("lang.distribution") }} : ' +
                "{{ trans('lang.waitlist_returned') }}".replace(':count', summary.returned));
            var open = (await database.collection('distributions').where('ownerId', '==', distribution.ownerId)
                .where('status', 'in', DISTRIBUTION_OPEN_STATUSES).get()).docs.filter(function (doc) {
                return doc.data().fuelTypeId === distribution.fuelTypeId && distributionSpotsLeft(doc.data()) > 0;
            })[0];
            summary.openDistributionId = open ? open.id : null;
        }
        return summary;
    }
</script>
