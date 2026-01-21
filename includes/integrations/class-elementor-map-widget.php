<?php
/**
 * Elementor Map Widget Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class JMM_Elementor_Map_Widget extends \Elementor\Widget_Base {

    /**
     * Get widget name
     */
    public function get_name() {
        return 'jejer_map_marker';
    }

    /**
     * Get widget title
     */
    public function get_title() {
        return __('Jejer Map', 'jejer-map-marker');
    }

    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-google-maps';
    }

    /**
     * Get widget categories
     */
    public function get_categories() {
        return ['jejer-map-marker', 'general'];
    }

    /**
     * Get widget keywords
     */
    public function get_keywords() {
        return ['map', 'marker', 'location', 'leaflet', 'openstreetmap'];
    }

    /**
     * Register widget controls
     */
    protected function register_controls() {
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Map Selection', 'jejer-map-marker'),
                'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        // Get all maps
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

        $this->add_control(
            'map_id',
            [
                'label'   => __('Select Map', 'jejer-map-marker'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => '',
                'options' => $map_options,
            ]
        );

        $this->add_control(
            'no_maps_notice',
            [
                'type'            => \Elementor\Controls_Manager::RAW_HTML,
                'raw'             => sprintf(
                    '<div style="padding: 10px; background: #fff3cd; border-radius: 4px;">%s <a href="%s" target="_blank">%s</a></div>',
                    __('No maps found.', 'jejer-map-marker'),
                    admin_url('post-new.php?post_type=jmm_map'),
                    __('Create a map first', 'jejer-map-marker')
                ),
                'condition'       => [
                    'map_id' => '',
                ],
            ]
        );

        $this->end_controls_section();

        // Style Section - Map Container
        $this->start_controls_section(
            'style_section',
            [
                'label' => __('Map Style', 'jejer-map-marker'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'map_height',
            [
                'label'      => __('Height', 'jejer-map-marker'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'vh'],
                'range'      => [
                    'px' => [
                        'min'  => 200,
                        'max'  => 1000,
                        'step' => 10,
                    ],
                    'vh' => [
                        'min' => 10,
                        'max' => 100,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 400,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .jmm-map' => 'height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'map_border_radius',
            [
                'label'      => __('Border Radius', 'jejer-map-marker'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .jmm-map' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'map_box_shadow',
                'label'    => __('Box Shadow', 'jejer-map-marker'),
                'selector' => '{{WRAPPER}} .jmm-map',
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Render widget output
     */
    protected function render() {
        $settings = $this->get_settings_for_display();

        if (empty($settings['map_id'])) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div style="padding: 40px; text-align: center; background: #f0f0f1; border-radius: 8px;">';
                echo '<p style="margin: 0; color: #666;">' . __('Please select a map from the widget settings.', 'jejer-map-marker') . '</p>';
                echo '</div>';
            }
            return;
        }

        echo do_shortcode('[jejer_map id="' . esc_attr($settings['map_id']) . '"]');
    }

    /**
     * Render widget output in editor
     */
    protected function content_template() {
        ?>
        <#
        if (!settings.map_id) {
            #>
            <div style="padding: 40px; text-align: center; background: #f0f0f1; border-radius: 8px;">
                <p style="margin: 0; color: #666;"><?php _e('Please select a map from the widget settings.', 'jejer-map-marker'); ?></p>
            </div>
            <#
        }
        #>
        <?php
    }
}
