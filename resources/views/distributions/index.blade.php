@extends('layouts.app')

@section('content')
<style>
    /* Distributions still Scheduled, each with Set to In progress; stations that need one, each with Create */
    #scheduled_list li,
    #required_list li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 0;
        border-top: 1px solid rgba(0, 0, 0, .08);
    }
    #required_list {
        max-height: 260px;
        overflow-y: auto;
    }
</style>
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.distributions') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.distributions') }}</li>
            </ol>
        </div>
        <div class="col-12 text-right">
            <a href="{{ route('distributions.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> {{ trans('lang.distribution_create') }}</a>
        </div>
    </div>

    <div class="container-fluid">
        <div class="card pb-4">
            <div class="card-body">
                <div class="alert alert-danger error_top d-none" role="alert"></div>
                <div class="alert alert-success success_top d-none" role="alert"></div>

                <!-- Stations with IsBooking on and no open distribution, as on the Owners list -->
                <div class="alert alert-danger d-none" id="required_alert" role="alert">
                    <div class="font-weight-bold"><i class="fa fa-exclamation-triangle"></i> {{ trans('lang.fuel_distribution_required') }}</div>
                    <div class="mb-2">{{ trans('lang.distribution_required_text') }}</div>
                    <ul class="list-unstyled mb-0" id="required_list"></ul>
                </div>

                <!-- Distributions still Scheduled (for example just created in the owner app) -->
                <div class="alert alert-info d-none" id="scheduled_alert" role="alert">
                    <div class="font-weight-bold"><i class="fa fa-check-circle"></i> {{ trans('lang.distribution_created_title') }}</div>
                    <div class="mb-2">{!! trans('lang.distribution_created_text') !!}</div>
                    <ul class="list-unstyled mb-0" id="scheduled_list"></ul>
                </div>

                <div class="row mb-3">
                    <div class="col-md-3">
                        <select id="dist_filter_station" class="form-control">
                            <option value="">{{ trans('lang.all_stations') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="dist_filter_city" class="form-control">
                            <option value="">{{ trans('lang.all_cities') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="dist_filter_status" class="form-control">
                            <option value="">{{ trans('lang.all_status') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="dist_filter_fuel" class="form-control">
                            <option value="">{{ trans('lang.all_fuel_types') }}</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered" id="distribution_table">
                        <thead>
                            <tr>
                                <th>{{ trans('lang.station_name') }}</th>
                                <th>{{ trans('lang.fuel_type') }}</th>
                                <th>{{ trans('lang.status') }}</th>
                                <th>{{ trans('lang.distribution_registered_spots') }}</th>
                                <th>{{ trans('lang.distribution_served') }}</th>
                                <th>{{ trans('lang.distribution_quota_per_visit') }}</th>
                                <th>{{ trans('lang.distribution_capacity') }}</th>
                                <th>{{ trans('lang.distribution_published_at') }}</th>
                                <th>{{ trans('lang.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="distribution_list"></tbody>
                    </table>
                </div>
                <div class="text-center d-none" id="distribution_more">
                    <button type="button" class="btn btn-default" id="distribution_more_btn">{{ trans('lang.distribution_show_more') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('distributions.status_functions')
@include('distributions.limit_functions')
<script>
    var database = firebase.firestore();
    var distributionsRef = database.collection('distributions');

    $(document).ready(function () {
        loadDistributionFilters();
        loadDistributions();
        loadRequiredStations();
        loadScheduledDistributions();
        $(document).on('click', '.distribution-start', function () {
            startDistribution($(this).attr('data-id'));
        });

        $('#dist_filter_station, #dist_filter_city, #dist_filter_status, #dist_filter_fuel').on('change', function () {
            loadDistributions();
        });
        $('#distribution_more_btn').on('click', function () {
            loadDistributions(true);
        });
        $(document).on('click', '.distribution-delete', function () {
            deleteDistributionRow($(this).attr('data-id'));
        });
    });

    function loadDistributionFilters() {
        var statusHtml = '<option value="">{{ trans("lang.all_status") }}</option>';
        DISTRIBUTION_STATUS_ORDER.concat(['cancelled']).forEach(function (status) {
            statusHtml += '<option value="' + status + '">' + escapeHtml(distributionStatusLabel(status)) + '</option>';
        });
        $('#dist_filter_status').html(statusHtml);

        database.collection('users').where('role', '==', 'owner').get().then(function (snapshot) {
            var owners = snapshot.docs.map(function (doc) { return doc.data(); });
            owners.sort(function (a, b) {
                return (a.fuelStationName || '').localeCompare(b.fuelStationName || '');
            });
            var html = '<option value="">{{ trans("lang.all_stations") }}</option>';
            owners.forEach(function (owner) {
                html += '<option value="' + escapeHtml(owner.id) + '">' + escapeHtml(owner.fuelStationName || owner.fullName || owner.id) + '</option>';
            });
            $('#dist_filter_station').html(html);
        });

        database.collection('cities').where('enable', '==', true).where('isDeleted', '==', false).get().then(function (snapshot) {
            var cities = snapshot.docs.map(function (doc) { return doc.data(); });
            cities.sort(function (a, b) {
                return (a.name || '').localeCompare(b.name || '');
            });
            var html = '<option value="">{{ trans("lang.all_cities") }}</option>';
            cities.forEach(function (city) {
                html += '<option value="' + escapeHtml(city.id) + '">' + escapeHtml(city.name) + '</option>';
            });
            $('#dist_filter_city').html(html);
        });

        database.collection('fuel_type').get().then(function (snapshot) {
            var html = '<option value="">{{ trans("lang.all_fuel_types") }}</option>';
            snapshot.forEach(function (doc) {
                html += '<option value="' + escapeHtml(doc.id) + '">' + escapeHtml(doc.data().name || '') + '</option>';
            });
            $('#dist_filter_fuel').html(html);
        });
    }

    var distributionLoadSequence = 0;

    // Stations with IsBooking on (Owners list), by id: the customer app shows only these, so an open distribution
    // at any other station is not visible to customers. Read once per page load.
    var bookingStationsPromise = null;
    function loadBookingStations() {
        if (!bookingStationsPromise) {
            bookingStationsPromise = database.collection('users').where('IsBooking', '==', true).get().then(function (snapshot) {
                var stations = {};
                snapshot.forEach(function (doc) {
                    stations[doc.id] = doc.data();
                });
                return stations;
            }).catch(function (error) {
                console.error(error);
                return null;
            });
        }
        return bookingStationsPromise;
    }

    function hiddenFromCustomersHtml(data, bookingStations) {
        if (!bookingStations || !distributionCanCancel(data.status) || bookingStations[data.ownerId]) {
            return '';
        }
        return '<span class="badge badge-warning distribution-hidden"><i class="fa fa-eye-slash"></i> {{ trans("lang.distribution_hidden_isbooking_off") }}</span>';
    }

    // Without a filter the newest ones, a page at a time (Show more); with filters every match. Each distribution
    // holds its whole queue, so the list never reads all of them at once.
    var DISTRIBUTION_PAGE_SIZE = 50;
    var lastListed = null;

    async function loadDistributions(more) {
        var loadSequence = ++distributionLoadSequence;
        jQuery("#overlay").show();
        $('.error_top').addClass('d-none');

        var stationId = $('#dist_filter_station').val();
        var cityId = $('#dist_filter_city').val();
        var status = $('#dist_filter_status').val();
        var fuelTypeId = $('#dist_filter_fuel').val();

        try {
            // Equality filters only: no composite index needed
            var query = distributionsRef;
            [['ownerId', stationId], ['cityId', cityId], ['status', status], ['fuelTypeId', fuelTypeId]].forEach(function (filter) {
                if (filter[1]) {
                    query = query.where(filter[0], '==', filter[1]);
                }
            });
            var paged = query === distributionsRef;
            if (paged) {
                query = query.orderBy('publishedAt', 'desc');
                if (more && lastListed) {
                    query = query.startAfter(lastListed);
                }
                query = query.limit(DISTRIBUTION_PAGE_SIZE);
            }
            var loaded = await Promise.all([query.get(), loadBookingStations()]);
            var snapshot = loaded[0];
            var bookingStations = loaded[1];

            var distributions = snapshot.docs.map(function (doc) {
                var data = doc.data();
                data.id = data.id || doc.id;
                return data;
            });

            // Newest first
            distributions.sort(function (a, b) {
                var aTime = a.publishedAt && a.publishedAt.toMillis ? a.publishedAt.toMillis() : 0;
                var bTime = b.publishedAt && b.publishedAt.toMillis ? b.publishedAt.toMillis() : 0;
                return bTime - aTime;
            });

            // A newer filter change is already loading
            if (loadSequence !== distributionLoadSequence) {
                return;
            }

            var html = '';
            distributions.forEach(function (data) {
                var viewRoute = '{{ route("distributions.view", ":id") }}'.replace(':id', encodeURIComponent(data.id));
                // Delete only once the distribution is closed (completed or cancelled)
                var deleteHtml = distributionCanCancel(data.status) ? '' :
                    ' <a href="javascript:void(0)" class="distribution-delete text-danger" data-id="' + escapeHtml(data.id) + '" title="{{ trans("lang.delete") }}"><i class="fa fa-trash"></i></a>';

                html += '<tr>' +
                    '<td><a href="' + viewRoute + '">' + escapeHtml(data.stationName || '') + '</a>' +
                    (data.cityName ? '<br><small class="text-muted">' + escapeHtml(data.cityName) + '</small>' : '') +
                    (hiddenFromCustomersHtml(data, bookingStations) ? '<br>' + hiddenFromCustomersHtml(data, bookingStations) : '') + '</td>' +
                    '<td>' + escapeHtml(data.fuelTypeName || '') + '</td>' +
                    '<td>' + distributionStatusBadge(data.status) + '</td>' +
                    '<td>' + escapeHtml(data.registeredCount || 0) + ' / ' + escapeHtml(distributionRegistrationLimit(data)) + '</td>' +
                    '<td>' + escapeHtml(data.servedCount || 0) + '</td>' +
                    '<td>' + escapeHtml(data.quotaPerVisit || 0) + ' {{ trans("lang.liter") }}</td>' +
                    '<td>' + escapeHtml(data.capacityLitres || 0) + ' {{ trans("lang.liter") }}</td>' +
                    '<td>' + escapeHtml(formatFirestoreDate(data.publishedAt)) + '</td>' +
                    '<td class="action-btn"><a href="' + viewRoute + '" title="{{ trans("lang.view") }}"><i class="fa fa-eye"></i></a>' + deleteHtml + '</td>' +
                    '</tr>';
            });

            if (more && paged) {
                $('#distribution_list').append(html);
            } else {
                $('#distribution_list').html(html || '<tr><td colspan="9" class="text-center">{{ trans("lang.no_distributions_found") }}</td></tr>');
            }
            lastListed = snapshot.docs[snapshot.docs.length - 1] || lastListed;
            $('#distribution_more').toggleClass('d-none', !paged || snapshot.docs.length < DISTRIBUTION_PAGE_SIZE);
        } catch (error) {
            console.error(error);
            $('.error_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(error.message) + '</p>');
        }

        jQuery("#overlay").hide();
    }

    /**
     * "Fuel Distribution Required!": every station with IsBooking on and no open distribution (the Owners list shows
     * them with the same label), by name, each with Create distribution for that station. A station not approved yet
     * can't get one, so it shows "not approved" instead. Hidden when there is none. Not affected by the filters.
     */
    async function loadRequiredStations() {
        try {
            var loaded = await Promise.all([
                loadBookingStations(),
                database.collection('distributions').where('status', 'in', DISTRIBUTION_OPEN_STATUSES).get(),
                database.collection('cities').get()
            ]);
            var bookingStations = loaded[0] || {};
            var openStations = {};
            loaded[1].forEach(function (doc) {
                openStations[doc.data().ownerId] = true;
            });
            var cityNames = {};
            loaded[2].forEach(function (doc) {
                cityNames[doc.id] = doc.data().name || '';
            });

            var stations = Object.keys(bookingStations).map(function (id) {
                return Object.assign({}, bookingStations[id], { id: id });
            }).filter(function (station) {
                return station.isDeletedAccount !== true && !openStations[station.id];
            });
            var nameOf = function (station) {
                return String(station.fuelStationName || station.fullName || station.id).trim();
            };
            stations.sort(function (a, b) {
                return nameOf(a).localeCompare(nameOf(b));
            });

            var createRoute = '{{ route("distributions.create") }}';
            $('#required_list').html(stations.map(function (station) {
                var action = station.documentApproved === true
                    ? '<a href="' + createRoute + '?station=' + encodeURIComponent(station.id) + '" class="btn btn-sm btn-primary ml-2">' +
                        '<i class="fa fa-plus"></i> {{ trans("lang.distribution_create") }}</a>'
                    : '<span class="badge badge-secondary ml-2">{{ trans("lang.distribution_station_not_approved") }}</span>';
                var cityName = cityNames[station.cityId] || '';
                return '<li><span><strong>' + escapeHtml(nameOf(station)) + '</strong>' +
                    (cityName ? ' &middot; ' + escapeHtml(cityName) : '') + '</span>' + action + '</li>';
            }).join(''));
            $('#required_alert').toggleClass('d-none', stations.length === 0);
            return stations;
        } catch (error) {
            console.error(error);
            return [];
        }
    }

    /**
     * "Distribution Created!": every distribution still Scheduled (for example one the owner app just created),
     * newest first, each with Set to In progress. Hidden when there is none. Not affected by the filters.
     */
    async function loadScheduledDistributions() {
        try {
            var loaded = await Promise.all([distributionsRef.where('status', '==', 'scheduled').get(), loadBookingStations()]);
            var snapshot = loaded[0];
            var bookingStations = loaded[1];
            var scheduled = snapshot.docs.map(function (doc) {
                var data = doc.data();
                data.id = data.id || doc.id;
                return data;
            });
            scheduled.sort(function (a, b) {
                var aTime = a.publishedAt && a.publishedAt.toMillis ? a.publishedAt.toMillis() : 0;
                var bTime = b.publishedAt && b.publishedAt.toMillis ? b.publishedAt.toMillis() : 0;
                return bTime - aTime;
            });

            $('#scheduled_list').html(scheduled.map(function (data) {
                var viewRoute = '{{ route("distributions.view", ":id") }}'.replace(':id', encodeURIComponent(data.id));
                return '<li><span><a href="' + viewRoute + '"><strong>' + escapeHtml(data.stationName || '') + '</strong></a> &middot; ' +
                    escapeHtml(data.fuelTypeName || '') + ' &middot; ' +
                    escapeHtml((data.registeredCount || 0) + ' / ' + distributionRegistrationLimit(data)) + ' {{ trans("lang.distribution_registered_short") }}' +
                    (data.publishedAt ? ' &middot; <small>' + escapeHtml(formatFirestoreDate(data.publishedAt)) + '</small>' : '') +
                    (hiddenFromCustomersHtml(data, bookingStations) ? ' ' + hiddenFromCustomersHtml(data, bookingStations) : '') + '</span>' +
                    '<button type="button" class="btn btn-sm btn-success ml-2 distribution-start" data-id="' + escapeHtml(data.id) + '">' +
                    '<i class="fa fa-play"></i> {{ trans("lang.distribution_start_btn") }}</button></li>';
            }).join(''));
            $('#scheduled_alert').toggleClass('d-none', scheduled.length === 0);
            return scheduled;
        } catch (error) {
            console.error(error);
            return [];
        }
    }

    // Scheduled straight to In progress, after a confirm; customers are notified as for the normal step (F3, F4)
    var startRunning = false;
    async function startDistribution(distributionId) {
        if (startRunning || !confirm("{{ trans('lang.distribution_start_confirm') }}")) {
            return;
        }
        startRunning = true;
        $('.error_top, .success_top').addClass('d-none');
        jQuery("#overlay").show();
        try {
            var summary = await changeDistributionStatus(distributionId, 'in_progress', { startFromScheduled: true });
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(
                "{{ trans('lang.distribution_status_updated') }}".replace(':status', distributionStatusLabel('in_progress')) + ' ' + distributionSummaryText(summary)) + '</p>');
            if (summary.errors.length) {
                $('.error_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml("{{ trans('lang.distribution_notify_errors') }} " + summary.errors.join(', ')) + '</p>');
            }
        } catch (error) {
            console.error(error);
            $('.error_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(error.message) + '</p>');
        }
        startRunning = false;
        await loadScheduledDistributions();
        loadDistributions();
    }

    async function deleteDistributionRow(distributionId) {
        jQuery("#overlay").show();
        try {
            var question = await distributionDeleteConfirmText(distributionId);
            jQuery("#overlay").hide();
            if (!confirm(question)) {
                return;
            }
            jQuery("#overlay").show();
            await deleteDistribution(distributionId);
        } catch (error) {
            console.error(error);
            jQuery("#overlay").hide();
            alert(error.message);
            return;
        }
        loadDistributions();
    }
</script>
@endsection
