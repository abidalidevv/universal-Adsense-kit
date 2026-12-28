<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>

<main id="main-content" class="ap-main">
  <div class="ap-wrap">
    <div class="ap-empty-box">
      <span class="ap-eyebrow">404</span>
      <h1><?php echo esc_html( ap_t( __( 'Page Not Found', 'advantage-press' ), 'not_found_title' ) ); ?></h1>
      <p><?php echo esc_html( ap_t( __( 'The page you requested may have moved or been updated. Use search below or explore our recent articles.', 'advantage-press' ), 'not_found_body' ) ); ?></p>
      <form role="search" method="get" class="ap-search-form" style="margin:18px 0;" action="<?php echo esc_url( home_url( '/' ) ); ?>">
        <input type="search" dir="auto" aria-label="<?php echo esc_attr( ap_t( 'Search', 'search' ) ); ?>" name="s" placeholder="<?php echo esc_attr( ap_t( __( 'Search...', 'advantage-press' ), 'search' ) ); ?>">
        <button type="submit"><?php echo esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?></button>
      </form>
      <a class="ap-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( ap_t( __( 'Return to Homepage', 'advantage-press' ), 'return_home' ) ); ?></a>
      <?php
      $cats = get_categories( array( 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 6 ) );
      if ( ! empty( $cats ) ) :
          ?>
          <div style="margin-top:22px;">
            <p style="font-weight:700;font-size:.9rem;margin-bottom:8px;"><?php echo esc_html( ap_t( __( 'Explore Topics', 'advantage-press' ), 'explore_topics' ) ); ?></p>
            <div class="ap-cat-pills" style="justify-content:center;">
              <?php foreach ( $cats as $c ) : ?>
                <a class="ap-cat-pill" href="<?php echo esc_url( get_category_link( $c->term_id ) ); ?>"><?php echo esc_html( $c->name ); ?></a>
              <?php endforeach; ?>
            </div>
          </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php get_footer(); ?>
