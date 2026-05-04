<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Template presets
 */
function agenix_di_get_templates() {
    return array(
        'default' => array(
            'fonts' => array(
                'h1' => 'Michroma',
                'h2' => 'Michroma',
                'body' => 'Roboto',
            ),
            'colors' => array(
                'theme'  => '#0F172A',
                'text'   => '#332E2E',
                'button' => '#142242',
                'button_hover' => '#223A70',
            ),
            'layout' => array(
                'container_width' => '1200px',
                'sidebar_position' => 'right',
            ),
        ),
    );
}

/**
 * Apply template
 */
function agenix_di_apply_template( $key ) {
    $templates = agenix_di_get_templates();
    if ( isset( $templates[ $key ] ) ) {
        $tpl = $templates[ $key ];
        foreach ( $tpl['fonts'] as $tag => $font ) {
            set_theme_mod( "font_{$tag}", $font );
        }
        foreach ( $tpl['colors'] as $name => $color ) {
            set_theme_mod( "color_{$name}", $color );
        }
        foreach ( $tpl['layout'] as $name => $val ) {
            set_theme_mod( $name, $val );
        }
    }
}
