<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Phase 8 (v2.9.0): Evidence records, safe media validation, optional reversible
 * domain watermarking (never destroys originals), and accessible zero-JS charts.
 *
 * Stage 2 isolated (zero MU runtime footprint; charts survive Stage 3 as plain HTML/CSS).
 */
class UASK_Media_Tools {

    const WM_OPT           = 'uask_watermark_settings';
    const ALLOWED_PROVIDERS = array( 'owner', 'public-domain', 'cc-by', 'pexels-free', 'unsplash', 'editorial-licensed', 'restricted' );

    /**
     * Register P8 Media Library submenu, Post Editor metabox & AJAX handlers.
     * Stage 2 isolated: zero MU runtime footprint, zero paid API dependency.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 30 );
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_metabox' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_media_assets' ) );
        add_action( 'wp_ajax_uask_media_watermark', array( __CLASS__, 'ajax_watermark' ) );
        add_action( 'wp_ajax_uask_media_save_meta', array( __CLASS__, 'ajax_save_meta' ) );
        add_action( 'wp_ajax_uask_media_build_chart', array( __CLASS__, 'ajax_build_chart' ) );
        add_action( 'wp_ajax_uask_media_suggest', array( __CLASS__, 'ajax_suggest' ) );
    }

    public static function register_submenu() {
        add_submenu_page(
            'upload.php',
            __( 'Media Tools, Watermark & Charts', 'universal-adsense-kit' ),
            __( 'Media Tools & Watermark', 'universal-adsense-kit' ),
            'upload_files',
            'uask-media-tools',
            array( __CLASS__, 'render_media_page' )
        );
    }

    public static function register_metabox() {
        add_meta_box(
            'uask_media_tools_box',
            __( 'Media Suggestions, Attribution & Accessible Charts', 'universal-adsense-kit' ),
            array( __CLASS__, 'render_editor_metabox' ),
            'post',
            'normal',
            'low'
        );
    }

    public static function enqueue_media_assets( $hook ) {
        $is_page   = ( false !== strpos( (string) $hook, 'uask-media-tools' ) );
        $is_editor = in_array( (string) $hook, array( 'post.php', 'post-new.php' ), true );
        if ( ( $is_page || $is_editor ) && function_exists( 'wp_enqueue_media' ) ) {
            wp_enqueue_media();
        }
    }

    /** Convert an uploads-directory path cleanly to its public URL. */
    private static function path_to_upload_url( $abs_path ) {
        $up  = wp_get_upload_dir();
        $dir = wp_normalize_path( (string) ( $up['basedir'] ?? '' ) );
        $url = rtrim( (string) ( $up['baseurl'] ?? '' ), '/' );
        $p   = wp_normalize_path( (string) $abs_path );
        if ( '' !== $dir && 0 === strpos( $p, $dir ) ) {
            return $url . substr( $p, strlen( $dir ) );
        }
        return '';
    }

    /** Verify a derivative path sits inside wp_upload_dir and carries the -wm-<hex8> suffix. */
    private static function is_safe_derivative_path( $path ) {
        $up  = wp_get_upload_dir();
        $dir = wp_normalize_path( (string) ( realpath( (string) ( $up['basedir'] ?? '' ) ) ?: ( $up['basedir'] ?? '' ) ) );
        $p   = wp_normalize_path( (string) $path );
        if ( '' === $dir || 0 !== strpos( $p, $dir . '/' ) ) {
            return false;
        }
        return (bool) preg_match( '/-wm-[a-f0-9]{8}\.(?:jpe?g|png|webp)$/i', $p );
    }

    /** AJAX: Reversible watermark preview / apply / regenerate / undo (pristine original NEVER modified). */
    public static function ajax_watermark() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $att_id = absint( $_POST['attachment_id'] ?? 0 );
        $op     = sanitize_key( (string) wp_unslash( $_POST['op'] ?? 'preview' ) );
        if ( $att_id <= 0 || ! current_user_can( 'edit_post', $att_id ) ) {
            wp_send_json_error( array( 'message' => 'Select a valid image you can edit.' ), 400 );
        }
        $src = get_attached_file( $att_id );
        if ( ! $src || ! is_file( $src ) ) {
            wp_send_json_error( array( 'message' => 'Attachment source file not found on disk.' ), 404 );
        }
        $old_deriv = (string) get_post_meta( $att_id, '_uask_wm_derivative', true );
        $old_prev  = (string) get_post_meta( $att_id, '_uask_wm_preview', true );

        if ( 'undo' === $op ) {
            foreach ( array( $old_deriv, $old_prev ) as $rm ) {
                if ( '' !== $rm && self::is_safe_derivative_path( $rm ) && is_file( $rm ) ) {
                    @unlink( $rm );
                }
            }
            delete_post_meta( $att_id, '_uask_wm_derivative' );
            delete_post_meta( $att_id, '_uask_wm_preview' );
            delete_post_meta( $att_id, '_uask_wm_params' );
            wp_send_json_success( array(
                'op'           => 'undo',
                'original_url' => (string) wp_get_attachment_url( $att_id ),
                'derivative_url' => '',
                'message'      => 'Watermark derivative removed. Pristine original image is untouched.',
            ) );
        }

        if ( ! in_array( $op, array( 'preview', 'apply', 'regenerate' ), true ) ) {
            wp_send_json_error( array( 'message' => 'Invalid watermark action.' ), 400 );
        }

        $provider = sanitize_key( (string) wp_unslash( $_POST['source_provider'] ?? get_post_meta( $att_id, '_uask_media_provider', true ) ?: 'owner' ) );
        if ( ! in_array( $provider, self::ALLOWED_PROVIDERS, true ) ) {
            $provider = 'restricted';
        }
        $eligible = ! empty( $_POST['eligible'] ) ? 1 : 0;
        $corner   = sanitize_key( (string) wp_unslash( $_POST['corner'] ?? 'bottom-right' ) );
        $opacity  = max( 15, min( 90, (int) ( $_POST['opacity'] ?? 62 ) ) );
        $pad      = max( 6, min( 60, (int) ( $_POST['padding_px'] ?? 14 ) ) );
        $inc_www  = ! empty( $_POST['include_www'] ) ? 1 : 0;
        $dom_raw  = sanitize_text_field( (string) wp_unslash( $_POST['domain'] ?? home_url( '/' ) ) );

        $orig_hash = (string) @hash_file( 'sha256', $src );
        $res       = self::apply_domain_watermark( $src, $dom_raw, array(
            'corner'          => $corner,
            'opacity'         => $opacity,
            'padding_px'      => $pad,
            'include_www'     => $inc_www,
            'eligible'        => $eligible,
            'source_provider' => $provider,
        ) );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message(), 'code' => $res->get_error_code() ), 400 );
        }
        $deriv_url = self::path_to_upload_url( $res['derivative'] );

        if ( 'preview' === $op ) {
            if ( '' !== $old_prev && $old_prev !== $old_deriv && $old_prev !== $res['derivative'] && self::is_safe_derivative_path( $old_prev ) && is_file( $old_prev ) ) {
                @unlink( $old_prev );
            }
            if ( $res['derivative'] !== $old_deriv ) {
                update_post_meta( $att_id, '_uask_wm_preview', $res['derivative'] );
            }
            wp_send_json_success( array(
                'op'             => 'preview',
                'original_url'   => (string) wp_get_attachment_url( $att_id ),
                'derivative_url' => $deriv_url,
                'domain'         => $res['domain'],
                'params'         => $res['params'],
                'original_hash'  => $orig_hash,
                'message'        => 'Preview generated from pristine original. Click Apply Watermark to save.',
            ) );
        }

        if ( 'regenerate' === $op && '' !== $old_deriv && $old_deriv !== $res['derivative'] && self::is_safe_derivative_path( $old_deriv ) && is_file( $old_deriv ) ) {
            @unlink( $old_deriv );
        }
        update_post_meta( $att_id, '_uask_wm_derivative', $res['derivative'] );
        update_post_meta( $att_id, '_uask_wm_params', $res['params'] + array( 'domain' => $res['domain'], 'source_provider' => $provider ) );
        update_post_meta( $att_id, '_uask_wm_original_hash', $orig_hash );
        update_post_meta( $att_id, '_uask_media_provider', $provider );

        wp_send_json_success( array(
            'op'             => $op,
            'original_url'   => (string) wp_get_attachment_url( $att_id ),
            'derivative_url' => $deriv_url,
            'domain'         => $res['domain'],
            'params'         => $res['params'],
            'original_hash'  => $orig_hash,
            'message'        => 'Watermark derivative saved. Pristine original remains byte-identical.',
        ) );
    }

    /** AJAX: Save localized ALT text, caption, provider licensing tag & validated source attribution. */
    public static function ajax_save_meta() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $att_id = absint( $_POST['attachment_id'] ?? 0 );
        if ( $att_id <= 0 || ! current_user_can( 'edit_post', $att_id ) ) {
            wp_send_json_error( array( 'message' => 'Select a valid image you can edit.' ), 400 );
        }
        $alt      = sanitize_text_field( (string) wp_unslash( $_POST['alt_text'] ?? '' ) );
        $caption  = sanitize_textarea_field( (string) wp_unslash( $_POST['caption'] ?? '' ) );
        $provider = sanitize_key( (string) wp_unslash( $_POST['source_provider'] ?? 'owner' ) );
        if ( ! in_array( $provider, self::ALLOWED_PROVIDERS, true ) ) {
            $provider = 'restricted';
        }
        update_post_meta( $att_id, '_wp_attachment_image_alt', $alt );
        update_post_meta( $att_id, '_uask_media_provider', $provider );
        wp_update_post( array( 'ID' => $att_id, 'post_excerpt' => $caption ) );

        $src_url = trim( (string) wp_unslash( $_POST['source_url'] ?? '' ) );
        $source_rec = null;
        if ( '' !== $src_url ) {
            $source_rec = self::sanitize_source_record( array(
                'url'       => $src_url,
                'publisher' => wp_unslash( $_POST['source_publisher'] ?? '' ),
                'author'    => wp_unslash( $_POST['source_author'] ?? '' ),
                'claim'     => wp_unslash( $_POST['source_claim'] ?? '' ),
            ) );
            if ( is_wp_error( $source_rec ) ) {
                wp_send_json_error( array( 'message' => $source_rec->get_error_message() ), 400 );
            }
            update_post_meta( $att_id, '_uask_source_record', $source_rec );
        } else {
            delete_post_meta( $att_id, '_uask_source_record' );
        }
        $deriv = (string) get_post_meta( $att_id, '_uask_wm_derivative', true );
        wp_send_json_success( array(
            'attachment_id'  => $att_id,
            'alt_text'       => $alt,
            'caption'        => $caption,
            'provider'       => $provider,
            'source_record'  => $source_rec,
            'original_url'   => (string) wp_get_attachment_url( $att_id ),
            'derivative_url' => ( '' !== $deriv && is_file( $deriv ) ) ? self::path_to_upload_url( $deriv ) : '',
            'message'        => 'ALT, caption, provider rights, and attribution saved.',
        ) );
    }

    /** AJAX: Build accessible zero-JS HTML/CSS chart with fallback data table. */
    public static function ajax_build_chart() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $rows_raw = (string) wp_unslash( $_POST['rows_text'] ?? '' );
        $rows     = array();
        foreach ( preg_split( '/\r?\n/', $rows_raw ) as $line ) {
            $line = trim( (string) $line );
            if ( '' === $line || false === strpos( $line, ',' ) ) {
                continue;
            }
            $parts = explode( ',', $line, 2 );
            $rows[] = array( 'label' => trim( $parts[0] ), 'value' => trim( $parts[1] ) );
        }
        $chart = self::build_chart_html( array(
            'title'    => wp_unslash( $_POST['title'] ?? '' ),
            'unit'     => wp_unslash( $_POST['unit'] ?? '' ),
            'source'   => wp_unslash( $_POST['source'] ?? '' ),
            'date'     => wp_unslash( $_POST['date'] ?? '' ),
            'region'   => wp_unslash( $_POST['region'] ?? '' ),
            'takeaway' => wp_unslash( $_POST['takeaway'] ?? '' ),
            'rows'     => $rows,
        ) );
        if ( is_wp_error( $chart ) ) {
            wp_send_json_error( array( 'message' => $chart->get_error_message() ), 400 );
        }
        wp_send_json_success( $chart );
    }

    /** AJAX: Suggest contextual media placement per article heading. */
    public static function ajax_suggest() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $html     = (string) wp_unslash( $_POST['content'] ?? '' );
        $has_ev   = ! empty( $_POST['has_owner_evidence'] );
        $headings = array();
        if ( preg_match_all( '/<h[23]\b[^>]*>(.*?)<\/h[23]>/is', $html, $m ) ) {
            foreach ( array_slice( $m[1], 0, 20 ) as $h ) {
                $clean = trim( wp_strip_all_tags( $h ) );
                if ( '' !== $clean ) {
                    $headings[] = array(
                        'heading'    => $clean,
                        'suggestion' => self::suggest_section_media( $clean, $has_ev ),
                    );
                }
            }
        }
        wp_send_json_success( array( 'items' => $headings ) );
    }

    /** Shared mobile/RTL-safe operator widget used by Media submenu and Post Editor metabox. */
    private static function render_workflow_ui( $context = 'media' ) {
        $nonce   = wp_create_nonce( 'uask_media_tools' );
        $domain  = self::normalize_watermark_domain( home_url( '/' ), false );
        $is_ed   = ( 'editor' === $context );
        ?>
        <div class="uask-media-tools-ui" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-context="<?php echo esc_attr( $context ); ?>" style="display:grid;gap:14px;overflow-wrap:anywhere;">
          <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#f8fafc;">
            <h3 style="margin:0 0 6px;">1. Media Library, Licensing, Localized ALT &amp; Reversible Watermark</h3>
            <p class="description" style="margin:0 0 8px;">Zero-cost local workflow (no remote scraping or paid stock API). Original uploads are <strong>never modified or deleted</strong> — watermarks create separate reversible derivatives. Restricted/attribution-only providers (<code>unsplash</code>, <code>editorial-licensed</code>, <code>restricted</code>) are blocked from watermarking.</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
              <button type="button" class="button uask-mt-pick">Choose Image from Media Library</button>
              <input type="number" class="uask-mt-att-id" min="1" placeholder="Attachment ID" style="width:120px;">
              <span class="uask-mt-chosen-label" style="font-size:12px;color:#475569;"></span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;">
              <label>Localized ALT Text<br><input type="text" class="widefat uask-mt-alt" placeholder="Describe the image honestly (leave blank if decorative)"></label>
              <label>Caption / Attribution<br><input type="text" class="widefat uask-mt-cap" placeholder="e.g. Own test setup or illustrative photo"></label>
              <label>Provider / License<br>
                <select class="widefat uask-mt-provider">
                  <?php foreach ( self::ALLOWED_PROVIDERS as $pv ) : ?>
                    <option value="<?php echo esc_attr( $pv ); ?>"><?php echo esc_html( $pv ); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Source URL (optional, public http/https)<br><input type="url" class="widefat uask-mt-src-url" placeholder="https://example.org/source"></label>
              <label>Publisher / Credit<br><input type="text" class="widefat uask-mt-src-pub" placeholder="Source publisher"></label>
              <label>Author / Photographer<br><input type="text" class="widefat uask-mt-src-author" placeholder="Creator name"></label>
            </div>
            <p style="margin:8px 0 4px;">
              <button type="button" class="button uask-mt-save-meta">Save ALT, Caption &amp; Rights</button>
            </p>
            <hr style="margin:10px 0;">
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
              <label>Domain <input type="text" class="uask-mt-domain" value="<?php echo esc_attr( $domain ); ?>" style="width:160px;"></label>
              <label>Corner <select class="uask-mt-corner"><option value="bottom-right">bottom-right</option><option value="bottom-left">bottom-left</option><option value="top-right">top-right</option><option value="top-left">top-left</option></select></label>
              <label>Opacity <input type="number" class="uask-mt-opacity" value="62" min="15" max="90" style="width:64px;"></label>
              <label>Padding <input type="number" class="uask-mt-pad" value="14" min="6" max="60" style="width:64px;"></label>
              <label><input type="checkbox" class="uask-mt-www"> Keep www.</label>
              <label><input type="checkbox" class="uask-mt-eligible" checked> Rights allow watermarking</label>
            </div>
            <p style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="button uask-mt-wm" data-op="preview">Preview Watermark</button>
              <button type="button" class="button button-primary uask-mt-wm" data-op="apply">Apply Watermark</button>
              <button type="button" class="button uask-mt-wm" data-op="regenerate">Regenerate</button>
              <button type="button" class="button uask-mt-wm" data-op="undo">Undo Watermark</button>
              <?php if ( $is_ed ) : ?>
                <button type="button" class="button uask-mt-insert-img" disabled>Insert Approved Image into Editor</button>
              <?php endif; ?>
            </p>
            <div class="uask-mt-wm-status" role="status" style="margin-top:6px;font-size:12.5px;"></div>
            <div class="uask-mt-preview" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px;"></div>
          </div>

          <?php if ( $is_ed ) : ?>
          <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#f8fafc;">
            <h3 style="margin:0 0 6px;">2. Contextual Heading Image Suggestions</h3>
            <p style="margin:0 0 6px;">
              <label style="margin-right:10px;"><input type="checkbox" class="uask-mt-has-ev"> Owner firsthand photos available</label>
              <button type="button" class="button uask-mt-suggest">Analyze Article Headings</button>
            </p>
            <ul class="uask-mt-suggestions" style="margin:6px 0 0 18px;list-style:disc;font-size:12.5px;"></ul>
          </div>
          <?php endif; ?>

          <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#f8fafc;">
            <h3 style="margin:0 0 6px;"><?php echo $is_ed ? '3.' : '2.'; ?> Accessible Zero-JS Chart Builder (Survives Stage 3 Cleanup)</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;margin-bottom:8px;">
              <label>Chart Title<br><input type="text" class="widefat uask-ch-title" placeholder="e.g. Raised Bed Soil Mix"></label>
              <label>Unit<br><input type="text" class="widefat uask-ch-unit" placeholder="e.g. litres"></label>
              <label>Source<br><input type="text" class="widefat uask-ch-source" placeholder="e.g. Verified measurement"></label>
              <label>Date<br><input type="text" class="widefat uask-ch-date" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>"></label>
              <label>Region<br><input type="text" class="widefat uask-ch-region" placeholder="Optional region"></label>
              <label>Takeaway<br><input type="text" class="widefat uask-ch-takeaway" placeholder="One-line finding"></label>
            </div>
            <label>Rows (one <code>Label, value</code> per line — min 2 positive numbers)<br>
              <textarea class="large-text uask-ch-rows" rows="3" placeholder="Compost, 60&#10;Loam Soil, 120"></textarea>
            </label>
            <p style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="button button-primary uask-ch-preview">Build &amp; Preview Chart</button>
              <?php if ( $is_ed ) : ?>
                <button type="button" class="button uask-ch-insert" disabled>Insert Chart into Editor</button>
              <?php endif; ?>
            </p>
            <div class="uask-ch-status" role="status" style="margin-top:6px;font-size:12.5px;"></div>
            <div class="uask-ch-output" style="margin-top:8px;"></div>
            <textarea class="large-text code uask-ch-html" rows="3" readonly hidden style="margin-top:6px;"></textarea>
          </div>
        </div>
        <script>
        (function(){
          document.querySelectorAll('.uask-media-tools-ui').forEach(function(root){
            if (root.dataset.bound) return; root.dataset.bound = '1';
            var nonce = root.dataset.nonce;
            var ajaxUrl = window.ajaxurl || '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
            var lastImgUrl = '', lastAlt = '', lastCap = '', lastChartHtml = '';
            var pickBtn = root.querySelector('.uask-mt-pick');
            var idEl = root.querySelector('.uask-mt-att-id');
            var lblEl = root.querySelector('.uask-mt-chosen-label');
            var altEl = root.querySelector('.uask-mt-alt');
            var capEl = root.querySelector('.uask-mt-cap');
            var provEl = root.querySelector('.uask-mt-provider');
            var wmStatus = root.querySelector('.uask-mt-wm-status');
            var previewEl = root.querySelector('.uask-mt-preview');
            var insImgBtn = root.querySelector('.uask-mt-insert-img');

            function postForm(data){
              var fd = new FormData();
              fd.append('nonce', nonce);
              Object.keys(data).forEach(function(k){ fd.append(k, data[k]); });
              return fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body:fd }).then(function(r){ return r.json(); });
            }
            function escHtml(s){
              return String(s||'').replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; });
            }
            function getEditorHtml(){
              try {
                if (window.wp && wp.data && wp.data.select('core/editor')) {
                  return wp.data.select('core/editor').getEditedPostContent() || '';
                }
              } catch(e){}
              var ta = document.getElementById('content');
              return ta ? ta.value : '';
            }
            function insertHtml(html){
              try {
                if (window.wp && wp.data && wp.data.dispatch('core/block-editor') && wp.blocks && wp.blocks.rawHandler) {
                  var blocks = wp.blocks.rawHandler({ HTML: html });
                  if (blocks && blocks.length) {
                    wp.data.dispatch('core/block-editor').insertBlocks(blocks);
                    return true;
                  }
                }
              } catch(e){}
              if (typeof window.send_to_editor === 'function') { window.send_to_editor(html); return true; }
              var ta = document.getElementById('content');
              if (ta) { ta.value += '\n\n' + html; return true; }
              return false;
            }
            function showPreview(origUrl, derivUrl){
              var h = '';
              if (origUrl) h += '<figure style="margin:0;"><figcaption style="font-size:11px;font-weight:600;">Original</figcaption><img src="'+escHtml(origUrl)+'" alt="" style="max-width:220px;max-height:160px;border:1px solid #cbd5e1;border-radius:4px;"></figure>';
              if (derivUrl) h += '<figure style="margin:0;"><figcaption style="font-size:11px;font-weight:600;color:#1d4ed8;">Watermarked Derivative</figcaption><img src="'+escHtml(derivUrl)+'?t='+Date.now()+'" alt="" style="max-width:220px;max-height:160px;border:2px solid #2563eb;border-radius:4px;"></figure>';
              previewEl.innerHTML = h;
              lastImgUrl = derivUrl || origUrl || '';
              lastAlt = altEl.value;
              lastCap = capEl.value;
              if (insImgBtn) insImgBtn.disabled = !lastImgUrl;
            }

            if (pickBtn) {
              pickBtn.addEventListener('click', function(){
                if (!window.wp || !wp.media) { wmStatus.textContent = 'Media Library frame unavailable. Enter Attachment ID manually.'; return; }
                var frame = wp.media({ title:'Select Image', library:{ type:'image' }, multiple:false });
                frame.on('select', function(){
                  var att = frame.state().get('selection').first().toJSON();
                  idEl.value = att.id;
                  lblEl.textContent = att.filename || ('ID #' + att.id);
                  if (att.alt) altEl.value = att.alt;
                  if (att.caption) capEl.value = att.caption;
                  showPreview(att.url, '');
                });
                frame.open();
              });
            }

            root.querySelector('.uask-mt-save-meta').addEventListener('click', function(){
              wmStatus.textContent = 'Saving metadata...';
              postForm({
                action:'uask_media_save_meta',
                attachment_id:idEl.value,
                alt_text:altEl.value,
                caption:capEl.value,
                source_provider:provEl.value,
                source_url:root.querySelector('.uask-mt-src-url').value,
                source_publisher:root.querySelector('.uask-mt-src-pub').value,
                source_author:root.querySelector('.uask-mt-src-author').value
              }).then(function(j){
                wmStatus.textContent = (j && j.data && j.data.message) || 'Error saving metadata.';
                if (j && j.success && j.data) showPreview(j.data.original_url, j.data.derivative_url);
              }).catch(function(){ wmStatus.textContent = 'Network error.'; });
            });

            root.querySelectorAll('.uask-mt-wm').forEach(function(btn){
              btn.addEventListener('click', function(){
                var op = btn.dataset.op;
                wmStatus.textContent = 'Running ' + op + '...';
                postForm({
                  action:'uask_media_watermark',
                  op:op,
                  attachment_id:idEl.value,
                  source_provider:provEl.value,
                  domain:root.querySelector('.uask-mt-domain').value,
                  corner:root.querySelector('.uask-mt-corner').value,
                  opacity:root.querySelector('.uask-mt-opacity').value,
                  padding_px:root.querySelector('.uask-mt-pad').value,
                  include_www:root.querySelector('.uask-mt-www').checked ? 1 : 0,
                  eligible:root.querySelector('.uask-mt-eligible').checked ? 1 : 0
                }).then(function(j){
                  wmStatus.textContent = (j && j.data && j.data.message) || 'Watermark failed.';
                  if (j && j.success && j.data) showPreview(j.data.original_url, j.data.derivative_url);
                }).catch(function(){ wmStatus.textContent = 'Network error.'; });
              });
            });

            if (insImgBtn) {
              insImgBtn.addEventListener('click', function(){
                if (!lastImgUrl) return;
                var cap = capEl.value.trim();
                var pub = root.querySelector('.uask-mt-src-pub').value.trim();
                var srcUrl = root.querySelector('.uask-mt-src-url').value.trim();
                var credit = srcUrl ? (' Source: <a href="'+escHtml(srcUrl)+'" rel="noopener noreferrer">'+escHtml(pub || srcUrl)+'</a>') : (pub ? ' Source: ' + escHtml(pub) : '');
                var fig = '<figure><img src="'+escHtml(lastImgUrl)+'" alt="'+escHtml(altEl.value)+'" loading="lazy">' + ((cap || credit) ? '<figcaption>'+escHtml(cap)+credit+'</figcaption>' : '') + '</figure>';
                wmStatus.textContent = insertHtml(fig) ? 'Inserted image figure into editor.' : 'Copy HTML manually.';
              });
            }

            var sugBtn = root.querySelector('.uask-mt-suggest');
            if (sugBtn) {
              sugBtn.addEventListener('click', function(){
                var list = root.querySelector('.uask-mt-suggestions');
                list.innerHTML = '<li>Analyzing headings...</li>';
                postForm({
                  action:'uask_media_suggest',
                  content:getEditorHtml(),
                  has_owner_evidence:root.querySelector('.uask-mt-has-ev').checked ? 1 : 0
                }).then(function(j){
                  list.innerHTML = '';
                  if (!j || !j.success || !j.data.items.length) {
                    list.innerHTML = '<li>No H2/H3 headings found yet. Add section headings and re-analyze.</li>';
                    return;
                  }
                  j.data.items.forEach(function(it){
                    var li = document.createElement('li');
                    li.textContent = it.heading + ' → [' + it.suggestion.type + '] ' + it.suggestion.reason;
                    list.appendChild(li);
                  });
                }).catch(function(){ list.innerHTML = '<li>Error analyzing headings.</li>'; });
              });
            }

            var chBtn = root.querySelector('.uask-ch-preview');
            var chIns = root.querySelector('.uask-ch-insert');
            var chStatus = root.querySelector('.uask-ch-status');
            var chOut = root.querySelector('.uask-ch-output');
            var chTa = root.querySelector('.uask-ch-html');
            chBtn.addEventListener('click', function(){
              chStatus.textContent = 'Building accessible chart...';
              postForm({
                action:'uask_media_build_chart',
                title:root.querySelector('.uask-ch-title').value,
                unit:root.querySelector('.uask-ch-unit').value,
                source:root.querySelector('.uask-ch-source').value,
                date:root.querySelector('.uask-ch-date').value,
                region:root.querySelector('.uask-ch-region').value,
                takeaway:root.querySelector('.uask-ch-takeaway').value,
                rows_text:root.querySelector('.uask-ch-rows').value
              }).then(function(j){
                if (!j || !j.success || !j.data) {
                  chStatus.textContent = (j && j.data && j.data.message) || 'Chart build failed.';
                  return;
                }
                lastChartHtml = j.data.html;
                chOut.innerHTML = lastChartHtml;
                chTa.value = lastChartHtml;
                chTa.hidden = false;
                if (chIns) chIns.disabled = false;
                chStatus.textContent = 'Chart ready (' + j.data.row_count + ' rows, total ' + j.data.total + '). Zero JS — survives Stage 3 cleanup.';
              }).catch(function(){ chStatus.textContent = 'Network error.'; });
            });
            if (chIns) {
              chIns.addEventListener('click', function(){
                if (!lastChartHtml) return;
                chStatus.textContent = insertHtml(lastChartHtml) ? 'Inserted accessible chart into editor.' : 'Copy HTML from the box below.';
              });
            }
          });
        })();
        </script>
        <?php
    }

    public static function render_media_page() {
        if ( ! current_user_can( 'upload_files' ) ) {
            return;
        }
        echo '<div class="wrap"><h1>' . esc_html__( 'Media Tools, Reversible Watermark & Accessible Charts', 'universal-adsense-kit' ) . '</h1>';
        self::render_workflow_ui( 'media' );
        echo '</div>';
    }

    public static function render_editor_metabox( $post ) {
        if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
            return;
        }
        self::render_workflow_ui( 'editor' );
    }

    /**
     * Default watermark settings — strictly OFF by default.
     *
     * @return array
     */
    public static function watermark_defaults() {
        return array(
            'enabled'         => 0,
            'apply_featured'  => 0,
            'apply_body'      => 0,
            'include_www'     => 0,
            'corner'          => 'bottom-right',
            'opacity'         => 62,
            'contrast'        => 'auto',
            'padding_px'      => 14,
            'font_size_pct'   => 3.0,
        );
    }

    /**
     * Normalize a public domain name for safe watermark text.
     * Strips scheme, credentials, path, query, fragment, and port.
     *
     * @param string $raw         Raw site URL or domain.
     * @param bool   $include_www Whether to keep leading www.
     * @return string
     */
    public static function normalize_watermark_domain( $raw, $include_www = false ) {
        $s = trim( (string) $raw );
        if ( '' === $s ) {
            return '';
        }
        if ( false === strpos( $s, '://' ) ) {
            $s = 'https://' . ltrim( $s, '/' );
        }
        $host = wp_parse_url( $s, PHP_URL_HOST );
        if ( ! is_string( $host ) || '' === trim( $host ) ) {
            return '';
        }
        $host = strtolower( trim( $host, ". \t\r\n" ) );
        $host = (string) preg_replace( '/[\x00-\x1F\x7F]+/', '', $host );
        if ( ! $include_www && 0 === strpos( $host, 'www.' ) ) {
            $host = substr( $host, 4 );
        }
        return substr( $host, 0, 120 );
    }

    /**
     * Validate and sanitize an external citation/source record (never fetches remote hosts).
     *
     * @param array $in Raw record input.
     * @return array|WP_Error
     */
    public static function sanitize_source_record( $in ) {
        $in  = is_array( $in ) ? $in : array();
        $url = trim( (string) ( $in['url'] ?? '' ) );
        if ( '' === $url ) {
            return new WP_Error( 'uask_source_url', 'Source URL is required.' );
        }
        $parts  = wp_parse_url( $url );
        $scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
        $host   = strtolower( (string) ( $parts['host'] ?? '' ) );
        if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host ) {
            return new WP_Error( 'uask_source_scheme', 'Only public http/https source URLs are allowed.' );
        }
        $bare_host = trim( $host, '[]' );
        if ( in_array( $bare_host, array( 'localhost', '::1', '0.0.0.0' ), true ) || preg_match( '/^(?:127\.|10\.|169\.254\.|192\.168\.|172\.(?:1[6-9]|2\d|3[01])\.)/', $bare_host ) ) {
            return new WP_Error( 'uask_source_private', 'Local or private-network source URLs are blocked.' );
        }
        $status = sanitize_key( (string) ( $in['status'] ?? 'unverified' ) );
        if ( ! in_array( $status, array( 'unverified', 'reachable', 'reviewed' ), true ) ) {
            $status = 'unverified';
        }
        return array(
            'url'        => esc_url_raw( $url ),
            'publisher'  => sanitize_text_field( (string) ( $in['publisher'] ?? $host ) ),
            'author'     => sanitize_text_field( (string) ( $in['author'] ?? '' ) ),
            'access_date'=> preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $in['access_date'] ?? '' ) ) ? (string) $in['access_date'] : gmdate( 'Y-m-d' ),
            'claim'      => sanitize_textarea_field( (string) ( $in['claim'] ?? '' ) ),
            'context'    => sanitize_text_field( (string) ( $in['context'] ?? '' ) ),
            'status'     => $status,
        );
    }

    /**
     * Suggest media placement for a section (supports explicit "none" — never claims stock proves firsthand tests).
     *
     * @param string $heading      Section heading.
     * @param bool   $has_owner_ev Whether owner supplied firsthand evidence photo.
     * @return array
     */
    public static function suggest_section_media( $heading, $has_owner_ev = false ) {
        $h = strtolower( trim( (string) $heading ) );
        if ( $has_owner_ev ) {
            return array( 'type' => 'owner-evidence', 'reason' => 'Prefer owner-supplied firsthand photo over stock imagery.' );
        }
        if ( preg_match( '/\b(faq|frequently asked|disclaimer|summary|conclusion|notes?|sources?|references?)\b/', $h ) ) {
            return array( 'type' => 'none', 'reason' => 'Text-first section; adding decorative stock adds no reader value.' );
        }
        if ( preg_match( '/\b(compare|comparison|vs\.?|chart|cost|budget|volume|dimensions?|timeline)\b/', $h ) ) {
            return array( 'type' => 'chart-or-table', 'reason' => 'Structured numbers fit a semantic table or accessible zero-JS chart when real data exists.' );
        }
        return array( 'type' => 'optional-library', 'reason' => 'Search existing media library first; clearly caption any illustrative stock photo (cannot prove firsthand testing).' );
    }

    /**
     * Validate an image metadata candidate against MIME, byte cap, and decoded pixel limits.
     *
     * @param array $meta Keys: mime, bytes, width, height.
     * @return true|WP_Error
     */
    public static function validate_image_meta( $meta ) {
        $allowed = array( 'image/jpeg', 'image/png', 'image/webp' );
        $mime    = strtolower( (string) ( $meta['mime'] ?? '' ) );
        $bytes   = (int) ( $meta['bytes'] ?? 0 );
        $w       = (int) ( $meta['width'] ?? 0 );
        $h       = (int) ( $meta['height'] ?? 0 );
        if ( ! in_array( $mime, $allowed, true ) ) {
            return new WP_Error( 'uask_img_mime', 'Unsupported image MIME type. Only JPEG, PNG, and WebP are accepted.' );
        }
        if ( $bytes <= 0 || $bytes > 5 * 1024 * 1024 ) {
            return new WP_Error( 'uask_img_size', 'Image byte size must be between 1 byte and 5 MB.' );
        }
        if ( $w < 16 || $h < 16 || $w > 4096 || $h > 4096 ) {
            return new WP_Error( 'uask_img_dims', 'Decoded image dimensions must be between 16px and 4096px.' );
        }
        return true;
    }

    /**
     * Create a reversible watermark derivative from a pristine source image.
     * NEVER overwrites the original file and refuses restricted or double-stamped paths.
     *
     * @param string $source_path Absolute path to pristine image.
     * @param string $domain_raw  Site domain text.
     * @param array  $opts        Optional settings (corner, opacity, include_www, eligible, source_provider).
     * @return array|WP_Error Keys: derivative, original, domain, params.
     */
    public static function apply_domain_watermark( $source_path, $domain_raw, $opts = array() ) {
        if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'getimagesize' ) ) {
            return new WP_Error( 'uask_gd_missing', 'PHP GD extension is required for local domain watermarking.' );
        }
        $opts = wp_parse_args( is_array( $opts ) ? $opts : array(), self::watermark_defaults() );
        if ( isset( $opts['eligible'] ) && ! $opts['eligible'] ) {
            return new WP_Error( 'uask_wm_ineligible', 'Image is marked ineligible for watermarking (missing rights or restricted provider).' );
        }
        $prov = strtolower( (string) ( $opts['source_provider'] ?? 'owner' ) );
        if ( in_array( $prov, array( 'unsplash', 'restricted', 'editorial-licensed' ), true ) ) {
            return new WP_Error( 'uask_wm_provider', 'Restricted or attribution-only provider image cannot be watermarked.' );
        }
        $src = (string) $source_path;
        if ( ! is_file( $src ) ) {
            return new WP_Error( 'uask_wm_missing', 'Source image file not found.' );
        }
        if ( preg_match( '/-wm-[a-f0-9]{8}\.(?:jpe?g|png|webp)$/i', $src ) ) {
            return new WP_Error( 'uask_wm_double', 'Refusing to double-stamp an existing watermark derivative. Regenerate from the pristine original.' );
        }
        $domain = self::normalize_watermark_domain( $domain_raw, ! empty( $opts['include_www'] ) );
        if ( '' === $domain ) {
            return new WP_Error( 'uask_wm_domain', 'Valid public domain name is required for watermark text.' );
        }
        $info = @getimagesize( $src );
        if ( ! is_array( $info ) || empty( $info[0] ) || empty( $info[1] ) ) {
            return new WP_Error( 'uask_wm_invalid', 'Could not decode image dimensions.' );
        }
        $valid = self::validate_image_meta( array(
            'mime'   => $info['mime'] ?? '',
            'bytes'  => (int) @filesize( $src ),
            'width'  => (int) $info[0],
            'height' => (int) $info[1],
        ) );
        if ( is_wp_error( $valid ) ) {
            return $valid;
        }
        $mime = strtolower( (string) $info['mime'] );
        $w    = (int) $info[0];
        $h    = (int) $info[1];
        if ( $w < 220 || $h < 120 ) {
            return new WP_Error( 'uask_wm_tiny', 'Image is too small to watermark cleanly without obscuring content.' );
        }

        if ( 'image/jpeg' === $mime && function_exists( 'imagecreatefromjpeg' ) ) {
            $im  = @imagecreatefromjpeg( $src );
            $ext = 'jpg';
        } elseif ( 'image/png' === $mime && function_exists( 'imagecreatefrompng' ) ) {
            $im  = @imagecreatefrompng( $src );
            $ext = 'png';
        } elseif ( 'image/webp' === $mime && function_exists( 'imagecreatefromwebp' ) && function_exists( 'imagewebp' ) ) {
            $im  = @imagecreatefromwebp( $src );
            $ext = 'webp';
        } else {
            return new WP_Error( 'uask_wm_format', 'Image format handler unavailable in this PHP GD build.' );
        }
        if ( ! $im ) {
            return new WP_Error( 'uask_wm_decode', 'Failed to decode source image.' );
        }
        if ( 'png' === $ext || 'webp' === $ext ) {
            imagealphablending( $im, true );
            imagesavealpha( $im, true );
        }

        $corner  = in_array( $opts['corner'], array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' ), true ) ? $opts['corner'] : 'bottom-right';
        $opacity = max( 15, min( 90, (int) $opts['opacity'] ) );
        $pad     = max( 6, min( 60, (int) $opts['padding_px'] ) );
        $alpha   = (int) round( 127 * ( 1 - ( $opacity / 100 ) ) );

        $gd_font = ( $w >= 900 ) ? 5 : ( $w >= 500 ? 4 : 2 );
        $fw      = imagefontwidth( $gd_font );
        $fh      = imagefontheight( $gd_font );
        $label   = $domain;
        $tw      = $fw * strlen( $label );
        $box_w   = min( $w - 8, $tw + 14 );
        $box_h   = $fh + 8;

        $x = ( false !== strpos( $corner, 'right' ) ) ? max( 4, $w - $box_w - $pad ) : min( $w - $box_w - 4, $pad );
        $y = ( false !== strpos( $corner, 'bottom' ) ) ? max( 4, $h - $box_h - $pad ) : min( $h - $box_h - 4, $pad );

        $bg = imagecolorallocatealpha( $im, 15, 23, 42, min( 110, $alpha + 12 ) );
        $fg = imagecolorallocatealpha( $im, 255, 255, 255, max( 0, $alpha - 10 ) );
        imagefilledrectangle( $im, $x, $y, $x + $box_w, $y + $box_h, $bg );
        imagestring( $im, $gd_font, $x + 7, $y + 4, $label, $fg );

        $hash_key = substr( hash( 'sha256', $domain . '|' . $corner . '|' . $opacity . '|' . $pad . '|' . basename( $src ) ), 0, 8 );
        $base     = preg_replace( '/\.[^.]+$/', '', $src );
        $dest     = $base . '-wm-' . $hash_key . '.' . $ext;
        $ok       = false;
        if ( 'jpg' === $ext ) {
            $ok = @imagejpeg( $im, $dest, 88 );
        } elseif ( 'png' === $ext ) {
            $ok = @imagepng( $im, $dest, 6 );
        } elseif ( 'webp' === $ext ) {
            $ok = @imagewebp( $im, $dest, 84 );
        }
        imagedestroy( $im );

        if ( ! $ok || ! is_file( $dest ) || filesize( $dest ) <= 0 ) {
            return new WP_Error( 'uask_wm_write', 'Could not write watermark derivative file.' );
        }

        return array(
            'derivative' => $dest,
            'original'   => $src,
            'domain'     => $domain,
            'params'     => array( 'corner' => $corner, 'opacity' => $opacity, 'padding_px' => $pad, 'ext' => $ext ),
        );
    }

    /**
     * Exact volume helper verifying roadmap garden bed example (1.2m x 0.5m x 0.3m = 180 litres).
     *
     * @param float $length_m Length in meters.
     * @param float $width_m  Width in meters.
     * @param float $depth_m  Depth in meters.
     * @return float
     */
    public static function garden_bed_volume_litres( $length_m, $width_m, $depth_m ) {
        $l = max( 0.0, (float) $length_m );
        $w = max( 0.0, (float) $width_m );
        $d = max( 0.0, (float) $depth_m );
        return round( $l * $w * $d * 1000.0, 2 );
    }

    /**
     * Build an accessible, zero-JS, zero-raw-SVG HTML/CSS horizontal bar chart with data table.
     * Survives Stage 3 plugin cleanup intact. Rejects missing or non-numeric series.
     *
     * @param array $spec Keys: title, unit, source, date, region, takeaway, rows ([['label'=>'','value'=>12],...]).
     * @return array|WP_Error Keys: html, total, max, row_count.
     */
    public static function build_chart_html( $spec ) {
        $spec     = is_array( $spec ) ? $spec : array();
        $title    = sanitize_text_field( (string) ( $spec['title'] ?? '' ) );
        $unit     = sanitize_text_field( (string) ( $spec['unit'] ?? '' ) );
        $source   = sanitize_text_field( (string) ( $spec['source'] ?? '' ) );
        $date     = sanitize_text_field( (string) ( $spec['date'] ?? '' ) );
        $region   = sanitize_text_field( (string) ( $spec['region'] ?? '' ) );
        $takeaway = sanitize_text_field( (string) ( $spec['takeaway'] ?? '' ) );
        $raw_rows = (array) ( $spec['rows'] ?? array() );

        $rows  = array();
        $max   = 0.0;
        $total = 0.0;
        foreach ( $raw_rows as $r ) {
            if ( ! is_array( $r ) || ! isset( $r['label'], $r['value'] ) || ! is_numeric( $r['value'] ) ) {
                continue;
            }
            $lbl = trim( sanitize_text_field( (string) $r['label'] ) );
            $val = (float) $r['value'];
            if ( '' === $lbl || ! is_finite( $val ) || $val < 0 ) {
                continue;
            }
            $rows[] = array( 'label' => $lbl, 'value' => $val );
            $total += $val;
            if ( $val > $max ) {
                $max = $val;
            }
        }
        if ( count( $rows ) < 2 || $max <= 0 ) {
            return new WP_Error( 'uask_chart_data', 'Not enough positive numeric data for a chart — use a structured table or text steps instead.' );
        }
        if ( '' === $title ) {
            $title = 'Data Comparison';
        }
        $meta_parts = array_filter( array(
            '' !== $unit ? 'Unit: ' . $unit : '',
            '' !== $region ? 'Region: ' . $region : '',
            '' !== $date ? 'Date: ' . $date : '',
            '' !== $source ? 'Source: ' . $source : '',
        ) );

        $bars = '';
        $trows = '';
        foreach ( $rows as $row ) {
            $pct = round( ( $row['value'] / $max ) * 100, 1 );
            $fmt = rtrim( rtrim( number_format( $row['value'], 2, '.', ',' ), '0' ), '.' ) . ( '' !== $unit ? ' ' . $unit : '' );
            $bars .= '<div class="uask-chart-row" style="display:grid;grid-template-columns:minmax(90px,1fr) 2fr auto;gap:8px;align-items:center;margin:6px 0;">'
                . '<span class="uask-chart-label">' . esc_html( $row['label'] ) . '</span>'
                . '<span class="uask-chart-track" aria-hidden="true" style="display:block;height:14px;background:#e2e8f0;border-radius:7px;overflow:hidden;"><span class="uask-chart-fill" style="display:block;height:100%;background:#2563eb;width:' . esc_attr( (string) $pct ) . '%;"></span></span>'
                . '<span class="uask-chart-val" style="font-variant-numeric:tabular-nums;font-weight:600;">' . esc_html( $fmt ) . '</span>'
                . '</div>';
            $trows .= '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th><td>' . esc_html( $fmt ) . '</td></tr>';
        }

        $html = '<figure class="uask-chart" role="group" aria-label="' . esc_attr( $title ) . '" style="border:1px solid #cbd5e1;border-radius:8px;padding:12px;margin:16px 0;background:#fff;">'
            . '<figcaption class="uask-chart-title" style="margin-bottom:8px;"><strong>' . esc_html( $title ) . '</strong>'
            . ( '' !== $takeaway ? ' <span class="uask-chart-takeaway" style="display:block;color:#475569;font-size:0.9em;">' . esc_html( $takeaway ) . '</span>' : '' )
            . '</figcaption>'
            . '<div class="uask-chart-bars">' . $bars . '</div>'
            . '<details class="uask-chart-data" style="margin-top:8px;"><summary>View data table</summary>'
            . '<table><thead><tr><th scope="col">Item</th><th scope="col">Value</th></tr></thead><tbody>' . $trows . '</tbody></table>'
            . '</details>'
            . ( ! empty( $meta_parts ) ? '<div class="uask-chart-meta" style="margin-top:6px;font-size:0.85em;color:#64748b;">' . esc_html( implode( ' · ', $meta_parts ) ) . '</div>' : '' )
            . '</figure>';

        return array(
            'html'      => $html,
            'total'     => round( $total, 2 ),
            'max'       => round( $max, 2 ),
            'row_count' => count( $rows ),
        );
    }
}
