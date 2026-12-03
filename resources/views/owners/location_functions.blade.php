{{--
    Latitude / longitude of a station (users/{ownerId}) or a city (cities/{cityId}): both numbers, or neither.
    The customer app looks stations up by these numbers; saved as text, a station would not be found.
    Used by the owner pages and the province / city form.
--}}
<script>
    // '-3.38' or '-3,38' as a number; NaN when it is not one
    function locationNumber(text) {
        var value = String(text === undefined || text === null ? '' : text).trim().replace(/−/g, '-');
        if (/^[-+]?\d+,\d+$/.test(value)) {
            value = value.replace(',', '.');
        }
        return /^[-+]?\d+(\.\d+)?$/.test(value) ? Number(value) : NaN;
    }

    /**
     * Reads the two inputs. Returns { error, empty, latitude, longitude }: both or neither, inside the ranges,
     * not 0 / 0, at most 6 decimals.
     */
    function readLocation(latitudeText, longitudeText) {
        var latitudeEmpty = String(latitudeText || '').trim() === '';
        var longitudeEmpty = String(longitudeText || '').trim() === '';
        if (latitudeEmpty && longitudeEmpty) {
            return { error: '', empty: true };
        }
        if (latitudeEmpty || longitudeEmpty) {
            return { error: "{{ trans('lang.location_both_error') }}" };
        }
        var latitude = locationNumber(latitudeText);
        var longitude = locationNumber(longitudeText);
        if (isNaN(latitude) || latitude < -90 || latitude > 90) {
            return { error: "{{ trans('lang.latitude_error') }}" };
        }
        if (isNaN(longitude) || longitude < -180 || longitude > 180) {
            return { error: "{{ trans('lang.longitude_error') }}" };
        }
        latitude = Number(latitude.toFixed(6));
        longitude = Number(longitude.toFixed(6));
        if (latitude === 0 && longitude === 0) {
            return { error: "{{ trans('lang.location_zero_error') }}" };
        }
        return { error: '', empty: false, latitude: latitude, longitude: longitude };
    }

    // The same test as the apps: two numbers, not 0 / 0
    function hasLocation(data) {
        return !!data && typeof data.latitude === 'number' && typeof data.longitude === 'number' &&
            isFinite(data.latitude) && isFinite(data.longitude) && !(data.latitude === 0 && data.longitude === 0);
    }

    function locationMapUrl(latitude, longitude) {
        return 'https://www.google.com/maps?q=' + encodeURIComponent(latitude + ',' + longitude);
    }

    function locationLinkHtml(latitude, longitude) {
        return '<a href="' + locationMapUrl(latitude, longitude) + '" target="_blank" rel="noopener">' + latitude + ', ' + longitude + ' <i class="fa fa-external-link"></i></a>';
    }

    /**
     * The update for a changed location, or null when the admin did not change it (so what the owner app saved
     * meanwhile is kept). Emptied: both fields are removed, and the owner can add the location again in the owner app.
     */
    function locationUpdate(loaded, location) {
        var had = !!loaded && ((loaded.latitude !== undefined && loaded.latitude !== null) || (loaded.longitude !== undefined && loaded.longitude !== null));
        if (location.empty) {
            return had ? { latitude: firebase.firestore.FieldValue.delete(), longitude: firebase.firestore.FieldValue.delete() } : null;
        }
        if (had && loaded.latitude === location.latitude && loaded.longitude === location.longitude) {
            return null;
        }
        return { latitude: location.latitude, longitude: location.longitude };
    }

    // "-3.3822, 29.3644" pasted into either input fills both; the link shows the point in Google Maps
    function bindLocationInputs(latitudeInput, longitudeInput, link) {
        var refresh = function () {
            var pair = /^\s*([-+−]?\d+\.\d+)\s*[,; ]\s*([-+−]?\d+\.\d+)\s*$/;
            [latitudeInput, longitudeInput].forEach(function (input) {
                var match = pair.exec($(input).val() || '');
                if (match) {
                    $(latitudeInput).val(match[1].replace('−', '-'));
                    $(longitudeInput).val(match[2].replace('−', '-'));
                }
            });
            var location = readLocation($(latitudeInput).val(), $(longitudeInput).val());
            $(link).html(!location.error && !location.empty ? locationLinkHtml(location.latitude, location.longitude) : '');
        };
        $(latitudeInput + ', ' + longitudeInput).on('input change', refresh);
        refresh();
        return refresh;
    }
</script>
