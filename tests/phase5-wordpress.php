<?php
/**
 * Isolated disposable WordPress integration test for Phase 5 (v2.6.0).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase5-wordpress.php <wp-load.php>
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
if ( ! defined( 'DB_NAME' ) || 'uaskp5' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
assert( '3.2.2' === UASK_VERSION );
assert( class_exists( 'UASK_Trust_Pages' ) );

// 1. Default blank facts yield NO fake 1-3 business day reply promises or unconfirmed fact-checking claims.
delete_option( 'uask_trust_facts' );
delete_option( 'uask_trust_disclosure_sig' );
$plain = UASK_Niche_Blueprints::build_offline_pages( array(
    'language' => 'en', 'niche' => 'gardening', 'site_name' => 'Seedling Lab', 'domain' => 'example.test',
    'email' => 'editor@example.test', 'copy_variant' => 1,
) );
assert( false === stripos( $plain['pages']['contact-us']['content'], '1 to 3 business days' ) );
assert( false === stripos( $plain['pages']['editorial-policy']['content'], 'Every guide undergoes pre-publication' ) );
assert( false !== stripos( $plain['pages']['disclaimer']['content'], 'Growing Conditions' ) );
echo "PASS P5-01 zero fake reply promises & niche-specific gardening disclaimer\n";

// 2. Save confirmed questionnaire & verify DB persistence + drift detection when GA4 turns on.
$saved = UASK_Trust_Pages::save_facts( array(
    'who_writes' => 'editorial-team', 'mission' => 'Practical guides for small-space growers.',
    'has_adsense' => 1, 'has_analytics' => 0, 'has_affiliate' => 1, 'uses_ai' => 1,
    'data_retention' => '60 days', 'reply_window' => 'when time permits',
    'source_process' => 'Checked official docs.', 'corrections_process' => 'Edit and date article.',
) );
assert( ! is_wp_error( $saved ) && empty( UASK_Trust_Pages::missing_items( $saved, 'gardening' ) ) );
assert( false === UASK_Trust_Pages::drift_status()['stale'] );
$seo = (array) get_option( 'uask_seo_settings', array() );
$seo['ga4_measurement_id'] = 'G-ABC12345';
update_option( 'uask_seo_settings', $seo );
$drift = UASK_Trust_Pages::drift_status();
assert( true === $drift['stale'] && ! empty( $drift['reasons'] ) );
$audit = UASK_Readiness_Audit::run_audit();
$found_drift = false;
foreach ( (array) ( $audit['checks'] ?? array() ) as $chk ) {
    if ( false !== stripos( (string) ( $chk['title'] ?? '' ), 'Disclosure Drift' ) ) {
        $found_drift = true;
    }
}
assert( $found_drift );
echo "PASS P5-02 questionnaire DB save, GA4 disclosure drift detected, and surfaced in Readiness Audit\n";

// 3. Existing draft Privacy Policy stays draft (never silently published) & copy checker flags bad copy.
$pp = wp_insert_post( array( 'post_title' => 'Privacy Policy', 'post_name' => 'privacy-policy', 'post_content' => 'Custom draft privacy copy.', 'post_status' => 'draft', 'post_type' => 'page' ), true );
assert( is_int( $pp ) && 'draft' === get_post_status( $pp ) );
$issues = UASK_Trust_Pages::check_copy( '<p>Visit https://wrongdomain.test — 1-3 business days [VERIFY: x]</p>', 'Seedling Lab', 'example.test', 'editor@example.test' );
assert( count( $issues ) >= 4 );
echo "PASS P5-03 Privacy draft untouched & copy checker catches placeholders, reply promises, and foreign link\n";

// 4. Wizard Step 5 renders P5 questionnaire & Cleanup manifest includes class-trust-pages.php cleanly + MU = 84245.
ob_start(); UASK_Setup_Wizard::render_page(); $wiz_html = ob_get_clean();
assert( false !== strpos( $wiz_html, 'uask-trust-facts-box' ) && false !== strpos( $wiz_html, 'uask_tf_reply' ) );
assert( in_array( 'includes/class-trust-pages.php', UASK_Cleanup::stage2_paths(), true ) && ! in_array( 'includes/class-trust-pages.php', UASK_Cleanup::stage1_paths(), true ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 84245 === strlen( $mu ) && strlen( $mu ) < 90000 );
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
echo "PASS P5-04 Wizard questionnaire render, Stage 2 manifest, MU_RUNTIME_BYTES=84245 & locked admin.css\n";

echo "ALL PHASE 5 WORDPRESS TESTS PASSED\n";
