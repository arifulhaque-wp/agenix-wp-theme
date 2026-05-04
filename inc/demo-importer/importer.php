<?php
/**
 * inc/demo-importer/importer.php
 *
 * Full importer with Elementor meta restore, widget content fix,
 * media ID mapping, and menu creation/assignment.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function agenix_demo_import_run( $package_path, $parts = array(), $logger = null ) {
    $log = function ( $msg ) use ( $logger ) {
        $line = date( 'Y-m-d H:i:s' ) . ' - ' . $msg;

        if ( is_callable( $logger ) ) {
            call_user_func( $logger, $line );
        }

        error_log( 'Agenix Importer: ' . $msg );
    };

    if ( ! file_exists( $package_path ) ) {
        return new WP_Error( 'no_file', 'Package file not found.' );
    }

    $ext             = strtolower( pathinfo( $package_path, PATHINFO_EXTENSION ) );
    $xml_path        = '';
    $widgets_path    = '';
    $customizer_path = '';
    $extract_dir     = '';
    $attachment_map  = array(  );
// original ID => new ID

// --- Extract ZIP ---
    if ( 'zip' === $ext ) {
        $zip = new ZipArchive();
        if ( $zip->open( $package_path ) !== true ) {
            return new WP_Error( 'zip_open', 'Failed to open ZIP' );
        }

        $extract_dir = dirname( $package_path ) . '/extract-' . time() . '/';
        wp_mkdir_p( $extract_dir );
        $zip->extractTo( $extract_dir );
        $zip->close();
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $extract_dir ) );
        foreach ( $it as $f ) {
            if ( $f->isDir() ) {
                continue;
            }

            $path  = $f->getPathname();
            $lower = strtolower( $path );
            if ( substr( $lower, -4 ) === '.xml' ) {
                $xml_path = $path;
            } elseif ( substr( $lower, -4 ) === '.wie' || substr( $lower, -5 ) === '.json' ) {
                $widgets_path = $path;
            } elseif ( strpos( $lower, 'customizer' ) !== false ) {
                $customizer_path = $path;
            }
        }
    } else {
        if ( 'xml' === $ext ) {
            $xml_path = $package_path;
        } elseif ( 'wie' === $ext || 'json' === $ext ) {
            $widgets_path = $package_path;
        }
    }

// --- Media import first ---
    if ( in_array( 'media', $parts, true ) && $extract_dir ) {
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $extract_dir ) );
        foreach ( $it as $f ) {
            if ( $f->isDir() ) {
                continue;
            }

            $path = $f->getPathname();
            if ( ! preg_match( '/\.(jpe?g|png|gif|webp|svg)$/i', $path ) ) {
                continue;
            }

            $basename   = basename( $path );
            $upload_dir = wp_upload_dir();
            $dest       = $upload_dir[ 'path' ] . '/' . wp_unique_filename( $upload_dir[ 'path' ], $basename );
            copy( $path, $dest );
            $filetype = wp_check_filetype( $dest, null );
            $att      = array(
                'post_mime_type' => $filetype[ 'type' ],
                'post_title'     => preg_replace( '/\.[^.]+$/', '', $basename ),
                'post_status'    => 'inherit',
            );
            $id = wp_insert_attachment( $att, $dest );
            if ( ! is_wp_error( $id ) ) {
                require_once ABSPATH . 'wp-admin/includes/image.php';
                $meta = wp_generate_attachment_metadata( $id, $dest );
                wp_update_attachment_metadata( $id, $meta );
                $attachment_map[ $basename ] = $id;
                $log( "Imported media $basename as ID $id" );
            }
        }
    }

// --- Content import ---
    if ( in_array( 'content', $parts, true ) && $xml_path ) {
        libxml_use_internal_errors( true );
        $xml = simplexml_load_file( $xml_path, 'SimpleXMLElement', LIBXML_NOCDATA );
        foreach ( $xml->channel->item as $item ) {
            $title      = (string) $item->title;
            $namespaces = $item->getNamespaces( true );
            $wp         = $item->children( $namespaces[ 'wp' ] );
            $ptype      = (string) $wp->post_type;
            if ( ! in_array( $ptype, array( 'post', 'page', 'attachment' ) ) ) {
                continue;
            }

// Skip duplicates
            if ( get_page_by_title( $title, OBJECT, $ptype ) ) {
                continue;
            }

            if ( 'attachment' === $ptype ) {
                $basename = basename( (string) $wp->attachment_url );
                if ( isset( $attachment_map[ $basename ] ) ) {
                    update_post_meta( $attachment_map[ $basename ], '_agenix_orig_id', (string) $wp->post_id );
                }

                continue;
            }

            $content = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
            if ( ! $content ) {
                $content = (string) $item->description;
            }

// Replace media URLs
            foreach ( $attachment_map as $basename => $id ) {
                $url     = wp_get_attachment_url( $id );
                $content = str_ireplace( $basename, basename( $url ), $content );
                $content = preg_replace( '#https?://[^"\']*' . preg_quote( $basename, '#' ) . '#i', $url, $content );
            }

            $postarr = array(
                'post_title'   => wp_strip_all_tags( $title ),
                'post_content' => $content,
                'post_status'  => 'publish',
                'post_type'    => $ptype,
                'post_author'  => get_current_user_id(),
             );
            $new_id = wp_insert_post( $postarr );
            if ( is_wp_error( $new_id ) ) {
                continue;
            }

            // Restore Elementor meta
            $elementor_keys = array(
                '_elementor_data',
                '_elementor_edit_mode',
                '_elementor_version',
                '_elementor_template_type',
             );

            foreach ( $wp->postmeta as $meta ) {
                $key = (string) $meta->meta_key;
                $val = (string) $meta->meta_value;

                if ( in_array( $key, $elementor_keys, true ) ) {
                    update_post_meta( $new_id, $key, wp_slash( $val ) );
                    $log( "Restored Elementor meta $key for post $new_id" );
                }

                if ( '_thumbnail_id' === $key ) {
                    $basename = basename( $val );

                    if ( isset( $attachment_map[ $basename ] ) ) {
                        update_post_meta( $new_id, '_thumbnail_id', $attachment_map[ $basename ] );
                        $log( "Updated thumbnail for post $new_id to attachment ID {$attachment_map[ $basename ]}" );
                    }
                }
            }

            if ( '_elementor_data' === $key ) {
                $data = json_decode( $val, true );

                if ( is_array( $data ) ) {
                    array_walk_recursive( $data, function ( &$v ) use ( $id_map ) {

                        if ( is_numeric( $v ) && isset( $id_map[ $v ] ) ) {
                            $v = $id_map[ $v ]; // replace old ID with new
                        }
                    } );
                    update_post_meta( $new_id, '_elementor_data', wp_slash( json_encode( $data ) ) );
                    $log( "Updated Elementor JSON IDs for post $new_id" );
                }
            }
        }
    }

// --- Widgets ---
    if ( in_array( 'widgets', $parts, true ) && $widgets_path && file_exists( $widgets_path ) ) {
        $data = json_decode( file_get_contents( $widgets_path ), true );
        if ( isset( $data[ 'widgets' ] ) ) {
            foreach ( $data[ 'widgets' ] as $base => $instances ) {
                $opt      = 'widget_' . $base;
                $existing = get_option( $opt, array(  ) );
                foreach ( $instances as $inst ) {
                    // Replace media URLs inside widget instance
                    array_walk_recursive( $inst, function ( &$v ) use ( $attachment_map ) {

                        if ( is_string( $v ) ) {
                            foreach ( $attachment_map as $basename => $id ) {
                                $url = wp_get_attachment_url( $id );
                                $v   = str_ireplace( $basename, basename( $url ), $v );
                                $v   = preg_replace( '#https?://[^"\']*' . preg_quote( $basename, '#' ) . '#i', $url, $v );
                            }
                        }
                    } );
                    $existing[  ] = $inst;
                }

                update_option( $opt, $existing );
            }
        }
    }

// --- Customizer ---
    if ( in_array( 'customizer', $parts, true ) && $customizer_path && file_exists( $customizer_path ) ) {
        $arr = json_decode( file_get_contents( $customizer_path ), true );
        if ( is_array( $arr ) ) {
            foreach ( $arr as $k => $v ) {
                set_theme_mod( $k, $v );
            }
        }
    }

    // After handling customizer
    $elementor_settings_path = $extract_dir . 'elementor.json';

    if ( file_exists( $elementor_settings_path ) ) {
        $json = file_get_contents( $elementor_settings_path );
        $data = json_decode( $json, true );

        if ( is_array( $data ) ) {
            // Elementor stores settings in options
            update_option( 'elementor_settings', $data );

            // If kit ID is included, set active kit
            if ( isset( $data[ 'active_kit' ] ) ) {
                update_option( 'elementor_active_kit', $data[ 'active_kit' ] );
            }

            $log( 'Restored Elementor global settings from elementor.json' );
        }
    }

    // --- Menus ---
    $menus = wp_get_nav_menus();

    if ( $menus ) {
        $locations       = get_theme_mod( 'nav_menu_locations', array(  ) );
        $theme_locations = get_registered_nav_menus();

        foreach ( $menus as $menu ) {
            $keys = array_keys( $theme_locations );

            if ( $keys && empty( $locations[ $keys[ 0 ] ] ) ) {
                $locations[ $keys[ 0 ] ] = $menu->term_id;
                set_theme_mod( 'nav_menu_locations', $locations );
                break;
            }
        }
    }

    flush_rewrite_rules();
    return 'Import completed. Check logs for details.';
}
