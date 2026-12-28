<?php
/**
 * Isolated disposable WordPress integration test for Phase 7 (v2.8.0 — AI Safeguards & Recovery).
 * Usage: UASK_DISPOSABLE_TEST=YES php -d zend.assertions=1 -d assert.exception=1 tests/phase7-wordpress.php <wp-load.php>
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
if ( ! defined( 'DB_NAME' ) || 'uaskp7' !== DB_NAME || 'lab_' !== $table_prefix ) {
    fwrite( STDERR, "Unexpected DB target; aborting.\n" );
    exit( 2 );
}
wp_set_current_user( 1 );
assert( '3.2.8' === UASK_VERSION && array() === array_filter( UASK_AI_Writer::default_api_keys() ) );

// 1. Semantic/polarity/negation/unit/link guards inside real WP runtime.
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>Cost 25 <a href="https://example.test/">Source</a></p>', '<p>Cost 75</p>' ) ) );
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>Emissions decreased by 25%.</p>', '<p>Emissions increased by 25%.</p>' ) ) );
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>Not recommended for wet basements.</p>', '<p>Recommended for wet basements.</p>' ) ) );
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>Labor excluded after year 1.</p>', '<p>Labor included after year 1.</p>' ) ) );
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>Keep at 26 °C for 10 hours.</p>', '<p>Keep at 26 °F for 10 hours.</p>' ) ) );
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>Draws 1.4 kW steady.</p>', '<p>Draws 1.4 W steady.</p>' ) ) );
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>بجلی کا بل ۲۵% کم ہوا۔</p>', '<p>بجلی کا بل ۲۵% زیادہ ہوا۔</p>' ) ) );
assert( is_string( UASK_AI_Writer::guard_rewrite(
    '<p>Our 1.4 kW unit decreased usage by 25% at 26 °C. Labor excluded after year 1.</p>',
    '<p>During testing, this 1.4 kW unit decreased power usage by 25% at 26 °C. Note: labor stays excluded after year 1.</p>'
) ) );
echo "PASS P7-01 price/link, polarity, negation, exclusion, unit-swap & Urdu guards inside WP\n";

// 2. Cross-section numeric contradiction detector.
$c = UASK_AI_Writer::find_numeric_contradictions( 'The battery warranty runs 5 years. Summary states warranty lasts 2 years.' );
assert( ! empty( $c ) && false !== stripos( $c[0], 'warranty' ) );
assert( empty( UASK_AI_Writer::find_numeric_contradictions( 'Warranty covers 5 years. Parts warranty is also 5 years.' ) ) );
echo "PASS P7-02 cross-section numeric contradiction detection verified\n";

// 3. API settings screen renders neutral quota labels & zero leaked hardcoded keys.
require_once ABSPATH . 'wp-admin/includes/template.php';
ob_start();
UASK_AI_Settings::render_page();
$set_html = ob_get_clean();
assert( false === strpos( $set_html, '1M tokens/day' ) && false === strpos( $set_html, '1M/day' ) && false === strpos( $set_html, '50 req/day' ) );
assert( false !== strpos( $set_html, 'never written to browser storage' ) );
assert( '6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2' === hash_file( 'sha256', UASK_PATH . 'assets/admin.css' ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu ) && 85380 === strlen( $mu ) && strlen( $mu ) < 90000 );
echo "PASS P7-03 neutral AI settings screen, MU_RUNTIME_BYTES=85380 & locked admin.css\n";

// 4. Writer & Scanner screens render cleanly with empty default keys.
ob_start(); UASK_Article_Writer::render_page(); $aw_html = ob_get_clean();
ob_start(); UASK_AI_Scanner::render_page(); $sc_html = ob_get_clean();
assert( strlen( $aw_html ) > 1000 && strlen( $sc_html ) > 1000 );
echo 'PASS P7-04 Writer (' . strlen( $aw_html ) . 'B) & Scanner (' . strlen( $sc_html ) . "B) render cleanly\n";

echo "ALL PHASE 7 WORDPRESS TESTS PASSED\n";
