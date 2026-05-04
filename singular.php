<?php
/**
 * Singular template for single posts and custom post types
 * Path: agenix-theme/singular.php
 *
 * Relies on header-end.php to open #content/.agenix-inner and footer-fallback.php to close them.
 */

get_header();

if ( have_posts() ) :
    while ( have_posts() ) : the_post(); ?>

        <article id="post-<?php the_ID(); ?>" <?php post_class( 'agenix-singular' ); ?>>

        <?php
        // Optional featured image as constrained hero
        if ( has_post_thumbnail() ) : ?>
            <div class="singular-hero">
                <div class="singular-hero-inner agenix-inner">
                    <?php the_post_thumbnail( 'large', array( 'class' => 'singular-hero-image' ) ); ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="singular-body agenix-inner">
            <header class="entry-header">
                <?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>

                <div class="entry-meta">
                    <span class="posted-on"><?php echo get_the_date(); ?></span>
                    <span class="byline"><?php esc_html_e( 'by', 'agenix' ); ?> <?php the_author_posts_link(); ?></span>
                </div>
            </header>

            <div class="entry-content">
            <?php
            the_content();

            wp_link_pages( array(
                'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'agenix' ),
                'after'  => '</nav>',
            ) );
            ?>
            </div>

            <footer class="entry-footer">
                <?php
                // Categories and tags
                if ( 'post' === get_post_type() ) {
                    the_category( ', ' );
                    the_tags( '<div class="post-tags">', ', ', '</div>' );
                }

                // Edit link for logged-in users
                edit_post_link( esc_html__( 'Edit', 'agenix' ), '<span class="edit-link">', '</span>' );
                ?>
            </footer>
        </div><!-- .singular-body -->

        <?php
        // Comments area
        if ( comments_open() || get_comments_number() ) {
            echo '<div class="agenix-inner">';
            comments_template();
            echo '</div>';
        }
        ?>

        </article>

    <?php endwhile;
else :
    echo '<div class="agenix-inner"><p>' . esc_html__( 'Content not found.', 'agenix' ) . '</p></div>';
endif;

get_footer();
