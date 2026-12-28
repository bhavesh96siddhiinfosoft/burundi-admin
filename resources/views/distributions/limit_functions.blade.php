{{--
    How many customers a distribution takes, counted as the apps count it inside their registration transaction:
    the spots, never more than the fuel allocated serves (capacityLitres / quotaPerVisit), and an optional number
    per day (dailyCapacityLitres). A day is a day in Burundi (UTC+2) wherever the admin is.
--}}
<script>
    function positiveNumber(value) {
        var number = Number(value);
        return number > 0 ? number : 0;
    }

    // The visits this many litres serve, or null when the litres or the litres per visit are not set
    function fuelVisits(litres, quotaPerVisit) {
        litres = positiveNumber(litres);
        quotaPerVisit = positiveNumber(quotaPerVisit);
        return litres && quotaPerVisit ? Math.floor(litres / quotaPerVisit) : null;
    }

    // The spots the fuel allocated allows, or null when it can't be told
    function distributionFuelSpots(data) {
        return fuelVisits(data.capacityLitres, data.quotaPerVisit);
    }

    // The most registrations the distribution takes
    function distributionRegistrationLimit(data) {
        var totalSpots = Math.max(0, parseInt(data.totalSpots, 10) || 0);
        var fuelSpots = distributionFuelSpots(data);
        if (fuelSpots === null) {
            return totalSpots;
        }
        return totalSpots > 0 ? Math.min(totalSpots, fuelSpots) : fuelSpots;
    }

    // The most registrations per day, or null without a daily allocation
    function distributionDailyLimit(data) {
        return fuelVisits(data.dailyCapacityLitres, data.quotaPerVisit);
    }

    // yyyyMMdd in Burundi, the keys of registeredByDay
    function burundiDay(date) {
        return new Date((date || new Date()).getTime() + 2 * 60 * 60 * 1000).toISOString().slice(0, 10).replace(/-/g, '');
    }

    function distributionBookedToday(data) {
        return Math.max(0, parseInt((data.registeredByDay || {})[burundiDay()], 10) || 0);
    }

    function distributionSpotsLeft(data) {
        return Math.max(0, distributionRegistrationLimit(data) - (parseInt(data.registeredCount, 10) || 0));
    }

    // The registrations still possible today, or null without a daily allocation
    function distributionDailySpotsLeft(data) {
        var dailyLimit = distributionDailyLimit(data);
        return dailyLimit === null ? null : Math.max(0, dailyLimit - distributionBookedToday(data));
    }

    // Why this daily allocation can't be saved, or '' (0 = no daily limit)
    function dailyCapacityError(dailyCapacityLitres, capacityLitres, quotaPerVisit) {
        if (!(dailyCapacityLitres >= 0) || dailyCapacityLitres > capacityLitres) {
            return "{{ trans('lang.distribution_daily_capacity_error') }}";
        }
        // Less than one visit a day would let nobody book
        if (dailyCapacityLitres > 0 && dailyCapacityLitres < quotaPerVisit) {
            return "{{ trans('lang.distribution_daily_capacity_low_error') }}".replace(':quota', quotaPerVisit);
        }
        return '';
    }

    function fuelSpotsText(fuelSpots, quotaPerVisit) {
        return "{{ trans('lang.distribution_fuel_spots') }}".replace(':count', fuelSpots).replace(':quota', quotaPerVisit);
    }

    /**
     * Shows the spots the fuel allows under the Spots field, and fills Spots with them until the admin types another
     * number. fields: the selectors { capacity, quota, spots, help }; registered(): the customers already registered.
     * Returns a function to call after the page itself fills the fields.
     */
    function followFuelSpots(fields, registered) {
        var following = true;
        var fuelSpots = function () {
            return fuelVisits($(fields.capacity).val(), $(fields.quota).val());
        };
        var showHelp = function () {
            var spots = fuelSpots();
            $(fields.help).text(spots === null ? '' : fuelSpotsText(spots, Number($(fields.quota).val())));
        };
        var checkFollowing = function () {
            var value = $(fields.spots).val();
            following = value === '' || Number(value) === fuelSpots();
        };
        $(fields.capacity + ', ' + fields.quota).on('input', function () {
            var spots = fuelSpots();
            if (following && spots !== null) {
                $(fields.spots).val(Math.max(spots, registered()));
            }
            showHelp();
        });
        $(fields.spots).on('input', checkFollowing);
        return function () {
            checkFollowing();
            showHelp();
        };
    }
</script>
