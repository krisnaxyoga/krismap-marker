<?php
/**
 * Register Custom Post Types
 */

if (!defined('ABSPATH')) {
    exit;
}

class JMM_Post_Types {

    /**
     * Initialize
     */
    public static function init() {
        add_action('init', array(__CLASS__, 'register_post_types'));
        add_action('init', array(__CLASS__, 'register_taxonomies'));
    }

    /**
     * Register custom post types
     */
    public static function register_post_types() {
        // Register Map post type
        register_post_type('jmm_map', array(
            'labels' => array(
                'name'               => __('Maps', 'jejer-map-marker'),
                'singular_name'      => __('Map', 'jejer-map-marker'),
                'add_new'            => __('Add New Map', 'jejer-map-marker'),
                'add_new_item'       => __('Add New Map', 'jejer-map-marker'),
                'edit_item'          => __('Edit Map', 'jejer-map-marker'),
                'new_item'           => __('New Map', 'jejer-map-marker'),
                'view_item'          => __('View Map', 'jejer-map-marker'),
                'search_items'       => __('Search Maps', 'jejer-map-marker'),
                'not_found'          => __('No maps found', 'jejer-map-marker'),
                'not_found_in_trash' => __('No maps found in trash', 'jejer-map-marker'),
                'menu_name'          => __('Map Marker', 'jejer-map-marker'),
            ),
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'capability_type'    => 'post',
            'hierarchical'       => false,
            'supports'           => array('title'),
            'menu_icon'          => 'dashicons-location-alt',
            'menu_position'      => 25,
        ));

        // Register Marker post type
        register_post_type('jmm_marker', array(
            'labels' => array(
                'name'               => __('Markers', 'jejer-map-marker'),
                'singular_name'      => __('Marker', 'jejer-map-marker'),
                'add_new'            => __('Add New Marker', 'jejer-map-marker'),
                'add_new_item'       => __('Add New Marker', 'jejer-map-marker'),
                'edit_item'          => __('Edit Marker', 'jejer-map-marker'),
                'new_item'           => __('New Marker', 'jejer-map-marker'),
                'view_item'          => __('View Marker', 'jejer-map-marker'),
                'search_items'       => __('Search Markers', 'jejer-map-marker'),
                'not_found'          => __('No markers found', 'jejer-map-marker'),
                'not_found_in_trash' => __('No markers found in trash', 'jejer-map-marker'),
            ),
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'edit.php?post_type=jmm_map',
            'capability_type'    => 'post',
            'hierarchical'       => false,
            'supports'           => array('title'),
        ));
    }

    /**
     * Register taxonomies
     */
    public static function register_taxonomies() {
        // Register Map Category taxonomy
        register_taxonomy('jmm_map_category', 'jmm_map', array(
            'labels' => array(
                'name'              => __('Map Categories', 'jejer-map-marker'),
                'singular_name'     => __('Map Category', 'jejer-map-marker'),
                'search_items'      => __('Search Categories', 'jejer-map-marker'),
                'all_items'         => __('All Categories', 'jejer-map-marker'),
                'parent_item'       => __('Parent Category', 'jejer-map-marker'),
                'parent_item_colon' => __('Parent Category:', 'jejer-map-marker'),
                'edit_item'         => __('Edit Category', 'jejer-map-marker'),
                'update_item'       => __('Update Category', 'jejer-map-marker'),
                'add_new_item'      => __('Add New Category', 'jejer-map-marker'),
                'new_item_name'     => __('New Category Name', 'jejer-map-marker'),
                'menu_name'         => __('Categories', 'jejer-map-marker'),
            ),
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'map-category'),
            'show_in_rest'      => true,
        ));

        // Register Marker Category taxonomy
        register_taxonomy('jmm_marker_category', 'jmm_marker', array(
            'labels' => array(
                'name'              => __('Marker Categories', 'jejer-map-marker'),
                'singular_name'     => __('Marker Category', 'jejer-map-marker'),
                'search_items'      => __('Search Categories', 'jejer-map-marker'),
                'all_items'         => __('All Categories', 'jejer-map-marker'),
                'parent_item'       => __('Parent Category', 'jejer-map-marker'),
                'parent_item_colon' => __('Parent Category:', 'jejer-map-marker'),
                'edit_item'         => __('Edit Category', 'jejer-map-marker'),
                'update_item'       => __('Update Category', 'jejer-map-marker'),
                'add_new_item'      => __('Add New Category', 'jejer-map-marker'),
                'new_item_name'     => __('New Category Name', 'jejer-map-marker'),
                'menu_name'         => __('Categories', 'jejer-map-marker'),
            ),
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'marker-category'),
            'show_in_rest'      => true,
        ));
    }
}
