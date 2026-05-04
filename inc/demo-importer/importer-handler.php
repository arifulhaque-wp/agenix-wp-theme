<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Agenix Importer Handler
 * Place at: inc/demo-importer/importer-handler.php
 */

/* AJAX: verify license (mock for local, extend for production) */
add_action( 'wp_ajax_agenix_verify_license', function() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
    }
    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'agenix_verify_license' ) ) {
        wp_send_json_error( array( 'message' => 'Invalid nonce' ), 400 );
    }

    $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    $license = sanitize_text_field( wp_unslash( $_POST['license'] ?? '' ) );

    // DEV: mock verification on localhost
    $valid = false;
    if ( defined( 'WP_ENV' ) && WP_ENV === 'development' ) {
        $valid = ( $license === 'demo-license' );
    } else {
        // PRODUCTION: call your license server or Envato API here and set $valid accordingly
        // $valid = agenix_call_license_server( $email, $license );
        $valid = false;
    }

    update_option( 'agenix_license', array(
        'email' => $email,
        'license' => $license,
        'valid' => $valid,
        'checked_at' => current_time( 'mysql' ),
    ) );

    wp_send_json_success( array( 'valid' => $valid ) );
} );

/* AJAX: perform import (upload or remote URL) */
add_action( 'wp_ajax_agenix_do_import', function() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
    }
    if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'agenix_import_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Invalid nonce' ), 400 );
    }

    $import_plugins = ! empty( $_POST['import_plugins'] ) ? 1 : 0;
    $import_theme   = ! empty( $_POST['import_theme'] ) ? 1 : 0;
    $import_widgets = ! empty( $_POST['import_widgets'] ) ? 1 : 0;
    $import_media   = ! empty( $_POST['import_media'] ) ? 1 : 0;
    $import_content = ! empty( $_POST['import_content'] ) ? 1 : 0;

    $upload_dir = wp_upload_dir();
    $tmp_dir = trailingslashit( $upload_dir['basedir'] ) . 'agenix-demo-import-' . time();
    wp_mkdir_p( $tmp_dir );

    // Accept uploaded zip
    if ( ! empty( $_FILES['demo_zip'] ) && is_uploaded_file( $_FILES['demo_zip']['tmp_name'] ) ) {
        $zip_path = $tmp_dir . '/' . sanitize_file_name( $_FILES['demo_zip']['name'] );
        if ( ! move_uploaded_file( $_FILES['demo_zip']['tmp_name'], $zip_path ) ) {
            wp_send_json_error( array( 'message' => 'Failed to move uploaded file.' ) );
        }
    } elseif ( ! empty( $_POST['demo_url'] ) ) {
        $url = esc_url_raw( $_POST['demo_url'] );
        $response = wp_remote_get( $url, array( 'timeout' => 60 ) );
        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            wp_send_json_error( array( 'message' => 'Failed to download remote demo.' ) );
        }
        $body = wp_remote_retrieve_body( $response );
        $zip_path = $tmp_dir . '/remote-demo.zip';
        file_put_contents( $zip_path, $body );
    } else {
        wp_send_json_error( array( 'message' => 'No demo file or URL provided.' ) );
    }

    // Unzip
    $zip = new ZipArchive();
    if ( $zip->open( $zip_path ) !== true ) {
        wp_send_json_error( array( 'message' => 'Invalid zip file.' ) );
    }
    $zip->extractTo( $tmp_dir );
    $zip->close();

    // Detect files
    $found = array(
        'plugins' => file_exists( $tmp_dir . '/plugins.json' ),
        'theme'   => file_exists( $tmp_dir . '/theme-options.json' ),
        'widgets' => file_exists( $tmp_dir . '/widgets.json' ),
        'media'   => is_dir( $tmp_dir . '/media' ),
        'wxr'     => file_exists( $tmp_dir . '/content.wxr') || file_exists( $tmp_dir . '/content.xml' ),
    );

    $log = array();

    // Plugins
    if ( $import_plugins && $found['plugins'] ) {
        $plugins_json = json_decode( file_get_contents( $tmp_dir . '/plugins.json' ), true );
        if ( is_array( $plugins_json ) ) {
            foreach ( $plugins_json as $plugin ) {
                $res = agenix_install_plugin_from_spec( $plugin, $tmp_dir );
                $log[] = $res;
            }
        }
    }

    // Theme options
    if ( $import_theme && $found['theme'] ) {
        $theme_json = json_decode( file_get_contents( $tmp_dir . '/theme-options.json' ), true );
        if ( is_array( $theme_json ) ) {
            foreach ( $theme_json as $key => $val ) {
                if ( $key === 'theme_mods' && is_array( $val ) ) {
                    foreach ( $val as $mod_key => $mod_val ) {
                        set_theme_mod( $mod_key, $mod_val );
                    }
                    $log[] = 'Imported theme_mods';
                } else {
                    update_option( $key, $val );
                    $log[] = "Updated option {$key}";
                }
            }
        }
    }

    // Widgets
    if ( $import_widgets && $found['widgets'] ) {
        $widgets_json = json_decode( file_get_contents( $tmp_dir . '/widgets.json' ), true );
        if ( is_array( $widgets_json ) ) {
            foreach ( $widgets_json as $opt_key => $opt_val ) {
                update_option( $opt_key, $opt_val );
                $log[] = "Imported widget option {$opt_key}";
            }
            if ( isset( $widgets_json['sidebars_widgets'] ) ) {
                wp_set_sidebars_widgets( $widgets_json['sidebars_widgets'] );
            }
        }
    }

    // Media
    if ( $import_media && $found['media'] ) {
        $media_dir = $tmp_dir . '/media';
        $files = scandir( $media_dir );
        foreach ( $files as $f ) {
            if ( in_array( $f, array( '.', '..' ), true ) ) continue;
            $file_path = $media_dir . '/' . $f;
            if ( is_file( $file_path ) ) {
                $attach_id = agenix_import_media_file( $file_path );
                $log[] = $attach_id ? "Imported media: {$f} (ID {$attach_id})" : "Failed media: {$f}";
            }
        }
    }

    // WXR
    if ( $import_content && $found['wxr'] ) {
        $wxr_file = file_exists( $tmp_dir . '/content.wxr' ) ? $tmp_dir . '/content.wxr' : $tmp_dir . '/content.xml';
        if ( ! class_exists( 'WP_Import' ) ) {
            if ( file_exists( AGENIX_DI_PATH . 'libs/wordpress-importer/wordpress-importer.php' ) ) {
                require_once AGENIX_DI_PATH . 'libs/wordpress-importer/wordpress-importer.php';
            }
        }
        if ( class_exists( 'WP_Import' ) ) {
            $importer = new WP_Import();
            $importer->fetch_attachments = true;
            ob_start();
            $importer->import( $wxr_file );
            ob_end_clean();
            $log[] = 'WXR import completed';
        } else {
            $log[] = 'WP Importer not available; WXR import skipped';
        }
    }

    // Cleanup
    // agenix_rrmdir( $tmp_dir );

    wp_send_json_success( array( 'message' => 'Import finished', 'log' => $log ) );
} );

/* ---------- Helper functions ---------- */

function agenix_install_plugin_from_spec( $plugin, $tmp_dir ) {
    if ( empty( $plugin['slug'] ) && empty( $plugin['source'] ) ) {
        return 'Invalid plugin spec';
    }

    // Install from zip inside package (source may be relative path)
    if ( ! empty( $plugin['source'] ) && ( 0 === strpos( $plugin['source'], 'file://' ) || file_exists( $tmp_dir . '/' . ltrim( $plugin['source'], '/' ) ) ) ) {
        $zip_path = ( 0 === strpos( $plugin['source'], 'file://' ) ) ? str_replace( 'file://', '', $plugin['source'] ) : $tmp_dir . '/' . ltrim( $plugin['source'], '/' );
        if ( file_exists( $zip_path ) ) {
            include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
            include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
            $upgrader = new Plugin_Upgrader( new WP_Upgrader_Skin() );
            $res = $upgrader->install( $zip_path );
            if ( is_wp_error( $res ) ) return 'Plugin install error: ' . $res->get_error_message();
            return 'Installed plugin from zip';
        }
    }

    // Install from WP repo by slug
    if ( ! empty( $plugin['slug'] ) ) {
        include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        $api = plugins_api( 'plugin_information', array( 'slug' => $plugin['slug'], 'fields' => array( 'sections' => false ) ) );
        if ( is_wp_error( $api ) ) {
            return 'Plugin API error for ' . $plugin['slug'];
        }
        $upgrader = new Plugin_Upgrader( new WP_Upgrader_Skin() );
        $res = $upgrader->install( $api->download_link );
        if ( is_wp_error( $res ) ) return 'Install error: ' . $res->get_error_message();
        $plugin_file = $plugin['slug'] . '/' . $plugin['slug'] . '.php';
        if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
            activate_plugin( $plugin_file );
            return 'Installed and activated ' . $plugin['slug'];
        }
        return 'Installed ' . $plugin['slug'];
    }

    return 'Plugin install skipped';
}

function agenix_import_media_file( $file_path ) {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $filetype = wp_check_filetype( basename( $file_path ), null );
    $upload = wp_upload_bits( basename( $file_path ), null, file_get_contents( $file_path ) );
    if ( $upload['error'] ) return false;

    $attachment = array(
        'post_mime_type' => $filetype['type'],
        'post_title'     => sanitize_file_name( basename( $file_path ) ),
        'post_content'   => '',
        'post_status'    => 'inherit'
    );
    $attach_id = wp_insert_attachment( $attachment, $upload['file'] );
    $attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
    wp_update_attachment_metadata( $attach_id, $attach_data );
    return $attach_id;
}

function agenix_rrmdir( $dir ) {
    if ( ! is_dir( $dir ) ) return;
    $files = array_diff( scandir( $dir ), array( '.', '..' ) );
    foreach ( $files as $file ) {
        $path = "$dir/$file";
        if ( is_dir( $path ) ) {
            agenix_rrmdir( $path );
        } else {
            @unlink( $path );
        }
    }
    @rmdir( $dir );
}
