<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>

<main id="main-content" class="ap-main">
  <div class="ap-wrap">
    <div class="ap-article-wrap">
      <?php
      while ( have_posts() ) :
          the_post();
          ?>
          <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
            <?php ap_render_breadcrumbs(); ?>
            <header class="ap-article-header">
              <h1><?php the_title(); ?></h1>
            </header>
            <div class="ap-entry-content">
              <?php the_content(); ?>
            </div>
          </article>
      <?php endwhile; ?>
    </div>
  </div>
</main>

<?php get_footer(); ?>
