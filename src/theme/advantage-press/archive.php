<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
get_header();

$d              = ap_get_design_settings();
$arch_layout    = $d['archive_layout'] ?? 'auto';
if ( 'auto' === $arch_layout ) {
    $arch_layout = in_array( $d['home_layout'], array( 'magazine', 'list' ), true ) ? $d['home_layout'] : 'grid-3';
}
$has_sidebar = in_array( $arch_layout, array( 'magazine', 'list' ), true );
$grid_class  = ( 'grid-3' === $arch_layout ) ? 'ap-grid-3' : ( 'list' === $arch_layout ? 'ap-list-stack' : 'ap-grid-2' );
?>

<main id="main-content" class="ap-main">
  <div class="ap-wrap">
    <?php ap_render_breadcrumbs(); ?>

    <?php if ( is_author() ) : ?>
      <?php
      $author_obj  = get_queried_object();
      $a_id        = ( $author_obj && isset( $author_obj->ID ) ) ? (int) $author_obj->ID : (int) get_the_author_meta( 'ID' );
      $a_name      = $author_obj && ! empty( $author_obj->display_name ) ? $author_obj->display_name : get_the_author();
      $a_role      = $a_id ? get_user_meta( $a_id, 'uask_author_role', true ) : '';
      $a_bio       = $a_id ? get_the_author_meta( 'description', $a_id ) : '';
      $a_initials  = ap_text_initials( $a_name );
      ?>
      <section class="ap-hero">
        <span class="ap-eyebrow"><?php echo esc_html( ap_t( __( 'Author Profile & Articles', 'advantage-press' ), 'author' ) ); ?></span>
        <aside class="ap-author-box" style="margin-top:12px;">
          <?php
          if ( function_exists( 'ap_get_author_avatar_html' ) ) {
              echo ap_get_author_avatar_html( $a_id, $a_initials ? $a_initials : 'ED', $a_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
          } else {
              echo '<div class="ap-author-avatar" aria-hidden="true">' . esc_html( $a_initials ? $a_initials : 'ED' ) . '</div>';
          }
          ?>
          <div>
            <h1 class="ap-author-name" style="margin:0 0 4px;font-size:1.75rem;"><?php echo esc_html( $a_name ); ?></h1>
            <div class="ap-author-role"><?php echo esc_html( $a_role ? ap_public_role( $a_role ) : ap_t( __( 'Managing Editor', 'advantage-press' ), 'editor' ) ); ?></div>
            <?php if ( '' !== trim( (string) $a_bio ) ) : ?>
              <p class="ap-author-bio"><?php echo esc_html( $a_bio ); ?></p>
            <?php endif; ?>
            <?php
            if ( function_exists( 'ap_get_author_social_links_html' ) ) {
                echo ap_get_author_social_links_html( $a_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            ?>
          </div>
        </aside>
      </section>
    <?php else : ?>
      <section class="ap-hero">
        <span class="ap-eyebrow"><?php echo esc_html( ap_t( __( 'Topic Archive', 'advantage-press' ), 'topic_archive' ) ); ?></span>
        <h1><?php if ( is_category() || is_tag() || is_tax() ) { single_term_title(); } else { the_archive_title(); } ?></h1>
        <?php if ( get_the_archive_description() ) : ?>
          <div><?php the_archive_description(); ?></div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <div class="<?php echo $has_sidebar ? 'ap-layout-with-sidebar' : ''; ?>">
      <div>
        <?php if ( have_posts() ) : ?>
          <?php if ( 'magazine' === $arch_layout ) : ?>
            <?php
            $i = 0;
            $opened = false;
            if ( is_paged() ) {
                echo '<div class="ap-grid-2">';
                $opened = true;
            }
            while ( have_posts() ) :
                the_post();
                if ( 0 === $i && ! is_paged() ) {
                    ap_render_post_card( 'ap-card--lead', true );
                    echo '<div class="ap-grid-2">';
                    $opened = true;
                } else {
                    ap_render_post_card( '', 0 === $i );
                }
                $i++;
            endwhile;
            if ( $opened ) {
                echo '</div>';
            }
            ?>
          <?php else : ?>
            <div class="<?php echo esc_attr( $grid_class ); ?>">
              <?php
              $i = 0;
              while ( have_posts() ) :
                  the_post();
                  ap_render_post_card( 'list' === $arch_layout ? 'ap-card--horizontal' : '', 0 === $i );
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
        <?php else : ?>
          <div class="ap-empty-box">
            <h2><?php echo esc_html( ap_t( __( 'No articles published in this topic yet', 'advantage-press' ), 'empty_topic' ) ); ?></h2>
            <p><?php echo esc_html( ap_t( __( 'Browse our homepage or search below to discover published guides.', 'advantage-press' ), 'empty_body' ) ); ?></p>
            <a class="ap-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( ap_t( __( 'Return to Homepage', 'advantage-press' ), 'return_home' ) ); ?></a>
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
