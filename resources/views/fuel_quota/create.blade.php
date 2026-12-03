@extends('layouts.app')

@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{trans('lang.add_fuel_quota')}}</h3>
        </div>

        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{url('/dashboard')}}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item"><a
                        href="{{route('fuel-quota.index')}}">{{trans('lang.fuel_quota_list')}}</a>
                </li>
                <li class="breadcrumb-item active">{{trans('lang.add_fuel_quota')}}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        <div class="card pb-4">
            <div class="card-body p-2">

                <div class="error_top"></div>

                <div class="row restaurant_payout_create">
                    <div class="restaurant_payout_create-inner">
                        <fieldset>
                            <legend>{{trans('lang.fuel_quota_settings')}}</legend>
                            <div class="form-group row width-50">
                                <label class="col-5 control-label">{{trans('lang.total_petrol')}}<span
                                        class="required-field"></span></label>

                                <div class="col-7">
                                    <input type="text" class="form-control total_petrol">
                                </div>

                            </div>


                            <div class="form-group row width-50">
                                <label class="col-5 control-label">{{trans('lang.total_diesel')}}<span
                                        class="required-field"></span></label>
                                <div class="col-7">
                                    <input type="text" class="form-control total_diesel">
                                </div>
                            </div>


                            <div class="form-group row width-50">
                                <label class="col-5 control-label">{{trans('lang.total_other')}}<span
                                        class="required-field"></span></label>
                                <div class="col-7">
                                    <input type="text" class="form-control total_other">
                                </div>
                            </div>

                        </fieldset>
                    </div>

                </div>

                <div class="form-group col-12 text-center btm-btn">
                    <button type="button" class="btn btn-primary  create_fuel_quota_btn"><i class="fa fa-save"></i> {{
                        trans('lang.save')}}
                    </button>
                    <a href="{{route('fuel-quota.index')}}" class="btn btn-default"><i class="fa fa-undo"></i>{{
                        trans('lang.cancel')}}</a>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
@include('fuel_quota.quota_functions')

<script>

    var photo = "";
    var database = firebase.firestore();
    var ref = database.collection('settings').doc('fuelQuota');
    var loadedTotals = {};
    $(document).ready(async function () {


        ref.get().then(async function (snapshots) {
            var settingData = snapshots.data();
            if (settingData == undefined) {
                var petrol = { 'name': 'petrol', 'total': '', 'available': '' };
                var diesel = { 'name': 'diesel', 'total': '', 'available': '' };
                var other = { 'name': 'other', 'total': '', 'available': '' };
               await database.collection('settings').doc('fuelQuota').set({
                    'petrol': petrol,
                    'diesel': diesel,
                    'other': other
                });
            }
        });
    });

    database.collection('settings').doc('fuelQuota').get().then(async function (snapshots) {
        var settingData = snapshots.data();
        if (settingData.hasOwnProperty('petrol') && settingData.hasOwnProperty('diesel') && settingData.hasOwnProperty('other')) {
            loadedTotals = { petrol: settingData.petrol.total, diesel: settingData.diesel.total, other: settingData.other.total };
            $(".total_petrol").val(settingData.petrol.total);
            $(".total_diesel").val(settingData.diesel.total);
            $(".total_other").val(settingData.other.total);
        }

    });

    $(".create_fuel_quota_btn").click(function () {
        var totalPetrol = $(".total_petrol").val();
        var totalDiesel = $(".total_diesel").val();
        var totalOther = $(".total_other").val();

        if (totalPetrol == '') {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.enter_petrol_error')}}</p>");
            window.scrollTo(0, 0);
        } else if (totalDiesel == '') {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.enter_diesel_error')}}</p>");
            window.scrollTo(0, 0);
        } else if (totalOther == '') {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.enter_other_error')}}</p>");
            window.scrollTo(0, 0);
        } else {
            // Only the fuels whose quantity was entered are added to; the others are not touched
            var entered = { petrol: totalPetrol, diesel: totalDiesel, other: totalOther };
            var fuels = quotaChangedFuels(loadedTotals, entered);
            if (!fuels.length) {
                return showQuotaError("{{ trans('lang.fuel_quota_nothing_added_error') }}");
            }
            jQuery("#overlay").show();
            saveFuelQuota(fuels, loadedTotals, 'addon', function (fuel, live) {
                // Added to what is left; a fuel with nothing left starts again from the entered quantity
                if (live.available !== '' && parseFloat(live.available) > 0) {
                    return { total: quotaSum(live.total, entered[fuel]), available: quotaSum(live.available, entered[fuel]) };
                }
                return { total: entered[fuel], available: entered[fuel] };
            }, function (fuel) {
                return entered[fuel];
            }).then(function () {
                logFirebaseActivity("{{trans('lang.fuel_quota')}} {{trans('lang.created')}}");
                window.location.href = '{{ url("settings/fuel-quota")}}';
            }).catch(function (error) {
                console.error(error);
                showQuotaError(error.message);
            });
        }
    });



</script>
@endsection