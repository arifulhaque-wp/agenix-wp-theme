<?php
/**
 * 404 Template
 * Path: agenix-theme/404.php
 *
 * Uses header-end.php to open #content/.agenix-inner and footer-fallback.php to close them.
 */

get_header();
?>

<main class="agenix-404" role="main" aria-labelledby="page-404-title">
    <div class="agenix-inner">
        <section class="error-404 not-found">
            <header class="page-header">
                <h1 id="page-404-title" class="page-title"><?php esc_html_e( 'Page not found', 'agenix' ); ?></h1>
                <p class="page-subtitle"><?php esc_html_e( 'Sorry, we couldn’t find the page you were looking for. Try searching or return to the homepage.', 'agenix' ); ?></p>
            </header>

            <div class="page-content">
                <?php get_search_form(); ?>

                <p class="return-home">
                    <a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                        <?php esc_html_e( 'Return to homepage', 'agenix' ); ?>
                    </a>
                </p>

                <div class="recent-posts">
                    <h2><?php esc_html_e( 'Recent posts', 'agenix' ); ?></h2>
                    <ul>
                        <?php
                            $recent = new WP_Query( array( 'posts_per_page' => 5 ) );
                            if ( $recent->have_posts() ) :
                                while ( $recent->have_posts() ) : $recent->the_post(); ?>
                                <li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
                                <?php endwhile;
                                wp_reset_postdata();
                            else :
                                echo '<li>' . esc_html__( 'No recent posts available.', 'agenix' ) . '</li>';
                            endif;
                        ?>
                    </ul>
                </div>
            </div>
        </section>
    </div><!-- .agenix-inner -->
</main>

<?php
get_footer();
