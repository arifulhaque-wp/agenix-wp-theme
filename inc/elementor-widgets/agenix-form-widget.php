<?php
// inc/elementor-widgets/agenix-form-widget.php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! class_exists( 'Agenix_Form_Widget' ) ) {

    class Agenix_Form_Widget extends Widget_Base {

        public function get_name() {
            return 'agenix_form';
        }

        public function get_title() {
            return __( 'Agenix Form', 'agenix' );
        }

        public function get_icon() {
            return 'eicon-form-horizontal';
        }

        public function get_categories() {
            return array( 'general' );
        }

        /**
         * Declare script dependency handle(s).
         * Ensure you register 'agenix-form-overrides' script (see instructions).
         */
        public function get_script_depends() {
            return array( 'agenix-form-overrides' );
        }

        public function get_style_depends() {
            return array( 'agenix-form-widget-css' );
        }

        protected function register_controls() {

            // Content section: select CF7 form and preset
            $this->start_controls_section(
                'section_content',
                [
                    'label' => __( 'Form', 'agenix' ),
                ]
            );

            $cf7_forms = $this->get_cf7_forms();

            $this->add_control(
                'cf7_form',
                [
                    'label' => __( 'Select Contact Form 7', 'agenix' ),
                    'type' => Controls_Manager::SELECT,
                    'options' => $cf7_forms,
                    'default' => ! empty( $cf7_forms ) ? array_key_first( $cf7_forms ) : '',
                    'description' => __( 'Choose a Contact Form 7 form to render', 'agenix' ),
                ]
            );

            $this->add_control(
                'preset',
                [
                    'label' => __( 'Design Preset', 'agenix' ),
                    'type' => Controls_Manager::SELECT,
                    'options' => [
                        'preset-1' => __( 'Preset 1 Clean', 'agenix' ),
                        'preset-2' => __( 'Preset 2 Minimal', 'agenix' ),
                        'preset-3' => __( 'Preset 3 Bold', 'agenix' ),
                        'preset-4' => __( 'Preset 4 Rounded', 'agenix' ),
                    ],
                    'default' => 'preset-1',
                ]
            );

            $this->add_control(
                'show_title',
                [
                    'label' => __( 'Show Form Title', 'agenix' ),
                    'type' => Controls_Manager::SWITCHER,
                    'return_value' => 'yes',
                    'default' => 'no',
                ]
            );

            $this->end_controls_section();

            // Fields Overrides: repeater to override label/placeholder per field
            $this->start_controls_section(
                'section_fields',
                [
                    'label' => __( 'Fields Overrides', 'agenix' ),
                    'tab' => Controls_Manager::TAB_CONTENT,
                ]
            );

            $repeater = new \Elementor\Repeater();

            $repeater->add_control(
                'field_selector',
                [
                    'label' => __( 'Field selector or name', 'agenix' ),
                    'type' => Controls_Manager::TEXT,
                    'placeholder' => __( 'e.g. your-name or input[name="your-email"]', 'agenix' ),
                    'description' => __( 'Use CF7 name attribute or a CSS selector to target the field', 'agenix' ),
                ]
            );

            $repeater->add_control(
                'override_label',
                [
                    'label' => __( 'Label text', 'agenix' ),
                    'type' => Controls_Manager::TEXT,
                ]
            );

            $repeater->add_control(
                'override_placeholder',
                [
                    'label' => __( 'Placeholder text', 'agenix' ),
                    'type' => Controls_Manager::TEXT,
                ]
            );

            $this->add_control(
                'fields_repeater',
                [
                    'label' => __( 'Field Overrides', 'agenix' ),
                    'type' => Controls_Manager::REPEATER,
                    'fields' => $repeater->get_controls(),
                    'title_field' => '{{{ field_selector }}}',
                ]
            );

            $this->end_controls_section();

            // Style controls: labels, inputs, focus, accent, button, spacing, radius
            $this->start_controls_section(
                'section_form_style',
                [
                    'label' => __( 'Form Styling', 'agenix' ),
                    'tab' => Controls_Manager::TAB_STYLE,
                ]
            );

            // Label typography & color
            $this->add_group_control(
                Group_Control_Typography::get_type(),
                [
                    'name' => 'label_typography',
                    'selector' => '{{WRAPPER}} .wpcf7-form label, {{WRAPPER}} .wpcf7-form .wpcf7-form-control-wrap > label',
                ]
            );

            $this->add_control(
                'label_color',
                [
                    'label' => __( 'Label Color', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form label' => 'color: {{VALUE}};',
                    ],
                ]
            );

            // Field background, text, border, radius, padding
            $this->add_control(
                'field_bg',
                [
                    'label' => __( 'Field Background', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form input[type="text"], {{WRAPPER}} .wpcf7-form input[type="email"], {{WRAPPER}} .wpcf7-form input[type="tel"], {{WRAPPER}} .wpcf7-form textarea, {{WRAPPER}} .wpcf7-form select' => 'background: {{VALUE}};',
                    ],
                ]
            );

            $this->add_control(
                'field_color',
                [
                    'label' => __( 'Field Text Color', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form input, {{WRAPPER}} .wpcf7-form textarea, {{WRAPPER}} .wpcf7-form select' => 'color: {{VALUE}};',
                    ],
                ]
            );

            $this->add_control(
                'field_border_color',
                [
                    'label' => __( 'Field Border Color', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form input, {{WRAPPER}} .wpcf7-form textarea, {{WRAPPER}} .wpcf7-form select' => 'border-color: {{VALUE}};',
                    ],
                ]
            );

            $this->add_control(
                'field_border_radius',
                [
                    'label' => __( 'Field Border Radius', 'agenix' ),
                    'type' => Controls_Manager::SLIDER,
                    'range' => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form input, {{WRAPPER}} .wpcf7-form textarea, {{WRAPPER}} .wpcf7-form select' => 'border-radius: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );

            $this->add_control(
                'field_padding',
                [
                    'label' => __( 'Field Padding', 'agenix' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'size_units' => [ 'px', 'em', '%' ],
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form input, {{WRAPPER}} .wpcf7-form textarea, {{WRAPPER}} .wpcf7-form select' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );

            // Focus / active color
            $this->add_control(
                'field_focus_border_color',
                [
                    'label' => __( 'Field Focus Border Color', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form input:focus, {{WRAPPER}} .wpcf7-form textarea:focus, {{WRAPPER}} .wpcf7-form select:focus' => 'border-color: {{VALUE}}; box-shadow: 0 0 0 3px rgba(0,0,0,0.03);',
                    ],
                ]
            );

            // Accent color for radio/checkbox and focus accents
            $this->add_control(
                'accent_color',
                [
                    'label' => __( 'Accent / Active Color', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        // modern browsers support accent-color
                        '{{WRAPPER}} .wpcf7-form input[type="radio"]:checked, {{WRAPPER}} .wpcf7-form input[type="checkbox"]:checked' => 'accent-color: {{VALUE}};',
                    ],
                ]
            );

            // Button styles
            $this->add_control(
                'button_bg',
                [
                    'label' => __( 'Button Background', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form .wpcf7-submit' => 'background: {{VALUE}}; border-color: {{VALUE}};',
                    ],
                ]
            );

            $this->add_control(
                'button_color',
                [
                    'label' => __( 'Button Text Color', 'agenix' ),
                    'type' => Controls_Manager::COLOR,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form .wpcf7-submit' => 'color: {{VALUE}};',
                    ],
                ]
            );

            $this->add_control(
                'button_padding',
                [
                    'label' => __( 'Button Padding', 'agenix' ),
                    'type' => Controls_Manager::DIMENSIONS,
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form .wpcf7-submit' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    ],
                ]
            );

            $this->add_control(
                'button_border_radius',
                [
                    'label' => __( 'Button Border Radius', 'agenix' ),
                    'type' => Controls_Manager::SLIDER,
                    'range' => [ 'px' => [ 'min' => 0, 'max' => 200 ] ],
                    'selectors' => [
                        '{{WRAPPER}} .wpcf7-form .wpcf7-submit' => 'border-radius: {{SIZE}}{{UNIT}};',
                    ],
                ]
            );

            $this->end_controls_section();
        }

        protected function render() {
            $settings = $this->get_settings_for_display();

            // Dependency check
            if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
                echo '<div class="agenix-form-wrapper agenix-form-error">' . esc_html__( 'Contact Form 7 is not active.', 'agenix' ) . '</div>';
                return;
            }

            $form_id = $settings['cf7_form'] ?? '';
            if ( empty( $form_id ) ) {
                echo '<div class="agenix-form-wrapper agenix-form-error">' . esc_html__( 'No form selected.', 'agenix' ) . '</div>';
                return;
            }

            $preset_class = sanitize_html_class( $settings['preset'] ?? 'preset-1' );
            $wrapper_classes = 'agenix-form-wrapper ' . $preset_class;

            // Prepare overrides JSON for JS
            $overrides = $settings['fields_repeater'] ?? array();
            // Ensure each override item has safe keys
            $clean_overrides = array();
            foreach ( $overrides as $item ) {
                $clean_overrides[] = array(
                    'field_selector' => isset( $item['field_selector'] ) ? wp_strip_all_tags( $item['field_selector'] ) : '',
                    'override_label' => isset( $item['override_label'] ) ? wp_strip_all_tags( $item['override_label'] ) : '',
                    'override_placeholder' => isset( $item['override_placeholder'] ) ? wp_strip_all_tags( $item['override_placeholder'] ) : '',
                );
            }
            $overrides_json = wp_json_encode( $clean_overrides );

            // Optional title
            if ( ! empty( $settings['show_title'] ) && 'yes' === $settings['show_title'] ) {
                $form_post = get_post( $form_id );
                if ( $form_post ) {
                    echo '<h3 class="agenix-form-title">' . esc_html( get_the_title( $form_post ) ) . '</h3>';
                }
            }

            // Output wrapper with data attribute for overrides
            echo '<div class="' . esc_attr( $wrapper_classes ) . '" data-agenix-overrides=\'' . esc_attr( $overrides_json ) . '\'>';
            // Render CF7 shortcode by id
            echo do_shortcode( '[contact-form-7 id="' . esc_attr( $form_id ) . '"]' );
            echo '</div>';
        }

        /**
         * Helper: get Contact Form 7 forms as id => title
         */
        protected function get_cf7_forms() {
            $options = [];
            if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
                return $options;
            }

            $forms = get_posts( array(
                'post_type' => 'wpcf7_contact_form',
                'posts_per_page' => -1,
                'post_status' => 'publish',
            ) );

            foreach ( $forms as $form ) {
                $options[ $form->ID ] = $form->post_title;
            }

            return $options;
        }
    } // end class

} // end if class exists
