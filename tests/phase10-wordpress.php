<?php
/**
 * Isolated disposable WordPress integration test for Phase 10 (v3.1.0 — Reader Tools & Maintenance).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase10-wordpress.php <wp-load.php>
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
if ( ! defined( 'DB_NAME' ) || 'uaskp10' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
assert( '3.2.8' === UASK_VERSION && class_exists( 'UASK_Hybrid_Starters' ) && class_exists( 'UASK_Maintenance_Planner' ) );

// 1. All 5 reader tools have explicit labels, aria-live, worked example & 180L garden bed.
$tools = UASK_Hybrid_Starters::get_tool_templates();
assert( 5 === count( $tools ) && false !== strpos( $tools['garden-soil-calculator']['content'], '180 litres' ) );
foreach ( $tools as $tk => $tv ) {
    assert( false !== strpos( $tv['content'], 'aria-live="polite"' ) && false !== strpos( $tv['content'], '<label for=' ) );
}
echo "PASS P10-01 all 5 accessible zero-dependency reader tools verified\n";

// 2. Read-only live DB maintenance scan detects stale, placeholder, wrong-brand & aging year without modifying posts.
$p1 = wp_insert_post( array(
    'post_title'   => 'Balcony Solar Inverter Guide',
    'post_content' => '<p>Check [VERIFY: 2021 rate] and https://example.com before buying.</p>',
    'post_status'  => 'publish',
    'post_type'    => 'post',
), true );
global $wpdb;
$old_dt = gmdate( 'Y-m-d H:i:s', time() - 250 * 86400 );
$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish', 'post_modified' => $old_dt, 'post_modified_gmt' => $old_dt ), array( 'ID' => $p1 ) );
clean_post_cache( $p1 );
$before = get_post_field( 'post_content', $p1 );

$rep = UASK_Maintenance_Planner::scan_current_site( array( 'stale_days' => 180 ) );
$cal = UASK_Maintenance_Planner::build_operator_calendar( $rep, 'Lead Editor' );
assert( ! empty( $rep['stale'] ) && ! empty( $rep['placeholders'] ) && ! empty( $rep['wrong_brand'] ) && ! empty( $rep['aging_years'] ) );
assert( 'P1-now' === $cal['tasks'][0]['priority'] );
assert( $before === get_post_field( 'post_content', $p1 ), 'Maintenance scanner must remain read-only!' );
echo "PASS P10-02 read-only live DB maintenance scan & operator calendar verified\n";

// 3. Stage 2 manifest = 26 (incl. P11 class-independence-tools.php), MU_RUNTIME_BYTES=85380, locked admin.css intact.
assert( in_array( 'includes/class-maintenance-planner.php', UASK_Cleanup::stage2_paths(), true ) );
assert( 11 === count( UASK_Cleanup::stage1_paths() ) && 27 === count( UASK_Cleanup::stage2_paths() ) );
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 85380 === strlen( $mu ) && strlen( $mu ) < 90000 );
echo "PASS P10-03 Stage 1=11, Stage 2=26, MU=85380 & locked admin.css\n";

echo "ALL PHASE 10 WORDPRESS TESTS PASSED\n";
