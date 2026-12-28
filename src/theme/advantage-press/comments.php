<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( post_password_required() ) {
    return;
}
?>
<section id="comments" class="ap-comments">
  <?php if ( have_comments() ) : ?>
    <h2>
      <?php
      printf(
          /* translators: %s: comment count */
          esc_html( _n( '%s Comment', '%s Comments', get_comments_number(), 'advantage-press' ) ),
          esc_html( number_format_i18n( get_comments_number() ) )
      );
      ?>
    </h2>
    <ol class="ap-comment-list">
      <?php
      wp_list_comments( array(
          'style'       => 'ol',
          'short_ping'  => true,
          'avatar_size' => 42,
      ) );
      ?>
    </ol>
    <?php the_comments_navigation(); ?>
  <?php endif; ?>

  <?php comment_form(); ?>
</section>
