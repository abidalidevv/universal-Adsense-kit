<?php
/** Run only inside an isolated disposable WordPress, one process per mode. */
if ( 'cli' !== PHP_SAPI || 'YES' !== getenv( 'UASK_DISPOSABLE_TEST' ) || 1 !== (int) ini_get( 'zend.assertions' ) ) { exit( 1 ); }
$mode = $argv[2] ?? '';
if ( in_array( $mode, array( 'setup', 'handoff' ), true ) ) { define( 'WP_ADMIN', true ); }
$_SERVER['HTTP_HOST'] = substr( getenv( 'BASE' ), 7 );
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require $argv[1];
if ( 'local' !== wp_get_environment_type() || 'uaskml' !== DB_NAME || 'lab_' !== $wpdb->prefix || ! WP_HTTP_BLOCK_EXTERNAL
    || ! DISABLE_WP_CRON || '127.0.0.1' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! is_file( ABSPATH . '.uask-disposable' ) ) {
    exit( 2 );
}
assert( '3.2.7' === UASK_VERSION );
if ( is_admin() ) {
    require_once ABSPATH . 'wp-admin/includes/admin.php';
    wp_set_current_user( 1 );
}
if ( 'setup' === $mode ) {
    foreach ( get_posts( array( 'numberposts' => -1 ) ) as $sample ) {
        wp_update_post( array( 'ID' => $sample->ID, 'post_status' => 'draft' ) );
    }
    switch_theme( 'advantage-press' );
    assert( 'advantage-press' === get_stylesheet() );
    $parse = new ReflectionMethod( 'UASK_Setup_Wizard', 'parse_wizard_request' );
    $save = new ReflectionMethod( 'UASK_Setup_Wizard', 'save_categories' );
    $names = new ReflectionMethod( 'UASK_Autopilot', 'category_names' );
    foreach ( array( $parse, $save, $names ) as $m ) { $m->setAccessible( true ); }
    foreach ( UASK_Languages::get_supported_languages() as $lang => $meta ) {
        foreach ( UASK_Niche_Blueprints::get_niches() as $key => $cfg ) {
            $pool = array_keys( UASK_Languages::category_catalog( $key, $lang, 'Solar' ) );
            assert( $names->invoke( null, $key, $lang, 'Solar' ) === $pool );
            $_POST = wp_slash( array( 'email' => 'test@example.test', 'site_language' => $lang, 'niche' => $key,
                'custom_niche' => 'Solar', 'selected_cats' => array_slice( $pool, 0, 5 ) ) );
            $req = $parse->invoke( null );
            assert( ! is_wp_error( $req ) && $req['all_cats'] === array_slice( $pool, 0, 5 ), "$lang/$key" );
        }
    }
    echo "PASS 140 catalogs match server selection and Autopilot\n";
    $_POST['site_language'] = 'hi';
    assert( is_wp_error( $parse->invoke( null ) ) );
    $_POST['site_language'] = 'ur';
    $_POST['niche'] = 'gardening';
    assert( is_wp_error( $parse->invoke( null ) ) );
    $pool = array_keys( UASK_Languages::category_catalog( 'gardening', 'ur' ) );
    $_POST['selected_cats'] = array_slice( $pool, 0, 3 );
    $_POST['custom_cats_csv'] = $pool[0];
    assert( is_wp_error( $parse->invoke( null ) ) );
    $_POST['custom_cats_csv'] = 'گلاب،  گلاب ، مقامی پھول';
    $req = $parse->invoke( null );
    assert( 5 === count( $req['all_cats'] ) );
    $id = wp_insert_term( $pool[0], 'category', array( 'description' => 'میری تفصیل', 'slug' => 'keep-this' ) )['term_id'];
    $post = wp_insert_post( array( 'post_title' => 'باغ 2026', 'post_status' => 'draft', 'post_category' => array( $id ) ) );
    $_POST['cat_descriptions_json'] = wp_slash( wp_json_encode( array( $pool[0] => 'replace', $pool[1] => 'سبزیاں اگانے کے طریقے' ) ) );
    $ids = $save->invoke( null, $req );
    assert( ! is_wp_error( $ids ) && $ids === $save->invoke( null, $req ) && $ids[ $pool[0] ] === $id );
    assert( get_term( $id )->slug === 'keep-this' && get_term( $id )->description === 'میری تفصیل' );
    assert( 'سبزیاں اگانے کے طریقے' === get_term( $ids[ $pool[1] ] )->description );
    assert( in_array( $id, wp_get_post_categories( $post ), true ) );
    update_option( 'uask_site_language', 'ur' );
    assert( 'lang="en-US"' === UASK_Languages::filter_language_attributes( 'lang="en-US"' ) );
    $page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish',
        'post_title' => 'باغبانی 2026 — ' . str_repeat( 'پھول', 28 ),
        'post_content' => '<p>قیمت 12.50 € <bdi dir="ltr">https://example.test/a?x=27</bdi>، مزید <code>v2.3.3</code></p>' ) );
    assert( $page > 0 );
    echo "PASS stale or unsupported input blocked, Urdu deduplication, term ID, slug, descriptions, assignment and admin isolation\n";
    echo "PAGE=$page\n";
    exit;
}
if ( 'handoff' === $mode ) {
    $code = UASK_Cleanup::build_mu_runtime_code();
    assert( is_string( $code ) && strlen( $code ) <= 102400 && false === strpos( $code, 'category_catalog' ) );
    $mu = WPMU_PLUGIN_DIR . '/uask-runtime.php';
    assert( ! file_exists( $mu ) && strlen( $code ) === file_put_contents( $mu, $code ) );
    deactivate_plugins( 'universal-adsense-kit/universal-adsense-kit.php', true );
    echo "PASS generated isolated MU\n";
    exit;
}
assert( 'regular' === $mode || 'mu' === $mode );
assert( ( 'regular' === $mode ) === class_exists( 'UASK_Plugin' ) );
assert( '3.2.7' === AP_THEME_VERSION );
assert( 'با' === ap_text_initials( 'باغ' ) );
$results = array();
foreach ( UASK_Languages::get_supported_languages() as $code => $spec ) {
    update_option( 'uask_site_language', $code );
    $dir = $spec['rtl'] ? 'rtl' : 'ltr';
    $tag = $spec['bcp47'];
    $attrs = UASK_Languages::filter_language_attributes( 'dir="rtl" lang=\'de\' xml:lang="fr" data-lang="stay"' );
    assert( 'data-lang="stay" lang="' . $tag . '" xml:lang="' . $tag . '" dir="' . $dir . '"' === $attrs, $attrs );
    $words = UASK_Languages::get_strings_for( $code );
    $map = UASK_AdSense_SEO::render_html_sitemap();
    assert( false !== strpos( $map, esc_html( $words['no_posts'] ) ), $code . ' ' . wp_strip_all_tags( $map ) );
    foreach ( array( 'search', 'nav', 'close', 'skip', 'related', 'not_found_title' ) as $key ) {
        assert( $words[ $key ] === ap_t( $words[ $key ], $key ) );
    }
    // Tokenized MU source can differ in whitespace between block-level tags.
    $results[ $code ] = array( $attrs, $words, preg_replace( '/>\s+</', '><', trim( $map ) ) );
    if ( 'regular' === $mode ) {
        update_option( 'fixture_ml_' . $code, $results[ $code ] );
    } else {
        $original = get_option( 'fixture_ml_' . $code );
        foreach ( $results[ $code ] as $i => $value ) {
            if ( $original[ $i ] !== $value ) {
                $a = serialize( $original[ $i ] );
                $b = serialize( $value );
                $ix = strspn( $a ^ $b, "\0" );
                assert( false, $code . '/' . $i . ' ' . substr( $a, $ix, 130 ) . ' vs ' . substr( $b, $ix, 130 ) );
            }
        }
    }
    if ( 'regular' === $mode ) {
        foreach ( array( 'error' => 'cf_error', 'rate' => 'cf_rate', 'sent' => 'cf_sent' ) as $status => $key ) {
            $_GET['uask_cf'] = $status;
            $form = do_shortcode( '[uask_contact_form]' );
            assert( false !== strpos( $form, 'en' === $code ? substr( $words[ $key ], 0, 15 ) : esc_html( $words[ $key ] ) ) && false !== strpos( $form, esc_html( $words['cf_send'] ) ), "$code/$key" );
        }
    }
}
update_option( 'uask_site_language', 'en' );
// Core accepts only installed language packs. Inject this regional preference in the offline fixture.
$british = static function () { return 'en_GB'; };
add_filter( 'pre_option_WPLANG', $british );
assert( 'en-GB' === UASK_Languages::public_tag() );
remove_filter( 'pre_option_WPLANG', $british );
assert( 'en-US' === UASK_Languages::public_tag() );
update_option( 'uask_site_language', 'ur' );
echo 'PASS ' . $mode . ' 10 locales with regional English. Digest ' . hash( 'sha256', serialize( $results ) ) . "\n";
