<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$d            = ap_get_design_settings();
$footer_style = $d['footer_style'];
$admin_email  = ap_get_public_contact_email();
$cats         = get_categories( array(
    'hide_empty' => true,
    'number'     => 10,
    'orderby'    => 'count',
    'order'      => 'DESC',
) );

$ftr_pages = get_posts( array(
    'post_type'              => 'page',
    'post_status'            => 'publish',
    'post_name__in'          => array( 'contact-us', 'about-us', 'editorial-policy' ),
    'posts_per_page'         => 3,
    'no_found_rows'          => true,
    'update_post_meta_cache' => false,
    'update_post_term_cache' => false,
) );
$ftr_links = array();
foreach ( (array) $ftr_pages as $fpg ) {
    $ftr_links[ $fpg->post_name ] = get_permalink( $fpg->ID );
}
$contact_url = $ftr_links['contact-us'] ?? home_url( '/' );
$about_url   = $ftr_links['about-us'] ?? home_url( '/' );
$ed_url      = $ftr_links['editorial-policy'] ?? $about_url;

$render_legal_ul = function ( $cls = 'ap-footer-menu' ) {
    if ( has_nav_menu( 'footer' ) ) {
        wp_nav_menu( array(
            'theme_location' => 'footer',
            'container'      => false,
            'menu_class'     => $cls,
            'depth'          => 1,
        ) );
        return;
    }
    $slugs = array( 'about-us', 'contact-us', 'editorial-policy', 'privacy-policy', 'terms-and-conditions', 'cookie-policy', 'disclaimer', 'html-sitemap' );
    echo '<ul class="' . esc_attr( $cls ) . '">';
    $pages = get_posts( array(
        'post_type'              => 'page',
        'post_status'            => 'publish',
        'post_name__in'          => $slugs,
        'posts_per_page'         => 10,
        'orderby'                => 'post_name__in',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ) );
    foreach ( $pages as $p ) {
        echo '<li><a href="' . esc_url( get_permalink( $p->ID ) ) . '">' . esc_html( $p->post_title ) . '</a></li>';
    }
    echo '</ul>';
};

$render_topics_ul = function ( $limit = 6, $as_pills = false, $with_count = false ) use ( $cats ) {
    if ( empty( $cats ) ) {
        ap_render_utility_links( $as_pills ? 'ap-cat-pills' : 'ap-footer-menu' );
        return;
    }
    $slice = array_slice( $cats, 0, $limit );
    if ( $as_pills ) {
        echo '<div class="ap-footer-pills">';
        foreach ( $slice as $cat ) {
            echo '<a class="ap-footer-pill" href="' . esc_url( get_category_link( $cat->term_id ) ) . '">#' . esc_html( $cat->name ) . '</a>';
        }
        echo '</div>';
        return;
    }
    echo '<ul class="ap-footer-menu">';
    foreach ( $slice as $cat ) {
        echo '<li><a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a>';
        if ( $with_count ) {
            echo '<span class="ap-ftr-count">(' . esc_html( (string) $cat->count ) . ')</span>';
        }
        echo '</li>';
    }
    echo '</ul>';
};

$render_contact_cta = function ( $variant = 'dark' ) use ( $admin_email, $contact_url ) {
    ?>
    <div class="ap-ftr-cta-box ap-ftr-cta-box--<?php echo esc_attr( $variant ); ?>">
      <p class="ap-ftr-cta-text"><?php echo esc_html( ap_t( __( 'Questions, corrections, or feedback for our editorial desk?', 'advantage-press' ), 'footer_note' ) ); ?></p>
      <?php if ( is_email( $admin_email ) && false === strpos( $admin_email, 'example.com' ) ) : ?>
        <div class="ap-ftr-email-line">
          <a href="mailto:<?php echo esc_attr( $admin_email ); ?>"><?php echo esc_html( $admin_email ); ?></a>
        </div>
      <?php endif; ?>
      <a class="ap-ftr-cta-btn" href="<?php echo esc_url( $contact_url ); ?>"><?php echo esc_html( ap_t( __( 'Contact Editorial Desk', 'advantage-press' ), 'contact' ) ); ?> &rarr;</a>
    </div>
    <?php
};

$render_author_widget = function () {
    $authors = get_users( array( 'role__in' => array( 'administrator', 'editor', 'author' ), 'number' => 1 ) );
    $u       = ! empty( $authors[0] ) ? $authors[0] : null;
    $name    = $u ? $u->display_name : get_bloginfo( 'name' );
    $bio     = $u && trim( (string) $u->description ) ? $u->description : get_bloginfo( 'description' );
    $role    = $u ? ( get_user_meta( $u->ID, 'uask_author_role', true ) ?: ap_t( __( 'Managing Editor', 'advantage-press' ), 'editor' ) ) : ap_t( __( 'Editorial Team', 'advantage-press' ), 'team' );
    $init    = ap_text_initials( $name );
    ?>
    <div class="ap-ftr-author">
      <?php
      if ( $u && function_exists( 'ap_get_author_avatar_html' ) ) {
          echo ap_get_author_avatar_html( $u->ID, $init ? $init : 'ED', $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
      } else {
          echo '<div class="ap-author-avatar" aria-hidden="true">' . esc_html( $init ? $init : 'ED' ) . '</div>';
      }
      ?>
      <div>
        <strong><?php echo esc_html( $name ); ?></strong>
        <span class="ap-ftr-author-role"><?php echo esc_html( ap_public_role( $role ) ); ?></span>
        <p><?php echo esc_html( wp_trim_words( (string) $bio, 24 ) ); ?></p>
        <?php
        if ( $u && function_exists( 'ap_get_author_social_links_html' ) ) {
            echo ap_get_author_social_links_html( $u->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        ?>
      </div>
    </div>
    <?php
};
?>
<?php ap_render_ad_slot( 'footer' ); ?>

<footer class="ap-footer ap-ftr--<?php echo esc_attr( $footer_style ); ?>">

<?php if ( 'kicker-dark' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--kicker">
    <div>
      <div class="ap-footer-brand-row">
        <?php ap_render_brand_logo(); ?>
        <h3 class="ap-footer-title ap-ftr-big"><?php bloginfo( 'name' ); ?>.</h3>
      </div>
      <?php if ( get_bloginfo( 'description' ) ) : ?><p class="ap-footer-desc"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p><?php endif; ?>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Topics', 'advantage-press' ), 'topics' ) ); ?></h3>
      <?php $render_topics_ul( 6 ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Trust & Legal', 'advantage-press' ), 'trust_legal' ) ); ?></h3>
      <?php $render_legal_ul(); ?>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Contact Desk', 'advantage-press' ), 'contact' ) ); ?></h3>
      <?php $render_contact_cta( 'underline' ); ?>
    </div>
  </div>
  <div class="ap-ftr-bottom"><div class="ap-wrap ap-footer-bottom"><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php echo esc_html( ap_t( __( 'All rights reserved.', 'advantage-press' ), 'rights_reserved' ) ); ?></span><a href="#top"><?php echo esc_html( ap_t( __( 'Back to top', 'advantage-press' ), 'back_to_top' ) ); ?> &uarr;</a></div></div>

<?php elseif ( 'soledad-5col' === $footer_style ) : ?>
  <div class="ap-wrap">
    <div class="ap-ftr-banner-row">
      <span><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : get_bloginfo( 'name' ) ); ?></span>
      <a class="ap-ftr-cta-btn" href="<?php echo esc_url( $contact_url ); ?>"><?php echo esc_html( ap_t( __( 'Contact Us', 'advantage-press' ), 'contact' ) ); ?></a>
    </div>
    <div class="ap-ftr-grid ap-ftr-grid--soledad">
      <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Topics', 'advantage-press' ), 'topics' ) ); ?></h3><?php $render_topics_ul( 7 ); ?></div>
      <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Trust & Legal', 'advantage-press' ), 'trust_legal' ) ); ?></h3><?php $render_legal_ul(); ?></div>
      <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Editorial Standards', 'advantage-press' ), 'editorial_standards' ) ); ?></h3><p class="ap-footer-note"><?php echo esc_html( ap_t( __( 'Independent informational guides written for clarity and practical usefulness.', 'advantage-press' ), 'footer_note' ) ); ?></p><p class="ap-footer-contact"><a href="<?php echo esc_url( $ed_url ); ?>"><?php echo esc_html( ap_t( __( 'Read Editorial Policy', 'advantage-press' ), 'read_editorial_policy' ) ); ?> &rarr;</a></p></div>
      <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Latest Articles', 'advantage-press' ), 'latest_articles' ) ); ?></h3><?php ap_render_compact_posts_list( 3, true ); ?></div>
    </div>
  </div>
  <div class="ap-ftr-bottom"><div class="ap-wrap ap-footer-bottom"><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>.</span><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--boxed-dark' ); ?></div></div>

<?php elseif ( 'split-contrast' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-split-wrap">
    <div class="ap-ftr-split-light">
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Recommended Guides', 'advantage-press' ), 'latest_articles' ) ); ?></h3>
      <?php ap_render_compact_posts_list( 2, true ); ?>
    </div>
    <div class="ap-ftr-split-dark">
      <?php ap_render_brand_block( false ); ?>
      <?php $render_contact_cta( 'dark' ); ?>
      <div style="margin-top:16px;"><?php ap_render_svg_icons_cluster(); ?></div>
      <p class="ap-ftr-copy-mini">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>.</p>
    </div>
    <div class="ap-ftr-split-light">
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Topics', 'advantage-press' ), 'topics' ) ); ?> &amp; <?php echo esc_html( ap_t( __( 'Legal', 'advantage-press' ), 'trust_legal' ) ); ?></h3>
      <div class="ap-grid-2" style="gap:14px;">
        <?php $render_topics_ul( 6 ); ?>
        <?php $render_legal_ul(); ?>
      </div>
    </div>
  </div>

<?php elseif ( 'editorial-white' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--4col">
    <div>
      <h3 class="ap-footer-title ap-ftr-title--stripe"><span><?php echo esc_html( ap_t( __( 'About Us', 'advantage-press' ), 'about' ) ); ?></span></h3>
      <p class="ap-footer-desc"><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : ap_t( __( 'Independent informational guides written for clarity and practical usefulness.', 'advantage-press' ), 'footer_note' ) ); ?></p>
      <div style="margin-top:12px;"><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--colored' ); ?></div>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--stripe"><span><?php echo esc_html( ap_t( __( 'Topics', 'advantage-press' ), 'topics' ) ); ?></span></h3>
      <?php $render_topics_ul( 6 ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--stripe"><span><?php echo esc_html( ap_t( __( 'Recent Articles', 'advantage-press' ), 'latest_articles' ) ); ?></span></h3>
      <?php ap_render_compact_posts_list( 3, false ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--stripe"><span><?php echo esc_html( ap_t( __( 'Get In Touch', 'advantage-press' ), 'contact' ) ); ?></span></h3>
      <?php $render_contact_cta( 'light' ); ?>
    </div>
  </div>
  <div class="ap-ftr-bottom ap-ftr-bottom--light"><div class="ap-wrap ap-footer-bottom"><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>.</span><?php $render_legal_ul( 'ap-footer-menu ap-footer-menu--inline' ); ?></div></div>

<?php elseif ( 'warm-card' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--4col">
    <div class="ap-ftr-warm-card">
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Contact Desk', 'advantage-press' ), 'contact' ) ); ?></h3>
      <?php $render_contact_cta( 'warm' ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--rule"><?php echo esc_html( ap_t( __( 'Quick Links', 'advantage-press' ), 'trust_legal' ) ); ?></h3>
      <?php $render_legal_ul( 'ap-footer-menu ap-footer-menu--arrows' ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--rule"><?php echo esc_html( ap_t( __( 'Topics', 'advantage-press' ), 'topics' ) ); ?></h3>
      <?php $render_topics_ul( 6 ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--rule"><?php echo esc_html( ap_t( __( 'Recent Posts', 'advantage-press' ), 'latest_articles' ) ); ?></h3>
      <?php ap_render_compact_posts_list( 3, true ); ?>
    </div>
  </div>
  <div class="ap-ftr-bottom ap-ftr-bottom--light"><div class="ap-wrap ap-footer-bottom"><span class="ap-ticker-badge"><?php bloginfo( 'name' ); ?></span><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( ap_t( __( 'All rights reserved.', 'advantage-press' ), 'rights_reserved' ) ); ?></span></div></div>

<?php elseif ( 'dark-overlay' === $footer_style ) : ?>
  <div class="ap-ftr-overlay-top">
    <div class="ap-wrap ap-header-row ap-header-row--3col">
      <div class="ap-desktop-only"><?php ap_render_inline_search_box( 'ap-inline-search ap-inline-search--dark' ); ?></div>
      <div class="ap-masthead-center"><?php ap_render_brand_block( false ); ?></div>
      <div><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--boxed-dark' ); ?></div>
    </div>
  </div>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--3col">
    <div>
      <h3 class="ap-footer-title ap-ftr-title--pill"><?php echo esc_html( ap_t( __( 'About Us', 'advantage-press' ), 'about' ) ); ?></h3>
      <p class="ap-footer-desc"><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : ap_t( __( 'Independent informational guides written for clarity and practical usefulness.', 'advantage-press' ), 'footer_note' ) ); ?></p>
      <?php ap_render_header_cta( 'ap-cta-outline-light' ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--pill"><?php echo esc_html( ap_t( __( 'Categories', 'advantage-press' ), 'topics' ) ); ?></h3>
      <div class="ap-ftr-2col-list"><?php $render_topics_ul( 10 ); ?></div>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--pill"><?php echo esc_html( ap_t( __( "Editor's Picks", 'advantage-press' ), 'latest_articles' ) ); ?></h3>
      <?php ap_render_compact_posts_list( 3, true ); ?>
    </div>
  </div>
  <div class="ap-ftr-bottom ap-ftr-bottom--center">
    <div class="ap-wrap">
      <?php $render_legal_ul( 'ap-footer-menu ap-footer-menu--inline-dots' ); ?>
      <p class="ap-ftr-copy-mini">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php echo esc_html( ap_t( __( 'All rights reserved.', 'advantage-press' ), 'rights_reserved' ) ); ?></p>
    </div>
  </div>

<?php elseif ( 'newsroom-3col' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--3col">
    <div>
      <h3 class="ap-footer-title ap-ftr-title--underline"><?php echo esc_html( ap_t( __( 'About Us', 'advantage-press' ), 'about' ) ); ?></h3>
      <div class="ap-footer-brand-row"><?php ap_render_brand_logo(); ?><strong><?php bloginfo( 'name' ); ?></strong></div>
      <p class="ap-footer-note"><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : ap_t( __( 'Independent informational guides written for clarity and practical usefulness.', 'advantage-press' ), 'footer_note' ) ); ?></p>
      <?php if ( is_email( $admin_email ) && false === strpos( $admin_email, 'example.com' ) ) : ?><p class="ap-footer-contact"><a href="mailto:<?php echo esc_attr( $admin_email ); ?>"><?php echo esc_html( $admin_email ); ?></a></p><?php endif; ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--underline"><?php echo esc_html( ap_t( __( 'Editor Picks', 'advantage-press' ), 'latest_articles' ) ); ?></h3>
      <?php ap_render_compact_posts_list( 3, true ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title ap-ftr-title--underline"><?php echo esc_html( ap_t( __( 'Categories', 'advantage-press' ), 'topics' ) ); ?></h3>
      <?php $render_topics_ul( 8, false, true ); ?>
    </div>
  </div>
  <div class="ap-ftr-bottom"><div class="ap-wrap ap-footer-bottom ap-footer-bottom--stack"><?php $render_legal_ul( 'ap-footer-menu ap-footer-menu--inline' ); ?><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php echo esc_html( ap_t( __( 'All rights reserved.', 'advantage-press' ), 'rights_reserved' ) ); ?></span></div></div>

<?php elseif ( 'central-mega' === $footer_style ) : ?>
  <div class="ap-wrap">
    <div class="ap-ftr-mega-top">
      <?php ap_render_brand_block( false ); ?>
      <?php ap_render_header_cta( 'ap-cta-accent-sq' ); ?>
    </div>
    <div class="ap-ftr-grid ap-ftr-grid--central">
      <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Topics', 'advantage-press' ), 'topics' ) ); ?></h3><?php $render_topics_ul( 6 ); ?></div>
      <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Editorial', 'advantage-press' ), 'about' ) ); ?></h3><ul class="ap-footer-menu"><li><a href="<?php echo esc_url( $about_url ); ?>"><?php echo esc_html( ap_t( __( 'About Us', 'advantage-press' ), 'about' ) ); ?></a></li><li><a href="<?php echo esc_url( $ed_url ); ?>"><?php echo esc_html( ap_t( __( 'Editorial Policy', 'advantage-press' ), 'editorial_policy' ) ); ?></a></li><li><a href="<?php echo esc_url( $contact_url ); ?>"><?php echo esc_html( ap_t( __( 'Contact Us', 'advantage-press' ), 'contact' ) ); ?></a></li></ul></div>
      <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Trust & Legal', 'advantage-press' ), 'trust_legal' ) ); ?></h3><?php $render_legal_ul(); ?></div>
      <div style="display:flex;flex-direction:column;justify-content:space-between;">
        <div><h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Connect', 'advantage-press' ), 'contact' ) ); ?></h3><p class="ap-footer-note"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p></div>
        <?php ap_render_header_cta( 'ap-cta-outline-light' ); ?>
      </div>
    </div>
  </div>
  <div class="ap-ftr-bottom"><div class="ap-wrap ap-footer-bottom"><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>.</span><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--boxed-dark' ); ?></div></div>

<?php elseif ( 'navy-corporate' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--4col">
    <div>
      <h3 class="ap-footer-title"><?php bloginfo( 'name' ); ?></h3>
      <p class="ap-footer-note"><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : ap_t( __( 'Independent informational guides written for clarity and practical usefulness.', 'advantage-press' ), 'footer_note' ) ); ?></p>
      <?php if ( is_email( $admin_email ) && false === strpos( $admin_email, 'example.com' ) ) : ?><p class="ap-footer-contact"><a href="mailto:<?php echo esc_attr( $admin_email ); ?>"><?php echo esc_html( $admin_email ); ?></a></p><?php endif; ?>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Topics', 'advantage-press' ), 'topics' ) ); ?></h3>
      <?php $render_topics_ul( 6 ); ?>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Useful Links', 'advantage-press' ), 'trust_legal' ) ); ?></h3>
      <?php $render_legal_ul(); ?>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Latest Guides', 'advantage-press' ), 'latest_articles' ) ); ?></h3>
      <?php ap_render_compact_posts_list( 3, false ); ?>
    </div>
  </div>
  <div class="ap-ftr-bottom ap-ftr-bottom--darker"><div class="ap-wrap ap-footer-bottom"><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php echo esc_html( ap_t( __( 'All rights reserved.', 'advantage-press' ), 'rights_reserved' ) ); ?></span><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--round' ); ?></div></div>

<?php elseif ( 'maktub-light' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--4col">
    <div><h3 class="ap-footer-title ap-ftr-title--line-after"><span><?php echo esc_html( ap_t( __( 'Latest Articles', 'advantage-press' ), 'latest_articles' ) ); ?></span></h3><?php ap_render_compact_posts_list( 3, true ); ?></div>
    <div><h3 class="ap-footer-title ap-ftr-title--line-after"><span><?php echo esc_html( ap_t( __( 'Topic Cloud', 'advantage-press' ), 'topics' ) ); ?></span></h3><?php $render_topics_ul( 8, true ); ?></div>
    <div><h3 class="ap-footer-title ap-ftr-title--line-after"><span><?php echo esc_html( ap_t( __( 'Trust & Legal', 'advantage-press' ), 'trust_legal' ) ); ?></span></h3><?php $render_legal_ul(); ?><div style="margin-top:12px;"><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--colored' ); ?></div></div>
    <div><h3 class="ap-footer-title ap-ftr-title--line-after"><span><?php echo esc_html( ap_t( __( 'About Editor', 'advantage-press' ), 'about' ) ); ?></span></h3><?php $render_author_widget(); ?></div>
  </div>
  <div class="ap-ftr-bottom ap-ftr-bottom--center ap-ftr-bottom--light">
    <div class="ap-wrap">
      <div class="ap-ftr-wordmark"><?php bloginfo( 'name' ); ?></div>
      <p class="ap-ftr-copy-mini">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php echo esc_html( ap_t( __( 'All rights reserved.', 'advantage-press' ), 'rights_reserved' ) ); ?></p>
    </div>
  </div>

<?php elseif ( 'charcoal-editorial' === $footer_style ) : ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--3col">
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'About Author', 'advantage-press' ), 'about' ) ); ?></h3>
      <?php $render_author_widget(); ?>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'How We Research', 'advantage-press' ), 'how_we_research' ) ); ?></h3>
      <p class="ap-footer-note"><?php echo esc_html( ap_t( __( 'Independent informational guides written for clarity and practical usefulness.', 'advantage-press' ), 'footer_note' ) ); ?></p>
      <a class="ap-cta-outline-light" href="<?php echo esc_url( $ed_url ); ?>"><span><?php echo esc_html( ap_t( __( 'Editorial Standards', 'advantage-press' ), 'editorial_standards' ) ); ?></span></a>
    </div>
    <div>
      <h3 class="ap-footer-title"><?php echo esc_html( ap_t( __( 'Connect', 'advantage-press' ), 'contact' ) ); ?></h3>
      <p class="ap-footer-note"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
      <?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--colored' ); ?>
    </div>
  </div>
  <div class="ap-ftr-bottom ap-ftr-bottom--darker"><div class="ap-wrap ap-footer-bottom"><span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>.</span><?php $render_legal_ul( 'ap-footer-menu ap-footer-menu--inline' ); ?></div></div>

<?php else : /* veen-dot-light */ ?>
  <div class="ap-wrap ap-ftr-grid ap-ftr-grid--4col">
    <div><h3 class="ap-footer-title ap-ftr-title--dot"><?php echo esc_html( ap_t( __( 'Popular Articles', 'advantage-press' ), 'latest_articles' ) ); ?><i>.</i></h3><?php ap_render_compact_posts_list( 2, true ); ?></div>
    <div><h3 class="ap-footer-title ap-ftr-title--dot"><?php echo esc_html( ap_t( __( 'Topic Cloud', 'advantage-press' ), 'topics' ) ); ?><i>.</i></h3><?php $render_topics_ul( 6, true ); ?></div>
    <div><h3 class="ap-footer-title ap-ftr-title--dot"><?php echo esc_html( ap_t( __( 'Menu', 'advantage-press' ), 'trust_legal' ) ); ?><i>.</i></h3><?php $render_legal_ul( 'ap-footer-menu ap-footer-menu--divided' ); ?></div>
    <div><h3 class="ap-footer-title ap-ftr-title--dot"><?php echo esc_html( ap_t( __( 'Explore', 'advantage-press' ), 'explore_topics' ) ); ?><i>.</i></h3><?php $render_contact_cta( 'light' ); ?></div>
  </div>
  <div class="ap-ftr-bottom ap-ftr-bottom--center ap-ftr-bottom--light">
    <div class="ap-wrap">
      <div class="ap-ftr-wordmark"><?php bloginfo( 'name' ); ?><span style="color:var(--ap-accent);">.</span></div>
      <p class="ap-ftr-copy-mini">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php echo esc_html( ap_t( __( 'All rights reserved.', 'advantage-press' ), 'rights_reserved' ) ); ?></p>
    </div>
  </div>
<?php endif; ?>

<div class="ap-wrap ap-back-top-wrap">
  <a class="ap-back-top" href="#top" aria-label="<?php echo esc_attr( ap_t( __( 'Back to top', 'advantage-press' ), 'back_to_top' ) ); ?>">&uarr; <?php echo esc_html( ap_t( __( 'Back to top', 'advantage-press' ), 'back_to_top' ) ); ?></a>
</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
