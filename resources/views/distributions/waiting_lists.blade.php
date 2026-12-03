@extends('layouts.app')

@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.waiting_lists') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('distributions') }}">{{ trans('lang.distributions') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.waiting_lists') }}</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="card pb-4">
            <div class="card-body">
                <div class="alert alert-danger error_top d-none" role="alert"></div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <select id="waiting_filter_city" class="form-control">
                            <option value="">{{ trans('lang.all_cities') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select id="waiting_filter_fuel" class="form-control">
                            <option value="">{{ trans('lang.all_fuel_types') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" id="waiting_filter_search" class="form-control" placeholder="{{ trans('lang.waitlist_search') }}">
                    </div>
                </div>
                <div class="form-text text-muted mb-3">{{ trans('lang.waitlist_page_help') }}</div>

                <div class="table-responsive">
                    <table class="table table-bordered" id="waiting_table">
                        <thead>
                            <tr>
                                <th>{{ trans('lang.station_name') }}</th>
                                <th>{{ trans('lang.city') }}</th>
                                <th>{{ trans('lang.fuel_type') }}</th>
                                <th>{{ trans('lang.waitlist_waiting') }}</th>
                                <th>{{ trans('lang.distribution') }}</th>
                                <th>{{ trans('lang.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="waiting_list"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('distributions.status_functions')
@include('distributions.waitlist_functions')
<script>
    var database = firebase.firestore();
    var waitingLists = [];
    var cityNames = {};
    var vehicleTypeNames = {};
    var bookingStations = {};
    var openDistributions = {};

    $(document).ready(async function () {
        $('#waiting_filter_city, #waiting_filter_fuel').on('change', renderWaitingLists);
        $('#waiting_filter_search').on('keyup change', renderWaitingLists);
        $(document).on('click', '.waiting-view', function () {
            toggleWaitingCustomers($(this).attr('data-id'));
        });

        jQuery("#overlay").show();
        try {
            await loadWaitingLists();
            renderWaitingLists();
        } catch (error) {
            console.error(error);
            $('.error_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(error.message) + '</p>');
        }
        jQuery("#overlay").hide();
    });

    async function loadWaitingLists() {
        var results = await Promise.all([
            database.collection('station_waitlists').where('waitingCount', '>', 0).get(),
            database.collection('cities').get(),
            database.collection('fuel_type').get(),
            database.collection('vehicle_type').get(),
            database.collection('users').where('IsBooking', '==', true).get(),
            database.collection('distributions').where('status', 'in', ['scheduled', 'being_supplied', 'supplied', 'ready', 'in_progress']).get()
        ]);

        waitingLists = results[0].docs.map(function (doc) {
            return Object.assign({}, doc.data(), { id: doc.id });
        });
        waitingLists.sort(function (a, b) {
            return (parseInt(b.waitingCount, 10) || 0) - (parseInt(a.waitingCount, 10) || 0) ||
                String(a.stationName || '').localeCompare(String(b.stationName || ''));
        });
        results[1].forEach(function (doc) {
            cityNames[doc.id] = doc.data().name || '';
        });
        results[3].forEach(function (doc) {
            vehicleTypeNames[doc.id] = doc.data().name || '';
        });
        results[4].forEach(function (doc) {
            bookingStations[doc.id] = true;
        });
        results[5].forEach(function (doc) {
            var data = doc.data();
            openDistributions[waitlistId(data.ownerId, data.fuelTypeId)] = { id: doc.id, status: data.status };
        });

        var cityIds = [];
        waitingLists.forEach(function (list) {
            if (list.cityId && cityIds.indexOf(list.cityId) === -1) {
                cityIds.push(list.cityId);
            }
        });
        cityIds.sort(function (a, b) {
            return (cityNames[a] || '').localeCompare(cityNames[b] || '');
        });
        $('#waiting_filter_city').html('<option value="">{{ trans("lang.all_cities") }}</option>' + cityIds.map(function (id) {
            return '<option value="' + escapeHtml(id) + '">' + escapeHtml(cityNames[id] || id) + '</option>';
        }).join(''));
        var fuelHtml = '<option value="">{{ trans("lang.all_fuel_types") }}</option>';
        results[2].forEach(function (doc) {
            fuelHtml += '<option value="' + escapeHtml(doc.id) + '">' + escapeHtml(doc.data().name || '') + '</option>';
        });
        $('#waiting_filter_fuel').html(fuelHtml);
    }

    function renderWaitingLists() {
        var cityId = $('#waiting_filter_city').val();
        var fuelTypeId = $('#waiting_filter_fuel').val();
        var search = String($('#waiting_filter_search').val() || '').trim().toLowerCase();
        var html = waitingLists.filter(function (list) {
            if (cityId && list.cityId !== cityId) return false;
            if (fuelTypeId && list.fuelTypeId !== fuelTypeId) return false;
            if (search && String(list.stationName || '').toLowerCase().indexOf(search) === -1) return false;
            return true;
        }).map(function (list) {
            var open = openDistributions[list.id];
            // Customers are registered into a distribution when it is created; none open means one is needed
            var distributionHtml = open
                ? '<a href="' + '{{ route("distributions.view", ":id") }}'.replace(':id', encodeURIComponent(open.id)) + '">' + distributionStatusBadge(open.status) + '</a>'
                : '<span class="text-muted">{{ trans("lang.waitlist_no_distribution") }}</span>';
            var offHtml = bookingStations[list.ownerId] ? '' : '<br><span class="badge badge-warning">{{ trans("lang.distribution_station_isbooking_off") }}</span>';
            return '<tr>' +
                '<td>' + escapeHtml(list.stationName || '') + offHtml + '</td>' +
                '<td>' + escapeHtml(cityNames[list.cityId] || '') + '</td>' +
                '<td>' + escapeHtml(list.fuelTypeName || '') + '</td>' +
                '<td>' + escapeHtml(list.waitingCount || 0) + '</td>' +
                '<td>' + distributionHtml + '</td>' +
                '<td class="action-btn"><a href="javascript:void(0)" class="waiting-view" data-id="' + escapeHtml(list.id) + '" title="{{ trans("lang.view") }}"><i class="fa fa-eye"></i></a></td>' +
                '</tr>' +
                '<tr class="d-none" id="waiting_customers_' + escapeHtml(list.id) + '"><td colspan="6"></td></tr>';
        }).join('');
        if (html === '') {
            html = '<tr><td colspan="6" class="text-center">{{ trans("lang.waitlist_none") }}</td></tr>';
        }
        $('#waiting_list').html(html);
    }

    // The customers of one list, in waiting order, under its row (read only)
    async function toggleWaitingCustomers(listId) {
        var row = $(document.getElementById('waiting_customers_' + listId));
        if (!row.hasClass('d-none')) {
            row.addClass('d-none');
            return;
        }
        row.removeClass('d-none').find('td').html('{{ trans("lang.waitlist_loading") }}');
        try {
            row.find('td').html(waitingCustomersHtml(await waitlistEntries(listId)));
        } catch (error) {
            console.error(error);
            row.find('td').text(error.message);
        }
    }

    function waitingCustomersHtml(entries) {
        if (!entries.length) {
            return '{{ trans("lang.waitlist_nobody") }}';
        }
        return '<table class="table table-sm table-striped mb-0"><thead class="thead-light"><tr>' +
            '<th>{{ trans("lang.distribution_position") }}</th><th>{{ trans("lang.name") }}</th><th>{{ trans("lang.vehicle_number") }}</th>' +
            '<th>{{ trans("lang.vehicle_type") }}</th><th>{{ trans("lang.waitlist_since") }}</th></tr></thead><tbody>' +
            entries.map(function (entry) {
                return '<tr>' +
                    '<td>#' + escapeHtml(entry.position || '') + '</td>' +
                    '<td>' + escapeHtml(entry.customerName || '') + '</td>' +
                    '<td>' + escapeHtml(String(entry.vehicleNumber || '').toUpperCase()) + '</td>' +
                    '<td>' + escapeHtml(vehicleTypeNames[entry.vehicleTypeId] || '') + '</td>' +
                    '<td>' + escapeHtml(formatFirestoreDate(entry.waitingSince)) + '</td>' +
                    '</tr>';
            }).join('') + '</tbody></table>';
    }
</script>
@endsection
