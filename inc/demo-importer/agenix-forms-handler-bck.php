<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Single source of templates with full CF7 markup and mail settings.
 * Modify form markup, mail recipient, or add templates here.
 */
function agenix_get_cf7_templates() {
    return array(
        'contact_basic' => array(
            'title' => 'Agenix Contact Form',
            'form'  => "<label> Your Name (required)\n[text* your-name]\n</label>\n\n<label> Your Email (required)\n[email* your-email]\n</label>\n\n<label> Subject\n[text your-subject]\n</label>\n\n<label> Your Message\n[textarea your-message]\n</label>\n\n[submit \"Send\"]",
            'mail'  => array(
                'active'    => 1,
                'recipient' => get_option( 'admin_email' ),
                'sender'    => 'WordPress <wordpress@' . $_SERVER['SERVER_NAME'] . '>',
                'subject'   => 'New message from [your-name]',
                'body'      => "From: [your-name] <[your-email]>\n\nSubject: [your-subject]\n\nMessage:\n[your-message]",
                'use_html'  => 0,
            ),
            'additional_settings' => '',
        ),

        'support_ticket' => array(
            'title' => 'Agenix Support Request',
            'form'  => "<label> Name\n[text* your-name]\n</label>\n\n<label> Email\n[email* your-email]\n</label>\n\n<label> Order Number\n[text order-number]\n</label>\n\n<label> Priority\n[select priority \"Low\" \"Normal\" \"High\"]\n</label>\n\n<label> Issue Details\n[textarea your-message]\n</label>\n\n[submit \"Submit Ticket\"]",
            'mail'  => array(
                'active'    => 1,
                'recipient' => get_option( 'admin_email' ),
                'sender'    => 'Support <support@' . $_SERVER['SERVER_NAME'] . '>',
                'subject'   => '[priority] Support request from [your-name]',
                'body'      => "From: [your-name] <[your-email]>\nOrder: [order-number]\nPriority: [priority]\n\nMessage:\n[your-message]",
                'use_html'  => 0,
            ),
            'additional_settings' => '',
        ),

        'quote_request' => array(
            'title' => 'Agenix Quote Request',
            'form'  => "<label> Company Name\n[text company-name]\n</label>\n\n<label> Contact Person\n[text* your-name]\n</label>\n\n<label> Email\n[email* your-email]\n</label>\n\n<label> Project Details\n[textarea project-details]\n</label>\n\n[submit \"Request Quote\"]",
            'mail'  => array(
                'active'    => 1,
                'recipient' => get_option( 'admin_email' ),
                'sender'    => 'Quotes <quotes@' . $_SERVER['SERVER_NAME'] . '>',
                'subject'   => 'Quote request from [company-name]',
                'body'      => "From: [your-name] <[your-email]>\nCompany: [company-name]\n\nProject details:\n[project-details]",
                'use_html'  => 0,
            ),
            'additional_settings' => '',
        ),

        'newsletter_signup' => array(
            'title' => 'Agenix Newsletter Signup',
            'form'  => "<label> Email\n[email* your-email]\n</label>\n\n[submit \"Subscribe\"]",
            'mail'  => array(
                'active'    => 1,
                'recipient' => get_option( 'admin_email' ),
                'sender'    => 'Newsletter <newsletter@' . $_SERVER['SERVER_NAME'] . '>',
                'subject'   => 'New newsletter signup',
                'body'      => "Email: [your-email]",
                'use_html'  => 0,
            ),
            'additional_settings' => '',
        ),
    );
}

/**
 * Handler for admin form submission
 */
add_action( 'admin_post_agenix_create_cf7_form', 'agenix_handle_create_cf7_form' );

function agenix_handle_create_cf7_form() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'Permission denied', 'agenix' ) );
    }

    if ( empty( $_POST['agenix_create_cf7_form_nonce'] ) || ! wp_verify_nonce( $_POST['agenix_create_cf7_form_nonce'], 'agenix_create_cf7_form_action' ) ) {
        wp_die( __( 'Invalid nonce', 'agenix' ) );
    }

    if ( empty( $_POST['agenix_template'] ) ) {
        wp_redirect( add_query_arg( 'agenix_notice', rawurlencode( 'No template selected.' ), wp_get_referer() ) );
        exit;
    }

    $selected = sanitize_text_field( wp_unslash( $_POST['agenix_template'] ) );
    $templates = agenix_get_cf7_templates();

    if ( ! isset( $templates[ $selected ] ) ) {
        wp_redirect( add_query_arg( 'agenix_notice', rawurlencode( 'Template not found.' ), wp_get_referer() ) );
        exit;
    }

    $t = $templates[ $selected ];

    // Ensure CF7 exists
    if ( ! class_exists( 'WPCF7_ContactForm' ) && ! post_type_exists( 'wpcf7_contact_form' ) ) {
        wp_redirect( add_query_arg( 'agenix_notice', rawurlencode( 'Contact Form 7 is not active.' ), wp_get_referer() ) );
        exit;
    }

    // Avoid duplicates: skip if a form with same title exists
    $existing = get_page_by_title( $t['title'], OBJECT, 'wpcf7_contact_form' );
    if ( $existing ) {
        $msg = sprintf( '%s already exists. No new form created.', $t['title'] );
        wp_redirect( add_query_arg( 'agenix_notice', rawurlencode( $msg ), wp_get_referer() ) );
        exit;
    }

    // Create CF7 post
    $postarr = array(
        'post_title'   => wp_strip_all_tags( $t['title'] ),
        'post_status'  => 'publish',
        'post_type'    => 'wpcf7_contact_form',
        'post_content' => '',
    );

    $post_id = wp_insert_post( $postarr );

    if ( is_wp_error( $post_id ) || ! $post_id ) {
        wp_redirect( add_query_arg( 'agenix_notice', rawurlencode( 'Failed to create form post.' ), wp_get_referer() ) );
        exit;
    }

    // Save CF7 meta safely
    update_post_meta( $post_id, '_form', wp_kses_post( $t['form'] ) );
    update_post_meta( $post_id, '_additional_settings', isset( $t['additional_settings'] ) ? wp_kses_post( $t['additional_settings'] ) : '' );

    // Mail meta as array
    $mail = isset( $t['mail'] ) && is_array( $t['mail'] ) ? $t['mail'] : array(
        'active' => 1,
        'recipient' => get_option( 'admin_email' ),
        'sender' => 'wordpress@' . $_SERVER['SERVER_NAME'],
        'subject' => 'New message',
        'body' => "Message:\n[your-message]",
        'use_html' => 0,
    );
    update_post_meta( $post_id, '_mail', $mail );

    // Minimal messages to avoid overwriting global CF7 settings
    $default_messages = array(
        'mail_sent_ok' => 'Thank you for your message. It has been sent.',
        'mail_sent_ng' => 'There was an error trying to send your message. Please try again later.',
    );
    update_post_meta( $post_id, '_messages', $default_messages );

    // Keep minimal properties
    $props = array( 'title' => $t['title'] );
    update_post_meta( $post_id, '_form_properties', $props );

    // Redirect back with success message
    $msg = sprintf( 'Form "%s" created successfully.', $t['title'] );
    wp_redirect( add_query_arg( 'agenix_notice', rawurlencode( $msg ), wp_get_referer() ) );
    exit;
}
