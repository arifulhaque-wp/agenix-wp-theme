<?php
/**
 * Comments template
 * Path: agenix-theme/comments.php
 *
 * This file is loaded inside templates that open .agenix-inner.
 */

if ( post_password_required() ) {
    return;
}
?>

<div id="comments" class="comments-area">

    <?php if ( have_comments() ) : ?>
    <h2 class="comments-title">
        <?php
        printf(
        esc_html( _nx( 'One comment', '%1$s comments', get_comments_number(), 'comments title', 'agenix' ) ),
        number_format_i18n( get_comments_number() )
        );
        ?>
    </h2>

    <ol class="comment-list">
        <?php
        wp_list_comments( array(
        'style'      => 'ol',
        'short_ping' => true,
        'avatar_size'=> 48,
        ) );
        ?>
    </ol>

    <?php the_comments_navigation(); ?>

    <?php endif; // have_comments() ?>

    <?php
    // If comments are closed and there are comments, display a note.
    if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) :
    ?>
    <p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'agenix' ); ?></p>
    <?php endif; ?>

    <?php
    // Comment form
    comment_form( array(
    'class_form'         => 'agenix-comment-form',
    'title_reply'        => esc_html__( 'Leave a Reply', 'agenix' ),
    'label_submit'       => esc_html__( 'Post Comment', 'agenix' ),
    'comment_field'      => '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Comment *', 'agenix' ) . '</label><textarea id="comment" name="comment" cols="45" rows="8" required></textarea></p>',
    ) );
    ?>

</div><!-- #comments -->
