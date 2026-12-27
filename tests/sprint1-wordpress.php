<?php
// Disposable local WordPress only. Pass path to wp-load.php and an empty fixture directory.
if ( PHP_SAPI !== 'cli' || 'YES' !== getenv( 'UASK_DISPOSABLE_TEST' ) || 1 !== (int) ini_get( 'zend.assertions' ) ) {
    exit( 1 );
}
define( 'DOING_AJAX', true );
define( 'WP_ADMIN', true );
$_SERVER['HTTP_HOST'] = 'lab.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin-ajax.php';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_METHOD'] = 'POST';
require $argv[1];
if ( 'local' !== wp_get_environment_type() || 'uask230' !== DB_NAME || 'lab_' !== $wpdb->prefix || ! WP_HTTP_BLOCK_EXTERNAL ) {
    exit( 2 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
ob_start();
wp_set_current_user( 1 );
$plugin = 'universal-adsense-kit/universal-adsense-kit.php';
if ( ! is_plugin_active( $plugin ) ) {
    $active = activate_plugin( $plugin );
    assert( ! is_wp_error( $active ), is_wp_error( $active ) ? $active->get_error_message() : '' );
}
assert( '3.2.3' === UASK_VERSION && current_user_can( 'manage_options' ) );
$log = array( "WordPress {$wp_version} / MariaDB " . $wpdb->db_server_info() . ' / UASK ' . UASK_VERSION );
class Uask_Test_Stop extends Exception {}
add_filter( 'wp_die_ajax_handler', function () {
    return function ( $message ) { throw new Uask_Test_Stop( (string) $message ); };
} );
function uask_test_request( $action, $fields ) {
    $nonce = 'uask_humanize_chunk' === $action ? 'uask_scanner_ajax' : 'uask_writer_ajax';
    $_POST = $_REQUEST = wp_slash( $fields + array( 'nonce' => wp_create_nonce( $nonce ), 'action' => $action ) );
    ob_start();
    try {
        do_action( 'wp_ajax_' . $action );
    } catch ( Uask_Test_Stop $stop ) {
        $raw = ob_get_clean();
        return '' === $raw ? $stop->getMessage() : json_decode( $raw, true, 512, JSON_THROW_ON_ERROR );
    }
    throw new Exception( 'Missing handler ' . $action );
}
$prompts = array();
$reply = '';
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$prompts, &$reply ) {
    if ( 'https://api.openai.com/v1/chat/completions' !== $url ) {
        return new WP_Error( 'offline', 'Offline fixture' );
    }
    $data = json_decode( $args['body'], true );
    $prompts[] = $data['messages'][1]['content'];
    if ( is_wp_error( $reply ) ) return $reply;
    $choice = array( 'finish_reason' => 'stop', 'message' => array( 'content' => $reply ) );
    return array( 'response' => array( 'code' => 200 ), 'body' => wp_json_encode( array( 'choices' => array( $choice ) ) ) );
}, 10, 3 );
$ai = array( 'provider' => 'openai', 'api_key' => bin2hex( random_bytes( 12 ) ) );
$input = '<p>Cost 25 <a href="https://example.test/">Source</a></p>';
$reply = '[[HUMANIZED]]<p>Cost 75</p>[[/HUMANIZED]]';
$blocked = uask_test_request( 'uask_humanize_chunk', $ai + array( 'text' => $input ) );
assert( ! $blocked['success'] && 'uask_protected_change' === $blocked['data']['code'] );
assert( false !== strpos( $blocked['data']['message'], '25 → 75' ) && false !== strpos( $blocked['data']['message'], 'https://example.test/' ) );
file_put_contents( $argv[2] . '/rejection.json', wp_json_encode( $blocked ) );
$reply = '[[HUMANIZED]]' . str_replace( 'Cost', 'Price', $input ) . '[[/HUMANIZED]]';
assert( uask_test_request( 'uask_humanize_chunk', $ai + array( 'text' => $input ) )['success'] );
$log[] = 'PASS rewrite rejection + unchanged values accepted';
$bad = uask_test_request( 'uask_write_article_chunk', $ai + array( 'owner_facts' => "abc\ndef\nghi" ) );
assert( ! $bad['success'] && false !== strpos( $bad['data']['message'], 'Owner Facts' ) );
assert( 3 === count( UASK_AI_Writer::owner_facts( "یہاں پر چھ گھنٹے دھوپ ہے\nسجلنا الحرارة في الغرفة\nकमरे में तापमान तीस डिग्री था" ) ) );
$log[] = 'PASS abc/def/ghi rejected + Urdu/Arabic/Hindi facts';
$prompts = array();
$draft = 'BEGIN_PROOF ' . str_repeat( 'Sample point. ', 650 ) . 'MID_PROOF ' . str_repeat( 'Local guide. ', 700 ) . 'TAIL_PROOF [VERIFY: source]';
$payload = array( 'step' => 'pre_publish_check', 'draft' => $draft ) + $ai;
$reply = '[[CHECK_REPORT]]Review this part.[[/CHECK_REPORT]]';
$page = 1;
do {
    $res = uask_test_request( 'uask_write_article_chunk', array( 'review_page' => $page ) + $payload );
    assert( $res['success'] && $page === $res['data']['review_page'] && 1 === $res['data']['verify_count'] );
    $page = $res['data']['next_page'];
} while ( $page && $page < 25 );
assert( count( $prompts ) === $res['data']['review_total'] && ! $page && count( $prompts ) >= 4 );
assert( false !== strpos( $prompts[0], 'BEGIN_PROOF' ) && false !== strpos( end( $prompts ), 'TAIL_PROOF' ) );
assert( false !== strpos( implode( '', array_slice( $prompts, 1, -1 ) ), 'MID_PROOF' ) );
$reassembled = '';
foreach ( $prompts as $prompt ) {
    preg_match( '/DRAFT:\n(.*?)\n\nReturn ONLY:/s', $prompt, $match );
    $reassembled .= $match[1];
}
assert( $draft === $reassembled );
$log[] = 'PASS ' . strlen( $draft ) . ' characters exactly reassembled from ' . count( $prompts ) . ' prompts';
foreach ( array( new WP_Error( 'offline', 'provider unavailable' ), '[[CHECK_REPORT]]truncated' ) as $reply ) {
    $fail = uask_test_request( 'uask_write_article_chunk', array( 'review_page' => 2 ) + $payload );
    assert( ! $fail['success'] && false !== strpos( $fail['data']['message'], 'Part 2/' ) );
}
$log[] = 'PASS failed and incomplete review page';
$token = bin2hex( random_bytes( 16 ) );
$data = array( 'title' => 'Local trial ' . $token, 'content' => '<p>First</p>', 'draft_token' => $token );
$save = 'uask_save_written_post';
assert( '-1' === uask_test_request( $save, array( 'nonce' => '' ) + $data ) );
$lock = UASK_AdSense_SEO::claim_lease( 'uask_writer_lease', 10 );
assert( $lock && ! uask_test_request( $save, $data )['success'] );
UASK_AdSense_SEO::release_lease( 'uask_writer_lease', $lock );
$one = uask_test_request( $save, $data );
assert( $one['success'] );
$id = $one['data']['post_id'];
$data['content'] = '<p>Second</p>';
$two = uask_test_request( $save, $data );
assert( $id === $two['data']['post_id'] && $data['content'] === get_post( $id )->post_content );
assert( 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_title=%s AND post_type='post'", $data['title'] ) ) );
$data['post_id'] = $id;
assert( ! uask_test_request( $save, array( 'draft_token' => bin2hex( random_bytes( 16 ) ) ) + $data )['success'] );
assert( ! uask_test_request( $save, array( 'post_status' => 'publish', 'content' => '[VERIFY: price]' ) + $data )['success'] );
assert( $id === uask_test_request( $save, array( 'post_status' => 'publish' ) + $data )['data']['post_id'] );
assert( ! uask_test_request( $save, $data )['success'] && 'publish' === get_post_status( $id ) );
$log[] = 'PASS nonce, busy lease, two saves / one draft, changed body, ID mismatch, publish guard, no demotion';
$missing_meta = function ( $check, $pid, $key ) {
    return '_uask_writer_session' === $key ? false : $check;
};
$lost = array( 'draft_token' => bin2hex( random_bytes( 16 ) ), 'title' => 'Metadata trial ' . $token, 'content' => 'Retain original' );
add_filter( 'add_post_metadata', $missing_meta, 10, 3 );
assert( ! uask_test_request( $save, $lost )['success'] );
remove_filter( 'add_post_metadata', $missing_meta, 10 );
assert( ! uask_test_request( $save, $lost )['success'] && get_option( 'uask_writer_pending' ) );
assert( 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_title=%s AND post_type='post'", $lost['title'] ) ) );
$log[] = 'PASS failed postmeta insert + retry retained exactly one draft';
$_POST = $_REQUEST = array();
update_option( 'permalink_structure', '/%postname%/' );
$wp_rewrite->init();
$map = array( '/previous/' => home_url( '/retained/' ) );
update_option( 'uask_redirects_301', $map );
$ids = array();
foreach ( array( 'Garden', 'Kitchen' ) as $title ) {
    $pid = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $title . ' ' . $token, 'post_content' => 'Original' ) );
    update_post_meta( $pid, '_trial', array( 'title' => $title ) );
    $ids[] = $pid;
    $snap[ $pid ] = get_post_meta( $pid );
}
$merge = new ReflectionMethod( 'UASK_Content_Ops', 'consolidate' );
$merge->setAccessible( true );
$fail_map = function ( $value, $old ) { return $old; };
$fail_second = function ( $data, $post ) use ( $ids ) {
    if ( ( $post['ID'] ?? 0 ) === $ids[1] && 'draft' === $data['post_status'] ) $data['post_status'] = 'publish';
    return $data;
};
foreach ( array( 'pre_update_option_uask_redirects_301' => $fail_map, 'wp_insert_post_data' => $fail_second ) as $hook => $handler ) {
    add_filter( $hook, $handler, 10, 2 );
    $result = $merge->invoke( null, $ids, 'Combined guide', 'combined-' . $token );
    remove_filter( $hook, $handler, 10 );
    assert( is_wp_error( $result ) );
    $msg = $result->get_error_message();
    assert( false !== strpos( $msg, 'Rolled back.' ) && false !== strpos( $msg, $handler === $fail_map ? 'save redirect map' : 'retire source #' . $ids[1] ), $msg );
    assert( ! get_option( 'uask_merge_recovery' ) && $map === get_option( 'uask_redirects_301' ) );
    foreach ( $ids as $pid ) {
        assert( 'publish' === get_post_status( $pid ) && $snap[ $pid ] === get_post_meta( $pid ) );
    }
    $log[] = 'PASS ' . $msg;
}
// Block both the second retirement and the first source's compensating write.
$deny_restore = function ( $data, $post ) use ( $ids ) {
    if ( $ids[0] === ( $post['ID'] ?? 0 ) && 'publish' === $data['post_status'] ) {
        $data['post_status'] = 'draft';
    }
    return $data;
};
$source_path = wp_parse_url( get_permalink( $ids[0] ), PHP_URL_PATH );
add_filter( 'wp_insert_post_data', $fail_second, 10, 2 );
add_filter( 'wp_insert_post_data', $deny_restore, 11, 2 );
$partial = $merge->invoke( null, $ids, 'Recovery guide', 'interrupted-' . $token );
remove_filter( 'wp_insert_post_data', $fail_second, 10 );
remove_filter( 'wp_insert_post_data', $deny_restore, 11 );
$pending = get_option( 'uask_merge_recovery' );
assert( is_wp_error( $partial ) && false !== strpos( $partial->get_error_message(), 'Partial recovery' ) && $pending );
assert( $pending['url'] === get_option( 'uask_redirects_301' )[ $source_path ] && 'publish' === get_post_status( $pending['id'] ) );
assert( $pending['map'] === $map && $pending['posts'][ $ids[0] ]['meta'] === $snap[ $ids[0] ] );
$_POST = $_REQUEST = array( '_wpnonce' => wp_create_nonce( 'uask_consolidate_posts' ), 'recover_merge' => 1 );
try {
    UASK_Content_Ops::handle_consolidate_posts();
    throw new Exception( 'Recovery did not report status' );
} catch ( Uask_Test_Stop $stop ) {
    assert( false !== strpos( $stop->getMessage(), 'Rolled back.' ) );
}
assert( 'publish' === get_post_status( $ids[0] ) && 'draft' === get_post_status( $pending['id'] ) );
assert( ! get_option( 'uask_merge_recovery' ) && get_option( 'uask_redirects_301' ) === $map );
$log[] = 'PASS partial recovery held live redirect + journal, nonce-protected retry restored sources';
assert( 2 === $merge->invoke( null, $ids, 'Combined guide', 'combined-' . $token ) );
assert( 3 === count( get_option( 'uask_redirects_301' ) ) && 'draft' === get_post_status( $ids[0] ) && 'draft' === get_post_status( $ids[1] ) );
$log[] = 'PASS normal consolidation with preserved prior map';
foreach ( array( 'writer' => 'UASK_Article_Writer', 'scanner' => 'UASK_AI_Scanner' ) as $name => $class ) {
    ob_start();
    $class::render_page();
    file_put_contents( $argv[2] . '/' . $name . '.html', ob_get_clean() );
}
$purge = new ReflectionMethod( 'UASK_Cleanup', 'purge_cleanup_state' );
$purge->setAccessible( true );
$reserved = get_option( 'uask_writer_pending' );
assert( $reserved );
try {
    $purge->invoke( null, false );
    assert( false, 'Cleanup cleared an unconfirmed writer save.' );
} catch ( RuntimeException $e ) {
    assert( false !== strpos( $e->getMessage(), 'pending draft' ) && get_option( 'uask_writer_pending' ) === $reserved );
}
$test_draft = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_title=%s AND post_type='post'", $lost['title'] ) );
assert( $test_draft && 'Retain original' === get_post_field( 'post_content', $test_draft ) );
$purge->invoke( null, false, hash( 'sha256', serialize( $reserved ) ) );
assert( 'Retain original' === get_post_field( 'post_content', $test_draft ) );
$log[] = 'PASS unconfirmed draft held until review, content preserved across purge';
assert( ! get_option( 'uask_writer_pending' ) && '' === get_post_meta( $id, '_uask_writer_session', true ) && 3 === count( get_option( 'uask_redirects_301' ) ) );
$mu = UASK_Cleanup::build_mu_runtime_code();
file_put_contents( $argv[2] . '/uask-runtime.php', $mu );
$log[] = 'PASS purge + MU_RUNTIME_BYTES=' . strlen( $mu );
$unexpected = ob_get_clean();
assert( '' === $unexpected, 'Unexpected output during AJAX tests' );
echo implode( "\n", $log ) . "\n";