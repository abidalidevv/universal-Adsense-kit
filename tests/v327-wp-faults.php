<?php
/**
 * Live WordPress + MariaDB integration & fault-injection suite for v3.2.7.
 * Tests every Content Ops merge boundary (including exact v3.2.6 snapshot-update failure),
 * Article Writer internal-link transient cache + invalidation, Independence Tools incremental
 * 60-image hashing budget, and Cleanup residue purge (_uask_file_sha256 + dynamic transients).
 */
if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
define( 'WP_ADMIN', true );
$_SERVER['HTTP_HOST'] = 'lab.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php';
require_once $argv[1];
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
$wp_rewrite->flush_rules( true );
$log = array();

// Ensure admin/optional classes are loaded in CLI test context.
$merge = new ReflectionMethod( 'UASK_Content_Ops', 'consolidate' );
$merge->setAccessible( true );

$tok  = strtolower( wp_generate_password( 6, false ) );
$ids  = array();
$snap = array();
foreach ( array( 'A', 'B' ) as $label ) {
    $pid = wp_insert_post( array(
        'post_type'    => 'post',
        'post_status'  => 'publish',
        'post_title'   => "V327 Source {$label} {$tok}",
        'post_name'    => "v327-src-{$label}-{$tok}",
        'post_content' => "<p>Content {$label}</p>",
    ), true );
    assert( ! is_wp_error( $pid ) && $pid > 0 );
    $ids[]        = (int) $pid;
    $snap[ $pid ] = get_post_meta( $pid );
}

$orig_map = array( '/existing-v327/' => home_url( '/existing-dest/' ) );
update_option( 'uask_redirects_301', $orig_map );
delete_option( 'uask_merge_recovery' );

$src_paths = array(
    wp_parse_url( get_permalink( $ids[0] ), PHP_URL_PATH ),
    wp_parse_url( get_permalink( $ids[1] ), PHP_URL_PATH ),
);

// 1. Fault: update_option('uask_merge_recovery') fails AFTER publishing replacement, BEFORE saving redirects.
$fail_snap_update = static function ( $val, $old ) {
    return $old; // Simulate silent DB failure / unchanged option write.
};
add_filter( 'pre_update_option_uask_merge_recovery', $fail_snap_update, 10, 2 );
$r1 = $merge->invoke( null, $ids, "V327 SnapFail {$tok}", "v327-snapfail-{$tok}" );
remove_filter( 'pre_update_option_uask_merge_recovery', $fail_snap_update, 10 );
assert( is_wp_error( $r1 ), 'Expected WP_Error on snapshot update failure' );
assert( false !== strpos( $r1->get_error_message(), 'update recovery snapshot' ), $r1->get_error_message() );
assert( false !== strpos( $r1->get_error_message(), 'Rolled back.' ), $r1->get_error_message() );
assert( get_option( 'uask_redirects_301' ) === $orig_map, 'Redirects must NOT be installed when snapshot update fails' );
assert( ! get_option( 'uask_merge_recovery' ), 'Recovery snapshot must be cleared after rollback' );
foreach ( $ids as $pid ) {
    assert( 'publish' === get_post_status( $pid ), "Source #{$pid} must stay published" );
}
$log[] = 'PASS fault: snapshot update failure blocked redirects & rolled back cleanly';

// 2. Fault: publish replacement fails (force draft on replacement insert/update).
$block_pub = static function ( $data, $postarr ) use ( $tok ) {
    if ( isset( $data['post_name'] ) && "v327-pubfail-{$tok}" === $data['post_name'] && 'publish' === $data['post_status'] ) {
        $data['post_status'] = 'draft';
    }
    return $data;
};
add_filter( 'wp_insert_post_data', $block_pub, 10, 2 );
$r2 = $merge->invoke( null, $ids, "V327 PubFail {$tok}", "v327-pubfail-{$tok}" );
remove_filter( 'wp_insert_post_data', $block_pub, 10 );
assert( is_wp_error( $r2 ) && false !== strpos( $r2->get_error_message(), 'publish replacement' ), is_wp_error( $r2 ) ? $r2->get_error_message() : 'no err' );
assert( get_option( 'uask_redirects_301' ) === $orig_map );
assert( ! get_option( 'uask_merge_recovery' ) );
$log[] = 'PASS fault: publish replacement failure rolled back cleanly';

// 3. Fault: save redirect map fails.
$fail_redir = static function ( $val, $old ) {
    return $old;
};
add_filter( 'pre_update_option_uask_redirects_301', $fail_redir, 10, 2 );
$r3 = $merge->invoke( null, $ids, "V327 RedirFail {$tok}", "v327-redirfail-{$tok}" );
remove_filter( 'pre_update_option_uask_redirects_301', $fail_redir, 10 );
assert( is_wp_error( $r3 ) && false !== strpos( $r3->get_error_message(), 'save redirect map' ) && false !== strpos( $r3->get_error_message(), 'Rolled back.' ) );
assert( get_option( 'uask_redirects_301' ) === $orig_map && ! get_option( 'uask_merge_recovery' ) );
$log[] = 'PASS fault: redirect map write failure rolled back cleanly';

// 4. Fault: post-redirect interruption (source #2 fails retirement) -> rolled back cleanly.
$fail_src2 = static function ( $data, $postarr ) use ( $ids ) {
    if ( $ids[1] === (int) ( $postarr['ID'] ?? 0 ) && 'draft' === $data['post_status'] ) {
        $data['post_status'] = 'publish';
    }
    return $data;
};
add_filter( 'wp_insert_post_data', $fail_src2, 10, 2 );
$r4 = $merge->invoke( null, $ids, "V327 IntFail {$tok}", "v327-intfail-{$tok}" );
remove_filter( 'wp_insert_post_data', $fail_src2, 10 );
assert( is_wp_error( $r4 ) && false !== strpos( $r4->get_error_message(), 'retire source #' . $ids[1] ) && false !== strpos( $r4->get_error_message(), 'Rolled back.' ) );
assert( get_option( 'uask_redirects_301' ) === $orig_map && ! get_option( 'uask_merge_recovery' ) );
$log[] = 'PASS fault: post-redirect interruption rolled back cleanly';

// 5. Article Writer internal-link transient cache + invalidation via uask_audit_revision.
global $wpdb;
$links1 = UASK_Article_Writer::get_internal_link_candidates( '', "V327 Source {$tok}", 'V327', $ids[0] );
assert( is_array( $links1 ) );
$t_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_uask\_aw\_intlinks\_%'" );
assert( $t_count >= 1, 'Expected uask_aw_intlinks_* transient to be created' );
$rev_before = (string) get_option( 'uask_audit_revision', '' );
$extra_pid  = wp_insert_post( array(
    'post_type'    => 'post',
    'post_status'  => 'publish',
    'post_title'   => "V327 NewLink {$tok}",
    'post_content' => '<p>Link target</p>',
), true );
assert( ! is_wp_error( $extra_pid ) );
$rev_after = (string) get_option( 'uask_audit_revision', '' );
assert( $rev_after !== $rev_before, 'uask_audit_revision must rotate synchronously on post publish' );
$links2 = UASK_Article_Writer::get_internal_link_candidates( '', "V327 NewLink {$tok}", 'V327', $ids[0] );
assert( is_array( $links2 ) );
$log[] = "PASS internal-link transient cache created ({$t_count}) & revision rotated on publish";

// 6. Independence Tools incremental 60-image hashing budget.
$up = wp_upload_dir();
wp_mkdir_p( $up['basedir'] );
$att_ids = array();
for ( $i = 0; $i < 65; $i++ ) {
    $fp = $up['basedir'] . "/v327-inc-{$tok}-{$i}.png";
    $im = imagecreatetruecolor( 16, 16 );
    imagefilledrectangle( $im, 0, 0, 16, 16, imagecolorallocate( $im, $i * 3, 90, 150 ) );
    imagepng( $im, $fp );
    imagedestroy( $im );
    $aid = wp_insert_attachment( array( 'post_title' => "Inc {$i}", 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $fp );
    assert( ! is_wp_error( $aid ) && $aid > 0 );
    $att_ids[] = (int) $aid;
}
$sig1 = UASK_Independence_Tools::collect_current_site_signature();
assert( 5 === (int) ( $sig1['media_pending'] ?? -1 ), 'Expected 5 pending after 60-image budget on 65 images, got ' . ( $sig1['media_pending'] ?? 'null' ) );
assert( 'sampled' === ( $sig1['coverage_mode'] ?? '' ), 'Expected sampled mode while pending > 0' );
$sig2 = UASK_Independence_Tools::collect_current_site_signature();
assert( 0 === (int) ( $sig2['media_pending'] ?? -1 ), 'Expected 0 pending on second pass, got ' . ( $sig2['media_pending'] ?? 'null' ) );
assert( 'complete' === ( $sig2['coverage_mode'] ?? '' ), 'Expected complete mode once all images cached' );
$log[] = 'PASS incremental image hashing: pass1 pending=5 (sampled) -> pass2 pending=0 (complete)';

// 7. Cleanup residue purge removes _uask_file_sha256 + dynamic transients while preserving posts & attachments.
set_transient( 'uask_mu_ws_test123', 1, 60 );
set_transient( 'uask_cf_rate_test123', 1, 60 );
assert( '' !== (string) get_post_meta( $att_ids[0], '_uask_file_sha256', true ), 'Expected cached hash meta before purge' );
$purge = new ReflectionMethod( 'UASK_Cleanup', 'purge_cleanup_state' );
$purge->setAccessible( true );
$purge->invoke( null, false );
assert( '' === (string) get_post_meta( $att_ids[0], '_uask_file_sha256', true ), '_uask_file_sha256 must be purged' );
$rem_tr = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_uask\_aw\_intlinks\_%' OR option_name LIKE '\_transient\_uask\_mu\_ws\_%' OR option_name LIKE '\_transient\_uask\_cf\_rate\_%'" );
assert( 0 === $rem_tr, "Dynamic transients must be purged, left={$rem_tr}" );
assert( 'publish' === get_post_status( $ids[0] ) && 'inherit' === get_post_field( 'post_status', $att_ids[0] ), 'Published post and media attachment must remain intact (got post=' . get_post_status( $ids[0] ) . ', att=' . get_post_field( 'post_status', $att_ids[0] ) . ')' );
$log[] = 'PASS cleanup purge cleared _uask_file_sha256 + dynamic transients; posts & media intact';

echo implode( "\n", $log ) . "\n";
