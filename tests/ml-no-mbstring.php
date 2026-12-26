<?php
/** php -n -d zend.assertions=1 -d assert.exception=1 tests/ml-no-mbstring.php */
if ( 'cli' !== PHP_SAPI || extension_loaded( 'mbstring' ) || 1 !== (int) ini_get( 'zend.assertions' ) ) { exit( 1 ); }
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
function get_option( $key, $default = false ) { return 'uask_seo_settings' === $key ? array( 'auto_image_alt' => 1 ) : $default; }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, $args ); }
function is_singular() { return true; }
function in_the_loop() { return true; }
function is_main_query() { return true; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function strip_shortcodes( $text ) { return $text; }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
require ABSPATH . 'src/plugin/universal-adsense-kit/includes/class-adsense-seo.php';
foreach ( array( 'باغ کی قیمت 12.50 €، سال 2026', 'زهور بسعر ٢٥ جنيهًا في ٢٠٢٦' ) as $caption ) {
    $html = '<img src="a.webp"><p>' . $caption . '</p>' . str_repeat( 'پھول', 900 );
    $actual = UASK_AdSense_SEO::fill_missing_content_img_alts( $html );
    assert( preg_match( '//u', $actual ) && false !== strpos( $actual, 'alt="' . $caption . '"' ) );
    assert( $html === str_replace( ' alt="' . $caption . '"', '', $actual ) );
}
echo "PASS Auto-ALT without mbstring, Urdu and Arabic, decimals and multibyte cut boundary\n";
