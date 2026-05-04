<?php
get_header();

if ( have_posts() ) :
    while ( have_posts() ) : the_post();
        get_template_part( 'template-parts/content' );
    endwhile;

    the_posts_pagination();

else :
    echo '<div class="agenix-inner"><p>' . esc_html__( 'No posts found.', 'agenix' ) . '</p></div>';
endif;

get_footer();
