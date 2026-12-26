<?php
/**
 * Destructive regression driver for a disposable single-site copy only.
 * Pass wp-load.php and an individual scenario, one PHP process per request.
 */
if ( PHP_SAPI !== 'cli' || 'YES' !== getenv( 'UASK_DISPOSABLE_TEST' ) || 1 !== (int) ini_get( 'zend.assertions' ) ) {
    exit( 1 );
}
define( 'WP_ADMIN', true );
$_SERVER['HTTP_HOST']       = parse_url( getenv( 'BASE' ), PHP_URL_HOST ) . ':' . parse_url( getenv( 'BASE' ), PHP_URL_PORT );
$_SERVER['REQUEST_URI']     = '/wp-admin/admin-post.php';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_METHOD']  = 'POST';
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['DOCUMENT_ROOT']   = dirname( $argv[1] );
require $argv[1];
if ( 'local' !== wp_get_environment_type() || ! in_array( DB_NAME, array( 'uaskp1', 'uaskdirect' ), true ) ||
    'lab_' !== $wpdb->prefix || ! WP_HTTP_BLOCK_EXTERNAL || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST )
    || ! is_file( ABSPATH . '.uask-disposable' ) ) {
    exit( 2 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
$mode = $argv[2];

// Core sets the global $id while preparing the revision response. Keep the fixture ID separate.
$p3_post_id = get_option( 'p1_ids' )['post'];
if ( 'clean' === $mode ) {
    assert( ! class_exists( 'UASK_Contribution' ) && ! file_exists( UASK_PATH . 'assets/contribution.css' ) );
    assert( ! $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key IN ('_uask_contribution','_uask_contribution_state')" ) );
    assert( 'publish' === get_post_status( $p3_post_id ) && 'Preserve the editor summary' === get_post_meta( $p3_post_id, '_uask_meta_desc', true ) );
    exit( "PASS Stage 2 removed private reviews and tools, retained article and description\n" );
}
assert( class_exists( 'UASK_Contribution' ) && ! class_exists( 'UASK_Setup_Wizard' ) );
if ( 'setup' === $mode ) {
    $body = '<p>We tested this paid recommendation. This garden planter holds wet soil under the bench for a full day.</p>';
    $body .= '<p>1 kg = 100 g. Latest price $8 in 2018. <a href="">Check</a> <a href="https://example.test/">Source</a></p>';
    wp_update_post( array( 'ID' => $p3_post_id, 'post_content' => $body ) );
    update_post_meta( $p3_post_id, '_uask_meta_desc', 'Preserve the editor summary' );
    $similar = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Other case', 'post_content' => $body ) );
    $draft = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Draft', 'post_content' => '[VERIFY: date]' ) );
    assert( $similar && 'draft' === get_post_status( $draft ) && 'publish' === get_post_status( $p3_post_id ) );
    update_option( 'p3_fixture', array( $body, $similar ) );
    exit( "PASS post and marker guard $p3_post_id\n" );
}
list( $body, $similar ) = get_option( 'p3_fixture' );
assert( $body === get_post( $p3_post_id )->post_content && 'publish' === get_post_status( $p3_post_id ) );
$record = get_post_meta( $p3_post_id, UASK_Contribution::META, true );
assert( $record['rules'] === UASK_Contribution::VERSION && 60 === count( $record['statuses'] ) );
assert( $record['grade']['critical'] );
if ( 'reset' !== $mode ) { assert( 1 === $record['reviews']['Q01']['reviewer'] ); }
assert( false === strpos( serialize( $record ), 'wet soil' ) );
if ( 'rest' === $mode ) {
    $request = new WP_REST_Request( 'POST', '/wp/v2/posts/' . $p3_post_id . '/autosaves' );
    $request->set_param( 'content', $body . ' Pending in the browser' );
    $res = rest_do_request( $request );
    assert( in_array( $res->get_status(), array( 200, 201 ), true ) );
    $revision = $res->get_data()['id'];
    assert( $p3_post_id === wp_is_post_autosave( $revision ) && $body === get_post( $p3_post_id )->post_content );
    assert( 'weak' === get_post_meta( $p3_post_id, UASK_Contribution::STATE, true ) );
    $_POST = array( 'uask_post_meta_nonce' => wp_create_nonce( 'uask_save_post_meta' ), 'uask_meta_desc' => 'Bad revision' );
    UASK_Post_Quality_Metabox::save_metabox( $revision );
    $_POST = array();
    assert( 'Preserve the editor summary' === get_post_meta( $p3_post_id, '_uask_meta_desc', true ) );
    $request = new WP_REST_Request( 'POST', '/wp/v2/posts/' . $p3_post_id );
    $request->set_param( 'excerpt', 'Editorial summary changed by REST.' );
    assert( 200 === rest_do_request( $request )->get_status() );
    assert( 'stale' === get_post_meta( $p3_post_id, UASK_Contribution::STATE, true ) );
    assert( 'publish' === get_post_status( $p3_post_id ) && $body === get_post( $p3_post_id )->post_content );
    exit( "PASS REST autosave, revision guard, explicit excerpt update and stale state\n" );
}
if ( 'stale' === $mode ) {
    $rev = wp_save_post_revision( $p3_post_id );
    if ( $rev && ! is_wp_error( $rev ) ) {
        $_POST = array( 'uask_post_meta_nonce' => wp_create_nonce( 'uask_save_post_meta' ), 'uask_meta_desc' => 'Bad revision' );
        UASK_Post_Quality_Metabox::save_metabox( $rev );
        $_POST = array();
    }
    assert( 'Preserve the editor summary' === get_post_meta( $p3_post_id, '_uask_meta_desc', true ) );
    wp_update_post( array( 'ID' => $p3_post_id, 'post_title' => 'Revised garden planter' ) );
    assert( 'stale' === get_post_meta( $p3_post_id, UASK_Contribution::STATE, true ) );
    exit( "PASS unchanged published body, private record and invalidation after title edit\n" );
}
if ( 'reset' === $mode ) {
    assert( 'weak' === get_post_meta( $p3_post_id, UASK_Contribution::STATE, true ) && ! $record['reviews'] );
    update_post_meta( $p3_post_id, '_uask_meta_desc', 'New description' );
    assert( 'stale' === get_post_meta( $p3_post_id, UASK_Contribution::STATE, true ) );
    update_post_meta( $p3_post_id, '_uask_meta_desc', 'Preserve the editor summary' );
    exit( "PASS stale decisions cleared and SEO edit invalidated results\n" );
}
if ( 'export' === $mode ) {
    $_REQUEST['_wpnonce'] = wp_create_nonce( 'uask_contribution_export' );
    UASK_Contribution::download();
}
if ( 'author' === $mode ) {
    wp_set_current_user( wp_create_user( 'p3reader', wp_generate_password() ) );
    assert( ! current_user_can( 'edit_post', $p3_post_id ) && ! UASK_Contribution::actions( array(), get_post( $p3_post_id ) ) );
    $_POST['post_id'] = $p3_post_id;
    $_REQUEST['nonce'] = wp_create_nonce( 'uask_contribution_' . $p3_post_id );
    UASK_Contribution::ajax();
}
exit( 4 );
