<?php
/**
 * Page template
 * Uses the same content wrapper opened by header-end.php.
 *
 * Supports an optional "full-width" page template via a custom field
 * named 'agenix_full_width' (value '1') or a page template file.
 */

get_header();

if ( have_posts() ) :
    while ( have_posts() ) : the_post();

        // Detect full-width flag (custom field) — if true, render content without .agenix-inner wrapper
        $is_full_width = get_post_meta( get_the_ID(), 'agenix_full_width', true ) === '1';

        // Optional featured image as full-bleed hero (outside constrained inner)
        if ( has_post_thumbnail() && $is_full_width ) {
            // Close the inner wrapper opened in header-end.php so hero can be full-bleed
            get_template_part( 'template-parts/footer', 'fallback' ); // closes .agenix-inner and #content
            ?>
            <section class="page-hero page-hero-full">
                <?php the_post_thumbnail( 'full', array( 'class' => 'page-hero-image' ) ); ?>
            </section>
            <?php
            // Re-open content wrapper for the page body
            echo '<main id="content" class="site-content"><div class="agenix-inner">';
        }
        ?>

        <article id="post-<?php the_ID(); ?>" <?php post_class( 'agenix-page' ); ?>>

            <div class="<?php echo $is_full_width ? 'page-content-full' : 'page-content agenix-inner'; ?>">
                <?php if ( ! $is_full_width ) : ?>
                    <header class="entry-header">
                        <?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
                    </header>
                <?php endif; ?>

                <div class="entry-content">
                    <?php
                    the_content();

                    wp_link_pages( array(
                        'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'agenix' ),
                        'after'  => '</nav>',
                    ) );
                    ?>
                </div>
            </div>

        </article>

    <?php endwhile;
else :
    echo '<div class="agenix-inner"><p>' . esc_html__( 'No pages found.', 'agenix' ) . '</p></div>';
endif;

get_footer();
