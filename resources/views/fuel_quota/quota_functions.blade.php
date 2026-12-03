{{--
    Admin fuel quota (settings/fuelQuota) helpers, shared by its Create (add) and Edit pages.
    The employee app lowers one fuel's available quota at every fill, so a save changes only the fuels the admin
    changed, from the live values and inside a transaction.
--}}
<script>
    var QUOTA_FUELS = ['petrol', 'diesel', 'other'];

    // Adds litres to a stored quota without losing decimals (24885541.82449997 + 1000)
    function quotaSum(stored, added) {
        return Number(((parseFloat(stored) || 0) + (parseFloat(added) || 0)).toFixed(8));
    }

    // Keep each value's type: the panel and the apps store text
    function quotaSameType(original, value) {
        return typeof original === 'number' ? Number(value) : String(value);
    }

    // The fuels whose total differs from the one the page loaded
    function quotaChangedFuels(loaded, entered) {
        return QUOTA_FUELS.filter(function (fuel) {
            return String(entered[fuel]) !== String(loaded[fuel]);
        });
    }

    /**
     * Changes the given fuels of settings/fuelQuota in one transaction, with the fuel_reset_transaction history row.
     * change(live) returns { total, available } for one fuel; newAdded(fuel) is what the history shows as added.
     * Throws when the total of one of these fuels changed since the page loaded.
     */
    async function saveFuelQuota(fuels, loaded, type, change, newAdded) {
        var quotaRef = database.collection('settings').doc('fuelQuota');
        var historyRef = database.collection('fuel_reset_transaction').doc();
        await database.runTransaction(async function (transaction) {
            var snapshot = await transaction.get(quotaRef);
            var quota = snapshot.exists ? snapshot.data() : {};
            var update = {};
            var history = { date: firebase.firestore.FieldValue.serverTimestamp(), type: type };
            QUOTA_FUELS.forEach(function (fuel) {
                var live = quota[fuel] || { name: fuel, total: '', available: '' };
                var values = { total: live.total, available: live.available };
                if (fuels.indexOf(fuel) !== -1) {
                    if (String(live.total) !== String(loaded[fuel])) {
                        throw new Error("{{ trans('lang.fuel_quota_changed_error') }}".replace(':fuel', fuel));
                    }
                    var changed = change(fuel, live);
                    values = { total: quotaSameType(live.total, changed.total), available: quotaSameType(live.available, changed.available) };
                    update[fuel + '.name'] = fuel;
                    update[fuel + '.total'] = values.total;
                    update[fuel + '.available'] = values.available;
                }
                history[fuel] = { newAdded: fuels.indexOf(fuel) !== -1 ? newAdded(fuel) : '', total: values.total, available: values.available };
            });
            transaction.update(quotaRef, update);
            transaction.set(historyRef, history);
        });
    }

    function showQuotaError(message) {
        jQuery("#overlay").hide();
        $(".error_top").show();
        $(".error_top").html("");
        $(".error_top").append($('<p></p>').text(message));
        window.scrollTo(0, 0);
    }
</script>
