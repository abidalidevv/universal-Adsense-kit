<?php
/**
 * Isolated disposable WordPress integration test for Phase 11 (v3.2.0 — Independence & Local Comparison).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase11-wordpress.php <wp-load.php>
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
if ( ! defined( 'DB_NAME' ) || 'uaskp11' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
assert( '3.2.7' === UASK_VERSION && class_exists( 'UASK_Independence_Tools' ) );

// 1. Live dependency inspection classifies independent-theme (external fixture) & full-tools (AdVantage Press) cleanly.
$dep = UASK_Independence_Tools::measure_dependencies();
assert( in_array( $dep['mode'], array( 'full-tools', 'independent-theme' ), true ) && true === $dep['has_wizard'] && true === $dep['offline_operator_ok'] && 5 === count( $dep['modes_summary'] ) );
echo "PASS P11-01 read-only dependency classification verified (mode={$dep['mode']})\n";

// 2. Local portfolio comparison flags cloned design, topic overlap & reused stock offline (zero secrets).
$a = UASK_Independence_Tools::build_site_signature( array(
    'domain' => 'alpha.test', 'niche' => 'tech', 'language' => 'en',
    'design' => array( 'design_skin' => 'dark-newsroom', 'palette' => 'slate-devtools', 'font_preset' => 'tech-mono-head' ),
    'titles' => array( 'Linux Backup Script Guide', 'Firewall Rules Basics' ),
    'media_hashes' => array( '1111111111111111', '2222222222222222' ),
) );
$b = UASK_Independence_Tools::build_site_signature( array(
    'domain' => 'beta.test', 'niche' => 'tech', 'language' => 'en',
    'design' => array( 'design_skin' => 'dark-newsroom', 'palette' => 'slate-devtools', 'font_preset' => 'tech-mono-head' ),
    'titles' => array( 'Linux Backup Script Tips', 'Firewall Rules Setup' ),
    'media_hashes' => array( '2222222222222222' ),
) );
$c = UASK_Independence_Tools::compare_local_signatures( array( $a, $b ) );
assert( 1 === count( $c['design_clones'] ) && 1 === count( $c['topic_overlaps'] ) && 1 === count( $c['stock_reuse'] ) );
assert( false === stripos( wp_json_encode( $a ), 'api_key' ) );
// Live DB signature collection + imported privacy validation.
$live_sig = UASK_Independence_Tools::collect_current_site_signature();
assert( ! empty( $live_sig['design_signature'] ) && ! empty( $live_sig['site_id'] ) );
assert( is_wp_error( UASK_Independence_Tools::sanitize_imported_signature( array( 'domain_label' => 'evil.test', 'api_key' => 'secret' ) ) ) );
assert( is_wp_error( UASK_Independence_Tools::sanitize_imported_signature( array( 'domain_label' => 'evil.test', 'email' => 'a@b.test' ) ) ) );
$clean_imp = UASK_Independence_Tools::sanitize_imported_signature( $live_sig );
assert( is_array( $clean_imp ) && $clean_imp['design_signature'] === $live_sig['design_signature'] );
// Scale test: 51, 100, 150 unique signatures + cross-batch clone detection (site #1 and site #150!).
foreach ( array( 51, 100, 150 ) as $n ) {
    $sigs = array();
    for ( $k = 1; $k <= $n; $k++ ) {
        $sigs[] = UASK_Independence_Tools::build_site_signature( array(
            'domain' => "p11-{$k}.example.test",
            'design' => array( 'design_skin' => ( 1 === $k || $n === $k ) ? 'shared-clone-skin' : 'skin-' . $k, 'palette' => 'pal-' . ( ( 1 === $k || $n === $k ) ? 'clone' : $k ) ),
            'titles' => array( "site {$k} guide", "site {$k} notes" ),
            'media_hashes' => array( str_pad( dechex( $k ), 16, 'b' ) ),
        ) );
    }
    $sigs[] = $sigs[0]; // duplicate self-comparison check
    $cmp_n = UASK_Independence_Tools::compare_local_signatures( $sigs, 25 );
    assert( $n === $cmp_n['sites_compared'] && 1 === $cmp_n['duplicates_skipped'] && (int) ( $n * ( $n - 1 ) / 2 ) === $cmp_n['pairs_checked'] );
    assert( 1 === count( $cmp_n['design_clones'] ) && false !== strpos( $cmp_n['design_clones'][0]['pair'], "p11-{$n}.example.test" ) );
}
echo "PASS P11-02 sanitized offline multi-site signature comparison (incl. 51/100/150 cross-batch & dedup) verified\n";

// 3. Stage 1=11, Stage 2=26, MU_RUNTIME_BYTES=85380, locked admin.css intact.
assert( 11 === count( UASK_Cleanup::stage1_paths() ) && 26 === count( UASK_Cleanup::stage2_paths() ) );
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 85380 === strlen( $mu ) && strlen( $mu ) < 90000 );
echo "PASS P11-03 Stage 1=11, Stage 2=26, MU=85380 & locked admin.css\n";

echo "ALL PHASE 11 WORDPRESS TESTS PASSED\n";
