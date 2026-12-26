<?php
/**
 * Phase 2 destructive tests. Only run in a new isolated single-site fixture.
 * Disable gethostbyname, gethostbynamel and dns_get_record in the test CLI
 * so the DNS fixtures below cannot touch an external resolver.
 */
if ( 'cli' !== PHP_SAPI || 'YES' !== getenv( 'UASK_DISPOSABLE_TEST' ) || 1 !== (int) ini_get( 'zend.assertions' )
    || function_exists( 'gethostbyname' ) || function_exists( 'gethostbynamel' ) || function_exists( 'dns_get_record' ) ) {
    exit( 1 );
}
if ( ! function_exists( 'gethostbyname' ) ) {
    function gethostbyname( $h ) { return 'site.example.test' === $h || 'www.site.example.test' === $h ? '8.8.8.8' : $h; }
    function gethostbynamel( $h ) { return array( gethostbyname( $h ) ); }
    function dns_get_record( $h, $type = 0 ) { return array(); }
}
$_SERVER['HTTP_HOST'] = substr( getenv( 'BASE' ), 7 );
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require $argv[1];
if ( 'local' !== wp_get_environment_type() || 'uaskp2' !== DB_NAME || 'lab_' !== $wpdb->prefix || ! WP_HTTP_BLOCK_EXTERNAL
    || ! DISABLE_WP_CRON || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! is_file( ABSPATH . '.uask-disposable' ) ) {
    exit( 2 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
$mode = $argv[2];
function p2_pass( $msg ) {
    echo "PASS $msg\n";
}
if ( 'visit' === $mode ) {
    $wp_query->is_404 = true;
    $_SERVER['REQUEST_URI'] = '/lost%20page%26%22/' . (int) $argv[3] . '?secret=omit';
    UASK_AdSense_SEO::maybe_log_404();
    exit;
}
if ( 'log' === $mode ) {
    $log = get_option( 'uask_404_log' );
    assert( count( $log ) > 0 && count( $log ) <= 25 );
    foreach ( $log as $key => $r ) {
        assert( ! strpos( $key, '?' ) && $r['hits'] === 1 && false !== strpos( $key, '%22' ) );
    }
    $path = '/missing%20a%22%26';
    assert( $path === UASK_AdSense_SEO::relative_request_path( $path . '?x=1', home_url() ) );
    assert( '' === UASK_AdSense_SEO::relative_request_path( '/bad"path', home_url() ) );
    assert( UASK_AdSense_SEO::claim_lease( 'uask_404_lease', 5 ) );
    p2_pass( 'Concurrent 404 sampling preserved bounded encoded paths without query data. Lease released. Entries ' . count( $log ) );
    exit;
}
if ( 'starter' === $mode ) {
    $test = new ReflectionMethod( UASK_Setup_Wizard::class, 'phase_optional_starter_post' );
    $test->setAccessible( true );
    $brief = array( 'starter_mode' => 'none', 'custom_niche' => '', 'niche' => 'gardening', 'site_name' => 'Seeds', 'sub_angle' => '', 'language' => 'en' );
    $start = static function () use ( $test, &$brief ) { return $test->invoke( null, $brief, array() ); };
    assert( ! $start()['created'] );
    $brief['starter_mode'] = 'publish';
    $_POST['starter_use_ai'] = '1';
    assert( ! empty( $start()['warning'] ) );
    unset( $_POST['starter_use_ai'] );
    $existing = wp_insert_post( array( 'post_title' => 'Owner title', 'post_content' => 'Unique notes', 'post_name' => 'starter-guide-template', 'post_status' => 'publish' ) );
    $previous = get_post( $existing, ARRAY_A );
    assert( ! empty( $start()['warning'] ) && $previous === get_post( $existing, ARRAY_A ) );
    p2_pass( 'Starter skip, failed AI without publication and slug collision preserved the complete original' );
    wp_delete_post( $existing, true );
    $reject = '__return_true';
    add_filter( 'wp_insert_post_empty_content', $reject );
    assert( ! empty( $start()['warning'] ) );
    remove_filter( 'wp_insert_post_empty_content', $reject );
    $result = $start();
    assert( $result['created'] && 'draft' === get_post_status( $result['id'] ), print_r( $result, true ) );
    wp_update_post( array( 'ID' => $result['id'], 'post_title' => 'Edited by owner', 'post_name' => 'new-title' ) );
    assert( ! $start()['created'] && 'Edited by owner' === get_the_title( $result['id'] ) );
    p2_pass( 'Insert error, verified draft-first save and idempotent retry after edit' );
    exit;
}
// Public HTTP and DNS are deterministic fixtures. Never connect to the synthetic host.
add_filter( 'home_url', static function ( $url ) { return str_replace( getenv( 'BASE' ), 'https://site.example.test', $url ); } );
add_filter( 'rest_url', static function () { return 'https://site.example.test/wp-json/'; } );
$requests = 0;
add_filter( 'pre_http_request', static function ( $pre, $args, $url ) use ( &$requests ) {
    if ( empty( $args['reject_unsafe_urls'] ) || empty( $args['user-agent'] ) || ! in_array( $args['user-agent'], UASK_Audit_Probes::agents(), true ) ) {
        return $pre;
    }
    ++$requests;
    assert( empty( $args['cookies'] ) && 0 === $args['redirection'] && $args['sslverify'] && $args['reject_unsafe_urls'] );
    assert( in_array( wp_parse_url( $url, PHP_URL_HOST ), array( 'site.example.test', 'www.site.example.test' ), true ) );
    $path = wp_parse_url( $url, PHP_URL_PATH );
    $code = 200;
    $headers = array( 'content-type' => 'text/html', 'x-litespeed-cache' => 'hit' );
    $body = '<html><head><title>Fixture</title></head><body><main>Useful notes by labadmin <a href="/author/labadmin/">Profile</a> <a href="/broken-link/">Read</a></main></body></html>';
    if ( 'http' === wp_parse_url( $url, PHP_URL_SCHEME ) || false !== strpos( $url, '//www.' ) ) {
        $code = 301;
        $headers['location'] = home_url( '/' );
    } elseif ( '/ads.txt' === $path ) {
        $body = "<html>\ngoogle.com, pub-1234567890123456, DIRECT\n</html>";
    } elseif ( '/robots.txt' === $path ) {
        $body = "User-agent: *\nSitemap: https://site.example.test/seo-map.xml";
    } elseif ( '/seo-map.xml' === $path ) {
        $body = '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>https://site.example.test/post-map.xml</loc></sitemap></sitemapindex>';
    } elseif ( '/post-map.xml' === $path ) {
        $body = '<urlset><url><loc>https://site.example.test/guide/</loc></url></urlset>';
    } elseif ( '/wp-json/' === $path ) {
        $body = '{"routes":{}}';
    } elseif ( '/forbidden/' === $path ) {
        $code = 403;
    } elseif ( '/broken-link/' === $path ) {
        $code = 503;
    } elseif ( '/blocked/' === $path ) {
        return new WP_Error( 'fixture', 'Blocked loopback.' );
    } elseif ( '/out/' === $path ) {
        $headers['location'] = 'https://elsewhere.invalid/';
        $code = 301;
    } elseif ( '/a-contact/' === $path ) {
        $body .= '<form><input type="email"><button>Send</button></form>';
    } elseif ( 0 === strpos( $path, '/uask-check-missing-' ) ) {
        $code = ! empty( $GLOBALS['soft'] ) ? 200 : 404;
    } elseif ( '/feed/' === $path ) {
        $body = '<rss/>';
    } elseif ( '/llms.txt' === $path ) {
        $body = "## Posts\nUseful links";
    } elseif ( 'Google-Display-Ads-Bot' === $args['user-agent'] ) {
        $code = 429;
    }
    return array( 'response' => array( 'code' => $code, 'message' => 'fixture' ), 'headers' => $headers, 'body' => $body, 'cookies' => array() );
}, 999, 3 );
if ( 'seed' === $mode ) {
    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure( '/%postname%/' );
    update_option( 'blog_public', 1 );
    update_option( 'uask_seo_settings', array( 'adsense_pub_id' => 'pub-1234567890123456' ) );
    foreach ( UASK_Audit_Evidence::ids() as $id ) { wp_delete_post( $id, true ); }
    update_option( 'uask_indexnow_enabled', 0 );
    $author = wp_insert_user( array( 'user_login' => 'unverified', 'user_pass' => wp_generate_password(), 'role' => 'author' ) );
    wp_update_user( array( 'ID' => 1, 'description' => 'I maintain the fixture site.' ) );
    for ( $i = 1; $i <= 201; ++$i ) {
        $id = wp_insert_post( array( 'post_title' => 1 === $i ? 'Pineapple quartz experiment' : "Guide $i",
            'post_status' => 'publish', 'post_type' => 2 === $i ? 'page' : 'post',
            'post_author' => 3 === $i ? $author : 1, 'post_name' => 2 === $i ? 'a-contact' : ( 36 === $i ? 'blocked' : 'guide-' . $i ),
            'post_content' => "Useful observations number $i " . ( 201 === $i ? '<a href="/guide-1/">First</a>' : '' ) ) );
        assert( $id );
        if ( 2 === $i ) { update_option( 'uask_trust_page_ids', array( 'contact-us' => $id ) ); }
    }
    // Simulate a previously imported marker without weakening the existing editor publish guard.
    $wpdb->update( $wpdb->posts, array( 'post_content' => '[VERIFY: end] ' . get_post_field( 'post_content', $id ) ), array( 'ID' => $id ) );
    clean_post_cache( $id );
    update_option( 'fixture_tail', $id );
    assert( 201 === count( UASK_Audit_Evidence::ids() ), wp_json_encode( wp_count_posts() ) );
    assert( 'Pineapple quartz experiment' === UASK_Article_Writer::get_internal_link_candidates( '', 'quartz pineapple' )[0]['title'] );
    p2_pass( '201 IDs and topical linking to oldest article' );
    $s = UASK_Deep_Health::start_scan();
    assert( $s['running'] );
    UASK_Deep_Health::execute_next_step();
    assert( DISABLE_WP_CRON && wp_next_scheduled( 'uask_bg_deepscan_tick' ) );
    assert( $s['job'] === UASK_Deep_Health::start_scan()['job'] );
    $lease = UASK_AdSense_SEO::claim_lease( 'uask_scan_lease', 10 );
    assert( $lease && 12 === UASK_Deep_Health::execute_next_step()['offset'] );
    UASK_AdSense_SEO::release_lease( 'uask_scan_lease', $lease );
    UASK_AdSense_SEO::claim_lease( 'uask_scan_lease', -1 );
    do_action( 'uask_bg_deepscan_tick' );
    assert( 24 === UASK_Deep_Health::get_snapshot()['state']['offset'] );
    p2_pass( 'Disabled automatic cron, resume, duplicate start, busy and expired leases and external tick callback' );
    exit;
}
if ( 'resume' === $mode ) {
    $s = UASK_Deep_Health::get_snapshot()['state'];
    assert( 24 === $s['offset'] );
    assert( UASK_Audit_Evidence::signature() === get_option( 'uask_deepscan_state' )['signature'], 'Scalar options must survive a new PHP request.' );
    for ( $tick = 0; $tick < 160 && $s['running']; ++$tick ) {
        $s = UASK_Deep_Health::execute_next_step();
    }
    assert( 'done' === $s['phase'], $s['error'] ?? $s['phase'] );
    $state = UASK_Audit_Evidence::current();
    $audit = UASK_Readiness_Audit::run_audit();
    $tail = (int) get_option( 'fixture_tail' );
    assert( 201 === count( $state['items'] ) && 1 === $state['items'][ $tail ]['markers'] );
    assert( 201 === $audit['coverage']['processed'] && 200 === $audit['coverage']['pages'], wp_json_encode( $audit['coverage'] ) );
    assert( ! $audit['coverage']['complete'] && $audit['critical'] && 0 === strpos( $audit['decision'], 'WAIT' ) );
    $by_type = array();
    foreach ( $audit['observations'] as $row ) { $by_type[ $row['kind'] ][] = $row; }
    assert( 'fix' === $by_type['seller'][0]['status'] && 'pass' === $by_type['sitemap'][0]['status'] && 'pass' === $by_type['child'][0]['status'] );
    assert( 429 === $by_type['home'][2]['code'] && in_array( 503, array_column( $by_type['link'], 'code' ), true ) );
    assert( 'na' === $by_type['ipv6'][0]['status'] && 'pass' === $by_type['missing'][0]['status'] );
    assert( $state['roles']['contact-us'] && ! empty( $by_type['page'][1]['form'] ) );
    assert( isset( $state['links']['site.example.test/guide-1'] ) );
    assert( $audit['score'] === UASK_Deep_Health::get_snapshot()['report']['overall_score'] );
    $before = $requests;
    $brief = UASK_Content_Ops::build_appeal_summary_markdown();
    assert( false !== strpos( $brief, 'Published articles 200. Inspected 200.' ) && false !== strpos( $brief, 'Guide 201' ) );
    assert( false !== strpos( $brief, 'Replace editorial placeholders' ) && false === strpos( $brief, 'CMP Active' ) );
    $review = UASK_Cleanup_Review::evidence();
    assert( $review['coverage'] === $audit['coverage'] && $review['observations'] === $audit['observations'] );
    assert( false !== strpos( implode( ' ', array_column( UASK_Deep_Health::get_snapshot()['report']['major_issues'], 'title' ) ), 'Owner confirmation · backup' ) );
    update_option( 'uask_audit_confirmations', array( 'backup' => array( 'signature' => $state['signature'], 'at' => time(), 'user' => 1 ) ) );
    $fresh = UASK_Deep_Health::get_snapshot()['report'];
    assert( $fresh['overall_score'] === UASK_Readiness_Audit::run_audit()['score'] );
    assert( ! $fresh['complete'] && false === strpos( implode( ' ', array_column( $fresh['major_issues'], 'title' ) ), 'Owner confirmation · backup' ) );
    delete_option( 'uask_audit_confirmations' );
    assert( $requests === $before, 'Reporting dispatched new HTTP probes.' );
    p2_pass( 'Owner confirmation refresh without new HTTP requests' );
    p2_pass( '201st item visible, 200/201 reachable, 200 articles, critical override and identical read-only dashboard and export evidence' );
    p2_pass( 'Translated contact role, XML index and child, rendered 503 link, bot 429, fake HTML seller file, absent AAAA and missing page' );
    foreach ( array( 'https', 'http', 'www', 'rest' ) as $kind ) {
        assert( 'pass' === $by_type[ $kind ][0]['status'], $kind . ' ' . wp_json_encode( $by_type[ $kind ] ) );
    }
    assert( 2 === count( $by_type['www'][0]['chain'] ) && 'HIT' === $state['headers']['cache'] );
    $forbidden = UASK_Audit_Probes::probe( $state, array( 'link', home_url( '/forbidden/' ), 0, 'Desktop-Ref' ) );
    assert( 403 === $forbidden['code'] && 'fix' === $forbidden['status'] );
    p2_pass( 'HTTPS, HTTP and www redirects, REST routes, cache header and denied link 403' );
    $GLOBALS['soft'] = true;
    $row = UASK_Audit_Probes::probe( $state, array( 'missing', home_url( '/uask-check-missing-test/' ), 0, 'Desktop-Ref' ) );
    assert( 'fix' === $row['status'] );
    $before = $requests;
    assert( is_wp_error( UASK_Audit_Probes::request( home_url( '/out/' ) ) ) && $before + 1 === $requests );
    do_action( 'uask_bg_deepscan_tick' );
    assert( $s['cursor'] === UASK_Deep_Health::get_snapshot()['state']['cursor'] );
    wp_update_post( array( 'ID' => $tail, 'post_title' => 'Reviewed' ) );
    assert( UASK_Readiness_Audit::run_audit()['coverage']['stale'] );
    assert( ! isset( UASK_Deep_Health::get_snapshot()['report']['overall_score'] ) );
    p2_pass( '64M PHP ceiling, separate-request resume, soft 404, external redirect stopped, duplicate tick and stale edit' );
    exit;
}
exit( 3 );
