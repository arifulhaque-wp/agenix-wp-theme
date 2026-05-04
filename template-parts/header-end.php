<?php
/**
 * Header end wrapper
 * Path: agenix-theme/template-parts/header-end.php
 *
 * This file outputs the end of header and opens the main content wrapper.
 */
?>
<!-- Header markup ends above; now open main content wrapper -->
<!-- <main id="content" class="site-content"> -->
<?php //if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'single' ) ) : ?>
    <!-- <div class="agenix-inner"> -->
<?php //endif; ?>

<main id="content" class="site-content">
<?php if ( ! agenix_is_elementor_built() ) : ?>
    <div class="agenix-inner">
<?php endif; ?>


