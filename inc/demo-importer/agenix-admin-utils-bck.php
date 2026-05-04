<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Return a safe HTML summary for an option value.
 * Does NOT echo raw serialized data.
 */
function agenix_option_summary_html( $option_name ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return '<em>' . esc_html__( 'Restricted', 'agenix' ) . '</em>';
    }

    $val = get_option( $option_name );
    $is_serialized = is_string( $val ) && @unserialize( $val ) !== false && $val !== 'b:0;';

    // If WP stored it as serialized string, try to unserialize safely
    if ( $is_serialized ) {
        $preview = '*** serialized data (hidden) ***';
    } else {
        if ( is_array( $val ) || is_object( $val ) ) {
            $preview = wp_json_encode( $val );
        } else {
            $preview = (string) $val;
        }
    }

    // Shorten preview
    $short = mb_substr( $preview, 0, 200 );
    if ( mb_strlen( $preview ) > 200 ) {
        $short .= '...';
    }

    $html  = '<div class="agenix-option-summary" data-option="' . esc_attr( $option_name ) . '">';
    $html .= '<strong>' . esc_html( $option_name ) . '</strong>';
    $html .= '<div class="agenix-option-meta">';
    $html .= '<span class="agenix-option-type">' . esc_html( gettype( $val ) ) . '</span>';
    $html .= '&nbsp;|&nbsp;';
    $html .= '<span class="agenix-option-preview">' . esc_html( $short ) . '</span>';
    if ( $is_serialized ) {
        $html .= '&nbsp; <button class="button agenix-reveal-option" data-option="' . esc_attr( $option_name ) . '" type="button">' . esc_html__( 'Reveal (admin only)', 'agenix' ) . '</button>';
    }
    $html .= '</div></div>';

    return $html;
}

/**
 * AJAX: reveal full option value (admin only, nonce protected).
 */
add_action( 'wp_ajax_agenix_reveal_option', function() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Permission denied' ) );
    }

    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'agenix_reveal_option' ) ) {
        wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
    }

    $option = isset( $_POST['option'] ) ? sanitize_text_field( wp_unslash( $_POST['option'] ) ) : '';
    if ( empty( $option ) ) {
        wp_send_json_error( array( 'message' => 'Missing option' ) );
    }

    $val = get_option( $option );

    // Convert to readable representation but do NOT execute or eval anything
    if ( is_array( $val ) || is_object( $val ) ) {
        $out = wp_json_encode( $val, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
    } else {
        $out = (string) $val;
    }

    // Escape before sending
    wp_send_json_success( array( 'value' => wp_kses_post( nl2br( esc_html( $out ) ) ) ) );
} );

/**
 * Enqueue small admin script for reveal button.
 */
add_action( 'admin_enqueue_scripts', function( $hook ) {
    // Only enqueue on your theme options page(s). Adjust $hook check if needed.
    // Example: if your page slug is themes.php?page=agenix-options, $hook might be 'appearance_page_agenix-options'
    // To be safe, enqueue on all admin pages but you can restrict it.
    wp_enqueue_script( 'agenix-admin-utils', get_template_directory_uri() . '/assets/js/agenix-admin-utils.js', array( 'jquery' ), '1.0', true );
    wp_localize_script( 'agenix-admin-utils', 'agenixAdmin', array(
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'agenix_reveal_option' ),
    ) );
} );
