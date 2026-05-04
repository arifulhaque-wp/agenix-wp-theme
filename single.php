<?php
/**
 * Single post template
 * Relies on header-start.php -> header-end.php to open #content/.agenix-inner
 * and footer-fallback.php to close them before the footer.
 */

get_header();

if ( have_posts() ) :
    while ( have_posts() ) : the_post(); ?>

        <article id="post-<?php the_ID(); ?>" <?php post_class( 'agenix-post' ); ?>>

            <?php
            // Optional featured image as a constrained hero inside .agenix-inner
            if ( has_post_thumbnail() ) : ?>
                <div class="post-hero">
                    <div class="post-hero-inner agenix-inner">
                        <?php the_post_thumbnail( 'large', array( 'class' => 'post-hero-image' ) ); ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="post-content">
                <header class="entry-header">
                    <?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>

                    <div class="entry-meta">
                        <span class="posted-on">Published <?php echo get_the_date(); ?></span>
                        <span class="byline"><?php esc_html_e( 'by', 'agenix' ); ?> <?php the_author_posts_link(); ?></span>
                        <?php
                        // Post categories as badges
                        if ( has_category() || has_tag() ) {

                            // echo '<div class="post-taxonomies">';

                            $categories_list = get_the_category_list( wp_get_list_item_separator() );
                            if ( $categories_list ) {
                                printf(
                                    /* translators: %s: List of categories. */
                                    '<span class="cat-links">' . esc_html__( 'Categorized as %s', 'agenix' ) . ' </span>',
                                    $categories_list // phpcs:ignore WordPress.Security.EscapeOutput
                                );
                            }

                            $tags_list = get_the_tag_list( '', wp_get_list_item_separator() );
                            if ( $tags_list && ! is_wp_error( $tags_list ) ) {
                                printf(
                                    /* translators: %s: List of tags. */
                                    '<span class="tags-links">' . esc_html__( 'Tagged %s', 'agenix' ) . '</span>',
                                    $tags_list // phpcs:ignore WordPress.Security.EscapeOutput
                                );
                            }
                            // echo '</div>';
                        }
                        ?>
                    </div>
                </header>

                <div class="entry-body">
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
                    // Post categories / tags
                    the_tags( '<div class="post-tags">', ', ', '</div>' );
                    ?>
                </footer>
            </div><!-- .post-content -->

            <?php
            // Comments (will render only if enabled)
            if ( comments_open() || get_comments_number() ) {
                echo '<div class="agenix-comments-inner">';
                comments_template();
                echo '</div>';
            }
            ?>

        </article>

    <?php endwhile;
else :
    echo '<div class="agenix-inner"><p>' . esc_html__( 'No posts found.', 'agenix' ) . '</p></div>';
endif;

get_footer();
