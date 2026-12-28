<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();

$d           = ap_get_design_settings();
$home_layout = in_array( $d['home_layout'], array( 'magazine', 'grid', 'list', 'hub' ), true ) ? $d['home_layout'] : 'magazine';
$has_sidebar = in_array( $home_layout, array( 'magazine', 'list' ), true );

$hero_title = ! empty( $d['hero_heading'] ) ? $d['hero_heading'] : get_bloginfo( 'name' );
$hero_sub   = ! empty( $d['hero_subtext'] ) ? $d['hero_subtext'] : get_bloginfo( 'description' );
$eyebrow    = ! empty( $d['hero_eyebrow'] ) ? $d['hero_eyebrow'] : ap_t( __( 'Independent Guides & Insights', 'advantage-press' ), 'guide' );
$pop_cats   = get_categories( array(
    'hide_empty' => true,
    'number'     => 6,
    'orderby'    => 'count',
    'order'      => 'DESC',
) );
?>

<main id="main-content" class="ap-main">
  <div class="ap-wrap">
    <?php if ( is_home() && ! is_paged() && ! empty( $d['show_hero'] ) ) : ?>
      <section class="ap-hero<?php echo ( 'hub' === $home_layout ) ? ' ap-hero--split' : ''; ?>">
        <div>
          <span class="ap-eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
          <h1><?php echo esc_html( $hero_title ); ?></h1>
          <p><?php echo esc_html( $hero_sub ); ?></p>
        </div>
        <?php if ( ! empty( $pop_cats ) ) : ?>
          <div class="ap-cat-pills" aria-label="<?php echo esc_attr( ap_t( __( 'Browse topics', 'advantage-press' ), 'browse' ) ); ?>">
            <?php foreach ( $pop_cats as $cat ) : ?>
              <a class="ap-cat-pill" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
                <?php echo esc_html( $cat->name ); ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php elseif ( is_home() && ! is_paged() ) : ?>
      <h1 class="skip-link"><?php bloginfo( 'name' ); ?></h1>
    <?php endif; ?>

    <div class="<?php echo $has_sidebar ? 'ap-layout-with-sidebar' : ''; ?>">
      <div>
        <div class="ap-section-head">
          <h2><?php echo esc_html( ap_t( __( 'Latest Articles', 'advantage-press' ), 'latest_articles' ) ); ?></h2>
        </div>

        <?php if ( have_posts() ) : ?>
          <?php if ( 'magazine' === $home_layout ) : ?>
            <?php
            $post_index   = 0;
            $grid_opened  = false;
            if ( is_paged() ) {
                echo '<div class="ap-grid-2">';
                $grid_opened = true;
            }
            while ( have_posts() ) :
                the_post();
                if ( 0 === $post_index && ! is_paged() ) {
                    ap_render_post_card( 'ap-card--lead', true );
                    echo '<div class="ap-grid-2">';
                    $grid_opened = true;
                } else {
                    ap_render_post_card( '', 0 === $post_index );
                }
                $post_index++;
            endwhile;
            if ( $grid_opened ) {
                echo '</div>';
            }
            ?>
          <?php elseif ( 'list' === $home_layout ) : ?>
            <div class="ap-list-stack">
              <?php
              $i = 0;
              while ( have_posts() ) :
                  the_post();
                  ap_render_post_card( 'ap-card--horizontal', 0 === $i );
                  $i++;
              endwhile;
              ?>
            </div>
          <?php else : ?>
            <div class="ap-grid-3">
              <?php
              $i = 0;
              while ( have_posts() ) :
                  the_post();
                  ap_render_post_card( '', 0 === $i );
                  $i++;
              endwhile;
              ?>
            </div>
          <?php endif; ?>

          <div class="ap-pagination">
            <?php
            echo wp_kses_post( (string) paginate_links( array(
                'mid_size'  => 2,
                'prev_text' => ap_t( __( '&larr; Previous', 'advantage-press' ), 'prev' ),
                'next_text' => ap_t( __( 'Next &rarr;', 'advantage-press' ), 'next' ),
            ) ) );
            ?>
          </div>

          <?php if ( 'hub' === $home_layout && ! is_paged() && ! empty( $pop_cats ) ) : ?>
            <?php foreach ( array_slice( $pop_cats, 0, 3 ) as $hub_cat ) : ?>
              <?php
              $hub_q = new WP_Query( array(
                  'cat'                    => (int) $hub_cat->term_id,
                  'posts_per_page'         => 3,
                  'ignore_sticky_posts'    => true,
                  'no_found_rows'          => true,
                  'update_post_term_cache' => false,
              ) );
              if ( $hub_q->have_posts() ) :
                  ?>
                  <section class="ap-hub-section">
                    <div class="ap-section-head">
                      <h2><?php echo esc_html( $hub_cat->name ); ?></h2>
                      <a class="ap-section-link" href="<?php echo esc_url( get_category_link( $hub_cat->term_id ) ); ?>"><?php echo esc_html( ap_t( __( 'View all', 'advantage-press' ), 'view_all' ) ); ?> &rarr;</a>
                    </div>
                    <div class="ap-grid-3">
                      <?php
                      while ( $hub_q->have_posts() ) {
                          $hub_q->the_post();
                          ap_render_post_card();
                      }
                      wp_reset_postdata();
                      ?>
                    </div>
                  </section>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endif; ?>

        <?php else : ?>
          <div class="ap-empty-box">
            <h2><?php echo esc_html( ap_t( __( 'Fresh articles are being prepared', 'advantage-press' ), 'empty_heading' ) ); ?></h2>
            <p><?php echo esc_html( ap_t( __( 'Our editorial team is putting together comprehensive, original guides for this section. Please visit again soon.', 'advantage-press' ), 'empty_body' ) ); ?></p>
            <?php if ( current_user_can( 'manage_options' ) ) : ?>
              <p>
                <a class="ap-btn" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'Write Your First Article', 'advantage-press' ); ?></a>
                <a class="ap-btn" style="margin-left:8px;background:#334155;" href="<?php echo esc_url( admin_url( 'admin.php?page=universal-adsense-kit' ) ); ?>"><?php esc_html_e( 'Open Setup Wizard', 'advantage-press' ); ?></a>
              </p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <?php if ( $has_sidebar ) : ?>
        <?php get_sidebar(); ?>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php get_footer(); ?>
