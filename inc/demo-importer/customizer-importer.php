<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Apply customizer JSON
 */
if ( ! function_exists( 'agenix_di_apply_customizer_json' ) ) {
    function agenix_di_apply_customizer_json( $json ) {
        $mods = json_decode( $json, true );
        if ( ! is_array( $mods ) ) return false;
        foreach ( $mods as $key => $value ) {
            set_theme_mod( $key, $value );
        }
        return true;
    }
}
