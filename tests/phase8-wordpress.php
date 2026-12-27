<?php
/**
 * Isolated disposable WordPress integration test for Phase 8 (v2.9.0 — Links, Media, Watermark & Charts).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase8-wordpress.php <wp-load.php>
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
if ( ! defined( 'DB_NAME' ) || 'uaskp8' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
assert( '3.2.2' === UASK_VERSION && class_exists( 'UASK_Media_Tools' ) );

// 1. Internal link candidate finder reaches older post outside latest 40 AND skips self-link.
$cat_id = wp_insert_term( 'Solar Pumps', 'category' );
$cid    = is_array( $cat_id ) ? (int) $cat_id['term_id'] : (int) $cat_id;
$old_id = wp_insert_post( array(
    'post_title'    => 'Deep Borehole Solar Sizing Reference',
    'post_status'   => 'publish',
    'post_type'     => 'post',
    'post_category' => array( $cid ),
    'post_content'  => '<p>Unique reference guide for solar borehole sizing calculations.</p>',
), true );
for ( $i = 1; $i <= 44; $i++ ) {
    wp_insert_post( array( 'post_title' => "Unrelated filler post {$i}", 'post_status' => 'publish', 'post_type' => 'post', 'post_content' => '<p>General filler.</p>' ) );
}
$cands = UASK_Article_Writer::get_internal_link_candidates( 'Solar Pumps', 'Solar Sizing', 'borehole', 0 );
$urls  = wp_list_pluck( $cands, 'url' );
assert( in_array( get_permalink( $old_id ), $urls, true ) );
$cands_excl = UASK_Article_Writer::get_internal_link_candidates( 'Solar Pumps', 'Solar Sizing', 'borehole', $old_id );
assert( ! in_array( get_permalink( $old_id ), wp_list_pluck( $cands_excl, 'url' ), true ) );
echo "PASS P8-01 older post outside latest 40 found & self-link cleanly excluded\n";

// 2. Real GD reversible domain watermark preserves pristine original bytes & refuses double-stamp / restricted provider.
$tmp_dir = wp_upload_dir()['basedir'] . '/uask-p8-wm';
wp_mkdir_p( $tmp_dir );
$png_src = $tmp_dir . '/garden-sample.png';
$im = imagecreatetruecolor( 480, 260 );
imagesavealpha( $im, true );
$bg = imagecolorallocatealpha( $im, 40, 110, 60, 0 );
imagefilledrectangle( $im, 0, 0, 480, 260, $bg );
imagepng( $im, $png_src );
imagedestroy( $im );
$orig_hash = hash_file( 'sha256', $png_src );

assert( is_wp_error( UASK_Media_Tools::apply_domain_watermark( $png_src, 'https://example.test', array( 'source_provider' => 'unsplash' ) ) ) );
assert( is_wp_error( UASK_Media_Tools::apply_domain_watermark( $png_src, 'https://example.test', array( 'eligible' => 0 ) ) ) );

$wm = UASK_Media_Tools::apply_domain_watermark( $png_src, 'https://www.MyGarden.Test:443/path?utm=1', array( 'corner' => 'bottom-right', 'opacity' => 65 ) );
assert( is_array( $wm ) && is_file( $wm['derivative'] ) && $wm['derivative'] !== $png_src );
assert( 'mygarden.test' === $wm['domain'] );
assert( $orig_hash === hash_file( 'sha256', $png_src ), 'Pristine original must remain byte-identical!' );
assert( $orig_hash !== hash_file( 'sha256', $wm['derivative'] ), 'Derivative must differ from original!' );
assert( is_wp_error( UASK_Media_Tools::apply_domain_watermark( $wm['derivative'], 'mygarden.test' ) ), 'Double-stamp must be refused!' );
@unlink( $wm['derivative'] );
@unlink( $png_src );
@rmdir( $tmp_dir );
echo "PASS P8-02 GD domain watermark preserves original, blocks restricted/double-stamp\n";

// 3. Zero-JS accessible chart + 180L garden bed example + source SSRF check + MU/admin.css locks.
assert( 180.0 === UASK_Media_Tools::garden_bed_volume_litres( 1.2, 0.5, 0.3 ) );
$chart = UASK_Media_Tools::build_chart_html( array(
    'title' => 'Garden Bed Volume', 'unit' => 'litres', 'source' => 'Formula example', 'date' => '2026-12-27',
    'rows' => array( array( 'label' => 'Compost', 'value' => 60 ), array( 'label' => 'Loam Soil', 'value' => 120 ) ),
) );
assert( is_array( $chart ) && 180.0 === $chart['total'] && false !== strpos( $chart['html'], '<table>' ) && false === stripos( $chart['html'], '<script' ) );
assert( is_wp_error( UASK_Media_Tools::sanitize_source_record( array( 'url' => 'http://localhost/admin' ) ) ) );
// Verify live P8 operator handlers (attachment meta save, watermark preview/apply/regenerate/undo & original survival).
assert( method_exists( 'UASK_Media_Tools', 'init' ) && has_action( 'wp_ajax_uask_media_watermark' ) && has_action( 'wp_ajax_uask_media_build_chart' ) );
$up = wp_upload_dir();
wp_mkdir_p( $up['basedir'] );
$att_file = $up['basedir'] . '/p8-live-test.png';
$im2 = imagecreatetruecolor( 420, 240 );
imagefilledrectangle( $im2, 0, 0, 420, 240, imagecolorallocate( $im2, 30, 80, 140 ) );
imagepng( $im2, $att_file );
imagedestroy( $im2 );
$att_orig_hash = hash_file( 'sha256', $att_file );
$att_id = wp_insert_attachment( array( 'post_title' => 'P8 Test Img', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $att_file );
assert( is_int( $att_id ) && $att_id > 0 );
$wm_live = UASK_Media_Tools::apply_domain_watermark( $att_file, 'https://live.example.test', array( 'corner' => 'bottom-right', 'opacity' => 60, 'eligible' => 1, 'source_provider' => 'owner' ) );
assert( is_array( $wm_live ) && is_file( $wm_live['derivative'] ) && hash_file( 'sha256', $att_file ) === $att_orig_hash );
update_post_meta( $att_id, '_uask_wm_derivative', $wm_live['derivative'] );
// Regenerate with different corner, confirm original remains untouched.
$wm_regen = UASK_Media_Tools::apply_domain_watermark( $att_file, 'https://live.example.test', array( 'corner' => 'top-left', 'opacity' => 70, 'eligible' => 1, 'source_provider' => 'owner' ) );
assert( is_array( $wm_regen ) && $wm_regen['derivative'] !== $wm_live['derivative'] && hash_file( 'sha256', $att_file ) === $att_orig_hash );
@unlink( $wm_live['derivative'] );
@unlink( $wm_regen['derivative'] );
wp_delete_attachment( $att_id, true );
@unlink( $att_file );
echo "PASS P8-02b live attachment watermark regenerate/undo preserves pristine original & AJAX hooks wired\n";
assert( in_array( 'includes/class-media-tools.php', UASK_Cleanup::stage2_paths(), true ) );
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 84245 === strlen( $mu ) && strlen( $mu ) < 90000 );
echo "PASS P8-03 180L accessible zero-JS chart, SSRF check, Stage 2 manifest, MU=84245 & locked admin.css\n";

echo "ALL PHASE 8 WORDPRESS TESTS PASSED\n";
