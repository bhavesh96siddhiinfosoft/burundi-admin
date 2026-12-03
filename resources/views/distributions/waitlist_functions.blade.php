{{--
    Waiting lists (F7): customers waiting at a station for one fuel (booking_waiting, counters in station_waitlists)
    are registered into the station's new distribution of that fuel, in waiting order, within its spots.
    The customer app runs the same import as a fallback, so everything is checked again inside the transaction and
    an entry already moved is skipped: running it twice is harmless.
    Needs distributions.status_functions.
--}}
<script>
    // Entries per transaction: each one takes 3 writes and up to 6 reads (a transaction holds at most 500)
    var WAITLIST_RUN_SIZE = 50;

    // Sent in English, as the other booking texts; the same texts as the customer app's own import
    var WAITLIST_REGISTERED_TEXT = {
        type: 'booking_registered',
        title: 'Distribution scheduled',
        body: '@station: a distribution is scheduled for your fuel. You are registered from the waiting list. Your position: #@position'
    };

    function waitlistId(ownerId, fuelTypeId) {
        return ownerId + '_' + fuelTypeId;
    }

    // The customers still waiting on one list, in waiting order
    function waitlistEntriesQuery(listId) {
        return database.collection('booking_waiting').where('listId', '==', listId).where('status', '==', 'waiting');
    }

    function waitlistSort(entries) {
        return entries.sort(function (a, b) {
            return (parseInt(a.position, 10) || 0) - (parseInt(b.position, 10) || 0);
        });
    }

    async function waitlistEntries(listId) {
        var snapshot = await waitlistEntriesQuery(listId).get();
        return waitlistSort(snapshot.docs.map(function (doc) {
            return Object.assign({}, doc.data(), { id: doc.id });
        }));
    }

    function waitlistActiveRegistration(snapshot) {
        return !!snapshot && snapshot.exists && BOOKING_ACTIVE_STATUSES.indexOf(snapshot.data().status) !== -1;
    }

    /**
     * One transaction of the import for the given waiting entries. Returns
     *   registered: [{ customerId, fcmToken, position }], moved: entries taken off the waiting list,
     *   cancelled: entries closed because the customer's fuel is no longer this one,
     *   left: ids that keep their waiting place (another vehicle category, booked elsewhere),
     *   stopped: 'closed' | 'isbooking' | 'full' | null.
     */
    async function importWaitingRun(distributionId, entryIds) {
        var distributionRef = database.collection('distributions').doc(distributionId);
        return database.runTransaction(async function (transaction) {
            var result = { registered: [], moved: 0, cancelled: 0, left: [], stopped: null, stationName: '' };
            var distributionSnapshot = await transaction.get(distributionRef);
            if (!distributionSnapshot.exists) {
                throw new Error("{{ trans('lang.distribution_not_found') }}");
            }
            var distribution = distributionSnapshot.data();
            result.stationName = distribution.stationName || '';
            if (!distributionCanCancel(distribution.status)) {
                result.stopped = 'closed';
                return result;
            }
            // Where IsBooking is off nobody is registered; waiting places stay
            var ownerSnapshot = await transaction.get(database.collection('users').doc(distribution.ownerId));
            if (!ownerSnapshot.exists || ownerSnapshot.data().IsBooking !== true) {
                result.stopped = 'isbooking';
                return result;
            }

            var listRef = database.collection('station_waitlists').doc(waitlistId(distribution.ownerId, distribution.fuelTypeId));
            var listSnapshot = await transaction.get(listRef);

            // Every read before the first write
            var loaded = await Promise.all(entryIds.map(async function (entryId) {
                var entryRef = database.collection('booking_waiting').doc(entryId);
                var entrySnapshot = await transaction.get(entryRef);
                if (!entrySnapshot.exists || entrySnapshot.data().status !== 'waiting') {
                    return null;
                }
                var entry = entrySnapshot.data();
                var customerRef = database.collection('booking_customers').doc(entry.customerId);
                var registrationRef = database.collection('booking_registrations').doc(distributionId + '_' + entry.customerId);
                var snapshots = await Promise.all([
                    transaction.get(customerRef),
                    transaction.get(registrationRef),
                    transaction.get(database.collection('users').doc(entry.customerId))
                ]);
                var customer = snapshots[0].exists ? snapshots[0].data() : {};

                // Booked at another open distribution meanwhile?
                var bookedElsewhere = false;
                if (customer.activeDistributionId && customer.activeDistributionId !== distributionId) {
                    var others = await Promise.all([
                        transaction.get(database.collection('distributions').doc(customer.activeDistributionId)),
                        transaction.get(database.collection('booking_registrations')
                            .doc(customer.activeRegistrationId || (customer.activeDistributionId + '_' + entry.customerId)))
                    ]);
                    bookedElsewhere = others[0].exists && distributionCanCancel(others[0].data().status) && waitlistActiveRegistration(others[1]);
                }
                return {
                    id: entryId, position: entry.position, data: entry, entryRef: entryRef, customerRef: customerRef,
                    registrationRef: registrationRef, registration: snapshots[1], bookedElsewhere: bookedElsewhere,
                    activeWaitingId: customer.activeWaitingId || null,
                    fuelTypeId: snapshots[2].exists ? (snapshots[2].data().fuelTypeId || '') : ''
                };
            }));
            var entries = waitlistSort(loaded.filter(function (entry) { return entry; }));

            var now = firebase.firestore.FieldValue.serverTimestamp();
            var positionCounter = parseInt(distribution.positionCounter, 10) || 0;
            var registeredCount = parseInt(distribution.registeredCount, 10) || 0;
            var totalSpots = parseInt(distribution.totalSpots, 10) || 0;
            var queue = Object.assign({}, distribution.queue || {});

            for (var i = 0; i < entries.length; i++) {
                var entry = entries[i];
                var customerId = entry.data.customerId;
                if (registeredCount >= totalSpots) {
                    result.stopped = 'full';
                    break;
                }
                if (distribution.vehicleTypeId && entry.data.vehicleTypeId !== distribution.vehicleTypeId) {
                    result.left.push(entry.id);
                    continue;
                }
                if (entry.bookedElsewhere) {
                    result.left.push(entry.id);
                    continue;
                }
                // The vehicle's fuel changed since the customer joined: the pump would refuse this booking
                if (!entry.fuelTypeId || entry.fuelTypeId !== distribution.fuelTypeId) {
                    transaction.update(entry.entryRef, { status: 'cancelled', cancelledAt: now });
                    if (entry.activeWaitingId === entry.id) {
                        transaction.set(entry.customerRef, { customerId: customerId, activeWaitingId: null, updatedAt: now }, { merge: true });
                    }
                    result.cancelled++;
                    continue;
                }
                var moved = {
                    status: 'moved',
                    movedAt: now,
                    distributionId: distributionId,
                    registrationId: entry.registrationRef.id
                };
                // Already registered here by hand: only the waiting place goes
                if (waitlistActiveRegistration(entry.registration)) {
                    transaction.update(entry.entryRef, moved);
                    transaction.set(entry.customerRef, { customerId: customerId, activeWaitingId: null, updatedAt: now }, { merge: true });
                    result.moved++;
                    continue;
                }
                // A serve here is the customer's history: never written over
                if (entry.registration.exists && entry.registration.data().status === 'served') {
                    result.left.push(entry.id);
                    continue;
                }

                positionCounter++;
                registeredCount++;
                queue[String(positionCounter)] = customerId;
                // B1.2, as the customer app writes it (the vehicle category is the distribution's)
                transaction.set(entry.registrationRef, {
                    id: entry.registrationRef.id,
                    distributionId: distributionId,
                    ownerId: distribution.ownerId,
                    customerId: customerId,
                    customerName: entry.data.customerName || '',
                    vehicleNumber: entry.data.vehicleNumber || '',
                    vehicleTypeId: distribution.vehicleTypeId || null,
                    vehicleTypeName: distribution.vehicleTypeName || null,
                    fuelTypeId: distribution.fuelTypeId,
                    fuelTypeName: distribution.fuelTypeName || '',
                    stationName: distribution.stationName || '',
                    stationAddress: distribution.stationAddress || '',
                    stationImage: distribution.stationImage || null,
                    position: positionCounter,
                    status: 'registered',
                    registeredAt: now,
                    cancelledAt: null,
                    servedAt: null,
                    turnNotifiedAt: null,
                    litresServed: null,
                    fuelTransactionId: null,
                    servedBy: null,
                    qrNonce: null,
                    qrNonceAt: null,
                    fcmToken: entry.data.fcmToken || ''
                });
                transaction.update(entry.entryRef, moved);
                transaction.set(entry.customerRef, {
                    customerId: customerId,
                    activeDistributionId: distributionId,
                    activeRegistrationId: entry.registrationRef.id,
                    activeWaitingId: null,
                    updatedAt: now
                }, { merge: true });
                result.moved++;
                result.registered.push({ customerId: customerId, fcmToken: entry.data.fcmToken || '', position: positionCounter });
            }

            if (result.moved > 0) {
                transaction.update(distributionRef, {
                    positionCounter: positionCounter,
                    registeredCount: registeredCount,
                    queue: queue,
                    waitlistImportedAt: now,
                    updatedAt: now
                });
            }
            // Every entry taken off the list, moved or cancelled
            if (result.moved + result.cancelled > 0 && listSnapshot.exists) {
                transaction.update(listRef, {
                    waitingCount: Math.max(0, (parseInt(listSnapshot.data().waitingCount, 10) || 0) - result.moved - result.cancelled),
                    updatedAt: now
                });
            }
            return result;
        });
    }

    // The notification and push of each registered customer, 10 customers at a time (each has its own position)
    async function notifyWaitlistRegistered(distributionId, registered, stationName, errors) {
        for (var i = 0; i < registered.length; i += 10) {
            await Promise.all(registered.slice(i, i + 10).map(function (registration) {
                return sendBookingNotifications([registration], distributionId, {
                    type: WAITLIST_REGISTERED_TEXT.type,
                    title: WAITLIST_REGISTERED_TEXT.title,
                    body: WAITLIST_REGISTERED_TEXT.body.replace('@position', registration.position)
                }, stationName, errors).catch(function (error) {
                    console.error(error);
                    errors.push(error.message);
                });
            }));
        }
    }

    /**
     * Imports the waiting list of the distribution's station and fuel, run after run while waiting customers and spots
     * remain. Notifications run after each transaction: a failed push never undoes a registration.
     * Returns { registered, cancelled, waiting (still on the list), stopped, errors }.
     */
    async function importWaitingList(distributionId) {
        var summary = { registered: 0, cancelled: 0, waiting: 0, stopped: null, errors: [] };
        var snapshot = await database.collection('distributions').doc(distributionId).get();
        if (!snapshot.exists) {
            throw new Error("{{ trans('lang.distribution_not_found') }}");
        }
        var listId = waitlistId(snapshot.data().ownerId, snapshot.data().fuelTypeId);
        var seen = {};

        while (true) {
            var waiting = (await waitlistEntries(listId)).filter(function (entry) { return !seen[entry.id]; }).slice(0, WAITLIST_RUN_SIZE);
            if (!waiting.length) {
                break;
            }
            var run = await importWaitingRun(distributionId, waiting.map(function (entry) { return entry.id; }));
            waiting.forEach(function (entry) { seen[entry.id] = true; });
            summary.registered += run.registered.length;
            summary.cancelled += run.cancelled;
            await notifyWaitlistRegistered(distributionId, run.registered, run.stationName, summary.errors);
            if (run.stopped) {
                summary.stopped = run.stopped;
                break;
            }
        }

        summary.waiting = (await waitlistEntries(listId)).length;
        if (summary.registered > 0) {
            logFirebaseActivity('#' + distributionId + ' {{ trans("lang.distribution") }} : ' +
                "{{ trans('lang.waitlist_registered') }}".replace(':count', summary.registered));
        }
        return summary;
    }

    // Text shown to the admin after an import ('' when nobody was waiting)
    function waitlistSummaryText(summary) {
        var parts = [];
        if (summary.registered > 0) {
            parts.push("{{ trans('lang.waitlist_registered') }}".replace(':count', summary.registered));
        }
        if (summary.cancelled > 0) {
            parts.push("{{ trans('lang.waitlist_cancelled_fuel') }}".replace(':count', summary.cancelled));
        }
        if (summary.waiting > 0) {
            parts.push("{{ trans('lang.waitlist_still_waiting') }}".replace(':count', summary.waiting) + ' ' +
                (summary.stopped === 'isbooking' ? "{{ trans('lang.waitlist_reason_isbooking') }}"
                    : summary.stopped === 'full' ? "{{ trans('lang.waitlist_reason_full') }}" : "{{ trans('lang.waitlist_reason_other') }}"));
        }
        return parts.join(' ');
    }
</script>
