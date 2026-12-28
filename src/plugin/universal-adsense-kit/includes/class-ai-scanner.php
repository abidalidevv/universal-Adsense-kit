<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin-only Article AI Footprint Scanner (Offline Stylometry + Browser ONNX Transformers.js + Optional Remote uask-ai-detector)
 * and Free Multi-AI Chunked Humanizer (Google Gemini Free, OpenRouter Free, Cerebras Free, Groq Free).
 * Leaves ZERO frontend footprint and is cleanly purged during Stage 2 Lockdown.
 */
class UASK_AI_Scanner {

    /**
     * Register admin menu hook, script enqueue, and AJAX actions.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 25 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'wp_ajax_uask_humanize_chunk', array( __CLASS__, 'ajax_humanize_chunk' ) );
        add_action( 'wp_ajax_uask_save_humanized_draft', array( __CLASS__, 'ajax_save_draft' ) );
        add_action( 'wp_ajax_uask_remote_neural_scan', array( __CLASS__, 'ajax_remote_neural_scan' ) );
    }

    /**
     * Add AI Scanner & Humanizer submenu under Universal Kit.
     */
    public static function register_submenu() {
        $parent = class_exists( 'UASK_Plugin' ) ? UASK_Plugin::get_parent_menu_slug() : 'universal-adsense-kit';
        add_submenu_page(
            $parent,
            __( 'AI Scanner & Humanizer', 'universal-adsense-kit' ),
            __( 'AI Scanner & Humanizer', 'universal-adsense-kit' ),
            'manage_options',
            'uask-ai-scanner',
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * Enqueue admin CSS + scanner JS strictly on the AI Scanner admin screen.
     *
     * @param string $hook Current admin screen hook suffix.
     */
    public static function enqueue_assets( $hook ) {
        $page_q = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( false === strpos( (string) $hook, 'uask-ai-scanner' ) && 'uask-ai-scanner' !== $page_q ) {
            return;
        }
        $js_ver = UASK_VERSION . '.' . (int) @filemtime( UASK_PATH . 'assets/ai-scanner.js' );
        wp_enqueue_script( 'uask-ai-scanner-js', UASK_URL . 'assets/ai-scanner.js', array(), $js_ver, true );
        $saved_providers = array();
        foreach ( array( 'cerebras', 'openrouter', 'groq', 'gemini', 'openai' ) as $pk ) {
            $rk                     = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::resolve_api_key( '', $pk ) : '';
            $saved_providers[ $pk ] = ( '' !== $rk && false === strpos( (string) $rk, '*' ) );
        }
        $preload_id   = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $preload_post = $preload_id > 0 ? get_post( $preload_id ) : null;
        $pre_draft_id = ( $preload_post instanceof WP_Post && current_user_can( 'edit_post', $preload_post->ID ) && 'draft' === $preload_post->post_status ) ? (int) $preload_post->ID : 0;

        wp_localize_script(
            'uask-ai-scanner-js',
            'UASKScanner',
            array(
                'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
                'nonce'          => wp_create_nonce( 'uask_scanner_ajax' ),
                'savedProviders' => $saved_providers,
                'activeDraftId'  => $pre_draft_id,
            )
        );
    }

    /**
     * AJAX: Rewrite one article chunk cleanly using selected free AI provider.
     */
    public static function ajax_humanize_chunk() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_scanner_ajax', 'nonce' );

        if ( ! class_exists( 'UASK_AI_Writer' ) ) {
            wp_send_json_error( array( 'message' => __( 'AI Writer module is missing (likely removed via Stage 1 Cleanup).', 'universal-adsense-kit' ) ) );
        }

        $res = UASK_AI_Writer::humanize_chunk( array(
            'provider' => sanitize_key( wp_unslash( $_POST['provider'] ?? 'gemini' ) ),
            'api_key'  => (string) wp_unslash( $_POST['api_key'] ?? '' ),
            'model'    => sanitize_text_field( wp_unslash( $_POST['model'] ?? '' ) ),
            'tone'     => sanitize_key( wp_unslash( $_POST['tone'] ?? 'conversational' ) ),
            'language' => sanitize_key( wp_unslash( $_POST['language'] ?? 'en' ) ),
            'text'     => (string) wp_unslash( $_POST['text'] ?? '' ),
        ) );

        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message(), 'code' => $res->get_error_code() ), 'uask_protected_change' === $res->get_error_code() ? 422 : 400 );
        }

        wp_send_json_success( array( 'html' => $res ) );
    }

    /**
     * AJAX: Optional proxy to self-hosted or HF PRO uask-ai-detector endpoint (desklib + RADAR + coai/roberta-v2).
     */
    public static function ajax_remote_neural_scan() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_scanner_ajax', 'nonce' );

        $endpoint = esc_url_raw( trim( (string) wp_unslash( $_POST['endpoint'] ?? '' ) ) );
        $text     = trim( (string) wp_unslash( $_POST['text'] ?? '' ) );
        if ( '' === $endpoint || ! preg_match( '#^https?://#i', $endpoint ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid uask-ai-detector endpoint URL.', 'universal-adsense-kit' ) ) );
        }
        if ( '' === $text ) {
            wp_send_json_error( array( 'message' => __( 'No text provided to scan.', 'universal-adsense-kit' ) ) );
        }

        $scan_url = rtrim( $endpoint, '/' );
        if ( ! $text || strlen( $text ) > 200000 || preg_match( '/[?#]/', $scan_url ) || wp_parse_url( $scan_url, PHP_URL_USER ) || wp_parse_url( $scan_url, PHP_URL_PASS ) ) {
            wp_send_json_error( array( 'message' => 'Check input length and provide a clean detector URL.' ), 400 );
        }
        if ( ! preg_match( '~/scan$~i', $scan_url ) ) {
            $scan_url .= '/scan';
        }
        $parsed_host = strtolower( trim( (string) wp_parse_url( $scan_url, PHP_URL_HOST ), '[]' ) );
        $parsed_port = (int) wp_parse_url( $scan_url, PHP_URL_PORT );
        $blocked_hosts = array( '169.254.169.254', 'metadata.google.internal', 'metadata', '0.0.0.0', '::' );
        if ( '' === $parsed_host || in_array( $parsed_host, $blocked_hosts, true ) ) {
            wp_send_json_error( array( 'message' => __( 'Blocked unsafe or invalid detector endpoint host.', 'universal-adsense-kit' ) ), 400 );
        }

        // Trim remote payload to ~1,800 words so CPU detectors finish cleanly before timeout.
        $words_arr = preg_split( '/\s+/u', $text, 1801, PREG_SPLIT_NO_EMPTY );
        if ( ! $words_arr ) {
            wp_send_json_error( array( 'message' => 'Enter valid text.' ), 400 );
        }
        if ( count( $words_arr ) > 1800 ) {
            $text = implode( ' ', array_slice( $words_arr, 0, 1800 ) );
        }

        $is_local_dev = defined( 'UASK_ALLOW_LOCAL_DETECTOR' ) && UASK_ALLOW_LOCAL_DETECTOR && in_array( $parsed_host, array( '127.0.0.1', 'localhost', '::1' ), true );
        if ( ! $is_local_dev && 'https' !== strtolower( (string) wp_parse_url( $scan_url, PHP_URL_SCHEME ) ) ) {
            wp_send_json_error( array( 'message' => 'Use HTTPS for a remote detector.' ), 400 );
        }
        if ( $is_local_dev && $parsed_port < 1024 ) {
            wp_send_json_error( array( 'message' => __( 'Local detector dev endpoints must specify a non-privileged port >= 1024 (e.g. :8000).', 'universal-adsense-kit' ) ), 400 );
        }
        $req_args = array(
            'redirection' => 0,
            'limit_response_size' => 65536,
            'timeout' => 25,
            'headers' => array( 'Content-Type' => 'application/json' ),
            'body'    => wp_json_encode( array( 'text' => $text ) ),
        );
        $resp = $is_local_dev
            ? wp_remote_post( $scan_url, $req_args )
            : wp_safe_remote_post( $scan_url, $req_args );
        if ( is_wp_error( $resp ) ) {
            wp_send_json_error( array( 'message' => $resp->get_error_message() ) );
        }
        $code = (int) wp_remote_retrieve_response_code( $resp );
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( 200 !== $code || ! is_array( $body ) || ! is_numeric( $body['combined_ai_pct'] ?? null )
            || $body['combined_ai_pct'] < 0 || $body['combined_ai_pct'] > 100 ) {
            wp_send_json_error( array( 'message' => 'Detector endpoint returned HTTP ' . $code ) );
        }

        $body['truncated'] = ! empty( $body['truncated'] ) || count( $words_arr ) > 1800;
        update_option( 'uask_detector_endpoint', $endpoint, false );
        wp_send_json_success( $body );
    }

    /**
     * AJAX: Save rewritten article as a clean WordPress Draft post.
     */
    public static function ajax_save_draft() {
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_scanner_ajax', 'nonce' );

        $in_post_id = absint( $_POST['post_id'] ?? 0 );
        $title      = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
        $content    = wp_kses_post( wp_unslash( $_POST['content'] ?? '' ) );
        if ( '' === trim( wp_strip_all_tags( $content ) ) ) {
            wp_send_json_error( array( 'message' => __( 'No article content to save.', 'universal-adsense-kit' ) ) );
        }
        if ( '' === $title ) {
            $first_line = strtok( trim( wp_strip_all_tags( $content ) ), "\n" );
            $title      = wp_trim_words( (string) $first_line, 9, '' ) ?: __( 'Humanized Article Draft', 'universal-adsense-kit' );
        }

        $existing_draft = ( $in_post_id > 0 ) ? get_post( $in_post_id ) : null;
        $can_update     = (
            $existing_draft instanceof WP_Post
            && 'post' === $existing_draft->post_type
            && 'draft' === $existing_draft->post_status
            && current_user_can( 'edit_post', $existing_draft->ID )
        );

        if ( $can_update ) {
            $post_id = wp_update_post(
                wp_slash( array(
                    'ID'           => (int) $existing_draft->ID,
                    'post_title'   => $title,
                    'post_content' => $content,
                ) ),
                true
            );
        } else {
            $post_id = wp_insert_post(
                wp_slash( array(
                    'post_title'   => $title,
                    'post_content' => $content,
                    'post_status'  => 'draft',
                    'post_type'    => 'post',
                ) ),
                true
            );
        }
        if ( is_wp_error( $post_id ) ) {
            wp_send_json_error( array( 'message' => $post_id->get_error_message() ) );
        }

        wp_send_json_success(
            array(
                'post_id'  => (int) $post_id,
                'updated'  => $can_update,
                'edit_url' => admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ),
            )
        );
    }

    /**
     * Render admin-only Article AI Scanner & Humanizer studio screen with Sticky Bottom Action Bar.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $posts = get_posts(
            array(
                'post_type'      => 'post',
                'post_status'    => array( 'draft', 'publish', 'pending' ),
                'posts_per_page' => 25,
                'orderby'        => 'modified',
                'order'          => 'DESC',
            )
        );
        $langs        = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array( 'en' => array( 'label' => 'English' ) );
        $cur_l        = class_exists( 'UASK_Languages' ) ? UASK_Languages::current_lang() : 'en';
        $saved_remote = (string) get_option( 'uask_detector_endpoint', '' );
        $def_prov     = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::get_default_provider() : 'gemini';
        $ready_provs  = array();
        if ( class_exists( 'UASK_AI_Writer' ) ) {
            foreach ( array( 'cerebras', 'openrouter', 'groq', 'gemini', 'openai' ) as $pk ) {
                $rk = UASK_AI_Writer::resolve_api_key( '', $pk );
                if ( '' !== $rk && false === strpos( (string) $rk, '*' ) ) {
                    $ready_provs[] = $pk;
                }
            }
        }
        $shown_prov   = in_array( $def_prov, $ready_provs, true ) ? $def_prov : ( $ready_provs[0] ?? $def_prov );
        $has_def_key  = in_array( $shown_prov, $ready_provs, true );
        $preload_id   = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $preload_post = $preload_id > 0 ? get_post( $preload_id ) : null;
        $pre_title    = ( $preload_post instanceof WP_Post && current_user_can( 'edit_post', $preload_post->ID ) ) ? (string) $preload_post->post_title : '';
        $pre_content  = ( $preload_post instanceof WP_Post && current_user_can( 'edit_post', $preload_post->ID ) ) ? (string) $preload_post->post_content : '';
        ?>
        <div class="wrap uask-wrap uask-scan-page" style="max-width:1280px;padding-bottom:110px;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <h1><?php esc_html_e( 'Editorial Scanner & AI Rewriter', 'universal-adsense-kit' ); ?></h1>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-article-writer' ) ); ?>">&#9997;&#65039; AI Article Writer</a>
              <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-api-settings' ) ); ?>">&#128273; AI &amp; Detector APIs</a>
            </div>
          </div>
          <p class="description" style="font-size:13.5px;">
            <?php esc_html_e( 'Review locally first. The optional remote scan sends text to the configured endpoint. Rewriting sends chunks to your AI provider. Always verify claims and sources yourself.', 'universal-adsense-kit' ); ?>
          </p>

          <div class="uask-grid-2" style="margin-top:16px;align-items:start;">
            <!-- LEFT: Article Editor Box -->
            <div class="uask-card">
              <div class="uask-scan-toolbar">
                <strong><?php esc_html_e( '1. Paste Article (Plain Text or HTML)', 'universal-adsense-kit' ); ?></strong>
                <div class="uask-scan-actions">
                  <select id="uask-load-post-sel" class="uask-select">
                    <option value="">&mdash; Load existing Post/Draft &mdash;</option>
                    <?php foreach ( $posts as $p ) : ?>
                      <option value="<?php echo esc_attr( wp_json_encode( array( 'id' => (int) $p->ID, 'status' => (string) $p->post_status, 'title' => $p->post_title, 'content' => $p->post_content ) ) ); ?>">
                        [<?php echo esc_html( ucfirst( $p->post_status ) ); ?>] <?php echo esc_html( wp_trim_words( $p->post_title, 7 ) ); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="button" class="button" id="uask-scan-clear-btn">Clear</button>
                </div>
              </div>

              <input type="text" id="uask-scan-title" class="uask-input" value="<?php echo esc_attr( $pre_title ); ?>" placeholder="Optional Article Title (used when saving Draft)" style="margin-bottom:8px;">
              <textarea id="uask-scan-input" class="uask-input" rows="19" style="font-family:ui-monospace,Consolas,monospace;font-size:13px;line-height:1.55;" placeholder="Paste your article draft or HTML here (800+ words recommended for AdSense)..."><?php echo esc_textarea( $pre_content ); ?></textarea>

              <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;font-size:12px;color:#475569;flex-wrap:wrap;gap:8px;">
                <span id="uask-scan-counts">0 words &middot; 0 sentences &middot; 0 H2/H3 headings</span>
                <a class="button button-small" href="https://www.zerogpt.com/" target="_blank" rel="noopener">Cross-check on ZeroGPT.com &nearr;</a>
              </div>

              <div style="margin-top:12px;padding-top:10px;border-top:1px solid #e2e8f0;display:flex;flex-direction:column;gap:8px;">
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                  <label for="uask-onnx-model" style="font-size:12px;color:#475569;"><strong>Browser ONNX Model ($0):</strong></label>
                  <select id="uask-onnx-model" class="uask-select" style="width:auto;min-height:32px;padding:3px 8px;font-size:12px;">
                    <option value="onnx-community/tmr-ai-text-detector-ONNX">TMR RAID Adversarial RoBERTa ONNX (Best $0 Browser Model)</option>
                    <option value="onnx-community/chatgpt-detector-roberta-ONNX">ChatGPT Detector RoBERTa ONNX (~130MB cache)</option>
                    <option value="onnx-community/roberta-large-openai-detector-ONNX">RoBERTa Large Detector ONNX (~350MB cache)</option>
                    <option value="onnx-community/roberta-base-openai-detector-ONNX">RoBERTa Base Detector ONNX (~125MB cache)</option>
                  </select>
                </div>
                <details>
                  <summary style="font-size:12px;cursor:pointer;color:#475569;font-weight:600;">Optional: Connect Self-Hosted Python API (Desklib v1.01 + RADAR + CoAI RoBERTa v2)</summary>
                  <div class="uask-remote-row">
                    <input type="url" id="uask-remote-detector-url" class="uask-input" value="<?php echo esc_attr( $saved_remote ); ?>" placeholder="e.g. http://127.0.0.1:8000/scan or https://your-space.hf.space/scan">
                    <button type="button" class="button" id="uask-run-remote-btn">Run 3-Model API Scan</button>
                  </div>
                  <p class="description" style="font-size:11.5px;margin-top:4px;">WordPress plugins cannot bundle 3.6GB PyTorch weights directly; use Browser ONNX above for $0 serverless checks, or point here if running our <code>uask-ai-detector/</code> Python service.</p>
                </details>
              </div>
              <div id="uask-neural-status" style="margin-top:8px;font-size:12.5px;color:#334155;"></div>
            </div>

            <!-- RIGHT: Detection Meter & Multi-AI Humanizer -->
            <div style="display:flex;flex-direction:column;gap:16px;">
              <div class="uask-card">
                    <h2 style="margin-top:0;">2. Editorial review</h2>
                <div id="uask-before-after-note" style="display:none;margin-bottom:10px;padding:8px 10px;border-radius:8px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:12.5px;"></div>

                    <div id="uask-scan-findings" aria-live="polite" style="line-height:1.65;overflow-wrap:anywhere">Choose the language and voice below, then run the offline scan.</div>
                    <div id="uask-burstiness-note" class="description"></div>
                    <details style="margin-top:12px">
                        <summary>Optional AI-style estimate</summary>
                        <p>Style patterns cannot establish authorship, accuracy or AdSense eligibility. Results vary by language and genre.</p>
                        <strong id="uask-ai-pct">&mdash;</strong>
                        <span id="uask-ai-source"></span>
                    </details>

                <details id="uask-heatmap-wrap" style="margin-top:10px;display:none;">
                  <summary style="cursor:pointer;font-weight:700;color:#1e293b;font-size:12.5px;">Paragraph-by-Paragraph Highlighted Signals</summary>
                  <div id="uask-heatmap-body" style="margin-top:8px;max-height:220px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:8px;padding:10px;background:#ffffff;font-size:12.5px;line-height:1.55;"></div>
                </details>
              </div>

              <div class="uask-card" style="border-left:4px solid #1d4ed8;">
                    <h2 style="margin-top:0;">3. Rewrite with protected values</h2>
                    <p>Changes to numbers, dates, links or review markers stop the rewrite. Check meaning before saving.</p>
                <p class="description" style="margin-top:-6px;">Rewrites in 350–420 word chunks (&le; 900 tokens) keeping real facts, headings, lists &amp; AdSense Helpful Content value intact — never turning articles into empty spun fluff.</p>

                <div class="uask-grid-2" style="margin-top:10px;gap:10px;">
                  <div>
                    <label class="uask-field-label" for="uask-hum-provider">AI Provider</label>
                    <select id="uask-hum-provider" class="uask-select">
                      <option value="cerebras" <?php selected( $shown_prov, 'cerebras' ); ?>>Cerebras Free (qwen-3.8-27b / llama-3.3-70b — 1M/day)</option>
                      <option value="openrouter" <?php selected( $shown_prov, 'openrouter' ); ?>>OpenRouter Free (gemma-3-27b / deepseek-v3)</option>
                      <option value="groq" <?php selected( $shown_prov, 'groq' ); ?>>Groq Free (Chunked Safe Mode)</option>
                      <option value="gemini" <?php selected( $shown_prov, 'gemini' ); ?>>Google Gemini Free (gemini-2.5-flash / latest)</option>
                      <option value="openai" <?php selected( $shown_prov, 'openai' ); ?>>OpenAI (GPT-4o-mini)</option>
                    </select>
                  </div>
                  <div>
                    <label class="uask-field-label" for="uask-hum-key">API Key <span id="uask-hum-key-badge" style="color:#16a34a;font-weight:600;<?php echo $has_def_key ? '' : 'display:none;'; ?>">(Saved key ready)</span></label>
                    <input type="password" id="uask-hum-key" class="uask-input" placeholder="<?php echo $has_def_key ? 'Leave blank to use saved key from AI &amp; Detector APIs' : 'Paste key OR save once in AI &amp; Detector APIs'; ?>" autocomplete="off">
                  </div>
                  <div>
                    <label class="uask-field-label" for="uask-hum-tone">Target Writing Voice</label>
                    <select id="uask-hum-tone" class="uask-select">
                      <option value="conversational">Conversational Human Blogger</option>
                      <option value="practical">Clear Practical Specialist (Step-by-Step)</option>
                      <option value="editorial">Calm Magazine Feature Editor</option>
                      <option value="formal">Formal or technical</option>
                    </select>
                  </div>
                  <div>
                    <label class="uask-field-label" for="uask-hum-lang">Language</label>
                    <select id="uask-hum-lang" class="uask-select">
                      <?php foreach ( $langs + array( 'hi' => array( 'label' => 'Hindi (हिन्दी)' ) ) as $lk => $lv ) : ?>
                        <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $cur_l, $lk ); ?>><?php echo esc_html( $lv['label'] ?? $lk ); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>

                <div style="margin-top:10px;">
                  <label class="uask-field-label" for="uask-hum-model">Model Override (Optional)</label>
                  <input type="text" id="uask-hum-model" class="uask-input" placeholder="Leave blank for auto best free model">
                </div>
                <div id="uask-hum-status" role="alert" style="overflow-wrap:anywhere;margin-top:10px;font-size:12.5px;color:#334155;"></div>
              </div>
            </div>
          </div>

          <!-- BOTTOM STICKY ACTION BAR -->
          <div id="uask-sticky-action-bar" style="position:sticky;bottom:14px;z-index:30;margin-top:18px;background:#0f172a;color:#f8fafc;padding:12px 18px;border-radius:12px;box-shadow:0 12px 28px rgba(15,23,42,0.28);display:flex;flex-direction:column;gap:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
              <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <span style="font-weight:700;font-size:13px;">Live Meter:</span>
                <span id="uask-sticky-badge" style="color:#f8fafc;">Review pending</span>
              </div>
              <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <button type="button" class="button button-primary" id="uask-run-stylo-btn">&#9889; Scan (Offline)</button>
                <button type="button" class="button" id="uask-run-neural-btn">&#129504; Deep Neural Scan ($0 ONNX)</button>
                <button type="button" class="button button-primary" style="background:#16a34a;border-color:#15803d;" id="uask-humanize-btn">&#10024; Humanize</button>
                <button type="button" class="button" id="uask-scan-copy-btn">&#128203; Copy</button>
                <button type="button" class="button" id="uask-save-draft-btn">&#128190; Save Draft</button>
              </div>
            </div>
            <div id="uask-hum-progress-wrap" style="display:none;background:#1e293b;border:1px solid #334155;border-radius:8px;padding:8px 10px;">
              <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#cbd5e1;margin-bottom:5px;">
                <span id="uask-hum-progress-text">Preparing...</span>
                <strong id="uask-hum-progress-pct" style="color:#4ade80;">0%</strong>
              </div>
              <div style="height:8px;background:#0f172a;border-radius:99px;overflow:hidden;">
                <div id="uask-hum-progress-bar" style="height:100%;width:0%;background:linear-gradient(90deg,#22c55e,#38bdf8);transition:width 0.25s ease;"></div>
              </div>
            </div>
          </div>
        </div>
        <?php
    }
}
