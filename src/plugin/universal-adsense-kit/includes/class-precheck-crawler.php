<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Isolated Stage 2 Pre-Approval Crawler & Technical Diagnostics Engine.
 * Removed cleanly by Stage 2 Cleanup so zero diagnostic overhead stays on live sites.
 */
class UASK_Precheck_Crawler {

    /**
     * Wire AJAX utilities strictly for Readiness Audit & Diagnostics.
     */
    public static function init() {
        add_action( 'wp_ajax_uask_crawl_chunk', array( __CLASS__, 'ajax_crawl_chunk' ) );
        add_action( 'wp_ajax_uask_sweep_bloat', array( __CLASS__, 'ajax_sweep_bloat' ) );
        add_action( 'wp_ajax_uask_refresh_bot_parity', array( __CLASS__, 'ajax_refresh_bot_parity' ) );
    }

    /**
     * TODO-101 + TODO-802 + TODO-801:
     * Multi-endpoint & multi-Google-bot parity probe, TTFB, redirect hops, cache/compression/security headers,
     * plus firewall diagnostics and ads.txt / Site Kit cross-verification.
     *
     * @param bool $force Force fresh network probe.
     * @return array
     */
    public static function probe_bot_parity_and_supply_chain( $force = false ) {
        if ( $force ) {
            UASK_Deep_Health::start_scan();
        }
        $s = UASK_Audit_Evidence::current();
        $bot_results = $bot_summary = $bot_failures = $ep_failures = $slow_warns = $cloaking_warns = array();
        $max_request_ms = 0;
        $loopback_blocked = false;
        $ads_detail = 'No Pub ID set yet or public response unverified.';
        foreach ( $s['results'] ?? array() as $r ) {
            $label = $r['agent'];
            $ms = $r['time_ms'] ?? 0;
            $max_request_ms = max( $max_request_ms, $ms );
            if ( 'seller' === $r['kind'] ) {
                $ads_detail = 'pass' === $r['status'] ? 'Seller response verified.' : $r['note'];
            }
            if ( 'home' === $r['kind'] ) {
                $bot_results[ $label ] = 'unknown' === $r['status'] ? null : 'pass' === $r['status'];
                $bot_summary[] = $label . ' HTTP ' . $r['code'] . ' ' . $ms . 'ms';
                if ( 'unknown' === $r['status'] ) { $loopback_blocked = true; }
                if ( 'fix' === $r['status'] ) { $bot_failures[] = $label . ': HTTP ' . $r['code']; }
                if ( $ms > 1500 ) { $slow_warns[] = $label . ' slow response'; }
            } elseif ( 'fix' === $r['status'] ) {
                $ep_failures[] = $r['url'] . ' HTTP ' . $r['code'];
            }
        }
        $incomplete = 'done' !== ( $s['phase'] ?? '' ) || ! empty( $s['limited'] ) || $loopback_blocked || in_array( 'unknown', array_column( $s['results'] ?? array(), 'status' ), true );
        $id_conflict = ! empty( $s['conflict'] );
        $ok = ! $incomplete && ! $id_conflict && ! $bot_failures && ! $ep_failures;
        $headers = $s['headers'] ?? array();
        return compact( 'ok', 'incomplete', 'bot_results', 'bot_summary', 'bot_failures', 'ep_failures', 'max_request_ms', 'loopback_blocked', 'slow_warns', 'cloaking_warns', 'headers', 'id_conflict', 'ads_detail' );
    }

    /**
     * AJAX: Refresh live bot parity cache on demand.
     */
    public static function ajax_refresh_bot_parity() {
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        delete_transient( 'uask_bot_parity_probe' );
        delete_transient( 'uask_ads_txt_probe' );
        delete_transient( 'uask_ext_net_probe' );
        delete_transient( 'uask_mp_probe' );
        wp_send_json_success( self::probe_bot_parity_and_supply_chain( true ) );
    }

    /**
     * Build compact inbound-link slug/path map in small DB chunks (avoids multi-MB heap spikes).
     *
     * @param bool $force_rebuild Rebuild lookup cache when starting batch 0.
     * @return array<string,bool>
     */
    public static function get_inbound_link_lookup( $force_rebuild = false ) {
        global $wpdb;
        $signature = UASK_Audit_Evidence::signature();
        $cached = get_transient( 'uask_inbound_link_lookup' );
        if ( ! $force_rebuild && $signature === ( $cached['signature'] ?? '' ) ) {
            return $cached['links'];
        }
        $lookup = array();
        $last = 0;
        $start = microtime( true );
        do {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT ID,post_content FROM {$wpdb->posts} WHERE ID > %d AND post_status='publish' AND post_password='' AND post_type IN ('post','page') ORDER BY ID LIMIT 40", $last
            ) );
            if ( $wpdb->last_error || microtime( true ) - $start > 6.0 ) {
                throw new RuntimeException( 'Inbound lookup incomplete. Use resumable DeepScan.' );
            }
            foreach ( $rows as $row ) {
                $last = (int) $row->ID;
                UASK_Audit_Evidence::links( $row->post_content, get_permalink( $last ), $lookup );
            }
        } while ( count( $rows ) === 40 );
        set_transient( 'uask_inbound_link_lookup', array( 'signature' => $signature, 'links' => $lookup ), 180 );
        return $lookup;
    }

    /**
     * TODO-102 + TODO-704 + PRO-03 + TODO-806p2 + TODO-103 + TODO-703:
     * Chunked 20-post deep content & DOM crawler safe against shared-hosting timeouts.
     */
    public static function ajax_crawl_chunk() {
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $offset = absint( $_POST['offset'] ?? 0 );
        $limit  = 20;
        $sig = UASK_Audit_Evidence::signature();
        if ( $offset && $sig !== ( $_POST['signature'] ?? '' ) ) {
            wp_send_json_error( array( 'message' => 'Content changed. Restart this crawl.' ), 409 );
        }
        try {
            $result = self::crawl_post_batch( $offset, $limit );
            if ( $sig !== UASK_Audit_Evidence::signature() ) {
                throw new RuntimeException( 'Inventory changed. Restart the crawl.' );
            }
            wp_send_json_success( $result + array( 'signature' => $sig ) );
        } catch ( RuntimeException $error ) {
            wp_send_json_error( array( 'message' => $error->getMessage() ), 409 );
        }
    }

    /**
     * Execute one 20-post DOM inspection batch.
     *
     * @param int $offset Query offset.
     * @param int $limit  Batch size (default 20).
     * @return array
     */
    public static function crawl_post_batch( $offset = 0, $limit = 20, $ids = null, $inbound = true ) {
        $site_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        $is_ssl    = is_ssl() || 0 === strpos( home_url(), 'https://' );

        $ids = null === $ids ? UASK_Audit_Evidence::ids() : $ids;
        $total = count( $ids );
        $slice = array_slice( $ids, max( 0, (int) $offset ), max( 1, min( 50, (int) $limit ) ) );
        $posts = array_map( 'get_post', $slice );
        $issues = array();
        $in_links = $inbound ? self::get_inbound_link_lookup( 0 === (int) $offset ) : array();
        foreach ( $posts as $p ) {
            if ( ! $p || 'publish' !== $p->post_status ) {
                throw new RuntimeException( 'Published inventory changed. Restart DeepScan.' );
            }
            if ( '' !== $p->post_password ) { continue; }
            $html   = (string) $p->post_content;
            $title  = (string) $p->post_title;
            $p_type = (string) $p->post_type;
            $p_warns = array();

            if ( 'post' === $p_type && $inbound ) {
                $has_in = isset( $in_links[ UASK_Audit_Probes::key( get_permalink( $p ) ) ] );
                if ( ! $has_in ) {
                    $p_warns[] = 'Orphan post (0 inbound internal links)';
                }
            }

            // DOM inspect anchors, images, iframes, and inline hidden CSS.
            if ( '' !== trim( $html ) ) {
                // PRO-03 Staging / Localhost URL leaks (excluding real localhost sites).
                $leak_rx = ( 'localhost' === $site_host || '127.0.0.1' === $site_host )
                    ? '/https?:\/\/(?:[a-z0-9.-]+\.(?:local|test)|dev\.[a-z0-9.-]+)\b|\/staging\//i'
                    : '/https?:\/\/(?:localhost|127\.0\.0\.1|[a-z0-9.-]+\.(?:local|test)|dev\.[a-z0-9.-]+)(?::\d+)?\b|\/staging\//i';
                if ( preg_match( $leak_rx, $html, $lm ) ) {
                    $p_warns[] = 'Staging/local URL leak (' . $lm[0] . ')';
                }

                // TODO-704 Hidden text manipulation patterns.
                if ( preg_match( '/style\s*=\s*["\'][^"\']*(?:display\s*:\s*none|visibility\s*:\s*hidden|opacity\s*:\s*0(?:\.0+)?\s*(?:;|$)|font-size\s*:\s*0(?:px|em|rem)?\b|text-indent\s*:\s*-\d{3,}px)/i', $html ) ) {
                    $p_warns[] = 'Inline hidden CSS text/element pattern (policy risk)';
                }

                // TODO-703 Unwrapped YouTube / Vimeo iframes.
                if ( preg_match_all( '/<iframe\b([^>]*)>/is', $html, $iframes, PREG_OFFSET_CAPTURE ) ) {
                    foreach ( $iframes[1] as $idx => $im ) {
                        $attrs = $im[0];
                        if ( preg_match( '/(?:youtube\.com|youtu\.be|vimeo\.com)/i', $attrs ) ) {
                            $before = substr( $html, max( 0, $iframes[0][ $idx ][1] - 120 ), 120 );
                            if ( false === stripos( $attrs, 'width=' ) || false === stripos( $attrs, 'height=' ) || ( false === stripos( $before, 'wp-block-embed' ) && false === stripos( $before, 'ap-video' ) && false === stripos( $attrs, 'aspect-ratio' ) ) ) {
                                $p_warns[] = 'Video iframe lacks responsive container or explicit width/height';
                                break;
                            }
                        }
                    }
                }

                if ( class_exists( 'DOMDocument' ) ) {
                    $prev_err = libxml_use_internal_errors( true );
                    $dom      = new DOMDocument();
                    @$dom->loadHTML( '<?xml encoding="utf-8" ?><body>' . $html . '</body>', LIBXML_NONET );
                    libxml_clear_errors();
                    libxml_use_internal_errors( $prev_err );

                    // Anchors: dead hrefs & affiliate rel="sponsored" check (TODO-102 + TODO-806p2).
                    $aff_untagged = 0;
                    foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
                        $href = trim( (string) $a->getAttribute( 'href' ) );
                        $rel  = strtolower( trim( (string) $a->getAttribute( 'rel' ) ) );
                        if ( '' === $href || '#' === $href || 0 === stripos( $href, 'javascript:' ) || false !== stripos( $href, 'example.com' ) ) {
                            $p_warns[] = 'Dead anchor (' . ( '' === $href ? 'empty href' : $href ) . ')';
                            break;
                        }
                        if ( preg_match( '/(?:amazon\.|amzn\.to|[?&](?:ref|tag)=|shareasale\.|cj\.com|impact\.com)/i', $href ) ) {
                            if ( false === strpos( $rel, 'sponsored' ) && false === strpos( $rel, 'nofollow' ) ) {
                                $aff_untagged++;
                            }
                        }
                    }
                    if ( $aff_untagged > 0 ) {
                        $p_warns[] = "{$aff_untagged} commercial/affiliate link(s) missing rel=\"sponsored\"";
                    }

                    // Images: alt, explicit width/height, stock hotlinks, camera filenames, http:// mixed content (TODO-103).
                    foreach ( $dom->getElementsByTagName( 'img' ) as $img ) {
                        $src = trim( (string) $img->getAttribute( 'src' ) );
                        $alt = trim( (string) $img->getAttribute( 'alt' ) );
                        $w   = trim( (string) $img->getAttribute( 'width' ) );
                        $h   = trim( (string) $img->getAttribute( 'height' ) );

                        if ( $is_ssl && 0 === stripos( $src, 'http://' ) ) {
                            $p_warns[] = 'Mixed http:// image source';
                            break;
                        }
                        if ( ! $img->hasAttribute( 'alt' ) ) {
                            $p_warns[] = 'Image missing alt attribute';
                            break;
                        }
                        if ( '' === $w || '' === $h ) {
                            $p_warns[] = 'Image missing width/height attributes (CLS risk)';
                            break;
                        }
                        if ( preg_match( '/(?:shutterstock|gettyimages|istockphoto|alamy|123rf|depositphotos)/i', $src ) ) {
                            $p_warns[] = 'Hotlinked third-party stock domain image';
                            break;
                        }
                        if ( preg_match( '/\/(?:IMG|DSC|Screenshot|PXL)_[A-Za-z0-9_-]+\./i', $src ) ) {
                            $p_warns[] = 'Generic unrenamed camera/screenshot filename (' . basename( $src ) . ')';
                            break;
                        }
                    }
                }
            }

            if ( ! empty( $p_warns ) ) {
                $issues[] = array(
                    'id'       => (int) $p->ID,
                    'title'    => $title,
                    'edit_url' => function_exists( 'get_edit_post_link' ) ? get_edit_post_link( $p->ID, 'raw' ) : '',
                    'warnings' => array_values( array_unique( $p_warns ) ),
                );
            }
        }

        $next_offset = $offset + count( $posts );
        return array(
            'processed'   => count( $posts ),
            'offset'      => $offset,
            'next_offset' => $next_offset,
            'total'       => $total,
            'ids' => $slice,
            'done' => $next_offset >= $total,
            'issues'      => $issues,
        );
    }

    /**
     * TODO-104 + TODO-105 + TODO-805 + TODO-709 + TODO-807 + TODO-901 + TODO-902 + TODO-302 XML:
     * Comprehensive hygiene, plugins, server specs, headers, MX, /uploads/, attribution params, and RSS XML check.
     *
     * @return array List of structured check rows.
     */
    public static function collect_extended_audit_checks() {
        $rows = array();
        $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

        // Set domain age anchor once cleanly (TODO-105).
        if ( ! get_option( 'uask_first_seen_ts', 0 ) ) {
            update_option( 'uask_first_seen_ts', time(), false );
        }

        // 1. Live Bot Parity & Cloudflare WAF Check (TODO-101 + TODO-802 + TODO-801).
        $parity    = self::probe_bot_parity_and_supply_chain();
        $s = UASK_Audit_Evidence::current();
        $hdrs = $parity['headers'];
        $cache = sanitize_text_field( $hdrs['cache'] ?? '' );
        $rows[] = UASK_Audit_Evidence::result( 'Cache and attribution headers', $cache ? 'pass' : 'advisory',
            'Cache signal ' . ( $cache ?: 'unverified' ) . '. Check a second signed-out request after purging the host cache. Referrer policy ' .
            ( $hdrs['ref_pol'] ?? 'unverified' ) . '. Permissions policy ' . ( $hdrs['perm_pol'] ?? 'unverified' ), 'review', '', 'Public site evidence', 'tech_cache_headers', 'technical_coverage' );
        $rows[] = UASK_Audit_Evidence::result( 'Simulated response times', $parity['incomplete'] ? 'unknown' : ( $parity['slow_warns'] ? 'advisory' : 'pass' ),
            'Longest request ' . $parity['max_request_ms'] . 'ms. Compare with field performance. This is not a Core Web Vitals measurement.', 'review', '', 'Public site evidence', 'tech_response_times', 'technical_coverage' );

        // 2. Rival Ad / Push / Traffic-Exchange Plugin Conflicts (TODO-104 + TODO-709).
        $active_plugins = (array) get_option( 'active_plugins', array() );
        $bad_patterns   = array( 'ezoic', 'monetag', 'propellerads', 'popads', 'adsterra', 'mgid', 'taboola', 'outbrain', 'onesignal', 'webpushr', 'gravitec', 'pushengage', 'hitleap', 'traffic-exchange', 'content-locker' );
        $conflicts      = array();
        foreach ( $active_plugins as $pl ) {
            foreach ( $bad_patterns as $pat ) {
                if ( false !== stripos( (string) $pl, $pat ) ) {
                    $conflicts[] = $pl;
                    break;
                }
            }
        }
        $rows[] = array(
            'group'         => 'AdSense & Compliance',
            'bucket'        => '5. Account / Technical Conflicts',
            'check_id'      => 'policy_rival_plugins',
            'report_bucket' => 'policy_access',
            'title'         => 'Third-party advertising and push plugin review',
            'passed'  => empty( $conflicts ),
            'detail'  => empty( $conflicts ) ? 'No Ezoic, Monetag, popunder, aggressive push, or traffic-exchange plugins active.' : 'Deactivate conflicting network/push plugins before AdSense review: ' . implode( ', ', $conflicts ),
            'fix_url' => admin_url( 'plugins.php' ),
        );

        // 3. Server Runtime, PHP Version, Effective Memory & Domain TLD (TODO-105 + TODO-902).
        $php_ok    = version_compare( PHP_VERSION, '8.0.0', '>=' );
        $parse_mb = static function ( $val ) {
            return '-1' === trim( $val ) ? -1 : wp_convert_hr_to_bytes( $val ) / 1048576;
        };
        $wp_mem_raw  = defined( 'WP_MEMORY_LIMIT' ) ? (string) WP_MEMORY_LIMIT : '';
        $php_mem_raw = (string) ini_get( 'memory_limit' );
        $wp_mem_mb   = '' !== $wp_mem_raw ? $parse_mb( $wp_mem_raw ) : 0;
        $php_mem_mb  = '' !== $php_mem_raw ? $parse_mb( $php_mem_raw ) : 0;
        $eff_mem_mb = $php_mem_mb; // The effective PHP limit wins over a requested WordPress memory setting.
        $mem_ok      = ( -1 === $eff_mem_mb || $eff_mem_mb >= 128 );
        $max_exec    = (int) ini_get( 'max_execution_time' );
        $age_days    = max( 0, (int) floor( ( time() - (int) get_option( 'uask_first_seen_ts', time() ) ) / 86400 ) );
        $srv_ok      = $php_ok && $mem_ok;
        $srv_warns   = array();
        if ( ! $php_ok ) {
            $srv_warns[] = 'Upgrade PHP to 8.0+';
        }
        if ( ! $mem_ok ) {
            $srv_warns[] = 'PHP memory below 128M (increase WP_MEMORY_LIMIT / PHP memory_limit to 256M)';
        }
        $rows[]   = array(
            'group'         => 'Technical & Crawl',
            'bucket'        => '5. Account / Technical Conflicts',
            'check_id'      => 'tech_server_runtime',
            'report_bucket' => 'technical_coverage',
            'title'         => 'Server environment and local audit history',
            'passed'  => $srv_ok,
            'detail'  => sprintf(
                'PHP %s | Memory WP %s / PHP %s | max_execution_time %ss | OPcache %s | Tracker Age %dd%s',
                PHP_VERSION,
                '' !== $wp_mem_raw ? $wp_mem_raw : 'default',
                '' !== $php_mem_raw ? $php_mem_raw : 'default',
                $max_exec ? (string) $max_exec : 'unlimited',
                function_exists( 'opcache_get_status' ) && @opcache_get_status( false ) ? 'Enabled' : 'Off or unavailable',
                $age_days,
                ! empty( $srv_warns ) ? ' | Action needed: ' . implode( '; ', $srv_warns ) : ''
            ),
        );

        // Only cheap local and saved signals here. DeepScan owns network calls.
        if ( isset( $s['mx'] ) ) {
            $rows[] = UASK_Audit_Evidence::result( 'Site email routing', $s['mx'] ? 'pass' : 'advisory',
                $s['mx'] ? 'MX record observed. Confirm real receipt.' : 'No usable MX record observed. Check DNS with your mail provider and test delivery.', 'review', '', 'Public site evidence', 'policy_email_mx', 'policy_access' );
        }
        $log_count = count( (array) get_option( 'uask_404_log', array() ) );
        $rows[] = UASK_Audit_Evidence::result( 'Recent 404 samples', $log_count ? 'advisory' : 'pass',
            $log_count . ' sampled paths stored. Review internal links separately from unrelated visitor requests.', 'review', '', 'Public site evidence', 'tech_404_samples', 'technical_coverage' );
        $rows[] = UASK_Audit_Evidence::result( 'WebP encoder support', UASK_Content_Ops::has_webp_support() ? 'pass' : 'advisory',
            'Check GD or Imagick before enabling optional WebP conversion.', 'review', '', 'Public site evidence', 'tech_webp_support', 'technical_coverage' );
        $upload = wp_get_upload_dir();
        $max = wp_max_upload_size();
        $writable = ! empty( $upload['basedir'] ) && wp_is_writable( $upload['basedir'] );
        $ok = $writable && $max >= 1048576 && (bool) ini_get( 'file_uploads' ) && class_exists( 'ZipArchive' );
        $rows[] = UASK_Audit_Evidence::result( 'PHP uploads and ZIP support', $ok ? 'pass' : 'advisory',
            'Upload limit ' . size_format( $max ) . '. Upload directory ' . ( $writable ? 'writable' : 'unverified' ) .
            '. Check file_uploads, post_max_size, upload_max_filesize and ZIP support in the hosting panel.', 'review', '', 'Public site evidence', 'tech_uploads_zip', 'technical_coverage' );
        $email = get_option( 'ap_public_contact_email', '' ) ?: ( class_exists( 'UASK_AdSense_SEO' ) ? ( UASK_AdSense_SEO::get_settings()['public_contact_email'] ?? '' ) : '' );
        $rows[] = UASK_Audit_Evidence::result( 'Public contact address', is_email( $email ) ? 'pass' : 'advisory',
            is_email( $email ) ? 'Address format valid. Check mailbox routing and receipt separately.' : 'Verify your preferred contact route. No admin address is assumed.', 'review', '', 'Public site evidence', 'policy_contact_email', 'policy_access' );
        $rows[] = UASK_Audit_Evidence::result( 'RSS preference', get_option( 'rss_use_excerpt' ) ? 'advisory' : 'pass',
            'Check the feed response separately from your choice of excerpt or full text.', 'review', '', 'Public site evidence', 'tech_rss_pref', 'technical_coverage' );
        // 7. Site Language vs <html lang> / og:locale Integrity (PRO-05).
        $cur_lang  = class_exists( 'UASK_Languages' ) ? UASK_Languages::current_lang() : 'en';
        $all_l     = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $exp_bcp47 = $all_l[ $cur_lang ]['bcp47'] ?? 'en-US';
        $wp_lang   = str_replace( '_', '-', (string) get_bloginfo( 'language' ) );
        $lang_ok   = ( 'en' === $cur_lang ) || false !== stripos( $wp_lang, substr( $exp_bcp47, 0, 2 ) );
        $rows[]    = array(
            'group'         => 'Trust & E-E-A-T',
            'bucket'        => '4. Policy Violations',
            'check_id'      => 'policy_locale_sync',
            'report_bucket' => 'policy_access',
            'title'         => 'Configured site language and WordPress locale',
            'passed' => $lang_ok,
            'status' => $lang_ok ? 'pass' : 'advisory',
            'detail' => "Configured language {$exp_bcp47}, WordPress locale {$wp_lang}. Check the public HTML separately.",
            'fix_url' => admin_url( 'options-general.php' ),
        );

        return $rows;
    }

    /**
     * AJAX (TODO-902): Sweep orphan post revisions & expired transients cleanly.
     */
    public static function ajax_sweep_bloat() {
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        global $wpdb;
        // Use WordPress deletion so metadata and object caches stay consistent.
        $ids = $wpdb->get_col(
            "SELECT r.ID FROM {$wpdb->posts} r LEFT JOIN {$wpdb->posts} p ON p.ID = r.post_parent
             WHERE r.post_type = 'revision' AND r.post_parent > 0 AND p.ID IS NULL
             ORDER BY r.ID ASC LIMIT 100"
        );
        $revs = 0;
        foreach ( (array) $ids as $id ) {
            $revision = wp_get_post_revision( $id );
            if ( $revision && ! get_post( $revision->post_parent ) && wp_delete_post_revision( $id ) ) {
                $revs++;
            }
        }
        delete_expired_transients();
        wp_send_json_success( array(
            'message' => sprintf( 'Removed %d orphan revisions and ran the WordPress expired transient cleanup.', $revs ),
        ) );
    }

    /**
     * Render interactive Crawler, Bot Parity & Diagnostics panel on the Audit screen.
     */
    public static function render_audit_tools_panel() {
        $host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $nonce  = wp_create_nonce( 'uask_wizard_ajax' );
        $ps_url = 'https://pagespeed.web.dev/analysis?url=' . rawurlencode( home_url( '/' ) );
        $sb_url = 'https://transparencyreport.google.com/safe-browsing/search?url=' . rawurlencode( home_url( '/' ) );
        ?>
        <div class="uask-card uask-audit-tools-card" style="margin-top:20px;border-left:4px solid #0284c7;">
          <h2><?php esc_html_e( 'Pre-Submission Deep Crawler, Bot Parity & Maintenance Tools', 'universal-adsense-kit' ); ?></h2>
          <p class="description">
            Canonical Root Domain for AdSense Sites tab: <code><?php echo esc_html( $host ); ?></code> &middot;
            <a href="<?php echo esc_url( $ps_url ); ?>" target="_blank" rel="noopener noreferrer">PageSpeed Insights</a> &middot;
            <a href="<?php echo esc_url( $sb_url ); ?>" target="_blank" rel="noopener noreferrer">Google Safe Browsing Check</a>
          </p>

          <div class="uask-tools-btn-row">
            <button type="button" class="button button-primary" id="uask-run-chunk-crawler">Run Full-Site Link, Media &amp; Hidden-CSS Crawler (20/batch)</button>
            <button type="button" class="button" id="uask-refresh-bot-parity">Start or resume public checks</button>
            <button type="button" class="button" id="uask-sweep-bloat-btn">Sweep Orphan Revisions &amp; Expired Transients</button>
          </div>
          <div id="uask-crawler-status" style="font-weight:600;margin:8px 0;"></div>
          <div id="uask-crawler-results"></div>

          <details class="uask-waf-details">
            <summary>How to verify crawler access safely</summary>
            <p>These requests simulate user agents from this server. Check public pages, robots.txt and verified crawler logs. Keep firewall protections in place. Any client can send a Google user-agent string.</p>
            <p class="description" style="margin-top:6px;">Reminder: Also verify your <code>sellers.json</code> transparency status is set to <strong>Transparent</strong> in AdSense &rarr; Account &rarr; Account Information.</p>
          </details>
        </div>

        <script>
        (function(){
          var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
          var nonce = <?php echo wp_json_encode( $nonce ); ?>;
          var statusEl = document.getElementById('uask-crawler-status');
          var resEl = document.getElementById('uask-crawler-results');

          var crawlBtn = document.getElementById('uask-run-chunk-crawler');
          if (crawlBtn) {
            crawlBtn.addEventListener('click', function(){
                var allIssues = [], signature = '';
              crawlBtn.disabled = true;
              resEl.innerHTML = '';
              function step(offset){
                statusEl.textContent = 'Scanning published posts & pages (offset ' + offset + ')...';
                var fd = new FormData();
                fd.append('action', 'uask_crawl_chunk');
                fd.append('nonce', nonce);
                    fd.append('offset', String(offset)); fd.append('signature', signature);
                fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
                  .then(function(r){ return r.json(); })
                  .then(function(j){
                    if (!j || !j.success || !j.data) { statusEl.textContent = j && j.data && j.data.message || 'Crawler error.'; crawlBtn.disabled = false; return; }
                    var d = j.data; signature = d.signature;
                    allIssues = allIssues.concat(d.issues || []);
                    if (!d.done) {
                      step(d.next_offset);
                    } else {
                      crawlBtn.disabled = false;
                      statusEl.textContent = 'Scan complete: checked ' + d.total + ' published items — flagged ' + allIssues.length + ' item(s).';
                      if (allIssues.length === 0) {
                        resEl.innerHTML = '<p style="color:#15803d;font-weight:600;">No local findings for anchor patterns, mixed HTTP assets, staging leaks, hidden CSS text, or CLS/iframe issues found.</p>';
                      } else {
                        var table = document.createElement('table');
                        table.className = 'widefat striped';
                        table.innerHTML = '<thead><tr><th>Post / Page</th><th>Findings</th></tr></thead>';
                        var tbody = table.createTBody();
                        allIssues.forEach(function(it){
                          var row = tbody.insertRow();
                          var cell = row.insertCell();
                          if (it.edit_url && /^https?:\/\//i.test(it.edit_url)) {
                            var link = document.createElement('a');
                            link.href = it.edit_url;
                            link.textContent = it.title;
                            cell.appendChild(link);
                          } else {
                            cell.textContent = it.title;
                          }
                          row.insertCell().textContent = (it.warnings || []).join(' · ');
                        });
                        resEl.appendChild(table);
                      }
                    }
                  }).catch(function(){ statusEl.textContent = 'Request failed.'; crawlBtn.disabled = false; });
              }
              step(0);
            });
          }

          var sweepBtn = document.getElementById('uask-sweep-bloat-btn');
          if (sweepBtn) {
            sweepBtn.addEventListener('click', function(){
              if (!window.confirm('Remove up to 100 revisions whose parent post is missing and clear expired transients?')) return;
              sweepBtn.disabled = true;
              var fd = new FormData();
              fd.append('action', 'uask_sweep_bloat');
              fd.append('nonce', nonce);
              fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(j){
                  sweepBtn.disabled = false;
                  statusEl.textContent = (j && j.data && j.data.message) ? j.data.message : 'Cleanup failed. Reload and retry.';
                }).catch(function(){ sweepBtn.disabled = false; statusEl.textContent = 'Cleanup response unavailable. Check before retrying.'; });
            });
          }

          var botBtn = document.getElementById('uask-refresh-bot-parity');
          if (botBtn) {
            botBtn.addEventListener('click', function(){
              botBtn.disabled = true;
                statusEl.textContent = 'Opening resumable public verification…';
              var fd = new FormData();
              fd.append('action', 'uask_refresh_bot_parity');
              fd.append('nonce', nonce);
              fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(j){
                  if (!j || !j.success) throw new Error();
                    window.location.href = <?php echo wp_json_encode( admin_url( 'admin.php?page=uask-deep-health' ) ); ?>;
                }).catch(function(){ botBtn.disabled = false; statusEl.textContent = 'Probe failed. Try again or reload to renew the session.'; });
            });
          }
        })();
        </script>
        <?php
    }
}
