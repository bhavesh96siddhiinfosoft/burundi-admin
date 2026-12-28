{{--
    Waiting lists (F7): customers waiting at a station for one fuel (booking_waiting, counters in station_waitlists)
    are registered into the station's new distribution of that fuel, in waiting order, within its spots and its daily
    limit, with numbers from the station's one sequence (station_queues).
    The customer app runs the same import as a fallback, so everything is checked again inside the transaction and
    an entry already moved is skipped: running it twice is harmless.
    Needs distributions.status_functions and distributions.limit_functions.
--}}
<script>
    // Entries per transaction: each one takes 3 writes and up to 6 reads (a transaction holds at most 500)
    var WAITLIST_RUN_SIZE = 50;
    // Tries of one run when the server refuses its numbers, as many as the customer app
    var WAITLIST_RUN_TRIES = 5;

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

    // The highest queue number a distribution holds or has handed out
    function highestPosition(data) {
        return Object.keys(data.queue || {}).concat(data.servedPositions || [], data.cancelledPositions || [])
            .reduce(function (highest, position) {
                return Math.max(highest, parseInt(position, 10) || 0);
            }, parseInt(data.positionCounter, 10) || 0);
    }

    /**
     * One queue number per vehicle at each station: all the open distributions of a station take their numbers from
     * one sequence, station_queues/{ownerId}. The customer app follows the same steps in its registration transaction.
     * openIds: the station's open distributions, read before the transaction. Reads only; the caller writes the counter.
     * Returns { ref, next: the next free number, distributionIds: the open distributions holding numbers }.
     */
    async function stationSequence(transaction, distributionId, distribution, openIds) {
        var ref = database.collection('station_queues').doc(distribution.ownerId);
        var snapshot = await transaction.get(ref);
        var counter = snapshot.exists ? snapshot.data() : {};
        var counterIds = counter.distributionIds || [];
        var otherIds = counterIds.concat(openIds).filter(function (id, index, ids) {
            return id && id !== distributionId && ids.indexOf(id) === index;
        });
        var others = await Promise.all(otherIds.map(function (id) {
            return transaction.get(database.collection('distributions').doc(id));
        }));

        var holding = [{ id: distributionId, highest: highestPosition(distribution) }];
        others.forEach(function (other) {
            if (other.exists && distributionCanCancel(other.data().status)) {
                holding.push({ id: other.id, highest: highestPosition(other.data()) });
            }
        });
        var inUse = Math.max.apply(null, holding.map(function (item) { return item.highest; }));
        var next = 1;
        if (inUse > 0) {
            // The counter counts only while one of its distributions is still open: otherwise its sequence is finished
            var sameSequence = holding.some(function (item) { return counterIds.indexOf(item.id) !== -1; });
            next = (sameSequence ? Math.max(parseInt(counter.lastPosition, 10) || 0, inUse) : inUse) + 1;
        }
        return {
            ref: ref,
            next: next,
            distributionIds: holding.filter(function (item) {
                return item.id === distributionId || item.highest > 0;
            }).map(function (item) { return item.id; })
        };
    }

    function waitlistActiveRegistration(snapshot) {
        return !!snapshot && snapshot.exists && BOOKING_ACTIVE_STATUSES.indexOf(snapshot.data().status) !== -1;
    }

    /**
     * One transaction of the import for the given waiting entries. Returns
     *   registered: [{ customerId, fcmToken, position }], moved: entries taken off the waiting list,
     *   cancelled: entries closed because the customer's fuel is no longer this one,
     *   left: ids that keep their waiting place (another vehicle category, booked elsewhere),
     *   stopped: 'closed' | 'isbooking' | 'full' | 'daily' | null.
     */
    async function importWaitingRun(distributionId, ownerId, entryIds) {
        var distributionRef = database.collection('distributions').doc(distributionId);
        var openIds = (await database.collection('distributions').where('ownerId', '==', ownerId)
            .where('status', 'in', DISTRIBUTION_OPEN_STATUSES).get()).docs.map(function (doc) { return doc.id; });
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

            var sequence = await stationSequence(transaction, distributionId, distribution, openIds);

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
            var nextPosition = sequence.next;
            var spotsLeft = distributionSpotsLeft(distribution);
            var dailySpotsLeft = distributionDailySpotsLeft(distribution);
            var queue = Object.assign({}, distribution.queue || {});

            for (var i = 0; i < entries.length; i++) {
                var entry = entries[i];
                var customerId = entry.data.customerId;
                if (result.registered.length >= spotsLeft) {
                    result.stopped = 'full';
                    break;
                }
                if (dailySpotsLeft !== null && result.registered.length >= dailySpotsLeft) {
                    result.stopped = 'daily';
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

                var position = nextPosition++;
                queue[String(position)] = customerId;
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
                    position: position,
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
                result.registered.push({ customerId: customerId, fcmToken: entry.data.fcmToken || '', position: position });
            }

            if (result.moved > 0) {
                var update = { waitlistImportedAt: now, updatedAt: now };
                if (result.registered.length > 0) {
                    var day = burundiDay();
                    var registeredByDay = Object.assign({}, distribution.registeredByDay || {});
                    registeredByDay[day] = distributionBookedToday(distribution) + result.registered.length;
                    // positionCounter: the last number this distribution handed out, not the number of bookings
                    update.positionCounter = nextPosition - 1;
                    update.registeredCount = (parseInt(distribution.registeredCount, 10) || 0) + result.registered.length;
                    update.registeredByDay = registeredByDay;
                    update.queue = queue;
                    transaction.set(sequence.ref, {
                        ownerId: distribution.ownerId,
                        lastPosition: nextPosition - 1,
                        distributionIds: sequence.distributionIds,
                        updatedAt: now
                    });
                }
                transaction.update(distributionRef, update);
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

    // The Firestore rules refuse a queue number given to someone else meanwhile (permission-denied). Nothing of the run
    // is saved then: it reads the numbers again and takes the next free ones
    async function importWaitingRunRetrying(distributionId, ownerId, entryIds) {
        for (var attempt = 1; ; attempt++) {
            try {
                return await importWaitingRun(distributionId, ownerId, entryIds);
            } catch (error) {
                if (error.code !== 'permission-denied' || attempt >= WAITLIST_RUN_TRIES) {
                    throw error;
                }
            }
        }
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
     * (today's too, with a daily limit) remain. Notifications run after each transaction: a failed push never undoes a registration.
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
            var run = await importWaitingRunRetrying(distributionId, snapshot.data().ownerId, waiting.map(function (entry) { return entry.id; }));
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
                    : summary.stopped === 'full' ? "{{ trans('lang.waitlist_reason_full') }}"
                        : summary.stopped === 'daily' ? "{{ trans('lang.waitlist_reason_daily') }}" : "{{ trans('lang.waitlist_reason_other') }}"));
        }
        return parts.join(' ');
    }
</script>
