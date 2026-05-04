<?php
/**
 * inc/demo-importer/importer.php
 *
 * Patched importer:
 * - Imports media first to build attachment map
 * - Imports content and replaces media references
 * - Handles serialized widget data replacement
 * - Creates/assigns menus from WXR nav_menu terms and items
 * - Checks plugins.json and warns if required plugins missing
 * - Accepts optional logger callable as third parameter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function agenix_demo_import_run( $package_path, $parts = array(), $logger = null ) {
    $log = function( $msg ) use ( $logger ) {
        $time = date( 'Y-m-d H:i:s' );
        $line = $time . ' - ' . $msg;
        if ( is_callable( $logger ) ) {
            call_user_func( $logger, $line );
        }
        error_log( 'Agenix Importer: ' . $msg );
    };

    if ( ! file_exists( $package_path ) ) {
        $log( 'Package file not found: ' . $package_path );
        return new WP_Error( 'no_file', 'Package file not found.' );
    }

    $log( 'Starting import for ' . $package_path );

    $ext = strtolower( pathinfo( $package_path, PATHINFO_EXTENSION ) );
    $xml_path = '';
    $widgets_path = '';
    $customizer_path = '';
    $extract_dir = '';

    // Attachment map: original basename => new attachment ID
    $attachment_map = array();

    // Optional plugins list (plugins.json inside package root)
    $plugins_list = array();

    // Extract ZIP if needed
    if ( 'zip' === $ext ) {
        $zip = new ZipArchive();
        if ( $zip->open( $package_path ) !== true ) {
            $log( 'Failed to open ZIP: ' . $package_path );
            return new WP_Error( 'zip_open', 'Failed to open ZIP file.' );
        }

        $extract_dir = dirname( $package_path ) . '/extract-' . time() . '/';
        if ( ! file_exists( $extract_dir ) ) wp_mkdir_p( $extract_dir );
        $log( 'Extracting ZIP to ' . $extract_dir );

        for ( $i = 0; $i < $zip->numFiles; $i++ ) {
            $stat = $zip->statIndex( $i );
            $name = $stat['name'];
            $sanitized = ltrim( $name, '/\\' );
            $target_path = $extract_dir . $sanitized;

            $real_extract = realpath( $extract_dir );
            $target_dir = dirname( $target_path );
            if ( ! file_exists( $target_dir ) ) wp_mkdir_p( $target_dir );
            $real_target_dir = realpath( $target_dir );
            if ( $real_extract === false || $real_target_dir === false || strpos( $real_target_dir, $real_extract ) !== 0 ) {
                $zip->close();
                $log( 'Path traversal detected in ZIP entry: ' . $name );
                return new WP_Error( 'zip_traversal', 'Invalid ZIP entry detected.' );
            }

            $zip->extractTo( $extract_dir, $name );
        }
        $zip->close();

        @file_put_contents( $extract_dir . '.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5)$\">\n  Deny from all\n</FilesMatch>\n" );
        $log( 'ZIP extracted and .htaccess created' );

        // Find files
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $extract_dir ) );
        foreach ( $it as $f ) {
            if ( $f->isDir() ) continue;
            $path = $f->getPathname();
            $lower = strtolower( $path );
            if ( substr( $lower, -4 ) === '.xml' && empty( $xml_path ) ) {
                $xml_path = $path;
            } elseif ( ( substr( $lower, -4 ) === '.wie' || substr( $lower, -5 ) === '.json' ) && empty( $widgets_path ) ) {
                // prefer widgets.wie or widgets.json
                $widgets_path = $path;
            } elseif ( substr( $lower, -5 ) === '.json' && empty( $customizer_path ) ) {
                if ( strpos( $lower, 'customizer' ) !== false || strpos( $lower, 'theme_mod' ) !== false ) {
                    $customizer_path = $path;
                }
            } elseif ( basename( $lower ) === 'plugins.json' ) {
                $plugins_list = json_decode( file_get_contents( $path ), true );
                if ( ! is_array( $plugins_list ) ) $plugins_list = array();
            }
        }
        $log( 'Search results: xml=' . var_export( $xml_path, true ) . ' widgets=' . var_export( $widgets_path, true ) . ' customizer=' . var_export( $customizer_path, true ) );
    } else {
        if ( 'xml' === $ext ) $xml_path = $package_path;
        elseif ( 'wie' === $ext || 'json' === $ext ) $widgets_path = $package_path;
        $log( 'Non-zip package: xml=' . var_export( $xml_path, true ) . ' widgets=' . var_export( $widgets_path, true ) );
    }

    // If plugins.json lists required plugins, check activation
    if ( ! empty( $plugins_list ) && is_array( $plugins_list ) ) {
        $missing = array();
        foreach ( $plugins_list as $slug ) {
            // plugin path may be plugin-folder/plugin-file.php or slug
            if ( ! is_plugin_active( $slug ) ) {
                // try to find plugin file by slug
                $found = false;
                $all_plugins = get_plugins();
                foreach ( $all_plugins as $file => $meta ) {
                    if ( strpos( $file, $slug ) !== false || ( isset( $meta['TextDomain'] ) && $meta['TextDomain'] === $slug ) ) {
                        if ( is_plugin_active( $file ) ) {
                            $found = true;
                            break;
                        }
                    }
                }
                if ( ! $found ) $missing[] = $slug;
            }
        }
        if ( ! empty( $missing ) ) {
            $log( 'Missing required plugins: ' . implode( ',', $missing ) );
            return new WP_Error( 'missing_plugins', 'Required plugins missing: ' . implode( ', ', $missing ) . '. Please install/activate them before importing.' );
        }
    }

    // -------------------------
    // MEDIA FIRST (so we can map attachments)
    // -------------------------
    if ( in_array( 'media', $parts, true ) && ! empty( $extract_dir ) ) {
        $log( 'Scanning for media files in ' . $extract_dir );
        $media_files = array();
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $extract_dir ) );
        foreach ( $it as $f ) {
            if ( $f->isDir() ) continue;
            $path = $f->getPathname();
            if ( preg_match( '/\.(jpe?g|png|gif|webp|svg|mp4|mp3|pdf)$/i', $path ) ) {
                $media_files[] = $path;
            }
        }
        $log( 'Found ' . count( $media_files ) . ' media files' );

        global $wpdb;
        foreach ( $media_files as $file_path ) {
            $basename = basename( $file_path );

            // Try to find existing attachment by filename in uploads
            $existing_attach_id = 0;
            $like = '%' . $wpdb->esc_like( $basename ) . '%';
            $existing_attach_id = $wpdb->get_var( $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s LIMIT 1",
                $like
            ) );
            if ( $existing_attach_id ) {
                $attachment_map[ $basename ] = (int) $existing_attach_id;
                $log( 'Skipping copy, attachment already exists for ' . $basename . ' (ID ' . $existing_attach_id . ')' );
                continue;
            }

            $upload_dir = wp_upload_dir();
            $dest_dir = $upload_dir['path'];
            if ( ! file_exists( $dest_dir ) ) wp_mkdir_p( $dest_dir );
            $dest = $dest_dir . '/' . wp_unique_filename( $dest_dir, $basename );

            if ( ! copy( $file_path, $dest ) ) {
                $log( 'Failed to copy media file: ' . $file_path );
                continue;
            }

            $filetype = wp_check_filetype( $dest, null );
            $attachment = array(
                'post_mime_type' => $filetype['type'] ? $filetype['type'] : 'application/octet-stream',
                'post_title'     => preg_replace( '/\.[^.]+$/', '', basename( $dest ) ),
                'post_content'   => '',
                'post_status'    => 'inherit',
            );

            $attach_id = wp_insert_attachment( $attachment, $dest );
            if ( ! is_wp_error( $attach_id ) ) {
                require_once ABSPATH . 'wp-admin/includes/image.php';
                $meta = wp_generate_attachment_metadata( $attach_id, $dest );
                wp_update_attachment_metadata( $attach_id, $meta );
                $attachment_map[ $basename ] = $attach_id;
                $log( 'Imported media ' . $basename . ' as attachment ID ' . $attach_id );

                if ( function_exists( 'md5_file' ) ) {
                    $hash = @md5_file( $file_path );
                    if ( $hash ) update_post_meta( $attach_id, '_agenix_media_hash', $hash );
                }
            } else {
                $log( 'Failed to insert attachment for ' . $dest );
            }
        }
    } else {
        $log( 'Skipping media import (not requested or no extract dir)' );
    }

    // -------------------------
    // CONTENT import (WXR) - after media so we can replace references
    // -------------------------
    if ( in_array( 'content', $parts, true ) && $xml_path ) {
        $log( 'Parsing XML: ' . $xml_path );
        libxml_use_internal_errors( true );
        $xml = simplexml_load_file( $xml_path, 'SimpleXMLElement', LIBXML_NOCDATA );
        if ( ! $xml ) {
            $errs = libxml_get_errors();
            $msg = 'Failed to parse XML.';
            if ( ! empty( $errs ) ) $msg .= ' ' . $errs[0]->message;
            $log( 'XML parse error: ' . $msg );
            return new WP_Error( 'xml_parse', $msg );
        }

        // Build menu import data from XML (nav_menu terms + items)
        $menu_import = array(); // name => array( items => [ ... ] )
        if ( isset( $xml->channel->term ) ) {
            foreach ( $xml->channel->term as $term ) {
                $term_name = (string) $term->name;
                $term_tax = (string) $term->taxonomy;
                if ( 'nav_menu' === $term_tax ) {
                    if ( ! isset( $menu_import[ $term_name ] ) ) $menu_import[ $term_name ] = array( 'items' => array() );
                }
            }
        }
        // Collect menu items (wp:term relationships and menu items are in items with post_type nav_menu_item)
        foreach ( $xml->channel->item as $item ) {
            $namespaces = $item->getNamespaces( true );
            $wp = isset( $namespaces['wp'] ) ? $item->children( $namespaces['wp'] ) : null;
            $post_type = 'post';
            if ( $wp && isset( $wp->post_type ) ) $post_type = (string) $wp->post_type;
            if ( 'nav_menu_item' === $post_type ) {
                // get title and postmeta for menu item
                $title = (string) $item->title;
                $link = (string) $item->link;
                $menu_name = '';
                if ( $wp && isset( $wp->postmeta ) ) {
                    foreach ( $wp->postmeta as $meta ) {
                        $k = (string) $meta->meta_key;
                        $v = (string) $meta->meta_value;
                        if ( '_menu_item_menu_item_parent' === $k ) {
                            // parent handled later
                        } elseif ( '_menu_item_object' === $k ) {
                            // object type
                        } elseif ( '_menu_item_object_id' === $k ) {
                            // original object id
                        } elseif ( '_menu_item_type' === $k ) {
                            // type
                        } elseif ( '_menu_item_url' === $k ) {
                            $link = $v;
                        } elseif ( '_menu_item_menu' === $k ) {
                            $menu_name = $v;
                        }
                    }
                }
                // fallback: try to find menu by taxonomy terms attached to this item
                if ( empty( $menu_name ) && isset( $item->category ) ) {
                    foreach ( $item->category as $cat ) {
                        $attr = $cat->attributes();
                        if ( isset( $attr['domain'] ) && (string) $attr['domain'] === 'nav_menu' ) {
                            $menu_name = (string) $cat;
                        }
                    }
                }
                if ( ! empty( $menu_name ) ) {
                    if ( ! isset( $menu_import[ $menu_name ] ) ) $menu_import[ $menu_name ] = array( 'items' => array() );
                    $menu_import[ $menu_name ]['items'][] = array(
                        'title' => $title,
                        'url'   => $link,
                        'raw'   => $item,
                    );
                }
            }
        }

        $items = isset( $xml->channel->item ) ? $xml->channel->item : array();
        $count = is_array( $items ) ? count( $items ) : count( iterator_to_array( $items ) );
        $log( 'Found ' . $count . ' items in XML' );

        foreach ( $xml->channel->item as $item ) {
            $title = isset( $item->title ) ? (string) $item->title : '';
            $namespaces = $item->getNamespaces( true );
            $post_type = 'post';
            $wp = null;
            if ( isset( $namespaces['wp'] ) ) {
                $wp = $item->children( $namespaces['wp'] );
                if ( isset( $wp->post_type ) ) $post_type = (string) $wp->post_type;
            }
            $log( 'Processing item: ' . $title . ' (post_type=' . $post_type . ')' );

            if ( ! in_array( $post_type, array( 'post', 'page' ), true ) ) {
                $log( 'Skipping item (unsupported post_type): ' . $post_type );
                continue;
            }

            // Unique checks: slug, title, stored original id
            $post_name = '';
            $post_guid = '';
            if ( $wp ) {
                if ( isset( $wp->post_name ) ) $post_name = (string) $wp->post_name;
                if ( isset( $wp->post_id ) ) $post_guid = (string) $wp->post_id;
            }
            $post_slug = $post_name ? $post_name : sanitize_title( $title );

            $existing = null;
            if ( $post_slug ) $existing = get_page_by_path( $post_slug, OBJECT, $post_type );
            if ( ! $existing ) $existing = get_page_by_title( $title, OBJECT, $post_type );
            if ( ! $existing && ! empty( $post_guid ) ) {
                $existing_query = new WP_Query( array(
                    'post_type'      => $post_type,
                    'meta_query'     => array(
                        array(
                            'key'     => '_agenix_wxr_id',
                            'value'   => $post_guid,
                            'compare' => '=',
                        ),
                    ),
                    'posts_per_page' => 1,
                ) );
                if ( $existing_query->have_posts() ) $existing = $existing_query->posts[0];
            }
            if ( $existing ) {
                $log( 'Skipping existing ' . $post_type . ' (title/slug/guid): ' . $title );
                continue;
            }

            // Content
            $content = '';
            $encoded = $item->children( 'http://purl.org/rss/1.0/modules/content/' );
            if ( isset( $encoded->encoded ) ) $content = (string) $encoded->encoded;
            else $content = (string) $item->description;

            $status = 'publish';
            if ( $wp && isset( $wp->status ) ) $status = (string) $wp->status;

            // Replace any original media filenames/URLs in content using attachment_map
            if ( ! empty( $attachment_map ) ) {
                foreach ( $attachment_map as $orig_name => $attach_id ) {
                    $new_url = wp_get_attachment_url( $attach_id );
                    // replace full URLs ending with orig_name
                    $content = preg_replace_callback( '#https?://[^"\']*' . preg_quote( $orig_name, '#' ) . '#i', function( $m ) use ( $new_url ) {
                        return $new_url;
                    }, $content );
                    // replace bare filename occurrences
                    if ( stripos( $content, $orig_name ) !== false ) {
                        $content = str_ireplace( $orig_name, basename( $new_url ), $content );
                    }
                }
            }

            $postarr = array(
                'post_title'   => wp_strip_all_tags( $title ),
                'post_content' => wp_kses_post( $content ),
                'post_status'  => in_array( $status, array( 'publish', 'draft', 'pending', 'private' ), true ) ? $status : 'publish',
                'post_type'    => $post_type,
                'post_author'  => get_current_user_id(),
            );

            $new_id = wp_insert_post( $postarr );
            if ( is_wp_error( $new_id ) ) {
                $log( 'wp_insert_post failed for ' . $title . ': ' . $new_id->get_error_message() );
                continue;
            }

            if ( ! empty( $post_guid ) ) update_post_meta( $new_id, '_agenix_wxr_id', $post_guid );
            $log( 'Created ' . $post_type . ' ID ' . $new_id . ' - ' . $title );

            // Featured image mapping: if WXR provided filename or original attachment id
            if ( $wp && isset( $wp->postmeta ) ) {
                foreach ( $wp->postmeta as $meta ) {
                    if ( (string) $meta->meta_key === '_thumbnail_id' ) {
                        $thumb_val = (string) $meta->meta_value;
                        $thumb_basename = basename( $thumb_val );
                        if ( isset( $attachment_map[ $thumb_basename ] ) ) {
                            update_post_meta( $new_id, '_thumbnail_id', $attachment_map[ $thumb_basename ] );
                            $log( 'Set featured image for post ID ' . $new_id . ' to attachment ' . $attachment_map[ $thumb_basename ] );
                        }
                    }
                }
            }

            // new Elementor meta handling: if post has _elementor_data meta, copy it over (handles basic cases where content is built with Elementor and media references are inside _elementor_data)
            if ( $wp && isset( $wp->postmeta ) ) {
                foreach ( $wp->postmeta as $meta ) {
                    $key = (string) $meta->meta_key;
                    $val = (string) $meta->meta_value;
                    if ( in_array( $key, array('_elementor_data','_elementor_edit_mode','_elementor_template_type'), true ) ) {
                        update_post_meta( $new_id, $key, $val );
                        $log( "Restored Elementor meta $key for post $new_id" );
                    }
                }
            }

        }
    } else {
        $log( 'Skipping content import (no xml or not requested)' );
    }

    // -------------------------
    // WIDGETS: handle serialized data replacement if needed
    // -------------------------
    if ( in_array( 'widgets', $parts, true ) && ! empty( $widgets_path ) && file_exists( $widgets_path ) ) {
        $log( 'Importing widgets from ' . $widgets_path );
        $content = file_get_contents( $widgets_path );
        $data = json_decode( $content, true );
        if ( is_array( $data ) ) {
            if ( isset( $data['sidebars'] ) && isset( $data['widgets'] ) ) {
                $sidebars = $data['sidebars'];
                $widgets = $data['widgets'];

                // recursive replacer for serialized strings and arrays
                $replace_media_in_value = function( $value ) use ( &$attachment_map ) {
                    if ( is_string( $value ) ) {
                        foreach ( $attachment_map as $orig => $aid ) {
                            $new_url = wp_get_attachment_url( $aid );
                            if ( stripos( $value, $orig ) !== false ) {
                                $value = str_ireplace( $orig, basename( $new_url ), $value );
                            }
                            $value = preg_replace_callback( '#https?://[^"\']*' . preg_quote( $orig, '#' ) . '#i', function( $m ) use ( $new_url ) {
                                return $new_url;
                            }, $value );
                        }
                        // attempt to detect serialized string and replace inside it
                        if ( @unserialize( $value ) !== false || $value === 'b:0;' ) {
                            $un = @unserialize( $value );
                            if ( is_array( $un ) ) {
                                array_walk_recursive( $un, function( &$v ) use ( &$attachment_map ) {
                                    if ( is_string( $v ) ) {
                                        foreach ( $attachment_map as $orig => $aid ) {
                                            $new_url = wp_get_attachment_url( $aid );
                                            if ( stripos( $v, $orig ) !== false ) $v = str_ireplace( $orig, basename( $new_url ), $v );
                                            $v = preg_replace_callback( '#https?://[^"\']*' . preg_quote( $orig, '#' ) . '#i', function( $m ) use ( $new_url ) {
                                                return $new_url;
                                            }, $v );
                                        }
                                    }
                                } );
                                $value = serialize( $un );
                            }
                        }
                    } elseif ( is_array( $value ) ) {
                        array_walk_recursive( $value, function( &$v ) use ( &$attachment_map ) {
                            if ( is_string( $v ) ) {
                                foreach ( $attachment_map as $orig => $aid ) {
                                    $new_url = wp_get_attachment_url( $aid );
                                    if ( stripos( $v, $orig ) !== false ) $v = str_ireplace( $orig, basename( $new_url ), $v );
                                    $v = preg_replace_callback( '#https?://[^"\']*' . preg_quote( $orig, '#' ) . '#i', function( $m ) use ( $new_url ) {
                                        return $new_url;
                                    }, $v );
                                }
                            }
                        } );
                    }
                    return $value;
                };

                foreach ( $widgets as $widget_base => $instances ) {
                    $option_name = 'widget_' . $widget_base;
                    $existing = get_option( $option_name, array() );
                    if ( ! is_array( $existing ) ) $existing = array();
                    foreach ( $instances as $instance ) {
                        // replace media references inside instance (handles nested arrays and serialized strings)
                        $instance = array_map_recursive( $instance, function( $v ) use ( $replace_media_in_value ) {
                            return $replace_media_in_value( $v );
                        } );
                        $existing[] = $instance;
                    }
                    update_option( $option_name, $existing );
                }

                // Merge sidebars_widgets
                $existing_sb = get_option( 'sidebars_widgets', array() );
                if ( ! is_array( $existing_sb ) ) $existing_sb = array();
                foreach ( $sidebars as $sb_key => $sb_widgets ) {
                    if ( ! isset( $existing_sb[ $sb_key ] ) || ! is_array( $existing_sb[ $sb_key ] ) ) {
                        $existing_sb[ $sb_key ] = $sb_widgets;
                    } else {
                        foreach ( $sb_widgets as $w ) {
                            if ( ! in_array( $w, $existing_sb[ $sb_key ], true ) ) {
                                $existing_sb[ $sb_key ][] = $w;
                            }
                        }
                    }
                }
                update_option( 'sidebars_widgets', $existing_sb );
                $log( 'Widgets merged successfully' );
            } elseif ( isset( $data['sidebars_widgets'] ) ) {
                $existing_sb = get_option( 'sidebars_widgets', array() );
                $merged = array_merge( (array) $existing_sb, (array) $data['sidebars_widgets'] );
                update_option( 'sidebars_widgets', $merged );
                $log( 'sidebars_widgets merged' );
            } else {
                update_option( 'agenix_imported_widgets_raw', $data );
                $log( 'Widgets format unknown; saved raw to option agenix_imported_widgets_raw' );
            }
        } else {
            $log( 'Widgets JSON decode failed' );
        }
    } else {
        $log( 'Skipping widgets import' );
    }

    // -------------------------
    // CUSTOMIZER
    // -------------------------
    if ( in_array( 'customizer', $parts, true ) && ! empty( $customizer_path ) && file_exists( $customizer_path ) ) {
        $log( 'Importing customizer from ' . $customizer_path );
        $json = file_get_contents( $customizer_path );
        $arr = json_decode( $json, true );
        if ( is_array( $arr ) ) {
            foreach ( $arr as $k => $v ) {
                $existing = get_theme_mod( $k );
                if ( $existing === null ) set_theme_mod( $k, $v );
            }
            $log( 'Customizer merged' );
        } else {
            $log( 'Customizer JSON decode failed' );
        }
    } else {
        $log( 'Skipping customizer import' );
    }

    // -------------------------
    // MENUS: create and assign from collected menu_import (if any)
    // -------------------------
    if ( isset( $menu_import ) && is_array( $menu_import ) && ! empty( $menu_import ) ) {
        foreach ( $menu_import as $menu_name => $menu_data ) {
            if ( empty( $menu_name ) ) continue;
            $menu_obj = wp_get_nav_menu_object( $menu_name );
            if ( ! $menu_obj ) {
                $menu_id = wp_create_nav_menu( $menu_name );
                $log( 'Created menu: ' . $menu_name . ' (ID ' . $menu_id . ')' );
            } else {
                $menu_id = $menu_obj->term_id;
                $log( 'Menu exists: ' . $menu_name . ' (ID ' . $menu_id . ')' );
            }
            // Add items if provided
            if ( ! empty( $menu_data['items'] ) ) {
                foreach ( $menu_data['items'] as $mi ) {
                    $title = isset( $mi['title'] ) ? $mi['title'] : '';
                    $url = isset( $mi['url'] ) ? $mi['url'] : '';
                    // Avoid duplicates: check if menu item with same title exists
                    $exists = false;
                    $items = wp_get_nav_menu_items( $menu_id );
                    if ( is_array( $items ) ) {
                        foreach ( $items as $it ) {
                            if ( $it->title === $title && $it->url === $url ) {
                                $exists = true;
                                break;
                            }
                        }
                    }
                    if ( ! $exists ) {
                        wp_update_nav_menu_item( $menu_id, 0, array(
                            'menu-item-title'  => $title,
                            'menu-item-url'    => $url,
                            'menu-item-status' => 'publish',
                        ) );
                        $log( 'Added menu item "' . $title . '" to menu ' . $menu_name );
                    }
                }
            }
            // Assign to first theme location if empty
            $theme_locations = get_registered_nav_menus();
            $locations = get_theme_mod( 'nav_menu_locations', array() );
            $keys = array_keys( $theme_locations );
            if ( ! empty( $keys ) && empty( $locations[ $keys[0] ] ) ) {
                $locations[ $keys[0] ] = $menu_id;
                set_theme_mod( 'nav_menu_locations', $locations );
                $log( 'Assigned menu "' . $menu_name . '" to location ' . $keys[0] );
            }
        }
    } else {
        $log( 'No menus found in WXR or menus import skipped' );
    }

    flush_rewrite_rules();
    $log( 'Import completed for ' . $package_path );

    // Clean up extracted folder
    if ( ! empty( $extract_dir ) && is_dir( $extract_dir ) ) {
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $extract_dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $it as $file ) {
            if ( $file->isDir() ) @rmdir( $file->getRealPath() );
            else @unlink( $file->getRealPath() );
        }
        @rmdir( $extract_dir );
        $log( 'Extract dir cleaned: ' . $extract_dir );
    }

    return 'Import completed. Check logs for details.';
}

/**
 * Helper: recursively apply callback to array values (preserves non-arrays)
 */
if ( ! function_exists( 'array_map_recursive' ) ) {
    function array_map_recursive( $input, $callback ) {
        if ( is_array( $input ) ) {
            $out = array();
            foreach ( $input as $k => $v ) {
                if ( is_array( $v ) ) $out[ $k ] = array_map_recursive( $v, $callback );
                else $out[ $k ] = call_user_func( $callback, $v );
            }
            return $out;
        } else {
            return call_user_func( $callback, $input );
        }
    }
}
