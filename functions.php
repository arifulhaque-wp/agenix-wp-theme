<?php
/**
 * Agenix functions and definitions
 * Text Domain: agenix
 *
 * Minimal, modern starter with Elementor compatibility, menus, widgets, and theme supports.
 */

// when including admin-pages.php from functions.php or elsewhere
require_once get_template_directory() . '/inc/demo-importer/admin-pages.php';
// Agenix demo importer AJAX handler
require_once get_template_directory() . '/inc/demo-importer/ajax.php';

require_once AGENIX_DI_PATH . 'importer-handler.php';


if ( ! defined( 'AGENIX_VERSION' ) ) {
    define( 'AGENIX_VERSION', '1.0.0' );
}

if ( ! function_exists( 'agenix_setup' ) ) {
    /**
     * Theme setup
     */
    function agenix_setup() {
        // Internationalization
        load_theme_textdomain( 'agenix', get_template_directory() . '/languages' );

        // Basic supports
        add_theme_support( 'title-tag' );
        add_theme_support( 'post-thumbnails' );
        add_theme_support( 'responsive-embeds' );
        add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ) );
        add_theme_support( 'custom-logo', array(
            'height'      => 60,
            'width'       => 240,
            'flex-height' => true,
            'flex-width'  => true,
        ) );
        add_theme_support( 'custom-header' );
        add_theme_support( 'custom-background' );
        add_theme_support( 'align-wide' );
        add_theme_support( 'editor-styles' );
        add_theme_support( 'wp-block-styles' );

        // WooCommerce support (optional)
        add_theme_support( 'woocommerce' );

        // Register nav menus
        register_nav_menus( array(
            'primary' => __( 'Primary Menu', 'agenix' ),
            'footer'  => __( 'Footer Menu', 'agenix' ),
        ) );
    }
}
add_action( 'after_setup_theme', 'agenix_setup' );


/**
 * Agenix Nav Walker: adds submenu toggle buttons and ARIA attributes
 */
class Agenix_Nav_Walker extends Walker_Nav_Menu {
    // Start level
    public function start_lvl( &$output, $depth = 0, $args = array() ) {
        $indent = str_repeat("\t", $depth);
        $output .= "\n{$indent}<ul class=\"sub-menu\" aria-hidden=\"true\">\n";
    }

    // End level
    public function end_lvl( &$output, $depth = 0, $args = array() ) {
        $indent = str_repeat("\t", $depth);
        $output .= "{$indent}</ul>\n";
    }

    // Start element
    public function start_el(  &$output, $item, $depth = 0, $args = array(), $id = 0 ) {
        $classes = empty( $item->classes ) ? array() : (array) $item->classes;
        $has_children = in_array( 'menu-item-has-children', $classes, true );

        $class_names = join( ' ', array_filter( $classes ) );
        $class_names = $class_names ? ' class="' . esc_attr( $class_names ) . '"' : '';

        $output .= '<li' . $class_names . '>';

        $atts = array();
        $atts['title']  = ! empty( $item->attr_title ) ? $item->attr_title : '';
        $atts['target'] = ! empty( $item->target ) ? $item->target : '';
        $atts['rel']    = ! empty( $item->xfn ) ? $item->xfn : '';
        $atts['href']   = ! empty( $item->url ) ? $item->url : '';

        $attributes = '';
        foreach ( $atts as $attr => $value ) {
            if ( ! empty( $value ) ) {
                $value = ( 'href' === $attr ) ? esc_url( $value ) : esc_attr( $value );
                $attributes .= ' ' . $attr . '="' . $value . '"';
            }
        }

        $title = apply_filters( 'the_title', $item->title, $item->ID );
        $item_output = '<a' . $attributes . '><span class="menu-item-label">' . esc_html( $title ) . '</span></a>';

        // If item has children, add an accessible toggle button
        if ( $has_children ) {
            $item_output .= '<button class="submenu-toggle" aria-expanded="false" aria-label="' . esc_attr( sprintf( __( 'Toggle submenu for %s', 'agenix' ), $title ) ) . '"><span class="icon"></span></button>';
        }

        $output .= apply_filters( 'walker_nav_menu_start_el', $item_output, $item, $depth, $args );
    }

    // End element
    public function end_el( &$output, $item, $depth = 0, $args = array() ) {
        $output .= "</li>\n";
    }
}



/**
 * Enqueue styles and scripts
 */
function agenix_enqueue_assets() {
    $ver = AGENIX_VERSION;

    // Main stylesheet (style.css)
    wp_enqueue_style( 'agenix-style', get_stylesheet_uri(), array(), $ver );

    // Main compiled CSS
    wp_enqueue_style( 'agenix-main', get_template_directory_uri() . '/assets/css/main.css', array(), $ver );

    // Optional vendor CSS (e.g., icons)
    wp_enqueue_style( 'agenix-icons', get_template_directory_uri() . '/assets/css/icons.css', array(), $ver );

    // Main JS
    wp_enqueue_script( 'agenix-main', get_template_directory_uri() . '/assets/js/main.js', array( 'jquery' ), $ver, true );

    // Localize for AJAX or theme data
    wp_localize_script( 'agenix-main', 'agenixData', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'themeVersion' => $ver,
    ) );
}
add_action( 'wp_enqueue_scripts', 'agenix_enqueue_assets' );

/**
 * Register widget areas
 */
function agenix_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Sidebar', 'agenix' ),
        'id'            => 'sidebar-1',
        'description'   => __( 'Main sidebar that appears on blog and archive pages.', 'agenix' ),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ) );

    register_sidebar( array(
        'name'          => __( 'Footer Column 1', 'agenix' ),
        'id'            => 'footer-1',
        'before_widget' => '<div class="footer-widget footer-widget-1 %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="footer-widget-title">',
        'after_title'   => '</h4>',
    ) );

    register_sidebar( array(
        'name'          => __( 'Footer Column 2', 'agenix' ),
        'id'            => 'footer-2',
        'before_widget' => '<div class="footer-widget footer-widget-2 %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="footer-widget-title">',
        'after_title'   => '</h4>',
    ) );

    register_sidebar( array(
        'name'          => __( 'Footer Column 3', 'agenix' ),
        'id'            => 'footer-3',
        'before_widget' => '<div class="footer-widget footer-widget-3 %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="footer-widget-title">',
        'after_title'   => '</h4>',
    ) );

    register_sidebar( array(
        'name'          => __( 'Footer Column 4', 'agenix' ),
        'id'            => 'footer-4',
        'before_widget' => '<div class="footer-widget footer-widget-4 %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="footer-widget-title">',
        'after_title'   => '</h4>',
    ) );
}
add_action( 'widgets_init', 'agenix_widgets_init' );

/**
 * Elementor Theme Builder locations
 *
 * If Elementor is active, register header and footer locations so users can assign templates.
 */
function agenix_elementor_locations( $elementor_theme_manager ) {
    if ( method_exists( $elementor_theme_manager, 'register_location' ) ) {
        $elementor_theme_manager->register_location( 'header' );
        $elementor_theme_manager->register_location( 'footer' );
    }
}
add_action( 'elementor/theme/register_locations', 'agenix_elementor_locations' );

/**
 * Fallback renderers for header and footer when Elementor template is not assigned
 */
function agenix_get_header_template() {
    if ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'header' ) ) {
        return;
    }
    // Fallback header markup
    get_template_part( 'template-parts/header', 'fallback' );
}

function agenix_get_footer_template() {
    if ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'footer' ) ) {
        return;
    }
    // Fallback footer markup
    get_template_part( 'template-parts/footer', 'fallback' );
}

function agenix_elementor_setup() {
    // Let Elementor control page layout
    add_theme_support( 'elementor' );
    add_theme_support( 'elementor-full-width' );
}
add_action( 'after_setup_theme', 'agenix_elementor_setup' );

/**
 * Return true if current singular page/post is built with Elementor.
 */
function agenix_is_elementor_built() {
    if ( ! function_exists( 'did_action' ) ) {
        return false;
    }

    // Quick check: Elementor active
    if ( ! defined( 'ELEMENTOR_VERSION' ) || ! class_exists( '\Elementor\Plugin' ) ) {
        return false;
    }

    $post_id = get_queried_object_id();
    if ( ! $post_id ) {
        return false;
    }

    try {
        $document = \Elementor\Plugin::instance()->documents->get( $post_id );
        if ( $document && method_exists( $document, 'is_built_with_elementor' ) ) {
            return (bool) $document->is_built_with_elementor();
        }
    } catch ( \Throwable $e ) {
        return false;
    }

    return false;
}



/**
 * Add theme support for selective refresh in Customizer
 */
function agenix_customize_support() {
    add_theme_support( 'customize-selective-refresh-widgets' );
}
add_action( 'after_setup_theme', 'agenix_customize_support' );

/**
 * Clean up wp_head for performance
 */
function agenix_head_cleanup() {
    remove_action( 'wp_head', 'rsd_link' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'rest_output_link_wp_head' );
}
add_action( 'init', 'agenix_head_cleanup' );

/**
 * Example developer hook for child themes or plugins
 */
do_action( 'agenix_loaded' );


/**
 * Render category badges for a post.
 *
 * @param int    $post_id Post ID. Default current post.
 * @param string $before  HTML before the list.
 * @param string $after   HTML after the list.
 */
function agenix_the_category_badges( $post_id = 0, $before = '<div class="post-categories">', $after = '</div>' ) {
    if ( ! $post_id ) {
        $post_id = get_the_ID();
    }

    $categories = get_the_category( $post_id );

    if ( empty( $categories ) ) {
        return;
    }

    echo wp_kses_post( $before );

    foreach ( $categories as $category ) {
        $cat_link  = esc_url( get_category_link( $category->term_id ) );
        $cat_name  = esc_html( $category->name );
        $cat_slug  = esc_attr( $category->slug );
        $aria_label = esc_attr( sprintf( __( 'View all posts in %s', 'agenix' ), $category->name ) );

        printf(
            '<a class="post-category-badge post-category-%1$s" href="%2$s" aria-label="%3$s">%4$s</a>',
            $cat_slug,
            $cat_link,
            $aria_label,
            $cat_name
        );
    }

    echo wp_kses_post( $after );
}

/**
 * Agenix Demo Importer Integration
 */
if ( ! function_exists( 'agenix_load_demo_importer' ) ) {
    function agenix_load_demo_importer() {
        // Define constants for paths/options
        if ( ! defined( 'AGENIX_DI_PATH' ) ) {
            define( 'AGENIX_DI_PATH', get_template_directory() . '/inc/demo-importer/' );
        }
        if ( ! defined( 'AGENIX_DI_URL' ) ) {
            define( 'AGENIX_DI_URL', get_template_directory_uri() . '/inc/demo-importer/' );
        }
        if ( ! defined( 'AGENIX_DI_OPTION' ) ) {
            define( 'AGENIX_DI_OPTION', 'agenix_options' );
        }

        // Load importer files
        require_once AGENIX_DI_PATH . 'admin-pages.php';
        require_once AGENIX_DI_PATH . 'importer.php';
        require_once AGENIX_DI_PATH . 'customizer-importer.php';
        require_once AGENIX_DI_PATH . 'templates.php';
        require_once AGENIX_DI_PATH . 'tgmpa-config.php';
    }
}
add_action( 'after_setup_theme', 'agenix_load_demo_importer' );

/**
 * Set a transient when theme is activated
 */
// add_action( 'after_switch_theme', function() {
//     if ( current_user_can( 'manage_options' ) ) {
//         set_transient( '_agenix_activation_redirect', true, 30 );
//     }
// });

/**
 * Redirect to Agenix Options page after activation
 */
// add_action( 'admin_init', function() {
//     if ( get_transient( '_agenix_activation_redirect' ) ) {
//         delete_transient( '_agenix_activation_redirect' );
//         if ( ! isset( $_GET['activate-multi'] ) ) {
//             wp_safe_redirect( admin_url( 'admin.php?page=agenix-options' ) );
//             exit;
//         }
//     }
// });

