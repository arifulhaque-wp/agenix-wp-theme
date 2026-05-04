<?php
/**
 * Agenix Footer
 * Path: agenix-theme/footer.php
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* Ensure content wrapper is closed (include fallback partial) */
get_template_part( 'template-parts/footer', 'fallback' );

/* If Elementor footer assigned, let it render */
if ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'footer' ) ) {
    elementor_theme_do_location( 'footer' );
    wp_footer();
    return;
}
?>
<footer id="site-footer" class="site-footer" role="contentinfo">
    <div class="site-footer-inner agenix-inner">
        <div class="footer-widgets">
            <div class="footer-column footer-column-1">
                <?php if ( is_active_sidebar( 'footer-1' ) ) { dynamic_sidebar( 'footer-1' ); } ?>
            </div>
            <div class="footer-column footer-column-2">
                <?php if ( is_active_sidebar( 'footer-2' ) ) { dynamic_sidebar( 'footer-2' ); } ?>
            </div>
            <div class="footer-column footer-column-3">
                <?php if ( is_active_sidebar( 'footer-3' ) ) { dynamic_sidebar( 'footer-3' ); } ?>
            </div>
            <div class="footer-column footer-column-4">
                <?php if ( is_active_sidebar( 'footer-4' ) ) { dynamic_sidebar( 'footer-4' ); } ?>
            </div>
        </div>

        <div class="site-info">
            <div class="site-copyright">
                &copy; <?php echo date_i18n( _x( 'Y', 'copyright date', 'agenix' ) ); ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
            </div>
            <!-- <nav class="footer-navigation" role="navigation" aria-label="<?php //esc_attr_e( 'Footer Menu', 'agenix' ); ?>">
                <?php
                /* wp_nav_menu( array(
                    'theme_location' => 'footer',
                    'menu_id'        => 'footer-menu',
                    'container'      => false,
                    'depth'          => 1,
                ) ); */
                ?>
            </nav> -->
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
