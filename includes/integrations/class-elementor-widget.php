<?php
/**
 * Elementor Widget Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register Elementor Widget
 */
function jmm_register_elementor_widget($widgets_manager) {
    require_once JMM_PLUGIN_DIR . 'includes/integrations/class-elementor-map-widget.php';
    $widgets_manager->register(new JMM_Elementor_Map_Widget());
}
add_action('elementor/widgets/register', 'jmm_register_elementor_widget');

/**
 * Register Elementor Widget Category
 */
function jmm_add_elementor_widget_category($elements_manager) {
    $elements_manager->add_category(
        'jejer-map-marker',
        [
            'title' => __('Jejer Map Marker', 'jejer-map-marker'),
            'icon'  => 'fa fa-map-marker',
        ]
    );
}
add_action('elementor/elements/categories_registered', 'jmm_add_elementor_widget_category');
