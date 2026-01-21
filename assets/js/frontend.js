/**
 * Frontend JavaScript
 */

(function() {
    'use strict';

    // Store markers data for popup modal
    var markersDataStore = {};

    document.addEventListener('DOMContentLoaded', function() {
        initAllMaps();
        initFullscreenModal();
        initMarkerPopupModal();
    });

    /**
     * Initialize all maps on the page
     */
    function initAllMaps() {
        var mapContainers = document.querySelectorAll('.jmm-map');

        mapContainers.forEach(function(container) {
            initMap(container);
        });
    }

    /**
     * Initialize a single map
     */
    function initMap(container) {
        var mapType = container.dataset.mapType || 'openstreetmap';
        var centerLat = parseFloat(container.dataset.centerLat) || -6.200000;
        var centerLng = parseFloat(container.dataset.centerLng) || 106.816666;
        var zoom = parseInt(container.dataset.zoom) || 13;
        var fitBounds = container.dataset.fitBounds === 'true';
        var customImage = container.dataset.customImage || '';
        var imgBounds = null;
        var markersData = [];

        try {
            markersData = JSON.parse(container.dataset.markers) || [];
        } catch (e) {
            console.error('Failed to parse markers data:', e);
        }

        try {
            imgBounds = JSON.parse(container.dataset.imgBounds) || null;
        } catch (e) {
            console.error('Failed to parse image bounds:', e);
        }

        var map;

        if (mapType === 'custom_image' && customImage && imgBounds) {
            // Custom Image Map
            map = initCustomImageMap(container, customImage, imgBounds, fitBounds);
        } else {
            // OpenStreetMap
            map = initOpenStreetMap(container, centerLat, centerLng, zoom);
        }

        // Collect marker bounds
        var bounds = [];

        // Add markers
        markersData.forEach(function(markerData) {
            var marker = addMarker(map, markerData);
            if (marker && markerData.lat && markerData.lng) {
                bounds.push([parseFloat(markerData.lat), parseFloat(markerData.lng)]);
            }
        });

        // Auto fit to show all markers if enabled and markers exist
        if (fitBounds && bounds.length > 0 && mapType !== 'custom_image') {
            setTimeout(function() {
                if (bounds.length === 1) {
                    map.setView(bounds[0], 15);
                } else {
                    map.fitBounds(bounds, {
                        padding: [50, 50],
                        maxZoom: 16
                    });
                }
            }, 150);
        }

        // Fix map rendering issues
        setTimeout(function() {
            map.invalidateSize();
        }, 100);
    }

    /**
     * Initialize OpenStreetMap
     */
    function initOpenStreetMap(container, centerLat, centerLng, zoom) {
        var map = L.map(container.id).setView([centerLat, centerLng], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        return map;
    }

    /**
     * Initialize Custom Image Map
     */
    function initCustomImageMap(container, imageUrl, imgBounds, fitBoundsOption, isModal) {
        // Parse bounds
        var south = parseFloat(imgBounds.south) || -11.0;
        var west = parseFloat(imgBounds.west) || 95.0;
        var north = parseFloat(imgBounds.north) || 6.0;
        var east = parseFloat(imgBounds.east) || 141.0;

        // Create bounds for the image
        var imageBounds = [[south, west], [north, east]];

        // For modal, set a unique ID
        var mapId = container.id;
        if (isModal) {
            mapId = 'jmm-modal-map-instance';
            container.id = mapId;
        }

        // Initialize map with CRS for image overlay
        var map = L.map(mapId, {
            crs: L.CRS.EPSG3857,
            minZoom: 1,
            maxZoom: 18,
            maxBoundsViscosity: 0.8
        });

        // Add the image overlay
        L.imageOverlay(imageUrl, imageBounds).addTo(map);

        // Fit the map to the image bounds - fill the container
        map.fitBounds(imageBounds, {
            padding: [0, 0],
            maxZoom: 18
        });

        // Set max bounds after fitting to prevent panning too far
        map.setMaxBounds(map.getBounds().pad(0.1));

        return map;
    }

    /**
     * Add a marker to the map
     */
    function addMarker(map, data) {
        if (!data.lat || !data.lng) {
            return;
        }

        var lat = parseFloat(data.lat);
        var lng = parseFloat(data.lng);

        var marker = L.marker([lat, lng]).addTo(map);

        // Store marker data for modal popup
        var markerId = 'marker-' + data.id;
        markersDataStore[markerId] = data;

        // On marker click, open modal popup instead of default popup
        marker.on('click', function() {
            openMarkerPopupModal(data);
        });

        return marker;
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        if (!text) return '';

        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Initialize marker popup modal
     */
    function initMarkerPopupModal() {
        // Create modal HTML if not exists
        if (!document.getElementById('jmm-marker-popup-modal')) {
            var modalHtml = '<div id="jmm-marker-popup-modal" class="jmm-marker-modal">' +
                '<div class="jmm-marker-modal-overlay"></div>' +
                '<div class="jmm-marker-modal-content">' +
                '<button class="jmm-marker-modal-close" aria-label="Close">&times;</button>' +
                '<div class="jmm-marker-modal-body"></div>' +
                '</div>' +
                '</div>';
            document.body.insertAdjacentHTML('beforeend', modalHtml);

            // Close modal events
            var modal = document.getElementById('jmm-marker-popup-modal');
            var closeBtn = modal.querySelector('.jmm-marker-modal-close');
            var overlay = modal.querySelector('.jmm-marker-modal-overlay');

            closeBtn.addEventListener('click', closeMarkerPopupModal);
            overlay.addEventListener('click', closeMarkerPopupModal);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('jmm-marker-modal-open')) {
                    closeMarkerPopupModal();
                }
            });
        }
    }

    /**
     * Open marker popup modal
     */
    function openMarkerPopupModal(data) {
        var modal = document.getElementById('jmm-marker-popup-modal');
        var modalBody = modal.querySelector('.jmm-marker-modal-body');
        var modalContent = modal.querySelector('.jmm-marker-modal-content');

        // Get popup style settings
        var style = data.popup_style || {};
        var bgColor = style.bg_color || '#ffffff';
        var titleColor = style.title_color || '#1a1a1a';
        var textColor = style.text_color || '#666666';
        var btnColor = style.btn_color || '#0073aa';
        var btnTextColor = style.btn_text_color || '#ffffff';

        // Apply custom styles to modal content
        modalContent.style.backgroundColor = bgColor;

        // Build modal content HTML
        var html = '';

        // Image (use large version for modal)
        if (data.image_large || data.image) {
            html += '<div class="jmm-marker-modal-image">';
            html += '<img src="' + escapeHtml(data.image_large || data.image) + '" alt="' + escapeHtml(data.title) + '">';
            html += '</div>';
        }

        // Content
        html += '<div class="jmm-marker-modal-info">';

        // Title
        if (data.title) {
            html += '<h3 class="jmm-marker-modal-title" style="color: ' + escapeHtml(titleColor) + ';">' + escapeHtml(data.title) + '</h3>';
        }

        // Description
        if (data.description) {
            html += '<p class="jmm-marker-modal-description" style="color: ' + escapeHtml(textColor) + ';">' + escapeHtml(data.description) + '</p>';
        }

        // Link button
        if (data.url) {
            html += '<a href="' + escapeHtml(data.url) + '" class="jmm-marker-modal-btn" target="_blank" rel="noopener noreferrer" style="background-color: ' + escapeHtml(btnColor) + '; color: ' + escapeHtml(btnTextColor) + ';">' + escapeHtml(data.url_text || 'Learn More') + '</a>';
        }

        html += '</div>';

        modalBody.innerHTML = html;

        // Show modal
        modal.classList.add('jmm-marker-modal-open');
        document.body.style.overflow = 'hidden';
    }

    /**
     * Close marker popup modal
     */
    function closeMarkerPopupModal() {
        var modal = document.getElementById('jmm-marker-popup-modal');
        modal.classList.remove('jmm-marker-modal-open');
        document.body.style.overflow = '';
    }

    /**
     * Initialize fullscreen modal functionality
     */
    function initFullscreenModal() {
        // Create modal HTML if not exists
        if (!document.getElementById('jmm-fullscreen-modal')) {
            var modalHtml = '<div id="jmm-fullscreen-modal" class="jmm-modal">' +
                '<div class="jmm-modal-content">' +
                '<button class="jmm-modal-close" aria-label="Close">&times;</button>' +
                '<div id="jmm-modal-map" class="jmm-modal-map"></div>' +
                '</div>' +
                '</div>';
            document.body.insertAdjacentHTML('beforeend', modalHtml);

            // Close modal events
            var modal = document.getElementById('jmm-fullscreen-modal');
            var closeBtn = modal.querySelector('.jmm-modal-close');

            closeBtn.addEventListener('click', closeFullscreenModal);

            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeFullscreenModal();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('jmm-modal-open')) {
                    closeFullscreenModal();
                }
            });
        }

        // Add fullscreen buttons to all maps
        var mapWrappers = document.querySelectorAll('.jmm-map-wrapper');
        mapWrappers.forEach(function(wrapper) {
            if (!wrapper.querySelector('.jmm-fullscreen-btn')) {
                var btn = document.createElement('button');
                btn.className = 'jmm-fullscreen-btn';
                btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>';
                btn.setAttribute('aria-label', 'Fullscreen');
                btn.setAttribute('title', 'View fullscreen');

                var mapContainer = wrapper.querySelector('.jmm-map');
                btn.addEventListener('click', function() {
                    openFullscreenModal(mapContainer);
                });

                wrapper.style.position = 'relative';
                wrapper.appendChild(btn);
            }
        });
    }

    /**
     * Open fullscreen modal with map
     */
    function openFullscreenModal(sourceMapContainer) {
        var modal = document.getElementById('jmm-fullscreen-modal');
        var modalMapContainer = document.getElementById('jmm-modal-map');

        // Get data from source map
        var mapType = sourceMapContainer.dataset.mapType || 'openstreetmap';
        var centerLat = parseFloat(sourceMapContainer.dataset.centerLat) || -6.200000;
        var centerLng = parseFloat(sourceMapContainer.dataset.centerLng) || 106.816666;
        var zoom = parseInt(sourceMapContainer.dataset.zoom) || 13;
        var fitBounds = sourceMapContainer.dataset.fitBounds === 'true';
        var customImage = sourceMapContainer.dataset.customImage || '';
        var imgBounds = null;
        var markersData = [];

        try {
            markersData = JSON.parse(sourceMapContainer.dataset.markers) || [];
        } catch (e) {
            console.error('Failed to parse markers data:', e);
        }

        try {
            imgBounds = JSON.parse(sourceMapContainer.dataset.imgBounds) || null;
        } catch (e) {
            console.error('Failed to parse image bounds:', e);
        }

        // Show modal
        modal.classList.add('jmm-modal-open');
        document.body.style.overflow = 'hidden';

        // Clear previous map
        modalMapContainer.innerHTML = '';

        // Create map in modal
        var map;
        if (mapType === 'custom_image' && customImage && imgBounds) {
            map = initCustomImageMap(modalMapContainer, customImage, imgBounds, fitBounds, true);
        } else {
            map = initOpenStreetMapModal(modalMapContainer, centerLat, centerLng, zoom);
        }

        // Store map reference for cleanup
        modal.mapInstance = map;

        // Collect marker bounds
        var bounds = [];

        // Add markers
        markersData.forEach(function(markerData) {
            var marker = addMarker(map, markerData);
            if (marker && markerData.lat && markerData.lng) {
                bounds.push([parseFloat(markerData.lat), parseFloat(markerData.lng)]);
            }
        });

        // Auto fit to show all markers if enabled and markers exist
        if (fitBounds && bounds.length > 0 && mapType !== 'custom_image') {
            setTimeout(function() {
                if (bounds.length === 1) {
                    map.setView(bounds[0], 15);
                } else {
                    map.fitBounds(bounds, {
                        padding: [50, 50],
                        maxZoom: 16
                    });
                }
            }, 150);
        }

        // Fix map rendering
        setTimeout(function() {
            map.invalidateSize();
        }, 100);
    }

    /**
     * Initialize OpenStreetMap for modal
     */
    function initOpenStreetMapModal(container, centerLat, centerLng, zoom) {
        // Generate unique ID for modal map
        var mapId = 'jmm-modal-map-instance';
        container.id = mapId;

        var map = L.map(mapId).setView([centerLat, centerLng], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        return map;
    }

    /**
     * Close fullscreen modal
     */
    function closeFullscreenModal() {
        var modal = document.getElementById('jmm-fullscreen-modal');

        // Destroy map instance
        if (modal.mapInstance) {
            modal.mapInstance.remove();
            modal.mapInstance = null;
        }

        modal.classList.remove('jmm-modal-open');
        document.body.style.overflow = '';

        // Clear map container
        var modalMapContainer = document.getElementById('jmm-modal-map');
        modalMapContainer.innerHTML = '';
    }

})();
