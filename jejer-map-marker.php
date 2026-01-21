<?php
/**
 * Plugin Name: KrisMap Marker
 * Plugin URI: https://nusapenidatech.com/
 * Description: Plugin untuk menampilkan map dengan marker yang bisa diklik. Support multiple maps dengan popup berisi gambar, deskripsi, dan URL.
 * Version: 1.0.0
 * Author: Developer
 * License: GPL v2 or later
 * Text Domain: Krismap-marker
 */

if (!defined('ABSPATH')) {
    exit;
}

define('JMM_VERSION', '1.0.0');
define('JMM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('JMM_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include files
require_once JMM_PLUGIN_DIR . 'includes/class-post-types.php';
require_once JMM_PLUGIN_DIR . 'includes/class-admin.php';
require_once JMM_PLUGIN_DIR . 'includes/class-shortcode.php';

// Theme functions (always load - provides PHP functions for custom themes)
require_once JMM_PLUGIN_DIR . 'includes/integrations/class-theme-functions.php';

/**
 * Initialize plugin
 */
function jmm_init() {
    // Register post types
    JMM_Post_Types::init();

    // Initialize admin
    if (is_admin()) {
        JMM_Admin::init();
    }

    // Initialize shortcode
    JMM_Shortcode::init();

    // Load Elementor integration
    if (did_action('elementor/loaded')) {
        require_once JMM_PLUGIN_DIR . 'includes/integrations/class-elementor-widget.php';
    }

    // Load WPBakery integration
    if (defined('WPB_VC_VERSION')) {
        require_once JMM_PLUGIN_DIR . 'includes/integrations/class-wpbakery-element.php';
    }
}
add_action('plugins_loaded', 'jmm_init');

/**
 * Enqueue frontend assets
 */
function jmm_enqueue_frontend_assets() {
    // Leaflet CSS
    wp_enqueue_style(
        'leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
        array(),
        '1.9.4'
    );

    // Plugin CSS
    wp_enqueue_style(
        'jmm-frontend',
        JMM_PLUGIN_URL . 'assets/css/frontend.css',
        array('leaflet'),
        JMM_VERSION
    );

    // Leaflet JS
    wp_enqueue_script(
        'leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
        array(),
        '1.9.4',
        true
    );

    // Plugin JS
    wp_enqueue_script(
        'jmm-frontend',
        JMM_PLUGIN_URL . 'assets/js/frontend.js',
        array('leaflet'),
        JMM_VERSION,
        true
    );
}

/**
 * Enqueue admin assets
 */
function jmm_enqueue_admin_assets($hook) {
    global $post_type, $pagenow;

    // Check for post-new.php with post_type parameter
    $current_post_type = $post_type;
    if (empty($current_post_type) && isset($_GET['post_type'])) {
        $current_post_type = sanitize_text_field($_GET['post_type']);
    }

    // Load for both map and marker post types
    if (!in_array($current_post_type, ['jmm_marker', 'jmm_map'])) {
        return;
    }

    // Leaflet CSS
    wp_enqueue_style(
        'leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
        array(),
        '1.9.4'
    );

    // Admin CSS
    wp_enqueue_style(
        'jmm-admin',
        JMM_PLUGIN_URL . 'assets/css/admin.css',
        array('leaflet'),
        JMM_VERSION
    );

    // WordPress media uploader
    wp_enqueue_media();

    // Leaflet JS
    wp_enqueue_script(
        'leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
        array(),
        '1.9.4',
        true
    );

    // Admin JS
    wp_enqueue_script(
        'jmm-admin',
        JMM_PLUGIN_URL . 'assets/js/admin.js',
        array('jquery', 'leaflet'),
        JMM_VERSION,
        true
    );
}
add_action('admin_enqueue_scripts', 'jmm_enqueue_admin_assets');

/**
 * Activation hook
 */
function jmm_activate() {
    JMM_Post_Types::register_post_types();
    JMM_Post_Types::register_taxonomies();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'jmm_activate');

/**
 * Deactivation hook
 */
function jmm_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'jmm_deactivate');
