<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Agenix Options - Admin Pages (updated with Importer UI)
 * Place this file at: inc/demo-importer/admin-pages.php
 */

// Use stylesheet functions so child themes are supported
$agenix_base_uri  = get_stylesheet_directory_uri() . '/inc/demo-importer/';
$agenix_base_path = get_stylesheet_directory() . '/inc/demo-importer/';

if ( ! defined( 'AGENIX_DI_URL' ) ) {
    define( 'AGENIX_DI_URL', $agenix_base_uri );
}

if ( ! defined( 'AGENIX_DI_PATH' ) ) {
    define( 'AGENIX_DI_PATH', $agenix_base_path );
}

/* ---------- Enqueue admin assets ---------- */
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( isset( $_GET['page'] ) && 'agenix-options' === $_GET['page'] ) {
        wp_enqueue_style( 'agenix-di-admin', AGENIX_DI_URL . 'assets/css/admin.css', array(), '1.0' );
        wp_enqueue_script( 'agenix-di-admin', AGENIX_DI_URL . 'assets/js/admin.js', array( 'jquery' ), '1.0', true );

        // Importer assets
        wp_enqueue_style( 'agenix-di-importer-css', AGENIX_DI_URL . 'assets/css/importer.css', array(), '1.0' );
        wp_enqueue_script( 'agenix-di-importer', AGENIX_DI_URL . 'assets/js/importer.js', array( 'jquery' ), '1.0', true );

        // Localize importer script
        wp_localize_script( 'agenix-di-importer', 'agenixImporter', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'verify_nonce' => wp_create_nonce( 'agenix_verify_license' ),
            'import_nonce' => wp_create_nonce( 'agenix_import_nonce' ),
            'max_upload_size' => wp_max_upload_size(),
        ) );
    }
});

/* ---------- Add admin menu ---------- */
add_action( 'admin_menu', function() {
    add_menu_page(
        __( 'Agenix Options', 'agenix' ),
        __( 'Agenix Options', 'agenix' ),
        'manage_options',
        'agenix-options',
        'agenix_di_options_page',
        'dashicons-admin-customizer',
        4
    );
});

/* ---------- Register settings ---------- */
add_action( 'admin_init', function() {
    register_setting( 'agenix_di_options_group', AGENIX_DI_OPTION, 'sanitize_text_field' );

    add_settings_section(
        'agenix_di_general_section',
        __( 'General Settings', 'agenix' ),
        function() { echo '<p>' . esc_html__( 'Basic theme settings for Agenix.', 'agenix' ) . '</p>'; },
        'agenix-options-general'
    );

    // add_settings_section(
    //     'agenix_di_header_section',
    //     __( 'Header Settings', 'agenix' ),
    //     function() { echo '<p>' . esc_html__( 'Header theme settings for Agenix.', 'agenix' ) . '</p>'; },
    //     'agenix-options-header'
    // );

    // add_settings_section(
    //     'agenix_di_footer_section',
    //     __( 'Footer Settings', 'agenix' ),
    //     function() { echo '<p>' . esc_html__( 'Footer theme settings for Agenix.', 'agenix' ) . '</p>'; },
    //     'agenix-options-footer'
    // );

    // add_settings_section(
    //     'agenix_di_forms_section',
    //     __( 'Contact Forms', 'agenix' ),
    //     function() { echo '<p>' . esc_html__( 'Select a form and click "Add to Contact Form".', 'agenix' ) . '</p>'; },
    //     'agenix-options-forms'
    // );

    // NOTE: Quick links are rendered manually in the General tab; do not register duplicate fields here.
});

/* ---------- Quick Customizer Links (card markup) ---------- */
function agenix_di_quick_customizer_links_field() {
    $links = array(
        'Header Logo'   => array( 'control', 'custom_logo', 'Change site logo', 'logo' ),
        'Site Identity' => array( 'section', 'title_tagline', 'Site title and tagline', 'identity' ),
        'Colors'        => array( 'section', 'colors', 'Theme colors', 'palette' ),
        'Menus'         => array( 'panel', 'nav_menus', 'Manage menus', 'menu' ),
        'Widgets'       => array( 'panel', 'widgets', 'Manage widgets', 'widgets' ),
        // 'Header Image'  => array( 'control', 'header_image', 'Header image settings', 'image' ),
        // 'Footer'        => array( 'section', 'footer', 'Footer settings', 'footer' ),
    );

    $icons = array(
        'logo' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="4" width="18" height="16" rx="2" fill="#6366F1"/></svg>',
        'identity' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="8" r="3" fill="#10B981"/><path d="M4 20c1.5-4 6-6 8-6s6.5 2 8 6" stroke="#10B981" stroke-width="1.2" fill="none"/></svg>',
        'palette' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3a9 9 0 100 18 3 3 0 01-3-3 3 3 0 013-3h.5" fill="#F59E0B"/></svg>',
        'menu' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="5" width="18" height="2" rx="1" fill="#EF4444"/><rect x="3" y="11" width="18" height="2" rx="1" fill="#EF4444"/><rect x="3" y="17" width="18" height="2" rx="1" fill="#EF4444"/></svg>',
        'widgets' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="3" width="8" height="8" rx="1.5" fill="#06B6D4"/><rect x="13" y="3" width="8" height="8" rx="1.5" fill="#06B6D4"/><rect x="3" y="13" width="8" height="8" rx="1.5" fill="#06B6D4"/></svg>',
        // 'image' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="5" width="18" height="14" rx="2" fill="#8B5CF6"/><circle cx="9" cy="11" r="2" fill="#fff"/></svg>',
        // 'footer' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="4" width="18" height="4" rx="1" fill="#374151"/><rect x="3" y="10" width="18" height="10" rx="2" fill="#9CA3AF"/></svg>',
    );

    echo '<div class="agenix-customizer-cards" role="list" aria-label="' . esc_attr__( 'Quick Customizer Links', 'agenix' ) . '">';
    foreach ( $links as $label => $spec ) {
        list( $type, $id, $desc, $icon_key ) = $spec;
        $url = agenix_di_customizer_url( $type, $id );
        $icon_svg = isset( $icons[ $icon_key ] ) ? $icons[ $icon_key ] : '';
        printf(
            '<a role="listitem" class="agenix-customizer-card" href="%1$s" target="_blank" rel="noopener noreferrer" aria-label="%2$s"><span class="card-icon" aria-hidden="true">%3$s</span><span class="card-body"><span class="card-title">%2$s</span><span class="card-desc">%4$s</span></span></a>',
            esc_url( $url ),
            esc_html( $label ),
            $icon_svg,
            esc_html( $desc )
        );
    }
    echo '</div>';
}

/* ---------- Helper: build customizer URL ---------- */
function agenix_di_customizer_url( $type, $id ) {
    $url = wp_customize_url();
    if ( ! in_array( $type, array( 'control', 'section', 'panel' ), true ) || empty( $id ) ) {
        return esc_url( $url );
    }
    $param_key = sprintf( 'autofocus[%s]', $type );
    $url = add_query_arg( $param_key, rawurlencode( $id ), $url );
    return esc_url( $url );
}

/* ---------- Render the options page ---------- */
function agenix_di_options_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general';
    ?>
    <div id="agenix-di-wrap" class="agenix-di-wrap">
        <h1><?php esc_html_e( 'Agenix Options', 'agenix' ); ?></h1>

        <h2 class="nav-tab-wrapper">
            <a class="nav-tab <?php echo $tab === 'general' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=general' ) ); ?>"><?php esc_html_e( 'General', 'agenix' ); ?></a>
            <!-- <a class="nav-tab <?php // echo $tab === 'header' ? 'nav-tab-active' : ''; ?>" href="<?php // echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=header' ) ); ?>"><?php // esc_html_e( 'Header', 'agenix' ); ?></a>
            <a class="nav-tab <?php // echo $tab === 'footer' ? 'nav-tab-active' : ''; ?>" href="<?php // echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=footer' ) ); ?>"><?php // esc_html_e( 'Footer', 'agenix' ); ?></a>
            <a class="nav-tab <?php // echo $tab === 'forms' ? 'nav-tab-active' : ''; ?>" href="<?php // echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=forms' ) ); ?>"><?php // esc_html_e( 'Contact Forms', 'agenix' ); ?></a> -->
            <!-- <a class="nav-tab <?php // echo $tab === 'layout' ? 'nav-tab-active' : ''; ?>" href="<?php // echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=layout' ) ); ?>"><?php // esc_html_e( 'Layout', 'agenix' ); ?></a>
            <a class="nav-tab <?php // echo $tab === 'typography' ? 'nav-tab-active' : ''; ?>" href="<?php // echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=typography' ) ); ?>"><?php // esc_html_e( 'Colors & Typography', 'agenix' ); ?></a>
            <a class="nav-tab <?php // echo $tab === 'templates' ? 'nav-tab-active' : ''; ?>" href="<?php // echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=templates' ) ); ?>"><?php // esc_html_e( 'Templates', 'agenix' ); ?></a> -->
            <a class="nav-tab <?php echo $tab === 'import' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=agenix-options&tab=import' ) ); ?>"><?php esc_html_e( 'Import Demo', 'agenix' ); ?></a>
        </h2>

        <div class="agenix-di-content">

            <?php if ( $tab === 'general' ) : ?>
                <form method="post" action="options.php">
                    <?php settings_fields( 'agenix_di_options_group' ); ?>
                    <table class="form-table" role="presentation">
                        <tbody>
                            <tr class="agenix-custom-row">
                                <td colspan="2">
                                    <?php agenix_di_quick_customizer_links_field(); ?>
                                </td>
                            </tr>
                            <?php do_settings_sections( 'agenix-options-general' ); ?>
                        </tbody>
                    </table>
                    <?php // submit_button(); ?>
                </form>
            <?php endif; ?>

            <?php // if ( $tab === 'header' ) : ?>
                <!-- <form method="post" action="options.php">
                    <?php // settings_fields( 'agenix_di_options_group' ); ?>
                    <table class="form-table" role="presentation">
                        <tbody>
                            <?php // do_settings_sections( 'agenix-options-header' ); ?>
                        </tbody>
                    </table>
                    <?php // submit_button(); ?>
                </form> -->
            <?php // endif; ?>

            <?php // if ( $tab === 'footer' ) : ?>
                <!-- <form method="post" action="options.php">
                    <?php // settings_fields( 'agenix_di_options_group' ); ?>
                    <table class="form-table" role="presentation">
                        <tbody>
                            <?php // do_settings_sections( 'agenix-options-footer' ); ?>
                        </tbody>
                    </table>
                    <?php // submit_button(); ?>
                </form> -->
            <?php // endif; ?>

            <?php if ( $tab === 'import' ) : ?>
                <!-- new import section -->
                <?php
                $demos_file = get_template_directory() . '/inc/demo-importer/demos.json';


                $demos = array();
                if ( file_exists( $demos_file ) ) {
                    $json = file_get_contents( $demos_file );
                    $demos = json_decode( $json, true );
                    if ( ! is_array( $demos ) ) $demos = array();
                }

                $redirect_default = esc_url( admin_url( 'admin.php?page=agenix-options' ) ); // change slug if needed
                ?>
                <div id="agenix-import-demo" class="agenix-tab-pane">
                <h2><?php esc_html_e( 'Import Demo', 'agenix' ); ?></h2>

                <p><?php esc_html_e( 'Choose a demo package and import demo content (pages, posts, media, widgets, customizer). Only admins can run imports.', 'agenix' ); ?></p>

                <form id="agenix-demo-import-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
                    <?php wp_nonce_field( 'agenix_demo_import', 'agenix_demo_import_nonce' ); ?>
                    <input type="hidden" name="action" value="agenix_demo_import_ajax">
                    <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_default ); ?>">

                    <table class="form-table">
                    <tr>
                        <th><?php esc_html_e( 'Select Demo', 'agenix' ); ?></th>
                        <td>
                        <?php if ( empty( $demos ) ) : ?>
                            <p><?php esc_html_e( 'No demos found. Add demo packages to inc/demo-importer/demos/ and previews to inc/demo-importer/previews/.', 'agenix' ); ?></p>
                        <?php else : ?>
                            <div style="display:flex;flex-wrap:wrap;gap:18px;">
                            <?php foreach ( $demos as $demo ) :
                                $id = esc_attr( $demo['id'] );
                                $title = esc_html( $demo['title'] );
                                $desc = esc_html( $demo['description'] );
                                $type = esc_attr( $demo['type'] );
                                $file = esc_attr( $demo['file'] );
                                if ( $type === 'local' ) {
                                    $file_url = get_template_directory_uri() . '/inc/demo-importer/' . ltrim( $file, '/' );
                                } else {
                                    $file_url = esc_url( $file );
                                }
                                $preview = esc_attr( $demo['preview'] );
                                // Determine preview URL (local or remote)
                                if ( $type === 'local' ) {
                                    $preview_url = get_template_directory_uri() . '/inc/demo-importer/' . ltrim( $preview, '/' );
                                } else {
                                    $preview_url = esc_url( $preview );
                                }
                            ?>
                            <label style="width:220px;display:block;border:1px solid #e1e1e1;padding:8px;border-radius:4px;">
                                <!-- <input type="radio" name="agenix_demo_choice" value="<?php // echo $id; ?>" data-type="<?php // echo $type; ?>" data-file="<?php // echo esc_attr( $file_url ); ?>" required style="margin-bottom:8px;"> -->
                                <input type="radio" name="agenix_demo_choice" value="<?php echo $id; ?>" data-type="<?php echo $type; ?>" data-file="<?php echo esc_attr( $file_url ); ?>" style="margin-bottom:8px;">
                                <div style="height:120px;background:#f7f7f7;display:flex;align-items:center;justify-content:center;margin-bottom:8px;">
                                <img src="<?php echo esc_url( $preview_url ); ?>" alt="<?php echo $title; ?>" style="max-width:100%;max-height:100%;display:block;">
                                </div>
                                <strong><?php echo $title; ?></strong>
                                <div style="color:#666;font-size:13px;"><?php echo $desc; ?></div>
                            </label>
                            <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        </td>
                    </tr>

                    <tr>
                        <th><label for="agenix_demo_upload"><?php esc_html_e( 'Or upload a package', 'agenix' ); ?></label></th>
                        <td>
                        <input type="file" id="agenix_demo_upload" name="agenix_demo_upload" accept=".zip,.xml,.wie,.json">
                        <p class="description"><?php esc_html_e( 'Optional: upload a ZIP (XML + widgets + customizer). If you upload, the selected demo is ignored.', 'agenix' ); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th><?php esc_html_e( 'Import Options', 'agenix' ); ?></th>
                        <td>
                        <label><input type="checkbox" name="agenix_import_parts[]" value="content" checked> <?php esc_html_e( 'Content (posts, pages)', 'agenix' ); ?></label><br>
                        <label><input type="checkbox" name="agenix_import_parts[]" value="media" checked> <?php esc_html_e( 'Media (attachments)', 'agenix' ); ?></label><br>
                        <label><input type="checkbox" name="agenix_import_parts[]" value="widgets" checked> <?php esc_html_e( 'Widgets', 'agenix' ); ?></label><br>
                        <label><input type="checkbox" name="agenix_import_parts[]" value="customizer" checked> <?php esc_html_e( 'Customizer settings', 'agenix' ); ?></label><br>
                        <label><input type="checkbox" name="agenix_import_parts[]" value="menus" checked> <?php esc_html_e( 'Menus', 'agenix' ); ?></label>
                        </td>
                    </tr>

                    <tr>
                        <th><?php esc_html_e( 'Security', 'agenix' ); ?></th>
                        <td>
                        <p class="description"><?php esc_html_e( 'Uploads are scanned and PHP files inside ZIP are blocked. Only admins can run imports.', 'agenix' ); ?></p>
                        </td>
                    </tr>
                    </table>

                    <p class="submit">
                    <button id="agenix-start-import" class="button button-primary" type="submit"><?php esc_html_e( 'Start Import', 'agenix' ); ?></button>
                    <span id="agenix-import-status" style="margin-left:12px;color:#666;"></span>
                    </p>
                </form>

                <h3><?php esc_html_e( 'Import Log', 'agenix' ); ?></h3>
                <pre id="agenix-import-log" style="background:#fff;border:1px solid #ddd;padding:12px;height:260px;overflow:auto;"></pre>
                </div>
                <!-- end import section -->
            <?php endif; ?>

            <?php // if ( $tab === 'import' ) : ?>
                <!-- import tab handled above -->
            <?php // endif; ?>

            <?php
            // Other tabs (footer, layout, typography, templates) can be added similarly
            ?>
        </div>
    </div>
    <?php
}

/* ---------- Handle upload form submission (non-AJAX) ---------- */
// add_action( 'admin_post_agenix_di_upload', function() {
//     if ( ! current_user_can( 'manage_options' ) ) {
//         wp_die( __( 'Unauthorized', 'agenix' ) );
//     }
//     if ( ! isset( $_POST['agenix_di_upload_nonce'] ) || ! wp_verify_nonce( $_POST['agenix_di_upload_nonce'], 'agenix_di_upload' ) ) {
//         wp_die( __( 'Invalid nonce', 'agenix' ) );
//     }
//     if ( empty( $_FILES['agenix_demo_zip'] ) || ! is_uploaded_file( $_FILES['agenix_demo_zip']['tmp_name'] ) ) {
//         wp_redirect( admin_url( 'admin.php?page=agenix-options&tab=import&error=noupload' ) );
//         exit;
//     }

//     $tmp = $_FILES['agenix_demo_zip']['tmp_name'];
//     $name = sanitize_file_name( $_FILES['agenix_demo_zip']['name'] );
//     $upload = wp_upload_bits( $name, null, file_get_contents( $tmp ) );
//     if ( $upload['error'] ) {
//         wp_redirect( admin_url( 'admin.php?page=agenix-options&tab=import&error=uploadfail' ) );
//         exit;
//     }

//     $ok = false;
//     if ( function_exists( 'agenix_di_import_demo_zip' ) ) {
//         $ok = agenix_di_import_demo_zip( $upload['file'] );
//     }

//     wp_redirect( admin_url( 'admin.php?page=agenix-options&tab=import&status=' . ( $ok ? 'ok' : 'fail' ) ) );
//     exit;
// });
