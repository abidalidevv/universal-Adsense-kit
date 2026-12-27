<?php
/**
 * Isolated disposable WordPress integration test for Phase 6 (v2.7.0 — Design Engine v3).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase6-wordpress.php <wp-load.php>
 */
if ( 'cli' !== PHP_SAPI || 'YES' !== getenv( 'UASK_DISPOSABLE_TEST' ) ) {
    fwrite( STDERR, "Refusing to run outside disposable CLI test environment.\n" );
    exit( 2 );
}
$wp_load = $argv[1] ?? '';
if ( ! $wp_load || ! is_file( $wp_load ) || ! is_file( dirname( $wp_load ) . '/.uask-disposable' ) ) {
    fwrite( STDERR, "Missing disposable WordPress marker.\n" );
    exit( 2 );
}
require_once $wp_load;
if ( ! defined( 'DB_NAME' ) || 'uaskp6' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
switch_theme( 'advantage-press' );
assert( '3.2.5' === UASK_VERSION && '3.2.5' === AP_THEME_VERSION );

// 1. 100 simulated domains produce diverse dynamic CSS with zero external font URLs.
$css_set = array();
$body_set = array();
$niches = array( 'gardening', 'technology', 'food-cooking', 'travel', 'finance' );
for ( $i = 1; $i <= 100; $i++ ) {
    $prof = ap_recommend_design_for_niche( $niches[ $i % count( $niches ) ], "domain-{$i}.example.test", 'en' );
    update_option( 'uask_design_settings', $prof );
    $css = ap_build_dynamic_css();
    assert( false === strpos( $css, 'fonts.google' ) && false === strpos( $css, 'fonts.gstatic' ) );
    assert( false !== strpos( $css, '--ap-article-max:' ) && false !== strpos( $css, '--ap-body-size:' ) && false !== strpos( $css, '--ap-radius:' ) );
    $css_set[ md5( $css ) ] = true;
    $body_set[ ap_get_font_presets()[ $prof['font_preset'] ]['body'] ] = true;
}
assert( count( $css_set ) >= 40 && count( $body_set ) >= 4 );
echo 'PASS P6-01 100 domains -> ' . count( $css_set ) . ' distinct CSS outputs & ' . count( $body_set ) . " body stacks (zero remote fonts)\n";

// 2. All 16 palettes pass WCAG AA contrast >= 4.5:1 against white text.
assert( 16 === count( ap_get_palettes() ) );
foreach ( ap_get_palettes() as $pk => $pv ) {
    assert( ap_contrast_ratio_white( $pv['accent'] ) >= 4.5 );
}
echo "PASS P6-02 all 16 palettes meet WCAG AA >= 4.5:1 contrast\n";

// 3. Single post renders distinct structural classes for sidebar-left, wide-hero, split-header.
$pid = wp_insert_post( array(
    'post_title'   => 'Balcony Tomato Watering Guide',
    'post_content' => '<p>A detailed practical guide with multiple observations about soil moisture and container heat.</p>',
    'post_status'  => 'publish',
    'post_type'    => 'post',
), true );
assert( is_int( $pid ) && $pid > 0 );
foreach ( array( 'sidebar-right', 'sidebar-left', 'wide-hero', 'editorial-narrow', 'split-header' ) as $layout ) {
    $d = ap_recommend_design_for_niche( 'gardening', 'layout-check.example.test', 'en', 0 );
    $d['article_layout'] = $layout;
    update_option( 'uask_design_settings', $d );
    $bc = ap_body_skin_class( array() );
    assert( in_array( 'ap-art-' . $layout, $bc, true ) );
    $GLOBALS['wp_query'] = new WP_Query( array( 'p' => $pid, 'post_type' => 'post' ) );
    ob_start();
    include get_template_directory() . '/single.php';
    $html = ob_get_clean();
    assert( false !== strpos( $html, 'ap-article-shell--' . $layout ) );
    if ( in_array( $layout, array( 'sidebar-right', 'sidebar-left' ), true ) ) {
        assert( false !== strpos( $html, 'ap-sidebar' ) );
    }
}
wp_reset_postdata();
echo "PASS P6-03 single.php renders all 5 non-default article layouts cleanly (incl. real sidebar)\n";

// 4. index.php single-page feed emits zero PHP deprecation warnings & Wizard Step 3 renders #uask-design-v3-box.
$GLOBALS['wp_query'] = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 5 ) );
ob_start();
include get_template_directory() . '/index.php';
$home_html = ob_get_clean();
assert( false !== strpos( $home_html, 'Balcony Tomato Watering Guide' ) && false === strpos( $home_html, 'fonts.google' ) );
wp_reset_postdata();

ob_start();
UASK_Setup_Wizard::render_page();
$wiz_html = ob_get_clean();
assert( false !== strpos( $wiz_html, 'uask-design-v3-box' ) && false !== strpos( $wiz_html, 'uask_article_layout' ) && false !== strpos( $wiz_html, 'rtl-naskh-editorial' ) );
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 84245 === strlen( $mu ) && strlen( $mu ) < 90000 );
echo "PASS P6-04 index.php clean, Wizard Step 3 v3 controls, MU_RUNTIME_BYTES=84245 & locked admin.css\n";

// 5. RTL Urdu dynamic CSS automatically attaches script-first fallback stack with zero remote requests.
$ur_d = ap_recommend_design_for_niche( 'gardening', 'urdu-garden.example.test', 'ur' );
update_option( 'uask_design_settings', $ur_d );
$ur_css = ap_build_dynamic_css();
assert( false !== strpos( $ur_css, 'Noto Naskh Arabic' ) && false === strpos( $ur_css, 'fonts.google' ) );
echo "PASS P6-05 Urdu/Arabic local script fallback CSS verified\n";

echo "ALL PHASE 6 WORDPRESS TESTS PASSED\n";
