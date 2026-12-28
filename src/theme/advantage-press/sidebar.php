<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<aside class="ap-sidebar" aria-label="<?php echo esc_attr( ap_t( __( 'Sidebar', 'advantage-press' ), 'sidebar' ) ); ?>">
  <section class="ap-widget">
    <h3 class="ap-widget-title"><?php echo esc_html( ap_t( __( 'Search Guides', 'advantage-press' ), 'search_guides' ) ); ?></h3>
    <form role="search" method="get" class="ap-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
      <label class="skip-link" for="ap-side-search"><?php echo esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?></label>
      <input id="ap-side-search" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php echo esc_attr( ap_t( __( 'Search...', 'advantage-press' ), 'search' ) ); ?>">
      <button type="submit"><?php echo esc_html( ap_t( __( 'Go', 'advantage-press' ), 'go' ) ); ?></button>
    </form>
  </section>

  <?php
  $cats = get_categories( array(
      'hide_empty' => true,
      'number'     => 8,
      'orderby'    => 'count',
      'order'      => 'DESC',
  ) );
  if ( ! empty( $cats ) ) :
      ?>
      <section class="ap-widget">
        <h3 class="ap-widget-title"><?php echo esc_html( ap_t( __( 'Explore Topics', 'advantage-press' ), 'explore_topics' ) ); ?></h3>
        <ul>
          <?php foreach ( $cats as $cat ) : ?>
            <li>
              <a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
                <span><?php echo esc_html( $cat->name ); ?></span>
                <span class="ap-count-pill"><?php echo esc_html( (string) $cat->count ); ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
  <?php endif; ?>

  <?php
  $recent = new WP_Query( array(
      'post_type'              => 'post',
      'post_status'            => 'publish',
      'posts_per_page'         => 5,
      'ignore_sticky_posts'    => true,
      'no_found_rows'          => true,
      'update_post_meta_cache' => false,
      'update_post_term_cache' => false,
  ) );
  if ( $recent->have_posts() ) :
      ?>
      <section class="ap-widget">
        <h3 class="ap-widget-title"><?php echo esc_html( ap_t( __( 'Recent Articles', 'advantage-press' ), 'recent_articles' ) ); ?></h3>
        <ul>
          <?php
          while ( $recent->have_posts() ) :
              $recent->the_post();
              ?>
              <li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
          <?php
          endwhile;
          wp_reset_postdata();
          ?>
        </ul>
      </section>
  <?php endif; ?>
</aside>
