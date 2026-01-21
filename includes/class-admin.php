<?php
/**
 * Admin functionality
 */

if (!defined('ABSPATH')) {
    exit;
}

class JMM_Admin {

    /**
     * Initialize
     */
    public static function init() {
        // Map meta boxes
        add_action('add_meta_boxes', array(__CLASS__, 'add_map_meta_boxes'));
        add_action('save_post_jmm_map', array(__CLASS__, 'save_map_meta'));

        // Marker meta boxes
        add_action('add_meta_boxes', array(__CLASS__, 'add_marker_meta_boxes'));
        add_action('save_post_jmm_marker', array(__CLASS__, 'save_marker_meta'));

        // Add shortcode column to maps list
        add_filter('manage_jmm_map_posts_columns', array(__CLASS__, 'add_map_columns'));
        add_action('manage_jmm_map_posts_custom_column', array(__CLASS__, 'render_map_columns'), 10, 2);

        // Add columns to markers list
        add_filter('manage_jmm_marker_posts_columns', array(__CLASS__, 'add_marker_columns'));
        add_action('manage_jmm_marker_posts_custom_column', array(__CLASS__, 'render_marker_columns'), 10, 2);
        add_filter('manage_edit-jmm_marker_sortable_columns', array(__CLASS__, 'sortable_marker_columns'));

        // Add filter dropdown for markers
        add_action('restrict_manage_posts', array(__CLASS__, 'add_marker_filter_dropdown'));
        add_action('pre_get_posts', array(__CLASS__, 'filter_markers_by_map'));

        // AJAX handler for getting map settings
        add_action('wp_ajax_jmm_get_map_settings', array(__CLASS__, 'ajax_get_map_settings'));
    }

    /**
     * AJAX handler to get map settings
     */
    public static function ajax_get_map_settings() {
        check_ajax_referer('jmm_marker_settings', 'nonce');

        $map_id = isset($_POST['map_id']) ? absint($_POST['map_id']) : 0;

        if (!$map_id) {
            wp_send_json_error('No map ID provided');
        }

        $map = get_post($map_id);
        if (!$map || $map->post_type !== 'jmm_map') {
            wp_send_json_error('Invalid map');
        }

        $custom_image_id = get_post_meta($map_id, '_jmm_custom_image', true);
        $custom_image_url = $custom_image_id ? wp_get_attachment_image_url($custom_image_id, 'full') : '';

        $settings = array(
            'map_type'     => get_post_meta($map_id, '_jmm_map_type', true) ?: 'openstreetmap',
            'center_lat'   => get_post_meta($map_id, '_jmm_center_lat', true) ?: '-6.200000',
            'center_lng'   => get_post_meta($map_id, '_jmm_center_lng', true) ?: '106.816666',
            'zoom'         => get_post_meta($map_id, '_jmm_zoom', true) ?: '13',
            'custom_image' => $custom_image_url,
            'img_bounds'   => array(
                'south' => get_post_meta($map_id, '_jmm_img_bounds_south', true) ?: '-11.0',
                'west'  => get_post_meta($map_id, '_jmm_img_bounds_west', true) ?: '95.0',
                'north' => get_post_meta($map_id, '_jmm_img_bounds_north', true) ?: '6.0',
                'east'  => get_post_meta($map_id, '_jmm_img_bounds_east', true) ?: '141.0',
            ),
        );

        wp_send_json_success($settings);
    }

    /**
     * Add map meta boxes
     */
    public static function add_map_meta_boxes() {
        add_meta_box(
            'jmm_map_settings',
            __('Map Settings', 'jejer-map-marker'),
            array(__CLASS__, 'render_map_settings_meta_box'),
            'jmm_map',
            'normal',
            'high'
        );

        add_meta_box(
            'jmm_map_shortcode',
            __('Shortcode', 'jejer-map-marker'),
            array(__CLASS__, 'render_map_shortcode_meta_box'),
            'jmm_map',
            'side',
            'high'
        );
    }

    /**
     * Render map settings meta box
     */
    public static function render_map_settings_meta_box($post) {
        wp_nonce_field('jmm_map_settings', 'jmm_map_nonce');

        $map_type = get_post_meta($post->ID, '_jmm_map_type', true) ?: 'openstreetmap';
        $custom_image_id = get_post_meta($post->ID, '_jmm_custom_image', true);
        $custom_image_url = $custom_image_id ? wp_get_attachment_image_url($custom_image_id, 'full') : '';
        $center_lat = get_post_meta($post->ID, '_jmm_center_lat', true) ?: '-6.200000';
        $center_lng = get_post_meta($post->ID, '_jmm_center_lng', true) ?: '106.816666';
        $zoom = get_post_meta($post->ID, '_jmm_zoom', true) ?: '13';
        $height = get_post_meta($post->ID, '_jmm_height', true) ?: '400';
        $fit_bounds = get_post_meta($post->ID, '_jmm_fit_bounds', true);

        // Image bounds for custom image map
        $img_bounds_south = get_post_meta($post->ID, '_jmm_img_bounds_south', true) ?: '-11.0';
        $img_bounds_west = get_post_meta($post->ID, '_jmm_img_bounds_west', true) ?: '95.0';
        $img_bounds_north = get_post_meta($post->ID, '_jmm_img_bounds_north', true) ?: '6.0';
        $img_bounds_east = get_post_meta($post->ID, '_jmm_img_bounds_east', true) ?: '141.0';
        ?>
        <table class="form-table">
            <tr>
                <th><label for="jmm_map_type"><?php _e('Map Type', 'jejer-map-marker'); ?></label></th>
                <td>
                    <select id="jmm_map_type" name="jmm_map_type">
                        <option value="openstreetmap" <?php selected($map_type, 'openstreetmap'); ?>><?php _e('OpenStreetMap', 'jejer-map-marker'); ?></option>
                        <option value="custom_image" <?php selected($map_type, 'custom_image'); ?>><?php _e('Custom Image', 'jejer-map-marker'); ?></option>
                    </select>
                    <p class="description"><?php _e('Choose between OpenStreetMap tiles or upload your own custom map image.', 'jejer-map-marker'); ?></p>
                </td>
            </tr>
        </table>

        <!-- Custom Image Settings -->
        <div id="jmm-custom-image-settings" style="<?php echo $map_type !== 'custom_image' ? 'display:none;' : ''; ?>">
            <table class="form-table">
                <tr>
                    <th><label><?php _e('Map Image', 'jejer-map-marker'); ?></label></th>
                    <td>
                        <div id="jmm-custom-image-preview" style="margin-bottom: 10px;">
                            <?php if ($custom_image_url) : ?>
                                <img src="<?php echo esc_url($custom_image_url); ?>" style="max-width: 100%; max-height: 300px; border: 1px solid #ddd;">
                            <?php endif; ?>
                        </div>
                        <input type="hidden" id="jmm_custom_image" name="jmm_custom_image" value="<?php echo esc_attr($custom_image_id); ?>">
                        <button type="button" class="button" id="jmm-upload-custom-image"><?php _e('Select Image', 'jejer-map-marker'); ?></button>
                        <button type="button" class="button" id="jmm-remove-custom-image" <?php echo !$custom_image_id ? 'style="display:none;"' : ''; ?>><?php _e('Remove Image', 'jejer-map-marker'); ?></button>
                        <p class="description"><?php _e('Upload a map image (PNG, JPG). For best results, use a high-resolution image.', 'jejer-map-marker'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Image Geo Bounds', 'jejer-map-marker'); ?></th>
                    <td>
                        <p class="description" style="margin-bottom: 10px;"><?php _e('Define the geographic coordinates that correspond to the corners of your image. Default values are for Indonesia.', 'jejer-map-marker'); ?></p>
                        <table class="widefat" style="max-width: 400px;">
                            <tr>
                                <td colspan="2" style="text-align: center;">
                                    <label><?php _e('North (Top)', 'jejer-map-marker'); ?></label><br>
                                    <input type="text" id="jmm_img_bounds_north" name="jmm_img_bounds_north" value="<?php echo esc_attr($img_bounds_north); ?>" style="width: 100px;">
                                </td>
                            </tr>
                            <tr>
                                <td style="text-align: left;">
                                    <label><?php _e('West (Left)', 'jejer-map-marker'); ?></label><br>
                                    <input type="text" id="jmm_img_bounds_west" name="jmm_img_bounds_west" value="<?php echo esc_attr($img_bounds_west); ?>" style="width: 100px;">
                                </td>
                                <td style="text-align: right;">
                                    <label><?php _e('East (Right)', 'jejer-map-marker'); ?></label><br>
                                    <input type="text" id="jmm_img_bounds_east" name="jmm_img_bounds_east" value="<?php echo esc_attr($img_bounds_east); ?>" style="width: 100px;">
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2" style="text-align: center;">
                                    <label><?php _e('South (Bottom)', 'jejer-map-marker'); ?></label><br>
                                    <input type="text" id="jmm_img_bounds_south" name="jmm_img_bounds_south" value="<?php echo esc_attr($img_bounds_south); ?>" style="width: 100px;">
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Common Settings -->
        <table class="form-table">
            <tr>
                <th><label for="jmm_fit_bounds"><?php _e('Auto Fit All Markers', 'jejer-map-marker'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" id="jmm_fit_bounds" name="jmm_fit_bounds" value="1" <?php checked($fit_bounds, '1'); ?>>
                        <?php _e('Automatically zoom and center map to show all markers', 'jejer-map-marker'); ?>
                    </label>
                    <p class="description"><?php _e('If enabled, the map will auto-adjust to display all markers.', 'jejer-map-marker'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="jmm_height"><?php _e('Map Height (px)', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="number" id="jmm_height" name="jmm_height" value="<?php echo esc_attr($height); ?>" min="200" class="small-text">
                </td>
            </tr>
        </table>

        <!-- OpenStreetMap Settings -->
        <div id="jmm-osm-settings" style="<?php echo $map_type !== 'openstreetmap' ? 'display:none;' : ''; ?>">
            <table class="form-table">
                <tr>
                    <th><label for="jmm_center_lat"><?php _e('Center Latitude', 'jejer-map-marker'); ?></label></th>
                    <td>
                        <input type="text" id="jmm_center_lat" name="jmm_center_lat" value="<?php echo esc_attr($center_lat); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th><label for="jmm_center_lng"><?php _e('Center Longitude', 'jejer-map-marker'); ?></label></th>
                    <td>
                        <input type="text" id="jmm_center_lng" name="jmm_center_lng" value="<?php echo esc_attr($center_lng); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th><label for="jmm_zoom"><?php _e('Default Zoom Level', 'jejer-map-marker'); ?></label></th>
                    <td>
                        <input type="number" id="jmm_zoom" name="jmm_zoom" value="<?php echo esc_attr($zoom); ?>" min="1" max="18" class="small-text">
                        <p class="description"><?php _e('1 = World view, 18 = Street level', 'jejer-map-marker'); ?></p>
                    </td>
                </tr>
            </table>

            <h4><?php _e('Preview - Click to set center position', 'jejer-map-marker'); ?></h4>
            <div id="jmm-map-preview" style="height: 300px; margin-top: 10px;"></div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            var map, marker, imageOverlay;
            var mapType = '<?php echo esc_js($map_type); ?>';

            // Toggle settings based on map type
            $('#jmm_map_type').on('change', function() {
                var type = $(this).val();
                if (type === 'custom_image') {
                    $('#jmm-custom-image-settings').show();
                    $('#jmm-osm-settings').hide();
                } else {
                    $('#jmm-custom-image-settings').hide();
                    $('#jmm-osm-settings').show();
                    initOSMPreview();
                }
            });

            // Custom image uploader
            var customImageFrame;
            $('#jmm-upload-custom-image').on('click', function(e) {
                e.preventDefault();
                if (customImageFrame) {
                    customImageFrame.open();
                    return;
                }
                customImageFrame = wp.media({
                    title: '<?php _e('Select Map Image', 'jejer-map-marker'); ?>',
                    button: { text: '<?php _e('Use this image', 'jejer-map-marker'); ?>' },
                    multiple: false
                });
                customImageFrame.on('select', function() {
                    var attachment = customImageFrame.state().get('selection').first().toJSON();
                    $('#jmm_custom_image').val(attachment.id);
                    $('#jmm-custom-image-preview').html('<img src="' + attachment.url + '" style="max-width: 100%; max-height: 300px; border: 1px solid #ddd;">');
                    $('#jmm-remove-custom-image').show();
                });
                customImageFrame.open();
            });

            $('#jmm-remove-custom-image').on('click', function(e) {
                e.preventDefault();
                $('#jmm_custom_image').val('');
                $('#jmm-custom-image-preview').html('');
                $(this).hide();
            });

            // Initialize OSM preview
            function initOSMPreview() {
                if ($('#jmm-map-preview').length === 0 || $('#jmm-osm-settings').is(':hidden')) return;

                if (map) {
                    map.remove();
                }

                var lat = parseFloat($('#jmm_center_lat').val()) || -6.2;
                var lng = parseFloat($('#jmm_center_lng').val()) || 106.8;
                var zoom = parseInt($('#jmm_zoom').val()) || 13;

                map = L.map('jmm-map-preview').setView([lat, lng], zoom);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                marker = L.marker([lat, lng]).addTo(map);

                map.on('click', function(e) {
                    marker.setLatLng(e.latlng);
                    $('#jmm_center_lat').val(e.latlng.lat.toFixed(6));
                    $('#jmm_center_lng').val(e.latlng.lng.toFixed(6));
                });

                map.on('zoomend', function() {
                    $('#jmm_zoom').val(map.getZoom());
                });
            }

            // Init on load if OSM type
            if (mapType === 'openstreetmap') {
                initOSMPreview();
            }
        });
        </script>
        <?php
    }

    /**
     * Render map shortcode meta box
     */
    public static function render_map_shortcode_meta_box($post) {
        if ($post->post_status === 'publish') {
            ?>
            <p><?php _e('Use this shortcode to display the map:', 'jejer-map-marker'); ?></p>
            <code>[jejer_map id="<?php echo $post->ID; ?>"]</code>
            <p class="description" style="margin-top: 10px;"><?php _e('Copy and paste this shortcode into any page or post.', 'jejer-map-marker'); ?></p>
            <?php
        } else {
            ?>
            <p><?php _e('Publish this map to get the shortcode.', 'jejer-map-marker'); ?></p>
            <?php
        }
    }

    /**
     * Save map meta
     */
    public static function save_map_meta($post_id) {
        if (!isset($_POST['jmm_map_nonce']) || !wp_verify_nonce($_POST['jmm_map_nonce'], 'jmm_map_settings')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = array('center_lat', 'center_lng', 'zoom', 'height');

        foreach ($fields as $field) {
            if (isset($_POST['jmm_' . $field])) {
                update_post_meta($post_id, '_jmm_' . $field, sanitize_text_field($_POST['jmm_' . $field]));
            }
        }

        // Save fit bounds checkbox
        $fit_bounds = isset($_POST['jmm_fit_bounds']) ? '1' : '0';
        update_post_meta($post_id, '_jmm_fit_bounds', $fit_bounds);

        // Save map type
        if (isset($_POST['jmm_map_type'])) {
            update_post_meta($post_id, '_jmm_map_type', sanitize_text_field($_POST['jmm_map_type']));
        }

        // Save custom image
        if (isset($_POST['jmm_custom_image'])) {
            update_post_meta($post_id, '_jmm_custom_image', absint($_POST['jmm_custom_image']));
        }

        // Save image bounds
        $bounds_fields = array('img_bounds_south', 'img_bounds_west', 'img_bounds_north', 'img_bounds_east');
        foreach ($bounds_fields as $field) {
            if (isset($_POST['jmm_' . $field])) {
                update_post_meta($post_id, '_jmm_' . $field, sanitize_text_field($_POST['jmm_' . $field]));
            }
        }
    }

    /**
     * Add marker meta boxes
     */
    public static function add_marker_meta_boxes() {
        add_meta_box(
            'jmm_marker_location',
            __('Marker Location', 'jejer-map-marker'),
            array(__CLASS__, 'render_marker_location_meta_box'),
            'jmm_marker',
            'normal',
            'high'
        );

        add_meta_box(
            'jmm_marker_content',
            __('Popup Content', 'jejer-map-marker'),
            array(__CLASS__, 'render_marker_content_meta_box'),
            'jmm_marker',
            'normal',
            'high'
        );

        add_meta_box(
            'jmm_marker_map',
            __('Assign to Map', 'jejer-map-marker'),
            array(__CLASS__, 'render_marker_map_meta_box'),
            'jmm_marker',
            'side',
            'high'
        );
    }

    /**
     * Render marker location meta box
     */
    public static function render_marker_location_meta_box($post) {
        wp_nonce_field('jmm_marker_settings', 'jmm_marker_nonce');

        $lat = get_post_meta($post->ID, '_jmm_marker_lat', true) ?: '';
        $lng = get_post_meta($post->ID, '_jmm_marker_lng', true) ?: '';
        $selected_map = get_post_meta($post->ID, '_jmm_marker_map', true);

        // Get map settings if a map is selected
        $map_settings = array();
        if ($selected_map) {
            $map_settings = array(
                'map_type'    => get_post_meta($selected_map, '_jmm_map_type', true) ?: 'openstreetmap',
                'center_lat'  => get_post_meta($selected_map, '_jmm_center_lat', true) ?: '-6.200000',
                'center_lng'  => get_post_meta($selected_map, '_jmm_center_lng', true) ?: '106.816666',
                'zoom'        => get_post_meta($selected_map, '_jmm_zoom', true) ?: '13',
                'custom_image' => '',
                'img_bounds'  => array(
                    'south' => get_post_meta($selected_map, '_jmm_img_bounds_south', true) ?: '-11.0',
                    'west'  => get_post_meta($selected_map, '_jmm_img_bounds_west', true) ?: '95.0',
                    'north' => get_post_meta($selected_map, '_jmm_img_bounds_north', true) ?: '6.0',
                    'east'  => get_post_meta($selected_map, '_jmm_img_bounds_east', true) ?: '141.0',
                ),
            );
            $custom_image_id = get_post_meta($selected_map, '_jmm_custom_image', true);
            if ($custom_image_id) {
                $map_settings['custom_image'] = wp_get_attachment_image_url($custom_image_id, 'full');
            }
        }
        ?>
        <div id="jmm-marker-location-notice" style="padding: 15px; background: #fff3cd; border-left: 4px solid #ffc107; margin-bottom: 15px; <?php echo $selected_map ? 'display:none;' : ''; ?>">
            <strong><?php _e('How to set marker location:', 'jejer-map-marker'); ?></strong>
            <ol style="margin: 10px 0 0 20px; padding: 0;">
                <li><?php _e('Select a map from the "Assign to Map" box on the right sidebar', 'jejer-map-marker'); ?></li>
                <li><?php _e('Click "Save Draft" or "Publish" to save your selection', 'jejer-map-marker'); ?></li>
                <li><?php _e('The map preview will appear here for you to set the marker position', 'jejer-map-marker'); ?></li>
            </ol>
        </div>

        <div id="jmm-marker-location-fields" style="<?php echo !$selected_map ? 'display:none;' : ''; ?>">
            <table class="form-table">
                <tr>
                    <th><label for="jmm_marker_lat"><?php _e('Latitude', 'jejer-map-marker'); ?></label></th>
                    <td>
                        <input type="text" id="jmm_marker_lat" name="jmm_marker_lat" value="<?php echo esc_attr($lat); ?>" class="regular-text">
                    </td>
                </tr>
                <tr>
                    <th><label for="jmm_marker_lng"><?php _e('Longitude', 'jejer-map-marker'); ?></label></th>
                    <td>
                        <input type="text" id="jmm_marker_lng" name="jmm_marker_lng" value="<?php echo esc_attr($lng); ?>" class="regular-text">
                    </td>
                </tr>
            </table>

            <h4><?php _e('Click on map to set marker position', 'jejer-map-marker'); ?></h4>
            <div id="jmm-marker-map" style="height: 400px; margin-top: 10px; background: #f0f0f1;"></div>
        </div>

        <script>
        var jmmMarkerMapSettings = <?php echo wp_json_encode($map_settings); ?>;
        var jmmMarkerLat = <?php echo $lat ? floatval($lat) : 'null'; ?>;
        var jmmMarkerLng = <?php echo $lng ? floatval($lng) : 'null'; ?>;
        </script>
        <?php
    }

    /**
     * Render marker content meta box
     */
    public static function render_marker_content_meta_box($post) {
        $image_id = get_post_meta($post->ID, '_jmm_marker_image', true);
        $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
        $description = get_post_meta($post->ID, '_jmm_marker_description', true);
        $link_url = get_post_meta($post->ID, '_jmm_marker_url', true);
        $link_text = get_post_meta($post->ID, '_jmm_marker_url_text', true) ?: __('Learn More', 'jejer-map-marker');

        // Custom popup settings
        $popup_bg_color = get_post_meta($post->ID, '_jmm_popup_bg_color', true) ?: '#ffffff';
        $popup_title_color = get_post_meta($post->ID, '_jmm_popup_title_color', true) ?: '#1a1a1a';
        $popup_text_color = get_post_meta($post->ID, '_jmm_popup_text_color', true) ?: '#666666';
        $popup_btn_color = get_post_meta($post->ID, '_jmm_popup_btn_color', true) ?: '#0073aa';
        $popup_btn_text_color = get_post_meta($post->ID, '_jmm_popup_btn_text_color', true) ?: '#ffffff';
        ?>
        <table class="form-table">
            <tr>
                <th><label><?php _e('Popup Image', 'jejer-map-marker'); ?></label></th>
                <td>
                    <div id="jmm-image-preview">
                        <?php if ($image_url) : ?>
                            <img src="<?php echo esc_url($image_url); ?>" style="max-width: 300px; height: auto;">
                        <?php endif; ?>
                    </div>
                    <input type="hidden" id="jmm_marker_image" name="jmm_marker_image" value="<?php echo esc_attr($image_id); ?>">
                    <button type="button" class="button" id="jmm-upload-image"><?php _e('Select Image', 'jejer-map-marker'); ?></button>
                    <button type="button" class="button" id="jmm-remove-image" <?php echo !$image_id ? 'style="display:none;"' : ''; ?>><?php _e('Remove Image', 'jejer-map-marker'); ?></button>
                </td>
            </tr>
            <tr>
                <th><label for="jmm_marker_description"><?php _e('Description', 'jejer-map-marker'); ?></label></th>
                <td>
                    <textarea id="jmm_marker_description" name="jmm_marker_description" rows="4" class="large-text"><?php echo esc_textarea($description); ?></textarea>
                </td>
            </tr>
            <tr>
                <th><label for="jmm_marker_url"><?php _e('Link URL', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="url" id="jmm_marker_url" name="jmm_marker_url" value="<?php echo esc_url($link_url); ?>" class="large-text" placeholder="https://">
                </td>
            </tr>
            <tr>
                <th><label for="jmm_marker_url_text"><?php _e('Link Text', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="text" id="jmm_marker_url_text" name="jmm_marker_url_text" value="<?php echo esc_attr($link_text); ?>" class="regular-text">
                </td>
            </tr>
        </table>

        <h3 style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;"><?php _e('Popup Style Settings', 'jejer-map-marker'); ?></h3>
        <p class="description"><?php _e('Customize the appearance of this marker\'s popup modal.', 'jejer-map-marker'); ?></p>

        <table class="form-table">
            <tr>
                <th><label for="jmm_popup_bg_color"><?php _e('Background Color', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="color" id="jmm_popup_bg_color" name="jmm_popup_bg_color" value="<?php echo esc_attr($popup_bg_color); ?>">
                    <input type="text" class="jmm-color-text" value="<?php echo esc_attr($popup_bg_color); ?>" data-target="jmm_popup_bg_color" style="width: 80px; margin-left: 5px;">
                </td>
            </tr>
            <tr>
                <th><label for="jmm_popup_title_color"><?php _e('Title Color', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="color" id="jmm_popup_title_color" name="jmm_popup_title_color" value="<?php echo esc_attr($popup_title_color); ?>">
                    <input type="text" class="jmm-color-text" value="<?php echo esc_attr($popup_title_color); ?>" data-target="jmm_popup_title_color" style="width: 80px; margin-left: 5px;">
                </td>
            </tr>
            <tr>
                <th><label for="jmm_popup_text_color"><?php _e('Text Color', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="color" id="jmm_popup_text_color" name="jmm_popup_text_color" value="<?php echo esc_attr($popup_text_color); ?>">
                    <input type="text" class="jmm-color-text" value="<?php echo esc_attr($popup_text_color); ?>" data-target="jmm_popup_text_color" style="width: 80px; margin-left: 5px;">
                </td>
            </tr>
            <tr>
                <th><label for="jmm_popup_btn_color"><?php _e('Button Color', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="color" id="jmm_popup_btn_color" name="jmm_popup_btn_color" value="<?php echo esc_attr($popup_btn_color); ?>">
                    <input type="text" class="jmm-color-text" value="<?php echo esc_attr($popup_btn_color); ?>" data-target="jmm_popup_btn_color" style="width: 80px; margin-left: 5px;">
                </td>
            </tr>
            <tr>
                <th><label for="jmm_popup_btn_text_color"><?php _e('Button Text Color', 'jejer-map-marker'); ?></label></th>
                <td>
                    <input type="color" id="jmm_popup_btn_text_color" name="jmm_popup_btn_text_color" value="<?php echo esc_attr($popup_btn_text_color); ?>">
                    <input type="text" class="jmm-color-text" value="<?php echo esc_attr($popup_btn_text_color); ?>" data-target="jmm_popup_btn_text_color" style="width: 80px; margin-left: 5px;">
                </td>
            </tr>
        </table>

        <script>
        jQuery(document).ready(function($) {
            // Sync color picker with text input
            $('input[type="color"]').on('input', function() {
                $(this).next('.jmm-color-text').val($(this).val());
            });

            $('.jmm-color-text').on('input', function() {
                var target = $(this).data('target');
                var value = $(this).val();
                if (/^#[0-9A-Fa-f]{6}$/.test(value)) {
                    $('#' + target).val(value);
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Render marker map assignment meta box
     */
    public static function render_marker_map_meta_box($post) {
        $selected_map = get_post_meta($post->ID, '_jmm_marker_map', true);
        $is_new_post = $post->post_status === 'auto-draft';

        $maps = get_posts(array(
            'post_type'      => 'jmm_map',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ));
        ?>
        <select name="jmm_marker_map" id="jmm_marker_map" style="width: 100%;">
            <option value=""><?php _e('-- Select Map --', 'jejer-map-marker'); ?></option>
            <?php foreach ($maps as $map) : ?>
                <option value="<?php echo $map->ID; ?>" <?php selected($selected_map, $map->ID); ?>>
                    <?php echo esc_html($map->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description"><?php _e('Select which map this marker belongs to.', 'jejer-map-marker'); ?></p>

        <?php if ($is_new_post && !empty($maps)) : ?>
            <div style="margin-top: 10px; padding: 10px; background: #fff8e5; border-left: 4px solid #ffb900; border-radius: 3px;">
                <strong style="color: #826200;"><?php _e('Important:', 'jejer-map-marker'); ?></strong>
                <p style="margin: 5px 0 0 0; color: #826200; font-size: 12px;">
                    <?php _e('After selecting a map, please click "Save Draft" or "Publish" first to enable the marker location picker below.', 'jejer-map-marker'); ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if (empty($maps)) : ?>
            <p class="description" style="color: #d63638;">
                <?php _e('No maps found. Please create a map first.', 'jejer-map-marker'); ?>
                <a href="<?php echo admin_url('post-new.php?post_type=jmm_map'); ?>"><?php _e('Create Map', 'jejer-map-marker'); ?></a>
            </p>
        <?php endif; ?>
        <?php
    }

    /**
     * Save marker meta
     */
    public static function save_marker_meta($post_id) {
        if (!isset($_POST['jmm_marker_nonce']) || !wp_verify_nonce($_POST['jmm_marker_nonce'], 'jmm_marker_settings')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Location fields
        $location_fields = array('marker_lat', 'marker_lng');
        foreach ($location_fields as $field) {
            if (isset($_POST['jmm_' . $field])) {
                update_post_meta($post_id, '_jmm_' . $field, sanitize_text_field($_POST['jmm_' . $field]));
            }
        }

        // Content fields
        if (isset($_POST['jmm_marker_image'])) {
            update_post_meta($post_id, '_jmm_marker_image', absint($_POST['jmm_marker_image']));
        }

        if (isset($_POST['jmm_marker_description'])) {
            update_post_meta($post_id, '_jmm_marker_description', sanitize_textarea_field($_POST['jmm_marker_description']));
        }

        if (isset($_POST['jmm_marker_url'])) {
            update_post_meta($post_id, '_jmm_marker_url', esc_url_raw($_POST['jmm_marker_url']));
        }

        if (isset($_POST['jmm_marker_url_text'])) {
            update_post_meta($post_id, '_jmm_marker_url_text', sanitize_text_field($_POST['jmm_marker_url_text']));
        }

        // Map assignment
        if (isset($_POST['jmm_marker_map'])) {
            update_post_meta($post_id, '_jmm_marker_map', absint($_POST['jmm_marker_map']));
        }

        // Custom popup style settings
        $color_fields = array('popup_bg_color', 'popup_title_color', 'popup_text_color', 'popup_btn_color', 'popup_btn_text_color');
        foreach ($color_fields as $field) {
            if (isset($_POST['jmm_' . $field])) {
                $color = sanitize_hex_color($_POST['jmm_' . $field]);
                if ($color) {
                    update_post_meta($post_id, '_jmm_' . $field, $color);
                }
            }
        }
    }

    /**
     * Add columns to maps list
     */
    public static function add_map_columns($columns) {
        $new_columns = array();

        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;

            if ($key === 'title') {
                $new_columns['shortcode'] = __('Shortcode', 'jejer-map-marker');
                $new_columns['markers'] = __('Markers', 'jejer-map-marker');
            }
        }

        return $new_columns;
    }

    /**
     * Render map columns
     */
    public static function render_map_columns($column, $post_id) {
        switch ($column) {
            case 'shortcode':
                echo '<code>[jejer_map id="' . $post_id . '"]</code>';
                break;

            case 'markers':
                $markers = get_posts(array(
                    'post_type'      => 'jmm_marker',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                    'meta_query'     => array(
                        array(
                            'key'   => '_jmm_marker_map',
                            'value' => $post_id,
                        ),
                    ),
                ));
                echo count($markers);
                break;
        }
    }

    /**
     * Add columns to markers list
     */
    public static function add_marker_columns($columns) {
        $new_columns = array();

        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;

            if ($key === 'title') {
                $new_columns['assigned_map'] = __('Assigned Map', 'jejer-map-marker');
                $new_columns['coordinates'] = __('Coordinates', 'jejer-map-marker');
            }
        }

        return $new_columns;
    }

    /**
     * Render marker columns
     */
    public static function render_marker_columns($column, $post_id) {
        switch ($column) {
            case 'assigned_map':
                $map_id = get_post_meta($post_id, '_jmm_marker_map', true);
                if ($map_id) {
                    $map = get_post($map_id);
                    if ($map) {
                        echo '<a href="' . get_edit_post_link($map_id) . '">' . esc_html($map->post_title) . '</a>';
                    } else {
                        echo '<span style="color: #999;">' . __('(Map deleted)', 'jejer-map-marker') . '</span>';
                    }
                } else {
                    echo '<span style="color: #d63638;">' . __('Not assigned', 'jejer-map-marker') . '</span>';
                }
                break;

            case 'coordinates':
                $lat = get_post_meta($post_id, '_jmm_marker_lat', true);
                $lng = get_post_meta($post_id, '_jmm_marker_lng', true);
                if ($lat && $lng) {
                    echo '<code>' . esc_html($lat) . ', ' . esc_html($lng) . '</code>';
                } else {
                    echo '<span style="color: #999;">—</span>';
                }
                break;
        }
    }

    /**
     * Add filter dropdown for markers by map
     */
    public static function add_marker_filter_dropdown() {
        global $typenow;

        if ($typenow !== 'jmm_marker') {
            return;
        }

        $maps = get_posts(array(
            'post_type'      => 'jmm_map',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ));

        if (empty($maps)) {
            return;
        }

        $selected = isset($_GET['jmm_filter_map']) ? absint($_GET['jmm_filter_map']) : 0;
        ?>
        <select name="jmm_filter_map">
            <option value=""><?php _e('All Maps', 'jejer-map-marker'); ?></option>
            <?php foreach ($maps as $map) : ?>
                <option value="<?php echo $map->ID; ?>" <?php selected($selected, $map->ID); ?>>
                    <?php echo esc_html($map->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    /**
     * Filter markers query by selected map
     */
    public static function filter_markers_by_map($query) {
        global $pagenow, $typenow;

        if (!is_admin() || $pagenow !== 'edit.php' || $typenow !== 'jmm_marker') {
            return;
        }

        if (!isset($_GET['jmm_filter_map']) || empty($_GET['jmm_filter_map'])) {
            return;
        }

        $map_id = absint($_GET['jmm_filter_map']);

        $query->set('meta_query', array(
            array(
                'key'   => '_jmm_marker_map',
                'value' => $map_id,
            ),
        ));
    }

    /**
     * Make marker columns sortable
     */
    public static function sortable_marker_columns($columns) {
        $columns['assigned_map'] = 'assigned_map';
        return $columns;
    }
}
