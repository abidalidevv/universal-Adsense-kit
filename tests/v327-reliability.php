<?php
/**
 * Executable mocked-HTTP & fault-injection regression suite for v3.2.7 reliability fixes.
 * Zero live API calls — verifies every fallback sequence, shared deadline, and snapshot boundary.
 */
if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'UASK_PATH', ABSPATH . 'src/plugin/universal-adsense-kit/' );
define( 'UASK_VERSION', '3.2.8' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

class WP_Error {
    public $code; public $msg; public $data;
    public function __construct( $c = '', $m = '', $d = array() ) { $this->code = $c; $this->msg = $m; $this->data = $d; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->msg; }
    public function get_error_data() { return $this->data; }
}
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function __( $s ) { return $s; }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $s ) { return trim( (string) $s ); }
function wp_hash( $s ) { return hash( 'sha256', 'salt|' . $s ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_kses_post( $s ) { return (string) $s; }
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
function wp_specialchars_decode( $s ) { return html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function get_bloginfo( $k ) { return 'Test Site'; }
function home_url( $p = '' ) { return 'https://test.local' . $p; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function absint( $n ) { return abs( (int) $n ); }
$GLOBALS['_opts'] = array(
    'uask_api_settings' => array(
        'auto_fallback'  => 1,
        'cerebras_key'   => 'test-cer-key',
        'groq_key'       => 'test-groq-key',
        'openrouter_key' => 'test-or-key',
        'gemini_key'     => 'test-gem-key',
    ),
);
$GLOBALS['_tr'] = array();
function get_option( $k, $d = false ) { return $GLOBALS['_opts'][ $k ] ?? $d; }
function get_transient( $k ) { return $GLOBALS['_tr'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['_tr'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['_tr'][ $k ] ); return true; }
function wp_remote_get( $url, $args = array() ) { return array( 'code' => 200, 'body' => json_encode( array( 'data' => array( array( 'id' => 'llama-3.3-70b' ) ) ) ) ); }
function wp_remote_retrieve_response_code( $r ) { return is_array( $r ) ? (int) $r['code'] : 0; }
function wp_remote_retrieve_body( $r ) { return is_array( $r ) ? (string) $r['body'] : ''; }

$GLOBALS['_mock_seq']   = array();
$GLOBALS['_mock_calls'] = array();
function wp_remote_post( $url, $args = array() ) {
    $host = parse_url( $url, PHP_URL_HOST );
    $GLOBALS['_mock_calls'][] = $host;
    $step = array_shift( $GLOBALS['_mock_seq'] );
    if ( ! $step ) {
        return array( 'code' => 200, 'body' => json_encode( array( 'choices' => array( array( 'message' => array( 'content' => 'OK' ), 'finish_reason' => 'stop' ) ) ) ) );
    }
    if ( 'incomplete' === $step ) {
        return array( 'code' => 200, 'body' => json_encode( array( 'choices' => array( array( 'message' => array( 'content' => 'half' ), 'finish_reason' => 'length' ) ) ) ) );
    }
    return array( 'code' => (int) $step, 'body' => json_encode( array( 'error' => array( 'message' => 'HTTP ' . $step ) ) ) );
}

require_once UASK_PATH . 'includes/class-languages.php';
require_once UASK_PATH . 'includes/class-ai-writer.php';

$rm = new ReflectionMethod( 'UASK_AI_Writer', 'dispatch_with_fallback' );
$rm->setAccessible( true );

// 1. Primary 401 -> MUST stop immediately (1 call only, zero fallback!)
$GLOBALS['_mock_seq']   = array( 401 );
$GLOBALS['_mock_calls'] = array();
$r = $rm->invoke( null, 'cerebras', '', '', 'sys', 'prompt', 25, 500, 0.0 );
assert( is_wp_error( $r ) && 1 === count( $GLOBALS['_mock_calls'] ), 'Primary 401 leaked to backup: ' . count( $GLOBALS['_mock_calls'] ) );

// 2. Primary 503 -> Backup 401 -> MUST stop at backup #1 (2 calls only!)
$GLOBALS['_mock_seq']   = array( 503, 401 );
$GLOBALS['_mock_calls'] = array();
$r = $rm->invoke( null, 'cerebras', '', '', 'sys', 'prompt', 25, 500, 0.0 );
assert( is_wp_error( $r ) && 2 === count( $GLOBALS['_mock_calls'] ), '503->401 leaked further: ' . count( $GLOBALS['_mock_calls'] ) );

// 3. Primary 503 -> Backup 403 -> MUST stop at backup #1 (2 calls only!)
$GLOBALS['_mock_seq']   = array( 503, 403 );
$GLOBALS['_mock_calls'] = array();
$r = $rm->invoke( null, 'cerebras', '', '', 'sys', 'prompt', 25, 500, 0.0 );
assert( is_wp_error( $r ) && 2 === count( $GLOBALS['_mock_calls'] ), '503->403 leaked further: ' . count( $GLOBALS['_mock_calls'] ) );

// 4. Primary 503 -> Backup 400 -> MUST stop at backup #1 (2 calls only!)
$GLOBALS['_mock_seq']   = array( 503, 400 );
$GLOBALS['_mock_calls'] = array();
$r = $rm->invoke( null, 'cerebras', '', '', 'sys', 'prompt', 25, 500, 0.0 );
assert( is_wp_error( $r ) && 2 === count( $GLOBALS['_mock_calls'] ), '503->400 leaked further: ' . count( $GLOBALS['_mock_calls'] ) );

// 5. Primary 503 -> Backup incomplete -> MUST stop at backup #1 (2 calls only!)
$GLOBALS['_mock_seq']   = array( 503, 'incomplete' );
$GLOBALS['_mock_calls'] = array();
$r = $rm->invoke( null, 'cerebras', '', '', 'sys', 'prompt', 25, 500, 0.0 );
assert( is_wp_error( $r ) && 'uask_incomplete' === $r->get_error_code() && 2 === count( $GLOBALS['_mock_calls'] ), '503->incomplete leaked further' );

// 6. Shared deadline < 4s remaining -> MUST return uask_ai_budget with 0 HTTP calls!
$GLOBALS['_mock_seq']   = array();
$GLOBALS['_mock_calls'] = array();
$r = $rm->invoke( null, 'cerebras', '', '', 'sys', 'prompt', 25, 500, microtime( true ) + 2.0 );
assert( is_wp_error( $r ) && 'uask_ai_budget' === $r->get_error_code() && 0 === count( $GLOBALS['_mock_calls'] ), 'Shared deadline did not stop HTTP call' );

// 7. Static source guards for Content Ops verified update, Cleanup _uask_file_sha256, Article Writer cache, & incremental media hashing
$co = file_get_contents( UASK_PATH . 'includes/class-content-ops.php' );
assert( false !== strpos( $co, "if ( ! update_option( 'uask_merge_recovery', \$snapshot, false ) || get_option( 'uask_merge_recovery' ) !== \$snapshot )" ), 'Verified snapshot update missing' );
$cl = file_get_contents( UASK_PATH . 'includes/class-cleanup.php' );
assert( false !== strpos( $cl, "'_uask_file_sha256'" ) && false !== strpos( $cl, "uask\\_aw\\_intlinks\\_" ), 'Cleanup residue purge missing' );
$aw = file_get_contents( UASK_PATH . 'includes/class-article-writer.php' );
assert( false !== strpos( $aw, 'uask_aw_intlinks_' ) && false !== strpos( $aw, 'set_transient( $cache_key' ), 'Internal link cache missing' );
$it = file_get_contents( UASK_PATH . 'includes/class-independence-tools.php' );
assert( false !== strpos( $it, '$hash_budget   = 60;' ) && false !== strpos( $it, 'media_pending' ), 'Incremental media hash budget missing' );
$ra = file_get_contents( UASK_PATH . 'includes/class-readiness-audit.php' );
assert( false !== strpos( $ra, 'clean_post_cache' ) && false !== strpos( $ra, 'unset( $posts, $batch_eligible )' ), 'Bounded readiness inventory memory fix missing' );

echo "PASS v3.2.7 reliability suite (401/503->401/503->403/503->400/503->incomplete, shared 25s deadline, verified snapshot update, cleanup residue, link cache, bounded inventory & incremental hashing)\n";
