<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$d          = ap_get_design_settings();
$hdr        = $d['header_style'];
$show_desc  = ! empty( $d['show_header_tagline'] );
$sticky_cls = ! empty( $d['sticky_header'] ) ? ' ap-header--sticky' : '';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content"><?php echo esc_html( ap_t( __( 'Skip to content', 'advantage-press' ), 'skip' ) ); ?></a>

<header class="ap-header ap-hdr--<?php echo esc_attr( $hdr . $sticky_cls ); ?>">

<?php if ( 'newsfy-topbar' === $hdr ) : ?>
  <div class="ap-topbar ap-topbar--accent">
    <div class="ap-wrap ap-topbar-inner">
      <?php ap_render_utility_links(); ?>
      <?php ap_render_svg_icons_cluster(); ?>
    </div>
  </div>
  <div class="ap-wrap ap-header-row">
    <?php ap_render_brand_block( $show_desc ); ?>
    <?php ap_render_primary_nav( 'ap-nav--center ap-nav--underline' ); ?>
    <div class="ap-header-tools">
      <button type="button" class="ap-icon-btn ap-icon-btn--plain" data-ap-theme-toggle aria-label="<?php echo esc_attr( ap_t( __( 'Toggle dark reading mode', 'advantage-press' ), 'dark' ) ); ?>">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
      </button>
      <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
      <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
      <?php ap_render_header_cta( 'ap-cta-pill' ); ?>
    </div>
  </div>

<?php elseif ( 'newsfy-slim' === $hdr ) : ?>
  <div class="ap-wrap ap-header-row">
    <div class="ap-brand-nav-inline">
      <?php ap_render_brand_block( $show_desc ); ?>
      <?php ap_render_primary_nav( 'ap-nav--underline' ); ?>
    </div>
    <div class="ap-header-tools">
      <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
      <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
    </div>
  </div>

<?php elseif ( 'saas-cta' === $hdr ) : ?>
  <div class="ap-wrap ap-header-row">
    <?php ap_render_brand_block( $show_desc ); ?>
    <?php ap_render_primary_nav( 'ap-nav--center' ); ?>
    <div class="ap-header-tools">
      <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
      <?php ap_render_header_cta( 'ap-cta-filled' ); ?>
      <?php ap_render_drawer_btn( 'ap-icon-btn ap-mobile-only' ); ?>
    </div>
  </div>

<?php elseif ( 'coney-circle' === $hdr ) : ?>
  <div class="ap-wrap ap-header-row">
    <?php ap_render_brand_block( $show_desc ); ?>
    <?php ap_render_primary_nav( 'ap-nav--center ap-nav--caps ap-nav--underline' ); ?>
    <div class="ap-header-tools">
      <?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--dark ap-desktop-only' ); ?>
      <?php ap_render_search_btn( 'ap-icon-circle ap-icon-circle--accent' ); ?>
      <?php ap_render_drawer_btn( 'ap-icon-circle ap-icon-circle--muted' ); ?>
    </div>
  </div>

<?php elseif ( 'broadsheet-masthead' === $hdr ) : ?>
  <div class="ap-masthead-top">
    <div class="ap-wrap ap-masthead-center">
      <?php ap_render_brand_block( true ); ?>
    </div>
  </div>
  <div class="ap-nav-subbar">
    <div class="ap-wrap ap-header-row ap-header-row--slim">
      <?php ap_render_primary_nav( 'ap-nav--caps ap-nav--dot' ); ?>
      <div class="ap-header-tools">
        <?php ap_render_search_btn( 'ap-search-text-btn', true ); ?>
        <?php ap_render_drawer_btn( 'ap-icon-btn ap-mobile-only' ); ?>
      </div>
    </div>
  </div>

<?php elseif ( 'floating-pill' === $hdr ) : ?>
  <div class="ap-wrap ap-header-row ap-header-row--3col">
    <div class="ap-desktop-only"><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--dark' ); ?></div>
    <div class="ap-masthead-center"><?php ap_render_brand_block( true ); ?></div>
    <div class="ap-header-tools">
      <?php ap_render_search_btn( 'ap-search-text-btn ap-search-text-btn--line', true ); ?>
      <?php ap_render_drawer_btn( 'ap-icon-circle ap-icon-circle--soft', true ); ?>
    </div>
  </div>
  <div class="ap-wrap">
    <div class="ap-nav-floating-pill">
      <?php ap_render_primary_nav( 'ap-nav--center ap-nav--inverse' ); ?>
    </div>
  </div>

<?php elseif ( 'accent-strip' === $hdr ) : ?>
  <div class="ap-wrap ap-header-row">
    <?php ap_render_brand_block( true ); ?>
    <div class="ap-hdr-spotlight ap-desktop-only">
      <span class="ap-spot-pill"><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : get_bloginfo( 'name' ) ); ?></span>
    </div>
  </div>
  <div class="ap-nav-band ap-nav-band--accent">
    <div class="ap-wrap ap-header-row ap-header-row--flush">
      <?php ap_render_primary_nav( 'ap-nav--caps ap-nav--dividers ap-nav--inverse' ); ?>
      <div class="ap-header-tools">
        <?php ap_render_search_btn( 'ap-band-search-btn' ); ?>
        <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--inv ap-mobile-only' ); ?>
      </div>
    </div>
  </div>

<?php elseif ( 'dark-nav' === $hdr ) : ?>
  <div class="ap-wrap ap-header-row">
    <?php ap_render_brand_block( true ); ?>
    <div class="ap-hdr-spotlight ap-desktop-only">
      <?php ap_render_header_cta( 'ap-cta-outline' ); ?>
    </div>
  </div>
  <div class="ap-nav-band ap-nav-band--dark">
    <div class="ap-wrap ap-header-row ap-header-row--flush">
      <?php ap_render_primary_nav( 'ap-nav--caps ap-nav--dividers ap-nav--inverse' ); ?>
      <div class="ap-header-tools">
        <div class="ap-desktop-only"><?php ap_render_svg_icons_cluster(); ?></div>
        <?php ap_render_search_btn( 'ap-band-search-btn ap-band-search-btn--dark' ); ?>
        <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--inv ap-mobile-only' ); ?>
      </div>
    </div>
  </div>

<?php elseif ( 'light-date' === $hdr ) : ?>
  <div class="ap-topbar ap-topbar--light">
    <div class="ap-wrap ap-topbar-inner">
      <?php ap_render_utility_links(); ?>
      <div class="ap-header-tools">
        <span class="ap-hdr-date"><?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span>
        <?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--dark ap-desktop-only' ); ?>
      </div>
    </div>
  </div>
  <div class="ap-wrap ap-header-row">
    <?php ap_render_brand_block( $show_desc ); ?>
    <?php ap_render_primary_nav( 'ap-nav--caps ap-nav--dividers' ); ?>
    <div class="ap-header-tools">
      <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
      <?php ap_render_drawer_btn( 'ap-icon-btn ap-mobile-only' ); ?>
    </div>
  </div>

<?php elseif ( 'modern-ticker' === $hdr ) : ?>
  <div class="ap-nav-band ap-nav-band--navy">
    <div class="ap-wrap ap-header-row">
      <?php ap_render_brand_block( false ); ?>
      <?php ap_render_primary_nav( 'ap-nav--inverse' ); ?>
      <div class="ap-header-tools">
        <?php ap_render_header_cta( 'ap-cta-accent-sq' ); ?>
        <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--inv' ); ?>
        <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--inv ap-mobile-only' ); ?>
      </div>
    </div>
  </div>
  <?php ap_render_ticker_strip( true, true ); ?>

<?php elseif ( 'vivid-full' === $hdr ) : ?>
  <div class="ap-nav-band ap-nav-band--accent ap-nav-band--tall">
    <div class="ap-wrap ap-header-row">
      <?php ap_render_brand_block( false ); ?>
      <?php ap_render_primary_nav( 'ap-nav--center ap-nav--inverse ap-nav--active-box' ); ?>
      <div class="ap-header-tools">
        <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--inv' ); ?>
        <?php ap_render_header_cta( 'ap-cta-inv-outline' ); ?>
        <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--inv' ); ?>
      </div>
    </div>
  </div>

<?php elseif ( 'dark-masthead-bar' === $hdr ) : ?>
  <div class="ap-nav-band ap-nav-band--black">
    <div class="ap-wrap ap-header-row ap-header-row--3col">
      <span class="ap-hdr-date ap-hdr-date--inv ap-desktop-only"><?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span>
      <div class="ap-masthead-center"><?php ap_render_brand_block( false ); ?></div>
      <div class="ap-header-tools">
        <?php ap_render_svg_icons_cluster(); ?>
        <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--inv ap-mobile-only' ); ?>
      </div>
    </div>
  </div>
  <div class="ap-nav-band ap-nav-band--accent">
    <div class="ap-wrap ap-header-row ap-header-row--slim">
      <?php ap_render_primary_nav( 'ap-nav--inverse' ); ?>
      <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--inv' ); ?>
    </div>
  </div>
  <?php ap_render_ticker_strip( false, true ); ?>

<?php elseif ( 'colored-band' === $hdr ) : ?>
  <div class="ap-nav-band ap-nav-band--accent">
    <div class="ap-wrap ap-header-row ap-header-row--3col">
      <div class="ap-header-tools">
        <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--inv' ); ?>
        <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--inv' ); ?>
      </div>
      <div class="ap-masthead-center"><?php ap_render_brand_block( true ); ?></div>
      <span class="ap-hdr-date ap-hdr-date--inv ap-desktop-only"><?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span>
    </div>
  </div>
  <div class="ap-nav-subbar">
    <div class="ap-wrap ap-header-row ap-header-row--slim">
      <?php ap_render_header_cta( 'ap-cta-dark-sq' ); ?>
      <?php ap_render_primary_nav( 'ap-nav--center' ); ?>
      <div class="ap-desktop-only"><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--dark' ); ?></div>
    </div>
  </div>

<?php elseif ( 'insider-split' === $hdr ) : ?>
  <div class="ap-wrap ap-header-row ap-header-row--3col">
    <div class="ap-header-tools">
      <?php ap_render_drawer_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
      <?php ap_render_search_btn( 'ap-icon-btn ap-icon-btn--plain' ); ?>
    </div>
    <div class="ap-masthead-center ap-masthead-bold"><?php ap_render_brand_block( false ); ?></div>
    <div class="ap-header-tools">
      <div class="ap-desktop-only"><?php ap_render_utility_links( 'ap-util-links ap-util-links--dark' ); ?></div>
      <?php ap_render_header_cta( 'ap-cta-filled' ); ?>
    </div>
  </div>
  <div class="ap-nav-subbar">
    <div class="ap-wrap ap-header-row ap-header-row--slim">
      <?php ap_render_primary_nav( 'ap-nav--caps' ); ?>
      <span class="ap-hdr-date ap-desktop-only"><?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span>
    </div>
  </div>

<?php else : /* search-bar-split */ ?>
  <div class="ap-wrap ap-header-row">
    <?php ap_render_brand_block( true ); ?>
    <div class="ap-header-tools">
      <div class="ap-desktop-only"><?php ap_render_inline_search_box(); ?></div>
      <?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--dark ap-desktop-only' ); ?>
      <?php ap_render_search_btn( 'ap-icon-btn ap-mobile-only' ); ?>
      <?php ap_render_drawer_btn( 'ap-icon-btn ap-mobile-only' ); ?>
    </div>
  </div>
  <div class="ap-nav-subbar">
    <div class="ap-wrap ap-header-row ap-header-row--slim">
      <?php ap_render_primary_nav( 'ap-nav--underline' ); ?>
      <div class="ap-desktop-only"><?php ap_render_utility_links( 'ap-util-links ap-util-links--dark' ); ?></div>
    </div>
  </div>
<?php endif; ?>

  <div id="ap-search-bar" class="ap-search-bar" hidden>
    <div class="ap-wrap">
      <form role="search" method="get" class="ap-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
        <label class="skip-link" for="ap-header-search"><?php echo esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?></label>
        <input id="ap-header-search" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php echo esc_attr( ap_t( __( 'Search guides, topics, and articles...', 'advantage-press' ), 'search_placeholder' ) ); ?>">
        <button type="submit"><?php echo esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?></button>
      </form>
    </div>
  </div>
</header>

<?php ap_render_offcanvas_drawer(); ?>
<?php ap_render_ad_slot( 'header' ); ?>
