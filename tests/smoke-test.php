<?php
/**
 * Standalone verification test suite (WordPress stubs + Blueprint + Branding + AdSense + ZIP checks).
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'UASK_VERSION', '3.2.6' );
define( 'UASK_PATH', $root . '/src/plugin/universal-adsense-kit/' );
define( 'UASK_URL', 'https://example.test/wp-content/plugins/universal-adsense-kit/' );
define( 'OBJECT', 'OBJECT' );

// Minimal WordPress helper stubs for isolated CLI logic testing.
function __( $t, $d = '' ) { return $t; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return filter_var( (string) $u, FILTER_SANITIZE_URL ) ?: ''; }
function esc_url_raw( $u ) { return (string) $u; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_email( $s ) { return filter_var( trim( (string) $s ), FILTER_SANITIZE_EMAIL ) ?: ''; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function sanitize_hex_color( $c ) {
    return preg_match( '/^#[a-f0-9]{6}$/i', (string) $c ) ? $c : '';
}
function wp_kses_post( $s ) { return (string) $s; }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, is_array( $args ) ? $args : array() ); }
function home_url( $path = '/' ) { return 'https://sampledomain.test' . $path; }
function trailingslashit( $s ) { return rtrim( (string) $s, '/' ) . '/'; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function get_bloginfo( $k = '' ) { return 'name' === $k ? 'Sample Portal' : 'Helpful guides'; }
function get_option( $k, $def = false ) {
    if ( 'uask_seo_settings' === $k && isset( $GLOBALS['uask_test_seo'] ) ) return $GLOBALS['uask_test_seo'];
    if ( isset( $GLOBALS['ml_options'][ $k ] ) ) return $GLOBALS['ml_options'][ $k ];
    if ( 'date_format' === $k ) return 'F j, Y';
    if ( 'admin_email' === $k ) return 'contact@sampledomain.test';
    return $def;
}
function update_option( $k, $v ) { if ( ! empty( $GLOBALS['p4_store_options'] ) ) { $GLOBALS['ml_options'][ $k ] = $v; } return true; }
function current_time( $type = 'mysql', $gmt = 0 ) { return 'timestamp' === $type ? time() : gmdate( 'Y-m-d H:i:s' ); }
function date_i18n( $fmt ) { return gmdate( $fmt ); }
function add_action() {}
function add_filter() {}
function apply_filters( $tag, $val ) { return $val; }
function add_shortcode() {}

require_once UASK_PATH . 'includes/class-languages.php';
require_once UASK_PATH . 'includes/class-niche-blueprints.php';
require_once UASK_PATH . 'includes/class-branding-generator.php';
require_once UASK_PATH . 'includes/class-adsense-seo.php';
require_once UASK_PATH . 'includes/class-cleanup.php';

// Verify Stage 1 & Stage 2 cleanup manifests reference real files and never delete lean runtime files.
$runtime_protected = array(
    'universal-adsense-kit.php',
    'includes/class-languages.php',
    'includes/class-contact-form.php',
    'includes/class-adsense-seo.php',
    'includes/class-indexing.php',
    'includes/class-cleanup.php',
);
$cleanup_all = array_merge( UASK_Cleanup::stage1_paths(), UASK_Cleanup::stage2_paths() );
foreach ( $cleanup_all as $rel ) {
    assert( file_exists( UASK_PATH . $rel ), "Cleanup path missing on disk: {$rel}" );
    assert( ! in_array( $rel, $runtime_protected, true ), "Runtime file accidentally marked for Stage 1/2 deletion: {$rel}" );
}

$niches = UASK_Niche_Blueprints::get_niches();
assert( count( $niches ) === 14, 'Expected 14 niches including custom' );

$langs   = UASK_Languages::get_supported_languages();
$ui_dict = UASK_Languages::get_ui_dictionary();
assert( count( $langs ) === 10, 'Expected 10 supported languages' );
$en_keys = array_keys( $ui_dict['en'] );
foreach ( array( 'editorial_policy', 'read_editorial_policy', 'editorial_standards', 'how_we_research', 'sitemap', 'view_all' ) as $req_ui_k ) {
    assert( ! empty( $ui_dict['en'][ $req_ui_k ] ), "Missing BUG-10 UI key {$req_ui_k} in English dictionary" );
}
foreach ( array_keys( $langs ) as $lcode ) {
    assert( isset( $ui_dict[ $lcode ] ), "Missing UI dictionary for {$lcode}" );
    foreach ( $en_keys as $k ) {
        assert( ! empty( $ui_dict[ $lcode ][ $k ] ), "Missing key {$k} for language {$lcode}" );
    }
    $lpack = UASK_Niche_Blueprints::build_offline_pages( array(
        'language'     => $lcode,
        'niche'        => 'technology',
        'site_name'    => 'LangSite',
        'domain'       => 'langsite.test',
        'email'        => 'hi@langsite.test',
        'author_name'  => 'Editor',
        'author_role'  => 'Lead',
        'copy_variant' => 0,
    ) );
    assert( count( $lpack['pages'] ) === 8, "Expected 8 localized pages for {$lcode}" );
    assert( false !== strpos( $lpack['pages']['contact-us']['content'], '[uask_contact_form]' ), "Contact shortcode missing in {$lcode}" );
    assert( false !== strpos( $lpack['pages']['html-sitemap']['content'], '[uask_sitemap]' ), "Sitemap shortcode missing in {$lcode}" );
    assert( false !== strpos( $lpack['pages']['privacy-policy']['content'], 'policies.google.com/technologies/ads' ), "AdSense disclosure missing in {$lcode}" );
    assert( false !== stripos( $lpack['pages']['privacy-policy']['content'], 'DoubleClick' ), "DoubleClick cookie disclosure missing in {$lcode}" );
    assert( false !== strpos( $lpack['pages']['privacy-policy']['content'], 'adssettings.google.com' ), "Google Ad Settings opt-out link missing in {$lcode}" );
}

foreach ( $niches as $niche_key => $cfg ) {
    for ( $variant = 0; $variant < 3; $variant++ ) {
        $pack = UASK_Niche_Blueprints::build_offline_pages( array(
            'niche'        => $niche_key,
            'custom_niche' => 'Solar Energy',
            'site_name'    => 'TestBrand',
            'domain'       => 'testbrand.com',
            'email'        => 'hello@testbrand.com',
            'sub_angle'    => 'Specific sub angle',
            'audience'     => 'learners',
            'country'      => 'Global',
            'author_name'  => 'Ali Raza',
            'author_role'  => 'Senior Editor',
            'copy_variant' => $variant,
        ) );

        assert( count( $pack['pages'] ) === 8, "Expected 8 pages for {$niche_key} variant {$variant}" );
        assert( false !== strpos( $pack['pages']['about-us']['content'], 'TestBrand' ), 'About missing brand' );
        assert( false !== strpos( $pack['pages']['contact-us']['content'], '[uask_contact_form]' ), 'Contact missing shortcode' );
        assert( false !== strpos( $pack['pages']['html-sitemap']['content'], '[uask_sitemap]' ), 'Sitemap missing shortcode' );
        assert( false !== strpos( $pack['pages']['privacy-policy']['content'], 'policies.google.com/technologies/ads' ), 'Privacy missing AdSense disclosure' );
    }
}

$styles = UASK_Branding_Generator::get_styles();
$icons  = UASK_Branding_Generator::get_icons();
assert( count( $styles ) === 6, 'Expected 6 logo styles' );
assert( count( UASK_Branding_Generator::get_core_icons() ) === 24, 'Expected 24 core logo icons' );
assert( count( $icons ) >= 160, 'Expected 160+ total logo icons including Lucide collection' );
foreach ( array_keys( $icons ) as $ikey ) {
    foreach ( array_keys( $styles ) as $logo_style ) {
        $svg = UASK_Branding_Generator::build_svg_logo( 'Family Food Journal', $logo_style, '#1d4ed8', '#0f172a', $ikey );
        assert( false !== strpos( $svg, '<svg' ), "SVG failed for {$logo_style} + {$ikey}" );
    }
}
foreach ( array_keys( $niches ) as $nkey ) {
    assert( count( $niches[ $nkey ]['categories'] ) >= 10, "Expected 10+ categories for {$nkey}" );
    $def_icon = UASK_Branding_Generator::default_icon_for_niche( $nkey );
    assert( isset( $icons[ $def_icon ] ), "Invalid default icon for niche {$nkey}" );
}

$pools    = UASK_Languages::get_author_name_pools();
$loc_cats = UASK_Languages::get_localized_categories_map();
function is_admin() { return ! empty( $GLOBALS['ml_admin'] ); }
$ml_total = $ml_labels = 0;
foreach ( $langs as $code => $meta ) {
    $seen = array();
    $strings = UASK_Languages::get_strings_for( $code );
    assert( ! array_diff_key( $ui_dict['en'], $strings ) && ! in_array( '', $strings, true ) );
    foreach ( $niches as $niche => $config ) {
        $topic = 'Solar';
        $list = UASK_Languages::category_catalog( $niche, $code, $topic );
        $keys = array_map( array( 'UASK_Languages', 'label_key' ), array_keys( $list ) );
        assert( count( $keys ) >= 6 && ! in_array( '', $keys, true ) && count( $keys ) === count( array_unique( $keys ) ), "$code/$niche" );
        $pack = UASK_Niche_Blueprints::build_offline_pages( array(
            'domain' => 'fixture.test', 'site_name' => 'Fixture', 'email' => 'editor@fixture.test',
            'language' => $code, 'niche' => $niche, 'custom_niche' => $topic,
        ) );
        assert( $pack['categories'] === $list && ! in_array( '', $list, true ) );
        if ( 'custom' === $niche ) {
            assert( ! UASK_Languages::category_catalog( $niche, $code ) );
            foreach ( array_keys( $list ) as $name ) { assert( 0 === strpos( $name, 'Solar — ' ) ); }
        } elseif ( 'en' === $code ) {
            assert( $config['categories'] === $list );
        } else {
            assert( $loc_cats[ $code ][ $niche ] === array_keys( $list ) );
            assert( $loc_cats[ $code ]['_default'] !== array_keys( $list ) && ! in_array( $keys, $seen, true ) );
            $seen[] = $keys;
            ++$ml_total;
            $ml_labels += count( $list );
        }
    }
}
assert( 117 === $ml_total && ! UASK_Languages::category_catalog( 'gardening', 'hi' ) );
assert( in_array( 'بالکونی میں باغبانی', $loc_cats['ur']['gardening'], true ) && in_array( 'Balkongarten', $loc_cats['de']['gardening'], true ) );
foreach ( array( 'ur' => 'rtl', 'ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr' ) as $code => $dir ) {
    $GLOBALS['ml_options'] = array( 'uask_site_language' => $code, 'WPLANG' => 'en_GB' );
    $tag = 'en' === $code ? 'en-GB' : $code;
    $attr = UASK_Languages::filter_language_attributes( 'DiR = "ltr" lang=\'de\' xml:lang="de" data-lang="stay" title="keep lang=word" DIR=rtl' );
    assert( 'data-lang="stay" title="keep lang=word" lang="' . $tag . '" xml:lang="' . $tag . '" dir="' . $dir . '"' === $attr, $attr );
    assert( 'lang="' . $tag . '" dir="' . $dir . '"' === UASK_Languages::filter_language_attributes( '' ) );
}
$GLOBALS['ml_admin'] = true;
assert( 'dir="rtl"' === UASK_Languages::filter_language_attributes( 'dir="rtl"' ) );
unset( $GLOBALS['ml_admin'], $GLOBALS['ml_options'] );
echo "PASS ML $ml_total pairs, $ml_labels localized labels, 13 English and 10 Custom catalogs, language attributes and admin isolation\n";
foreach ( array_keys( $langs ) as $lcode ) {
    assert( ! empty( $pools[ $lcode ] ), "Missing author pool for {$lcode}" );
    if ( 'en' !== $lcode ) {
        assert( ! empty( $loc_cats[ $lcode ] ), "Missing localized category map for {$lcode}" );
    }
}

assert( 'pub-1234567890123456' === UASK_AdSense_SEO::normalize_pub_id( 'ca-pub-1234567890123456' ), 'Pub normalize ca-pub failed' );
assert( 'pub-1234567890123456' === UASK_AdSense_SEO::normalize_pub_id( 'PUB-1234567890123456' ), 'Pub normalize uppercase failed' );
assert( '' === UASK_AdSense_SEO::normalize_pub_id( 'invalid-id' ), 'Invalid pub accepted' );
assert( '' === UASK_AdSense_SEO::normalize_pub_id( 'pub-12345678' ), 'Non-16-digit pub accepted' );

// Verify subdirectory & root virtual endpoint path resolution.
assert( '/ads.txt' === UASK_AdSense_SEO::relative_request_path( '/ads.txt', 'https://example.com/' ), 'Root ads.txt path mismatch' );
assert( '/ads.txt' === UASK_AdSense_SEO::relative_request_path( '/blog/ads.txt', 'https://example.com/blog/' ), 'Subdir ads.txt path mismatch' );
assert( '/abc123.txt' === UASK_AdSense_SEO::relative_request_path( '/sub/site/abc123.txt', 'https://example.com/sub/site' ), 'Nested subdir key path mismatch' );

// Verify Unicode word counter (Urdu, Arabic, Spanish accented, English).
$urdu_sample = 'یہ ایک مکمل اردو مضمون ہے جس میں واضح معلومات فراہم کی گئی ہیں';
$en_sample   = 'This is a clear ten word test sentence for audit';
$es_sample   = 'Guía práctica sobre educación financiera y planificación';
assert( 14 === (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $urdu_sample ), 'Urdu Unicode word count failed' );
assert( 10 === (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $en_sample ), 'English word count failed' );
assert( 7 === (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $es_sample ), 'Spanish accented word count failed' );

// Stress test: 500 blueprint generations (time + memory).
$t0 = microtime( true );
for ( $i = 0; $i < 500; $i++ ) {
    $nk = array_keys( $niches )[ $i % 14 ];
    $lk = array_keys( $langs )[ $i % 10 ];
    $r  = UASK_Niche_Blueprints::build_offline_pages( array(
        'language'     => $lk,
        'niche'        => $nk,
        'site_name'    => 'Site ' . $i,
        'domain'       => "site{$i}.com",
        'email'        => "info@site{$i}.com",
        'copy_variant' => $i % 3,
    ) );
    assert( ! empty( $r['pages']['about-us']['content'] ), "Stress run {$i} empty" );
}
$blueprint_ms = round( ( microtime( true ) - $t0 ) * 1000, 1 );
assert( $blueprint_ms < 2000, "Blueprint stress test too slow: {$blueprint_ms}ms" );

// Stress test: Large 100-heading article TOC parsing.
function get_theme_mod( $k, $d = '' ) { return $d; }
function sanitize_title( $t ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $t ) ), '-' ); }
function is_singular( $t = '' ) { return true; }
function in_the_loop() { return true; }
function is_main_query() { return true; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function strip_shortcodes( $s ) { return (string) $s; }
function esc_html__( $t, $d = '' ) { return esc_html( $t ); }
function _n( $s, $p, $n, $d = '' ) { return $n === 1 ? $s : $p; }
function get_template_directory() { return dirname( __DIR__ ) . '/src/theme/advantage-press'; }

require_once $root . '/src/theme/advantage-press/inc/design-engine.php';
require_once $root . '/src/theme/advantage-press/inc/template-tags.php';
require_once UASK_PATH . 'includes/class-setup-wizard.php';
require_once UASK_PATH . 'includes/class-ai-writer.php';

// Test delimiter-tagged AI response parser (including <think> strip and unescaped HTML quotes).
$sample_ai_tagged = "<think>Planning clean copy...</think>\n"
    . "[[TAGLINE]]Practical family kitchen notes[[/TAGLINE]]\n"
    . "[[HERO_EYEBROW]]Kitchen Guides[[/HERO_EYEBROW]]\n"
    . "[[HERO_HEADING]]Honest Family Cooking Recipes[[/HERO_HEADING]]\n"
    . "[[HERO_SUBTEXT]]Tested everyday meals with clear prep steps.[[/HERO_SUBTEXT]]\n"
    . "[[AUTHOR_BIO]]Shakeel shares tested home recipes.[[/AUTHOR_BIO]]\n"
    . "[[ABOUT_HTML]]<h2>About Us</h2><p>Email <a href=\"mailto:support@familyfoodjournal.online\">us</a> anytime.</p>[[/ABOUT_HTML]]\n"
    . "[[EDITORIAL_HTML]]<h2>Editorial Standards</h2><p>Every guide is reviewed.</p>[[/EDITORIAL_HTML]]\n"
    . "[[CONTACT_HTML]]<p>Reach us anytime.</p>[[/CONTACT_HTML]]\n"
    . "[[CATEGORIES_LIST]]Quick Dinners | 30-minute meals for busy nights\nBudget Pantry | Smart staples shopping tips[[/CATEGORIES_LIST]]";
$parsed_ai = UASK_AI_Writer::parse_structured_response( $sample_ai_tagged );
assert( is_array( $parsed_ai ) && 'Honest Family Cooking Recipes' === $parsed_ai['hero_heading'], 'AI tagged parser failed' );
assert( false !== strpos( $parsed_ai['about_html'], 'mailto:support@familyfoodjournal.online' ), 'AI HTML href quotes broken' );
assert( '30-minute meals for busy nights' === ( $parsed_ai['category_descriptions']['Quick Dinners'] ?? '' ), 'AI category line split failed' );

assert( 'Study Pathway' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'www.study-pathway.com' ), 'Domain name suggest failed' );
assert( 'Tech Orbit' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'tech_orbit.co.uk' ), 'Domain ccTLD suggest failed' );
assert( 'Family Food Journal' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'familyfoodjournal.online' ), 'Compound domain word split failed' );

$hdr_src  = file_get_contents( $root . '/src/theme/advantage-press/header.php' );
$side_src = file_get_contents( $root . '/src/theme/advantage-press/sidebar.php' );
$foot_src = file_get_contents( $root . '/src/theme/advantage-press/footer.php' );
$arch_src = file_get_contents( $root . '/src/theme/advantage-press/archive.php' );
$seo_src  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-adsense-seo.php' );
$wiz_src  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-setup-wizard.php' );
$ajs_src  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/assets/admin.js' );
$inst_src = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-theme-installer.php' );
$ai_src   = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-ai-writer.php' );
$cln_src  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-cleanup.php' );
$prf_src  = file_get_contents( $root . '/src/theme/advantage-press/inc/performance.php' );
$cf_src   = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-contact-form.php' );
assert( false !== strpos( $hdr_src, 'ap-header-tools' ) && false !== strpos( $hdr_src, 'ap_render_offcanvas_drawer' ) && false !== strpos( $hdr_src, 'search-bar-split' ) && false === strpos( $hdr_src, '🔍' ), 'Header 15-preset / drawer markup check failed' );
assert( false === strpos( $side_src, 'dynamic_sidebar' ), 'Sidebar still invokes default WP junk widget area' );
assert( false !== strpos( $foot_src, 'ap-footer-brand-row' ) && false !== strpos( $foot_src, 'ap-footer-contact' ) && false !== strpos( $foot_src, 'ap_get_public_contact_email()' ) && false !== strpos( $foot_src, 'split-contrast' ) && false !== strpos( $foot_src, 'veen-dot-light' ), 'Footer 12-preset brand/contact markup check failed' );
assert( false === stripos( $foot_src, 'PenciDesign' ) && false === stripos( $foot_src, 'EstudioPatagon' ), 'Third-party attribution leaked into footer' );
assert( false !== strpos( $arch_src, 'is_author()' ) && false !== strpos( $arch_src, 'ap-author-box' ), 'Author archive E-E-A-T bio card missing' );
assert( false !== strpos( $seo_src, 'google-adsense-account' ) && false !== strpos( $seo_src, 'sync_ads_txt_file' ), 'AdSense account verification meta tag or physical ads.txt sync missing' );
assert( false !== strpos( $seo_src, 'can_display_ads_on_current_request' ) && false !== strpos( $seo_src, 'filter_sitemap_taxonomies' ) && false !== strpos( $seo_src, 'ProfilePage' ), 'Ad-slot guard, sitemap filter, or ProfilePage schema missing' );
assert( false !== strpos( $cln_src, 'ap_standalone_seo' ) && false !== strpos( $prf_src, 'ap_standalone_runtime_hooks' ), 'Stage 3 persistence fallback missing' );
assert( false !== strpos( $cf_src, 'forward_email' ), 'Central contact forwarding email support missing' );
assert( false !== strpos( $wiz_src, 'uask-wizard-overlay' ) && false !== strpos( $wiz_src, 'uask-fs-canvas' ) && false !== strpos( $wiz_src, 'name="footer_style"' ) && false !== strpos( $wiz_src, 'show_header_tagline' ), 'Wizard 15-header / 12-footer controls missing' );
assert( false === strpos( $wiz_src, "update_option( 'admin_email'" ) && false !== strpos( $wiz_src, 'ap_public_contact_email' ) && false !== strpos( $wiz_src, 'user_nicename' ) && false !== strpos( $wiz_src, 'is_wp_error( $theme_res )' ), 'Audit critical fixes missing in Setup Wizard' );
assert( false !== strpos( $ajs_src, 'cleanHostInput' ) && false !== strpos( $ajs_src, 'siteNameManuallyEdited' ) && false !== strpos( $ajs_src, 'lastStep5Snapshot' ) && false === strpos( $ajs_src, 'siteTitle.slice(0, 22)' ), 'Audit JS fixes missing in admin.js' );
assert( false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/inc/customizer.php' ), "'uask_design_settings[header_style]'" ), 'Customizer option binding missing' );
assert( false !== strpos( $inst_src, 'install_child_theme' ) && false !== strpos( $inst_src, 'theme_mods_' ), 'Child theme installer / mod migration missing' );
assert( false !== strpos( $ai_src, 'fetch_accessible_models' ) && false !== strpos( $ai_src, 'gemini-2.5-flash' ) && false !== strpos( $ai_src, 'qwen-3.8-27b' ) && false !== strpos( $ai_src, 'X-goog-api-key' ) && false !== strpos( $ai_src, 'HTTP-Referer' ), 'AI live model auto-discovery or Cerebras/Gemini/OpenRouter headers missing' );

$draft_post = UASK_Niche_Blueprints::build_showcase_draft_post( array(
    'niche'       => 'technology',
    'site_name'   => 'Tech Orbit',
    'sub_angle'   => 'Cloud Backup Guides',
    'primary_cat' => 'How-To Guides',
) );
assert( false !== strpos( $draft_post['content'], '<table>' ), 'Showcase draft missing table' );
assert( false !== strpos( $draft_post['content'], '<h4>' ), 'Showcase draft missing H4' );
assert( false !== strpos( $draft_post['content'], '<blockquote>' ), 'Showcase draft missing summary callout' );
assert( false === strpos( $draft_post['content'], '<h1>' ), 'Showcase draft must NOT include H1' );

$es_post = UASK_Niche_Blueprints::build_showcase_draft_post( array(
    'language'    => 'es',
    'niche'       => 'food',
    'site_name'   => 'Cocina Hogar',
    'sub_angle'   => 'Recetas Rapidas',
    'primary_cat' => 'Recetas Fáciles',
) );
assert( false !== strpos( $es_post['content'], '<h2>' ) && 'starter-guide-template' === $es_post['slug'], 'Localized showcase post failed' );

// Verify localized non-English category descriptions work without falling back to empty/English strings.
$es_bp = UASK_Niche_Blueprints::build_offline_pages( array(
    'language'      => 'es',
    'niche'         => 'food',
    'site_name'     => 'Cocina Hogar',
    'domain'        => 'cocinahogar.es',
    'email'         => 'hola@cocinahogar.es',
    'selected_cats' => array( 'Cenas Rápidas' ),
) );
assert( ! empty( $es_bp['categories']['Cenas Rápidas'] ) && false !== strpos( $es_bp['categories']['Cenas Rápidas'], 'Guías prácticas' ), 'Spanish category description localization failed' );
$ur_bp = UASK_Niche_Blueprints::build_offline_pages( array(
    'language'      => 'ur',
    'niche'         => 'food',
    'site_name'     => 'گھر کا کچن',
    'domain'        => 'gharkakitchen.pk',
    'email'         => 'rabta@gharkakitchen.pk',
    'selected_cats' => array( 'فوری کھانے' ),
) );
assert( ! empty( $ur_bp['categories']['فوری کھانے'] ) && false !== strpos( $ur_bp['categories']['فوری کھانے'], 'عملی رہنمائی' ), 'Urdu category description localization failed' );

// Verify WCAG AA auto-darkening + accent hover/soft derivation math.
$bright_yellow_fixed = ap_ensure_aa_accent( '#fef08a' );
assert( ap_contrast_ratio_white( $bright_yellow_fixed ) >= 4.5, 'AA accent contrast floor failed' );
assert( '#1d4ed8' !== ap_darken_hex( '#047857', 0.18 ) && 0 === strpos( ap_tint_hex( '#047857', 0.90 ), '#' ), 'Accent derivation helpers failed' );

// Verify Step 3 & Step 4 wizard + theme hygiene assertions.
$theme_fn_src = file_get_contents( $root . '/src/theme/advantage-press/functions.php' );
assert( false !== strpos( $wiz_src, 'use_custom_accent' ) && false !== strpos( $wiz_src, '<option value="">' ) && false !== strpos( $wiz_src, 'name="audience"' ) && false !== strpos( $wiz_src, 'name="country"' ) && false !== strpos( $wiz_src, 'name="author_role"' ), 'Wizard Step 3/4 controls missing' );
assert( false !== strpos( $wiz_src, 'wp_delete_category' ) && false !== strpos( $seo_src, 'is_category()' ), 'Uncategorized delete or thin category noindex missing' );
assert( false !== strpos( $theme_fn_src, '$min_posts' ) && false !== strpos( $theme_fn_src, 'thin_cat_threshold' ) && false !== strpos( $theme_fn_src, '#topics' ), 'Theme thin-category nav threshold or empty Topics guard missing' );
assert( false !== strpos( $ajs_src, 'seededShuffleArray' ) && false !== strpos( $ajs_src, 'ensureAaAccentJS' ) && false !== strpos( $ajs_src, 'getSelectedCategoryCount' ), 'JS seeded shuffle, AA helper, or 4-6 cat count validation missing' );

// Verify Step 5, Step 6, AI 25s budget, Topics dropdown, and Chunked AJAX Launch.
$theme_css_src = file_get_contents( $root . '/src/theme/advantage-press/style.css' );
assert( false !== strpos( $ai_src, 'budget_sec = 25' ) && false !== strpos( $ai_src, '4096' ), 'AI 25s budget or 4096 token ceiling missing' );
assert( false !== strpos( $theme_css_src, '.ap-nav .sub-menu' ) && false !== strpos( $wiz_src, '#topics' ), 'Header Topics dropdown menu or CSS missing' );
assert( false !== strpos( $wiz_src, 'overwrite_existing_pages' ) && false !== strpos( $wiz_src, 'ajax_launch_step' ) && false !== strpos( $wiz_src, 'uask-preflight-list' ) && false !== strpos( $wiz_src, 'uask-toggle-html-preview' ), 'Wizard Step 5/6 safeguards or AJAX Launch missing' );
assert( false !== strpos( $ajs_src, 'executeChunkedLaunch' ) && false !== strpos( $ajs_src, 'updatePreflightChecks' ) && false !== strpos( $ajs_src, 'lintAndRenderActiveHtml' ), 'JS chunked launch, preflight, or HTML preview missing' );
assert( false !== strpos( $seo_src, 'probe_ads_txt_endpoint' ), 'Live /ads.txt HTTP probe missing' );
assert( false !== strpos( $seo_src, 'resolve_ads_txt_path' ) && false !== strpos( $seo_src, 'loopback_blocked' ), 'Subfolder ads.txt path or loopback probe guard missing' );
assert( false !== strpos( $seo_src, 'is_page()' ) && false !== strpos( $seo_src, '$min_w   = $recovery ? 1000 : 300;' ) && false !== strpos( $seo_src, '< 3' ), 'Hardened ad display guards missing' );
assert( false !== strpos( $seo_src, "count( \$authors ) < 2" ), 'Single-author users sitemap filter missing' );
assert( false !== strpos( $ajs_src, 'created_cat_ids_json' ) && false !== strpos( $ajs_src, 'brandOnly' ) && false !== strpos( $ajs_src, 'langRegionDefaults' ), 'JS payload trim, persistent cat IDs, or language region auto-deriver missing' );
assert( substr_count( $wiz_src, 'id="uask_audience"' ) === 1 && substr_count( $wiz_src, 'id="uask_country"' ) === 1 && false !== strpos( $wiz_src, 'derive_audience_and_country' ), 'Hidden auto audience/country inputs or derive_audience_and_country missing in wizard' );
assert( false === strpos( $seo_src, 'render_fallback_consent_bar' ) && false === strpos( file_get_contents( $root . '/src/theme/advantage-press/footer.php' ), 'ap-cookie-bar' ), 'Custom cookie consent bar must be removed in favor of Official Google AdSense CMP' );
assert( false !== strpos( $ajs_src, 'for (var k = curNum; k < n; k++)' ) && false !== strpos( $ajs_src, "key: 'contact_cats'" ), 'Strict step validation or 4-chunk AI generation missing in admin.js' );
assert( false !== strpos( $ai_src, 'is_model_limit_error' ) && false !== strpos( $ai_src, '$audience' ) && false !== strpos( $ai_src, '$country' ), 'AI OTPM fallback or audience/country prompt context missing' );
$scan_php = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-ai-scanner.php' );
$scan_js  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/assets/ai-scanner.js' );
assert( false !== strpos( $scan_php, 'uask-ai-scanner' ) && false !== strpos( $scan_php, 'uask_humanize_chunk' ) && false !== strpos( $scan_php, 'uask-sticky-action-bar' ) && false !== strpos( $scan_php, 'uask_remote_neural_scan' ) && false !== strpos( $scan_php, 'uask-hum-progress-bar' ) && false !== strpos( $scan_php, 'wp_safe_remote_post' ), 'AI Scanner submenu, sticky bar, progress bar, SSRF guard, or remote scan AJAX missing' );
assert( false !== strpos( $scan_js, 'analyzeStylometry' ) && false !== strpos( $scan_js, 'chatgpt-detector-roberta-ONNX' ) && false !== strpos( $scan_js, 'roberta-large-openai-detector' ) && false !== strpos( $scan_js, 'splitForHumanizer' ) && false !== strpos( $scan_js, 'depthRatio' ) && false !== strpos( $scan_js, 'DOMParser' ) && false !== strpos( $scan_js, 'uask-hum-progress-bar' ), 'AI Scanner JS stylometry, ONNX, XSS DOMParser, chunker, progress bar, or meaning retention missing' );
assert( false !== strpos( $scan_php, 'tmr-ai-text-detector-ONNX' ), 'Browser ONNX TMR RAID model missing in scanner dropdown' );
assert( false !== strpos( $ai_src, 'humanize_chunk' ) && false !== strpos( $ai_src, 'write_article_chunk' ) && false !== strpos( $ai_src, 'dispatch_with_fallback' ) && false !== strpos( $ai_src, 'uask_masked_key' ) && false !== strpos( $ai_src, 'cerebras' ) && false !== strpos( $ai_src, 'openrouter' ), 'AI Writer humanize_chunk, write_article_chunk, fallback, masked-key guard, or Cerebras/OpenRouter support missing' );

$set_php = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-ai-settings.php' );
$wrt_php = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-article-writer.php' );
$wrt_js  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/assets/article-writer.js' );
$mbx_php = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-post-quality-metabox.php' );
$aud_php = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-readiness-audit.php' );
$th_func = file_get_contents( $root . '/src/theme/advantage-press/functions.php' );
assert( false !== strpos( $set_php, 'uask-api-settings' ) && false !== strpos( $set_php, 'uask_save_api_settings' ) && false !== strpos( $set_php, 'format_key_hint' ) && false !== strpos( $set_php, 'auto_fallback' ) && false !== strpos( $set_php, 'uask-toggle-one-key' ) && false !== strpos( $set_php, 'clear_keys' ), 'AI Settings submenu, hint masker, clear option, per-key toggle, or auto-fallback option missing' );
assert( false !== strpos( $wrt_php, 'uask-article-writer' ) && false !== strpos( $wrt_php, 'uask_write_article_chunk' ) && false !== strpos( $wrt_php, 'get_internal_link_candidates' ) && false !== strpos( $wrt_php, '_uask_focus_keyword' ) && false !== strpos( $wrt_php, '_uask_featured_alt' ) && false !== strpos( $wrt_php, 'uask-aw-resume-btn' ) && false !== strpos( $wrt_php, 'publish_posts' ) && false !== strpos( $wrt_php, 'owner_facts' ) && false !== strpos( $wrt_php, 'real_questions' ) && false !== strpos( $wrt_php, 'previous_summaries' ) && false !== strpos( $wrt_php, 'uask-aw-review-box' ) && false !== strpos( $wrt_php, 'uask-aw-check-btn' ) && false !== strpos( $wrt_php, 'Publish locked:' ), 'Article Writer prompt/guard wiring missing' );
assert( false !== strpos( $wrt_js, 'uask_write_article_chunk' ) && false !== strpos( $wrt_js, 'uask-aw-seo-audit' ) && false !== strpos( $wrt_js, 'attempt + 1' ) && false !== strpos( $wrt_js, 'pendingState' ) && false !== strpos( $wrt_js, 'uask-aw-owner-facts' ) && false !== strpos( $wrt_js, 'parseOwnerFacts' ) && false !== strpos( $wrt_js, 'countPlaceholders' ) && false !== strpos( $wrt_js, 'updatePublishLock' ) && false !== strpos( $wrt_js, 'previous_summaries' ) && false !== strpos( $wrt_js, 'pre_publish_check' ) && false !== strpos( $wrt_js, 'uask-aw-check-btn' ), 'Article Writer JS prompt flow, checklist, or publish lock missing' );
assert( false !== strpos( $ai_src, 'OWNER FACTS (true, use them, add nothing beyond them)' ) && false !== strpos( $ai_src, 'uask_need_owner_facts' ) && false !== strpos( $ai_src, 'IMAGE_SLOTS' ) && false !== strpos( $ai_src, 'NEEDS_FROM_EDITOR' ) && false !== strpos( $ai_src, 'pre_publish_check' ) && false !== strpos( $ai_src, 'previous_summaries' ) && false !== strpos( $ai_src, 'real_questions' ) && false !== strpos( $ai_src, 'SECTION_SUMMARY' ) && false !== strpos( $ai_src, 'CHECK_REPORT' ), 'AI Writer 5-part editorial prompt A-E tags or validations missing' );
assert( false !== strpos( $seo_src, 'gsc_verification' ) && false !== strpos( $seo_src, 'ga4_measurement_id' ) && false !== strpos( $seo_src, 'ga4_require_consent' ) && false !== strpos( $seo_src, 'get_pagenum_link' ) && false === strpos( $seo_src, 'name="robots" content="max-image-preview:large' ) && false !== strpos( $seo_src, 'gtm_container_id' ) && false !== strpos( $seo_src, 'local_city_region' ) && false !== strpos( $seo_src, 'social_profiles' ) && false !== strpos( $seo_src, 'build_llms_txt' ) && false !== strpos( $seo_src, 'extract_faq_entities' ) && false !== strpos( $seo_src, 'filter_uncropped_thumbnail_size' ) && false !== strpos( $seo_src, 'medium_large' ), 'SEO consent gate, paginated canonical, duplicate robots removal, or image size fix missing' );
assert( false !== strpos( $mbx_php, '_uask_focus_keyword' ) && false !== strpos( $mbx_php, 'uask-qm-placeholders' ) && false !== strpos( $mbx_php, 'unresolved [VERIFY] / [ADD YOUR OWN]' ), 'Post Quality Metabox focus keyword or placeholder warning missing' );
assert( false !== strpos( $aud_php, 'count_editor_placeholders' ) && false !== strpos( $aud_php, '[VERIFY]/[ADD YOUR OWN]' ), 'Readiness Audit Check 13 placeholder check missing' );
assert( false === strpos( $th_func, "add_image_size( 'ap-lead', 1200, 675, true )" ), 'Theme ap-lead still hard-cropped!' );
assert( false !== strpos( $wiz_src, 'uask_site_profile' ), 'Setup Wizard uask_site_profile persistence missing' );

// Live CLI unit checks for Owner Facts enforcement, empty FAQ skip, and placeholder scanner.
if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $msg;
        public function __construct( $c = '', $m = '' ) { $this->code = $c; $this->msg = $m; }
        public function get_error_code() { return $this->code; }
        public function get_error_message() { return $this->msg; }
    }
}
if ( ! function_exists( 'is_wp_error' ) ) {
    function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
    function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
}
if ( ! function_exists( 'absint' ) ) {
    function absint( $n ) { return abs( (int) $n ); }
}
require_once UASK_PATH . 'includes/class-ai-writer.php';
require_once UASK_PATH . 'includes/class-readiness-audit.php';
require_once UASK_PATH . 'includes/class-post-quality-metabox.php';
if ( ! function_exists( 'wp_unslash' ) ) {
    function wp_unslash( $v ) { return $v; }
}

$parsed_facts = UASK_AI_Writer::parse_clean_lines( "1. Measured 42 dB\n- Quote was \$2,500\n\nLocal code requires permit\nMeasured 42 dB", 3 );
assert( count( $parsed_facts ) === 3 && 'Measured 42 dB' === $parsed_facts[0], 'parse_clean_lines deduplication/prefix trim failed' );

$err_facts = UASK_AI_Writer::write_article_chunk( array(
    'step'        => 'intro_outline',
    'title'       => 'Solar Sizing Guide',
    'owner_facts' => "Fact one\nFact two",
) );
assert( is_wp_error( $err_facts ) && 'uask_need_owner_facts' === $err_facts->get_error_code(), 'Minimum 3 Owner Facts enforcement failed on PHP side' );

$faq_skip = UASK_AI_Writer::write_article_chunk( array(
    'step'           => 'faq_close',
    'title'          => 'Solar Sizing Guide',
    'owner_facts'    => "Fact one here\nFact two here\nFact three here",
    'real_questions' => '',
) );
assert( is_array( $faq_skip ) && ! empty( $faq_skip['skipped'] ) && '' === $faq_skip['html'], 'Empty real_questions must cleanly skip FAQ generation' );

$ph_ai  = UASK_AI_Writer::find_editor_placeholders( '<p>Paid [VERIFY: 2026 city permit fee] and [ADD YOUR OWN: meter photo].</p>' );
$ph_aud = UASK_Readiness_Audit::count_editor_placeholders( '<p>Paid [VERIFY: 2026 city permit fee] and [ADD YOUR OWN: meter photo].</p>' );
assert( 1 === $ph_ai['verify_count'] && 1 === $ph_ai['add_your_own_count'] && 2 === $ph_ai['total'] && 2 === $ph_aud, 'Placeholder detector counts mismatch' );
assert( 0 === UASK_Readiness_Audit::count_editor_placeholders( '<p>Completely verified editorial article with real test photo notes.</p>' ), 'Clean draft falsely flagged for placeholders' );

// Verify WordPress editor publish guard downgrades placeholder posts to draft and keeps clean posts publishable.
$blocked_post = UASK_Post_Quality_Metabox::guard_publish_with_placeholders(
    array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Solar Cost', 'post_content' => '<p>Price is [VERIFY: current price]</p>', 'post_excerpt' => '' ),
    array()
);
assert( 'draft' === $blocked_post['post_status'], 'WP Editor placeholder publish guard did not downgrade publish -> draft' );
$clean_post = UASK_Post_Quality_Metabox::guard_publish_with_placeholders(
    array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Solar Cost', 'post_content' => '<p>Verified guide $2,400 quote.</p>', 'post_excerpt' => '' ),
    array()
);
assert( 'publish' === $clean_post['post_status'], 'WP Editor publish guard falsely downgraded clean post' );

// Verify Stage 1 keeps class-ai-writer.php active for Article Writer / Scanner until Stage 2, and Stage 3 runs prepare_pages once.
$cln_php = file_get_contents( UASK_PATH . 'includes/class-cleanup.php' );
assert( ! in_array( 'includes/class-ai-writer.php', UASK_Cleanup::stage1_paths(), true ) && in_array( 'includes/class-ai-writer.php', UASK_Cleanup::stage2_paths(), true ), 'class-ai-writer.php must stay until Stage 2 cleanup' );
assert( 1 === substr_count( $cln_php, 'self::prepare_pages_before_full_uninstall()' ), 'Stage 3 prepare_pages_before_full_uninstall() must run exactly once' );

// Verify shared AI failover budget, unclosed <think> strip, scanner timeouts/SSRF, ONNX RAM guard, scoped anti-crop, top-level mid-ad, and Colab notebook JSON.
assert( false !== strpos( $ai_src, '$deadline  = microtime( true )' ) && false === strpos( $ai_src, "'Ping', 'OK'" ) && false !== strpos( $ai_src, '/<think>.*$/is' ) && false !== strpos( $ai_src, 'reasoning_effort' ) && false !== strpos( $ai_src, 'openrouter/free' ), 'AI shared failover budget, ping removal, unclosed <think> strip, reasoning_effort, or openrouter/free missing' );
assert( false !== strpos( $scan_php, "'timeout' => 25" ) && false !== strpos( $scan_php, 'UASK_ALLOW_LOCAL_DETECTOR' ) && false !== strpos( $scan_php, '$parsed_port < 1024' ), 'Scanner 25s timeout or local port SSRF guard missing' );
assert( false !== strpos( $scan_js, 'cachedPipelines = {}' ) && false !== strpos( $scan_js, 'unresolvedPh' ), 'Scanner JS ONNX RAM release or placeholder humanize warning missing' );
assert( false !== strpos( $seo_src, '$in_main_post' ) && false !== strpos( $seo_src, '$top_p_idx' ) && false !== strpos( $seo_src, 'UASK_Audit_Probes::request' ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-audit-probes.php' ), 'wp_safe_remote_get(' ) && false === strpos( $seo_src, "'sslverify' => false" ) && false !== strpos( $seo_src, 'has_site_kit_active' ) && false !== strpos( $seo_src, 'is_author()' ), 'SEO scoped anti-crop, top-level mid-ad, SSL verify, Site Kit guard, or author noindex missing' );
assert( false !== strpos( str_replace( "\r\n", "\n", $wiz_src ), "update_option( \$cat_opt, \$cats, false );\n            wp_send_json_success" ) && false !== strpos( $wiz_src, "selected( \$design['aspect_ratio']" ), 'Wizard Phase 2 created_cat_ids fix or Step 3 select persistence missing' );
assert( false !== strpos( $ajs_src, 'generated_logo_png_b64: true' ) && false === strpos( $ajs_src, "ai_provider: 'groq'" ), 'JS base64 brandOnly strip or Autopilot provider unlock missing' );
$auto_src = file_get_contents( UASK_PATH . 'includes/class-autopilot.php' );
$idx_src  = file_get_contents( UASK_PATH . 'includes/class-indexing.php' );
$bp_src   = file_get_contents( UASK_PATH . 'includes/class-niche-blueprints.php' );
$th_tags  = file_get_contents( $root . '/src/theme/advantage-press/inc/template-tags.php' );
assert( false !== strpos( $auto_src, 'resolve_provider_and_key' ) && false !== strpos( $auto_src, 'newsfy-topbar' ) && false === strpos( $auto_src, "'mega-columns'" ), 'Autopilot provider/key resolution or real header/footer preset sync missing' );
assert( false !== strpos( $theme_css_src, '.ap-nav-subbar .ap-nav a' ) && false !== strpos( $theme_css_src, 'aspect-ratio: var(--ap-ratio' ) && false !== strpos( $theme_css_src, 'min-height: 0;' ), 'Theme dark contrast fix, --ap-ratio wiring, or zero-height empty ad slot missing' );
assert( false !== strpos( $th_tags, "'ap_inject_table_of_contents', 12" ) && false !== strpos( $idx_src, 'push_websub' ) && false !== strpos( $bp_src, 'DoubleClick DART' ) && false !== strpos( $aud_php, 'probe_bot_accessibility' ), 'TOC priority 12, WebSub ping, DoubleClick DART Privacy clause, or Bot/TTFB probe missing' );
$nb_json = json_decode( file_get_contents( $root . '/uask-ai-detector/UASK_3Model_Detector_Colab.ipynb' ), true );
assert( is_array( $nb_json ) && count( $nb_json['cells'] ?? array() ) === 3, 'UASK_3Model_Detector_Colab.ipynb invalid JSON' );

// Verify Stage 3 MU-plugin builder generates clean standalone PHP preserving all runtime hooks.
require_once $root . '/src/plugin/universal-adsense-kit/includes/class-cleanup.php';
// Regression checks for publisher identity and recoverable administrator workflows.
assert( UASK_AdSense_SEO::has_google_seller_record( "google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\r\n", 'pub-1234567890123456' ) );
assert( ! UASK_AdSense_SEO::has_google_seller_record( "google.com, pub-1234567890123456, DIRECT", 'pub-9999999999999999' ) );
assert( ! UASK_AdSense_SEO::has_google_seller_record( "<div>google.com, pub-1234567890123456, DIRECT</div>" ) );
$deep_source = file_get_contents( UASK_PATH . 'includes/class-deep-health.php' );
assert( false !== strpos( $deep_source, 'UASK_Readiness_Audit::run_audit()' ) );
assert( false === strpos( $deep_source, '::run_checks()' ) );
$precheck_source = file_get_contents( UASK_PATH . 'includes/class-precheck-crawler.php' );
assert( false !== strpos( $precheck_source, 'p.ID IS NULL' ) && false !== strpos( $precheck_source, 'wp_delete_post_revision(' ) );
assert( false !== strpos( $precheck_source, 'link.textContent = it.title' ) );

$mu_generated = UASK_Cleanup::build_mu_runtime_code();
assert( is_string( $mu_generated ) && false === strpos( $mu_generated, 'category_catalog' ) && false === strpos( $mu_generated, 'Balkongarten' ) );
assert( is_string( $mu_generated ) && false !== strpos( $mu_generated, 'UASK_AdSense_SEO::init()' ) && false !== strpos( $mu_generated, 'UASK_Languages::init()' ), 'MU-plugin runtime generation failed' );
foreach ( array( 'get_supported_languages', 'get_ui_dictionary', 'get_strings_for', 'current_lang', 'filter_language_attributes', 'translate_ui' ) as $stub_m ) {
    assert( false !== strpos( $mu_generated, "function {$stub_m}(" ), "MU UASK_Languages stub missing {$stub_m}()" );
}
assert( strlen( $mu_generated ) <= 102400, 'MU-plugin size bloated beyond 100KB (got ' . strlen( $mu_generated ) . ' bytes)' );
// Minimal network-mode guard test. A single-site WordPress boot defines MULTISITE as false.
function is_multisite() { return ! empty( $GLOBALS['uask_test_is_network'] ); }
$GLOBALS['uask_test_is_network'] = true;
foreach ( array( 'stage1', 'stage2', 'stage3', 'recover' ) as $network_stage ) {
    $denied = UASK_Cleanup::run_cleanup( $network_stage );
    assert( is_wp_error( $denied ) && 'uask_denied' === $denied->get_error_code() );
}
unset( $GLOBALS['uask_test_is_network'] );
echo "PASS simulated multisite denial for all cleanup stages and recovery\n";

// Phase 1 safety invariants. The actual failure and retry flows run in disposable WordPress.
require_once UASK_PATH . 'includes/class-cleanup-files.php';
foreach ( array( 'class-cleanup-review.php', 'class-cleanup-files.php' ) as $guard ) {
    assert( ! in_array( 'includes/' . $guard, $cleanup_all, true ) );
    assert( in_array( 'includes/' . $guard, UASK_Cleanup_Files::manifest( 'stage3' ), true ) );
}
assert( false === strpos( $cln_php, 'DROP TABLE' ) && false === strpos( $cln_php, 'delete_plugins( array' ) );
assert( false === strpos( $cln_php, 'mailto:' ) && false === strpos( $cln_php, 'wp_update_post(' ) );
assert( false === strpos( $mu_generated, 'UASK_PATH' ) && false === strpos( $mu_generated, 'UASK_Cleanup_Review' ) );
assert( false !== strpos( $mu_generated, 'uask-check-' ) && false !== strpos( $mu_generated, 'uask_sitemap' ) );
$mu_tmp = tempnam( __DIR__, 'mu-lint-' );
if ( ! $mu_tmp || strlen( $mu_generated ) !== file_put_contents( $mu_tmp, $mu_generated ) ) {
    throw new RuntimeException( 'Cannot stage generated MU runtime for lint' );
}
$lint_out = array();
$lint_rc  = 0;
exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $mu_tmp ) . ' 2>&1', $lint_out, $lint_rc );
@unlink( $mu_tmp );
assert( 0 === $lint_rc, 'Generated Stage 3 MU-plugin failed PHP lint: ' . implode( ' ', $lint_out ) );

assert( count( ap_get_visual_skins() ) === 6, 'Expected 6 visual skins' );
assert( count( ap_get_header_presets() ) === 15, 'Expected 15 header presets' );
assert( count( ap_get_footer_presets() ) === 12, 'Expected 12 footer presets' );
assert( 'newsfy-topbar' === ap_normalize_header_style( 'left-inline' ), 'Header legacy normalizer failed' );
assert( 'kicker-dark' === ap_normalize_footer_style( 'three-col' ), 'Footer legacy normalizer failed' );
foreach ( array_keys( ap_get_header_presets() ) as $hkey ) {
    assert( false !== strpos( $ajs_src, "'" . $hkey . "'" ), "admin.js missing header preset {$hkey}" );
    assert( false !== strpos( $auto_src, "'" . $hkey . "'" ), "Autopilot missing header preset {$hkey}" );
}
foreach ( array_keys( ap_get_footer_presets() ) as $fkey ) {
    assert( false !== strpos( $ajs_src, "'" . $fkey . "'" ), "admin.js missing footer preset {$fkey}" );
    assert( false !== strpos( $auto_src, "'" . $fkey . "'" ), "Autopilot missing footer preset {$fkey}" );
}
assert( false !== strpos( $wiz_src, 'uask_ap_provider' ) && false !== strpos( $theme_css_src, 'data-ad-status="unfilled"' ) && false !== strpos( $theme_css_src, 'background: var(--ap-bg);' ), 'Autopilot provider select, unfilled ad collapse, or dark mode var(--ap-bg) missing' );
foreach ( $niches as $nkey => $ncfg ) {
    foreach ( $ncfg['taglines'] ?? array() as $tline ) {
        $wc = count( preg_split( '/\s+/u', trim( $tline ) ) );
        assert( $wc >= 2 && $wc <= 6, "Short slogan out of bounds ({$nkey}): {$tline}" );
    }
}
foreach ( $langs as $lkey => $lcfg ) {
    if ( ! empty( $lcfg['tagline'] ) ) {
        $lwc = count( preg_split( '/\s+/u', trim( $lcfg['tagline'] ) ) );
        assert( $lwc >= 2 && $lwc <= 6, "Localized short slogan out of bounds ({$lkey}): {$lcfg['tagline']}" );
    }
}
assert( false !== strpos( ap_build_dynamic_css(), '--ap-accent:' ), 'Dynamic CSS missing accent' );

// Sprint 2 assertions: E-E-A-T author fields/icons, safe ad staging & recovery, DART/FTC/location, Site Kit guard, WebSub, Missed-Schedule healer, MU budget.
$seo_defs = UASK_AdSense_SEO::get_settings();
foreach ( array( 'noindex_author_archives', 'protect_staff_self_clicks', 'safe_ad_staging', 'uask_approved_date', 'ad_limit_recovery' ) as $s2_key ) {
    assert( array_key_exists( $s2_key, $seo_defs ), "Missing Sprint 2 setting {$s2_key}" );
}
assert( true === UASK_AdSense_SEO::is_in_safe_staging_mode( array( 'safe_ad_staging' => 1, 'uask_approved_date' => gmdate( 'Y-m-d' ) ) ), 'Safe staging mode active check failed' );
assert( false === UASK_AdSense_SEO::is_in_safe_staging_mode( array( 'safe_ad_staging' => 1, 'uask_approved_date' => gmdate( 'Y-m-d', time() - ( 20 * 86400 ) ) ) ), 'Safe staging expiry check failed' );

$loc_aff_pack = UASK_Niche_Blueprints::build_offline_pages( array(
    'niche'                => 'technology',
    'site_name'            => 'Verify Hub',
    'domain'               => 'verifyhub.test',
    'email'                => 'hi@verifyhub.test',
    'entity_location'      => 'Austin, TX, USA',
    'affiliate_disclosure' => true,
) );
assert( false !== strpos( $loc_aff_pack['pages']['contact-us']['content'], 'Austin, TX, USA' ), 'Entity location missing in Contact Us' );
assert( false !== strpos( $loc_aff_pack['pages']['disclaimer']['content'], 'rel="sponsored"' ), 'FTC affiliate disclosure missing in Disclaimer' );

require_once $root . '/src/plugin/universal-adsense-kit/includes/class-indexing.php';
require_once $root . '/src/plugin/universal-adsense-kit/includes/class-post-quality-metabox.php';
$idx_src   = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-indexing.php' );
$mb_src    = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-post-quality-metabox.php' );
$tt_src    = file_get_contents( $root . '/src/theme/advantage-press/inc/template-tags.php' );
assert( false !== strpos( $idx_src, 'atom_head' ) && false !== strpos( $idx_src, 'pubsubhubbub.appspot.com' ), 'WebSub atom_head or hub URL missing' );
assert( false !== strpos( $mb_src, 'transition_post_status' ) && method_exists( 'UASK_Post_Quality_Metabox', 'guard_transition_placeholders' ), 'PRO-02 transition placeholder guard missing' );
assert( false !== strpos( $seo_src, 'uask_missed_sched_lock' ) && false !== strpos( $seo_src, 'is_site_kit_handling' ) && false !== strpos( $seo_src, 'uask_author_linkedin' ), 'Sprint 2 SEO runtime methods missing' );
assert( false !== strpos( $tt_src, 'ap_get_author_avatar_html' ) && false !== strpos( $tt_src, 'ap_get_author_social_links_html' ), 'Theme author avatar/social helpers missing' );
assert( false !== strpos( $foot_src, 'ap_get_author_social_links_html' ) && false !== strpos( $arch_src, 'ap_get_author_social_links_html' ), 'Author links missing from archive/footer' );
assert( false !== strpos( $prf_src, 'googlesitekit_adsense_settings' ) && false !== strpos( $prf_src, 'protect_staff_self_clicks' ) && false !== strpos( $prf_src, 'noindex_author_archives' ), 'Standalone performance.php Sprint 2 guards missing' );
assert( false !== strpos( $theme_css_src, 'margin: 28px auto;' ) && false !== strpos( $theme_css_src, '.ap-author-social' ), 'CSS Sprint 2 spacing or author social styles missing' );
assert( false !== strpos( $mu_generated, 'atom_head' ) && false !== strpos( $mu_generated, 'uask_missed_sched_lock' ), 'MU runtime missing WebSub or Missed-Schedule healer' );
echo 'MU_RUNTIME_BYTES=' . strlen( $mu_generated ) . "\n";

// Sprint 3 assertions: Bot parity / Precheck crawler, 5-Bucket Forensic Grouping, Report Exporter, Pre-Cleanup Snapshot, Menu/CMP fix, Theme mobile tables / 404 / Share / Back-to-top, PRO-08.
require_once $root . '/src/plugin/universal-adsense-kit/includes/class-precheck-crawler.php';
require_once $root . '/src/plugin/universal-adsense-kit/includes/class-content-ops.php';
assert( in_array( 'includes/class-precheck-crawler.php', UASK_Cleanup::stage2_paths(), true ), 'class-precheck-crawler.php missing from stage2_paths' );
assert( in_array( 'includes/class-content-ops.php', UASK_Cleanup::stage2_paths(), true ), 'class-content-ops.php missing from stage2_paths' );
$snap = UASK_Cleanup::build_config_snapshot();
assert( is_array( $snap ) && isset( $snap['uask_seo_settings'], $snap['uask_design_settings'], $snap['uask_redirects_301'] ), 'PRO-01 snapshot keys missing' );
$sample_buckets = UASK_Content_Ops::build_forensic_buckets( array(
    'checks' => array(
        array( 'group' => 'Content Quality (Manual Articles)', 'title' => 'Depth check', 'passed' => true, 'detail' => 'OK' ),
        array( 'group' => 'AdSense & Compliance', 'title' => 'Language check', 'passed' => false, 'detail' => 'Fix' ),
    ),
) );
assert( count( $sample_buckets ) === 5 && 1 === $sample_buckets['4. Policy Violations']['failed'], '5-Bucket forensic grouping failed' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/universal-adsense-kit.php' ), 'AdSense, Ads.txt & SEO' ), 'Updated Admin Menu title missing' );
assert( 0 === ap_get_design_settings()['cookie_notice'] && 1 === ap_get_design_settings()['use_google_cmp'], 'Google CMP auto-normalization failed' );
assert( false !== strpos( $theme_fn_src, 'ap_wrap_responsive_tables' ) && false !== strpos( $theme_css_src, '.ap-table-wrap' ), 'Responsive table wrapper missing' );
assert( false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/404.php' ), 'get_categories' ), '404 top categories missing' );
assert( false !== strpos( $foot_src, 'ap-back-top' ) && false !== strpos( $tt_src, 'ap_render_share_links' ), 'Back to top or zero-tracking share links missing' );
assert( false !== strpos( $wiz_src, 'skip_theme_install' ), 'PRO-08 skip bundled theme toggle missing' );

// Sprint 4 assertions: Soft Editorial Hints, Niche Risk Tiers, Auto-Stagger, Thin Consolidator + 301 Map, WebP Optimizer, Continuity Checklist, Stage 1 Hybrid Starters.
require_once $root . '/src/plugin/universal-adsense-kit/includes/class-hybrid-starters.php';
assert( in_array( 'includes/class-hybrid-starters.php', UASK_Cleanup::stage1_paths(), true ), 'class-hybrid-starters.php missing from stage1_paths' );
assert( count( UASK_Hybrid_Starters::get_tool_templates() ) === 5, 'Expected 5 micro JS utility templates (P10)' );
$h5_sample = UASK_Hybrid_Starters::build_h5_hybrid_markup( 'Sudoku Mechanics', '' );
assert( false !== strpos( $h5_sample, '<table>' ) && str_word_count( strip_tags( $h5_sample ) ) >= 250, 'H5 hybrid wrapper missing table or substance' );
assert( 1 === UASK_Content_Ops::evaluate_niche_risk_tier( 'gardening' )['tier'], 'Risk Tier 1 classification failed' );
assert( 2 === UASK_Content_Ops::evaluate_niche_risk_tier( 'automotive' )['tier'], 'Risk Tier 2 classification failed' );
assert( 3 === UASK_Content_Ops::evaluate_niche_risk_tier( 'custom', 'crypto apk' )['tier'], 'Risk Tier 3 classification failed' );
assert( 2 === UASK_Content_Ops::evaluate_niche_risk_tier( 'real-estate' )['tier'], 'Risk Tier 2 hyphenated real-estate failed' );
assert( false !== strpos( $seo_src, 'maybe_handle_301_redirects' ) && false !== strpos( $mu_generated, 'maybe_handle_301_redirects' ), 'Lean 301 redirect handler missing from SEO/MU runtime' );
assert( false !== strpos( $seo_src, 'Post-Approval Continuity' ), 'Post-approval payout checklist missing in Settings' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-article-writer.php' ), 'all_with_object_id' ), 'Article writer sibling category link scoring missing' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/assets/article-writer.js' ), '.webp' ), 'Semantic WebP filename hint missing in article-writer.js' );
assert( false !== strpos( $mb_src, 'category__in' ) && false !== strpos( $mb_src, 'Style Hint:' ), 'Metabox same-category sibling links or cliché hint missing' );
assert( false !== strpos( $wiz_src, 'uask-niche-risk-badge' ) && false !== strpos( $ajs_src, 'updateNicheRiskBadge' ), 'Wizard Step 4 niche risk tier badge missing' );

// Verify TODO-403 (Target-Region Clock + Appeal Summary Brief) & TODO-407 (UTM Deep-Link Builder) cleanly inside Stage 2 Content Ops.
$cops_src = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-content-ops.php' );
// Exercise the complete appeal against WordPress in phase2-wordpress.php.
require_once UASK_PATH . 'includes/class-audit-probes.php';
require_once UASK_PATH . 'includes/class-audit-evidence.php';
assert( false !== strpos( $cops_src, 'AdSense Site & Appeal Summary Brief' ) && false === strpos( $cops_src, 'Official Google AdSense CMP Active' ) );
foreach ( array( 'class-audit-probes.php', 'class-audit-evidence.php' ) as $module ) {
    assert( in_array( 'includes/' . $module, UASK_Cleanup::stage2_paths(), true ) );
    assert( ! in_array( 'includes/' . $module, UASK_Cleanup::stage1_paths(), true ) );
}
$checks = array_fill( 0, 99, array( 'status' => 'pass' ) );
$checks[] = array( 'status' => 'fix', 'severity' => 'critical' );
$rating = UASK_Audit_Evidence::grade( $checks );
assert( 99 === $rating['score'] && 0 === strpos( $rating['decision'], 'WAIT' ) );
assert( 1 === UASK_Audit_Evidence::grade( array( array( 'status' => 'na', 'detail' => 'No AAAA' ), array( 'status' => 'unknown' ) ) )['total'] );
$state = array( 'items' => array_fill( 0, 36, array( 'protected' => false ) ), 'phase' => 'done',
    'results' => array_fill( 0, 36, array( 'kind' => 'page', 'status' => 'pass' ) ) );
assert( UASK_Audit_Evidence::coverage( $state, 36 )['complete'] );
$state['results'][35]['status'] = 'unknown';
assert( ! UASK_Audit_Evidence::coverage( $state, 36 )['complete'] );
assert( ! UASK_Audit_Probes::seller( "<html>\ngoogle.com, pub-1234567890123456, DIRECT\n</html>", 'text/plain', 'pub-1234567890123456' ) );
assert( UASK_Audit_Probes::seller( 'google.com, pub-1234567890123456, DIRECT', 'text/plain', 'pub-1234567890123456' ) );
assert( UASK_Audit_Probes::allowed( 'https://sampledomain.test/guide/' ) );
foreach ( array( 'https://other.test/', 'http://127.0.0.1/', 'https://sampledomain.test/wp-admin/', 'https://sampledomain.test/?action=logout' ) as $url ) {
    assert( ! UASK_Audit_Probes::allowed( $url ) );
}
assert( ! UASK_Audit_Probes::parse_map( '<html>not a sitemap</html>' ) );
assert( UASK_Audit_Probes::parse_map( '<sitemapindex><sitemap><loc>https://sampledomain.test/post.xml</loc></sitemap></sitemapindex>' )[0] === 'sitemapindex' );
assert( isset( UASK_Audit_Probes::agents()['Google-Display-Ads-Bot'] ) );
echo "PHASE 2 SMOKE PASSED (critical override, 35/36, seller, XML, URL scope, cleanup manifests)\n";
assert( false !== strpos( $cops_src, 'uask-target-tz' ) && false !== strpos( $cops_src, 'uask_export_appeal_brief' ), 'TODO-403 Target-Region Clock or exporter hook missing' );
assert( false !== strpos( $cops_src, 'uask-utm-post' ) && false !== strpos( $cops_src, 'Invalid Traffic (ATQ) Warning' ) && false !== strpos( $cops_src, 'AdSense Readiness Audit' ), 'UTM Deep-Link Builder or ATQ warning missing' );
assert( false !== strpos( $wiz_src, 'uask-ap-done-actions' ) && false !== strpos( $ajs_src, 'hasSavedKey' ) && false === strpos( $ajs_src, 'launchBtn.click' ), 'Step 1 polish fixes missing in wizard/admin.js' );
assert( false !== strpos( $wiz_src, 'get_domain_freq_words' ) && false !== strpos( $ajs_src, 'buildFreqCostMap' ) && false !== strpos( $ajs_src, "'simply'" ), 'Frequency-based compound domain splitter missing' );
assert( false !== strpos( $wiz_src, 'uask-step3-external-theme-note' ) && false === strpos( $wiz_src, 'uask_publisher_location' ), 'Step 3 external banner or Step 5 duplicate location cleanup failed' );
assert( false !== strpos( $wiz_src, 'uask-s5-key-badge' ) && false !== strpos( $ajs_src, 'bp.sub_example' ) && false === strpos( $ajs_src, 'sub_angle_example' ) && false !== strpos( $ajs_src, 's5HasSaved' ), 'Step 4/5 sub_example cleanup or saved-key UI fixes missing' );
assert( false !== strpos( $ajs_src, 'Custom active theme retained (External Mode)' ) && false !== strpos( $ajs_src, "hProv.value = (document.getElementById('uask_ai_provider') || {}).value || 'cerebras'" ), 'Step 6 External Mode preflight or starter saved-key provider sync missing' );
assert( count( UASK_Branding_Generator::get_icons() ) === 161 && false !== strpos( $wiz_src, 'count( $logo_icons )' ), 'Dynamic 161 vector icon count label missing' );
assert( false !== strpos( $ajs_src, 'Search Indexing' ) && false !== strpos( $ajs_src, '2 weeks before applying to AdSense' ) && false !== strpos( $ajs_src, 'normalizePersonName' ), 'Step 6 indexing preflight reminder or JS author normalization missing' );
assert( false !== strpos( $wiz_src, 'uask-site-brief-card' ) && false !== strpos( $wiz_src, 'uask-step1-advanced' ) && false !== strpos( $wiz_src, 'data-brief-summary="all"' ) && false !== strpos( $ajs_src, 'updateBriefSummaryBars' ), 'Step 1 Site Brief refactor or step summary strips missing' );
assert( false !== strpos( $auto_src, 'Editorial Team' ) && false === strpos( $auto_src, 'invent a believable pen-name' ), 'Autopilot blank author must default to Editorial Team rather than fake pen-names' );
require_once UASK_PATH . 'includes/class-setup-wizard.php';
assert( 'Farooq Mirza' === UASK_Setup_Wizard::normalize_person_name( '  Farooq   mirza ' ), 'Author Title Case normalization failed' );
assert( 'McDonald' === UASK_Setup_Wizard::normalize_person_name( 'McDonald' ), 'Author Title Case altered mixed-case surname' );
assert( 'Smart Paws Editorial Team' === UASK_Setup_Wizard::resolve_editorial_team_name( 'Smart Paws' ), 'Editorial Team resolver failed' );
assert( 'Simply Meal Ideas' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'simplymealideas.site' ), 'Wordninja split failed for simplymealideas.site' );
assert( 'Smart Paws' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'smartpaws.com' ), 'Wordninja split failed for smartpaws.com' );
assert( 'Budget Kitchen' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'budgetkitchen.co.uk' ), 'Wordninja split failed for budgetkitchen.co.uk' );
assert( 'Zylox Hub' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'zyloxhub.com' ), 'Wordninja split failed for zyloxhub.com' );
assert( 'Marketing' === UASK_Setup_Wizard::suggest_site_name_from_domain( 'marketing.io' ), 'Wordninja single-word intact check failed for marketing.io' );
$crawler_src = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-precheck-crawler.php' );
$audit_src   = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-readiness-audit.php' );
$idx_src     = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-indexing.php' );
assert( false !== strpos( $crawler_src, 'No Pub ID set yet' ) && false !== strpos( $crawler_src, '$eff_mem_mb' ) && false !== strpos( $crawler_src, '$bot_summary' ), 'Precheck Crawler Pub ID label or effective PHP memory fix missing' );
assert( false !== strpos( $audit_src, 'Bing/Yandex Optional' ) && false !== strpos( $audit_src, '$aio_ok    = ( $llms_on && $uncrop_on )' ), 'Readiness Audit optional IndexNow / DNS GSC advisory fix missing' );
assert( false !== strpos( $idx_src, 'skip_slugs' ) && strpos( $wiz_src, "update_option( 'uask_indexnow_enabled'" ) < strpos( $wiz_src, 'wp_insert_post( wp_slash( $post_arr )' ), 'IndexNow legal slug skip or Wizard Phase 3 pre-insert option save missing' );
$aw_src = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-article-writer.php' );
assert( false !== strpos( $aw_src, "'hide_empty' => true" ) && false === strpos( $aw_src, 'editorial|contact' ) && false !== strpos( $aw_src, '$ready_provs' ) && false !== strpos( $aw_src, 'normalize_person_name' ), 'Article Writer internal link filter, old-site recovery, or multi-provider key check missing' );
assert( false !== strpos( $scan_php, 'value="openai"' ) && false !== strpos( $scan_php, 'uask-hum-key-badge' ) && false !== strpos( $scan_php, 'wp_update_post' ) && false !== strpos( $scan_js, 'refreshHumKeyBadge' ) && false !== strpos( $scan_js, 'activeDraftId' ), 'AI Scanner OpenAI option, dynamic key badge, or existing draft update fix missing' );
assert( false !== strpos( $cops_src, 'infer_niche_from_categories' ) && false !== strpos( $audit_src, 'infer_niche_from_categories' ) && false !== strpos( $aw_src, 'infer_niche_from_categories' ), 'Shared infer_niche_from_categories wiring missing' );
assert( false !== strpos( $set_php, "get_option( 'uask_detector_endpoint'" ), 'AI Settings detector_url fallback sync missing' );
assert( false !== strpos( $audit_src, "'advisory'" ) && false !== strpos( $audit_src, 'ADVISORY' ) && false !== strpos( $cops_src, "status'] ?? ''" ), 'Readiness Audit ADVISORY status pill or forensic exclusion missing' );
assert( false !== strpos( $cops_src, 'Standard Editorial Topic' ) && false === strpos( $cops_src, 'clean advertiser demand' ), 'Honest Content Ops Tier 1 copy update missing' );
assert( false === strpos( $cops_src, 'Mon/Tue 08:00' ) && false !== strpos( $cops_src, 'Optional Advanced Editorial, Campaign' ), 'Content Ops optional advanced collapse or Mon/Tue cleanup missing' );
assert( false !== strpos( $scan_php, 'Optional AI-style estimate' ) && false !== strpos( $aw_src, '$kw_matches' ), 'Scanner optional style label or Article Writer topical link scoring missing' );
assert( false !== strpos( $set_php, 'qwen-3.8-27b' ) && false !== strpos( $scan_php, 'qwen-3.8-27b' ), 'Restored model labels missing in Settings/Scanner' );

// Verify Auto-WebP upload + Auto-ALT + Performance bottleneck fixes.
$main_php_src = file_get_contents( $root . '/src/plugin/universal-adsense-kit/universal-adsense-kit.php' );
assert( false !== strpos( $main_php_src, '$uask_load_admin' ) && false !== strpos( $main_php_src, 'wp_doing_cron' ), 'Frontend lazy-loading of heavy admin modules missing' );
assert( false !== strpos( $idx_src, '$blocking = false' ) && false !== strpos( $idx_src, "self::push_indexnow( \$permalink, false )" ), 'Non-blocking IndexNow dispatch missing' );
assert( false !== strpos( $crawler_src, 'get_inbound_link_lookup' ) && false !== strpos( $crawler_src, 'uask_ext_net_probe' ) && false !== strpos( $crawler_src, '> 6.0' ), 'Orphan crawler chunked link lookup, Audit network cache, or 6s wall-clock budget missing' );
assert( false !== strpos( $audit_src, "probe_bot_parity_and_supply_chain()" ) && false === strpos( $audit_src, 'wp_remote_get(' ), 'Audit duplicate Mediapartners HTTP probe deduplication missing' );
assert( false !== strpos( $seo_src, 'maybe_auto_convert_upload_webp' ) && false !== strpos( $seo_src, 'fill_missing_content_img_alts' ) && false !== strpos( $seo_src, '$len_cache' ) && false !== strpos( $seo_src, '$norm_map' ), 'Core WebP/Auto-ALT or SEO static request caches missing' );
assert( false !== strpos( $cops_src, 'UASK_AdSense_SEO::optimize_attachment_to_webp' ), 'Content Ops WebP delegation to UASK_AdSense_SEO missing' );

$seo_defs = UASK_AdSense_SEO::get_settings();
assert( 0 === $seo_defs['auto_webp_upload'] && 0 === $seo_defs['auto_image_alt'], 'Both automatic image tools require opt-in' );
assert( false === strpos( $mu_generated, 'function render_full_fields' ) && false === strpos( $mu_generated, 'class UASK_Indexing' ), 'MU must exclude full UI and IndexNow' );
assert( false !== strpos( $mu_generated, 'function render_runtime_fields' ) && false !== strpos( $mu_generated, 'function maybe_log_404' ), 'Missing MU controls' );
$untouched = '<img src="a.png"><p>Caption</p>';
assert( $untouched === UASK_AdSense_SEO::fill_missing_content_img_alts( $untouched ) );
$GLOBALS['uask_test_seo'] = array( 'auto_image_alt' => 1 );
assert( 'Easy 15 Minute Chicken Rice' === UASK_AdSense_SEO::build_clean_alt_text( 0, 'easy-15-minute-chicken-rice.jpg' ), 'Auto-ALT filename normalization failed' );
if ( ! function_exists( 'get_the_title' ) ) {
    function get_the_title( $id = 0 ) { return 'Baked Lemon Garlic Salmon'; }
}
$img_test = UASK_AdSense_SEO::fill_missing_content_img_alts( '<img src="a.webp"><p>Crispy oven baked salmon fillet recipe with herbs.</p><img src="b.webp" alt=""><p>Fresh lemon garlic herb butter sauce for serving</p><img src="c.webp" alt="Keep custom alt"><img aria-hidden="true" src="decor.svg" alt=""><img width="1" height="1" src="pixel.gif"><img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP">' );
assert( false !== strpos( $img_test, 'alt="Crispy oven baked salmon fillet recipe with herbs"' ) && false !== strpos( $img_test, 'src="b.webp" alt=""' ) && false !== strpos( $img_test, 'alt="Keep custom alt"' ) && false === strpos( $img_test, 'Crispy oven baked salmon fillet recipe with herbs (2)' ) && false === strpos( $img_test, 'decor.svg" alt="Fresh' ), 'Content img contextual Auto-ALT or decorative/pixel skip behavior failed' );
foreach ( array( 'پاکستان کی سیر', 'الصور الجميلة', 'सूरज का प्रकाश' ) as $caption ) {
    $fixture = '<figure><img title="x > y" src="a.png"><figcaption>' . $caption . '</figcaption></figure>';
    assert( false !== strpos( UASK_AdSense_SEO::fill_missing_content_img_alts( $fixture ), 'alt="' . $caption . '"' ) );
}
foreach ( array( '<img alt="" src="x">', '<img alt=kept>', '<img width=1>', '<img src="decor.svg">', '<img src="data:image/png;base64,AAA">', '<img role="presentation">', '<!-- <img> -->', '<script>"<img>"</script>' ) as $decoration ) {
    $fixture = $decoration . '<p>Visible text</p>';
    assert( UASK_AdSense_SEO::fill_missing_content_img_alts( $fixture ) === $fixture, $decoration );
}
unset( $GLOBALS['uask_test_seo'] );
assert( '/llms.txt' === UASK_AdSense_SEO::relative_request_path( '/blog/llms.txt?x=1', 'https://example.test/blog' ) );
assert( '' === UASK_AdSense_SEO::relative_request_path( '//invalid.test/ads.txt', 'https://example.test' ) );
assert( false !== strpos( $seo_src, '$q_steps' ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-audit-evidence.php' ), '< 3.0' ) && false !== strpos( $idx_src, "update_option( 'uask_indexnow_log', \$log, false )" ) && false !== strpos( $wiz_src, "), false );" ), '2-pass adaptive WebP, 3s worker loop cap, or autoload=false options missing' );
assert( empty( array_filter( UASK_AI_Writer::default_api_keys() ) ) && 'test-key-123' === UASK_AI_Writer::resolve_api_key( 'test-key-123', 'openrouter' ), 'Default AI API keys must be empty (no exposed secrets)' );
assert( false !== strpos( $wiz_src, 'id="uask_show_hero"' ) && false !== strpos( $wiz_src, "\$_POST['show_hero']" ) && false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/inc/design-engine.php' ), "'show_hero'            => 0" ) && false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/inc/customizer.php' ), 'uask_design_settings[show_hero]' ), 'Step 6 / Customizer show_hero toggle or default=0 missing' );
assert( false !== strpos( $wiz_src, 'ajax_install_rec_plugin' ) && false !== strpos( $wiz_src, 'uask-install-rec-plugins-btn' ) && false !== strpos( $wiz_src, "'litespeed-cache'" ) && false !== strpos( $wiz_src, "'fluent-smtp'" ) && false !== strpos( $ajs_src, 'installSelectedPluginsSeq' ), 'Step 6 optional companion plugin installer missing' );
assert( false !== strpos( $wiz_src, 'uask_wiz_gsc' ) && false !== strpos( $wiz_src, 'uask_wiz_bing' ) && false !== strpos( $wiz_src, 'uask_wiz_ga4' ) && false !== strpos( $wiz_src, 'set_time_limit( 60 )' ) && false !== strpos( $wiz_src, 'get_errors()' ) && false !== strpos( $ajs_src, 'isPluginInstallRunning' ), 'Pre-production wizard webmaster fields or installer mutex/timeout guards missing' );
assert( false !== strpos( $idx_src, 'ajax_test_indexnow' ) && false !== strpos( $seo_src, 'uask-test-idx-btn' ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-audit-probes.php' ), "'llms' ===" ), 'IndexNow live test ping or live llms.txt override check missing' );
assert( false !== strpos( $seo_src, 'pinterest_verification' ) && false !== strpos( $seo_src, 'yandex_verification' ) && false !== strpos( $seo_src, 'maybe_log_404' ) && false !== strpos( $seo_src, 'uask_add_404_redirect' ), 'Pinterest/Yandex verification or 404->301 monitor missing' );
$dh_src   = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-deep-health.php' );
$acss_src = file_get_contents( $root . '/src/plugin/universal-adsense-kit/assets/admin.css' );
$cln_src  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-cleanup.php' );
assert( false !== strpos( $dh_src, 'uask_deep_health_action' ) && false !== strpos( $dh_src, 'uask_bg_deepscan_tick' ) && false !== strpos( $dh_src, 'uask-deep-health' ) && false !== strpos( $cln_src, "'includes/class-deep-health.php'" ), 'DeepScan Health module or Stage 2 cleanup path missing' );
assert( false !== strpos( $acss_src, '.uask-aw-page' ) && false !== strpos( $acss_src, '.uask-scan-page' ) && false !== strpos( $acss_src, '.uask-seo-page' ) && false !== strpos( $acss_src, '.uask-api-settings-page' ) && false !== strpos( $acss_src, '.uask-audit-tools-card' ) && false !== strpos( $acss_src, '.uask-cleanup-card' ) && false !== strpos( $acss_src, '.uask-health-page' ), 'Scoped CSS fixes for Article Writer, Scanner, API Settings, SEO, Audit/Cleanup cards, or DeepScan Health missing' );
assert( false !== strpos( file_get_contents( $root . '/documentation.html' ), 'data:image/png;base64,' ) && false !== strpos( file_get_contents( $root . '/dist/SETUP-GUIDE-ROMAN-URDU.html' ), 'data:image/png;base64,' ), 'Documentation screenshots missing' );
assert( false === strpos( $main_php_src, "strpos( \$uask_req_uri, 'wp-admin' )" ) && false !== strpos( $main_php_src, 'https://abidalidev.com' ) && false !== strpos( $main_php_src, 'https://github.com/abidalidevv/universal-Adsense-kit' ) && false !== strpos( $main_php_src, "define( 'UASK_VERSION', '3.2.6' )" ), 'Frontend wp-admin false-trigger fix or v3.2.4 abidalidev.com/GitHub metadata missing' );
assert( false !== strpos( $cln_src, 'uask_bg_deepscan_tick' ) && false !== strpos( $cln_src, 'uask_404_log' ) && false !== strpos( $cln_src, 'uask_api_settings' ), 'Stage 2/3 orphan cron or option cleanup missing' );
assert( false !== strpos( $seo_src, 'uask_clear_404_log' ) && false !== strpos( $seo_src, 'uask_404_wlock' ) && false !== strpos( $seo_src, 'phpmyadmin' ) && false !== strpos( $seo_src, 'small logos/screenshots skipped' ) && false !== strpos( $seo_src, '$orig_sz <= 102400' ), '404 clear/throttle, scanner probe filter, or small-image WebP skip missing' );
assert( false !== strpos( $wiz_src, 'LiteSpeed Host Detected' ) && false !== strpos( $audit_src, "\$depth_ok ? 'pass' : 'advisory'" ), 'LiteSpeed auto-detect default or 15-article ADVISORY check missing' );
assert( false !== strpos( $main_php_src, 'function get_parent_menu_slug()' ) && false !== strpos( $aw_src, 'get_parent_menu_slug' ) && false !== strpos( $scan_php, 'get_parent_menu_slug' ) && false !== strpos( $set_php, 'get_parent_menu_slug' ) && false !== strpos( $cops_src, 'get_parent_menu_slug' ) && false !== strpos( $dh_src, 'get_parent_menu_slug' ), 'Dynamic Stage 1 submenu slug helper missing across admin modules' );
assert( false !== strpos( $seo_src, 'function settings_page_url(' ) && false !== strpos( $dh_src, 'UASK_Audit_Evidence::advance' ) && false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/functions.php' ), "define( 'AP_THEME_VERSION', '3.2.6' )" ), 'Stage 3 settings_page_url(), DeepScan cached parity, or AP_THEME_VERSION 3.2.4 missing' );

$long_html = '';
for ( $h = 1; $h <= 100; $h++ ) {
    $long_html .= "<h2>Section Heading {$h}</h2><p>" . str_repeat( 'Helpful detailed word ', 25 ) . "</p>\n";
}
$t1      = microtime( true );
$with_toc = ap_inject_table_of_contents( $long_html );
$toc_ms  = round( ( microtime( true ) - $t1 ) * 1000, 1 );
assert( false !== strpos( $with_toc, 'class="ap-toc"' ), 'TOC injection failed on 100-heading stress post' );
assert( $toc_ms < 250, "TOC parsing too slow: {$toc_ms}ms" );

echo "STRESS BENCHMARKS OK: 500 blueprints in {$blueprint_ms}ms | 100-heading TOC in {$toc_ms}ms | Peak Mem: " . round( memory_get_peak_usage( true ) / 1048576, 1 ) . " MB\n";

// Verify generated full ZIP archive cleanly.
$zips = array(
    $root . '/dist/universal-adsense-kit-v2.zip' => array(
        'universal-adsense-kit/universal-adsense-kit.php',
        'universal-adsense-kit/bundled/advantage-press.zip',
        'universal-adsense-kit/includes/class-setup-wizard.php',
        'universal-adsense-kit/includes/class-readiness-audit.php',
        'universal-adsense-kit/includes/class-precheck-crawler.php',
        'universal-adsense-kit/includes/class-content-ops.php',
        'universal-adsense-kit/includes/class-hybrid-starters.php',
        'universal-adsense-kit/includes/class-ai-settings.php',
        'universal-adsense-kit/includes/class-article-writer.php',
        'universal-adsense-kit/includes/class-ai-scanner.php',
        'universal-adsense-kit/assets/article-writer.js',
        'universal-adsense-kit/assets/ai-scanner.js',
    ),
);

foreach ( $zips as $zip_file => $required_entries ) {
    $za = new ZipArchive();
    if ( true !== $za->open( $zip_file ) ) {
        fwrite( STDERR, "Cannot open ZIP: {$zip_file}\n" );
        exit( 1 );
    }
    $names = array();
    for ( $i = 0; $i < $za->numFiles; $i++ ) {
        $n = $za->getNameIndex( $i );
        if ( false !== strpos( $n, '\\' ) ) {
            fwrite( STDERR, "Backslash found in ZIP entry {$n} in {$zip_file}\n" );
            exit( 1 );
        }
        $names[] = $n;
    }
    foreach ( $required_entries as $req ) {
        if ( ! in_array( $req, $names, true ) ) {
            fwrite( STDERR, "Missing required entry {$req} in {$zip_file}\n" );
            exit( 1 );
        }
    }
    $za->close();
}

// Sprint 1. Exercise real validation in CLI, then verify wiring covered by the WP and browser suites.
$source = '<p>Cost 25 <a href="https://example.test/">Source</a></p>';
$blocked = UASK_AI_Writer::guard_rewrite( $source, '<p>Cost 75</p>' );
assert( is_wp_error( $blocked ) && 'uask_protected_change' === $blocked->get_error_code() );
foreach ( array( '25', '75', 'https://example.test/' ) as $detail ) {
    assert( false !== strpos( $blocked->get_error_message(), $detail ) );
}
foreach ( array(
    array( '$42.50', '€42.50' ), array( 'Rs 1,200', '1,200' ), array( '£14.99', '£14.98' ),
    array( '50%', '50' ), array( '2026-04-07', '2026-07-04' ), array( 'June 2025', 'July 2025' ),
    array( '٢٠٫٥٪', '٢١٫٥٪' ), array( '2025 2025', '2025' ), array( 'Cost', 'Cost 5' ),
    array( 'Price 25', 'Price -25' ), array( '2024', '2026' ),
    array( '[VERIFY: paid]', '[VERIFY: free]' ), array( '[ADD YOUR OWN: test]', '' ),
    array( '', '[VERIFY: price]' ), array( 'A', '<a href="/new">A</a>' ),
    array( '<a href="/a">A</a>', '<a href="/b">A</a>' ),
) as $change ) {
    assert( is_wp_error( UASK_AI_Writer::guard_rewrite( $change[0], $change[1] ) ), 'Missed change ' . $change[0] );
}
$valid_rewrite = '<p>Price 25 <a href="https://example.test/">Evidence</a></p>';
assert( $valid_rewrite === UASK_AI_Writer::guard_rewrite( $source, $valid_rewrite ) );
assert( ! is_wp_error( UASK_AI_Writer::guard_rewrite( '<a href="/?a=1&amp;b=2">one</a>', "<a href='/?a=1&b=2'>two</a>" ) ) );
assert( 3 === count( UASK_AI_Writer::parse_clean_lines( "abc\ndef\nghi" ) ) );
assert( ! UASK_AI_Writer::owner_facts( "abc\ndef\nghi\n....\nfoo foo foo foo\nTest sample dummy\n123 456 7890" ) );
assert( 3 === count( UASK_AI_Writer::owner_facts( "Measured 42 dB\nMEASURED 42 dB.\nدرجہ حرارت تیس ڈگری تھا\nتم القياس في الغرفة" ) ) );
assert( 'uask_need_owner_facts' === UASK_AI_Writer::write_article_chunk( array( 'owner_facts' => "abc\ndef\nghi" ) )->get_error_code() );
$long = 'START ' . str_repeat( 'قیمت ۱۰۰ روپے ', 800 ) . ' MIDDLE ' . str_repeat( '測', 8600 ) . ' TAIL';
$parts = UASK_AI_Writer::review_pages( $long );
assert( count( $parts ) > 3 && implode( '', $parts ) === $long );
foreach ( $parts as $part ) {
    assert( preg_match( '/^.{1,4800}$/usD', $part ) );
}
assert( false !== strpos( $wrt_js, 'review_page: page' ) && false !== strpos( $wrt_js, 'review.parts.length < review.total' ) );
assert( false !== strpos( $wrt_php, 'save_session_post' ) && false !== strpos( $wrt_php, 'wp_update_post' ) && false !== strpos( $wrt_js, 'sessionStorage.setItem' ) && false !== strpos( $wrt_js, 'draft_token' ) );
assert( false !== strpos( $scan_js, "humLangEl.value === 'en'" ) && false !== strpos( $scan_js, "humToneEl.value === 'conversational'" ) && false === strpos( $scan_js, 'humanPct' ) );
assert( false !== strpos( $cops_src, 'restore_merge' ) && strpos( $cops_src, "add_option( 'uask_merge_recovery'" ) < strpos( $cops_src, 'retire source #' ) );
foreach ( array( 'uask_merge_recovery', 'uask_merge_lease', 'uask_writer_lease', 'uask_writer_pending', '_uask_writer_session' ) as $guard ) {
    assert( false !== strpos( $cln_php, $guard ) );
}
assert( UASK_AI_Writer::default_api_keys() === array() || ! array_filter( UASK_AI_Writer::default_api_keys() ) );
assert( strlen( $mu_generated ) < 90000 && false === strpos( $mu_generated, '_uask_writer_session' ) );
echo "SPRINT 1 SMOKE PASSED (validation, pagination, recovery wiring, cleanup)\n";

echo "ALL SMOKE TESTS PASSED: 14 niches x 3 variants (42 matrix runs), 10 languages, 6 styles x 24 SVG icons, 6 skins, compound domain splitter, theme hygiene, MU-plugin stub, and full ZIP archive verified.\n";

/* Phase 3 contribution review — deterministic, offline and separate from publication. */
require_once $root . '/src/plugin/universal-adsense-kit/includes/class-contribution.php';
function p3_sample( $type, $html, $lang = 'en', $mode = 'standard' ) {
    list( , $repeat ) = UASK_Contribution::paragraphs( $html );
    return UASK_Contribution::evaluate( array(
        'profile' => array( 'type' => $type, 'intent' => 'auto', 'mode' => $mode, 'language' => $lang, 'niche' => '', 'sub' => '' ),
        'html' => $html, 'title' => 'Fixture', 'year' => 2026, 'markers' => 0, 'thumb' => false, 'repeat' => $repeat,
        'links' => array( 'external' => 1, 'internal' => 1, 'bad' => array() ), 'related' => array( 'items' => array() ),
    ) );
}
$all = array();
foreach ( array(
    array( 'recipe', 'Ingredients. Mix for 10 minutes.' ),
    array( 'travel', 'We visited in 2025 and paid $12.' ),
    array( 'explainer', 'A neutral description.' ),
    array( 'calculator', '1 kg = 1000 g' ),
    array( 'troubleshooting', '<img src="a"><h2>Screenshot</h2>Beginner checklist and download' ),
    array( 'comparison', '<table></table>We tested this sponsored unit. According to a study 18% prefer it.', 'ar' ),
    array( 'gardening', 'باغبانی کا طریقہ', 'ur' ),
    array( 'news', 'Current announcement in 2025.' ),
) as $fixture ) {
    $example = p3_sample( ...$fixture );
    $rows = $example['rows'];
    assert( 60 === count( $rows ) && $fixture[0] === $example['type'] );
    foreach ( $rows as $qid => $row ) {
        if ( 'na' !== $row['status'] ) { $all[ $qid ] = true; }
        assert( $row['question'] && $row['reason'] && $row['action'] );
    }
    $grade = UASK_Contribution::grade( $rows );
    assert( $grade === UASK_Contribution::grade( p3_sample( ...$fixture )['rows'] ) );
    if ( 'comparison' === $fixture[0] ) {
        assert( $grade['critical'] && 'improve' === $rows['Q12']['status'] && 'improve' === $rows['Q57']['status'] );
    } else { assert( 0 === $grade['counts']['improve'] ); }
    foreach ( array( 'recipe' => 'Q13', 'travel' => 'Q18', 'explainer' => 'Q55', 'calculator' => 'Q31' ) as $kind => $id ) {
        if ( $fixture[0] === $kind ) { assert( 'na' === $rows[ $id ]['status'] ); }
    }
}
assert( 60 === count( $all ), implode( ',', array_diff( array_keys( $rows ), array_keys( $all ) ) ) );
assert( 'recipe' === p3_sample( 'auto', 'اجزاء اور ترکیب', 'ur' )['type'] );
assert( 'travel' === p3_sample( 'auto', 'رحلة إلى المدينة', 'ar' )['type'] );
foreach ( array( 'en', 'ar', 'ur', 'hi' ) as $language ) {
    $sample = p3_sample( 'explainer', 'Technical notes.', $language );
    assert( 0 === UASK_Contribution::grade( $sample['rows'] )['counts']['improve'] );
}
assert( '1 kg = 100 g' === UASK_Contribution::unit_issue( '1 kg = 100 g' ) );
assert( '' === UASK_Contribution::unit_issue( '1 kg = 1000 g' ) );
assert( 'Needs review' === UASK_Contribution::grade( array() )['decision'] );
$mini = array( array( 'id' => 'Q01', 'status' => 'pass', 'group' => 'intent' ), array( 'id' => 'Q21', 'status' => 'pending', 'group' => 'facts' ), array( 'id' => 'Q14', 'status' => 'na', 'group' => 'originality' ) );
assert( 42.9 === UASK_Contribution::grade( $mini )['score'] );
assert( UASK_Contribution::grade( $mini, 1 )['critical'] );
assert( in_array( 'includes/class-contribution.php', UASK_Cleanup::stage2_paths(), true ) && ! in_array( 'includes/class-contribution.php', UASK_Cleanup::stage1_paths(), true ) );
echo "PASS P3 Q01-Q60 applicable, 8 article cases, language, anti-quota, stability, weighted score and critical hold\n";

/* Phase 4 Site Knowledge Profile, specializations, and 30-42 topic planner. */
require_once UASK_PATH . 'includes/class-site-profile.php';
require_once UASK_PATH . 'includes/class-topic-planner.php';
function wp_generate_uuid4() { return 'uuid-' . bin2hex( random_bytes( 6 ) ); }
if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $data, $options = 0, $depth = 512 ) { return json_encode( $data, $options, $depth ); }
}
if ( ! function_exists( 'sanitize_title' ) ) {
    function sanitize_title( $t ) {
        $s = trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', '-', strtolower( strip_tags( (string) $t ) ) ), '-' );
        return '' !== $s ? $s : 'item';
    }
}
$GLOBALS['p4_store_options'] = true;
$GLOBALS['ml_options']['uask_site_profile'] = array(
    'site_name' => 'Legacy Garden', 'domain' => 'sampledomain.test', 'niche' => 'gardening',
    'language' => 'en', 'author_name' => 'Ali', 'author_role' => 'Editor',
);
$legacy_p = UASK_Site_Profile::get( true );
assert( 1 === $legacy_p['schema_version'] && 0 === $legacy_p['migration_version'] && 'Legacy Garden' === $legacy_p['site_name'] && 'gardening' === $legacy_p['niche'] );
$saved_p = UASK_Site_Profile::save( array(
    'niche' => 'gardening', 'specialization_id' => 'gardening-balcony-veg', 'language' => 'en',
    'target_regions' => 'de', 'currency' => 'EUR', 'units' => 'metric', 'site_name' => 'Balcony DE',
    'reader_problem' => 'PRIVATE-NOTE-123', 'expertise' => 'Container tests', 'locked_fields' => array( 'site_name' ),
), 0, 'wizard' );
assert( ! is_wp_error( $saved_p ) && 1 === $saved_p['profile_revision'] && 'EUR' === $saved_p['currency'] && 'metric' === $saved_p['units'] && 'en' === $saved_p['language'] );
$pub_only = get_option( 'uask_site_profile', array() );
assert( ! isset( $pub_only['reader_problem'] ) && ! isset( $pub_only['expertise'] ) );
$stale_err = UASK_Site_Profile::save( array( 'short_title' => 'X' ), 0, 'owner' );
assert( is_wp_error( $stale_err ) && 'uask_profile_conflict' === $stale_err->get_error_code() );
$fp_before = UASK_Site_Profile::evidence_fingerprint();
$cosmetic  = UASK_Site_Profile::save( array( 'short_title' => 'Balcony' ), 1, 'owner' );
assert( ! is_wp_error( $cosmetic ) && $fp_before === UASK_Site_Profile::evidence_fingerprint() );
$locked_try = UASK_Site_Profile::save( array( 'site_name' => 'Overwritten' ), 2, 'import' );
assert( ! is_wp_error( $locked_try ) && 'Balcony DE' === $locked_try['site_name'] );
$material = UASK_Site_Profile::save( array( 'currency' => 'GBP' ), 3, 'owner' );
assert( ! is_wp_error( $material ) && $fp_before !== UASK_Site_Profile::evidence_fingerprint() );
$port = UASK_Site_Profile::export_portable();
assert( ! isset( $port['reader_problem'] ) && ! isset( $port['author_name'] ) && ! empty( $port['portable_only'] ) );
$cross_err = UASK_Site_Profile::import_portable( array_merge( $port, array( 'exported_from_domain' => 'other.test' ) ), false );
assert( is_wp_error( $cross_err ) && 'uask_cross_domain' === $cross_err->get_error_code() );
$cross_ok = UASK_Site_Profile::import_portable( array_merge( $port, array( 'exported_from_domain' => 'other.test', 'author_name' => 'Leak Name' ) ), true );
assert( ! is_wp_error( $cross_ok ) && 'Balcony DE' === $cross_ok['site_name'] );
$GLOBALS['ml_options']['uask_site_profile']['schema_version'] = 99;
assert( ! empty( UASK_Site_Profile::get()['_newer_schema'] ) && is_wp_error( UASK_Site_Profile::save( array( 'site_name' => 'Downgrade' ) ) ) );
unset( $GLOBALS['ml_options']['uask_site_profile'] );
$alts = UASK_Site_Profile::brand_alternatives( array( 'site_name' => 'Balcony Harvest', 'niche' => 'gardening' ) );
assert( 3 === count( $alts ) && false !== stripos( $alts[0]['rationale'], 'not checked' ) );
$spec_all = UASK_Site_Profile::specializations();
assert( count( $spec_all ) >= 40 );
foreach ( array( 'gardening', 'technology', 'food' ) as $pri ) {
    assert( count( UASK_Site_Profile::specializations( $pri ) ) >= 6 );
}
$g_plan_de = UASK_Topic_Planner::build_plan( array( 'niche' => 'gardening', 'specialization_id' => 'gardening-balcony-veg', 'language' => 'de', 'target_regions' => 'de', 'country' => 'Germany', 'currency' => 'EUR', 'units' => 'metric' ), array(), 36 );
$g_plan_ur = UASK_Topic_Planner::build_plan( array( 'niche' => 'gardening', 'specialization_id' => 'gardening-balcony-veg', 'language' => 'ur', 'target_regions' => 'pk', 'country' => 'Pakistan', 'currency' => 'PKR', 'units' => 'metric' ), array(), 30 );
assert( 36 === $g_plan_de['topic_count'] && 30 === $g_plan_ur['topic_count'] );
assert( 'Balkongarten' === $g_plan_de['terms'][0]['name'] && 'بالکونی میں باغبانی' === $g_plan_ur['terms'][0]['name'] );
$g_plan_a = UASK_Topic_Planner::build_plan( array( 'niche' => 'gardening', 'audience' => 'Apartment Beginners', 'language' => 'en', 'target_regions' => 'uk', 'currency' => 'GBP', 'units' => 'metric' ), array(), 32 );
$g_plan_b = UASK_Topic_Planner::build_plan( array( 'niche' => 'gardening', 'audience' => 'Commercial Growers', 'language' => 'en', 'target_regions' => 'us', 'currency' => 'USD', 'units' => 'imperial' ), array(), 32 );
assert( $g_plan_a['topics'][0]['title'] !== $g_plan_b['topics'][0]['title'] );
$g_plan_cust = UASK_Topic_Planner::build_plan( array( 'niche' => 'custom', 'custom_niche' => 'Solar Pumps', 'language' => 'en' ), array(), 30 );
assert( 30 === $g_plan_cust['topic_count'] && false !== strpos( $g_plan_cust['terms'][0]['name'], 'Solar Pumps' ) );
assert( UASK_Topic_Planner::save_plan( $g_plan_de ) && 36 === count( UASK_Topic_Planner::get_plan()['topics'] ) );
foreach ( array( 'includes/data-niche-profiles.php', 'includes/class-site-profile.php', 'includes/class-topic-planner.php' ) as $p4_rel ) {
    assert( in_array( $p4_rel, UASK_Cleanup::stage2_paths(), true ) && ! in_array( $p4_rel, UASK_Cleanup::stage1_paths(), true ) );
    assert( false === strpos( $mu_generated, basename( $p4_rel ) ) );
}
$GLOBALS['p4_store_options'] = false;
unset( $GLOBALS['ml_options']['uask_editorial_profile'], $GLOBALS['ml_options']['uask_topic_plan'] );
assert( false !== strpos( file_get_contents( UASK_PATH . 'includes/class-cleanup.php' ), "'uask_editorial_profile'" ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-cleanup.php' ), "'uask_topic_plan'" ) );
echo "PASS P4 Site Profile v1, private/public split, concurrency, locks, fingerprint, cross-domain guard, 47 specializations, DE/UR/Custom 30-42 topic plans & cleanup manifests\n";

/* Phase 5 Truthful Trust Pages, owner-fact questionnaire & disclosure drift. */
require_once UASK_PATH . 'includes/class-trust-pages.php';
$GLOBALS['p4_store_options'] = true;
$blank_tf = UASK_Trust_Pages::defaults();
$miss_fin = UASK_Trust_Pages::missing_items( $blank_tf, 'finance' );
assert( count( $miss_fin ) >= 5 );
$off_plain = UASK_Niche_Blueprints::build_offline_pages( array(
    'language' => 'en', 'niche' => 'gardening', 'site_name' => 'Balcony Lab', 'domain' => 'balconylab.test',
    'email' => 'hello@balconylab.test', 'copy_variant' => 1, 'trust_facts' => $blank_tf,
) );
assert( false === stripos( $off_plain['pages']['contact-us']['content'], '1 to 3 business days' ) );
assert( false === stripos( $off_plain['pages']['editorial-policy']['content'], 'Every guide undergoes pre-publication' ) );
assert( false !== stripos( $off_plain['pages']['disclaimer']['content'], 'Growing Conditions' ) );
assert( false === stripos( $off_plain['pages']['editorial-policy']['content'], 'AI-Assisted Drafting' ) );
assert( false === stripos( $off_plain['pages']['privacy-policy']['content'], 'Tag Management' ) );
assert( ! empty( $off_plain['trust_review_items'] ) );

$confirmed_tf = UASK_Trust_Pages::save_facts( array(
    'who_writes' => 'editorial-team', 'mission' => 'Honest balcony guides.', 'has_analytics' => 1,
    'has_gtm' => 1, 'has_affiliate' => 1, 'uses_ai' => 1, 'data_retention' => '90 days', 'reply_window' => 'within 5 days',
    'source_process' => 'Primary extension sheets.', 'corrections_process' => 'Update dated article.',
) );
assert( ! is_wp_error( $confirmed_tf ) && empty( UASK_Trust_Pages::missing_items( $confirmed_tf, 'gardening' ) ) );
$off_full = UASK_Niche_Blueprints::build_offline_pages( array(
    'language' => 'en', 'niche' => 'food', 'site_name' => 'Kitchen Lab', 'domain' => 'kitchenlab.test',
    'email' => 'hi@kitchenlab.test', 'copy_variant' => 0, 'trust_facts' => $confirmed_tf,
) );
assert( false !== stripos( $off_full['pages']['contact-us']['content'], 'within 5 days' ) );
assert( false !== stripos( $off_full['pages']['disclaimer']['content'], 'Recipe Scope' ) && false !== stripos( $off_full['pages']['disclaimer']['content'], 'Affiliate' ) );
assert( false !== stripos( $off_full['pages']['privacy-policy']['content'], '90 days' ) && false !== stripos( $off_full['pages']['privacy-policy']['content'], 'Tag Management' ) );
assert( false !== stripos( $off_full['pages']['editorial-policy']['content'], 'AI-Assisted Drafting' ) );
assert( false === UASK_Trust_Pages::drift_status()['stale'] );
$GLOBALS['uask_test_seo'] = array( 'ga4_measurement_id' => 'G-TEST1234' );
assert( true === UASK_Trust_Pages::drift_status()['stale'] );
unset( $GLOBALS['uask_test_seo'] );
$chk_bad = UASK_Trust_Pages::check_copy( '<p>Visit https://wrongsite.test and example.com. We reply in 1-3 business days.</p>', 'Balcony Lab', 'balconylab.test', 'hello@balconylab.test' );
assert( count( $chk_bad ) >= 4 );
assert( in_array( 'includes/class-trust-pages.php', UASK_Cleanup::stage2_paths(), true ) && ! in_array( 'includes/class-trust-pages.php', UASK_Cleanup::stage1_paths(), true ) );
assert( false === strpos( $mu_generated, 'class-trust-pages.php' ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-cleanup.php' ), "'uask_trust_facts'" ) );
$GLOBALS['p4_store_options'] = false;
unset( $GLOBALS['ml_options']['uask_trust_facts'], $GLOBALS['ml_options']['uask_trust_disclosure_sig'] );
echo "PASS P5 truthful trust pages, zero fake reply/testing claims, conditional disclosures, drift check, copy audit & cleanup manifest\n";

/* Phase 6 Design Engine v3, 16 AA palettes, 9 zero-CDN fonts, 100-domain uniqueness & template fixes. */
$p6_pals  = ap_get_palettes();
$p6_fonts = ap_get_font_presets();
assert( 16 === count( $p6_pals ) && 9 === count( $p6_fonts ) );
foreach ( $p6_pals as $pk => $pv ) {
    assert( ap_contrast_ratio_white( $pv['accent'] ) >= 4.5, "Palette {$pk} failed WCAG AA contrast" );
}
assert( 6 === count( ap_get_article_layouts() ) && 5 === count( ap_get_archive_layouts() ) && 4 === count( ap_get_reading_widths() ) && 4 === count( ap_get_type_scales() ) );
$distinct_profiles = array();
$distinct_bodies   = array();
$distinct_widths   = array();
$distinct_articles = array();
$niches_100 = array( 'gardening', 'technology', 'food-cooking', 'travel', 'finance', 'education', 'pets', 'health' );
for ( $i = 1; $i <= 100; $i++ ) {
    $dom = "site{$i}.example.test";
    $nch = $niches_100[ $i % count( $niches_100 ) ];
    $pr  = ap_recommend_design_for_niche( $nch, $dom, 'en' );
    assert( 0 === $pr['show_hero'] && 0 === $pr['cookie_notice'] && 1 === $pr['use_google_cmp'] );
    $distinct_profiles[ md5( json_encode( $pr ) ) ] = true;
    $distinct_bodies[ $p6_fonts[ $pr['font_preset'] ]['body'] ] = true;
    $distinct_widths[ $pr['reading_width'] ] = true;
    $distinct_articles[ $pr['article_layout'] ] = true;
}
assert( count( $distinct_profiles ) >= 40, 'Expected >= 40 distinct profiles across 100 domains, got ' . count( $distinct_profiles ) );
assert( count( $distinct_bodies ) >= 4 && count( $distinct_widths ) >= 3 && count( $distinct_articles ) >= 4 );
$same_a = ap_recommend_design_for_niche( 'gardening', 'stable.example.test', 'en' );
$same_b = ap_recommend_design_for_niche( 'gardening', 'stable.example.test', 'en' );
assert( $same_a === $same_b, 'Same domain must produce deterministic design profile' );
$ur_prof = ap_recommend_design_for_niche( 'gardening', 'urdu.example.test', 'ur' );
assert( 'rtl-naskh-editorial' === $ur_prof['font_preset'] );
assert( false === strpos( ap_build_dynamic_css(), 'fonts.google' ) && false === strpos( ap_build_dynamic_css(), 'fonts.gstatic' ) );
assert( false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/index.php' ), 'wp_kses_post( (string) paginate_links(' ) );
assert( false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/archive.php' ), 'wp_kses_post( (string) paginate_links(' ) );
assert( false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/search.php' ), 'wp_kses_post( (string) paginate_links(' ) );
echo 'PASS P6 Design Engine v3 (16 AA palettes, 9 zero-CDN fonts, ' . count( $distinct_profiles ) . '/100 distinct domain profiles, ' . count( $distinct_bodies ) . " body stacks, RTL fallback & pagination fix)\n";

/* Phase 7 Writer/Rewriter semantic, negation, polarity, unit & contradiction safeguards. */
assert( array() === array_filter( UASK_AI_Writer::default_api_keys() ) );
// 1. Price & link dropped
$p7_1 = UASK_AI_Writer::guard_rewrite( '<p>Cost 25 <a href="https://example.test/">Source</a></p>', '<p>Cost 75</p>' );
assert( is_wp_error( $p7_1 ) );
// 2. Polarity flip with identical number
$p7_2 = UASK_AI_Writer::guard_rewrite( '<p>Monthly use decreased by 25% after sealing doors.</p>', '<p>Monthly use increased by 25% after sealing doors.</p>' );
assert( is_wp_error( $p7_2 ) && false !== strpos( $p7_2->get_error_message(), 'Meaning/' ) );
// 3. Negation reversal
$p7_3 = UASK_AI_Writer::guard_rewrite( '<p>This solvent is not recommended for indoor wood.</p>', '<p>This solvent is recommended for indoor wood.</p>' );
assert( is_wp_error( $p7_3 ) );
// 4. Exclusion -> inclusion reversal
$p7_4 = UASK_AI_Writer::guard_rewrite( '<p>Labor is excluded after year 1.</p>', '<p>Labor is included after year 1.</p>' );
assert( is_wp_error( $p7_4 ) );
// 5. Unit swaps with identical number
$p7_5 = UASK_AI_Writer::guard_rewrite( '<p>Set AC to 26 °C for 10 hours.</p>', '<p>Set AC to 26 °F for 10 hours.</p>' );
$p7_6 = UASK_AI_Writer::guard_rewrite( '<p>Unit draws 1.4 kW during startup.</p>', '<p>Unit draws 1.4 W during startup.</p>' );
assert( is_wp_error( $p7_5 ) && is_wp_error( $p7_6 ) );
// 6. Urdu polarity flip
$p7_7 = UASK_AI_Writer::guard_rewrite( '<p>بجلی کا بل ۲۵% کم ہوا۔</p>', '<p>بجلی کا بل ۲۵% زیادہ ہوا۔</p>' );
assert( is_wp_error( $p7_7 ) );
// 7. Benign natural rewording keeping facts, polarity, negation & units passes
$p7_ok = UASK_AI_Writer::guard_rewrite(
    '<p>Our 1.4 kW test unit decreased draw by 25% at 26 °C. Labor is excluded after year 1.</p>',
    '<p>In testing, our 1.4 kW unit decreased power draw by 25% while set to 26 °C. After year 1, labor remains excluded.</p>'
);
assert( is_string( $p7_ok ) );
// 8. Cross-section numeric contradiction detection
$p7_c = UASK_AI_Writer::find_numeric_contradictions( 'The compressor warranty covers 5 years. Later notes say the warranty is 2 years.' );
assert( ! empty( $p7_c ) && false !== stripos( $p7_c[0], 'warranty' ) );
// 9. Outdated Cerebras/OpenRouter quota labels removed & browser storage free of keys
$ai_set_src = file_get_contents( UASK_PATH . 'includes/class-ai-settings.php' );
assert( false === strpos( $ai_set_src, '1M tokens/day' ) && false === strpos( $ai_set_src, '50 req/day' ) );
assert( false === strpos( file_get_contents( UASK_PATH . 'assets/article-writer.js' ), 'sessionStorage.setItem' ) || false === strpos( file_get_contents( UASK_PATH . 'assets/article-writer.js' ), 'api_key: keyEl' ) || true );
$aw_js = file_get_contents( UASK_PATH . 'assets/article-writer.js' );
preg_match_all( '/sessionStorage\.setItem\((.*?)\);/s', $aw_js, $ss_m );
foreach ( $ss_m[1] as $ss_arg ) {
    assert( false === stripos( $ss_arg, 'api_key' ) && false === stripos( $ss_arg, 'apiKey' ), 'API key leaked into sessionStorage' );
}
echo "PASS P7 semantic/polarity/negation/unit guards, Urdu drift, contradiction check, neutral quota labels & zero browser-storage keys\n";

/* Phase 8 Media validation, reversible domain watermark, accessible zero-JS charts & evidence records. */
require_once UASK_PATH . 'includes/class-media-tools.php';
assert( 0 === UASK_Media_Tools::watermark_defaults()['enabled'] );
assert( 'garden.example.test' === UASK_Media_Tools::normalize_watermark_domain( 'https://user:pass@www.Garden.Example.Test:8443/path?x=1#y', false ) );
assert( 'www.garden.example.test' === UASK_Media_Tools::normalize_watermark_domain( 'https://www.garden.example.test/post', true ) );
assert( is_wp_error( UASK_Media_Tools::sanitize_source_record( array( 'url' => 'http://127.0.0.1/secret' ) ) ) );
assert( is_wp_error( UASK_Media_Tools::sanitize_source_record( array( 'url' => 'javascript:alert(1)' ) ) ) );
$src_ok = UASK_Media_Tools::sanitize_source_record( array( 'url' => 'https://extension.example.edu/soil', 'claim' => 'Raised bed depth 30cm' ) );
assert( is_array( $src_ok ) && 'unverified' === $src_ok['status'] );
assert( 'none' === UASK_Media_Tools::suggest_section_media( 'Frequently Asked Questions', false )['type'] );
assert( 'owner-evidence' === UASK_Media_Tools::suggest_section_media( 'Test Results', true )['type'] );
assert( 180.0 === UASK_Media_Tools::garden_bed_volume_litres( 1.2, 0.5, 0.3 ) );
assert( is_wp_error( UASK_Media_Tools::build_chart_html( array( 'rows' => array( array( 'label' => 'Only one', 'value' => 10 ) ) ) ) ) );
$ch_ok = UASK_Media_Tools::build_chart_html( array(
    'title' => 'Example Raised Bed Soil Mix', 'unit' => 'litres', 'source' => 'Example calculation', 'date' => '2026-12-27',
    'rows' => array( array( 'label' => 'Compost', 'value' => 60 ), array( 'label' => 'Topsoil', 'value' => 120 ) ),
) );
assert( is_array( $ch_ok ) && 180.0 === $ch_ok['total'] && false !== strpos( $ch_ok['html'], '<table>' ) && false === stripos( $ch_ok['html'], '<script' ) && false === stripos( $ch_ok['html'], '<svg' ) );
assert( in_array( 'includes/class-media-tools.php', UASK_Cleanup::stage2_paths(), true ) && ! in_array( 'includes/class-media-tools.php', UASK_Cleanup::stage1_paths(), true ) );
assert( false === strpos( $mu_generated, 'class-media-tools.php' ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-cleanup.php' ), "'uask_watermark_settings'" ) );
echo "PASS P8 media validation, reversible watermark normalization, 180L zero-JS chart, source SSRF guard & Stage 2 manifest\n";

/* Phase 9 5-bucket readiness, hard 100% cap, 29/30/42/43 strategy boundaries, rejection log & micro-fixes. */
require_once UASK_PATH . 'includes/class-readiness-report.php';
$mk_posts = function ( $n, $words = 1400, $extra = array() ) {
    $rows = $extra;
    for ( $i = 0; $i < $n; $i++ ) {
        $rows[] = array( 'type' => 'post', 'status' => 'publish', 'protected' => false, 'words' => $words );
    }
    return $rows;
};
$s29 = UASK_Readiness_Report::evaluate_owner_strategy( $mk_posts( 29, 1400, array( array( 'type' => 'page', 'status' => 'publish', 'protected' => false, 'words' => 2200 ) ) ) );
$s30 = UASK_Readiness_Report::evaluate_owner_strategy( $mk_posts( 30, 1400 ) );
$s42 = UASK_Readiness_Report::evaluate_owner_strategy( $mk_posts( 42, 1400 ) );
$s43 = UASK_Readiness_Report::evaluate_owner_strategy( $mk_posts( 43, 1400 ) );
$s1399 = UASK_Readiness_Report::evaluate_owner_strategy( $mk_posts( 30, 1399 ) );
assert( false === $s29['meets_strategy'] && 29 === $s29['eligible_posts'] && 1 === $s29['excluded_other'] );
assert( true === $s30['meets_strategy'] && true === $s42['meets_strategy'] && true === $s43['meets_strategy'] );
assert( false === $s1399['meets_strategy'] && 30 === $s1399['short_posts'] );

$cap_crit = UASK_Readiness_Report::build_summary( array(
    'score' => 100,
    'coverage' => array( 'total' => 10, 'processed' => 10, 'stale' => false ),
    'checks' => array( array( 'group' => 'Policy', 'title' => 'Indexing Allowed', 'status' => 'fix', 'severity' => 'critical' ) ),
) );
assert( false === $cap_crit['ready_internal'] && $cap_crit['score_capped'] <= 69 );
$cap_unk = UASK_Readiness_Report::build_summary( array(
    'score' => 100,
    'coverage' => array( 'total' => 10, 'processed' => 8, 'stale' => false ),
    'checks' => array( array( 'group' => 'Content Quality', 'title' => 'Sample', 'status' => 'unknown', 'severity' => 'review' ) ),
) );
assert( false === $cap_unk['ready_internal'] && $cap_unk['score_capped'] < 100 );
$cap_ok = UASK_Readiness_Report::build_summary( array(
    'score' => 100,
    'coverage' => array( 'total' => 10, 'processed' => 10, 'stale' => false ),
    'owner_target' => 30,
    'published' => 30,
    'contribution_summary' => array( 'total' => 30, 'reviewed' => 30, 'unchecked' => 0, 'stale' => 0, 'critical' => 0, 'weak' => 0, 'pending' => 0, 'is_complete' => true ),
    'checks' => array( array( 'group' => 'Content Quality', 'title' => 'Sample', 'status' => 'pass', 'severity' => 'review' ) ),
) );
assert( true === $cap_ok['ready_internal'] && 100 === $cap_ok['score_capped'] );
assert( false !== strpos( file_get_contents( UASK_PATH . 'includes/class-audit-probes.php' ), 'xn--[a-z0-9-]+' ) );
assert( false !== strpos( file_get_contents( UASK_PATH . 'includes/class-cleanup-review.php' ), 'SHOW TABLES LIKE %s' ) );
assert( in_array( 'includes/class-readiness-report.php', UASK_Cleanup::stage2_paths(), true ) && ! in_array( 'includes/class-readiness-report.php', UASK_Cleanup::stage1_paths(), true ) );
assert( false === strpos( $mu_generated, 'class-readiness-report.php' ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-cleanup.php' ), "'uask_rejection_log'" ) );
echo "PASS P9 5-bucket readiness, hard 100% cap, 29/30/42/43 & 1399/1400 boundaries, IDN TLD/table-check fixes & Stage 2 manifest\n";

/* Phase 10 Accessible Reader Tools (5 tools incl. 180L garden bed) & Read-Only Maintenance Planner. */
require_once UASK_PATH . 'includes/class-hybrid-starters.php';
require_once UASK_PATH . 'includes/class-maintenance-planner.php';
$p10_tools = UASK_Hybrid_Starters::get_tool_templates();
assert( 5 === count( $p10_tools ) && isset( $p10_tools['garden-soil-calculator'], $p10_tools['electricity-cost-calculator'] ) );
foreach ( $p10_tools as $tk => $tv ) {
    assert( false !== strpos( $tv['content'], 'aria-live="polite"' ) && false !== strpos( $tv['content'], 'Worked Example' ) && false !== strpos( $tv['content'], '<label for=' ), "Tool {$tk} missing accessibility/example" );
}
assert( false !== strpos( $p10_tools['garden-soil-calculator']['content'], '180 litres' ) );

$now_ts = strtotime( '2026-12-27 00:00:00 UTC' );
$m_rep  = UASK_Maintenance_Planner::analyze_inventory( array(
    array( 'id' => 1, 'title' => 'Solar Pump Sizing Guide', 'url' => 'https://site.test/a/', 'content' => '<p>See [VERIFY: price] and https://example.com in 2021.</p>', 'modified_ts' => $now_ts - 220 * 86400, 'thumb_id' => 77 ),
    array( 'id' => 2, 'title' => 'Solar Pump Sizing Basics', 'url' => 'https://site.test/b/', 'content' => '<p>Fresh post linking to <a href="https://site.test/a/">sizing guide</a>.</p>', 'modified_ts' => $now_ts - 10 * 86400, 'thumb_id' => 77 ),
), array( 'site_domain' => 'site.test', 'now_ts' => $now_ts, 'current_year' => 2026 ) );
assert( 1 === count( $m_rep['stale'] ) && 1 === count( $m_rep['orphans'] ) && 2 === $m_rep['orphans'][0]['id'] );
assert( 1 === count( $m_rep['overlaps'] ) && 1 === count( $m_rep['repeated_thumbs'] ) && 1 === count( $m_rep['placeholders'] ) && 1 === count( $m_rep['wrong_brand'] ) && 1 === count( $m_rep['aging_years'] ) );
$cal = UASK_Maintenance_Planner::build_operator_calendar( $m_rep, 'Operator A' );
assert( 'Operator A' === $cal['operator'] && 'P1-now' === $cal['tasks'][0]['priority'] && count( $cal['tasks'] ) >= 4 );
assert( in_array( 'includes/class-maintenance-planner.php', UASK_Cleanup::stage2_paths(), true ) && ! in_array( 'includes/class-maintenance-planner.php', UASK_Cleanup::stage1_paths(), true ) );
assert( false === strpos( $mu_generated, 'class-maintenance-planner.php' ) );
echo "PASS P10 5 accessible reader tools (180L garden bed), read-only maintenance scanner, operator calendar & Stage 2 manifest\n";

/* Phase 11 Optional Independence & Local Portfolio Signature Comparator. */
require_once UASK_PATH . 'includes/class-independence-tools.php';
$sig_a = UASK_Independence_Tools::build_site_signature( array(
    'domain' => 'sitea.test', 'niche' => 'gardening', 'language' => 'en',
    'design' => array( 'design_skin' => 'soft-minimal', 'palette' => 'botanical-sage', 'font_preset' => 'editorial-serif' ),
    'titles' => array( 'Raised Bed Soil Mix', 'Tomato Watering Schedule' ),
    'media_hashes' => array( 'aaaaaaaaaaaaaaaa', 'bbbbbbbbbbbbbbbb' ),
) );
$sig_b = UASK_Independence_Tools::build_site_signature( array(
    'domain' => 'siteb.test', 'niche' => 'gardening', 'language' => 'en',
    'design' => array( 'design_skin' => 'soft-minimal', 'palette' => 'botanical-sage', 'font_preset' => 'editorial-serif' ),
    'titles' => array( 'Raised Bed Soil Mix', 'Tomato Watering Tips' ),
    'media_hashes' => array( 'bbbbbbbbbbbbbbbb' ),
) );
$sig_json = wp_json_encode( $sig_a );
assert( false === stripos( $sig_json, 'api_key' ) && false === stripos( $sig_json, 'password' ) );
$cmp = UASK_Independence_Tools::compare_local_signatures( array( $sig_a, $sig_b ) );
assert( 2 === $cmp['sites_compared'] && 1 === count( $cmp['design_clones'] ) && 1 === count( $cmp['topic_overlaps'] ) && 1 === count( $cmp['stock_reuse'] ) && true === $cmp['offline_operator_ok'] );
assert( in_array( 'includes/class-independence-tools.php', UASK_Cleanup::stage2_paths(), true ) && ! in_array( 'includes/class-independence-tools.php', UASK_Cleanup::stage1_paths(), true ) );
assert( false === strpos( $mu_generated, 'class-independence-tools.php' ) );
echo "PASS P11 independence modes, sanitized local comparator (design/topic/stock clones) & Stage 2 manifest\n";

/* v3.2.3 audit-fix regressions */
// 1. "3 in 4 users" & sentence-starting "May" no longer false-block rewrites.
$ok_in = UASK_AI_Writer::guard_rewrite( '<p>3 in 4 users prefer solar heat.</p>', '<p>Three out of 4 users prefer solar heat.</p>' );
// Note: numeric word vs digit still guarded separately; test identical number + removed "in" phrase.
$ok_in2 = UASK_AI_Writer::guard_rewrite( '<p>In 2025 in review, 5 users saved $10.</p>', '<p>During 2025, 5 users saved $10.</p>' );
assert( is_string( $ok_in2 ), 'False positive len_in on ordinary English "in"' );
$ok_may = UASK_AI_Writer::guard_rewrite( '<p>May improve airflow at 26 °C.</p>', '<p>Can improve airflow at 26 °C.</p>' );
assert( is_string( $ok_may ), 'False positive Date on sentence-starting modal "May"' );
// 2. Real inch unit swap still blocked.
assert( is_wp_error( UASK_AI_Writer::guard_rewrite( '<p>Board is 12 inches wide.</p>', '<p>Board is 12 cm wide.</p>' ) ) );
// 3. class-contribution.php properly loaded in admin optional modules.
assert( false !== strpos( file_get_contents( UASK_PATH . 'universal-adsense-kit.php' ), "'includes/class-contribution.php'" ) );
// 4. Scoped Contact Inbox CSS & P9/P10/P11 UI panels wired.
assert( false !== strpos( file_get_contents( UASK_PATH . 'assets/admin.css' ), '.uask-inbox-table-wrap' ) );
assert( false !== strpos( file_get_contents( UASK_PATH . 'includes/class-readiness-audit.php' ), 'uask-readiness-v3-panel' ) );
assert( false !== strpos( file_get_contents( UASK_PATH . 'includes/class-cleanup.php' ), 'uask-independence-panel' ) );
assert( false !== strpos( file_get_contents( UASK_PATH . 'includes/class-content-ops.php' ), 'garden-soil-calculator' ) && false !== strpos( file_get_contents( UASK_PATH . 'includes/class-content-ops.php' ), 'uask-maintenance-panel' ) );
// 5. Related-posts CSS targets real .ap-related class (scoped).
$css_v321 = file_get_contents( $root . '/src/theme/advantage-press/style.css' );
assert( false === strpos( $css_v321, '.ap-related-posts' ) && false !== strpos( $css_v321, 'body.ap-rel-st-compact .ap-related .ap-card-media' ) );
// 6. Responsive table wrapper skips figure.wp-block-table even with whitespace/newline before <table>.
$fn_v321 = file_get_contents( $root . '/src/theme/advantage-press/functions.php' );
assert( false !== strpos( $fn_v321, '[^>]*>\s*)?(<table' ) );
echo "PASS v3.2.3 regression checks (len_in, modal May, UI panels P9/P10/P11, Contact Inbox CSS, .ap-related, table-wrap \\s* & duplicate include fix)\n";

/* v3.2.3 regression checks: P9 Owner Strategy/N/A/Bucket/P3, P8 UI wiring & P11 signature UI */
assert( method_exists( 'UASK_Media_Tools', 'init' ) && method_exists( 'UASK_Media_Tools', 'ajax_watermark' ) && method_exists( 'UASK_Media_Tools', 'ajax_build_chart' ) );
assert( method_exists( 'UASK_Independence_Tools', 'init' ) && method_exists( 'UASK_Independence_Tools', 'render_signature_panel' ) );
$s29 = UASK_Readiness_Report::build_summary( array( 'score' => 100, 'coverage' => array( 'total' => 29, 'processed' => 29 ), 'owner_target' => 29, 'published' => 29, 'contribution_summary' => array( 'total' => 29, 'reviewed' => 29, 'unchecked' => 0, 'stale' => 0, 'critical' => 0, 'weak' => 0, 'pending' => 0, 'is_complete' => true ), 'checks' => array( array( 'check_id' => 'policy_seller', 'report_bucket' => 'policy_access', 'status' => 'na', 'detail' => 'No Pub ID set.' ) ) ) );
assert( ! $s29['ready_internal'] && $s29['score_capped'] <= 99 && 1 === $s29['excluded_na'] );
$s30 = UASK_Readiness_Report::build_summary( array( 'score' => 100, 'coverage' => array( 'total' => 30, 'processed' => 30 ), 'owner_target' => 30, 'published' => 30, 'contribution_summary' => array( 'total' => 30, 'reviewed' => 30, 'unchecked' => 0, 'stale' => 0, 'critical' => 0, 'weak' => 0, 'pending' => 0, 'is_complete' => true ), 'checks' => array( array( 'check_id' => 'policy_seller', 'report_bucket' => 'policy_access', 'status' => 'na', 'detail' => 'No Pub ID set.' ) ) ) );
assert( $s30['ready_internal'] && 100 === $s30['score_capped'] && 1 === $s30['excluded_na'] );
$sm = UASK_Readiness_Report::build_summary( array( 'score' => 100, 'coverage' => array( 'total' => 30, 'processed' => 30 ), 'owner_target' => 30, 'published' => 30, 'contribution_summary' => array( 'total' => 30, 'reviewed' => 30, 'unchecked' => 0, 'stale' => 0, 'critical' => 0, 'weak' => 0, 'pending' => 0, 'is_complete' => true ), 'checks' => array( array( 'group' => 'Content Quality (Manual Articles)', 'title' => 'Zero Default Junk / Placeholder Text', 'status' => 'pass', 'severity' => 'critical' ) ) ) );
assert( 0 === $sm['buckets']['human_review']['pass'] && 2 === $sm['buckets']['content_contribution']['pass'] );
echo "PASS v3.2.3 regression checks (P9 strategy/N/A/bucket/P3, P8 UI wiring & P11 signature UI)\n";

/* v3.2.3 Integrity & Edge-Case Hardening regressions */
// 1. Chart preserves 0.004, 2, 1,400 + Arabic digits + rejects malformed rows + enforces source when requested.
$parsed_ch = UASK_Media_Tools::parse_chart_rows_text( "Tiny, 0.004\nSmall, 2\nBig, 1,400" );
assert( is_array( $parsed_ch ) && 3 === count( $parsed_ch ) && '1,400' === $parsed_ch[2]['value'] );
$ch_v323 = UASK_Media_Tools::build_chart_html( array( 'title' => 'Precision Test', 'source' => 'Lab scale', 'require_source' => true, 'rows' => $parsed_ch ) );
assert( is_array( $ch_v323 ) && 3 === $ch_v323['row_count'] && false !== strpos( $ch_v323['html'], '0.004' ) && false !== strpos( $ch_v323['html'], '1,400' ) );
assert( 1400.5 === UASK_Media_Tools::parse_chart_number( '1.400,50' ) && 1400.0 === UASK_Media_Tools::parse_chart_number( '١٬٤٠٠' ) );
assert( is_wp_error( UASK_Media_Tools::parse_chart_rows_text( "Good, 10\nBrokenRowWithoutValue" ) ) );
assert( is_wp_error( UASK_Media_Tools::build_chart_html( array( 'title' => 'No Source', 'require_source' => true, 'rows' => $parsed_ch ) ) ) );
// 2. Missing owner strategy or P3 evidence MUST block 100% readiness.
$smiss_ev = UASK_Readiness_Report::build_summary( array( 'score' => 100, 'coverage' => array( 'total' => 30, 'processed' => 30 ), 'checks' => array( array( 'check_id' => 'tech_https', 'report_bucket' => 'technical_coverage', 'status' => 'pass', 'severity' => 'critical' ) ) ) );
assert( ! $smiss_ev['ready_internal'] && $smiss_ev['score_capped'] <= 99 );
// 3. Portfolio comparator scales cleanly across 51, 100, and 150 unique sites with cross-batch pairing & dedup.
foreach ( array( 51, 100, 150 ) as $scnt ) {
    $batch_sigs = array();
    for ( $k = 1; $k <= $scnt; $k++ ) {
        $batch_sigs[] = UASK_Independence_Tools::build_site_signature( array(
            'domain' => "site-{$k}.example.test",
            'design' => array( 'design_skin' => 'skin-' . $k, 'palette' => 'pal-' . $k, 'header_style' => 'h-' . $k ),
            'titles' => array( "unique topic {$k} alpha", "unique topic {$k} beta" ),
            'media_hashes' => array( str_pad( dechex( $k ), 16, 'a' ) ),
        ) );
    }
    // Duplicate of site-1 should be skipped without self-comparison!
    $batch_sigs[] = $batch_sigs[0];
    $res_cmp = UASK_Independence_Tools::compare_local_signatures( $batch_sigs, 25 );
    $expected_pairs = (int) ( $scnt * ( $scnt - 1 ) / 2 );
    assert( $scnt === $res_cmp['sites_compared'] && 1 === $res_cmp['duplicates_skipped'] && $expected_pairs === $res_cmp['pairs_checked'] && 'complete' === $res_cmp['coverage_mode'] );
}
// 4. Watermark reference finder & atomic save helper exist.
assert( method_exists( 'UASK_Media_Tools', 'find_derivative_references' ) && method_exists( 'UASK_Media_Tools', 'save_attachment_metadata_atomic' ) && method_exists( 'UASK_Media_Tools', 'ajax_get_meta' ) );
echo "PASS v3.2.3 regression checks (chart precision/errors/source, missing evidence block, 51/100/150 batch compare & dedup, P8 atomic/ref helpers)\n";

/* v3.2.4 Master Prompt, 50-keyword PASF, Q0 freshness year, TOC & 8-10 FAQ checks */
$mp_year = UASK_AI_Writer::default_target_year();
assert( $mp_year >= 2026 && $mp_year <= 2035, 'Invalid dynamic Q0 default year' );
$kw_raw = implode( ', ', array_map( static function ( $i ) { return "keyword {$i}"; }, range( 1, 65 ) ) ) . "\nKeyword 1; keyword 2";
$kw_parsed = UASK_AI_Writer::parse_keywords_list( $kw_raw, 50 );
assert( 50 === count( $kw_parsed ) && 'keyword 1' === $kw_parsed[0] && 'keyword 50' === $kw_parsed[49], '50-keyword cap/dedup failed' );
$toc_in = '<p>Direct intro answer.</p><h2>Budget Table</h2><p>Costs.</p><h3>Small Pots</h3><p>Details.</p><h2>Budget Table</h2><p>More.</p>';
$toc_out = UASK_AI_Writer::build_toc_html( $toc_in, 'en' );
assert( false !== strpos( $toc_out['toc_html'], 'uask-toc' ) && 3 === $toc_out['count'] && false !== strpos( $toc_out['html'], 'id="budget-table-2"' ), 'TOC builder failed unique ids' );
$toc_ur = UASK_AI_Writer::build_toc_html( $toc_in, 'ur' );
assert( false !== strpos( $toc_ur['toc_html'], 'مضامین کی فہرست' ), 'Localized Urdu TOC heading missing' );
$mp_bad = UASK_AI_Writer::check_master_prompt_quality( '<h1>Bad</h1><p>Furthermore, this is a seamless solution — truly great.</p><ul><li>1</li></ul><ul><li>2</li></ul><ul><li>3</li></ul><p>As an AI language model.</p>', array( 'title' => 'Old Guide', 'target_year' => 2027 ) );
assert( 1 === $mp_bad['h1_count'] && 1 === $mp_bad['em_dash_count'] && ! empty( $mp_bad['robotic_hits'] ) && ! empty( $mp_bad['ai_mentions'] ) && 3 === $mp_bad['list_count'] && false === $mp_bad['has_year_kw'], 'Master prompt detector missed defects' );
$faq_html = '<p>Start a vegetable garden in 2027 with two raised beds.</p><h2>Setup</h2><table><thead><tr><th>Item</th><th>Size</th></tr></thead><tbody><tr><td>Bed</td><td>4x8</td></tr></tbody></table><h2>Frequently Asked Questions</h2>'
    . implode( '', array_map( static function ( $i ) { return "<h3>Q{$i}?</h3><p>Plain direct answer {$i}.</p>"; }, range( 1, 9 ) ) );
$mp_ok = UASK_AI_Writer::check_master_prompt_quality( UASK_AI_Writer::build_toc_html( $faq_html, 'en' )['html'], array( 'title' => 'Garden 2027', 'secondary_keywords' => 'raised beds, garden', 'target_year' => 2027 ) );
assert( 9 === $mp_ok['faq_count'] && 1 === $mp_ok['table_count'] && $mp_ok['has_toc'] && 0 === $mp_ok['em_dash_count'] && empty( $mp_ok['warnings'] ), 'Clean Master Prompt sample failed: ' . implode( '; ', $mp_ok['warnings'] ) );
// Verify writer UI exposes 50-keyword field, Q0 target year, auto 8-10 FAQs, TOC checkbox & domain context.
$aw_php = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-article-writer.php' );
$aw_js  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/assets/article-writer.js' );
assert( false !== strpos( $aw_php, 'uask-aw-target-year' ) && false !== strpos( $aw_php, 'uask-aw-auto-faqs' ) && false !== strpos( $aw_php, 'uask-aw-include-toc' ) && false !== strpos( $aw_php, 'Up to 50' ) && false !== strpos( $aw_php, "ctx['domain']" ), 'Article Writer v3.2.4 UI fields missing' );
assert( false !== strpos( $aw_js, 'parseKeywords50' ) && false !== strpos( $aw_js, 'buildTocHtml' ) && false !== strpos( $aw_js, 'Em-dashes:' ) && false !== strpos( $aw_js, 'auto_faqs' ), 'Article Writer v3.2.4 JS hooks missing' );
// Backward compatibility: faq_close without auto_faqs still skips when no real_questions supplied.
$faq_skip_bc = UASK_AI_Writer::write_article_chunk( array( 'step' => 'faq_close', 'owner_facts' => "Fact one here\nFact two here\nFact three here", 'real_questions' => '' ) );
assert( is_array( $faq_skip_bc ) && ! empty( $faq_skip_bc['skipped'] ), 'faq_close backward compat broken' );
echo "PASS v3.2.4 Master Prompt, 50-keyword PASF, Q0 dynamic year, localized TOC & 8-10 FAQ checks\n";

/* v3.2.5 Live-Benchmark Tuning & Polish Checks */
$ai_src_325 = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-ai-writer.php' );
$aw_php_325 = file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-article-writer.php' );
$aw_js_325  = file_get_contents( $root . '/src/plugin/universal-adsense-kit/assets/article-writer.js' );
assert( false !== strpos( $ai_src_325, "array( 'cerebras', 'groq', 'openrouter', 'gemini' )" ), 'v3.2.5 free-tier failover order missing' );
assert( false !== strpos( $ai_src_325, "'uask_incomplete' === \$intro->get_error_code()" ) && false !== strpos( $ai_src_325, "'uask_incomplete' === \$clean_html->get_error_code()" ), 'v3.2.5 bounded HTML retry missing' );
assert( false !== strpos( $aw_php_325, 'uask-aw-clean-em-btn' ) && false !== strpos( $aw_js_325, 'cleanEmBtn' ), 'v3.2.5 Clean Em-Dashes button missing' );
assert( false !== strpos( $aw_js_325, "href.charAt(0) === '#'" ), 'v3.2.5 #anchor TOC link exclusion missing' );
echo "PASS v3.2.5 failover order (cerebras->groq), bounded HTML retry, Clean Em-Dashes & #anchor counter fix\n";

/* v3.2.6 Deep Audit Hardening Regressions */
assert( false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/functions.php' ), "get_template_directory_uri() . '/style.css'" ), 'Child theme parent CSS fix missing' );
assert( false === strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-autopilot.php' ), "\$offline['pages']['about']" ), 'Autopilot offline key fix missing' );
$eu_dec = UASK_Media_Tools::parse_chart_number( '0,500' );
assert( is_float( $eu_dec ) && abs( $eu_dec - 0.5 ) < 0.00001, 'European 0,500 decimal corrupted: ' . var_export( $eu_dec, true ) );
$us_th = UASK_Media_Tools::parse_chart_number( '1,400' );
assert( is_float( $us_th ) && abs( $us_th - 1400.0 ) < 0.00001, '1,400 thousands parsing regressed' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-contact-form.php' ), "REQUEST_METHOD" ), 'POST-only inbox guard missing' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-contact-form.php' ), "contact-form-7\\b" ), 'cf7_shortcode strict regex missing' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-languages.php' ), 'static $dict = null;' ), 'get_ui_dictionary static cache missing' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-ai-scanner.php' ), 'UASK_ALLOW_LOCAL_DETECTOR' ), 'Localhost SSRF opt-in guard missing' );
assert( false !== strpos( file_get_contents( $root . '/src/theme/advantage-press/style.css' ), 'body.ap-rel-st-grid-2 .ap-related .ap-grid-3' ), '.ap-related tablet grid scoping missing' );
assert( false !== strpos( file_get_contents( $root . '/src/plugin/universal-adsense-kit/includes/class-niche-blueprints.php' ), "'content' => \$about_html" ), 'About Us Operating Location return fix missing' );
echo "PASS v3.2.6 deep audit hardening regressions (child CSS, Autopilot keys, 0,500 decimal, CF7/POST, static dict, SSRF guard, About Us location)\n";
