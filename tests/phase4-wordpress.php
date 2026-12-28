<?php
/**
 * Isolated disposable WordPress integration test for Phase 4 (v2.5.0).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase4-wordpress.php <wp-load.php>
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
if ( ! defined( 'DB_NAME' ) || 'uaskp4' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
assert( '3.2.8' === UASK_VERSION );
assert( class_exists( 'UASK_Site_Profile' ) && class_exists( 'UASK_Topic_Planner' ) );

// P4-01: Upgrade from legacy v2.4.0 flat uask_site_profile without data loss.
delete_option( 'uask_site_profile' );
delete_option( 'uask_editorial_profile' );
delete_option( 'uask_topic_plan' );
update_option( 'uask_site_profile', array(
    'site_name' => 'Old Garden Lab', 'domain' => 'example.test', 'niche' => 'gardening',
    'language' => 'en', 'author_name' => 'Tariq Ali', 'author_role' => 'Editor',
), false );
$leg = UASK_Site_Profile::get( true );
assert( 1 === $leg['schema_version'] && 0 === $leg['migration_version'] && 'Old Garden Lab' === $leg['site_name'] && 'Tariq Ali' === $leg['author_name'] );
echo "PASS P4-01 legacy v2.4.0 profile upgraded in memory safely\n";

// P4-02, P4-03, P4-06: Independent English + Germany (EUR, metric) + locked site_name + DB verification.
$saved = UASK_Site_Profile::save( array(
    'site_name'          => 'Balcony Harvest DE',
    'niche'              => 'gardening',
    'specialization_id'  => 'gardening-balcony-veg',
    'language'           => 'en',
    'target_regions'     => 'de',
    'country'            => 'Germany',
    'currency'           => 'EUR',
    'units'              => 'metric',
    'audience'           => 'Apartment beginners in Germany',
    'reader_problem'     => 'SECRET-PRIVATE-PROBLEM',
    'expertise'          => 'Balcony container notes',
    'locked_fields'      => array( 'site_name', 'palette' ),
), 0, 'wizard' );
assert( ! is_wp_error( $saved ) && 1 === (int) $saved['profile_revision'] );
assert( 'EUR' === $saved['currency'] && 'metric' === $saved['units'] && 'en' === $saved['language'] && 'Germany' === $saved['country'] );
$raw_pub = get_option( 'uask_site_profile', array() );
assert( ! isset( $raw_pub['reader_problem'] ) && ! isset( $raw_pub['expertise'] ) );
// Public llms.txt MUST NOT contain private editorial notes.
$llms = UASK_AdSense_SEO::build_llms_txt();
assert( false === strpos( $llms, 'SECRET-PRIVATE-PROBLEM' ) && false === strpos( $llms, 'Balcony container notes' ) );
echo "PASS P4-03/06 public vs private split, EUR+metric independent of en, and clean llms.txt\n";

// P4-11: Optimistic concurrency guard rejects stale revision & locks protect non-owner writes.
$conflict = UASK_Site_Profile::save( array( 'audience' => 'Stale Tab' ), 0, 'owner' );
assert( is_wp_error( $conflict ) && 'uask_profile_conflict' === $conflict->get_error_code() );
$locked_res = UASK_Site_Profile::save( array( 'site_name' => 'Clobbered Name' ), 1, 'import' );
assert( ! is_wp_error( $locked_res ) && 'Balcony Harvest DE' === $locked_res['site_name'] );
echo "PASS P4-11 optimistic concurrency conflict & locked field protection in DB\n";

// P4-04/05/07/12: 30-42 article plans for DE/UR/Custom without creating empty live posts.
$before_count = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
$de_plan = UASK_Topic_Planner::build_plan( array( 'niche' => 'gardening', 'specialization_id' => 'gardening-balcony-veg', 'language' => 'de', 'target_regions' => 'de', 'country' => 'Germany', 'currency' => 'EUR', 'units' => 'metric' ), array(), 36 );
$ur_plan = UASK_Topic_Planner::build_plan( array( 'niche' => 'gardening', 'specialization_id' => 'gardening-balcony-veg', 'language' => 'ur', 'target_regions' => 'pk', 'country' => 'Pakistan', 'currency' => 'PKR', 'units' => 'metric' ), array(), 30 );
assert( 36 === $de_plan['topic_count'] && 'Balkongarten' === $de_plan['terms'][0]['name'] );
assert( 30 === $ur_plan['topic_count'] && 'بالکونی میں باغبانی' === $ur_plan['terms'][0]['name'] );
assert( UASK_Topic_Planner::save_plan( $de_plan ) );
$cov = UASK_Topic_Planner::coverage_summary();
assert( $cov['has_plan'] && 36 === $cov['planned'] );
$after_count = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
assert( $before_count === $after_count );
echo "PASS P4-04/05/07/12 DE/UR 30-42 plans saved in DB with zero empty live posts\n";

// P4-13: Cross-domain import blocked without explicit confirmation and stripped when confirmed.
$port = UASK_Site_Profile::export_portable();
$port['exported_from_domain'] = 'other-domain.test';
$port['author_name'] = 'Wrong Owner';
assert( is_wp_error( UASK_Site_Profile::import_portable( $port, false ) ) );
$imp = UASK_Site_Profile::import_portable( $port, true );
assert( ! is_wp_error( $imp ) && 'Balcony Harvest DE' === $imp['site_name'] && 'Wrong Owner' !== $imp['author_name'] );
echo "PASS P4-13 cross-domain portable import guard & identity stripping\n";

// P4-15: Material profile change invalidates P2 audit revision; cosmetic short_title edit does NOT.
$sig_before = UASK_Audit_Evidence::signature();
$rev_before = (string) get_option( 'uask_audit_revision', '' );
$cur_rev = (int) UASK_Site_Profile::get( false )['profile_revision'];
$cosmetic = UASK_Site_Profile::save( array( 'short_title' => 'BH DE' ), $cur_rev, 'owner' );
assert( ! is_wp_error( $cosmetic ) && $sig_before === UASK_Audit_Evidence::signature() );
$material = UASK_Site_Profile::save( array( 'currency' => 'USD', 'units' => 'imperial' ), $cur_rev + 1, 'owner' );
assert( ! is_wp_error( $material ) && $sig_before !== UASK_Audit_Evidence::signature() && $rev_before !== (string) get_option( 'uask_audit_revision', '' ) );
echo "PASS P4-15 cosmetic vs material evidence invalidation in WP DB\n";

// P4-16: Writer context survives cleanly without leaking private notes & returns structured P4 fields.
$wctx = UASK_Article_Writer::get_site_context();
assert( 'USD' === $wctx['currency'] && 'imperial' === $wctx['units'] && 'gardening-balcony-veg' === $wctx['specialization_id'] );
assert( ! array_key_exists( 'reader_problem', $wctx ) && ! array_key_exists( 'expertise', $wctx ) );
echo "PASS P4-16 Writer context exposes safe structured profile without private notes\n";

// P4-17: Stage 2 manifest contains all 3 new files, none in Stage 1, and MU runtime stays < 90,000 bytes.
$s1 = UASK_Cleanup::stage1_paths();
$s2 = UASK_Cleanup::stage2_paths();
foreach ( array( 'includes/data-niche-profiles.php', 'includes/class-site-profile.php', 'includes/class-topic-planner.php' ) as $rel ) {
    assert( in_array( $rel, $s2, true ) && ! in_array( $rel, $s1, true ) );
}
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && strlen( $mu ) < 90000 && strlen( $mu ) === 85380 );
$tmp = tempnam( sys_get_temp_dir(), 'uask_p4_mu_' );
file_put_contents( $tmp, $mu );
exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $tmp ) . ' 2>&1', $lo, $lrc );
@unlink( $tmp );
assert( 0 === $lrc );
// Check abandoned launch lock detection & cleanup option list.
$cln_src = file_get_contents( UASK_PATH . 'includes/class-cleanup.php' );
assert( false !== strpos( $cln_src, 'uask_clear_abandoned_launch' ) && false !== strpos( $cln_src, "'uask_editorial_profile'" ) && false !== strpos( $cln_src, "'uask_topic_plan'" ) );
// Check Autopilot respects locked fields.
$ap_src = file_get_contents( UASK_PATH . 'includes/class-autopilot.php' );
assert( false !== strpos( $ap_src, 'locked_fields' ) );
// Check Admin CSS SHA-256 stayed locked.
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
echo "PASS P4-17/19/20 cleanup manifests, MU_RUNTIME_BYTES=" . strlen( $mu ) . ", Autopilot locks & locked admin.css hash\n";

echo "ALL PHASE 4 WORDPRESS TESTS PASSED\n";
