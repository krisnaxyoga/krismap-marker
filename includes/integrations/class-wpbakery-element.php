<?php
/**
 * WPBakery Page Builder Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register WPBakery Element
 */
function jmm_register_wpbakery_element() {
    // Check if WPBakery is active
    if (!defined('WPB_VC_VERSION')) {
        return;
    }

    // Get all maps for dropdown
    $maps = get_posts([
        'post_type'      => 'jmm_map',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);

    $map_options = ['' => __('-- Select Map --', 'jejer-map-marker')];
    foreach ($maps as $map) {
        $map_options[$map->ID] = $map->post_title;
    }

    // Register element
    vc_map([
        'name'        => __('Jejer Map', 'jejer-map-marker'),
        'base'        => 'jejer_map',
        'description' => __('Display interactive map with markers', 'jejer-map-marker'),
        'category'    => __('Content', 'jejer-map-marker'),
        'icon'        => 'dashicons dashicons-location-alt',
        'params'      => [
            [
                'type'        => 'dropdown',
                'heading'     => __('Select Map', 'jejer-map-marker'),
                'param_name'  => 'id',
                'value'       => array_flip($map_options),
                'description' => __('Choose which map to display.', 'jejer-map-marker'),
                'admin_label' => true,
            ],
            [
                'type'        => 'textfield',
                'heading'     => __('Custom Height (px)', 'jejer-map-marker'),
                'param_name'  => 'height',
                'value'       => '',
                'description' => __('Override the default map height. Leave empty to use map settings.', 'jejer-map-marker'),
            ],
            [
                'type'        => 'textfield',
                'heading'     => __('Extra CSS Class', 'jejer-map-marker'),
                'param_name'  => 'el_class',
                'value'       => '',
                'description' => __('Add custom CSS class to the map wrapper.', 'jejer-map-marker'),
            ],
            [
                'type'       => 'css_editor',
                'heading'    => __('CSS Box', 'jejer-map-marker'),
                'param_name' => 'css',
                'group'      => __('Design Options', 'jejer-map-marker'),
            ],
        ],
    ]);
}
add_action('vc_before_init', 'jmm_register_wpbakery_element');

/**
 * Custom shortcode handler for WPBakery with additional parameters
 */
function jmm_wpbakery_shortcode_handler($atts, $content = null) {
    $atts = shortcode_atts([
        'id'       => '',
        'height'   => '',
        'el_class' => '',
        'css'      => '',
    ], $atts, 'jejer_map');

    if (empty($atts['id'])) {
        return '';
    }

    // Get the base shortcode output
    $output = do_shortcode('[jejer_map id="' . esc_attr($atts['id']) . '"]');

    // Add wrapper with custom classes if provided
    if (!empty($atts['el_class']) || !empty($atts['css']) || !empty($atts['height'])) {
        $wrapper_class = 'jmm-wpbakery-wrapper';

        if (!empty($atts['el_class'])) {
            $wrapper_class .= ' ' . esc_attr($atts['el_class']);
        }

        // Add Visual Composer CSS class
        if (function_exists('vc_shortcode_custom_css_class') && !empty($atts['css'])) {
            $wrapper_class .= ' ' . vc_shortcode_custom_css_class($atts['css'], ' ');
        }

        $style = '';
        if (!empty($atts['height'])) {
            $height = absint($atts['height']);
            $style = ' style="--jmm-custom-height: ' . $height . 'px;"';
        }

        $output = '<div class="' . esc_attr($wrapper_class) . '"' . $style . '>' . $output . '</div>';
    }

    return $output;
}

/**
 * Add custom CSS for WPBakery height override
 */
function jmm_wpbakery_custom_css() {
    ?>
    <style>
        .jmm-wpbakery-wrapper[style*="--jmm-custom-height"] .jmm-map {
            height: var(--jmm-custom-height) !important;
        }
    </style>
    <?php
}
add_action('wp_head', 'jmm_wpbakery_custom_css');
