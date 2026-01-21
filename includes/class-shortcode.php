<?php
/**
 * Shortcode functionality
 */

if (!defined('ABSPATH')) {
    exit;
}

class JMM_Shortcode {

    /**
     * Initialize
     */
    public static function init() {
        add_shortcode('jejer_map', array(__CLASS__, 'render_map'));
    }

    /**
     * Render map shortcode
     */
    public static function render_map($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
        ), $atts, 'jejer_map');

        $map_id = absint($atts['id']);

        if (!$map_id) {
            return '<p>' . __('Map ID is required.', 'jejer-map-marker') . '</p>';
        }

        $map = get_post($map_id);

        if (!$map || $map->post_type !== 'jmm_map' || $map->post_status !== 'publish') {
            return '<p>' . __('Map not found.', 'jejer-map-marker') . '</p>';
        }

        // Enqueue assets
        jmm_enqueue_frontend_assets();

        // Get map settings
        $map_type = get_post_meta($map_id, '_jmm_map_type', true) ?: 'openstreetmap';
        $center_lat = get_post_meta($map_id, '_jmm_center_lat', true) ?: '-6.200000';
        $center_lng = get_post_meta($map_id, '_jmm_center_lng', true) ?: '106.816666';
        $zoom = get_post_meta($map_id, '_jmm_zoom', true) ?: '13';
        $height = get_post_meta($map_id, '_jmm_height', true) ?: '400';
        $fit_bounds = get_post_meta($map_id, '_jmm_fit_bounds', true) === '1' ? 'true' : 'false';

        // Custom image settings
        $custom_image_id = get_post_meta($map_id, '_jmm_custom_image', true);
        $custom_image_url = $custom_image_id ? wp_get_attachment_image_url($custom_image_id, 'full') : '';
        $img_bounds = array(
            'south' => get_post_meta($map_id, '_jmm_img_bounds_south', true) ?: '-11.0',
            'west'  => get_post_meta($map_id, '_jmm_img_bounds_west', true) ?: '95.0',
            'north' => get_post_meta($map_id, '_jmm_img_bounds_north', true) ?: '6.0',
            'east'  => get_post_meta($map_id, '_jmm_img_bounds_east', true) ?: '141.0',
        );

        // Get markers for this map
        $markers = get_posts(array(
            'post_type'      => 'jmm_marker',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'   => '_jmm_marker_map',
                    'value' => $map_id,
                ),
            ),
        ));

        $markers_data = array();

        foreach ($markers as $marker) {
            $image_id = get_post_meta($marker->ID, '_jmm_marker_image', true);
            $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
            // Get large image for modal popup
            $image_large_url = $image_id ? wp_get_attachment_image_url($image_id, 'large') : '';

            $markers_data[] = array(
                'id'          => $marker->ID,
                'title'       => $marker->post_title,
                'lat'         => get_post_meta($marker->ID, '_jmm_marker_lat', true),
                'lng'         => get_post_meta($marker->ID, '_jmm_marker_lng', true),
                'image'       => $image_url,
                'image_large' => $image_large_url,
                'description' => get_post_meta($marker->ID, '_jmm_marker_description', true),
                'url'         => get_post_meta($marker->ID, '_jmm_marker_url', true),
                'url_text'    => get_post_meta($marker->ID, '_jmm_marker_url_text', true) ?: __('Learn More', 'jejer-map-marker'),
                // Custom popup style settings
                'popup_style' => array(
                    'bg_color'        => get_post_meta($marker->ID, '_jmm_popup_bg_color', true) ?: '#ffffff',
                    'title_color'     => get_post_meta($marker->ID, '_jmm_popup_title_color', true) ?: '#1a1a1a',
                    'text_color'      => get_post_meta($marker->ID, '_jmm_popup_text_color', true) ?: '#666666',
                    'btn_color'       => get_post_meta($marker->ID, '_jmm_popup_btn_color', true) ?: '#0073aa',
                    'btn_text_color'  => get_post_meta($marker->ID, '_jmm_popup_btn_text_color', true) ?: '#ffffff',
                ),
            );
        }

        // Generate unique ID for this map instance
        $unique_id = 'jmm-map-' . $map_id . '-' . wp_rand(1000, 9999);

        ob_start();
        ?>
        <div class="jmm-map-wrapper">
            <div id="<?php echo esc_attr($unique_id); ?>"
                 class="jmm-map"
                 data-map-type="<?php echo esc_attr($map_type); ?>"
                 data-center-lat="<?php echo esc_attr($center_lat); ?>"
                 data-center-lng="<?php echo esc_attr($center_lng); ?>"
                 data-zoom="<?php echo esc_attr($zoom); ?>"
                 data-fit-bounds="<?php echo esc_attr($fit_bounds); ?>"
                 data-custom-image="<?php echo esc_url($custom_image_url); ?>"
                 data-img-bounds="<?php echo esc_attr(wp_json_encode($img_bounds)); ?>"
                 data-markers="<?php echo esc_attr(wp_json_encode($markers_data)); ?>"
                 style="height: <?php echo esc_attr($height); ?>px;">
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
