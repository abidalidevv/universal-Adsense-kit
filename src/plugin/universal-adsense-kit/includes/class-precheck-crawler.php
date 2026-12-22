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
        if ( ! $force ) {
            $cached = get_transient( 'uask_bot_parity_probe' );
            if ( is_array( $cached ) && isset( $cached['bot_results'] ) ) {
                return $cached;
            }
        }

        $home_url  = home_url( '/' );
        $latest    = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
        $post_url  = ! empty( $latest[0] ) ? get_permalink( (int) $latest[0] ) : '';
        $endpoints = array_filter( array(
            'home'    => $home_url,
            'post'    => $post_url,
            'robots'  => home_url( '/robots.txt' ),
            'sitemap' => function_exists( 'wp_sitemaps_get_server' ) && wp_sitemaps_get_server()->sitemaps_enabled() ? get_sitemap_url( 'index' ) : '',
        ) );

        $bots = array(
            'Desktop-Ref'          => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0 Safari/537.36',
            'Mediapartners-Google' => 'Mediapartners-Google/2.1',
            'Google-InspectionTool'=> 'Mozilla/5.0 (compatible; Google-InspectionTool/1.0; +http://www.google.com/bot.html)',
            'Googlebot-Smartphone' => 'Mozilla/5.0 (Linux; Android 10; Pixel 5) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'AdsBot-Google'        => 'AdsBot-Google (+http://www.google.com/adsbot.html)',
            'AdsBot-Google-Mobile' => 'Mozilla/5.0 (Linux; Android 10; Pixel 5) AppleWebKit/537.36 Mobile Safari/537.36 (compatible; AdsBot-Google-Mobile; +http://www.google.com/mobile/adsbot.html)',
        );

        $loopback_blocked = false;
        $bot_failures     = array();
        $cloaking_warns   = array();
        $slow_warns       = array();
        $headers_summary  = array();
        $bot_summary      = array();
        $bot_results      = array();
        $incomplete       = false;
        $max_request_ms   = 0;
        $ref_words        = 0;
        $ref_title        = '';
        $net_start        = microtime( true );

        foreach ( $bots as $label => $ua ) {
            if ( ( microtime( true ) - $net_start ) > 6.0 ) {
                $incomplete = true;
                break;
            }
            $t0   = microtime( true );
            $resp = wp_remote_get( $home_url, array( 'timeout' => 2, 'limit_response_size' => 1048576, 'redirection' => 2, 'user-agent' => $ua ) );
            $ms   = (int) round( ( microtime( true ) - $t0 ) * 1000 );

            if ( is_wp_error( $resp ) ) {
                $incomplete = $loopback_blocked = true;
                break;
            }
            $code = (int) wp_remote_retrieve_response_code( $resp );
            $hdrs = wp_remote_retrieve_headers( $resp );
            $body = (string) wp_remote_retrieve_body( $resp );
            $cf_m = is_object( $hdrs ) || is_array( $hdrs ) ? (string) ( $hdrs['cf-mitigated'] ?? '' ) : '';

            $max_request_ms = max( $ms, $max_request_ms );
            $bot_results[ $label ] = ( 200 === $code && '' !== trim( $body ) && false === stripos( $cf_m, 'challenge' ) && false === stripos( $body, 'cf-challenge' ) );
            if ( ! $bot_results[ $label ] ) {
                $bot_failures[] = "{$label}: HTTP {$code}";
                continue;
            }
            $bot_summary[] = "{$label} 200 ({$ms}ms)";
            if ( $ms > 1200 ) {
                $slow_warns[] = "{$label} request took {$ms}ms (>1200ms)";
            } elseif ( $ms > 600 ) {
                $slow_warns[] = "{$label} slow request {$ms}ms (>600ms)";
            }

            $title = '';
            if ( preg_match( '/<title[^>]*>(.*?)<\/title>/is', $body, $tm ) ) {
                $title = strtolower( trim( wp_strip_all_tags( $tm[1] ) ) );
            }
            $plain = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $body ) ) );
            $words = '' !== $plain ? count( explode( ' ', $plain ) ) : 0;

            if ( 'Desktop-Ref' === $label ) {
                $ref_words = $words;
                $ref_title = $title;
                $headers_summary = array(
                    'encoding' => (string) ( $hdrs['content-encoding'] ?? 'none' ),
                    'nosniff'  => (string) ( $hdrs['x-content-type-options'] ?? '' ),
                    'cache'    => (string) ( $hdrs['cf-cache-status'] ?? ( $hdrs['x-litespeed-cache'] ?? 'none' ) ),
                    'perm_pol' => (string) ( $hdrs['permissions-policy'] ?? '' ),
                    'ref_pol'  => (string) ( $hdrs['referrer-policy'] ?? '' ),
                );
            } else {
                if ( '' !== $ref_title && '' !== $title && $title !== $ref_title ) {
                    $cloaking_warns[] = "{$label} title mismatch vs desktop";
                } elseif ( $ref_words > 80 && $words < (int) floor( $ref_words * 0.55 ) ) {
                    $cloaking_warns[] = "{$label} returned stripped content ({$words}w vs {$ref_words}w)";
                }
            }
        }

        // Check secondary endpoints with Googlebot-Smartphone cleanly.
        $ep_failures = array();
        if ( ! $loopback_blocked ) {
            foreach ( $endpoints as $ekey => $eurl ) {
                if ( 'home' === $ekey ) {
                    continue;
                }
                if ( ( microtime( true ) - $net_start ) > 6.0 ) {
                    $incomplete = true;
                    break;
                }
                $er = wp_remote_get( $eurl, array( 'timeout' => 2, 'limit_response_size' => 1048576, 'redirection' => 1, 'user-agent' => $bots['Googlebot-Smartphone'] ) );
                if ( ! is_wp_error( $er ) ) {
                    $ec = (int) wp_remote_retrieve_response_code( $er );
                    if ( 200 !== $ec ) {
                        $ep_failures[] = "/{$ekey} HTTP {$ec}";
                    }
                } else {
                    $incomplete = true;
                }
            }
        }

        // Check ads.txt format & Site Kit account cross-match (TODO-801).
        $seo        = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::get_settings() : array();
        $uask_pub   = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::normalize_pub_id( $seo['adsense_pub_id'] ?? '' ) : '';
        $sk_opt     = get_option( 'googlesitekit_adsense_settings', array() );
        $sk_pub     = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::normalize_pub_id( (string) ( $sk_opt['accountID'] ?? '' ) ) : '';
        $id_conflict = ( '' !== $uask_pub && '' !== $sk_pub && $uask_pub !== $sk_pub );

        $ads_line_ok = true;
        $ads_detail  = ( '' !== $uask_pub ) ? 'Pub ID valid (virtual /ads.txt active)' : 'No Pub ID set yet (check the verification method in AdSense)';
        $ads_path    = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::resolve_ads_txt_path() : ABSPATH . 'ads.txt';
        if ( class_exists( 'UASK_AdSense_SEO' ) && is_file( $ads_path ) ) {
            $raw_ads     = (string) @file_get_contents( $ads_path );
            $ads_line_ok = UASK_AdSense_SEO::has_google_seller_record( $raw_ads, $uask_pub ?: $sk_pub );
            $ads_detail  = $ads_line_ok ? 'Physical ads.txt contains the expected Google seller record.' : 'Review the physical ads.txt DIRECT record and publisher ID.';
        }

        $ok = empty( $bot_failures ) && empty( $ep_failures ) && empty( $cloaking_warns ) && ! $id_conflict && $ads_line_ok;

        $res = array(
            'ok'               => $ok,
            'incomplete'       => $incomplete,
            'bot_results'      => $bot_results,
            'max_request_ms'   => $max_request_ms,
            'loopback_blocked' => $loopback_blocked,
            'bot_summary'      => $bot_summary,
            'bot_failures'     => $bot_failures,
            'ep_failures'      => $ep_failures,
            'cloaking_warns'   => $cloaking_warns,
            'slow_warns'       => $slow_warns,
            'headers'          => $headers_summary,
            'id_conflict'      => $id_conflict,
            'uask_pub'         => $uask_pub,
            'sk_pub'           => $sk_pub,
            'ads_detail'       => $ads_detail,
        );
        set_transient( 'uask_bot_parity_probe', $res, 180 );
        return $res;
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
        if ( ! $force_rebuild ) {
            $cached = get_transient( 'uask_inbound_link_lookup' );
            if ( is_array( $cached ) ) {
                return $cached;
            }
        }
        $lookup = array();
        global $wpdb;
        if ( isset( $wpdb->posts ) ) {
            $chunk_sz = 50;
            for ( $db_off = 0; $db_off < 1000; $db_off += $chunk_sz ) {
                $bodies = (array) $wpdb->get_col(
                    $wpdb->prepare(
                        "SELECT post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') ORDER BY ID ASC LIMIT %d OFFSET %d",
                        $chunk_sz,
                        $db_off
                    )
                );
                if ( empty( $bodies ) ) {
                    break;
                }
                foreach ( $bodies as $body ) {
                    if ( preg_match_all( '/\bhref\s*=\s*["\']([^"\'#?\s]+)["\']/i', (string) $body, $hm ) ) {
                        foreach ( $hm[1] as $href ) {
                            $target = wp_parse_url( $href, PHP_URL_HOST );
                            if ( $target && 0 !== strcasecmp( $target, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
                                continue;
                            }
                            $path = '/' . trim( (string) wp_parse_url( $href, PHP_URL_PATH ), '/' );
                            if ( '/' !== $path ) {
                                $lookup[ strtolower( $path ) ] = true;
                                $base = strtolower( basename( $path ) );
                                if ( '' !== $base ) {
                                    $lookup[ $base ] = true;
                                }
                            }
                        }
                    }
                }
                if ( count( $bodies ) < $chunk_sz ) {
                    break;
                }
            }
        }
        set_transient( 'uask_inbound_link_lookup', $lookup, 180 );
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
        wp_send_json_success( self::crawl_post_batch( $offset, $limit ) );
    }

    /**
     * Execute one 20-post DOM inspection batch.
     *
     * @param int $offset Query offset.
     * @param int $limit  Batch size (default 20).
     * @return array
     */
    public static function crawl_post_batch( $offset = 0, $limit = 20 ) {
        $site_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        $is_ssl    = is_ssl() || 0 === strpos( home_url(), 'https://' );

        $q = new WP_Query( array(
            'post_type'              => array( 'post', 'page' ),
            'post_status'            => 'publish',
            'posts_per_page'         => $limit,
            'offset'                 => $offset,
            'orderby'                => 'ID',
            'order'                  => 'ASC',
            'no_found_rows'          => false,
            'update_post_term_cache' => false,
        ) );

        $total  = (int) $q->found_posts;
        $posts  = is_array( $q->posts ) ? $q->posts : array();
        $issues = array();

        // Build or reuse compact slug/path link map instead of loading megabytes of post_content per batch.
        $in_links = array();
        if ( 'post' === ( $posts[0]->post_type ?? 'post' ) || $total > 3 ) {
            $in_links = self::get_inbound_link_lookup( 0 === (int) $offset );
        }

        foreach ( $posts as $p ) {
            $html   = (string) $p->post_content;
            $title  = (string) $p->post_title;
            $p_type = (string) $p->post_type;
            $p_warns = array();

            if ( 'post' === $p_type && ! empty( $in_links ) ) {
                $slug   = strtolower( (string) $p->post_name );
                $path   = '/' . trim( (string) wp_parse_url( (string) get_permalink( $p->ID ), PHP_URL_PATH ), '/' );
                $has_in = ( '' !== $slug && isset( $in_links[ $slug ] ) ) || ( '/' !== $path && isset( $in_links[ strtolower( $path ) ] ) );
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
                    $dom->loadHTML( '<?xml encoding="utf-8" ?><body>' . $html . '</body>' );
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
                        if ( '' === $alt ) {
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
            'done'        => ( $next_offset >= $total || empty( $posts ) ),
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
        $p_details = array();
        if ( empty( $parity['loopback_blocked'] ) && ! empty( $parity['bot_summary'] ) ) {
            $p_details[] = implode( ', ', array_slice( $parity['bot_summary'], 0, 4 ) );
        }
        if ( ! empty( $parity['bot_failures'] ) ) {
            $p_details[] = 'Bot blocks: ' . implode( ', ', $parity['bot_failures'] );
        }
        if ( ! empty( $parity['ep_failures'] ) ) {
            $p_details[] = 'Endpoint errors: ' . implode( ', ', $parity['ep_failures'] );
        }
        if ( ! empty( $parity['cloaking_warns'] ) ) {
            $p_details[] = 'Parity warns: ' . implode( ', ', $parity['cloaking_warns'] );
        }
        if ( ! empty( $parity['slow_warns'] ) ) {
            $p_details[] = implode( ', ', array_slice( $parity['slow_warns'], 0, 2 ) );
        }
        if ( ! empty( $parity['id_conflict'] ) ) {
            $p_details[] = "CONFLICT: UASK pub ({$parity['uask_pub']}) != Site Kit pub ({$parity['sk_pub']})!";
        }
        $p_details[] = $parity['ads_detail'];
        $rows[] = array(
            'group'   => 'Technical & Crawl',
            'bucket'  => '2. Site Down / Unavailable',
            'title'   => 'Simulated crawler requests and ads.txt cross-check',
            'passed'  => ! empty( $parity['ok'] ),
            'status'  => empty( $parity['ok'] ) ? 'fix' : ( ! empty( $parity['incomplete'] ) ? 'advisory' : 'pass' ),
            'detail'  => ( ! empty( $parity['incomplete'] ) ? 'Incomplete local probe. Check public responses and server logs. ' : '' ) . implode( ' | ', $p_details ),
            'fix_url' => admin_url( 'admin.php?page=uask-settings' ),
        );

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
            'group'   => 'AdSense & Compliance',
            'bucket'  => '5. Account / Technical Conflicts',
            'title'   => 'No Rival Ad-Network, Push-Spam or Traffic Plugins',
            'passed'  => empty( $conflicts ),
            'detail'  => empty( $conflicts ) ? 'No Ezoic, Monetag, popunder, aggressive push, or traffic-exchange plugins active.' : 'Deactivate conflicting network/push plugins before AdSense review: ' . implode( ', ', $conflicts ),
            'fix_url' => admin_url( 'plugins.php' ),
        );

        // 3. Server Runtime, PHP Version, Effective Memory & Domain TLD (TODO-105 + TODO-902).
        $php_ok    = version_compare( PHP_VERSION, '8.0.0', '>=' );
        $parse_mb  = function ( $val ) {
            $val = trim( (string) $val );
            if ( '-1' === $val ) {
                return -1;
            }
            $num = (int) preg_replace( '/\D/', '', $val );
            return ( false !== stripos( $val, 'G' ) ) ? ( $num * 1024 ) : $num;
        };
        $wp_mem_raw  = defined( 'WP_MEMORY_LIMIT' ) ? (string) WP_MEMORY_LIMIT : '';
        $php_mem_raw = (string) ini_get( 'memory_limit' );
        $wp_mem_mb   = '' !== $wp_mem_raw ? $parse_mb( $wp_mem_raw ) : 0;
        $php_mem_mb  = '' !== $php_mem_raw ? $parse_mb( $php_mem_raw ) : 0;
        $eff_mem_mb  = ( -1 === $php_mem_mb || -1 === $wp_mem_mb ) ? -1 : max( $wp_mem_mb, $php_mem_mb );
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
            'group'   => 'Technical & Crawl',
            'bucket'  => '5. Account / Technical Conflicts',
            'title'   => 'Server environment and local audit history',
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

        // 4-6 Network Probes (cached together in 300s transient with 2s timeouts to eliminate sync Audit bottlenecks).
        $ext_net = get_transient( 'uask_ext_net_probe' );
        $up_dir  = function_exists( 'wp_upload_dir' ) ? wp_upload_dir() : array();
        if ( ! is_array( $ext_net ) ) {
            $ext_net = array(
                'utm_code'      => 0,
                'up_hit'        => false,
                'up_warn'       => false,
                'feed_code'     => 200,
                'feed_xml'      => true,
                'feed_hit'      => false,
                'llms_conflict' => '',
            );
            if ( empty( $parity['loopback_blocked'] ) ) {
                $ext_t0 = microtime( true );
                $u_resp = wp_remote_get( add_query_arg( array( 'utm_source' => 'test', 'fbclid' => 'test123' ), home_url( '/' ) ), array( 'timeout' => 2, 'limit_response_size' => 1048576, 'redirection' => 2 ) );
                if ( ! is_wp_error( $u_resp ) ) {
                    $ext_net['utm_code'] = (int) wp_remote_retrieve_response_code( $u_resp );
                }
                if ( ! empty( $up_dir['baseurl'] ) && ( microtime( true ) - $ext_t0 ) < 4.0 ) {
                    $up_resp = wp_remote_get( trailingslashit( $up_dir['baseurl'] ), array( 'timeout' => 2, 'limit_response_size' => 1048576, 'redirection' => 2 ) );
                    $ext_net['up_hit'] = ! is_wp_error( $up_resp ) && in_array( (int) wp_remote_retrieve_response_code( $up_resp ), array( 200, 401, 403, 404 ), true );
                    if ( ! is_wp_error( $up_resp ) && 200 === (int) wp_remote_retrieve_response_code( $up_resp ) && false !== stripos( (string) wp_remote_retrieve_body( $up_resp ), 'Index of /' ) ) {
                        $ext_net['up_warn'] = true;
                    }
                }
                if ( ( microtime( true ) - $ext_t0 ) < 4.0 ) {
                    $fr = wp_remote_get( home_url( '/feed/' ), array( 'timeout' => 2, 'limit_response_size' => 1048576, 'redirection' => 2 ) );
                    if ( ! is_wp_error( $fr ) ) {
                        $ext_net['feed_hit']  = true;
                        $ext_net['feed_code'] = (int) wp_remote_retrieve_response_code( $fr );
                        $fb = (string) wp_remote_retrieve_body( $fr );
                        $ext_net['feed_xml']  = ( false !== stripos( $fb, '<rss' ) || false !== stripos( $fb, '<feed' ) );
                    }
                }
                $seo_cfg = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::get_settings() : array();
                if ( ! empty( $seo_cfg['enable_llms_txt'] ) && ( microtime( true ) - $ext_t0 ) < 4.0 ) {
                    $lr = wp_remote_get( home_url( '/llms.txt' ), array( 'timeout' => 2, 'limit_response_size' => 1048576, 'redirection' => 2 ) );
                    if ( ! is_wp_error( $lr ) ) {
                        $lc = (int) wp_remote_retrieve_response_code( $lr );
                        $lb = (string) wp_remote_retrieve_body( $lr );
                        if ( 200 !== $lc ) {
                            $ext_net['llms_conflict'] = "/llms.txt returned HTTP {$lc} instead of 200 OK.";
                        } elseif ( false !== stripos( $lb, 'Hostinger Tools' ) || ( false !== stripos( $lb, 'Hello world!' ) && false === strpos( $lb, '## Key Pages' ) ) ) {
                            $ext_net['llms_conflict'] = 'External plugin/file (e.g. Hostinger Tools) is overwriting /llms.txt — disable its llms.txt toggle or remove static file.';
                        }
                    }
                }
            }
            set_transient( 'uask_ext_net_probe', $ext_net, 300 );
        }

        // 4. Privacy Sandbox / Referrer Headers & Attribution Query Probe.
        $hdrs      = $parity['headers'] ?? array();
        $perm_pol  = strtolower( (string) ( $hdrs['perm_pol'] ?? '' ) );
        $ref_pol   = strtolower( (string) ( $hdrs['ref_pol'] ?? '' ) );
        $hdr_warn  = array();
        if ( false !== strpos( $perm_pol, 'browsing-topics=()' ) ) {
            $hdr_warn[] = 'Permissions-Policy blocks browsing-topics=() (Privacy Sandbox impact)';
        }
        if ( 'no-referrer' === trim( $ref_pol ) ) {
            $hdr_warn[] = 'Referrer-Policy: no-referrer strips attribution (use strict-origin-when-cross-origin)';
        }
        $utm_code = (int) ( $ext_net['utm_code'] ?? 0 );
        $utm_ok   = 200 === $utm_code;
        if ( ! $utm_ok ) {
            $hdr_warn[] = $utm_code ? 'Attribution URL returned HTTP ' . $utm_code : 'Attribution URL unverified. Test a URL with query parameters.';
        }
        $rows[] = array(
            'group'   => 'AdSense & Compliance',
            'bucket'  => '5. Account / Technical Conflicts',
            'title'   => 'Privacy Sandbox Headers & Attribution (?utm/?fbclid) Parity',
            'status'  => empty( $hdr_warn ) && $utm_ok ? 'pass' : 'advisory',
            'passed'  => true,
            'detail'  => empty( $hdr_warn ) ? 'No Privacy Sandbox / Referrer-Policy blocks; UTM/fbclid URLs return HTTP 200 OK.' : implode( ' | ', $hdr_warn ),
        );

        // DNS checks apply to the configured mailbox, which can be outside the site domain.
        $email   = get_option( 'ap_public_contact_email', '' ) ?: ( UASK_AdSense_SEO::get_settings()['public_contact_email'] ?? '' );
        $domain  = is_email( $email ) ? substr( strrchr( $email, '@' ), 1 ) : '';
        $has_mx  = $domain && function_exists( 'checkdnsrr' ) && @checkdnsrr( $domain, 'MX' );
        $up_warn = ! empty( $ext_net['up_warn'] );
        $rows[] = array(
            'group'   => 'Technical & Crawl',
            'bucket'  => '5. Account / Technical Conflicts',
            'title'   => 'Domain MX Email Deliverability & Uploads Directory Shield',
            'passed'  => ! $up_warn,
            'status'  => $up_warn ? 'fix' : ( $has_mx && ! empty( $ext_net['up_hit'] ) ? 'pass' : 'advisory' ),
            'detail'  => ( $has_mx ? "MX record found for {$domain}. Test delivery." : 'Mailbox MX unverified. Test delivery.' )
                . ' | ' . ( $up_warn ? 'Uploads directory listing visible.' : ( ! empty( $ext_net['up_hit'] ) ? 'No listing detected.' : 'Uploads listing unverified.' ) ),
            'fix_url' => admin_url( 'admin.php?page=uask-settings' ),
        );

        // 6. RSS /feed/ XML Validity & Full-Text Check.
        $full_rss = ( 0 === (int) get_option( 'rss_use_excerpt', 0 ) );
        $feed_msg = $full_rss ? 'Full text feed enabled (rss_use_excerpt=0).' : 'Summary RSS enabled by choice.';
        $feed_ok  = $full_rss;
        if ( ! empty( $ext_net['feed_hit'] ) ) {
            $fc = (int) ( $ext_net['feed_code'] ?? 200 );
            if ( 200 !== $fc || empty( $ext_net['feed_xml'] ) ) {
                $feed_ok  = false;
                $feed_msg = "RSS /feed/ returned HTTP {$fc} or malformed XML.";
            } else {
                $feed_msg .= ' /feed/ HTTP 200 XML verified.';
            }
        }
        $rows[] = array(
            'group'   => 'Technical & Crawl',
            'bucket'  => '2. Site Down / Unavailable',
            'title'   => 'RSS Feed XML Validity & Full-Text Syndication',
            'passed'  => true,
            'status'  => $feed_ok && ! empty( $ext_net['feed_hit'] ) ? 'pass' : 'advisory',
            'detail'  => $feed_msg . ( empty( $ext_net['feed_hit'] ) ? ' Feed URL unverified.' : '' ),
            'fix_url' => admin_url( 'options-reading.php' ),
        );

        // 6b. Live /llms.txt Override / Hostinger Tools Conflict Check.
        $llms_conf = (string) ( $ext_net['llms_conflict'] ?? '' );
        if ( '' !== $llms_conf ) {
            $rows[] = array(
                'group'   => 'Technical & Crawl',
                'bucket'  => '5. Account / Technical Conflicts',
                'title'   => 'Live /llms.txt Override Conflict Detected',
                'passed'  => true,
                'status'  => 'advisory',
                'detail'  => $llms_conf,
                'fix_url' => admin_url( 'admin.php?page=uask-settings' ),
            );
        }

        // 7. Site Language vs <html lang> / og:locale Integrity (PRO-05).
        $cur_lang  = class_exists( 'UASK_Languages' ) ? UASK_Languages::current_lang() : 'en';
        $all_l     = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $exp_bcp47 = $all_l[ $cur_lang ]['bcp47'] ?? 'en-US';
        $wp_lang   = str_replace( '_', '-', (string) get_bloginfo( 'language' ) );
        $lang_ok   = ( 'en' === $cur_lang ) || false !== stripos( $wp_lang, substr( $exp_bcp47, 0, 2 ) );
        $rows[]    = array(
            'group'   => 'Trust & E-E-A-T',
            'bucket'  => '4. Policy Violations',
            'title'   => 'Site Language & HTML lang/og:locale Alignment',
            'passed'  => $lang_ok,
            'detail'  => $lang_ok
                ? "Selected UASK language ({$cur_lang} / {$exp_bcp47}) aligns cleanly with output attributes."
                : "Configured UASK language is {$exp_bcp47}, while WordPress get_bloginfo('language') reports {$wp_lang} — align under Setup Wizard / Settings > General.",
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
            <button type="button" class="button" id="uask-refresh-bot-parity">Re-Probe Google Bots &amp; Headers</button>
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
              var allIssues = [];
              crawlBtn.disabled = true;
              resEl.innerHTML = '';
              function step(offset){
                statusEl.textContent = 'Scanning published posts & pages (offset ' + offset + ')...';
                var fd = new FormData();
                fd.append('action', 'uask_crawl_chunk');
                fd.append('nonce', nonce);
                fd.append('offset', String(offset));
                fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
                  .then(function(r){ return r.json(); })
                  .then(function(j){
                    if (!j || !j.success || !j.data) { statusEl.textContent = 'Crawler error.'; crawlBtn.disabled = false; return; }
                    var d = j.data;
                    allIssues = allIssues.concat(d.issues || []);
                    if (!d.done) {
                      step(d.next_offset);
                    } else {
                      crawlBtn.disabled = false;
                      statusEl.textContent = 'Scan complete: checked ' + d.total + ' published items — flagged ' + allIssues.length + ' item(s).';
                      if (allIssues.length === 0) {
                        resEl.innerHTML = '<p style="color:#15803d;font-weight:600;">Clean sweep: zero broken anchors, mixed http:// assets, staging leaks, hidden CSS text, or CLS/iframe issues found.</p>';
                      } else {
                        var table = document.createElement('table');
                        table.className = 'widefat striped';
                        table.innerHTML = '<thead><tr><th>Post / Page</th><th>Findings</th></tr></thead>';
                        var tbody = table.createTBody();
                        allIssues.slice(0, 40).forEach(function(it){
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
                        if (allIssues.length > 40) statusEl.textContent += ' Showing the first 40 flagged items.';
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
              statusEl.textContent = 'Probing homepage & endpoints as Google bots...';
              var fd = new FormData();
              fd.append('action', 'uask_refresh_bot_parity');
              fd.append('nonce', nonce);
              fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(j){
                  if (!j || !j.success) throw new Error();
                  window.location.reload();
                }).catch(function(){ botBtn.disabled = false; statusEl.textContent = 'Probe failed. Try again or reload to renew the session.'; });
            });
          }
        })();
        </script>
        <?php
    }
}
