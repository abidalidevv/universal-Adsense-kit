<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();

$d              = ap_get_design_settings();
$article_layout = $d['article_layout'] ?? 'standard';
$has_sidebar    = in_array( $article_layout, array( 'sidebar-right', 'sidebar-left' ), true );
$layout_class   = 'ap-article-shell ap-article-shell--' . esc_attr( $article_layout );
if ( $has_sidebar ) {
    $layout_class .= ' ap-layout-with-sidebar' . ( 'sidebar-left' === $article_layout ? ' ap-sidebar-left' : '' );
}
?>

<main id="main-content" class="ap-main">
  <div class="ap-wrap">
    <?php
    while ( have_posts() ) :
        the_post();
        $cats = get_the_category();
        ?>
        <div class="<?php echo esc_attr( $layout_class ); ?>">
          <div class="ap-article-wrap">
            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
              <?php ap_render_breadcrumbs(); ?>

              <?php if ( 'split-header' === $article_layout && has_post_thumbnail() ) : ?>
                <div class="ap-split-article-head">
                  <header class="ap-article-header">
                    <?php if ( ! empty( $cats ) ) : ?>
                      <a class="ap-badge" href="<?php echo esc_url( get_category_link( $cats[0]->term_id ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a>
                    <?php endif; ?>
                    <h1><?php the_title(); ?></h1>
                    <div class="ap-meta-row">
                      <span><?php echo esc_html( ap_t( __( 'By', 'advantage-press' ), 'by' ) ); ?> <strong><?php the_author(); ?></strong></span>
                      <span>&middot;</span>
                      <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                        <?php echo esc_html( ap_t( __( 'Published', 'advantage-press' ), 'published' ) ); ?> <?php echo esc_html( get_the_date() ); ?>
                      </time>
                      <?php if ( get_the_modified_date( 'Y-m-d' ) !== get_the_date( 'Y-m-d' ) ) : ?>
                        <span>&middot;</span>
                        <time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>">
                          <?php echo esc_html( ap_t( __( 'Updated', 'advantage-press' ), 'updated' ) ); ?> <?php echo esc_html( get_the_modified_date() ); ?>
                        </time>
                      <?php endif; ?>
                      <span>&middot; <?php echo esc_html( ap_reading_time() ); ?></span>
                    </div>
                  </header>
                  <figure class="ap-featured-figure ap-featured-figure--split">
                    <?php
                    the_post_thumbnail( 'ap-lead', array(
                        'loading'       => 'eager',
                        'fetchpriority' => 'high',
                        'decoding'      => 'async',
                    ) );
                    ?>
                  </figure>
                </div>
              <?php else : ?>
                <header class="ap-article-header<?php echo 'wide-hero' === $article_layout ? ' ap-article-header--wide' : ''; ?>">
                  <?php if ( ! empty( $cats ) ) : ?>
                    <a class="ap-badge" href="<?php echo esc_url( get_category_link( $cats[0]->term_id ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a>
                  <?php endif; ?>
                  <h1><?php the_title(); ?></h1>
                  <div class="ap-meta-row">
                    <span><?php echo esc_html( ap_t( __( 'By', 'advantage-press' ), 'by' ) ); ?> <strong><?php the_author(); ?></strong></span>
                    <span>&middot;</span>
                    <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                      <?php echo esc_html( ap_t( __( 'Published', 'advantage-press' ), 'published' ) ); ?> <?php echo esc_html( get_the_date() ); ?>
                    </time>
                    <?php if ( get_the_modified_date( 'Y-m-d' ) !== get_the_date( 'Y-m-d' ) ) : ?>
                      <span>&middot;</span>
                      <time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>">
                        <?php echo esc_html( ap_t( __( 'Updated', 'advantage-press' ), 'updated' ) ); ?> <?php echo esc_html( get_the_modified_date() ); ?>
                      </time>
                    <?php endif; ?>
                    <span>&middot; <?php echo esc_html( ap_reading_time() ); ?></span>
                  </div>
                </header>

                <?php if ( has_post_thumbnail() ) : ?>
                  <figure class="ap-featured-figure<?php echo 'wide-hero' === $article_layout ? ' ap-featured-figure--wide' : ''; ?>">
                    <?php
                    the_post_thumbnail( 'ap-lead', array(
                        'loading'       => 'eager',
                        'fetchpriority' => 'high',
                        'decoding'      => 'async',
                    ) );
                    ?>
                  </figure>
                <?php endif; ?>
              <?php endif; ?>

              <?php ap_render_ad_slot( 'before_content' ); ?>

              <div class="ap-entry-content">
                <?php
                the_content();
                wp_link_pages( array(
                    'before' => '<div class="ap-pagination">',
                    'after'  => '</div>',
                ) );
                ?>
              </div>

              <?php ap_render_ad_slot( 'after_content' ); ?>

              <?php
              $tags = get_the_tags();
              if ( $tags ) :
                  ?>
                  <div class="ap-cat-pills" aria-label="<?php echo esc_attr( ap_t( __( 'Article tags', 'advantage-press' ), 'tags' ) ); ?>">
                    <?php foreach ( $tags as $tag ) : ?>
                      <a class="ap-cat-pill" href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>">#<?php echo esc_html( $tag->name ); ?></a>
                    <?php endforeach; ?>
                  </div>
              <?php endif; ?>

              <?php if ( function_exists( 'ap_render_share_links' ) ) { ap_render_share_links(); } ?>

              <?php ap_render_author_box(); ?>

              <nav class="ap-post-nav" aria-label="<?php echo esc_attr( ap_t( __( 'Post navigation', 'advantage-press' ), 'post_nav' ) ); ?>">
                <div>
                  <?php
                  $prev = get_previous_post();
                  if ( $prev ) :
                      ?>
                      <a href="<?php echo esc_url( get_permalink( $prev->ID ) ); ?>">
                        <span>&larr; <?php echo esc_html( ap_t( __( 'Previous Article', 'advantage-press' ), 'prev_article' ) ); ?></span>
                        <?php echo esc_html( get_the_title( $prev->ID ) ); ?>
                      </a>
                  <?php endif; ?>
                </div>
                <div>
                  <?php
                  $next = get_next_post();
                  if ( $next ) :
                      ?>
                      <a href="<?php echo esc_url( get_permalink( $next->ID ) ); ?>">
                        <span><?php echo esc_html( ap_t( __( 'Next Article', 'advantage-press' ), 'next_article' ) ); ?> &rarr;</span>
                        <?php echo esc_html( get_the_title( $next->ID ) ); ?>
                      </a>
                  <?php endif; ?>
                </div>
              </nav>

              <?php ap_render_related_posts(); ?>

              <?php
              if ( comments_open() || get_comments_number() ) {
                  comments_template();
              }
              ?>
            </article>
          </div>

          <?php if ( $has_sidebar ) : ?>
            <?php get_sidebar(); ?>
          <?php endif; ?>
        </div>
    <?php endwhile; ?>
  </div>
</main>

<?php get_footer(); ?>
