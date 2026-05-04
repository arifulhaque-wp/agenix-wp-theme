<?php
/**
 * Agenix Header
 * Path: agenix-theme/header.php
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_template_part( 'template-parts/header', 'start' );

/* Try Elementor header location first */
if ( function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( 'header' ) ) {
    elementor_theme_do_location( 'header' );
} else {
    ?>
    <header id="site-header" class="site-header" role="banner">
        <div class="site-header-inner agenix-inner">
            <div class="site-branding">
                <?php
                if ( function_exists( 'the_custom_logo' ) && has_custom_logo() ) {
                    the_custom_logo();
                } else {
                    ?>
                    <a class="site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                        <?php bloginfo( 'name' ); ?>
                    </a>
                    <p class="site-tagline"><?php bloginfo( 'description' ); ?></p>
                    <?php
                }
                ?>
            </div>

            <nav id="site-navigation" class="main-navigation" role="navigation" aria-label="<?php esc_attr_e( 'Primary Menu', 'agenix' ); ?>">
                <?php
                wp_nav_menu( array(
                'theme_location' => 'primary',
                'menu_id'        => 'primary-menu',
                'container'      => false,
                'depth'          => 2,
                'walker'         => new Agenix_Nav_Walker(),
                ) );
                ?>
                <!-- <button class="menu-toggle" aria-controls="primary-menu" aria-expanded="false">
                    <span class="menu-icon"></span>
                    <span class="screen-reader-text"><?php //esc_html_e( 'Menu', 'agenix' ); ?></span>
                </button> -->

                <button class="menu-toggle" aria-controls="primary-menu" aria-expanded="false" aria-label="<?php esc_attr_e( 'Toggle menu', 'agenix' ); ?>">
                    <span class="menu-icon" aria-hidden="true"></span>
                </button>

                <?php
                // wp_nav_menu( array(
                // 'theme_location' => 'primary',
                // 'menu_id'        => 'primary-menu',
                // 'container'      => false,
                // 'depth'          => 2,
                // 'walker'         => new Agenix_Nav_Walker(),
                // ) );
                ?>

            </nav>
        </div>
    </header>
    <?php
}

get_template_part( 'template-parts/header', 'end' );
