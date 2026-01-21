<?php
/**
 * Jejer Map Marker - Code Examples
 *
 * File ini berisi contoh-contoh penggunaan plugin.
 * JANGAN INCLUDE FILE INI DI PRODUCTION!
 * File ini hanya untuk referensi developer.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================
   SHORTCODE EXAMPLES
   ============================================ */

/**
 * Basic Shortcode Usage
 *
 * Masukkan shortcode ini di post/page editor:
 */
// [jejer_map id="123"]


/**
 * Shortcode di Gutenberg Block
 *
 * 1. Tambahkan block "Shortcode"
 * 2. Paste: [jejer_map id="123"]
 */


/**
 * Shortcode di Classic Editor
 *
 * Langsung paste di text editor:
 * [jejer_map id="123"]
 */


/* ============================================
   PHP FUNCTION EXAMPLES
   ============================================ */

/**
 * Example 1: Display Map Directly
 */
function example_display_map_directly() {
    ?>
    <div class="my-map-section">
        <h2>Our Location</h2>
        <?php jmm_display_map(123); ?>
    </div>
    <?php
}


/**
 * Example 2: Get Map HTML and Store in Variable
 */
function example_get_map_html() {
    $map_html = jmm_get_map(123);

    // Sekarang bisa digunakan di mana saja
    return '<div class="map-wrapper">' . $map_html . '</div>';
}


/**
 * Example 3: Using do_shortcode
 */
function example_using_do_shortcode() {
    $map_id = 123;
    echo do_shortcode('[jejer_map id="' . $map_id . '"]');
}


/**
 * Example 4: Conditional Map Display
 */
function example_conditional_map() {
    // Hanya tampilkan di halaman contact
    if (is_page('contact')) {
        jmm_display_map(101);
    }

    // Hanya tampilkan di single post
    if (is_single()) {
        jmm_display_map(102);
    }

    // Hanya tampilkan untuk user yang login
    if (is_user_logged_in()) {
        jmm_display_map(103);
    }
}


/**
 * Example 5: Multiple Maps Based on Category
 */
function example_maps_by_category() {
    $map_ids = array(
        'jakarta'  => 101,
        'surabaya' => 102,
        'bandung'  => 103,
        'medan'    => 104,
    );

    foreach ($map_ids as $city => $map_id) {
        ?>
        <div class="city-location">
            <h3><?php echo ucfirst($city); ?></h3>
            <?php jmm_display_map($map_id); ?>
        </div>
        <?php
    }
}


/**
 * Example 6: Map in Custom Post Type Template
 *
 * File: single-location.php (di theme)
 */
function example_in_custom_post_type() {
    ?>
    <?php get_header(); ?>

    <main class="site-main">
        <?php while (have_posts()) : the_post(); ?>
            <article>
                <h1><?php the_title(); ?></h1>

                <div class="location-content">
                    <?php the_content(); ?>
                </div>

                <?php
                // Ambil map ID dari custom field
                $map_id = get_post_meta(get_the_ID(), 'location_map_id', true);
                if ($map_id) {
                    echo '<div class="location-map">';
                    jmm_display_map($map_id);
                    echo '</div>';
                }
                ?>
            </article>
        <?php endwhile; ?>
    </main>

    <?php get_footer();
}


/**
 * Example 7: Map in Widget
 */
class Example_Map_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'example_map_widget',
            'Map Widget',
            array('description' => 'Display a map in sidebar')
        );
    }

    public function widget($args, $instance) {
        echo $args['before_widget'];

        if (!empty($instance['title'])) {
            echo $args['before_title'] . $instance['title'] . $args['after_title'];
        }

        if (!empty($instance['map_id'])) {
            jmm_display_map($instance['map_id']);
        }

        echo $args['after_widget'];
    }

    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : '';
        $map_id = !empty($instance['map_id']) ? $instance['map_id'] : '';
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">Title:</label>
            <input class="widefat" type="text"
                   id="<?php echo $this->get_field_id('title'); ?>"
                   name="<?php echo $this->get_field_name('title'); ?>"
                   value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo $this->get_field_id('map_id'); ?>">Map ID:</label>
            <input class="widefat" type="number"
                   id="<?php echo $this->get_field_id('map_id'); ?>"
                   name="<?php echo $this->get_field_name('map_id'); ?>"
                   value="<?php echo esc_attr($map_id); ?>">
        </p>
        <?php
    }

    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = sanitize_text_field($new_instance['title']);
        $instance['map_id'] = absint($new_instance['map_id']);
        return $instance;
    }
}


/* ============================================
   ELEMENTOR EXAMPLES
   ============================================ */

/**
 * Example 8: Custom Elementor Widget
 *
 * Untuk membuat widget Elementor custom yang menggunakan map
 */
// Lihat file: /includes/integrations/class-elementor-widget.php

/**
 * Cara menggunakan di Elementor:
 *
 * 1. Edit halaman dengan Elementor
 * 2. Di panel kiri, cari "Jejer Map"
 * 3. Drag widget ke halaman
 * 4. Di panel settings, pilih map dari dropdown
 * 5. Klik Update
 */


/* ============================================
   WPBAKERY EXAMPLES
   ============================================ */

/**
 * Example 9: Custom WPBakery Element
 *
 * Untuk membuat element WPBakery custom
 */
// Lihat file: /includes/integrations/class-wpbakery-element.php

/**
 * Cara menggunakan di WPBakery:
 *
 * 1. Edit halaman dengan WPBakery Backend Editor
 * 2. Klik tombol "+" untuk Add Element
 * 3. Cari "Jejer Map" di tab Content
 * 4. Klik untuk menambahkan
 * 5. Pilih map dari dropdown
 * 6. Save Changes
 */


/* ============================================
   ADVANCED EXAMPLES
   ============================================ */

/**
 * Example 10: Get All Maps
 */
function example_get_all_maps() {
    $maps = get_posts(array(
        'post_type'      => 'jmm_map',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ));

    foreach ($maps as $map) {
        echo '<div class="map-item">';
        echo '<h3>' . esc_html($map->post_title) . '</h3>';
        echo '<p>Shortcode: <code>[jejer_map id="' . $map->ID . '"]</code></p>';
        jmm_display_map($map->ID);
        echo '</div>';
    }
}


/**
 * Example 11: Get Markers for a Specific Map
 */
function example_get_markers_for_map($map_id) {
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

    echo '<ul class="marker-list">';
    foreach ($markers as $marker) {
        $lat = get_post_meta($marker->ID, '_jmm_marker_lat', true);
        $lng = get_post_meta($marker->ID, '_jmm_marker_lng', true);
        $description = get_post_meta($marker->ID, '_jmm_marker_description', true);

        echo '<li>';
        echo '<strong>' . esc_html($marker->post_title) . '</strong><br>';
        echo 'Koordinat: ' . esc_html($lat) . ', ' . esc_html($lng) . '<br>';
        echo 'Deskripsi: ' . esc_html($description);
        echo '</li>';
    }
    echo '</ul>';
}


/**
 * Example 12: Create Map Programmatically
 */
function example_create_map_programmatically() {
    // Buat map baru
    $map_id = wp_insert_post(array(
        'post_type'   => 'jmm_map',
        'post_title'  => 'New Map',
        'post_status' => 'publish',
    ));

    if ($map_id) {
        // Set map settings
        update_post_meta($map_id, '_jmm_map_type', 'openstreetmap');
        update_post_meta($map_id, '_jmm_center_lat', '-6.200000');
        update_post_meta($map_id, '_jmm_center_lng', '106.816666');
        update_post_meta($map_id, '_jmm_zoom', '13');
        update_post_meta($map_id, '_jmm_height', '400');
        update_post_meta($map_id, '_jmm_fit_bounds', '1');
    }

    return $map_id;
}


/**
 * Example 13: Create Marker Programmatically
 */
function example_create_marker_programmatically($map_id, $title, $lat, $lng, $description = '') {
    // Buat marker baru
    $marker_id = wp_insert_post(array(
        'post_type'   => 'jmm_marker',
        'post_title'  => $title,
        'post_status' => 'publish',
    ));

    if ($marker_id) {
        // Set marker data
        update_post_meta($marker_id, '_jmm_marker_map', $map_id);
        update_post_meta($marker_id, '_jmm_marker_lat', $lat);
        update_post_meta($marker_id, '_jmm_marker_lng', $lng);
        update_post_meta($marker_id, '_jmm_marker_description', $description);
    }

    return $marker_id;
}


/**
 * Example 14: Bulk Import Markers from Array
 */
function example_bulk_import_markers($map_id, $locations) {
    /*
    $locations = array(
        array('title' => 'Location 1', 'lat' => -6.2, 'lng' => 106.8, 'desc' => 'Description 1'),
        array('title' => 'Location 2', 'lat' => -6.3, 'lng' => 106.9, 'desc' => 'Description 2'),
    );
    */

    foreach ($locations as $location) {
        example_create_marker_programmatically(
            $map_id,
            $location['title'],
            $location['lat'],
            $location['lng'],
            $location['desc']
        );
    }
}


/**
 * Example 15: Custom CSS for Specific Map
 */
function example_custom_css_for_map() {
    ?>
    <style>
    /* Style untuk map dengan ID tertentu */
    #jmm-map-123 {
        border: 3px solid #0073aa;
        border-radius: 15px;
    }

    /* Style popup untuk map ini */
    #jmm-map-123 .jmm-popup {
        background: #f0f0f0;
    }

    #jmm-map-123 .jmm-popup-title {
        color: #0073aa;
    }

    #jmm-map-123 .jmm-popup-link {
        background: #0073aa;
    }
    </style>
    <?php
}


/* ============================================
   HOOKS & FILTERS (untuk developer)
   ============================================ */

/**
 * Plugin ini menggunakan standard WordPress hooks.
 * Anda dapat extend functionality dengan cara:
 */

// Menambahkan custom meta ke marker
add_action('save_post_jmm_marker', function($post_id) {
    if (isset($_POST['my_custom_field'])) {
        update_post_meta($post_id, '_my_custom_field', sanitize_text_field($_POST['my_custom_field']));
    }
});

// Menambahkan custom column ke daftar maps
add_filter('manage_jmm_map_posts_columns', function($columns) {
    $columns['my_custom_column'] = 'My Column';
    return $columns;
});
