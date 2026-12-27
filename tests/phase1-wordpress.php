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
$slug = 'universal-adsense-kit/universal-adsense-kit.php';
$mu   = WPMU_PLUGIN_DIR . '/uask-runtime.php';

function p1_run( $stage, $expected = '', $recovery = '' ) {
    $r = UASK_Cleanup::run_cleanup( $stage, $recovery );
    if ( '' !== $expected ) {
        assert( is_wp_error( $r ) && false !== stripos( $r->get_error_message(), $expected ), is_wp_error( $r ) ? $r->get_error_message() : 'Unexpected success' );
    } else {
        assert( ! is_wp_error( $r ), is_wp_error( $r ) ? $r->get_error_message() : '' );
        assert( $r['before'] === $r['after'] && 'complete' === $r['state'] );
    }
    return $r;
}
function p1_post( $title, $body, $type = 'page' ) {
    $id = wp_insert_post( array( 'post_title' => $title, 'post_type' => $type, 'post_content' => $body, 'post_status' => 'publish' ), true );
    assert( is_int( $id ) && $id > 0 );
    return $id;
}
function p1_ok( $text ) {
    echo "PASS {$text}\n";
}
if ( 'seed' === $mode ) {
    switch_theme( 'advantage-press' );
    assert( 'advantage-press' === get_stylesheet() );
    update_option( 'uask_site_language', 'ur' );
    update_option( 'uask_site_profile', array( 'niche' => 'gardening' ) );
    $privacy = get_post( get_option( 'wp_page_for_privacy_policy' ) );
    assert( $privacy && 'draft' === $privacy->post_status );
    $site = array(
        'privacy' => $privacy->ID,
        'map' => p1_post( 'Translated directory', '[uask_sitemap]' ),
        'contact' => p1_post( 'Reach the gardener', '[uask_contact_form]' ),
        'post' => p1_post( 'Local plant notes', 'The first seedling appeared on Saturday.', 'post' ),
    );
    update_option( 'p1_ids', $site );
    update_option( 'uask_redirects_301', array( '/previous-location' => get_permalink( $site['post'] ) ) );
    update_option( 'uask_api_settings', array( 'internal_test' => 'private-fixture' ), false );
    update_option( 'uask_detector_endpoint', 'https://example.test/fixture' );
    update_option( 'uask_deepscan_report', array( 'overall_score' => 81 ) );
    update_post_meta( $site['post'], '_uask_writer_session', 'fixture' );
    assert( 0 === UASK_Cleanup_Review::inbox_count() );
    $wpdb->insert( UASK_Contact_Form::table_name(), array(
        'sender_name' => 'Local', 'sender_email' => 'example@example.test', 'subject' => 'Test subject',
        'message' => 'Private test inquiry', 'created_at' => current_time( 'mysql' ),
    ) );
    assert( 1 === UASK_Cleanup_Review::inbox_export()['count'] );
    echo wp_json_encode( $site );
    exit;
}
$ids = get_option( 'p1_ids' );
if ( 'guards' === $mode ) {
    wp_set_current_user( 0 );
    p1_run( 'stage1', 'authorized' );
    wp_set_current_user( 1 );
    add_filter( 'file_mod_allowed', '__return_false' );
    p1_run( 'stage1', 'authorized' );
    remove_filter( 'file_mod_allowed', '__return_false' );
    foreach ( array( 'uask_operation_lease', 'uask_scan_lease', 'uask_merge_lease', 'uask_writer_lease' ) as $key ) {
        $lock = UASK_AdSense_SEO::claim_lease( $key, 120 );
        assert( $lock );
        p1_run( 'stage2', 'another operation' );
        UASK_AdSense_SEO::release_lease( $key, $lock );
    }
    foreach ( array( 'uask_merge_recovery', 'uask_writer_pending', 'uask_deepscan_state', 'uask_launch_cats_opt_1' ) as $key ) {
        update_option( $key, array( 'running' => true ) );
        p1_run( 'stage2', 'uask_launch_cats_opt_1' === $key ? 'unfinished' : 'pending' );
        assert( get_option( $key ) );
        delete_option( $key );
    }
    p1_ok( 'permissions, file mods, competing leases, pending setup / scan / writer / merge' );
    p1_run( 'stage3', 'built-in form' );
    assert( ! file_exists( $mu ) && '[uask_contact_form]' === get_post_field( 'post_content', $ids['contact'] ) );
    update_option( 'widget_text', array( 'test' => '[uask_contact_form]' ) );
    $block = p1_post( 'Test pattern', '[uask_contact_form foo="a"]', 'wp_block' );
    update_post_meta( $ids['post'], '_test_layout', '[uask_contact_form]' );
    $found = UASK_Cleanup_Review::inventory();
    assert( 4 === count( $found['placements']['uask_contact_form'] ) );
    delete_option( 'widget_text' );
    wp_delete_post( $block, true );
    delete_post_meta( $ids['post'], '_test_layout' );
    p1_ok( 'renamed contact page, reusable block, widget and metadata detected' );
    $foreign = UASK_PATH . 'bundled/foreign.txt';
    assert( ! file_exists( $foreign ) );
    file_put_contents( $foreign, 'retain' );
    p1_run( 'stage1', 'unlisted' );
    assert( 'retain' === file_get_contents( $foreign ) );
    unlink( $foreign );
    $snap = new ReflectionMethod( 'UASK_Cleanup', 'portable_snapshot' );
    $snap->setAccessible( true );
    update_option( 'uask_seo_settings', array( 'forward_email' => 'private@example.test', 'ad_slot_header' => 'private-fixture' ) );
    $portable = wp_json_encode( $snap->invoke( null ) );
    assert( false === strpos( $portable, 'private' ) );
    delete_option( 'uask_seo_settings' );
    p1_ok( 'foreign package file, redacted export' );
}
if ( 'forms' === $mode ) {
    wp_update_post( array( 'ID' => $ids['contact'], 'post_content' => '[contact-form-7 id="123"]' ) );
    p1_run( 'stage3', 'Contact Form 7' );
    wp_update_post( array( 'ID' => $ids['contact'], 'post_content' => 'Independent test contact route.' ) );
    p1_run( 'stage3', 'Privacy Policy' );
    assert( 'draft' === get_post_status( $ids['privacy'] ) );
    wp_update_post( array( 'ID' => $ids['privacy'], 'post_status' => 'publish', 'post_content' => 'Synthetic privacy page for isolated checks only.' ) );
    p1_ok( 'missing CF7 blocked, private policy draft retained, published only by fixture owner' );
}
if ( 'one' === $mode ) {
    p1_run( 'stage1' );
    assert( ! UASK_Cleanup::get_status()['has_setup_files'] && file_exists( UASK_PATH . 'includes/class-article-writer.php' ) );
    p1_run( 'stage1', 'already' );
    p1_ok( 'stage 1 removes setup, retains writer, rejects replay' );
}
if ( 'two' === $mode ) {
    assert( class_exists( 'UASK_Article_Writer' ) && class_exists( 'UASK_Readiness_Audit' ) && ! class_exists( 'UASK_Setup_Wizard' ) );
    wp_schedule_single_event( time() + 3600, 'uask_bg_deepscan_tick' );
    p1_run( 'stage2' );
    assert( ! wp_next_scheduled( 'uask_bg_deepscan_tick' ) && ! get_option( 'uask_api_settings' ) && ! get_option( 'uask_deepscan_report' ) );
    assert( ! get_option( 'uask_detector_endpoint' ) && '' === get_post_meta( $ids['post'], '_uask_writer_session', true ) );
    assert( get_option( 'uask_pre_cleanup_snapshot' ) && get_option( 'uask_previous_cleanup_snapshot' ) );
    p1_ok( 'stage 2 purges finished tools and cron, keeps two settings snapshots' );
}
if ( 'lean' === $mode ) {
    assert( ! class_exists( 'UASK_Article_Writer' ) && ! class_exists( 'UASK_Readiness_Audit' ) && class_exists( 'UASK_Indexing' ) );
    assert( 1 === UASK_Cleanup_Review::inbox_count() && shortcode_exists( 'uask_contact_form' ) );
    p1_run( 'stage3', 'built-in form' );
    p1_ok( 'cold Stage 2 boot, contact form, inbox and IndexNow' );
}
if ( 'three' === $mode ) {
    $job = p1_run( 'stage3' );
    assert( $job['independent']['privacy'] === 200 && $job['mu']['target'] === hash_file( 'sha256', $mu ) );
    assert( ! file_exists( UASK_PATH ) && ! is_plugin_active( $slug ) && 1 === UASK_Cleanup_Review::inbox_count() );
    p1_ok( 'stage 3 independent response, regular directory removed, inbox rows kept' );
}
if ( 'mu' === $mode ) {
    assert( ! class_exists( 'UASK_Plugin' ) && ! class_exists( 'UASK_Indexing' ) && ! class_exists( 'UASK_AI_Writer' ) );
    assert( shortcode_exists( 'uask_sitemap' ) && ! shortcode_exists( 'uask_contact_form' ) );
    assert( 'ur' === UASK_Languages::current_lang() && '3.2.4' === UASK_VERSION );
    assert( '[uask_sitemap]' === get_post_field( 'post_content', $ids['map'] ) );
    assert( get_option( 'ap_standalone_seo' ) && ! get_option( 'uask_api_settings' ) && get_option( 'uask_redirects_301' ) );
    $new = p1_post( 'Dynamic garden update', 'Editor test.', 'post' );
    $cat = wp_insert_term( 'Garden fixture', 'category' );
    wp_set_post_categories( $new, array( $cat['term_id'] ) );
    wp_update_term( $cat['term_id'], 'category', array( 'name' => 'Renewed test garden' ) );
    $html = do_shortcode( '[uask_sitemap]' );
    assert( false !== strpos( $html, 'Dynamic garden update' ) && false !== strpos( $html, 'Renewed test garden' ) );
    wp_update_post( array( 'ID' => $new, 'post_title' => 'Revised plant update' ) );
    assert( false !== strpos( do_shortcode( '[uask_sitemap]' ), 'Revised plant update' ) );
    wp_update_post( array( 'ID' => $new, 'post_status' => 'draft' ) );
    assert( false === strpos( do_shortcode( '[uask_sitemap]' ), 'Revised plant update' ) );
    p1_ok( 'independent cold MU, language, preserved redirects, publish/edit/unpublish and category rename' );
}
if ( 'reinstalled' === $mode ) {
    assert( class_exists( 'UASK_Plugin' ) && class_exists( 'UASK_Article_Writer' ) && class_exists( 'UASK_Setup_Wizard' ) );
    assert( 1 === UASK_Cleanup_Review::inbox_count() );
    $hits = 0;
    foreach ( $GLOBALS['wp_filter']['wp_head']->callbacks as $callbacks ) {
        foreach ( $callbacks as $callback ) {
            if ( array( 'UASK_AdSense_SEO', 'output_head_tags' ) === $callback['function'] ) {
                ++$hits;
            }
        }
    }
    assert( 1 === $hits );
    p1_ok( 'regular reinstall over MU with exactly one head hook and recovered inbox' );
}

if ( 'faults' === $mode ) {
    $foreign = "<?php\n/** Plugin Name: AdVantage Press Lean Runtime (MU) */\n";
    assert( ! file_exists( $mu ) );
    file_put_contents( $mu, $foreign );
    p1_run( 'stage3', 'unknown or edited' );
    assert( file_get_contents( $mu ) === $foreign && is_plugin_active( $slug ) );
    unlink( $mu );
    $stale = static function ( $pre, $args, $url ) {
        if ( false !== strpos( $url, 'uask_probe=' ) ) {
            return array( 'response' => array( 'code' => 200 ), 'body' => 'cached HTML from the regular plugin' );
        }
        return $pre;
    };
    add_filter( 'pre_http_request', $stale, 90, 3 );
    p1_run( 'stage3', 'rolled back' );
    assert( ! file_exists( $mu ) && is_plugin_active( $slug ) );
    assert( false !== strpos( get_option( 'uask_cleanup_journal' )['message'], 'cached' ) );
    remove_filter( 'pre_http_request', $stale, 90 );
    p1_ok( 'unknown MU preserved, stale HTTP 200 rejected and regular plugin restored' );

    $ads = ABSPATH . 'ads.txt';
    assert( ! file_exists( $ads ) );
    $other = 'example.test, other, DIRECT';
    $record = 'google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0';
    $seller = array( 'adsense_pub_id' => 'pub-1234567890123456', 'ads_txt_custom' => $other );
    update_option( 'uask_seo_settings', $seller );
    file_put_contents( $ads, $other . "\n" );
    p1_run( 'stage3', 'seller' );
    assert( $other . "\n" === file_get_contents( $ads ) );
    file_put_contents( $ads, $other . "\n" . $record . "\n" );
    assert( hash_file( 'sha256', $ads ) === UASK_Cleanup_Review::ads() );
    unlink( $ads );
    assert( hash( 'sha256', $record . "\n" . $other . "\n" ) === UASK_Cleanup_Review::ads() );
    delete_option( 'uask_seo_settings' );
    p1_ok( 'stale seller file stops handoff, other seller preserved, physical and virtual root verified' );

    $interrupt = static function ( $new, $old ) {
        if ( 'committed' === ( $new['state'] ?? '' ) ) {
            return $old;
        }
        return $new;
    };
    add_filter( 'pre_update_option_uask_cleanup_journal', $interrupt, 10, 2 );
    p1_run( 'stage3', 'rolled back' );
    assert( is_plugin_active( $slug ) && ! file_exists( $mu ) && file_exists( UASK_FILE ) );
    assert( 'rolled_back' === get_option( 'uask_cleanup_journal' )['state'] );
    remove_filter( 'pre_update_option_uask_cleanup_journal', $interrupt, 10 );
    p1_ok( 'journal commit failure after folder move restored original folder, activation and MU state' );
}
if ( 'recovery' === $mode ) {
    $job = array( 'stage' => 'stage1', 'id' => bin2hex( random_bytes( 16 ) ), 'state' => 'moving' );
    $job += UASK_Cleanup_Files::plan( $job );
    update_option( 'uask_cleanup_journal', $job, false );
    UASK_Cleanup_Files::stage( $job );
    assert( ! UASK_Cleanup::get_status()['has_setup_files'] );
    p1_ok( 'simulated request exit after staging all setup files' );
}
if ( 'resume' === $mode ) {
    $job = get_option( 'uask_cleanup_journal' );
    p1_run( 'recover', 'expired', 'wrong-operation' );
    $res = UASK_Cleanup::run_cleanup( 'recover', $job['id'] );
    assert( 'rolled_back' === $res['state'] && file_exists( UASK_PATH . 'includes/class-setup-wizard.php' ) );
    assert( ! is_dir( UASK_PATH . '.uask-pending' ) );
    p1_ok( 'fresh request recovered journal, restored manifest and rejected stale recovery ID' );
}

if ( 'more' === $mode ) {
    $die = static function () {
        return static function () {
            throw new LogicException( 'Expected refusal' );
        };
    };
    add_filter( 'wp_die_handler', $die );
    foreach ( array( 'expired', 'missing_backup', 'legacy_drop', 'missing_confirmation' ) as $case ) {
        $_REQUEST['_wpnonce'] = 'expired' === $case ? 'invalid' : wp_create_nonce( 'uask_cleanup_action' );
        $_POST = array( 'action' => 'uask_cleanup', 'cleanup_stage' => 'stage2' );
        if ( 'missing_backup' !== $case ) {
            $_POST['verified_backup'] = '1';
        }
        if ( 'legacy_drop' === $case ) {
            $_POST['drop_inbox_table'] = '1';
            $_POST['remove_tools'] = '1';
        }
        try {
            UASK_Cleanup::handle_cleanup_action();
            assert( false );
        } catch ( LogicException $e ) {
            assert( 'Expected refusal' === $e->getMessage() );
        }
        assert( file_exists( UASK_PATH . 'includes/class-setup-wizard.php' ) && 1 === UASK_Cleanup_Review::inbox_count() );
    }
    remove_filter( 'wp_die_handler', $die );
    $_POST = array();
    p1_ok( 'invalid nonce, missing backup/tool consent and legacy inbox deletion request refused' );
    $path = UASK_PATH . 'includes/class-adsense-seo.php';
    $original = file_get_contents( $path );
    foreach ( array(
        'uask_mu_src' => str_replace( '/* UASK_FULL_ADMIN_END */', '', $original ),
        'uask_mu_parse' => $original . "\nfunction broken(",
        'uask_mu_size' => $original . "\n" . str_repeat( ' ', 8 ) . "\$test='" . str_repeat( 'x', 40000 ) . "';",
        'uask_mu_dependency' => $original . "\nrequire UASK_PATH . 'removed-file.php';",
    ) as $expected => $variant ) {
        try {
            file_put_contents( $path, $variant );
            $out = UASK_Cleanup::build_mu_runtime_code();
            assert( is_wp_error( $out ) && $expected === $out->get_error_code(), $expected );
        } finally {
            file_put_contents( $path, $original );
        }
    }
    p1_ok( 'missing marker, invalid PHP, oversized MU and removed-file dependency rejected' );
    $plan = array( 'stage' => 'stage1', 'id' => bin2hex( random_bytes( 16 ) ) );
    $plan += UASK_Cleanup_Files::plan( $plan );
    $third = array_keys( $plan['files'] )[2];
    $marker = UASK_PATH . '.uask-pending/';
    mkdir( $marker );
    mkdir( $marker . 'includes' );
    $list = array_slice( $plan['files'], 0, 2, true );
    foreach ( $list as $file => $hash ) {
        if ( ! is_dir( dirname( $marker . $file ) ) ) {
            mkdir( dirname( $marker . $file ) );
        }
        assert( rename( UASK_PATH . $file, $marker . $file ) );
    }
    $saved = file_get_contents( UASK_PATH . $third );
    file_put_contents( UASK_PATH . $third, $saved . "\n" );
    try {
        UASK_Cleanup_Files::rollback( $plan );
        assert( false );
    } catch ( RuntimeException $e ) {
        assert( file_get_contents( UASK_PATH . $third ) === $saved . "\n" );
    } finally {
        file_put_contents( UASK_PATH . $third, $saved );
    }
    UASK_Cleanup_Files::rollback( $plan );
    foreach ( $plan['files'] as $file => $hash ) {
        assert( hash_file( 'sha256', UASK_PATH . $file ) === $hash );
    }
    p1_ok( 'partial moves restored, concurrent human file change left intact, retry verified' );
}

if ( 'public' === $mode ) {
    wp_set_current_user( 0 );
    assert( false !== strpos( UASK_Languages::filter_language_attributes( 'lang="en-US"' ), 'en-US' ) );
    foreach ( array( $ids['map'], $ids['post'], $ids['privacy'] ) as $id ) {
        $url  = get_permalink( $id );
        $resp = wp_safe_remote_get( $url, array( 'redirection' => 0 ) );
        assert( 200 === wp_remote_retrieve_response_code( $resp ) );
        $body = wp_remote_retrieve_body( $resp );
        assert( false !== strpos( $body, 'dir="rtl"' ) && false !== strpos( $body, 'lang="ur' ) );
        assert( false === strpos( $body, 'uask-check-' ) && false === strpos( $body, '[uask_sitemap]' ) );
        assert( false === strpos( $body, 'pagead2.googlesyndication.com/pagead/js/adsbygoogle' ) );
        if ( $id === $ids['map'] ) {
            assert( false !== strpos( $body, 'Local plant notes' ) );
        }
        if ( $id === $ids['post'] ) {
            assert( false !== strpos( $body, 'application/ld+json' ) && false !== strpos( $body, 'og:title' ) );
        }
    }
    $resp = wp_safe_remote_get( home_url( '/previous-location' ), array( 'redirection' => 0 ) );
    assert( 301 === wp_remote_retrieve_response_code( $resp ) );
    $txt = wp_safe_remote_get( home_url( '/llms.txt' ), array( 'redirection' => 0 ) );
    assert( 200 === wp_remote_retrieve_response_code( $txt ) && false !== strpos( wp_remote_retrieve_body( $txt ), 'Local plant notes' ) );
    p1_ok( 'anonymous HTTP checks for Urdu RTL, public pages, live sitemap, JSON-LD, OG, absent ad loader, llms.txt and 301' );
}
if ( 'protected' === $mode ) {
    foreach ( array( 'post', 'page' ) as $type ) {
        $id = p1_post( 'Private plant identifier', 'Protected text', $type );
        wp_update_post( array( 'ID' => $id, 'post_password' => wp_generate_password( 20, false ) ) );
    }
    assert( false === strpos( do_shortcode( '[uask_sitemap]' ), 'Private plant identifier' ) );
    p1_ok( 'dynamic sitemap excludes password-protected pages and posts' );
}
if ( 'legacy' === $mode ) {
    assert( class_exists( 'UASK_Plugin' ) && ! class_exists( 'UASK_Setup_Wizard' ) );
    ob_start();
    do_action( 'admin_notices' );
    $notices = ob_get_clean();
    assert( false !== strpos( $notices, 'earlier Stage 3 runtime' ) );
    p1_run( 'stage3', 'authorized' );
    p1_ok( 'v2.2.0 MU conflict gives the legacy warning and refuses cleanup' );
}
if ( 'installed_again' === $mode ) {
    $job = get_option( 'uask_cleanup_journal' );
    assert( 'stage3' === $job['stage'] && 'complete' === $job['state'] );
    if ( $job['mu']['previous'] && $job['mu']['previous'] !== $job['mu']['target'] ) {
        assert( $job['mu']['previous'] === hash_file( 'sha256', UASK_Cleanup_Files::previous_path( $job ) ) );
        p1_ok( 'previous owned MU backup verified' );
    }
    $job['state'] = 'committed';
    update_option( 'uask_cleanup_journal', $job, false );
    update_option( 'uask_api_settings', array( 'fixture' => 'new-install' ), false );
    $closed = UASK_Cleanup::run_cleanup( 'recover', $job['id'] );
    assert( ! is_wp_error( $closed ) && 'reinstalled' === $closed['state'] && get_option( 'uask_api_settings' )['fixture'] === 'new-install' );
    p1_ok( 'post-commit recovery after reinstall preserves newly saved settings' );
}

if ( 'receipt' === $mode ) {
    $_REQUEST['_wpnonce'] = wp_create_nonce( 'uask_cleanup_action' );
    $_POST = array(
        'action'           => 'uask_cleanup',
        'cleanup_stage'    => 'stage3',
        'verified_backup'  => '1',
        'remove_tools'     => '1',
        'verified_contact' => '1',
    );
    ob_start();
    // Inspect the response before WordPress flushes all output buffers at priority 1.
    add_action( 'shutdown', static function () use ( $mu ) {
        $payload = ob_get_clean();
        $receipt = json_decode( $payload, true );
        assert( is_array( $receipt ) && 'complete' === $receipt['state'] && 'stage3' === $receipt['stage'] );
        assert( $receipt['before'] === $receipt['after'] && 1 === $receipt['inbox_rows'] );
        assert( 200 === $receipt['independent']['privacy'] && $receipt['mu']['target'] === hash_file( 'sha256', $mu ) );
        assert( false === strpos( $payload, 'private-fixture' ) && false === strpos( $payload, 'Private test inquiry' ) );
        assert( ! file_exists( UASK_PATH ) );
        p1_ok( 'authenticated Stage 3 handler returned a complete matched JSON receipt and kept private values out' );
    }, 0 );
    UASK_Cleanup::handle_cleanup_action();
    assert( false, 'Expected a receipt download followed by exit.' );
}
