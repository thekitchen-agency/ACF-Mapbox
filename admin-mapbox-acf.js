(function ($) {
    function initializeMapField($field) {
        var $wrapper = $field.find('.acf-mapbox-field-wrapper');
        var $container = $wrapper.find('.acf-mapbox-map-container');
        var config = $wrapper.data('config') || {};

        if (!config.accessToken) {
            $container.html('<div style="color:red;padding:20px;">' + acf.__('Mapbox Access Token is missing.') + '</div>');
            return;
        }

        mapboxgl.accessToken = config.accessToken;
        if (typeof mapboxsearch !== 'undefined') {
            mapboxsearch.config.accessToken = config.accessToken;
        }

        var map = new mapboxgl.Map({
            container: $container[0],
            style: config.style || 'mapbox://styles/mapbox/light-v11',
            center: [config.center.lng, config.center.lat],
            zoom: config.zoom || 12
        });

        var markers = [];
        var markerInputs = [
            {
                $lat: $field.find('.acf-mapbox-lat-input'),
                $lng: $field.find('.acf-mapbox-lng-input'),
                $address: $field.find('.acf-mapbox-address-input'),
                $search: $field.find('.acf-mapbox-address-search')
            }
        ];

        if (config.hasSecondMarker) {
            markerInputs.push({
                $lat: $field.find('.acf-mapbox-lat2-input'),
                $lng: $field.find('.acf-mapbox-lng2-input'),
                $address: $field.find('.acf-mapbox-address2-input'),
                $search: $field.find('.acf-mapbox-address-search-2')
            });
        }

        map.on('load', function () {
            markerInputs.forEach(function (pair, idx) {
                var lat = parseFloat(pair.$lat.val());
                var lng = parseFloat(pair.$lng.val());

                // Sync initial search box value
                if (pair.$search.length && pair.$address.val()) {
                    pair.$search[0].value = pair.$address.val();
                }

                if (isNaN(lat) || isNaN(lng)) return;

                var marker = new mapboxgl.Marker({
                    draggable: true,
                    color: idx === 0 ? '#3b82f6' : '#ef4444'
                })
                    .setLngLat([lng, lat])
                    .addTo(map);

                marker.on('dragend', function () {
                    var lngLat = marker.getLngLat();
                    pair.$lat.val(lngLat.lat).trigger('change');
                    pair.$lng.val(lngLat.lng).trigger('change');
                    updateAddressFromCoords(lngLat.lat, lngLat.lng, pair);
                });

                markers.push(marker);
            });

            fitMarkers();
        });

        function fitMarkers() {
            if (!markers.length) return;
            if (markers.length === 1) {
                map.flyTo({ center: markers[0].getLngLat(), zoom: 15 });
            } else {
                var bounds = new mapboxgl.LngLatBounds();
                markers.forEach(function (m) { bounds.extend(m.getLngLat()); });
                map.fitBounds(bounds, { padding: 50, maxZoom: 15 });
            }
        }

        function updateAddressFromCoords(lat, lng, pair) {
            var url = 'https://api.mapbox.com/geocoding/v5/mapbox.places/' + lng + ',' + lat + '.json?access_token=' + config.accessToken + '&limit=1';
            fetch(url)
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data.features && data.features.length) {
                        var place = data.features[0].place_name;
                        pair.$address.val(place).trigger('change');
                        if (pair.$search.length) {
                            pair.$search[0].value = place;
                        }
                    }
                })
                .catch(function (err) { console.error('Geocoding error:', err); });
        }

        // Listen to search box 'retrieve' event
        markerInputs.forEach(function (pair) {
            if (pair.$search.length) {
                pair.$search[0].addEventListener('retrieve', function (e) {
                    var feature = e.detail && e.detail.features ? e.detail.features[0] : e.detail;
                    if (!feature) return;

                    var lng = feature.geometry.coordinates[0];
                    var lat = feature.geometry.coordinates[1];
                    var address = feature.properties.full_address || feature.place_name;

                    pair.$lat.val(lat).trigger('change');
                    pair.$lng.val(lng).trigger('change');
                    pair.$address.val(address).trigger('change');

                    // Update marker position on map
                    var idx = markerInputs.indexOf(pair);
                    if (markers[idx]) {
                        markers[idx].setLngLat([lng, lat]);
                    } else {
                        // Create marker if it didn't exist
                        var marker = new mapboxgl.Marker({
                            draggable: true,
                            color: idx === 0 ? '#3b82f6' : '#ef4444'
                        })
                            .setLngLat([lng, lat])
                            .addTo(map);
                        markers[idx] = marker;
                    }
                    fitMarkers();
                });
            }
        });

        map.on('zoomend', function () {
            $field.find('.acf-mapbox-zoom-input').val(Math.round(map.getZoom()));
        });
    }

    function initializeGeocoderField($field) {
        var $search = $field.find('mapbox-search-box');
        var $lat = $field.find('.acf-mapbox-lat-input');
        var $lng = $field.find('.acf-mapbox-lng-input');
        var $address = $field.find('.acf-mapbox-address-input');
        var $zoom = $field.find('.acf-mapbox-zoom-input');

        // Sync initial search box value
        if ($search.length && $address.val()) {
            $search[0].value = $address.val();
        }

        if ($search.length) {
            $search[0].addEventListener('retrieve', function (e) {
                var feature = e.detail && e.detail.features ? e.detail.features[0] : e.detail;
                if (!feature) return;

                var lng = feature.geometry.coordinates[0];
                var lat = feature.geometry.coordinates[1];
                var address = feature.properties.full_address || feature.place_name;

                $lat.val(lat).trigger('change');
                $lng.val(lng).trigger('change');
                $address.val(address).trigger('change');
                $zoom.val(15).trigger('change');
            });
        }
    }

    if (typeof acf !== 'undefined') {
        acf.add_action('ready_field/type=mapbox_map', initializeMapField);
        acf.add_action('append_field/type=mapbox_map', initializeMapField);
        acf.add_action('ready_field/type=mapbox_geocoder', initializeGeocoderField);
        acf.add_action('append_field/type=mapbox_geocoder', initializeGeocoderField);
    }
})(jQuery);
