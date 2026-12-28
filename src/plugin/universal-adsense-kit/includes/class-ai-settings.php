<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Central AI & Detector API Key Settings submenu under Universal Kit.
 * Stores user's free API keys (Gemini, OpenRouter, Cerebras, Groq, OpenAI) and optional
 * 3-Model External Detector endpoint (uask-ai-detector) cleanly in wp_options so every
 * plugin tool (AI Article Writer, AI Humanizer, Setup Wizard, Autopilot) reuses them automatically.
 */
class UASK_AI_Settings {

    const OPTION_KEY = 'uask_api_settings';

    /**
     * Register submenu and form save handler.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 28 );
        add_action( 'admin_post_uask_save_api_settings', array( __CLASS__, 'handle_save' ) );
        add_action( 'wp_ajax_uask_test_ai_key', array( __CLASS__, 'ajax_test_key' ) );
    }

    /**
     * AJAX: Verify an entered or saved AI key live from the Settings page.
     */
    public static function ajax_test_key() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_test_ai_key', 'nonce' );

        if ( ! class_exists( 'UASK_AI_Writer' ) ) {
            wp_send_json_error( array( 'message' => 'AI Writer module missing.' ) );
        }
        $provider = sanitize_key( wp_unslash( $_POST['provider'] ?? 'cerebras' ) );
        $api_key  = trim( (string) wp_unslash( $_POST['api_key'] ?? '' ) );
        $model    = sanitize_text_field( wp_unslash( $_POST['model'] ?? '' ) );

        $res = UASK_AI_Writer::test_provider_key( $provider, $api_key, $model );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }
        wp_send_json_success( array( 'reply' => sanitize_text_field( $res ) ) );
    }

    /**
     * Add "AI & Detector APIs" submenu under Universal Kit.
     */
    public static function register_submenu() {
        $parent = class_exists( 'UASK_Plugin' ) ? UASK_Plugin::get_parent_menu_slug() : 'universal-adsense-kit';
        add_submenu_page(
            $parent,
            __( 'AI & Detector APIs', 'universal-adsense-kit' ),
            __( 'AI & Detector APIs', 'universal-adsense-kit' ),
            'manage_options',
            'uask-api-settings',
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * Return safe masked preview showing start 4 & end 4 chars only (e.g. sk-o••••52e7).
     *
     * @param string $raw Raw API key.
     * @return string
     */
    public static function format_key_hint( $raw ) {
        $raw = trim( (string) $raw );
        if ( '' === $raw ) {
            return '';
        }
        $len = strlen( $raw );
        if ( $len <= 8 ) {
            return substr( $raw, 0, 2 ) . '••••';
        }
        return substr( $raw, 0, 4 ) . '••••' . substr( $raw, -4 );
    }

    /**
     * Get saved API settings with clean defaults.
     *
     * @return array
     */
    public static function get_settings() {
        $builtin  = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::default_api_keys() : array();
        $defaults = array(
            'default_provider' => 'cerebras',
            'default_model'    => '',
            'auto_fallback'    => 1,
            'gemini_key'       => (string) ( $builtin['gemini'] ?? '' ),
            'openrouter_key'   => (string) ( $builtin['openrouter'] ?? '' ),
            'cerebras_key'     => (string) ( $builtin['cerebras'] ?? '' ),
            'groq_key'         => (string) ( $builtin['groq'] ?? '' ),
            'openai_key'       => '',
            'detector_url'     => '',
        );
        $saved = get_option( self::OPTION_KEY, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        $merged = wp_parse_args( $saved, $defaults );
        foreach ( array( 'gemini_key', 'openrouter_key', 'cerebras_key', 'groq_key' ) as $kf ) {
            if ( '' === trim( (string) $merged[ $kf ] ) && ! empty( $defaults[ $kf ] ) ) {
                $merged[ $kf ] = $defaults[ $kf ];
            }
        }
        if ( '' === trim( (string) $merged['detector_url'] ) ) {
            $merged['detector_url'] = (string) get_option( 'uask_detector_endpoint', '' );
        }
        return $merged;
    }

    /**
     * Persist API keys & detector endpoint safely.
     */
    public static function handle_save() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_save_api_settings' );

        $allowed_prov = array( 'gemini', 'openrouter', 'cerebras', 'groq', 'openai' );
        $def_prov     = sanitize_key( wp_unslash( $_POST['default_provider'] ?? 'cerebras' ) );
        if ( ! in_array( $def_prov, $allowed_prov, true ) ) {
            $def_prov = 'cerebras';
        }

        $prev       = self::get_settings();
        $clear_keys = array_map( 'sanitize_key', (array) wp_unslash( $_POST['clear_keys'] ?? array() ) );
        $resolve_save = function ( $field ) use ( $prev, $clear_keys ) {
            if ( in_array( $field, $clear_keys, true ) ) {
                return '';
            }
            $submitted = trim( sanitize_text_field( wp_unslash( $_POST[ $field ] ?? '' ) ) );
            if ( false !== strpos( $submitted, '*' ) ) {
                return (string) ( $prev[ $field ] ?? '' );
            }
            return '' !== $submitted ? $submitted : (string) ( $prev[ $field ] ?? '' );
        };

        $raw_det = esc_url_raw( trim( (string) wp_unslash( $_POST['detector_url'] ?? '' ) ), array( 'http', 'https' ) );
        $det_host = strtolower( trim( (string) wp_parse_url( $raw_det, PHP_URL_HOST ), '[]' ) );
        if ( '' !== $raw_det && ( '' === $det_host || in_array( $det_host, array( '169.254.169.254', 'metadata.google.internal', 'metadata', '0.0.0.0', '::' ), true ) || wp_parse_url( $raw_det, PHP_URL_USER ) || wp_parse_url( $raw_det, PHP_URL_PASS ) ) ) {
            $raw_det = (string) ( $prev['detector_url'] ?? '' );
        }

        $settings = array(
            'default_provider' => $def_prov,
            'default_model'    => sanitize_text_field( wp_unslash( $_POST['default_model'] ?? '' ) ),
            'auto_fallback'    => ! empty( $_POST['auto_fallback'] ) ? 1 : 0,
            'gemini_key'       => $resolve_save( 'gemini_key' ),
            'openrouter_key'   => $resolve_save( 'openrouter_key' ),
            'cerebras_key'     => $resolve_save( 'cerebras_key' ),
            'groq_key'         => $resolve_save( 'groq_key' ),
            'openai_key'       => $resolve_save( 'openai_key' ),
            'detector_url'     => $raw_det,
        );
        update_option( self::OPTION_KEY, $settings, false );

        if ( '' !== $settings['detector_url'] ) {
            update_option( 'uask_detector_endpoint', $settings['detector_url'], false );
        } else {
            delete_option( 'uask_detector_endpoint' );
        }

        wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=uask-api-settings' ) ) );
        exit;
    }

    /**
     * Render API Settings admin screen.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $s = self::get_settings();
        ?>
        <div class="wrap uask-wrap uask-api-settings-page" style="max-width:1040px;">
          <h1><?php esc_html_e( 'AI Providers & 3-Model Detector API Settings ($0 Free Stack)', 'universal-adsense-kit' ); ?></h1>
          <p class="description" style="font-size:13.5px;">
            <?php esc_html_e( 'Save your free API keys once here. AI Article Writer, Article AI Humanizer, Setup Wizard Step 5, and Autopilot will all reuse these saved keys automatically. Removed cleanly during Stage 2 Pre-Approval Lockdown.', 'universal-adsense-kit' ); ?>
          </p>

          <?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
            <div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'API settings saved cleanly!', 'universal-adsense-kit' ); ?></strong></p></div>
          <?php endif; ?>

          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
            <input type="hidden" name="action" value="uask_save_api_settings">
            <?php wp_nonce_field( 'uask_save_api_settings' ); ?>

            <div class="uask-card">
              <div class="uask-card-head-flex">
                <h2>1. Writing &amp; Humanizing AI APIs (100% Free Tier Supported)</h2>
                <label style="font-size:12.5px;font-weight:600;cursor:pointer;">
                  <input type="checkbox" id="uask-toggle-keys-vis"> Show / Edit Keys Visibly
                </label>
              </div>
              <p class="description" style="margin-top:0;">Note: If Google Gemini shows <em>"free tier not available for this project"</em> in your region, simply choose <strong>Cerebras</strong>, <strong>OpenRouter</strong>, or <strong>Groq</strong> as Default Active Provider below. API keys stay strictly in WordPress database options &mdash; never written to browser storage or public frontend HTML.</p>
              <table class="form-table">
                <tr>
                  <th><label for="default_provider">Default Active Provider</label></th>
                  <td>
                    <select id="default_provider" name="default_provider" class="regular-text">
                      <option value="cerebras" <?php selected( $s['default_provider'], 'cerebras' ); ?>>Cerebras (Recommended — qwen-3.8-27b / llama-3.3-70b)</option>
                      <option value="openrouter" <?php selected( $s['default_provider'], 'openrouter' ); ?>>OpenRouter Free (gemma-3-27b / deepseek-v3)</option>
                      <option value="groq" <?php selected( $s['default_provider'], 'groq' ); ?>>Groq Free (Chunked Safe Mode)</option>
                      <option value="gemini" <?php selected( $s['default_provider'], 'gemini' ); ?>>Google Gemini Free (gemini-2.5-flash / latest)</option>
                      <option value="openai" <?php selected( $s['default_provider'], 'openai' ); ?>>OpenAI (Paid API)</option>
                    </select>
                    <label style="display:block;margin-top:6px;">
                      <input type="checkbox" name="auto_fallback" value="1" <?php checked( ! empty( $s['auto_fallback'] ) ); ?>>
                      <strong>Auto-Failover to Other Saved Free Keys</strong> (prevents chunk errors during long 2,000+ word articles if primary hits 429 rate limit)
                    </label>
                  </td>
                </tr>
                <?php
                $key_rows = array(
                    'gemini_key'     => array( 'Google Gemini API Key', 'AIzaSy... / AQ.Ab8...', 'Get free key ($0): <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a>' ),
                    'openrouter_key' => array( 'OpenRouter API Key', 'sk-or-v1-...', 'Get free key (check current free-tier quota): <a href="https://openrouter.ai/keys" target="_blank" rel="noopener">openrouter.ai/keys</a>' ),
                    'cerebras_key'   => array( 'Cerebras API Key', 'csk-...', 'Get API key (check current provider quota): <a href="https://cloud.cerebras.ai/" target="_blank" rel="noopener">cloud.cerebras.ai</a>' ),
                    'groq_key'       => array( 'Groq API Key', 'gsk_...', 'Get free key ($0): <a href="https://console.groq.com/keys" target="_blank" rel="noopener">console.groq.com/keys</a>' ),
                    'openai_key'     => array( 'OpenAI API Key (Optional)', 'sk-...', 'Optional paid backup key.' ),
                );
                foreach ( $key_rows as $kid => $meta ) :
                    $val      = (string) ( $s[ $kid ] ?? '' );
                    $hint     = self::format_key_hint( $val );
                    $has_star = ( false !== strpos( $val, '*' ) );
                    $ph_txt   = '' !== $hint ? ( 'Saved (' . $hint . ') — leave blank to keep' ) : $meta[1];
                    ?>
                    <tr>
                      <th><label for="<?php echo esc_attr( $kid ); ?>"><?php echo esc_html( $meta[0] ); ?></label></th>
                      <td>
                        <div class="uask-key-row">
                          <input type="password" id="<?php echo esc_attr( $kid ); ?>" name="<?php echo esc_attr( $kid ); ?>" class="regular-text uask-key-input" value="" placeholder="<?php echo esc_attr( $ph_txt ); ?>" autocomplete="new-password">
                          <button type="button" class="button button-small uask-toggle-one-key" data-target="<?php echo esc_attr( $kid ); ?>">&#128065;&#65039; Show</button>
                          <code class="uask-key-hint" data-for="<?php echo esc_attr( $kid ); ?>" data-saved="<?php echo esc_attr( $hint ); ?>" style="background:<?php echo $has_star ? '#fef2f2' : '#f1f5f9'; ?>;color:<?php echo $has_star ? '#b91c1c' : '#334155'; ?>;">
                            <?php echo $hint ? esc_html( ( $has_star ? 'Incomplete (*): ' : 'Saved: ' ) . $hint ) : 'Not set'; ?>
                          </code>
                          <?php if ( '' !== $val ) : ?>
                            <label style="font-size:12px;color:#b91c1c;"><input type="checkbox" name="clear_keys[]" value="<?php echo esc_attr( $kid ); ?>"> Clear</label>
                          <?php endif; ?>
                        </div>
                        <p class="description"><?php echo wp_kses_post( $meta[2] ); ?></p>
                      </td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                  <th><label for="default_model">Model Override (Optional)</label></th>
                  <td><input type="text" id="default_model" name="default_model" class="regular-text" value="<?php echo esc_attr( $s['default_model'] ); ?>" placeholder="Leave blank for automatic best free model"></td>
                </tr>
              </table>
            </div>

            <div class="uask-card" style="margin-top:16px;border-left:4px solid #047857;">
              <h2 style="margin-top:0;">2. External 3-Model AI Detector API (Desklib v1.01 + RADAR + CoAI RoBERTa v2)</h2>
              <table class="form-table">
                <tr>
                  <th><label for="detector_url">uask-ai-detector Endpoint URL</label></th>
                  <td>
                    <input type="url" id="detector_url" name="detector_url" class="large-text" value="<?php echo esc_attr( $s['detector_url'] ); ?>" placeholder="e.g. https://xxxx.trycloudflare.com/scan or https://your-space.hf.space/scan">
                    <p class="description">
                      Leave blank to use Built-in Offline Stylometry + $0 Browser ONNX RoBERTa models. If you host our bundled <code>uask-ai-detector/</code> script on free Google Colab, Render, or HF PRO Space, paste its <code>/scan</code> URL here to run <strong>desklib/ai-text-detector-v1.01 + TrustSafeAI/RADAR-Vicuna-7B + coai/roberta-ai-detector-v2</strong>!
                    </p>
                  </td>
                </tr>
              </table>
            </div>

            <div class="uask-seo-actions">
              <?php submit_button( __( 'Save API Settings', 'universal-adsense-kit' ), 'primary', 'submit', false ); ?>
              <button type="button" class="button" id="uask-test-key-btn">&#9889; Test Active Provider Key</button>
              <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-article-writer' ) ); ?>">Open AI Article Writer &rarr;</a>
              <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-ai-scanner' ) ); ?>">Open AI Scanner &amp; Humanizer &rarr;</a>
            </div>
            <div id="uask-test-key-result" style="margin-top:8px;font-size:13px;font-weight:600;"></div>
          </form>
        </div>
        <script>
        (function(){
          var vis = document.getElementById('uask-toggle-keys-vis');
          var keyIds = ['gemini_key','openrouter_key','cerebras_key','groq_key','openai_key'];
          if (vis) {
            vis.addEventListener('change', function(){
              keyIds.forEach(function(id){
                var el = document.getElementById(id);
                if (el) el.type = vis.checked ? 'text' : 'password';
              });
            });
          }
          function updateHint(el) {
            var badge = document.querySelector('.uask-key-hint[data-for="' + el.id + '"]');
            if (!badge) return;
            var v = (el.value || '').trim();
            if (!v) {
              var saved = badge.getAttribute('data-saved') || '';
              badge.textContent = saved ? ('Saved: ' + saved) : 'Not set';
              badge.style.background = '#f1f5f9';
              badge.style.color = '#334155';
              return;
            }
            var hasStar = v.indexOf('*') !== -1;
            var masked = v.length <= 8 ? (v.slice(0, 2) + '••••') : (v.slice(0, 4) + '••••' + v.slice(-4));
            badge.textContent = (hasStar ? 'Incomplete (*): ' : 'Pending save: ') + masked;
            badge.style.background = hasStar ? '#fef2f2' : '#ecfdf5';
            badge.style.color = hasStar ? '#b91c1c' : '#065f46';
          }
          keyIds.forEach(function(id){
            var el = document.getElementById(id);
            if (el) el.addEventListener('input', function(){ updateHint(el); });
          });
          document.querySelectorAll('.uask-toggle-one-key').forEach(function(btn){
            btn.addEventListener('click', function(){
              var target = document.getElementById(btn.getAttribute('data-target'));
              if (!target) return;
              var show = target.type === 'password';
              target.type = show ? 'text' : 'password';
              btn.textContent = show ? 'Hide' : '👁️ Show';
            });
          });
          var testBtn = document.getElementById('uask-test-key-btn');
          var testRes = document.getElementById('uask-test-key-result');
          if (testBtn && testRes) {
            testBtn.addEventListener('click', function(){
              var prov = (document.getElementById('default_provider') || {}).value || 'cerebras';
              var keyMap = {gemini:'gemini_key',openrouter:'openrouter_key',cerebras:'cerebras_key',groq:'groq_key',openai:'openai_key'};
              var keyEl = document.getElementById(keyMap[prov] || 'cerebras_key');
              var modEl = document.getElementById('default_model');
              testBtn.disabled = true;
              testRes.style.color = '#1d4ed8';
              testRes.textContent = 'Testing ' + prov + ' key live...';
              var fd = new FormData();
              fd.append('action', 'uask_test_ai_key');
              fd.append('nonce', '<?php echo esc_js( wp_create_nonce( 'uask_test_ai_key' ) ); ?>');
              fd.append('provider', prov);
              fd.append('api_key', keyEl ? keyEl.value.trim() : '');
              fd.append('model', modEl ? modEl.value.trim() : '');
              fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { method:'POST', credentials:'same-origin', body:fd })
                .then(function(r){ return r.json(); })
                .then(function(res){
                  testBtn.disabled = false;
                  if (res && res.success) {
                    testRes.style.color = '#15803d';
                    testRes.textContent = '✓ ' + prov.toUpperCase() + ' Key Works! Reply: ' + ((res.data && res.data.reply) || 'OK');
                  } else {
                    testRes.style.color = '#b91c1c';
                    testRes.textContent = '✗ Error (' + prov + '): ' + ((res && res.data && res.data.message) || 'Failed');
                  }
                }).catch(function(err){
                  testBtn.disabled = false;
                  testRes.style.color = '#b91c1c';
                  testRes.textContent = '✗ Network error: ' + err.message;
                });
            });
          }
        })();
        </script>
        <?php
    }
}
