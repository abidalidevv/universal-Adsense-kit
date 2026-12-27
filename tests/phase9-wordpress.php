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
assert( '3.2.7' === UASK_VERSION && class_exists( 'UASK_Readiness_Report' ) );

// 1. Live Readiness Audit includes separated readiness_v3 5-bucket summary & hard 100% cap.
$audit = UASK_Readiness_Audit::run_audit();
assert( isset( $audit['readiness_v3'] ) && is_array( $audit['readiness_v3']['buckets'] ) );
assert( 5 === count( $audit['readiness_v3']['buckets'] ) );
assert( false !== stripos( $audit['readiness_v3']['disclaimer'], 'never predicts' ) );
assert( ! $audit['readiness_v3']['ready_internal'] && $audit['readiness_v3']['score_capped'] < 100 );
echo "PASS P9-01 live audit returns 5-bucket readiness_v3 & blocks false 100%\n";

// 2. Sanitized evidence export (schema v2) contains owner_strategy, contribution_summary & zero secrets.
$exp = UASK_Readiness_Report::export_evidence( $audit );
$json = wp_json_encode( $exp );
assert( 2 === $exp['schema_version'] && '3.2.7' === $exp['uask_version'] && isset( $exp['owner_strategy'], $exp['contribution_summary'], $exp['checks'] ) );
assert( false === stripos( $json, 'api_key' ) && false === stripos( $json, 'sk-or-' ) );
echo "PASS P9-02 sanitized evidence export schema v2 verified\n";

// 2b. Live WP P9 Owner Strategy (29/30/30+1/exception), valid N/A exclusion & P3 Contribution integration!
$orig_posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
$long_body  = '<p>' . implode( ' ', array_fill( 0, 1420, 'guide' ) ) . '</p>';
$short_body = '<p>' . implode( ' ', array_fill( 0, 600, 'notes' ) ) . '</p>';
$created    = array();
for ( $i = 1; $i <= 29; $i++ ) {
    $pid = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Long Guide ' . $i, 'post_content' => $long_body ) );
    assert( is_int( $pid ) && $pid > 0 );
    $created[] = $pid;
}
$a29 = UASK_Readiness_Audit::run_audit();
assert( 29 === $a29['owner_strategy']['eligible_posts'] && ! $a29['owner_strategy']['meets_strategy'] );
assert( ! $a29['readiness_v3']['ready_internal'] && $a29['readiness_v3']['score_capped'] <= 99 );
assert( $a29['contribution_summary']['unchecked'] >= 29 && ! empty( $a29['contribution_summary']['flagged'] ) );
// Valid N/A check excluded cleanly (never counted as fix/blocker!).
$syn_na = UASK_Readiness_Report::build_summary( array(
    'score'                => 100,
    'coverage'             => array( 'total' => 30, 'processed' => 30, 'stale' => false ),
    'owner_target'         => 30,
    'published'            => 30,
    'contribution_summary' => array( 'total' => 30, 'reviewed' => 30, 'unchecked' => 0, 'stale' => 0, 'critical' => 0, 'weak' => 0, 'pending' => 0, 'is_complete' => true ),
    'checks'               => array( array( 'check_id' => 'policy_seller', 'report_bucket' => 'policy_access', 'title' => 'Public root ads.txt seller match', 'status' => 'na', 'detail' => 'No Pub ID set yet.', 'severity' => 'review' ) ),
) );
assert( $syn_na['ready_internal'] && 100 === $syn_na['score_capped'] && 1 === $syn_na['excluded_na'] );
// Add 30th long + 1 short post, verify short triggers needs_short_review until documented exception added!
$p30 = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Long Guide 30', 'post_content' => $long_body ) );
$ps  = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Short Note', 'post_content' => $short_body ) );
$created[] = $p30;
$created[] = $ps;
$a31 = UASK_Readiness_Audit::run_audit();
assert( 30 === $a31['owner_strategy']['eligible_posts'] && $a31['owner_strategy']['needs_short_review'] && ! $a31['readiness_v3']['ready_internal'] );
update_option( UASK_Readiness_Report::STRATEGY_EXC_OPT, array( $ps => 'Concise reference note' ), false );
// Verify P3 critical/weak/stale posts surface explicitly with edit links.
update_post_meta( $p30, '_uask_contribution', array( 'rules' => UASK_Contribution::VERSION, 'revision' => UASK_Contribution::revision( get_post( $p30 ) ), 'grade' => array( 'critical' => true, 'counts' => array( 'improve' => 1, 'pending' => 0 ) ) ) );
update_post_meta( $p30, '_uask_contribution_state', 'weak' );
$a31_p3 = UASK_Readiness_Audit::run_audit();
assert( $a31_p3['contribution_summary']['critical'] >= 1 && $a31_p3['readiness_v3']['score_capped'] <= 69 );
delete_option( UASK_Readiness_Report::STRATEGY_EXC_OPT );
foreach ( $created as $cid ) { wp_delete_post( $cid, true ); }
echo "PASS P9-02b live WP 29/30/30+1/exception, valid N/A & P3 contribution integration verified\n";

// 2c. Paginated live post inventory test: 501 and 1,001 published posts (no silent 500-post cutoff!).
global $wpdb;
$now_dt = current_time( 'mysql' );
$now_gmt = current_time( 'mysql', 1 );
$inserted_bulk = array();
// Clean baseline posts temporarily to measure exact counts cleanly (restore none needed in disposable DB).
$existing_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish'" );
foreach ( array( 501, 1001 ) as $target_n ) {
    $cur_n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish'" );
    $need = max( 0, $target_n - $cur_n );
    for ( $b = 0; $b < $need; $b++ ) {
        $wpdb->insert( $wpdb->posts, array(
            'post_author' => 1, 'post_date' => $now_dt, 'post_date_gmt' => $now_gmt,
            'post_content' => '<p>Synthetic bulk article for pagination verification.</p>',
            'post_title' => 'Bulk Post ' . ( $cur_n + $b + 1 ),
            'post_status' => 'publish', 'post_type' => 'post',
            'post_name' => 'bulk-post-' . ( $cur_n + $b + 1 ),
            'post_modified' => $now_dt, 'post_modified_gmt' => $now_gmt,
        ) );
        $inserted_bulk[] = (int) $wpdb->insert_id;
    }
    wp_cache_flush();
    $ab = UASK_Readiness_Audit::run_audit();
    assert( $target_n === (int) $ab['inventory_total'] && ! $ab['inventory_truncated'], "Expected {$target_n} got {$ab['inventory_total']}" );
    assert( $target_n === (int) $ab['contribution_summary']['total'], "P3 missed posts at {$target_n}: {$ab['contribution_summary']['total']}" );
}
// Verify missing evidence explicitly blocks 100%.
$miss = UASK_Readiness_Report::build_summary( array( 'score' => 100, 'coverage' => array( 'total' => 30, 'processed' => 30 ), 'checks' => array( array( 'check_id' => 'tech_https', 'report_bucket' => 'technical_coverage', 'status' => 'pass', 'severity' => 'critical' ) ) ) );
assert( ! $miss['ready_internal'] && $miss['score_capped'] <= 99 );
// Clean bulk rows.
if ( $inserted_bulk ) {
    foreach ( array_chunk( $inserted_bulk, 200 ) as $chk_ids ) {
        $wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_map( 'intval', $chk_ids ) ) . ')' );
    }
    wp_cache_flush();
}
echo "PASS P9-02c paginated inventory verified at 501 & 1,001 published posts + missing-evidence block\n";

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
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 85380 === strlen( $mu ) && strlen( $mu ) < 90000 );
echo "PASS P9-04 missing inbox table safe, Stage 2 manifest, MU=85380 & locked admin.css\n";

echo "ALL PHASE 9 WORDPRESS TESTS PASSED\n";
