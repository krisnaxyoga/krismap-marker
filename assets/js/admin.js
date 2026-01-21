/**
 * Admin JavaScript
 */

(function($) {
    'use strict';

    var markerMap = null;
    var markerMarker = null;
    var currentMapSettings = null;

    $(document).ready(function() {
        // Listen for map selection changes - initialize this FIRST
        initMapSelector();

        // Initialize marker location map if settings exist (for editing existing markers)
        if (typeof jmmMarkerMapSettings !== 'undefined' && jmmMarkerMapSettings && jmmMarkerMapSettings.map_type) {
            currentMapSettings = jmmMarkerMapSettings;
            // Show fields and initialize map
            $('#jmm-marker-location-notice').hide();
            $('#jmm-marker-location-fields').show();
            initMarkerMap(jmmMarkerMapSettings);
        }

        // Initialize image uploader
        initImageUploader();
    });

    /**
     * Initialize map selector listener
     */
    function initMapSelector() {
        var $mapSelector = $('#jmm_marker_map');

        // Check if selector exists
        if ($mapSelector.length === 0) {
            return;
        }

        // If map is already selected but no map settings loaded from PHP, trigger AJAX load
        var selectedMapId = $mapSelector.val();
        var hasMapSettings = typeof jmmMarkerMapSettings !== 'undefined' && jmmMarkerMapSettings && jmmMarkerMapSettings.map_type;

        if (selectedMapId && !hasMapSettings) {
            // Trigger the AJAX load for already selected map
            loadMapForMarker(selectedMapId);
        }

        $mapSelector.on('change', function() {
            var mapId = $(this).val();
            loadMapForMarker(mapId);
        });
    }

    /**
     * Load map for marker placement
     */
    function loadMapForMarker(mapId) {
        if (!mapId) {
            // No map selected - show notice, hide fields
            $('#jmm-marker-location-notice').show();
            $('#jmm-marker-location-fields').hide();

            // Destroy existing map
            if (markerMap) {
                markerMap.remove();
                markerMap = null;
                markerMarker = null;
            }
            return;
        }

        // Show loading
        $('#jmm-marker-location-notice').hide();
        $('#jmm-marker-location-fields').show();

        // Destroy existing map first
        if (markerMap) {
            markerMap.remove();
            markerMap = null;
            markerMarker = null;
        }

        $('#jmm-marker-map').html('<p style="text-align:center; padding: 50px;">Loading map...</p>');

        // Get nonce from the form
        var nonce = $('input[name="jmm_marker_nonce"]').val();

        // Fetch map settings via AJAX
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'jmm_get_map_settings',
                map_id: mapId,
                nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    currentMapSettings = response.data;

                    // Reset the container
                    $('#jmm-marker-map').html('');

                    // Wait for DOM to be ready, then initialize map
                    setTimeout(function() {
                        initMarkerMap(response.data);
                    }, 100);
                } else {
                    $('#jmm-marker-map').html('<p style="color: red;">Failed to load map settings: ' + (response.data || 'Unknown error') + '</p>');
                }
            },
            error: function(xhr, status, error) {
                $('#jmm-marker-map').html('<p style="color: red;">Error loading map settings: ' + error + '</p>');
            }
        });
    }

    /**
     * Initialize marker location map
     */
    function initMarkerMap(settings) {
        var $mapContainer = $('#jmm-marker-map');

        if ($mapContainer.length === 0) {
            return;
        }

        // Destroy existing map
        if (markerMap) {
            markerMap.remove();
            markerMap = null;
            markerMarker = null;
        }

        var mapType = settings.map_type || 'openstreetmap';

        if (mapType === 'custom_image' && settings.custom_image) {
            initCustomImageMarkerMap(settings);
        } else {
            initOSMMarkerMap(settings);
        }
    }

    /**
     * Initialize OpenStreetMap for marker selection
     */
    function initOSMMarkerMap(settings) {
        var centerLat = parseFloat(settings.center_lat) || -6.200000;
        var centerLng = parseFloat(settings.center_lng) || 106.816666;
        var zoom = parseInt(settings.zoom) || 13;

        // Default marker position to center
        var markerLat = centerLat;
        var markerLng = centerLng;

        // Check if we have values in the input fields (takes priority)
        var inputLat = parseFloat($('#jmm_marker_lat').val());
        var inputLng = parseFloat($('#jmm_marker_lng').val());
        if (!isNaN(inputLat) && !isNaN(inputLng) && inputLat !== 0 && inputLng !== 0) {
            markerLat = inputLat;
            markerLng = inputLng;
        } else if (typeof jmmMarkerLat !== 'undefined' && jmmMarkerLat !== null) {
            // Use existing marker position from PHP if available
            markerLat = jmmMarkerLat;
            markerLng = jmmMarkerLng;
        }

        markerMap = L.map('jmm-marker-map').setView([markerLat, markerLng], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(markerMap);

        markerMarker = L.marker([markerLat, markerLng], {
            draggable: true
        }).addTo(markerMap);

        // Update coordinates on marker drag
        markerMarker.on('dragend', function(e) {
            var position = markerMarker.getLatLng();
            $('#jmm_marker_lat').val(position.lat.toFixed(6));
            $('#jmm_marker_lng').val(position.lng.toFixed(6));
        });

        // Update marker position on map click
        markerMap.on('click', function(e) {
            markerMarker.setLatLng(e.latlng);
            $('#jmm_marker_lat').val(e.latlng.lat.toFixed(6));
            $('#jmm_marker_lng').val(e.latlng.lng.toFixed(6));
        });

        // Update marker when coordinates are manually changed
        $('#jmm_marker_lat, #jmm_marker_lng').off('change').on('change', function() {
            var newLat = parseFloat($('#jmm_marker_lat').val()) || 0;
            var newLng = parseFloat($('#jmm_marker_lng').val()) || 0;
            if (markerMarker) {
                markerMarker.setLatLng([newLat, newLng]);
                markerMap.setView([newLat, newLng]);
            }
        });

        // Fix map rendering
        setTimeout(function() {
            markerMap.invalidateSize();
        }, 100);
    }

    /**
     * Initialize Custom Image Map for marker selection
     */
    function initCustomImageMarkerMap(settings) {
        var imgBounds = settings.img_bounds || {};
        var south = parseFloat(imgBounds.south) || -11.0;
        var west = parseFloat(imgBounds.west) || 95.0;
        var north = parseFloat(imgBounds.north) || 6.0;
        var east = parseFloat(imgBounds.east) || 141.0;

        var centerLat = (south + north) / 2;
        var centerLng = (west + east) / 2;

        // Default marker position to center
        var markerLat = centerLat;
        var markerLng = centerLng;

        // Check if we have values in the input fields (takes priority)
        var inputLat = parseFloat($('#jmm_marker_lat').val());
        var inputLng = parseFloat($('#jmm_marker_lng').val());
        if (!isNaN(inputLat) && !isNaN(inputLng) && inputLat !== 0 && inputLng !== 0) {
            markerLat = inputLat;
            markerLng = inputLng;
        } else if (typeof jmmMarkerLat !== 'undefined' && jmmMarkerLat !== null) {
            // Use existing marker position from PHP if available
            markerLat = jmmMarkerLat;
            markerLng = jmmMarkerLng;
        }

        var imageBounds = [[south, west], [north, east]];

        markerMap = L.map('jmm-marker-map', {
            crs: L.CRS.EPSG3857,
            minZoom: 1,
            maxZoom: 18,
            maxBoundsViscosity: 0.8
        });

        // Add the custom image overlay
        L.imageOverlay(settings.custom_image, imageBounds).addTo(markerMap);

        // Fit to image bounds with no padding to fill container
        markerMap.fitBounds(imageBounds, {
            padding: [0, 0],
            maxZoom: 18
        });

        // Set max bounds after fitting to prevent panning too far
        markerMap.setMaxBounds(markerMap.getBounds().pad(0.1));

        // Add marker
        markerMarker = L.marker([markerLat, markerLng], {
            draggable: true
        }).addTo(markerMap);

        // Update coordinates on marker drag
        markerMarker.on('dragend', function(e) {
            var position = markerMarker.getLatLng();
            $('#jmm_marker_lat').val(position.lat.toFixed(6));
            $('#jmm_marker_lng').val(position.lng.toFixed(6));
        });

        // Update marker position on map click
        markerMap.on('click', function(e) {
            markerMarker.setLatLng(e.latlng);
            $('#jmm_marker_lat').val(e.latlng.lat.toFixed(6));
            $('#jmm_marker_lng').val(e.latlng.lng.toFixed(6));
        });

        // Update marker when coordinates are manually changed
        $('#jmm_marker_lat, #jmm_marker_lng').off('change').on('change', function() {
            var newLat = parseFloat($('#jmm_marker_lat').val()) || 0;
            var newLng = parseFloat($('#jmm_marker_lng').val()) || 0;
            if (markerMarker) {
                markerMarker.setLatLng([newLat, newLng]);
            }
        });

        // Fix map rendering
        setTimeout(function() {
            markerMap.invalidateSize();
        }, 100);
    }

    /**
     * Initialize WordPress media uploader
     */
    function initImageUploader() {
        var frame;

        $('#jmm-upload-image').on('click', function(e) {
            e.preventDefault();

            if (frame) {
                frame.open();
                return;
            }

            frame = wp.media({
                title: 'Select Marker Image',
                button: {
                    text: 'Use this image'
                },
                multiple: false
            });

            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();

                $('#jmm_marker_image').val(attachment.id);

                var imageUrl = attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
                $('#jmm-image-preview').html('<img src="' + imageUrl + '" style="max-width: 300px; height: auto;">');
                $('#jmm-remove-image').show();
            });

            frame.open();
        });

        $('#jmm-remove-image').on('click', function(e) {
            e.preventDefault();
            $('#jmm_marker_image').val('');
            $('#jmm-image-preview').html('');
            $(this).hide();
        });
    }

})(jQuery);
