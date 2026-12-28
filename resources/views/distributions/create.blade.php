@extends('layouts.app')

@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.distribution_create') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('distributions') }}">{{ trans('lang.distributions') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.distribution_create') }}</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="card pb-4">
            <div class="card-body p-2">
                <div class="alert alert-danger error_top d-none" role="alert"></div>

                <div class="row restaurant_payout_create">
                    <div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{ trans('lang.distribution') }}</legend>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.station_name') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <select id="dist_station" class="form-control">
                                        <option value="">{{ trans('lang.distribution_select_station') }}</option>
                                    </select>
                                    <div class="form-text text-muted">{{ trans('lang.distribution_station_help') }}</div>
                                    <div class="form-text text-warning d-none" id="dist_location_warning">
                                        <i class="fa fa-exclamation-triangle"></i> {{ trans('lang.distribution_station_no_location') }}
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.fuel_type') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <select id="dist_fuel" class="form-control">
                                        <option value="">{{ trans('lang.distribution_select_fuel') }}</option>
                                    </select>
                                    <div class="form-text text-muted" id="dist_fuel_stock">{{ trans('lang.distribution_fuel_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.vehicle_type') }}</label>
                                <div class="col-7">
                                    <select id="dist_vehicle_type" class="form-control">
                                        <option value="">{{ trans('lang.distribution_all_vehicles') }}</option>
                                    </select>
                                    <div class="form-text text-muted">{{ trans('lang.distribution_vehicle_type_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.distribution_quota_per_visit') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <input type="number" min="0" step="any" id="dist_quota_per_visit" class="form-control">
                                    <div class="form-text text-muted">{{ trans('lang.distribution_quota_per_visit_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.distribution_capacity') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <input type="number" min="0" step="any" id="dist_capacity_litres" class="form-control">
                                    <div class="form-text text-muted">{{ trans('lang.distribution_capacity_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.distribution_daily_capacity') }}</label>
                                <div class="col-7">
                                    <input type="number" min="0" step="any" id="dist_daily_capacity" class="form-control">
                                    <div class="form-text text-muted">{{ trans('lang.distribution_daily_capacity_help') }}</div>
                                </div>
                            </div>

                            <div class="form-group row width-100">
                                <label class="col-3 control-label">{{ trans('lang.distribution_total_spots') }}<span class="required-field"></span></label>
                                <div class="col-7">
                                    <input type="number" min="1" step="1" id="dist_total_spots" class="form-control">
                                    <div class="form-text text-info" id="dist_fuel_spots"></div>
                                    <div class="form-text text-muted">{{ trans('lang.distribution_total_spots_help') }}</div>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="form-group col-12 text-center btm-btn">
                    <button type="button" class="btn btn-primary create_distribution_btn"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                    <a href="{{ route('distributions') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.cancel') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('distributions.status_functions')
@include('distributions.limit_functions')
@include('distributions.waitlist_functions')
@include('owners.location_functions')
<script>
    var database = firebase.firestore();
    var owners = {};
    var vehicleTypes = {};
    var fuelTypeNames = {};
    var saving = false;

    // The status of each station's open distribution by fuel: one open distribution per station and fuel, so petrol
    // and diesel can be open at the same time
    var openStatuses = {};

    // The station's open distribution of this fuel, read again just before saving (another admin may have made one)
    async function stationOpenDistribution(ownerId, fuelTypeId) {
        var snapshot = await database.collection('distributions').where('ownerId', '==', ownerId).get();
        var open = snapshot.docs.map(function (doc) { return doc.data(); }).find(function (data) {
            return data.fuelTypeId === fuelTypeId && DISTRIBUTION_OPEN_STATUSES.indexOf(data.status || 'scheduled') !== -1;
        });
        return open || null;
    }

    function openStatus(ownerId, fuelTypeId) {
        return (openStatuses[ownerId] && openStatuses[ownerId][fuelTypeId]) || null;
    }

    $(document).ready(async function () {
        $('#dist_station').on('change', renderStationFuels);
        $('#dist_fuel').on('change', renderFuelStock);
        $('.create_distribution_btn').on('click', createDistribution);
        followFuelSpots({ capacity: '#dist_capacity_litres', quota: '#dist_quota_per_visit', spots: '#dist_total_spots', help: '#dist_fuel_spots' },
            function () { return 0; });

        jQuery("#overlay").show();
        try {
            var results = await Promise.all([
                database.collection('users').where('role', '==', 'owner').get(),
                database.collection('vehicle_type').where('enable', '==', true).get(),
                database.collection('fuel_type').get(),
                database.collection('distributions').where('status', 'in', DISTRIBUTION_OPEN_STATUSES).get()
            ]);

            results[3].forEach(function (doc) {
                var data = doc.data();
                if (data.ownerId && data.fuelTypeId) {
                    openStatuses[data.ownerId] = openStatuses[data.ownerId] || {};
                    openStatuses[data.ownerId][data.fuelTypeId] = data.status;
                }
            });

            var stationIds = [];
            results[0].forEach(function (doc) {
                var owner = doc.data();
                if (owner.isDeletedAccount === true) {
                    return;
                }
                owners[doc.id] = owner;
                stationIds.push(doc.id);
            });
            // Why a station can't be chosen: not approved, IsBooking off (customers would not see it), or an open
            // distribution for every one of its fuels
            var blockedReasons = function (id) {
                var reasons = [];
                var fuels = stationFuels(id);
                if (owners[id].documentApproved !== true) {
                    reasons.push("{{ trans('lang.distribution_station_not_approved') }}");
                }
                if (owners[id].IsBooking !== true) {
                    reasons.push("{{ trans('lang.distribution_station_isbooking_off') }}");
                }
                if (fuels.length && fuels.every(function (fuel) { return openStatus(id, fuel.fuelTypeId); })) {
                    reasons.push("{{ trans('lang.distribution_station_all_open') }}");
                }
                return reasons;
            };
            // The stations that can be chosen first, then the others, each by name
            stationIds.sort(function (a, b) {
                return (blockedReasons(a).length ? 1 : 0) - (blockedReasons(b).length ? 1 : 0) ||
                    String(owners[a].fuelStationName || '').trim().localeCompare(String(owners[b].fuelStationName || '').trim());
            });
            var stationHtml = '<option value="">{{ trans("lang.distribution_select_station") }}</option>';
            stationIds.forEach(function (id) {
                var name = owners[id].fuelStationName || owners[id].fullName || id;
                var reasons = blockedReasons(id);
                if (reasons.length) {
                    stationHtml += '<option value="' + escapeHtml(id) + '" disabled>' + escapeHtml(name + ' (' + reasons.join(', ') + ')') + '</option>';
                } else {
                    stationHtml += '<option value="' + escapeHtml(id) + '">' + escapeHtml(name) + '</option>';
                }
            });
            // Hundreds of stations: searchable, as the other long selects of the panel
            $('#dist_station').html(stationHtml).select2({ width: '100%' });

            var vehicleHtml = '<option value="">{{ trans("lang.distribution_all_vehicles") }}</option>';
            results[1].forEach(function (doc) {
                vehicleTypes[doc.id] = doc.data().name || '';
                vehicleHtml += '<option value="' + escapeHtml(doc.id) + '">' + escapeHtml(doc.data().name || '') + '</option>';
            });
            $('#dist_vehicle_type').html(vehicleHtml);

            results[2].forEach(function (doc) {
                fuelTypeNames[doc.id] = doc.data().name || '';
            });

            // Opened from "Fuel Distribution Required!" on the Distributions list: that station is already chosen
            var requestedStation = new URLSearchParams(window.location.search).get('station');
            if (requestedStation && owners[requestedStation] && !blockedReasons(requestedStation).length) {
                $('#dist_station').val(requestedStation).trigger('change');
            }
        } catch (error) {
            console.error(error);
            showError(error.message);
        }
        jQuery("#overlay").hide();
    });

    function stationFuels(ownerId) {
        var owner = owners[ownerId];
        return owner && Array.isArray(owner.fuel) ? owner.fuel.filter(function (fuel) { return fuel && fuel.fuelTypeId; }) : [];
    }

    // The fuel is one of the station's fuels (users/{ownerId}.fuel) without an open distribution
    function renderStationFuels() {
        var ownerId = $('#dist_station').val();
        var html = '<option value="">{{ trans("lang.distribution_select_fuel") }}</option>';
        stationFuels(ownerId).forEach(function (fuel) {
            var name = fuel.name || fuelTypeNames[fuel.fuelTypeId] || '';
            var status = openStatus(ownerId, fuel.fuelTypeId);
            if (status) {
                html += '<option value="' + escapeHtml(fuel.fuelTypeId) + '" disabled>' + escapeHtml(name + ' (' +
                    "{{ trans('lang.distribution_station_has_open') }}".replace(':status', distributionStatusLabel(status)) + ')') + '</option>';
            } else {
                html += '<option value="' + escapeHtml(fuel.fuelTypeId) + '">' + escapeHtml(name) + '</option>';
            }
        });
        $('#dist_fuel').html(html);
        $('#dist_location_warning').toggleClass('d-none', !owners[ownerId] || hasLocation(owners[ownerId]));
        renderFuelStock();
    }

    function renderFuelStock() {
        var fuelTypeId = $('#dist_fuel').val();
        var fuel = stationFuels($('#dist_station').val()).find(function (item) { return item.fuelTypeId === fuelTypeId; });
        $('#dist_fuel_stock').text(fuel
            ? "{{ trans('lang.distribution_fuel_stock') }}".replace(':stock', fuel.availableFuelQuota || 0).replace(':capacity', fuel.fuelCapacity || 0)
            : "{{ trans('lang.distribution_fuel_help') }}");
    }

    function readNumber(selector) {
        var value = $(selector).val().trim();
        return value === '' ? NaN : Number(value);
    }

    async function createDistribution() {
        if (saving) {
            return;
        }
        hideError();

        var ownerId = $('#dist_station').val();
        var owner = owners[ownerId];
        var fuelTypeId = $('#dist_fuel').val();
        var fuel = stationFuels(ownerId).find(function (item) { return item.fuelTypeId === fuelTypeId; });
        var vehicleTypeId = $('#dist_vehicle_type').val();
        var totalSpots = readNumber('#dist_total_spots');
        var quotaPerVisit = readNumber('#dist_quota_per_visit');
        var capacityLitres = readNumber('#dist_capacity_litres');
        // Empty = no daily limit
        var dailyCapacityLitres = $('#dist_daily_capacity').val().trim() === '' ? 0 : readNumber('#dist_daily_capacity');

        if (!owner) {
            return showError("{{ trans('lang.distribution_station_required') }}");
        }
        if (!fuel) {
            return showError("{{ trans('lang.distribution_fuel_required') }}");
        }
        if (!owner.cityId) {
            return showError("{{ trans('lang.distribution_station_city_error') }}");
        }
        if (!(quotaPerVisit > 0)) {
            return showError("{{ trans('lang.distribution_quota_per_visit_error') }}");
        }
        if (!(capacityLitres > 0)) {
            return showError("{{ trans('lang.distribution_capacity_error') }}");
        }
        var dailyError = dailyCapacityError(dailyCapacityLitres, capacityLitres, quotaPerVisit);
        if (dailyError) {
            return showError(dailyError);
        }
        if (!Number.isInteger(totalSpots) || totalSpots < 1) {
            return showError("{{ trans('lang.distribution_total_spots_error') }}");
        }
        var fuelSpots = fuelVisits(capacityLitres, quotaPerVisit);
        if (totalSpots > fuelSpots) {
            return showError(fuelSpotsText(fuelSpots, quotaPerVisit));
        }

        saving = true;
        jQuery("#overlay").show();
        try {
            // IsBooking may have been switched off since the page loaded: customers only see stations with it on
            var ownerSnapshot = await database.collection('users').doc(ownerId).get();
            if (!ownerSnapshot.exists || ownerSnapshot.data().IsBooking !== true) {
                jQuery("#overlay").hide();
                saving = false;
                return showError("{{ trans('lang.distribution_station_isbooking_error') }}"
                    .replace(':station', function () { return owner.fuelStationName || owner.fullName || ''; }));
            }

            if (ownerSnapshot.data().documentApproved !== true) {
                jQuery("#overlay").hide();
                saving = false;
                return showError("{{ trans('lang.distribution_station_not_approved_error') }}"
                    .replace(':station', function () { return owner.fuelStationName || owner.fullName || ''; }));
            }

            // A new distribution only once the station's last one of this fuel is completed or cancelled
            var openDistribution = await stationOpenDistribution(ownerId, fuelTypeId);
            if (openDistribution) {
                jQuery("#overlay").hide();
                saving = false;
                return showError("{{ trans('lang.distribution_station_open_error') }}"
                    .replace(':station', function () { return owner.fuelStationName || owner.fullName || ''; })
                    .replace(':fuel', function () { return fuel.name || fuelTypeNames[fuelTypeId] || ''; })
                    .replace(':status', distributionStatusLabel(openDistribution.status || 'scheduled')));
            }

            var citySnapshot = await database.collection('cities').doc(owner.cityId).get();
            var city = citySnapshot.exists ? citySnapshot.data() : {};
            var distributionRef = database.collection('distributions').doc();
            var now = firebase.firestore.FieldValue.serverTimestamp();

            // B1.1, as the owner app wrote it: station fields copied from the owner and the city, counters at 0.
            // A distribution made in the panel belongs to no fuel request, so fuelRequestId is not written.
            await distributionRef.set({
                id: distributionRef.id,
                ownerId: ownerId,
                stationName: owner.fuelStationName || owner.fullName || '',
                stationAddress: owner.fuelStationAddress || '',
                stationImage: (owner.fuelStationImage && owner.fuelStationImage.url) || null,
                stationPhone: owner.stationPhone || null,
                openingHours: owner.openingHours || null,
                services: Array.isArray(owner.stationServices) ? owner.stationServices : [],
                stateId: owner.stateId || city.state_id || null,
                cityId: owner.cityId,
                cityName: city.name || '',
                fuelTypeId: fuelTypeId,
                fuelTypeName: fuel.name || fuelTypeNames[fuelTypeId] || '',
                vehicleTypeId: vehicleTypeId || null,
                vehicleTypeName: vehicleTypeId ? (vehicleTypes[vehicleTypeId] || null) : null,
                totalSpots: totalSpots,
                capacityLitres: capacityLitres,
                dailyCapacityLitres: dailyCapacityLitres,
                quotaPerVisit: quotaPerVisit,
                status: 'scheduled',
                positionCounter: 0,
                registeredCount: 0,
                servedCount: 0,
                cancelledCount: 0,
                expiredCount: 0,
                registeredByDay: {},
                servedLitres: 0,
                servedPositions: [],
                cancelledPositions: [],
                queue: {},
                avgRatePerHour: null,
                publishedAt: now,
                publishedBy: DISTRIBUTION_ADMIN_ID,
                statusUpdatedAt: now,
                updatedAt: now,
                distributionStartedAt: null,
                completedAt: null
            });
            logFirebaseActivity('#' + distributionRef.id + ' {{ trans("lang.distribution") }} : {{ trans("lang.created") }}');

            // F7: the customers waiting at this station for this fuel are registered before anyone else. The distribution
            // is already saved: a failed import is reported on its page, where it can be run again.
            var message = { success: "{{ trans('lang.distribution_created_saved') }}", error: '' };
            try {
                var summary = await importWaitingList(distributionRef.id);
                message.success += ' ' + waitlistSummaryText(summary);
                if (summary.errors.length) {
                    message.error = "{{ trans('lang.waitlist_notify_errors') }} " + summary.errors.join(', ');
                }
            } catch (error) {
                console.error(error);
                message.error = "{{ trans('lang.waitlist_import_failed') }} " + error.message;
            }
            try {
                sessionStorage.setItem('distribution_message_' + distributionRef.id, JSON.stringify(message));
            } catch (error) {
                console.error(error);
            }
            window.location.href = '{{ route("distributions.view", ":id") }}'.replace(':id', encodeURIComponent(distributionRef.id));
        } catch (error) {
            console.error(error);
            jQuery("#overlay").hide();
            saving = false;
            showError(error.message);
        }
    }

    function showError(message) {
        $('.error_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(message) + '</p>');
        window.scrollTo(0, 0);
    }

    function hideError() {
        $('.error_top').addClass('d-none');
    }
</script>
@endsection
