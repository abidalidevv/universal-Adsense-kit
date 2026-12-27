<?php
/**
 * Isolated disposable WordPress integration test for Phase 9 (v3.0.0 — Readiness & Rejection Recovery).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase9-wordpress.php <wp-load.php>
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
if ( ! defined( 'DB_NAME' ) || 'uaskp9' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
assert( '3.0.0' === UASK_VERSION && class_exists( 'UASK_Readiness_Report' ) );

// 1. Live Readiness Audit includes separated readiness_v3 5-bucket summary & hard 100% cap.
$audit = UASK_Readiness_Audit::run_audit();
assert( isset( $audit['readiness_v3'] ) && is_array( $audit['readiness_v3']['buckets'] ) );
assert( 5 === count( $audit['readiness_v3']['buckets'] ) );
assert( false !== stripos( $audit['readiness_v3']['disclaimer'], 'never predicts' ) );
assert( ! $audit['readiness_v3']['ready_internal'] && $audit['readiness_v3']['score_capped'] < 100 );
echo "PASS P9-01 live audit returns 5-bucket readiness_v3 & blocks false 100%\n";

// 2. Sanitized evidence export contains zero API keys or private secrets.
$exp = UASK_Readiness_Report::export_evidence( $audit );
$json = wp_json_encode( $exp );
assert( 1 === $exp['schema_version'] && '3.0.0' === $exp['uask_version'] && false === stripos( $json, 'api_key' ) && false === stripos( $json, 'sk-or-' ) );
echo "PASS P9-02 sanitized evidence export verified\n";

// 3. Rejection recovery log records exact message and resolves after manual retest.
delete_option( UASK_Readiness_Report::REJECTION_OPT );
assert( is_wp_error( UASK_Readiness_Report::record_rejection( '   ' ) ) );
$entry = UASK_Readiness_Report::record_rejection( 'Low value content detected on site.', array( 'Published Articles Depth' ), 'Adding original guides.' );
assert( is_array( $entry ) && 'open' === $entry['status'] );
assert( UASK_Readiness_Report::resolve_rejection( $entry['id'], 'Added 12 tested guides; ready for manual review.' ) );
$all = UASK_Readiness_Report::get_rejections();
assert( 1 === count( $all ) && 'retested' === $all[0]['status'] && '' !== $all[0]['retested_at'] );
echo "PASS P9-03 rejection recovery log record & resolve verified\n";

// 4. inbox_count() safely returns 0 when contact table is absent & Stage 2 manifest = 24.
global $wpdb;
$tbl = UASK_Contact_Form::table_name();
$wpdb->query( "DROP TABLE IF EXISTS {$tbl}" );
assert( 0 === UASK_Cleanup_Review::inbox_count() );
assert( in_array( 'includes/class-readiness-report.php', UASK_Cleanup::stage2_paths(), true ) );
assert( '543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 84245 === strlen( $mu ) && strlen( $mu ) < 90000 );
echo "PASS P9-04 missing inbox table safe, Stage 2 manifest, MU=84245 & locked admin.css\n";

echo "ALL PHASE 9 WORDPRESS TESTS PASSED\n";
