<?php
/**
 * Template part for displaying posts
 * Path: template-parts/content.php
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'agenix-post' ); ?>>
    <div class="post-inner">
        <header class="entry-header">
            <?php
            // Title as link
            if ( is_singular() ) {
                the_title( '<h1 class="entry-title">', '</h1>' );
            } else {
                printf(
                '<h2 class="entry-title"><a href="%1$s" rel="bookmark">%2$s</a></h2>',
                esc_url( get_permalink() ),
                esc_html( get_the_title() )
                );
            }
            ?>
            <div class="entry-meta">
                <span class="posted-on">Published <?php echo esc_html( get_the_date() ); ?></span>
                <span class="cat-links">Categorized as <?php echo esc_html( the_category( ', ' ) ); ?></span>
            </div>
        </header>

        <div class="entry-summary">
            <?php the_excerpt(); ?>
        </div>
    </div>
</article>
