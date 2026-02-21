(function ($) {
    function initializeMaps() {
        $('.acf-mapbox-map-frontend').each(function () {
            var $container = $(this);
            if ($container.data('mapbox-initialized')) return;

            var config = $container.data('config');
            if (!config || !config.markers || !config.markers.length) return;

            if (typeof mapboxgl === 'undefined' || typeof mapbox_field_data === 'undefined') {
                console.error('ACF Mapbox: Mapbox GL or field data missing.');
                return;
            }

            mapboxgl.accessToken = mapbox_field_data.accessToken;

            var map = new mapboxgl.Map({
                container: this,
                style: config.style || 'mapbox://styles/mapbox/satellite-streets-v12',
                center: [config.markers[0].lng, config.markers[0].lat],
                zoom: config.zoom || 12
            });

            var bounds = new mapboxgl.LngLatBounds();
            var hasValidMarkers = false;

            config.markers.forEach(function (markerObj) {
                var lat = parseFloat(markerObj.lat);
                var lng = parseFloat(markerObj.lng);
                if (isNaN(lat) || isNaN(lng)) return;

                var markerConfig = {};
                if (markerObj.element) {
                    markerConfig.element = markerObj.element;
                }

                var marker = new mapboxgl.Marker(markerConfig)
                    .setLngLat([lng, lat])
                    .addTo(map);

                if (markerObj.title || markerObj.image || markerObj.link) {
                    var popupHtml = '<div class="acf-mapbox-popup">';
                    if (markerObj.image) {
                        popupHtml += '<img src="' + markerObj.image + '" style="max-width:100%;height:auto;margin-bottom:5px;">';
                    }
                    if (markerObj.title) {
                        popupHtml += '<strong>' + markerObj.title + '</strong>';
                    }
                    if (markerObj.link) {
                        popupHtml += '<br><a href="' + markerObj.link + '" target="_blank">' + (markerObj.link_label || 'View Details') + '</a>';
                    }
                    popupHtml += '</div>';
                    marker.setPopup(new mapboxgl.Popup({ offset: 25 }).setHTML(popupHtml));
                }

                bounds.extend([lng, lat]);
                hasValidMarkers = true;
            });

            if (hasValidMarkers) {
                if (config.markers.length > 1) {
                    map.fitBounds(bounds, { padding: 50, maxZoom: 15, animate: false });
                } else {
                    map.setCenter([config.markers[0].lng, config.markers[0].lat]);
                    map.setZoom(config.zoom || 12);
                }
            }

            map.addControl(new mapboxgl.NavigationControl());
            map.scrollZoom.disable();

            $container.data('mapbox-initialized', true);

            // Trigger resize to fix issues with hidden containers
            setTimeout(function () {
                map.resize();
            }, 500);
        });
    }

    $(document).ready(function () {
        initializeMaps();
    });

    // Support for dynamic content (e.g., AJAX faceting)
    $(document).on('ajaxComplete', function () {
        initializeMaps();
    });

})(jQuery);