<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();
?>

<main id="main-content" class="ap-main">
  <div class="ap-wrap">
    <?php ap_render_breadcrumbs(); ?>

    <section class="ap-hero">
      <span class="ap-eyebrow"><?php echo esc_html( ap_t( __( 'Search Results', 'advantage-press' ), 'search_results' ) ); ?></span>
      <h1>
        <?php echo esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) . ': "' . get_search_query( false ) . '"' ); ?>
      </h1>
      <form role="search" method="get" class="ap-search-form" style="margin:16px 0 0;" action="<?php echo esc_url( home_url( '/' ) ); ?>">
        <input type="search" dir="auto" aria-label="<?php echo esc_attr( ap_t( 'Search', 'search' ) ); ?>" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php echo esc_attr( ap_t( __( 'Search...', 'advantage-press' ), 'search' ) ); ?>">
        <button type="submit"><?php echo esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?></button>
      </form>
    </section>

    <?php if ( have_posts() ) : ?>
      <div class="ap-grid-3">
        <?php
        while ( have_posts() ) :
            the_post();
            ap_render_post_card();
        endwhile;
        ?>
      </div>
      <div class="ap-pagination">
        <?php echo wp_kses_post( (string) paginate_links( array( 'prev_text' => ap_t( 'Previous', 'prev' ), 'next_text' => ap_t( 'Next', 'next' ) ) ) ); ?>
      </div>
    <?php else : ?>
      <div class="ap-empty-box">
        <h2><?php echo esc_html( ap_t( __( 'No matching articles found', 'advantage-press' ), 'no_search_results' ) ); ?></h2>
        <p><?php echo esc_html( ap_t( __( 'Try a broader keyword or browse one of the active topics from the homepage.', 'advantage-press' ), 'empty_body' ) ); ?></p>
        <a class="ap-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( ap_t( __( 'Return to Homepage', 'advantage-press' ), 'return_home' ) ); ?></a>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php get_footer(); ?>
