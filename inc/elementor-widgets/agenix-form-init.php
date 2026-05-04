<?php
// inc/elementor-widgets/agenix-form-init.php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register Agenix Form Elementor widget
 * Requires Elementor and Contact Form 7
 */

add_action( 'elementor/widgets/register', function( $widgets_manager ) {
    // Only register if Elementor is active
    if ( ! did_action( 'elementor/loaded' ) ) {
        return;
    }

    // Load widget file
    require_once __DIR__ . '/agenix-form-widget.php';

    // Register widget
    if ( class_exists( 'Agenix_Form_Widget' ) ) {
        $widgets_manager->register( new \Agenix_Form_Widget() );
    }
} );

// Enqueue widget styles and scripts on editor and frontend
add_action( 'elementor/frontend/after_register_styles', function() {
    wp_register_style( 'agenix-form-widget-css', get_stylesheet_directory_uri() . '/inc/elementor-widgets/assets/css/agenix-form.css', array(), '1.0' );
    wp_register_script(
        'agenix-form-overrides',
        get_stylesheet_directory_uri() . '/inc/elementor-widgets/assets/js/agenix-form-overrides.js',
        array(),
        '1.0',
        true
    );

} );

add_action( 'elementor/frontend/after_enqueue_scripts', function() {
    wp_enqueue_style( 'agenix-form-widget-css' );
} );

add_action( 'elementor/editor/after_enqueue_scripts', function() {
    wp_enqueue_script( 'agenix-form-overrides' );
} );


// Also enqueue in admin editor
add_action( 'elementor/editor/after_enqueue_styles', function() {
    wp_enqueue_style( 'agenix-form-widget-css' );
} );
