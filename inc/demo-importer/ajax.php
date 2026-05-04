<?php
// inc/demo-importer/ajax.php  (replace existing handler with this)
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_ajax_agenix_demo_import_ajax', 'agenix_demo_import_ajax_handler' );

function agenix_demo_import_ajax_handler() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Permission denied', 'log' => array() ) );
    }

    if ( empty( $_POST['agenix_demo_import_nonce'] ) || ! wp_verify_nonce( $_POST['agenix_demo_import_nonce'], 'agenix_demo_import' ) ) {
        wp_send_json_error( array( 'message' => 'Invalid nonce', 'log' => array() ) );
    }

    // Initialize log collector
    $agenix_import_log = array();
    $log = function( $msg ) use ( &$agenix_import_log ) {
        $time = date( 'Y-m-d H:i:s' );
        $agenix_import_log[] = $time . ' - ' . $msg;
        error_log( 'Agenix Importer: ' . $msg );
    };

    $log( 'AJAX handler entered' );
    $log( 'POST keys: ' . implode( ', ', array_keys( $_POST ) ) );
    $log( 'FILES keys: ' . implode( ', ', array_keys( $_FILES ) ) );

    // Determine parts to import
    $parts = isset( $_POST['agenix_import_parts'] ) && is_array( $_POST['agenix_import_parts'] )
        ? array_map( 'sanitize_text_field', wp_unslash( $_POST['agenix_import_parts'] ) )
        : array( 'content', 'media', 'widgets', 'customizer', 'menus' );
    $log( 'Import parts: ' . implode( ',', $parts ) );

    // Handle uploaded file or selected demo
    $uploaded_file = '';
    if ( ! empty( $_FILES['agenix_demo_upload'] ) && ! empty( $_FILES['agenix_demo_upload']['tmp_name'] ) ) {
        $uploaded = $_FILES['agenix_demo_upload'];
        $log( 'Upload detected: original name ' . $uploaded['name'] . ' size ' . $uploaded['size'] );
        $upload_dir = wp_upload_dir();
        $base_dir = trailingslashit( $upload_dir['basedir'] ) . 'agenix-demo-import/';
        if ( ! file_exists( $base_dir ) ) wp_mkdir_p( $base_dir );
        $target = $base_dir . wp_unique_filename( $base_dir, sanitize_file_name( $uploaded['name'] ) );
        if ( ! move_uploaded_file( $uploaded['tmp_name'], $target ) ) {
            $log( 'move_uploaded_file failed' );
            wp_send_json_error( array( 'message' => 'Failed to move uploaded file.', 'log' => $agenix_import_log ) );
        }
        $uploaded_file = $target;
        $log( 'Uploaded file moved to: ' . $uploaded_file );
    } else {
        $choice = isset( $_POST['agenix_demo_choice'] ) ? sanitize_text_field( wp_unslash( $_POST['agenix_demo_choice'] ) ) : '';
        $log( 'Selected demo choice: ' . $choice );
        if ( empty( $choice ) ) {
            wp_send_json_error( array( 'message' => 'No demo selected or uploaded.', 'log' => $agenix_import_log ) );
        }
        $demos_file = get_template_directory() . '/inc/demo-importer/demos.json';
        if ( ! file_exists( $demos_file ) ) {
            $log( 'demos.json not found at ' . $demos_file );
            wp_send_json_error( array( 'message' => 'Demos list not found.', 'log' => $agenix_import_log ) );
        }
        $json = file_get_contents( $demos_file );
        $demos = json_decode( $json, true );
        if ( ! is_array( $demos ) ) {
            $log( 'demos.json decode failed' );
            wp_send_json_error( array( 'message' => 'Invalid demos list.', 'log' => $agenix_import_log ) );
        }
        $found = null;
        foreach ( $demos as $d ) {
            if ( isset( $d['id'] ) && $d['id'] === $choice ) {
                $found = $d;
                break;
            }
        }
        if ( ! $found ) {
            $log( 'Selected demo id not found in demos.json' );
            wp_send_json_error( array( 'message' => 'Selected demo not found.', 'log' => $agenix_import_log ) );
        }
        if ( $found['type'] === 'local' ) {
            $local_path = get_template_directory() . '/inc/demo-importer/' . ltrim( $found['file'], '/' );
            if ( ! file_exists( $local_path ) ) {
                $log( 'Local demo package not found: ' . $local_path );
                wp_send_json_error( array( 'message' => 'Local demo package not found.', 'log' => $agenix_import_log ) );
            }
            $uploaded_file = $local_path;
            $log( 'Using local demo package: ' . $uploaded_file );
        } else {
            $remote_url = esc_url_raw( $found['file'] );
            $log( 'Downloading remote demo: ' . $remote_url );
            $resp = wp_remote_get( $remote_url, array( 'timeout' => 60 ) );
            if ( is_wp_error( $resp ) ) {
                $log( 'Remote download failed: ' . $resp->get_error_message() );
                wp_send_json_error( array( 'message' => 'Failed to download remote demo.', 'log' => $agenix_import_log ) );
            }
            $code = wp_remote_retrieve_response_code( $resp );
            $log( 'Remote HTTP code: ' . $code );
            if ( $code !== 200 ) {
                wp_send_json_error( array( 'message' => 'Remote demo returned HTTP ' . $code, 'log' => $agenix_import_log ) );
            }
            $body = wp_remote_retrieve_body( $resp );
            if ( empty( $body ) ) {
                $log( 'Remote demo body empty' );
                wp_send_json_error( array( 'message' => 'Remote demo file empty.', 'log' => $agenix_import_log ) );
            }
            $upload_dir = wp_upload_dir();
            $base_dir = trailingslashit( $upload_dir['basedir'] ) . 'agenix-demo-import/';
            if ( ! file_exists( $base_dir ) ) wp_mkdir_p( $base_dir );
            $filename = basename( parse_url( $remote_url, PHP_URL_PATH ) );
            $target = $base_dir . wp_unique_filename( $base_dir, sanitize_file_name( $filename ) );
            if ( file_put_contents( $target, $body ) === false ) {
                $log( 'Failed to save remote demo file to ' . $target );
                wp_send_json_error( array( 'message' => 'Failed to save remote demo file.', 'log' => $agenix_import_log ) );
            }
            $uploaded_file = $target;
            $log( 'Remote demo saved to: ' . $uploaded_file );
        }
    }

    // Security: scan ZIP for PHP files and block
    $ext = strtolower( pathinfo( $uploaded_file, PATHINFO_EXTENSION ) );
    $log( 'Uploaded file extension: ' . $ext );
    if ( $ext === 'zip' ) {
        $zip = new ZipArchive();
        if ( $zip->open( $uploaded_file ) === true ) {
            for ( $i = 0; $i < $zip->numFiles; $i++ ) {
                $stat = $zip->statIndex( $i );
                $name = $stat['name'];
                $lower = strtolower( $name );
                if ( substr( $lower, -4 ) === '.php' || substr( $lower, -5 ) === '.phtml' ) {
                    $zip->close();
                    @unlink( $uploaded_file );
                    $log( 'Package contains PHP files: ' . $name );
                    wp_send_json_error( array( 'message' => 'Package contains PHP files. Import blocked for security.', 'log' => $agenix_import_log ) );
                }
            }
            $zip->close();
            $log( 'ZIP scan passed (no PHP files found)' );
        } else {
            $log( 'Failed to open ZIP for scanning' );
            wp_send_json_error( array( 'message' => 'Failed to open ZIP for scanning.', 'log' => $agenix_import_log ) );
        }
    }

    // Require importer runner
    $importer_file = get_template_directory() . '/inc/demo-importer/importer.php';
    if ( ! file_exists( $importer_file ) ) {
        $log( 'Importer implementation missing at ' . $importer_file );
        wp_send_json_error( array( 'message' => 'Importer implementation missing.', 'log' => $agenix_import_log ) );
    }
    require_once $importer_file;

    // Run import and capture result
    $log( 'Calling agenix_demo_import_run()' );
    $result = agenix_demo_import_run( $uploaded_file, $parts, $log ); // pass $log callback to importer
    if ( is_wp_error( $result ) ) {
        $log( 'Import returned WP_Error: ' . $result->get_error_message() );
        wp_send_json_error( array( 'message' => $result->get_error_message(), 'log' => $agenix_import_log ) );
    }

    $log( 'Import finished successfully' );
    wp_send_json_success( array( 'message' => is_string( $result ) ? $result : 'Import finished', 'log' => $agenix_import_log ) );
}
