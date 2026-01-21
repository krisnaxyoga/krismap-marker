<?php
/**
 * Theme Functions - PHP functions for custom themes
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Display a map by ID
 *
 * Usage in theme files:
 * <?php jmm_display_map(123); ?>
 * <?php jmm_display_map(123, ['height' => 500, 'class' => 'my-custom-class']); ?>
 *
 * @param int   $map_id  The map post ID
 * @param array $args    Optional arguments (height, class, echo)
 * @return string|void   HTML output if echo is false
 */
function jmm_display_map($map_id, $args = []) {
    $defaults = [
        'height' => null,    // Custom height in pixels
        'class'  => '',      // Additional CSS classes
        'echo'   => true,    // Whether to echo or return
    ];

    $args = wp_parse_args($args, $defaults);

    // Build shortcode
    $shortcode = '[jejer_map id="' . absint($map_id) . '"]';
    $output = do_shortcode($shortcode);

    // Wrap with custom class/height if provided
    if (!empty($args['class']) || !empty($args['height'])) {
        $wrapper_class = 'jmm-theme-wrapper';

        if (!empty($args['class'])) {
            $wrapper_class .= ' ' . esc_attr($args['class']);
        }

        $style = '';
        if (!empty($args['height'])) {
            $style = ' style="--jmm-custom-height: ' . absint($args['height']) . 'px;"';
        }

        $output = '<div class="' . esc_attr($wrapper_class) . '"' . $style . '>' . $output . '</div>';
    }

    if ($args['echo']) {
        echo $output;
    } else {
        return $output;
    }
}

/**
 * Get map HTML by ID (alias for jmm_display_map with echo = false)
 *
 * Usage:
 * $map_html = jmm_get_map(123);
 *
 * @param int   $map_id  The map post ID
 * @param array $args    Optional arguments
 * @return string        HTML output
 */
function jmm_get_map($map_id, $args = []) {
    $args['echo'] = false;
    return jmm_display_map($map_id, $args);
}

/**
 * Get all published maps
 *
 * Usage:
 * $maps = jmm_get_maps();
 * foreach ($maps as $map) {
 *     echo $map->post_title;
 * }
 *
 * @param array $args  WP_Query arguments
 * @return array       Array of map post objects
 */
function jmm_get_maps($args = []) {
    $defaults = [
        'post_type'      => 'jmm_map',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
    ];

    $args = wp_parse_args($args, $defaults);

    return get_posts($args);
}

/**
 * Get all markers for a specific map
 *
 * Usage:
 * $markers = jmm_get_markers(123);
 * foreach ($markers as $marker) {
 *     echo $marker['title'] . ': ' . $marker['lat'] . ', ' . $marker['lng'];
 * }
 *
 * @param int $map_id  The map post ID
 * @return array       Array of marker data
 */
function jmm_get_markers($map_id) {
    $markers = get_posts([
        'post_type'      => 'jmm_marker',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'meta_query'     => [
            [
                'key'   => '_jmm_marker_map',
                'value' => absint($map_id),
            ],
        ],
    ]);

    $markers_data = [];

    foreach ($markers as $marker) {
        $image_id = get_post_meta($marker->ID, '_jmm_marker_image', true);

        $markers_data[] = [
            'id'          => $marker->ID,
            'title'       => $marker->post_title,
            'lat'         => get_post_meta($marker->ID, '_jmm_marker_lat', true),
            'lng'         => get_post_meta($marker->ID, '_jmm_marker_lng', true),
            'image_id'    => $image_id,
            'image_url'   => $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '',
            'description' => get_post_meta($marker->ID, '_jmm_marker_description', true),
            'url'         => get_post_meta($marker->ID, '_jmm_marker_url', true),
            'url_text'    => get_post_meta($marker->ID, '_jmm_marker_url_text', true),
        ];
    }

    return $markers_data;
}

/**
 * Get map settings by ID
 *
 * Usage:
 * $settings = jmm_get_map_settings(123);
 * echo 'Center: ' . $settings['center_lat'] . ', ' . $settings['center_lng'];
 *
 * @param int $map_id  The map post ID
 * @return array|false Map settings array or false if not found
 */
function jmm_get_map_settings($map_id) {
    $map = get_post($map_id);

    if (!$map || $map->post_type !== 'jmm_map') {
        return false;
    }

    return [
        'id'         => $map->ID,
        'title'      => $map->post_title,
        'center_lat' => get_post_meta($map_id, '_jmm_center_lat', true) ?: '-6.200000',
        'center_lng' => get_post_meta($map_id, '_jmm_center_lng', true) ?: '106.816666',
        'zoom'       => get_post_meta($map_id, '_jmm_zoom', true) ?: '13',
        'height'     => get_post_meta($map_id, '_jmm_height', true) ?: '400',
        'shortcode'  => '[jejer_map id="' . $map_id . '"]',
    ];
}

/**
 * Check if a map exists and is published
 *
 * @param int $map_id  The map post ID
 * @return bool
 */
function jmm_map_exists($map_id) {
    $map = get_post($map_id);
    return $map && $map->post_type === 'jmm_map' && $map->post_status === 'publish';
}

/**
 * Programmatically create a new marker
 *
 * Usage:
 * $marker_id = jmm_create_marker([
 *     'title'       => 'My Location',
 *     'map_id'      => 123,
 *     'lat'         => -6.200000,
 *     'lng'         => 106.816666,
 *     'description' => 'Description here',
 *     'url'         => 'https://example.com',
 *     'url_text'    => 'Visit Website',
 *     'image_id'    => 456, // Attachment ID
 * ]);
 *
 * @param array $args  Marker data
 * @return int|WP_Error  Marker post ID or WP_Error on failure
 */
function jmm_create_marker($args) {
    $defaults = [
        'title'       => '',
        'map_id'      => 0,
        'lat'         => '',
        'lng'         => '',
        'description' => '',
        'url'         => '',
        'url_text'    => __('Learn More', 'jejer-map-marker'),
        'image_id'    => 0,
    ];

    $args = wp_parse_args($args, $defaults);

    if (empty($args['title']) || empty($args['map_id']) || empty($args['lat']) || empty($args['lng'])) {
        return new WP_Error('missing_data', __('Title, map_id, lat, and lng are required.', 'jejer-map-marker'));
    }

    // Create the marker post
    $marker_id = wp_insert_post([
        'post_title'  => sanitize_text_field($args['title']),
        'post_type'   => 'jmm_marker',
        'post_status' => 'publish',
    ]);

    if (is_wp_error($marker_id)) {
        return $marker_id;
    }

    // Save meta data
    update_post_meta($marker_id, '_jmm_marker_map', absint($args['map_id']));
    update_post_meta($marker_id, '_jmm_marker_lat', sanitize_text_field($args['lat']));
    update_post_meta($marker_id, '_jmm_marker_lng', sanitize_text_field($args['lng']));
    update_post_meta($marker_id, '_jmm_marker_description', sanitize_textarea_field($args['description']));
    update_post_meta($marker_id, '_jmm_marker_url', esc_url_raw($args['url']));
    update_post_meta($marker_id, '_jmm_marker_url_text', sanitize_text_field($args['url_text']));

    if (!empty($args['image_id'])) {
        update_post_meta($marker_id, '_jmm_marker_image', absint($args['image_id']));
    }

    return $marker_id;
}

/**
 * Add custom CSS for theme wrapper height override
 */
function jmm_theme_wrapper_css() {
    ?>
    <style>
        .jmm-theme-wrapper[style*="--jmm-custom-height"] .jmm-map {
            height: var(--jmm-custom-height) !important;
        }
    </style>
    <?php
}
add_action('wp_head', 'jmm_theme_wrapper_css');
