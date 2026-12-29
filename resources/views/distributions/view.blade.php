@extends('layouts.app')

@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{ trans('lang.distribution_details') }}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}">{{ trans('lang.dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('distributions') }}">{{ trans('lang.distributions') }}</a></li>
                <li class="breadcrumb-item active">{{ trans('lang.distribution_details') }}</li>
            </ol>
        </div>
    </div>

    <div class="container-fluid">
        <div class="alert alert-danger error_top d-none" role="alert"></div>
        <div class="alert alert-success success_top d-none" role="alert"></div>

        <div class="row">
            <!-- Distribution details -->
            <div class="col-md-6">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0 text-dark">{{ trans('lang.distribution_details') }}</h5>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.station_name') }}</span>
                                <span id="dist_station" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.station_address') }}</span>
                                <span id="dist_address" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.city') }}</span>
                                <span id="dist_city" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.fuel_type') }}</span>
                                <span id="dist_fuel" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.vehicle_type') }}</span>
                                <span id="dist_vehicle_type" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_registered_spots') }}</span>
                                <span id="dist_spots" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_booked_today') }}</span>
                                <span id="dist_booked_today" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_served') }}</span>
                                <span id="dist_served" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_litres_served') }}</span>
                                <span id="dist_litres_served" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_cancelled_count') }}</span>
                                <span id="dist_cancelled" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_expired_count') }}</span>
                                <span id="dist_expired" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_quota_per_visit') }}</span>
                                <span id="dist_quota_per_visit" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_capacity') }}</span>
                                <span id="dist_capacity" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_daily_capacity') }}</span>
                                <span id="dist_daily_capacity" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_rate_per_hour') }}</span>
                                <span id="dist_rate" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_published_at') }}</span>
                                <span id="dist_published_at" class="text-muted text-right"></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Status (F2) -->
            <div class="col-md-6">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0 text-dark">{{ trans('lang.distribution_status') }}</h5>
                    </div>
                    <div class="card-body p-3">
                        <ul class="list-group list-group-flush mb-3">
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.status') }}</span>
                                <span id="dist_status"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_status_updated_at') }}</span>
                                <span id="dist_status_updated_at" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_started_at') }}</span>
                                <span id="dist_started_at" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_completed_at') }}</span>
                                <span id="dist_completed_at" class="text-muted text-right"></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="font-weight-bold">{{ trans('lang.distribution_completed_by') }}</span>
                                <span id="dist_completed_by" class="text-muted text-right"></span>
                            </li>
                        </ul>

                        <div id="dist_hidden_isbooking" class="alert alert-warning d-none">
                            <i class="fa fa-eye-slash"></i> {{ trans('lang.distribution_hidden_isbooking_off_detail') }}
                        </div>
                        <div id="dist_ran_out" class="alert alert-warning d-none">
                            <i class="fa fa-exclamation-triangle"></i> <span id="dist_ran_out_text"></span>
                        </div>
                        <div id="dist_resumed_missing" class="alert alert-warning d-none">
                            {{ trans('lang.distribution_resumed_missing') }}
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-primary" id="dist_resumed_btn">
                                    <i class="fa fa-bell"></i> {{ trans('lang.distribution_resumed_btn') }}
                                </button>
                            </div>
                        </div>
                        <div id="dist_stock_empty" class="alert alert-info d-none">
                            {{ trans('lang.distribution_stock_empty_note') }}
                        </div>
                        <div id="dist_final_note" class="alert alert-light d-none">
                            {{ trans('lang.distribution_final_note') }}
                        </div>

                        <div class="text-center">
                            <button type="button" class="btn btn-primary d-none" id="dist_next_btn"></button>
                            <button type="button" class="btn btn-success d-none" id="dist_reopen_btn">
                                <i class="fa fa-undo"></i> {{ trans('lang.distribution_reopen') }}
                            </button>
                            <button type="button" class="btn btn-danger d-none" id="dist_cancel_btn">
                                <i class="fa fa-ban"></i> {{ trans('lang.distribution_cancel_btn') }}
                            </button>
                            <button type="button" class="btn btn-outline-danger d-none" id="dist_delete_btn">
                                <i class="fa fa-trash"></i> {{ trans('lang.distribution_delete_btn') }}
                            </button>
                        </div>
                        <div class="form-text text-muted text-center mt-2">
                            {{ trans('lang.distribution_status_help') }}
                        </div>
                    </div>
                </div>

                <!-- Edit while open (1.2): spots, capacity and litres per visit -->
                <div class="card shadow-sm mb-4 d-none" id="dist_edit_card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0 text-dark">{{ trans('lang.distribution_edit') }}</h5>
                    </div>
                    <div class="card-body p-3">
                        <div class="alert alert-danger dist_edit_error d-none" role="alert"></div>
                        <div class="form-group">
                            <label class="font-weight-bold" for="edit_total_spots">{{ trans('lang.distribution_total_spots') }}</label>
                            <input type="number" min="1" step="1" id="edit_total_spots" class="form-control">
                            <div class="form-text text-info" id="edit_fuel_spots"></div>
                            <div class="form-text text-muted" id="edit_total_spots_help"></div>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold" for="edit_capacity_litres">{{ trans('lang.distribution_capacity') }}</label>
                            <input type="number" min="0" step="any" id="edit_capacity_litres" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold" for="edit_daily_capacity">{{ trans('lang.distribution_daily_capacity') }}</label>
                            <input type="number" min="0" step="any" id="edit_daily_capacity" class="form-control">
                            <div class="form-text text-muted">{{ trans('lang.distribution_daily_capacity_help') }}</div>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold" for="edit_quota_per_visit">{{ trans('lang.distribution_quota_per_visit') }}</label>
                            <input type="number" min="0" step="any" id="edit_quota_per_visit" class="form-control">
                            <div class="form-text text-muted" id="edit_quota_per_visit_help"></div>
                        </div>
                        <div class="text-center">
                            <button type="button" class="btn btn-primary" id="dist_edit_save"><i class="fa fa-save"></i> {{ trans('lang.save') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customers still waiting for this fuel at this station (F7) -->
        <div class="alert alert-warning d-none" id="dist_waiting">
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="fa fa-users"></i> <span id="dist_waiting_text"></span></span>
                <button type="button" class="btn btn-sm btn-primary ml-2" id="dist_import_btn">
                    <i class="fa fa-user-plus"></i> {{ trans('lang.waitlist_import_btn') }}
                </button>
            </div>
        </div>

        <!-- Closed with customers still booked: back on the waiting list -->
        <div class="alert alert-warning d-none" id="dist_unserved">
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="fa fa-users"></i> <span id="dist_unserved_text"></span></span>
                <button type="button" class="btn btn-sm btn-primary ml-2" id="dist_return_btn">
                    <i class="fa fa-undo"></i> {{ trans('lang.waitlist_return_btn') }}
                </button>
            </div>
        </div>

        <!-- Registered customers -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0 text-dark">{{ trans('lang.distribution_registered_customers') }}</h5>
            </div>
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ trans('lang.distribution_position') }}</th>
                                <th>{{ trans('lang.name') }}</th>
                                <th>{{ trans('lang.vehicle_number') }}</th>
                                <th>{{ trans('lang.vehicle_type') }}</th>
                                <th>{{ trans('lang.status') }}</th>
                                <th>{{ trans('lang.distribution_registered_at') }}</th>
                                <th>{{ trans('lang.distribution_served_at') }}</th>
                                <th>{{ trans('lang.distribution_litres_served') }}</th>
                            </tr>
                        </thead>
                        <tbody id="registration_list"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="form-group col-12 text-center btm-btn">
            <a href="{{ route('distributions') }}" class="btn btn-default"><i class="fa fa-undo"></i> {{ trans('lang.back') }}</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('distributions.status_functions')
@include('distributions.limit_functions')
@include('distributions.waitlist_functions')
@include('distributions.reopen_functions')
<script>
    var database = firebase.firestore();
    var distributionId = "{{ $id }}";
    var distributionRef = database.collection('distributions').doc(distributionId);
    var currentDistribution = null;
    var currentRegistrations = null;
    var statusChangeRunning = false;
    var editFormFilled = false;
    var refreshEditSpots = null;
    // The panel's admins by id, for "Completed by"
    var ADMIN_NAMES = @json($adminNames);
    // Litres per visit can change only before the distribution is in progress (B2)
    var QUOTA_EDITABLE_STATUSES = ['scheduled', 'being_supplied', 'supplied', 'ready'];

    var REGISTRATION_STATUS_LABELS = {
        registered: "{{ trans('lang.booking_status_registered') }}",
        turn_approaching: "{{ trans('lang.booking_status_turn_approaching') }}",
        called: "{{ trans('lang.booking_status_called') }}",
        served: "{{ trans('lang.booking_status_served') }}",
        no_show: "{{ trans('lang.booking_status_no_show') }}",
        cancelled: "{{ trans('lang.booking_status_cancelled') }}"
    };
    var REGISTRATION_STATUS_BADGES = {
        registered: 'info',
        turn_approaching: 'warning',
        called: 'primary',
        served: 'success',
        no_show: 'secondary',
        cancelled: 'danger'
    };

    $(document).ready(function () {
        jQuery("#overlay").show();

        // Live: the counters and the queue change while the employee app serves customers
        distributionRef.onSnapshot(function (snapshot) {
            jQuery("#overlay").hide();
            if (!snapshot.exists) {
                showError("{{ trans('lang.distribution_not_found') }}");
                return;
            }
            currentDistribution = snapshot.data();
            renderDistribution(currentDistribution);
            // The vehicle category shown for a registration depends on the distribution
            if (currentRegistrations) {
                renderRegistrations(currentRegistrations);
            }
        }, function (error) {
            jQuery("#overlay").hide();
            showError(error.message);
        });

        database.collection('booking_registrations').where('distributionId', '==', distributionId)
            .onSnapshot(function (snapshot) {
                var registrations = snapshot.docs.map(function (doc) { return doc.data(); });
                currentRegistrations = registrations;
                renderRegistrations(registrations);
                if (currentDistribution) {
                    renderCounters(currentDistribution);
                    renderUnserved(currentDistribution.status || 'scheduled');
                }
            }, function (error) {
                showError(error.message);
            });

        $('#dist_next_btn').on('click', function () {
            return askStatusChange($(this).attr('data-status'));
        });

        $('#dist_cancel_btn').on('click', function () {
            return askStatusChange('cancelled');
        });

        $('#dist_reopen_btn').on('click', runReopen);
        $('#dist_resumed_btn').on('click', runResumedNotice);
        $('#dist_edit_save').on('click', saveDistributionEdit);
        refreshEditSpots = followFuelSpots({ capacity: '#edit_capacity_litres', quota: '#edit_quota_per_visit', spots: '#edit_total_spots', help: '#edit_fuel_spots' },
            function () { return currentDistribution ? parseInt(currentDistribution.registeredCount, 10) || 0 : 0; });
        $('#dist_import_btn').on('click', runWaitingImport);
        $('#dist_return_btn').on('click', runWaitlistReturn);
        showCreatedMessage();

        $('#dist_delete_btn').on('click', async function () {
            hideMessages();
            jQuery("#overlay").show();
            try {
                var question = await distributionDeleteConfirmText(distributionId);
                jQuery("#overlay").hide();
                if (!confirm(question)) return;
                jQuery("#overlay").show();
                await deleteDistribution(distributionId);
                window.location.href = "{{ route('distributions') }}";
            } catch (error) {
                console.error(error);
                jQuery("#overlay").hide();
                showError(error.message);
            }
        });
    });

    // What is already booked and no longer fits in the litres the admin lowers, or ''
    function belowBookedText(data, capacityLitres, dailyCapacityLitres, quotaPerVisit) {
        var texts = [];
        var check = function (litres, before, count, text) {
            // Lowered only: 0 daily litres before means no daily limit
            if (litres > 0 && (!before || litres < before) && count * quotaPerVisit > litres) {
                texts.push(text.replace(':litres', litres).replace(':count', count).replace(':quota', quotaPerVisit)
                    .replace(':booked', Math.round(count * quotaPerVisit * 100) / 100));
            }
        };
        check(capacityLitres, positiveNumber(data.capacityLitres), parseInt(data.registeredCount, 10) || 0, "{{ trans('lang.distribution_capacity_below_booked') }}");
        check(dailyCapacityLitres, positiveNumber(data.dailyCapacityLitres), distributionBookedToday(data), "{{ trans('lang.distribution_daily_below_booked') }}");
        return texts.length ? texts.join(' ') + ' ' + "{{ trans('lang.distribution_below_booked_confirm') }}" : '';
    }

    /**
     * Edit while open, with the owner app's rules (B2): spots never below the registered customers nor above what the
     * fuel serves, capacity and daily allocation at any time, litres per visit only before in progress. Checked again inside the transaction.
     * The counters and the queue belong to the apps and are not written.
     */
    async function saveDistributionEdit() {
        $('.dist_edit_error').addClass('d-none');
        var readNumber = function (selector) {
            var value = $(selector).val().trim();
            return value === '' ? NaN : Number(value);
        };
        var totalSpots = readNumber('#edit_total_spots');
        var capacityLitres = readNumber('#edit_capacity_litres');
        var quotaPerVisit = readNumber('#edit_quota_per_visit');
        // Empty = no daily limit
        var dailyCapacityLitres = $('#edit_daily_capacity').val().trim() === '' ? 0 : readNumber('#edit_daily_capacity');
        var showEditError = function (message) {
            $('.dist_edit_error').removeClass('d-none').text(message);
        };
        if (!Number.isInteger(totalSpots) || totalSpots < 1) {
            return showEditError("{{ trans('lang.distribution_total_spots_error') }}");
        }
        if (!(capacityLitres > 0)) {
            return showEditError("{{ trans('lang.distribution_capacity_error') }}");
        }
        var dailyError = dailyCapacityError(dailyCapacityLitres, capacityLitres, quotaPerVisit);
        if (dailyError) {
            return showEditError(dailyError);
        }
        var question = belowBookedText(currentDistribution || {}, capacityLitres, dailyCapacityLitres, quotaPerVisit);
        if (question && !confirm(question)) {
            return;
        }

        jQuery("#overlay").show();
        try {
            await database.runTransaction(async function (transaction) {
                var snapshot = await transaction.get(distributionRef);
                if (!snapshot.exists) {
                    throw new Error("{{ trans('lang.distribution_not_found') }}");
                }
                var data = snapshot.data();
                var status = data.status || 'scheduled';
                if (!distributionCanCancel(status)) {
                    throw new Error("{{ trans('lang.distribution_edit_closed_error') }}".replace(':status', distributionStatusLabel(status)));
                }
                var registered = parseInt(data.registeredCount, 10) || 0;
                if (totalSpots < registered) {
                    throw new Error("{{ trans('lang.distribution_spots_below_registered') }}".replace(':count', registered));
                }
                // More customers than the fuel serves: only those already registered are kept
                var fuelSpots = fuelVisits(capacityLitres, quotaPerVisit);
                if (fuelSpots !== null && totalSpots > Math.max(fuelSpots, registered)) {
                    throw new Error(fuelSpotsText(fuelSpots, quotaPerVisit) + (registered > fuelSpots
                        ? ' ' + "{{ trans('lang.distribution_fuel_spots_registered') }}".replace(':count', registered) : ''));
                }
                var update = {
                    totalSpots: totalSpots,
                    capacityLitres: capacityLitres,
                    dailyCapacityLitres: dailyCapacityLitres,
                    updatedAt: firebase.firestore.FieldValue.serverTimestamp()
                };
                if (quotaPerVisit !== Number(data.quotaPerVisit || 0)) {
                    if (QUOTA_EDITABLE_STATUSES.indexOf(status) === -1) {
                        throw new Error("{{ trans('lang.distribution_quota_locked') }}");
                    }
                    if (!(quotaPerVisit > 0)) {
                        throw new Error("{{ trans('lang.distribution_quota_per_visit_error') }}");
                    }
                    update.quotaPerVisit = quotaPerVisit;
                }
                transaction.update(distributionRef, update);
            });
            logFirebaseActivity('#' + distributionId + ' {{ trans("lang.distribution") }} : {{ trans("lang.distribution_edit") }}');
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml("{{ trans('lang.distribution_edit_saved') }}") + '</p>');
            window.scrollTo(0, 0);
            editFormFilled = false;
        } catch (error) {
            console.error(error);
            showEditError(error.message);
        }
        jQuery("#overlay").hide();
        if (currentDistribution) {
            renderDistribution(currentDistribution);
        }
    }

    // Filled once (and again after a save), so a live update never wipes what the admin is typing
    function renderEditForm(data, status) {
        var open = distributionCanCancel(status);
        $('#dist_edit_card').toggleClass('d-none', !open);
        if (!open) {
            return;
        }
        if (!editFormFilled) {
            $('#edit_total_spots').val(data.totalSpots || 0);
            $('#edit_capacity_litres').val(data.capacityLitres || 0);
            $('#edit_quota_per_visit').val(data.quotaPerVisit || 0);
            $('#edit_daily_capacity').val(positiveNumber(data.dailyCapacityLitres) || '');
            refreshEditSpots();
            editFormFilled = true;
        }
        var registered = parseInt(data.registeredCount, 10) || 0;
        $('#edit_total_spots').attr('min', Math.max(1, registered));
        $('#edit_total_spots_help').text("{{ trans('lang.distribution_spots_min_help') }}".replace(':count', registered));
        var quotaEditable = QUOTA_EDITABLE_STATUSES.indexOf(status) !== -1;
        $('#edit_quota_per_visit').prop('disabled', !quotaEditable);
        $('#edit_quota_per_visit_help').text(quotaEditable ? '' : "{{ trans('lang.distribution_quota_locked') }}");
    }

    // The next status or Cancel, once the admin has confirmed it
    async function askStatusChange(newStatus) {
        if (!newStatus || statusChangeRunning) return;
        try {
            if (!confirm(await statusConfirmText(newStatus))) return;
        } catch (error) {
            console.error(error);
            showError(error.message);
            return;
        }
        runStatusChange(newStatus);
    }

    // The customers booked here and not served, cancelled or lapsed (null until the registrations below are loaded)
    function stillBookedCount() {
        return currentRegistrations && currentRegistrations.filter(function (registration) {
            return BOOKING_ACTIVE_STATUSES.indexOf(registration.status) !== -1;
        }).length;
    }

    // The question before a status change; completing or cancelling says how many booked customers have not been served,
    // because their bookings end with the distribution and neither can be undone
    async function statusConfirmText(newStatus) {
        if (newStatus === 'completed' || newStatus === 'cancelled') {
            var stillBooked = currentRegistrations ? stillBookedCount()
                : (await activeRegistrationsQuery(distributionId).get()).docs.length;
            if (stillBooked > 0) {
                return (newStatus === 'completed' ? "{{ trans('lang.distribution_complete_booked_confirm') }}"
                    : "{{ trans('lang.distribution_cancel_booked_confirm') }}").replace(':count', stillBooked);
            }
        }
        return newStatus === 'cancelled' ? "{{ trans('lang.distribution_cancel_confirm') }}"
            : "{{ trans('lang.distribution_move_confirm') }}".replace(':status', distributionStatusLabel(newStatus));
    }

    async function runStatusChange(newStatus) {
        if (statusChangeRunning) return;
        statusChangeRunning = true;
        hideMessages();
        $('#dist_next_btn, #dist_cancel_btn').prop('disabled', true);
        jQuery("#overlay").show();

        try {
            var summary = await changeDistributionStatus(distributionId, newStatus);
            var message = "{{ trans('lang.distribution_status_updated') }}".replace(':status', distributionStatusLabel(newStatus)) +
                ' ' + distributionSummaryText(summary);
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(message) + '</p>');
            if (summary.errors.length) {
                showError("{{ trans('lang.distribution_notify_errors') }} " + summary.errors.join(', '));
            }
            window.scrollTo(0, 0);
        } catch (error) {
            console.error(error);
            showError(error.message);
        }

        jQuery("#overlay").hide();
        statusChangeRunning = false;
        $('#dist_cancel_btn').prop('disabled', false);
        if (currentDistribution) {
            renderDistribution(currentDistribution);
        }
    }

    // Completed by the employee app while fuel was left: back to In progress
    async function runReopen() {
        if (statusChangeRunning || !confirm("{{ trans('lang.distribution_reopen_confirm') }}")) {
            return;
        }
        statusChangeRunning = true;
        hideMessages();
        $('#dist_reopen_btn').prop('disabled', true);
        jQuery("#overlay").show();
        try {
            var summary = await reopenDistribution(distributionId);
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' +
                escapeHtml("{{ trans('lang.distribution_reopened') }}".replace(':count', summary.kept)) + '</p>');
            if (summary.errors.length) {
                showError("{{ trans('lang.distribution_notify_errors') }} " + summary.errors.join(', '));
            }
            window.scrollTo(0, 0);
        } catch (error) {
            console.error(error);
            showError(error.message);
        }
        jQuery("#overlay").hide();
        statusChangeRunning = false;
        $('#dist_reopen_btn').prop('disabled', false);
        if (currentDistribution) {
            renderDistribution(currentDistribution);
        }
    }

    // The "Distribution resumed" notice a reopened distribution still owes its customers
    async function runResumedNotice() {
        if (statusChangeRunning || !currentDistribution || !distributionResumedNoticeMissing(currentDistribution) ||
            !confirm("{{ trans('lang.distribution_resumed_confirm') }}")) {
            return;
        }
        statusChangeRunning = true;
        hideMessages();
        $('#dist_resumed_btn').prop('disabled', true);
        jQuery("#overlay").show();
        try {
            var errors = [];
            var count = await notifyDistributionResumed(distributionId, currentDistribution.stationName || '', errors);
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' +
                escapeHtml("{{ trans('lang.distribution_resumed_sent') }}".replace(':count', count)) + '</p>');
            if (errors.length) {
                showError("{{ trans('lang.distribution_resumed_errors') }} " + errors.join(', '));
            }
            window.scrollTo(0, 0);
        } catch (error) {
            console.error(error);
            showError(error.message);
        }
        jQuery("#overlay").hide();
        statusChangeRunning = false;
        $('#dist_resumed_btn').prop('disabled', false);
        renderDistribution(currentDistribution);
    }

    // Booked today and litres served, as the apps count them; for bookings and serves of older app versions, which
    // don't count them, from the registrations below
    function renderCounters(data) {
        var registrations = currentRegistrations || [];
        var today = burundiDay();
        var bookedToday = distributionBookedToday(data) || registrations.filter(function (registration) {
            return ['cancelled', 'no_show'].indexOf(registration.status) === -1 && registration.registeredAt &&
                registration.registeredAt.toDate && burundiDay(registration.registeredAt.toDate()) === today;
        }).length;
        var dailyLimit = distributionDailyLimit(data);
        $('#dist_booked_today').text(dailyLimit === null ? bookedToday : bookedToday + ' / ' + dailyLimit);

        var litresServed = positiveNumber(data.servedLitres) || registrations.reduce(function (sum, registration) {
            return sum + (registration.status === 'served' ? positiveNumber(registration.litresServed) : 0);
        }, 0);
        $('#dist_litres_served').text(Math.round(litresServed * 100) / 100 + ' {{ trans("lang.liter") }}');
    }

    // The admin who closed it, or the employee app when it found the station's stock empty
    function completedByText(data, status) {
        if (distributionCanCancel(status)) {
            return '-';
        }
        if (data.completedReason === 'stock_empty') {
            return "{{ trans('lang.distribution_completed_by_app') }}";
        }
        return data.statusUpdatedBy ? (ADMIN_NAMES[data.statusUpdatedBy] || '#' + data.statusUpdatedBy) : '-';
    }

    function renderDistribution(data) {
        var status = data.status || 'scheduled';

        $('#dist_station').text(data.stationName || '');
        $('#dist_address').text(data.stationAddress || '');
        $('#dist_city').text(data.cityName || '');
        $('#dist_fuel').text(data.fuelTypeName || '');
        $('#dist_vehicle_type').text(data.vehicleTypeName || "{{ trans('lang.distribution_all_vehicles') }}");
        $('#dist_spots').text((data.registeredCount || 0) + ' / ' + distributionRegistrationLimit(data));
        $('#dist_served').text(data.servedCount || 0);
        $('#dist_cancelled').text(data.cancelledCount || 0);
        $('#dist_expired').text(data.expiredCount || 0);
        renderCounters(data);
        $('#dist_quota_per_visit').text((data.quotaPerVisit || 0) + ' {{ trans("lang.liter") }}');
        $('#dist_capacity').text((data.capacityLitres || 0) + ' {{ trans("lang.liter") }}');
        $('#dist_daily_capacity').text(positiveNumber(data.dailyCapacityLitres)
            ? data.dailyCapacityLitres + ' {{ trans("lang.liter") }}' : "{{ trans('lang.distribution_daily_none') }}");
        $('#dist_rate').text(data.avgRatePerHour ? Math.round(data.avgRatePerHour * 10) / 10 : '-');
        $('#dist_published_at').text(formatFirestoreDate(data.publishedAt));

        $('#dist_status').html(distributionStatusBadge(status));
        $('#dist_status_updated_at').text(formatFirestoreDate(data.statusUpdatedAt) || '-');
        $('#dist_started_at').text(formatFirestoreDate(data.distributionStartedAt) || '-');
        $('#dist_completed_at').text(formatFirestoreDate(data.completedAt) || '-');
        $('#dist_completed_by').text(completedByText(data, status));

        // Status buttons: only the next status, and cancel until the distribution is final
        var nextStatus = distributionNextStatus(status);
        if (nextStatus && distributionCanCancel(status)) {
            $('#dist_next_btn').removeClass('d-none').attr('data-status', nextStatus)
                .html('<i class="fa fa-arrow-right"></i> ' + escapeHtml("{{ trans('lang.distribution_move_to') }}".replace(':status', distributionStatusLabel(nextStatus))));
        } else {
            $('#dist_next_btn').addClass('d-none').attr('data-status', '');
        }
        $('#dist_cancel_btn').toggleClass('d-none', !distributionCanCancel(status));
        $('#dist_final_note').toggleClass('d-none', distributionCanCancel(status) || distributionCanReopen(data));
        $('#dist_delete_btn').toggleClass('d-none', distributionCanCancel(status));
        // B2: the employee app completed it when it found the station's stock empty; Reopen when fuel was left
        $('#dist_stock_empty, #dist_reopen_btn').toggleClass('d-none', !distributionCanReopen(data));
        // Not while Reopen itself is still sending it
        $('#dist_resumed_missing').toggleClass('d-none', statusChangeRunning || !distributionResumedNoticeMissing(data));
        // The stock ran out and nothing was completed: the admin decides
        var ranOut = status === 'in_progress' && !!data.stockEmptyAt;
        $('#dist_ran_out_text').text(ranOut ? "{{ trans('lang.distribution_ran_out') }}".replace(':date', formatFirestoreDate(data.stockEmptyAt)) : '');
        $('#dist_ran_out').toggleClass('d-none', !ranOut);
        $('#dist_next_btn').prop('disabled', statusChangeRunning);

        renderEditForm(data, status);
        renderBookingVisibility(data, status);
        renderWaiting(data, status);
        renderUnserved(status);
    }

    // What the Create page did (the waiting-list import), shown once
    function showCreatedMessage() {
        var key = 'distribution_message_' + distributionId;
        var message = null;
        try {
            message = JSON.parse(sessionStorage.getItem(key));
            sessionStorage.removeItem(key);
        } catch (error) {
            console.error(error);
        }
        if (message && message.success) {
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(message.success) + '</p>');
        }
        if (message && message.error) {
            showError(message.error);
        }
    }

    // Live: customers still waiting for this station and fuel, while the distribution is open and has spots
    var waitingCount = 0;
    var waitingListening = false;
    function renderWaiting(data, status) {
        if (!waitingListening && data.ownerId && data.fuelTypeId) {
            waitingListening = true;
            waitlistEntriesQuery(waitlistId(data.ownerId, data.fuelTypeId)).onSnapshot(function (snapshot) {
                waitingCount = snapshot.docs.length;
                if (currentDistribution) {
                    renderWaiting(currentDistribution, currentDistribution.status || 'scheduled');
                }
            }, function (error) {
                console.error(error);
            });
        }
        var dayFull = distributionDailySpotsLeft(data) === 0;
        $('#dist_waiting_text').text("{{ trans('lang.waitlist_waiting_here') }}".replace(':count', waitingCount) +
            (dayFull ? ' ' + "{{ trans('lang.waitlist_day_full') }}" : ''));
        $('#dist_import_btn').toggleClass('d-none', dayFull);
        $('#dist_waiting').toggleClass('d-none', !(waitingCount > 0 && distributionSpotsLeft(data) > 0 && distributionCanCancel(status)));
    }

    // The import again (after a failed one, or for a distribution made before the panel could import)
    var importRunning = false;
    async function runWaitingImport() {
        if (importRunning || !confirm("{{ trans('lang.waitlist_import_confirm') }}")) {
            return;
        }
        importRunning = true;
        hideMessages();
        $('#dist_import_btn').prop('disabled', true);
        jQuery("#overlay").show();
        try {
            var summary = await importWaitingList(distributionId);
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' +
                escapeHtml(waitlistSummaryText(summary) || "{{ trans('lang.waitlist_nobody') }}") + '</p>');
            if (summary.errors.length) {
                showError("{{ trans('lang.waitlist_notify_errors') }} " + summary.errors.join(', '));
            }
            window.scrollTo(0, 0);
        } catch (error) {
            console.error(error);
            showError(error.message);
        }
        jQuery("#overlay").hide();
        importRunning = false;
        $('#dist_import_btn').prop('disabled', false);
    }

    // Closed before their turn: the customers still booked can go back on the waiting list
    function renderUnserved(status) {
        var count = stillBookedCount();
        $('#dist_unserved_text').text("{{ trans('lang.waitlist_unserved') }}".replace(':count', count || 0));
        $('#dist_unserved').toggleClass('d-none', !(count > 0 && !distributionCanCancel(status)));
    }

    async function runWaitlistReturn() {
        if (statusChangeRunning || !confirm("{{ trans('lang.waitlist_return_confirm') }}")) {
            return;
        }
        statusChangeRunning = true;
        hideMessages();
        $('#dist_return_btn, #dist_reopen_btn').prop('disabled', true);
        jQuery("#overlay").show();
        try {
            var summary = await returnBookingsToWaitlist(distributionId);
            var html = escapeHtml("{{ trans('lang.waitlist_returned') }}".replace(':count', summary.returned));
            if (summary.left > 0) {
                html += ' ' + escapeHtml("{{ trans('lang.waitlist_return_left') }}".replace(':count', summary.left));
            }
            if (summary.openDistributionId) {
                html += ' <a href="' + "{{ route('distributions.view', ':id') }}".replace(':id', encodeURIComponent(summary.openDistributionId)) + '">' +
                    escapeHtml("{{ trans('lang.waitlist_return_open') }}") + '</a>';
            } else if (summary.returned > 0) {
                html += ' ' + escapeHtml("{{ trans('lang.waitlist_return_next') }}");
            }
            $('.success_top').removeClass('d-none').html('<p class="mb-0">' + html + '</p>');
            if (summary.errors.length) {
                showError("{{ trans('lang.waitlist_return_notify_errors') }} " + summary.errors.join(', '));
            }
            window.scrollTo(0, 0);
        } catch (error) {
            console.error(error);
            showError(error.message);
        }
        jQuery("#overlay").hide();
        statusChangeRunning = false;
        $('#dist_return_btn, #dist_reopen_btn').prop('disabled', false);
    }

    // The customer app shows only stations with IsBooking on: warn while an open distribution's station has it off
    var ownerBookingPromise = null;
    function renderBookingVisibility(data, status) {
        if (!ownerBookingPromise) {
            ownerBookingPromise = data.ownerId
                ? database.collection('users').doc(data.ownerId).get().then(function (snapshot) {
                    return snapshot.exists && snapshot.data().IsBooking === true;
                }).catch(function (error) {
                    console.error(error);
                    return true;
                })
                : Promise.resolve(true);
        }
        ownerBookingPromise.then(function (isBooking) {
            $('#dist_hidden_isbooking').toggleClass('d-none', isBooking || !distributionCanCancel(status));
        });
    }

    function renderRegistrations(registrations) {
        registrations.sort(function (a, b) {
            return (parseInt(a.position, 10) || 0) - (parseInt(b.position, 10) || 0);
        });

        var html = '';
        registrations.forEach(function (registration) {
            var badge = REGISTRATION_STATUS_BADGES[registration.status] || 'secondary';
            var label = REGISTRATION_STATUS_LABELS[registration.status] || registration.status || '';
            // A booking that lapsed (not served in time)
            if (registration.status === 'no_show' && registration.expiredAt) {
                label = "{{ trans('lang.booking_status_expired') }}".replace(':date', formatFirestoreDate(registration.expiredAt));
            }
            if (registration.status === 'cancelled' && registration.waitlistReturnedAt) {
                label = "{{ trans('lang.booking_status_returned') }}";
            }
            html += '<tr>' +
                '<td>#' + escapeHtml(registration.position || '') + '</td>' +
                '<td>' + escapeHtml(registration.customerName || '') + '</td>' +
                '<td>' + escapeHtml((registration.vehicleNumber || '').toUpperCase()) + '</td>' +
                '<td>' + escapeHtml(registration.vehicleTypeName || (currentDistribution && !currentDistribution.vehicleTypeId
                    ? "{{ trans('lang.distribution_all_vehicles') }}" : '')) + '</td>' +
                '<td><span class="badge badge-' + badge + '">' + escapeHtml(label) + '</span></td>' +
                '<td>' + escapeHtml(formatFirestoreDate(registration.registeredAt)) + '</td>' +
                '<td>' + escapeHtml(formatFirestoreDate(registration.servedAt)) + '</td>' +
                '<td>' + (registration.litresServed ? escapeHtml(registration.litresServed) + ' {{ trans("lang.liter") }}' : '') + '</td>' +
                '</tr>';
        });

        if (html === '') {
            html = '<tr><td colspan="8" class="text-center">{{ trans("lang.distribution_no_registrations") }}</td></tr>';
        }
        $('#registration_list').html(html);
    }

    function showError(message) {
        $('.error_top').removeClass('d-none').html('<p class="mb-0">' + escapeHtml(message) + '</p>');
        window.scrollTo(0, 0);
    }

    function hideMessages() {
        $('.error_top, .success_top').addClass('d-none');
    }
</script>
@endsection
