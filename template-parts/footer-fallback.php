<?php
/**
 * Footer fallback partial
 * Path: agenix-theme/template-parts/footer-fallback.php
 *
 * Closes the main content wrapper opened in header-end.php
 */
?>
    <?php //if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'single' ) ) : ?>
    <!-- </div> --><!-- .agenix-inner -->
    <?php //endif; ?>
<!-- </main> --><!-- #content -->

<?php if ( ! agenix_is_elementor_built() ) : ?>
    </div><!-- .agenix-inner -->
<?php endif; ?>
</main><!-- #content -->


