<?php
/**
 * Search results template
 * Path: agenix-theme/search.php
 */

get_header(); ?>

<div class="agenix-inner">
    <section class="search-results">
        <header class="page-header">
        <h1 class="page-title">
            <?php
            printf(
            esc_html__( 'Search Results for: %s', 'agenix' ),
            '<span>' . esc_html( get_search_query() ) . '</span>'
            );
            ?>
        </h1>
        </header>

        <?php if ( have_posts() ) : ?>
        <?php
        while ( have_posts() ) :
            the_post();
            ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class( 'search-result' ); ?>>
                <header class="entry-header">
                    <h2 class="entry-title">
                        <a href="<?php the_permalink(); ?>" rel="bookmark">
                            <?php the_title(); ?>
                        </a>
                    </h2>
                    <div class="entry-meta">
                        <?php agenix_the_category_badges(); ?>
                        <span class="posted-on"><?php echo esc_html( get_the_date() ); ?></span>
                    </div>
                </header>

                <div class="entry-summary">
                    <?php the_excerpt(); ?>
                </div>
            </article>
        <?php endwhile; ?>

        <nav class="pagination">
            <?php the_posts_pagination(); ?>
        </nav>

        <?php else : ?>
        <div class="no-results">
            <p><?php esc_html_e( 'Sorry, no results matched your search.', 'agenix' ); ?></p>
            <?php get_search_form(); ?>
        </div>
        <?php endif; ?>
    </section>
</div><!-- .agenix-inner -->

<?php get_footer(); ?>
