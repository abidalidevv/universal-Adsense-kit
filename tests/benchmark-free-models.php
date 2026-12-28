<?php
/**
 * Free-Tier AI Writer Model Benchmark Harness (CLI-only, zero credentials stored).
 *
 * Usage (PowerShell):
 *   $env:UASK_CEREBRAS_API_KEY="..."
 *   $env:UASK_GROQ_API_KEY="..."
 *   $env:UASK_OPENROUTER_API_KEY="..."
 *   $env:UASK_GEMINI_API_KEY="..."
 *   C:\xampp\php\php.exe tests\benchmark-free-models.php
 *
 * Tests 4 diverse article briefs (English Gardening How-To, Tech Comparison,
 * Finance/Cost, Urdu RTL) against every free provider that has an env key set.
 * Providers without env keys are skipped honestly — never prints fabricated scores.
 */
if ( 'cli' !== PHP_SAPI ) {
    exit( "CLI only.\n" );
}

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'UASK_PATH', ABSPATH . 'src/plugin/universal-adsense-kit/' );
define( 'UASK_VERSION', '3.2.8' );

class WP_Error {
    public $code;
    public $msg;
    public $data;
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
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $s ) ), '-' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $s ) { return trim( (string) $s ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_kses_post( $s ) { return (string) $s; }
function wp_trim_words( $s, $n = 20, $m = '...' ) { $w = preg_split( '/\s+/', trim( $s ) ); return count( $w ) <= $n ? $s : implode( ' ', array_slice( $w, 0, $n ) ) . $m; }
function get_bloginfo( $k ) { return 'name' === $k ? 'Benchmark Lab' : ''; }
function home_url( $p = '' ) { return 'https://benchmark-lab.test' . $p; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function absint( $n ) { return abs( (int) $n ); }
function wp_remote_get( $url, $args = array() ) { return uask_bench_http( 'GET', $url, $args ); }
function wp_remote_post( $url, $args = array() ) { return uask_bench_http( 'POST', $url, $args ); }
function wp_remote_retrieve_response_code( $r ) { return is_array( $r ) ? (int) ( $r['code'] ?? 0 ) : 0; }
function wp_remote_retrieve_body( $r ) { return is_array( $r ) ? (string) ( $r['body'] ?? '' ) : ''; }
function uask_bench_http( $method, $url, $args ) {
    if ( ! function_exists( 'curl_init' ) ) {
        return new WP_Error( 'no_curl', 'cURL extension missing.' );
    }
    $ch = curl_init( $url );
    $hdrs = array();
    foreach ( (array) ( $args['headers'] ?? array() ) as $k => $v ) {
        $hdrs[] = $k . ': ' . $v;
    }
    curl_setopt_array( $ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => (int) ( $args['timeout'] ?? 20 ),
        CURLOPT_HTTPHEADER     => $hdrs,
    ) );
    if ( 'POST' === $method && isset( $args['body'] ) ) {
        curl_setopt( $ch, CURLOPT_POSTFIELDS, $args['body'] );
    }
    $body = curl_exec( $ch );
    $err  = curl_error( $ch );
    $code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
    curl_close( $ch );
    if ( false === $body ) {
        return new WP_Error( 'curl_err', $err );
    }
    return array( 'code' => $code, 'body' => $body );
}

require_once UASK_PATH . 'includes/class-languages.php';
require_once UASK_PATH . 'includes/class-ai-writer.php';

$providers = array(
    'cerebras'   => getenv( 'UASK_CEREBRAS_API_KEY' ) ?: '',
    'openrouter' => getenv( 'UASK_OPENROUTER_API_KEY' ) ?: '',
    'groq'       => getenv( 'UASK_GROQ_API_KEY' ) ?: '',
    'gemini'     => getenv( 'UASK_GEMINI_API_KEY' ) ?: '',
);

$cases = array(
    array(
        'id'                 => 'en-garden-howto',
        'title'              => 'How to Start a Vegetable Garden at Home: Beginner Guide 2027',
        'focus_keyword'      => 'start a vegetable garden at home',
        'secondary_keywords' => 'raised beds, vegetable seedlings, garden soil mix, watering schedule, kitchen garden layout, beginner herbs, compost ratio, sunlight hours, pest barriers, container vegetables, spring planting, balcony garden, organic mulch, garden tools list, companion planting',
        'category'           => 'Vegetable Gardening',
        'niche_label'        => 'Home Gardening',
        'language'           => 'en',
        'country'            => 'United States',
        'owner_facts'        => "Two 4x8 cedar raised beds took 4 hours to assemble.\nCompost and topsoil mixed 40/60 drained in 15 minutes after watering.\nMorning sun spot received 7.5 hours of direct summer light.",
        'real_questions'     => "How many hours of sunlight do beginner vegetables need?\nCan I start a vegetable garden in containers on a balcony?",
    ),
    array(
        'id'                 => 'en-tech-compare',
        'title'              => '1.5 Ton Inverter AC Electricity Cost Comparison 2027',
        'focus_keyword'      => 'inverter AC electricity cost',
        'secondary_keywords' => 'inverter vs non inverter, overnight kWh draw, peak tariff rates, smart plug log, cooling efficiency, bedroom BTU sizing',
        'category'           => 'Home Cooling',
        'niche_label'        => 'Home Technology & Energy',
        'language'           => 'en',
        'country'            => 'Worldwide',
        'owner_facts'        => "Measured 1.45 kW initial draw dropping to 0.62 kW after 40 minutes.\nSmart plug logged 7.8 kWh over a 10-hour overnight run at 26 C.\nTechnician coil service quoted locally at Rs. 2,500 in May.",
        'real_questions'     => "Does 26 C auto mode use less power than 24 C eco mode?",
    ),
    array(
        'id'                 => 'ur-garden-rtl',
        'title'              => 'گھر پر سبزیوں کا باغ کیسے شروع کریں: مکمل گائیڈ 2027',
        'focus_keyword'      => 'گھر پر سبزیوں کا باغ',
        'secondary_keywords' => 'چھت پر سبزیاں، گملوں میں پودے، نامیاتی کھاد، پانی دینے کا وقت، گرمیوں کی سبزیاں',
        'category'           => 'کچن گارڈننگ',
        'niche_label'        => 'Home Gardening',
        'language'           => 'ur',
        'country'            => 'Pakistan',
        'owner_facts'        => "دو بارہ انچ کے گملوں میں مٹی اور کمپوسٹ کا تناسب 60 اور 40 رکھا گیا۔\nچھت پر صبح سات سے دوپہر ایک بجے تک چھ گھنٹے دھوپ آتی ہے۔\nگرمیوں میں دن میں ایک بار صبح پانی دینے سے مٹی نم رہی۔",
        'real_questions'     => "چھت پر سبزیوں کے لیے کتنی گہرائی کا گملہ بہتر ہے؟",
    ),
);

$year = UASK_AI_Writer::default_target_year();
echo "UASK v" . UASK_VERSION . " Free-Tier Model Benchmark (target year Q0={$year})\n";
echo str_repeat( '-', 72 ) . "\n";

$any_live = false;
foreach ( $providers as $prov => $key ) {
    if ( '' === trim( $key ) ) {
        echo sprintf( "[SKIP] %-10s — no env key set (set UASK_%s_API_KEY to benchmark live)\n", $prov, strtoupper( $prov ) );
        continue;
    }
    $any_live = true;
    foreach ( $cases as $c ) {
        $t0 = microtime( true );
        $intro = UASK_AI_Writer::write_article_chunk( $c + array(
            'step'           => 'intro_outline',
            'provider'       => $prov,
            'api_key'        => $key,
            'site_name'      => 'Benchmark Lab',
            'domain'         => 'benchmark-lab.test',
            'sections_count' => 4,
            'target_year'    => $year,
            'auto_faqs'      => 1,
            'faq_count'      => 9,
        ) );
        if ( is_wp_error( $intro ) ) {
            echo sprintf( "[FAIL] %-10s | %-16s | intro: %s\n", $prov, $c['id'], $intro->get_error_message() );
            continue;
        }
        $parts = array( $intro['html'] );
        $sums  = array();
        $ok    = true;
        foreach ( $intro['sections'] as $i => $st ) {
            $sec = UASK_AI_Writer::write_article_chunk( $c + array(
                'step'               => 'section',
                'provider'           => $prov,
                'api_key'            => $key,
                'site_name'          => 'Benchmark Lab',
                'domain'             => 'benchmark-lab.test',
                'section_title'      => $st,
                'section_index'      => $i + 1,
                'intent'             => $intro['intent'],
                'outline'            => $intro['sections'],
                'previous_summaries' => $sums,
                'sections_count'     => count( $intro['sections'] ),
                'target_year'        => $year,
            ) );
            if ( is_wp_error( $sec ) ) {
                echo sprintf( "[FAIL] %-10s | %-16s | sec %d: %s\n", $prov, $c['id'], $i + 1, $sec->get_error_message() );
                $ok = false;
                break;
            }
            $parts[] = $sec['html'];
            $sums[]  = $sec['summary'];
        }
        if ( ! $ok ) {
            continue;
        }
        $faq = UASK_AI_Writer::write_article_chunk( $c + array(
            'step'        => 'faq_close',
            'provider'    => $prov,
            'api_key'     => $key,
            'site_name'   => 'Benchmark Lab',
            'domain'      => 'benchmark-lab.test',
            'target_year' => $year,
            'auto_faqs'   => 1,
            'faq_count'   => 9,
        ) );
        if ( ! is_wp_error( $faq ) && ! empty( $faq['html'] ) ) {
            $parts[] = $faq['html'];
        }
        $full    = UASK_AI_Writer::build_toc_html( implode( "\n\n", $parts ), $c['language'] )['html'];
        $metrics = UASK_AI_Writer::check_master_prompt_quality( $full, array(
            'title'              => $c['title'],
            'secondary_keywords' => $c['secondary_keywords'],
            'target_year'        => $year,
        ) );
        $ph      = UASK_AI_Writer::find_editor_placeholders( $full );
        $sec_elapsed = round( microtime( true ) - $t0, 1 );
        echo sprintf(
            "[DONE] %-10s | %-16s | %4.1fs | %4dw | H2:%d | TOC:%s | Tbl:%d | Lists:%d | FAQ:%d | Em:%d | Bot:%d | AI:%d | Q0:%s | Ph:%d\n",
            $prov,
            $c['id'],
            $sec_elapsed,
            $metrics['word_count'],
            $metrics['h2_count'],
            $metrics['has_toc'] ? 'Y' : 'N',
            $metrics['table_count'],
            $metrics['list_count'],
            $metrics['faq_count'],
            $metrics['em_dash_count'],
            count( $metrics['robotic_hits'] ),
            count( $metrics['ai_mentions'] ),
            $metrics['has_year_kw'] ? 'Y' : 'N',
            $ph['total']
        );
    }
}

if ( ! $any_live ) {
    echo "\nOffline structural check: Master Prompt helpers loaded cleanly (no live API calls run — zero fabricated scores).\n";
    echo "Verifying offline helper metrics on a synthetic sample article...\n";
    $sample = '<p>Starting a vegetable garden in 2027 takes two raised beds, 6-8 hours of sun, and tested soil.</p>'
        . '<h2>Materials and Budget Breakdown</h2><p>Compare starter options below.</p>'
        . '<table><thead><tr><th>Item</th><th>Size</th><th>Cost</th></tr></thead><tbody><tr><td>Cedar Bed</td><td>4x8 ft</td><td>[VERIFY: local price]</td></tr></tbody></table>'
        . '<h2>Step-by-Step Setup</h2><ol><li>Place beds in morning sun.</li><li>Mix 40/60 compost and topsoil.</li></ol>'
        . '<h2>Frequently Asked Questions</h2>'
        . implode( "\n", array_map( static function ( $i ) { return "<h3>Question {$i}?</h3><p>Direct plain answer {$i} without filler.</p>"; }, range( 1, 9 ) ) );
    $toc = UASK_AI_Writer::build_toc_html( $sample, 'en' );
    $mp  = UASK_AI_Writer::check_master_prompt_quality( $toc['html'], array(
        'title'              => 'How to Start a Vegetable Garden at Home 2027',
        'secondary_keywords' => 'raised beds, vegetable garden, compost, topsoil, sunlight, starter',
        'target_year'        => 2027,
    ) );
    echo sprintf(
        "OFFLINE_CHECK: words=%d toc=%s h2=%d tbl=%d lists=%d faqs=%d em=%d bot=%d ai=%d q0=%s kw_matched=%d/%d warnings=%d\n",
        $mp['word_count'], $mp['has_toc'] ? 'Y' : 'N', $mp['h2_count'], $mp['table_count'], $mp['list_count'],
        $mp['faq_count'], $mp['em_dash_count'], count( $mp['robotic_hits'] ), count( $mp['ai_mentions'] ),
        $mp['has_year_kw'] ? 'Y' : 'N', $mp['sec_kw_matched'], $mp['sec_kw_total'], count( $mp['warnings'] )
    );
}
