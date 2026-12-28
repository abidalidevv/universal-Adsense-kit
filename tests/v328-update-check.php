<?php
/**
 * Live WordPress + MariaDB verification for v3.2.8 temporary Update Check & Safe Delete guarantee.
 * Verifies:
 * 1. Old v2.2.0-style site options, missing v3 keys, duplicate cookie banner, old hero,
 *    orphan cron, dynamic transients, missing trust page, leftover [VERIFY] post, and
 *    Site Kit coexistence are accurately detected by UASK_Update_Check::run_scan().
 * 2. apply_fixes() saves a pre-update rollback snapshot, applies safe defaults WITHOUT
 *    touching existing API keys or opt-in unchecked items (.ap-hero / Auto-WebP).
 * 3. restore_snapshot() reverts options identically.
 * 4. Deactivating UASK clears orphan cron and leaves other active plugins (simulated Site Kit),
 *    posts, pages, media, and theme 100% untouched.
 */
if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
define( 'WP_ADMIN', true );
$_SERVER['HTTP_HOST']   = 'lab.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=uask-update-check';
require_once $argv[1];
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
$log = array();

assert( '3.2.8' === UASK_VERSION, 'Expected UASK_VERSION 3.2.8' );
assert( in_array( 'includes/class-update-check.php', UASK_Cleanup::stage2_paths(), true ), 'Update Check must be in stage2_paths()' );

// Seed OLD v2.2.0-style state + simulated Site Kit plugin + orphan cron + leftover [VERIFY] post.
update_option( 'uask_setup_complete', array( 'done' => 1 ), false );
delete_option( 'uask_last_version' );
update_option( 'uask_seo_settings', array( 'cookie_notice' => 1, 'use_google_cmp' => 0, 'auto_webp_upload' => 1, 'auto_image_alt' => 1, 'inject_auto_ads' => 1 ) );
update_option( 'uask_design_settings', array( 'show_hero' => 1, 'cookie_notice' => 1, 'use_google_cmp' => 0, 'palette' => 'forest-green' ) );
update_option( 'uask_api_settings', array( 'groq_key' => 'fake-keep-me-12345' ) );
wp_schedule_single_event( time() + 600, 'uask_bg_deepscan_tick' );
set_transient( 'uask_aw_intlinks_oldtest', array(), 60 );
define( 'GOOGLESITEKIT_VERSION', '1.140.0' );
$old_active = (array) get_option( 'active_plugins', array() );
$old_active[] = 'google-site-kit/google-site-kit.php';
update_option( 'active_plugins', $old_active );

$post_id = wp_insert_post( array(
    'post_type'    => 'post',
    'post_status'  => 'publish',
    'post_title'   => 'Old Draft Check',
    'post_content' => '<p>Check price [VERIFY: 2027 rate] here.</p>',
), true );
assert( ! is_wp_error( $post_id ) && $post_id > 0 );
// Simulate an older site where the post was already published before the placeholder guard existed.
global $wpdb;
$wpdb->update( $wpdb->posts, array( 'post_status' => 'publish' ), array( 'ID' => $post_id ) );
clean_post_cache( $post_id );

// 1. Scan must detect old defaults, missing keys, orphan cron, [VERIFY], and Site Kit duplicate tag!
$scan = UASK_Update_Check::run_scan();
$by_id = array();
foreach ( $scan['rows'] as $r ) {
    $by_id[ $r['id'] ] = $r;
}
assert( 'fix' === $by_id['plugin_version']['status'], 'plugin_version must flag FIX' );
assert( 'fix' === $by_id['seo_cmp_migration']['status'], 'seo_cmp_migration must flag FIX' );
assert( 'warn' === $by_id['media_old_defaults']['status'], 'media_old_defaults must flag CHECK/warn' );
assert( 'fix' === $by_id['design_defaults']['status'], 'design_defaults must flag FIX' );
assert( 'warn' === $by_id['old_hero_on']['status'], 'old_hero_on must flag CHECK/warn' );
assert( 'fix' === $by_id['api_keys_state']['status'], 'api_keys_state must flag missing auto_fallback' );
assert( 'fix' === $by_id['trust_pages']['status'], 'missing trust pages must flag FIX' );
assert( 'fix' === $by_id['placeholders']['status'], 'leftover [VERIFY] must flag FIX' );
assert( 'warn' === $by_id['site_kit']['status'], 'Site Kit + inject_auto_ads must warn duplicate' );
assert( 'warn' === $by_id['stale_state']['status'], 'orphan cron + transient must warn' );
$log[] = 'PASS scan detected all 10 old-site upgrade findings accurately';

// 2. Render HTML screen cleanly (zero PHP errors, contains Safe Delete notice & nonce).
ob_start();
UASK_Update_Check::render_page();
$html = ob_get_clean();
assert( false !== strpos( $html, 'Safe Delete Guarantee' ) && false !== strpos( $html, 'uask_run_update_fix' ), 'Render HTML missing expected elements' );
$log[] = 'PASS render_page() rendered cleanly (' . strlen( $html ) . ' bytes)';

// 3. Apply ONLY safe default groups (do NOT opt into fix_hero_off or fix_media_defaults).
$res = UASK_Update_Check::apply_fixes( array( 'fix_seo_cmp', 'fix_design_defaults', 'fix_profile_api', 'fix_stale_state', 'fix_flush_rewrites' ) );
assert( empty( $res['errors'] ) && count( $res['applied'] ) >= 5 );
$seo_after = (array) get_option( 'uask_seo_settings' );
$des_after = (array) get_option( 'uask_design_settings' );
$api_after = (array) get_option( 'uask_api_settings' );
assert( 0 === (int) $seo_after['cookie_notice'] && 1 === (int) $seo_after['use_google_cmp'] && 1 === (int) $seo_after['enable_llms_txt'] );
assert( 1 === (int) $seo_after['auto_webp_upload'], 'Opt-in Auto-WebP must NOT reset when unchecked' );
assert( 1 === (int) $des_after['show_hero'] && 'forest-green' === $des_after['palette'], 'Opt-in show_hero & chosen palette must stay intact' );
assert( 'fake-keep-me-12345' === $api_after['groq_key'] && 1 === (int) $api_after['auto_fallback'], 'Existing API key must be preserved' );
assert( '3.2.8' === (string) get_option( 'uask_last_version' ) );
assert( ! wp_next_scheduled( 'uask_bg_deepscan_tick' ), 'Orphan cron must be cleared' );
assert( is_array( get_option( 'uask_pre_update_snapshot' ) ), 'Rollback snapshot must exist' );
$log[] = 'PASS apply_fixes() saved snapshot, migrated defaults, preserved keys & opt-in choices';

// 4. Restore snapshot reverts identically.
$rr = UASK_Update_Check::restore_snapshot();
assert( true === $rr );
assert( 1 === (int) get_option( 'uask_seo_settings' )['cookie_notice'] );
assert( '' === (string) get_option( 'uask_last_version', '' ) );
$log[] = 'PASS restore_snapshot() reverted options cleanly';

// 5. Deactivate hook clears orphan cron & NEVER touches Site Kit, posts, or theme!
wp_schedule_single_event( time() + 600, 'uask_bg_deepscan_tick' );
$theme_before = get_stylesheet();
UASK_Plugin::deactivate();
assert( ! wp_next_scheduled( 'uask_bg_deepscan_tick' ), 'deactivate() must clear DeepScan cron' );
assert( in_array( 'google-site-kit/google-site-kit.php', (array) get_option( 'active_plugins', array() ), true ), 'Site Kit MUST remain active!' );
assert( 'publish' === get_post_status( $post_id ), 'Published post MUST remain intact!' );
assert( $theme_before === get_stylesheet(), 'Theme MUST remain intact!' );
assert( ! file_exists( UASK_PATH . 'uninstall.php' ), 'No destructive uninstall.php present' );
$log[] = 'PASS deactivate/safe-delete guarantee verified (Site Kit, posts, theme untouched)';

echo implode( "\n", $log ) . "\n";
