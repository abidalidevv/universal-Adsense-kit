<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Phase 11 (v3.2.0 — Optional Independence & Local Portfolio Comparison).
 * Read-only dependency classifier distinguishing full-tools, lean-production, retained MU,
 * and independent-theme modes, plus sanitized offline multi-site signature comparison.
 *
 * Zero network calls, zero central server requirement, zero deletions, zero MU footprint.
 */
class UASK_Independence_Tools {

    /**
     * Register admin-post handlers for privacy-safe offline site signature export & comparison.
     */
    public static function init() {
        add_action( 'admin_post_uask_export_signature', array( __CLASS__, 'handle_export_signature' ) );
        add_action( 'admin_post_uask_compare_signatures', array( __CLASS__, 'handle_compare_signatures' ) );
    }

    /**
     * Collect a sanitized signature from the live WordPress database via bounded pagination
     * (zero credentials/emails/drafts; explicitly reports complete vs sampled coverage).
     *
     * @return array
     */
    public static function collect_current_site_signature() {
        $host    = function_exists( 'home_url' ) ? (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) : '';
        $profile = (array) get_option( 'uask_site_profile', array() );
        $design  = function_exists( 'ap_get_design_settings' ) ? (array) ap_get_design_settings() : (array) get_option( 'uask_design_settings', array() );
        $lang    = class_exists( 'UASK_Languages' ) ? (string) UASK_Languages::current_lang() : (string) get_option( 'uask_site_language', 'en' );

        $titles        = array();
        $titles_total  = 0;
        $titles_cap    = 1000;
        $titles_sample = false;
        if ( function_exists( 'get_posts' ) ) {
            if ( function_exists( 'wp_count_posts' ) ) {
                $titles_total = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
            }
            $paged = 1;
            do {
                $batch = get_posts( array(
                    'post_type'      => 'post',
                    'post_status'    => 'publish',
                    'has_password'   => false,
                    'posts_per_page' => 100,
                    'paged'          => $paged,
                    'orderby'        => 'ID',
                    'order'          => 'ASC',
                    'fields'         => 'ids',
                ) );
                foreach ( (array) $batch as $pid ) {
                    $t = (string) get_the_title( (int) $pid );
                    if ( '' !== trim( $t ) ) {
                        $titles[] = $t;
                    }
                    if ( count( $titles ) >= $titles_cap ) {
                        $titles_sample = ( $titles_total > $titles_cap ) || count( $batch ) === 100;
                        break 2;
                    }
                }
                ++$paged;
            } while ( count( (array) $batch ) === 100 );
        }

        $media_hashes  = array();
        $media_total   = 0;
        $media_pending = 0;
        $hash_budget   = 60; // Bounded incremental uncached hashing per request; cached hashes cost zero disk I/O.
        $hashed_now    = 0;
        $media_cap     = 500;
        $media_sample  = false;
        if ( function_exists( 'get_posts' ) && function_exists( 'get_attached_file' ) ) {
            $paged = 1;
            do {
                $atts = get_posts( array(
                    'post_type'      => 'attachment',
                    'post_mime_type' => 'image',
                    'post_status'    => 'inherit',
                    'posts_per_page' => 100,
                    'paged'          => $paged,
                    'orderby'        => 'ID',
                    'order'          => 'ASC',
                    'fields'         => 'ids',
                ) );
                foreach ( (array) $atts as $aid ) {
                    ++$media_total;
                    if ( count( $media_hashes ) >= $media_cap ) {
                        $media_sample = true;
                        continue;
                    }
                    $f = get_attached_file( (int) $aid );
                    if ( $f && is_file( $f ) && (int) @filesize( $f ) <= 8 * 1024 * 1024 ) {
                        $sig_key = (int) @filesize( $f ) . ':' . (int) @filemtime( $f );
                        $cached  = get_post_meta( (int) $aid, '_uask_file_sha256', true );
                        if ( is_string( $cached ) && 0 === strpos( $cached, $sig_key . '|' ) ) {
                            $h = substr( $cached, strlen( $sig_key ) + 1 );
                        } elseif ( $hashed_now < $hash_budget ) {
                            ++$hashed_now;
                            $h = (string) @hash_file( 'sha256', $f );
                            if ( '' !== $h ) {
                                update_post_meta( (int) $aid, '_uask_file_sha256', $sig_key . '|' . substr( $h, 0, 24 ) );
                            }
                        } else {
                            ++$media_pending;
                            $media_sample = true;
                            continue;
                        }
                        if ( is_string( $h ) && '' !== $h ) {
                            $media_hashes[] = substr( $h, 0, 24 );
                        }
                    }
                }
                ++$paged;
            } while ( count( (array) $atts ) === 100 && $paged <= 20 );
            if ( $paged > 20 ) {
                $media_sample = true;
            }
        }

        $sig = self::build_site_signature( array(
            'domain'       => $host,
            'niche'        => (string) ( $profile['niche'] ?? 'general' ),
            'language'     => $lang,
            'design'       => $design,
            'titles'       => $titles,
            'media_hashes' => $media_hashes,
        ) );
        $sig['titles_total']    = max( $titles_total, count( $titles ) );
        $sig['titles_included'] = count( $titles );
        $sig['media_total']     = max( $media_total, count( $media_hashes ) );
        $sig['media_included']  = count( $media_hashes );
        $sig['media_pending']   = $media_pending;
        $sig['coverage_mode']   = ( $titles_sample || $media_sample || $media_pending > 0 || ! empty( $sig['sampled'] ) ) ? 'sampled' : 'complete';
        return $sig;
    }

    /**
     * Strictly validate and whitelist an imported site signature JSON object.
     * Rejects payloads containing forbidden credential/private keys.
     *
     * @param mixed $raw Decoded JSON array.
     * @return array|WP_Error
     */
    public static function sanitize_imported_signature( $raw ) {
        if ( ! is_array( $raw ) || empty( $raw['domain_label'] ) ) {
            return new WP_Error( 'uask_sig_invalid', 'Each signature must be an exported JSON object containing domain_label.' );
        }
        $forbidden = array( 'api_key', 'api_keys', 'password', 'secret', 'token', 'email', 'sender_email', 'drafts', 'messages', 'cookie', 'nonce' );
        foreach ( $forbidden as $fk ) {
            if ( array_key_exists( $fk, $raw ) ) {
                return new WP_Error( 'uask_sig_private', 'Rejected imported signature containing forbidden field: ' . $fk );
            }
        }
        $design = is_array( $raw['design'] ?? null ) ? $raw['design'] : array();
        $ds_keys = array(
            'design_skin'    => sanitize_key( (string) ( $design['design_skin'] ?? 'clean-editorial' ) ),
            'home_layout'    => sanitize_key( (string) ( $design['home_layout'] ?? 'magazine' ) ),
            'article_layout' => sanitize_key( (string) ( $design['article_layout'] ?? 'standard' ) ),
            'header_style'   => sanitize_key( (string) ( $design['header_style'] ?? 'newsfy-topbar' ) ),
            'footer_style'   => sanitize_key( (string) ( $design['footer_style'] ?? 'kicker-dark' ) ),
            'palette'        => sanitize_key( (string) ( $design['palette'] ?? 'ocean-editorial' ) ),
            'font_preset'    => sanitize_key( (string) ( $design['font_preset'] ?? 'modern-sans' ) ),
            'reading_width'  => sanitize_key( (string) ( $design['reading_width'] ?? 'standard' ) ),
        );
        $tokens = array();
        $raw_tokens = (array) ( $raw['topic_tokens'] ?? array() );
        foreach ( array_slice( $raw_tokens, 0, 500 ) as $tok ) {
            if ( ! is_scalar( $tok ) ) {
                continue;
            }
            $t = strtolower( trim( sanitize_text_field( (string) $tok ) ) );
            if ( '' !== $t && false === strpos( $t, '@' ) ) {
                $tokens[] = substr( $t, 0, 48 );
            }
        }
        $media = array();
        $raw_media = (array) ( $raw['media_hashes'] ?? array() );
        foreach ( array_slice( $raw_media, 0, 500 ) as $mh ) {
            $clean = strtolower( trim( (string) $mh ) );
            if ( preg_match( '/^[a-f0-9]{12,64}$/', $clean ) ) {
                $media[] = $clean;
            }
        }
        $domain = strtolower( trim( sanitize_text_field( (string) $raw['domain_label'] ) ) );
        $cov_mode = ( 'sampled' === ( $raw['coverage_mode'] ?? '' ) || count( $raw_tokens ) > 500 || count( $raw_media ) > 500 ) ? 'sampled' : 'complete';
        return array(
            'schema_version'   => 2,
            'site_id'          => substr( hash( 'sha256', $domain ), 0, 12 ),
            'domain_label'     => substr( $domain, 0, 120 ),
            'niche'            => sanitize_key( (string) ( $raw['niche'] ?? 'general' ) ),
            'language'         => sanitize_key( (string) ( $raw['language'] ?? 'en' ) ),
            'design'           => $ds_keys,
            'design_signature' => substr( hash( 'sha256', wp_json_encode( $ds_keys ) ), 0, 16 ),
            'topic_tokens'     => array_values( array_unique( $tokens ) ),
            'media_hashes'     => array_values( array_unique( $media ) ),
            'coverage_mode'    => $cov_mode,
        );
    }

    /** Download sanitized JSON signature for this site (no external transmission). */
    public static function handle_export_signature() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_export_signature' );
        $sig = self::collect_current_site_signature();
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="uask-site-signature-' . sanitize_file_name( $sig['site_id'] ) . '.json"' );
        echo wp_json_encode( $sig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
        exit;
    }

    /** Compare pasted/imported signatures strictly offline in local PHP. */
    public static function handle_compare_signatures() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_compare_signatures' );
        $raw = trim( (string) wp_unslash( $_POST['signatures_json'] ?? '' ) );
        $uid = get_current_user_id();
        $ret = wp_get_referer() ?: admin_url( 'admin.php?page=uask-audit#uask-independence-panel' );
        if ( strlen( $raw ) > 1048576 ) {
            set_transient( 'uask_sig_cmp_' . $uid, array( 'error' => 'Payload exceeds 1 MB offline comparison limit.' ), 600 );
            wp_safe_redirect( $ret );
            exit;
        }
        $list = array();
        if ( ! empty( $_POST['include_current_site'] ) ) {
            $list[] = self::collect_current_site_signature();
        }
        if ( '' !== $raw ) {
            $decoded = json_decode( $raw, true );
            if ( ! is_array( $decoded ) ) {
                set_transient( 'uask_sig_cmp_' . $uid, array( 'error' => 'Invalid JSON. Paste an exported signature object or a JSON array of signatures.' ), 600 );
                wp_safe_redirect( $ret );
                exit;
            }
            $items = isset( $decoded['domain_label'] ) ? array( $decoded ) : array_values( $decoded );
            if ( count( $items ) > 250 ) {
                set_transient( 'uask_sig_cmp_' . $uid, array( 'error' => 'Too many signatures in one upload (max 250 per offline comparison run; split larger portfolios).' ), 600 );
                wp_safe_redirect( $ret );
                exit;
            }
            foreach ( $items as $item ) {
                $clean = self::sanitize_imported_signature( $item );
                if ( is_wp_error( $clean ) ) {
                    set_transient( 'uask_sig_cmp_' . $uid, array( 'error' => $clean->get_error_message() ), 600 );
                    wp_safe_redirect( $ret );
                    exit;
                }
                $list[] = $clean;
            }
        }
        if ( count( $list ) < 2 ) {
            set_transient( 'uask_sig_cmp_' . $uid, array( 'error' => 'Provide at least 2 unique site signatures to compare (or include current site + 1 exported JSON).' ), 600 );
            wp_safe_redirect( $ret );
            exit;
        }
        $cmp = self::compare_local_signatures( $list );
        set_transient( 'uask_sig_cmp_' . $uid, array( 'result' => $cmp ), 600 );
        wp_safe_redirect( $ret );
        exit;
    }

    /** Render offline local site-signature export, import & clone-check panel. */
    public static function render_signature_panel() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $uid  = get_current_user_id();
        $last = get_transient( 'uask_sig_cmp_' . $uid );
        if ( false !== $last ) {
            delete_transient( 'uask_sig_cmp_' . $uid );
        }
        $cur = self::collect_current_site_signature();
        ?>
        <div id="uask-signature-panel" style="margin-top:12px;padding-top:12px;border-top:1px solid #e2e8f0;">
          <h4 style="margin:0 0 6px;">Offline Portfolio Signature Export &amp; Local Comparator (Zero Tracking)</h4>
          <p class="description" style="margin:0 0 8px;">Exports strictly sanitized design hashes, topic keywords, and image SHA-256 prefixes — zero API keys, emails, passwords, or private drafts. Everything runs 100% locally with no external server.</p>
          <p style="margin:0 0 8px;">
            <strong>This site signature:</strong> <code><?php echo esc_html( $cur['design_signature'] ); ?></code>
            (<?php echo (int) count( $cur['topic_tokens'] ); ?> topic tokens &middot; <?php echo (int) count( $cur['media_hashes'] ); ?> media hashes)
            <a class="button button-secondary" style="margin-left:8px;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_signature' ), 'uask_export_signature' ) ); ?>">Export This Site Signature (.json)</a>
          </p>
          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="uask_compare_signatures">
            <?php wp_nonce_field( 'uask_compare_signatures' ); ?>
            <textarea name="signatures_json" rows="4" class="large-text code" placeholder='Paste exported signature JSON object or array [ {...}, {...} ] to compare offline...'></textarea>
            <p style="margin:6px 0 0;">
              <label style="margin-right:12px;"><input type="checkbox" name="include_current_site" value="1" checked> Include this site in comparison</label>
              <button type="submit" class="button button-primary">Compare Signatures Locally</button>
            </p>
          </form>
          <?php if ( is_array( $last ) && ! empty( $last['error'] ) ) : ?>
            <div class="notice notice-error inline" style="margin-top:8px;"><p><?php echo esc_html( $last['error'] ); ?></p></div>
          <?php elseif ( is_array( $last ) && ! empty( $last['result'] ) ) :
              $r = $last['result']; ?>
            <div class="notice notice-info inline" style="margin-top:8px;padding:8px 12px;">
              <p style="margin:0;">
                <strong>Compared <?php echo (int) $r['sites_compared']; ?> unique site(s) locally</strong>
                (<?php echo (int) ( $r['pairs_checked'] ?? 0 ); ?> pairs &middot; <?php echo (int) ( $r['batches'] ?? 1 ); ?> batch(es) &middot; coverage: <code><?php echo esc_html( (string) ( $r['coverage_mode'] ?? 'complete' ) ); ?></code><?php if ( ! empty( $r['duplicates_skipped'] ) ) : ?> &middot; <?php echo (int) $r['duplicates_skipped']; ?> duplicate(s) skipped<?php endif; ?>):
                Design clones: <strong><?php echo count( $r['design_clones'] ); ?></strong> &middot;
                Topic overlaps (&ge;50%): <strong><?php echo count( $r['topic_overlaps'] ); ?></strong> &middot;
                Shared media hashes: <strong><?php echo count( $r['stock_reuse'] ); ?></strong>
              </p>
              <?php foreach ( $r['design_clones'] as $dc ) : ?>
                <p style="margin:4px 0 0;color:#b45309;">Design clone: <?php echo esc_html( $dc['pair'] . ' (' . $dc['design_signature'] . ')' ); ?></p>
              <?php endforeach; ?>
              <?php foreach ( $r['topic_overlaps'] as $to ) : ?>
                <p style="margin:4px 0 0;color:#b45309;">Topic overlap: <?php echo esc_html( $to['pair'] . ' (' . round( (float) $to['similarity'] * 100 ) . '%)' ); ?></p>
              <?php endforeach; ?>
              <?php foreach ( $r['stock_reuse'] as $sr ) : ?>
                <p style="margin:4px 0 0;color:#b45309;">Shared image hashes: <?php echo esc_html( $sr['pair'] . ' (' . (int) $sr['shared_count'] . ' file(s))' ); ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Classify current installation mode and measure dependencies before any cleanup step.
     * NEVER deletes or suggests removing unrelated themes, MU files, shared tables, or uploads.
     *
     * @return array
     */
    public static function measure_dependencies() {
        $has_wizard = class_exists( 'UASK_Setup_Wizard' );
        $has_audit  = class_exists( 'UASK_Readiness_Audit' );
        $has_mu     = defined( 'WPMU_PLUGIN_DIR' ) && is_file( rtrim( WPMU_PLUGIN_DIR, '/\\' ) . '/uask-runtime.php' );
        $theme_slug = function_exists( 'get_template' ) ? (string) get_template() : '';
        $is_ap      = ( 'advantage-press' === $theme_slug );
        $seo_opt    = (array) get_option( 'uask_seo_settings', array() );
        $cf7_sc     = trim( (string) ( $seo_opt['cf7_shortcode'] ?? '' ) );
        $inbox_rows = 0;
        if ( class_exists( 'UASK_Cleanup_Review' ) ) {
            try {
                $inbox_rows = (int) UASK_Cleanup_Review::inbox_count();
            } catch ( Exception $e ) {
                $inbox_rows = -1;
            }
        }
        $pub_posts  = function_exists( 'wp_count_posts' ) ? (int) ( wp_count_posts( 'post' )->publish ?? 0 ) : 0;

        if ( ! $is_ap && '' !== $theme_slug ) {
            $mode = 'independent-theme';
        } elseif ( $has_wizard ) {
            $mode = 'full-tools';
        } elseif ( $has_audit ) {
            $mode = 'stage1-lean';
        } elseif ( $has_mu ) {
            $mode = 'mu-runtime';
        } else {
            $mode = 'lean-production';
        }

        $blockers = array();
        if ( $inbox_rows < 0 ) {
            $blockers[] = 'Could not verify Contact Inbox row count; inspect database before Stage 3 removal.';
        } elseif ( $inbox_rows > 0 ) {
            $blockers[] = "Contact Inbox stores {$inbox_rows} message(s); export or keep Stage 2 before Stage 3 removal.";
        }
        if ( ! empty( $seo_opt['enable_auto_ads'] ) || ! empty( $seo_opt['adsense_pub_id'] ) ) {
            $blockers[] = 'AdSense verification/ads.txt depends on retained MU runtime or theme fallback after Stage 3.';
        }
        if ( '' === $cf7_sc && ! $has_mu && ! $has_wizard ) {
            $blockers[] = 'No Contact Form 7 shortcode configured; verify public contact route before uninstalling plugin.';
        }

        return array(
            'mode'                => $mode,
            'has_wizard'          => $has_wizard,
            'has_audit'           => $has_audit,
            'has_mu_runtime'      => $has_mu,
            'active_theme'        => $theme_slug,
            'uses_advantage_theme'=> $is_ap,
            'cf7_configured'      => '' !== $cf7_sc,
            'inbox_rows'          => $inbox_rows,
            'published_posts'     => $pub_posts,
            'safe_to_stay_lean'   => true,
            'removal_blockers'    => $blockers,
            'offline_operator_ok' => true,
            'modes_summary'       => array(
                'full-tools'        => 'All wizard, AI writer, audit, and maintenance modules active.',
                'stage1-lean'       => 'Setup Wizard & Blueprints removed; Audit, AI tools, Inbox, and runtime active.',
                'lean-production'   => 'Runtime SEO, sitemap, 301 redirects, ads.txt, and built-in Contact Inbox retained.',
                'mu-runtime'        => 'Single-file uask-runtime.php active inside mu-plugins/; full plugin removed.',
                'independent-theme' => 'External theme or standalone fallback handles layout; unrelated assets never touched.',
            ),
        );
    }

    /**
     * Build a strictly sanitized, credential-free site signature for optional local comparison.
     * NEVER includes API keys, emails, passwords, private drafts, or editorial notes.
     *
     * @param array $args Keys: domain, niche, language, design, titles, media_hashes.
     * @return array
     */
    public static function build_site_signature( $args = array() ) {
        $args    = is_array( $args ) ? $args : array();
        $domain  = strtolower( trim( (string) ( $args['domain'] ?? '' ) ) );
        $niche   = sanitize_key( (string) ( $args['niche'] ?? 'general' ) );
        $lang    = sanitize_key( (string) ( $args['language'] ?? 'en' ) );
        $design  = is_array( $args['design'] ?? null ) ? $args['design'] : array();
        $ds_keys = array(
            'design_skin'      => (string) ( $design['design_skin'] ?? 'clean-editorial' ),
            'home_layout'      => (string) ( $design['home_layout'] ?? 'magazine' ),
            'article_layout'   => (string) ( $design['article_layout'] ?? 'standard' ),
            'header_style'     => (string) ( $design['header_style'] ?? 'newsfy-topbar' ),
            'footer_style'     => (string) ( $design['footer_style'] ?? 'kicker-dark' ),
            'palette'          => (string) ( $design['palette'] ?? 'ocean-editorial' ),
            'font_preset'      => (string) ( $design['font_preset'] ?? 'modern-sans' ),
            'reading_width'    => (string) ( $design['reading_width'] ?? 'standard' ),
        );
        $stop = array( 'the', 'and', 'for', 'with', 'how', 'what', 'why', 'when', 'where', 'best', 'guide', 'your', 'from', 'that', 'this' );
        $topic_tokens = array();
        foreach ( (array) ( $args['titles'] ?? array() ) as $title ) {
            $lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $title, 'UTF-8' ) : strtolower( (string) $title );
            preg_match_all( '/[\p{L}\p{N}]{3,}/u', $lower, $m );
            foreach ( ( $m[0] ?? array() ) as $tok ) {
                if ( ! in_array( $tok, $stop, true ) ) {
                    $topic_tokens[ $tok ] = true;
                }
            }
        }
        $media = array();
        foreach ( (array) ( $args['media_hashes'] ?? array() ) as $mh ) {
            $clean = strtolower( trim( (string) $mh ) );
            if ( preg_match( '/^[a-f0-9]{12,64}$/', $clean ) ) {
                $media[ $clean ] = true;
            }
        }
        ksort( $topic_tokens );
        ksort( $media );

        $tok_keys   = array_keys( $topic_tokens );
        $media_keys = array_keys( $media );
        $tok_cap    = 500;
        $media_cap  = 500;
        $sampled    = ( count( $tok_keys ) > $tok_cap || count( $media_keys ) > $media_cap );

        return array(
            'schema_version'   => 2,
            'site_id'          => substr( hash( 'sha256', $domain ), 0, 12 ),
            'domain_label'     => '' !== $domain ? $domain : 'unknown-site',
            'niche'            => $niche,
            'language'         => $lang,
            'design'           => $ds_keys,
            'design_signature' => substr( hash( 'sha256', wp_json_encode( $ds_keys ) ), 0, 16 ),
            'topic_tokens'     => array_slice( $tok_keys, 0, $tok_cap ),
            'media_hashes'     => array_slice( $media_keys, 0, $media_cap ),
            'sampled'          => $sampled,
            'coverage_mode'    => $sampled ? 'sampled' : 'complete',
        );
    }

    /**
     * Compare sanitized local site signatures offline using bounded cross-batch pairing.
     * Supports 100–150+ sites without truncating at 50; deduplicates duplicate site_ids
     * to prevent self-comparison; explicitly discloses complete vs sampled coverage.
     *
     * @param array $signatures List of outputs from build_site_signature().
     * @param int   $batch_size Bounded batch size for cross-batch comparison.
     * @return array
     */
    public static function compare_local_signatures( $signatures, $batch_size = 25 ) {
        $seen               = array();
        $list               = array();
        $duplicates_skipped = 0;
        $any_sampled        = false;
        foreach ( (array) $signatures as $sig ) {
            if ( ! is_array( $sig ) ) {
                continue;
            }
            $dom = strtolower( trim( (string) ( $sig['domain_label'] ?? '' ) ) );
            $sid = (string) ( $sig['site_id'] ?? ( '' !== $dom ? substr( hash( 'sha256', $dom ), 0, 12 ) : '' ) );
            if ( '' !== $sid && isset( $seen[ $sid ] ) ) {
                ++$duplicates_skipped;
                continue;
            }
            if ( '' !== $sid ) {
                $seen[ $sid ] = true;
            }
            if ( ! empty( $sig['sampled'] ) || 'sampled' === ( $sig['coverage_mode'] ?? '' ) ) {
                $any_sampled = true;
            }
            $list[] = $sig;
        }

        $bs            = max( 5, min( 100, (int) $batch_size ) );
        $chunks        = array_chunk( $list, $bs );
        $chunk_count   = count( $chunks );
        $design_clones = array();
        $topic_overlaps = array();
        $stock_reuse   = array();
        $pairs_checked = 0;

        $compare_pair = static function ( $a, $b, $ia, $ib ) use ( &$design_clones, &$topic_overlaps, &$stock_reuse, &$pairs_checked ) {
            ++$pairs_checked;
            $pair = ( $a['domain_label'] ?? $ia ) . ' <-> ' . ( $b['domain_label'] ?? $ib );
            if ( ! empty( $a['design_signature'] ) && $a['design_signature'] === ( $b['design_signature'] ?? '' ) ) {
                $design_clones[] = array( 'pair' => $pair, 'design_signature' => $a['design_signature'] );
            }
            $ta = (array) ( $a['topic_tokens'] ?? array() );
            $tb = (array) ( $b['topic_tokens'] ?? array() );
            if ( ! empty( $ta ) && ! empty( $tb ) ) {
                $inter = count( array_intersect( $ta, $tb ) );
                $union = count( array_unique( array_merge( $ta, $tb ) ) );
                $sim   = $union > 0 ? ( $inter / $union ) : 0.0;
                if ( $sim >= 0.5 ) {
                    $topic_overlaps[] = array( 'pair' => $pair, 'similarity' => round( $sim, 2 ) );
                }
            }
            $ma = (array) ( $a['media_hashes'] ?? array() );
            $mb = (array) ( $b['media_hashes'] ?? array() );
            $shared_media = array_values( array_intersect( $ma, $mb ) );
            if ( ! empty( $shared_media ) ) {
                $stock_reuse[] = array( 'pair' => $pair, 'shared_count' => count( $shared_media ) );
            }
        };

        for ( $bi = 0; $bi < $chunk_count; $bi++ ) {
            $ca = $chunks[ $bi ];
            $na = count( $ca );
            // Intra-batch unique pairs.
            for ( $i = 0; $i < $na; $i++ ) {
                for ( $j = $i + 1; $j < $na; $j++ ) {
                    $compare_pair( $ca[ $i ], $ca[ $j ], $bi * $bs + $i, $bi * $bs + $j );
                }
            }
            // Cross-batch unique pairs.
            for ( $bj = $bi + 1; $bj < $chunk_count; $bj++ ) {
                $cb = $chunks[ $bj ];
                $nb = count( $cb );
                for ( $i = 0; $i < $na; $i++ ) {
                    for ( $j = 0; $j < $nb; $j++ ) {
                        $compare_pair( $ca[ $i ], $cb[ $j ], $bi * $bs + $i, $bj * $bs + $j );
                    }
                }
            }
        }

        return array(
            'sites_compared'      => count( $list ),
            'duplicates_skipped'  => $duplicates_skipped,
            'pairs_checked'       => $pairs_checked,
            'batches'             => $chunk_count,
            'batch_size'          => $bs,
            'coverage_mode'       => $any_sampled ? 'sampled' : 'complete',
            'design_clones'       => $design_clones,
            'topic_overlaps'      => $topic_overlaps,
            'stock_reuse'         => $stock_reuse,
            'offline_operator_ok' => true,
        );
    }
}
