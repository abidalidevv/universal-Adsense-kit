<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin-only Background DeepScan & Overall Site Health Monitor.
 * Registered as the last submenu item; zero frontend load; removed cleanly in Stage 2 Lockdown.
 */
class UASK_Deep_Health {

    const STATE_OPT  = 'uask_deepscan_state';
    const REPORT_OPT = 'uask_deepscan_report';
    const CRON_HOOK  = 'uask_bg_deepscan_tick';

    /**
     * Wire submenu, AJAX handler, and background WP-Cron tick.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 99 );
        add_action( 'wp_ajax_uask_deep_health_action', array( __CLASS__, 'ajax_handle' ) );
        add_action( self::CRON_HOOK, array( __CLASS__, 'run_bg_tick' ) );
    }

    /**
     * Register as the last submenu under Universal Kit.
     */
    public static function register_submenu() {
        $top_slug = class_exists( 'UASK_Plugin' ) ? UASK_Plugin::get_parent_menu_slug() : 'universal-adsense-kit';

        add_submenu_page(
            $top_slug,
            __( 'DeepScan Health Monitor', 'universal-adsense-kit' ),
            __( 'DeepScan Health', 'universal-adsense-kit' ),
            'manage_options',
            'uask-deep-health',
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * Return current scan state + latest completed report.
     *
     * @return array
     */
    public static function get_snapshot() {
        $state  = get_option( self::STATE_OPT, array() );
        $report = get_option( self::REPORT_OPT, array() );
        return array(
            'state'  => is_array( $state ) ? $state : array(),
            'report' => is_array( $report ) ? $report : array(),
        );
    }

    /**
     * Start a fresh background DeepScan run.
     *
     * @return array
     */
    public static function start_scan() {
        $lease = UASK_AdSense_SEO::claim_lease( 'uask_scan_lease', 120 );
        if ( ! $lease ) {
            return self::get_snapshot()['state'];
        }
        try {
            return self::initialize_scan();
        } finally {
            UASK_AdSense_SEO::release_lease( 'uask_scan_lease', $lease );
        }
    }

    private static function initialize_scan() {
        $counts = wp_count_posts( 'post' );
        $pages  = wp_count_posts( 'page' );
        $total  = (int) ( $counts->publish ?? 0 ) + (int) ( $pages->publish ?? 0 );

        $state = array(
            'running'           => true,
            'phase'             => 'audit',
            'progress'          => 5,
            'status_text'       => 'Starting background DeepScan...',
            'started_at'        => current_time( 'mysql' ),
            'updated_at'        => time(),
            'total_items'       => max( 0, $total ),
            'offset'            => 0,
            'major_issues'      => array(),
            'audit_counts'      => array( 'pass' => 0, 'advisory' => 0, 'fix' => 0, 'score' => 100 ),
            'bot_summary'       => array( 'ok' => null, 'llms_conflict' => '', 'max_request_ms' => 0 ),
            'crawl_counts'      => array( 'scanned' => 0, 'broken_or_http' => 0, 'placeholders' => 0, 'thin' => 0, 'ai_high' => 0 ),
            'logs'              => array( '[' . current_time( 'H:i:s' ) . '] DeepScan initialized (' . $total . ' published post(s)/page(s) queued).' ),
        );

        update_option( self::STATE_OPT, $state, false );
        delete_transient( 'uask_deepscan_lock' );
        self::schedule_bg_tick( 2 );
        return $state;
    }

    /**
     * Schedule non-blocking background WP-Cron tick so scan finishes even if tab closes.
     *
     * @param int $delay Seconds delay.
     */
    private static function schedule_bg_tick( $delay = 2 ) {
        if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_schedule_single_event( time() + max( 1, (int) $delay ), self::CRON_HOOK );
            if ( ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) && function_exists( 'spawn_cron' ) ) {
                @spawn_cron();
            }
        }
    }

    /**
     * Append a timestamped log line safely capped to last 60 lines.
     */
    private static function append_log( &$state, $msg ) {
        if ( empty( $state['logs'] ) || ! is_array( $state['logs'] ) ) {
            $state['logs'] = array();
        }
        $state['logs'][] = '[' . current_time( 'H:i:s' ) . '] ' . sanitize_text_field( (string) $msg );
        if ( count( $state['logs'] ) > 60 ) {
            $state['logs'] = array_slice( $state['logs'], -60 );
        }
    }

    /**
     * Add a structured major issue entry cleanly deduplicated by key.
     */
    private static function push_issue( &$state, $severity, $area, $title, $detail, $fix_url = '' ) {
        $key = md5( $area . '|' . $title );
        if ( ! isset( $state['major_issues'] ) || ! is_array( $state['major_issues'] ) ) {
            $state['major_issues'] = array();
        }
        if ( ! isset( $state['major_issues'][ $key ] ) && count( $state['major_issues'] ) >= 45 ) {
            return;
        }
        $state['major_issues'][ $key ] = array(
            'severity' => $severity,
            'area'     => $area,
            'title'    => $title,
            'detail'   => $detail,
            'fix_url'  => $fix_url,
        );
    }

    /**
     * Advance background DeepScan by one bounded phase (network probes can take longer).
     *
     * @return array Updated state.
     */
    public static function execute_next_step() {
        // Serialize cron and browser ticks before reading the current offset.
        $lease = UASK_AdSense_SEO::claim_lease( 'uask_scan_lease', 120 );
        if ( ! $lease ) {
            return self::get_snapshot()['state'];
        }
        try {
            return self::advance_scan();
        } finally {
            UASK_AdSense_SEO::release_lease( 'uask_scan_lease', $lease );
        }
    }

    private static function advance_scan() {
        $state = get_option( self::STATE_OPT, array() );
        if ( ! is_array( $state ) || empty( $state['running'] ) ) {
            return is_array( $state ) ? $state : array();
        }

        $phase = (string) ( $state['phase'] ?? 'audit' );

        if ( 'audit' === $phase ) {
            $checks = class_exists( 'UASK_Readiness_Audit' ) ? ( UASK_Readiness_Audit::run_audit()['checks'] ?? array() ) : array();
            $pass   = 0;
            $adv    = 0;
            $fix    = 0;
            foreach ( $checks as $chk ) {
                $st = (string) ( $chk['status'] ?? ( ! empty( $chk['passed'] ) ? 'pass' : 'fix' ) );
                if ( 'pass' === $st ) {
                    $pass++;
                } elseif ( 'advisory' === $st ) {
                    $adv++;
                } else {
                    $fix++;
                    self::push_issue(
                        $state,
                        'CRITICAL',
                        'Policy & Technical Audit',
                        (string) ( $chk['title'] ?? 'Audit Fix Required' ),
                        (string) ( $chk['detail'] ?? '' ),
                        (string) ( $chk['fix_url'] ?? admin_url( 'admin.php?page=uask-audit' ) )
                    );
                }
            }
            $core_total            = max( 1, $pass + $fix );
            $audit_score           = (int) round( ( $pass / $core_total ) * 100 );
            $state['audit_counts'] = array( 'pass' => $pass, 'advisory' => $adv, 'fix' => $fix, 'score' => $audit_score );
            $state['phase']        = 'bots';
            $state['progress']     = 28;
            $state['status_text']  = 'Auditing Google Bot Parity, /ads.txt & /llms.txt...';
            self::append_log( $state, "Phase 1/4 Core Audit: {$pass} PASS, {$adv} ADVISORY, {$fix} FIX (Score {$audit_score}%)." );
        } elseif ( 'bots' === $phase ) {
            $parity = class_exists( 'UASK_Precheck_Crawler' ) ? UASK_Precheck_Crawler::probe_bot_parity_and_supply_chain( false ) : array();
            // Phase 1 has already run the extended checks. Reuse its cached probe.
            $net    = get_transient( 'uask_ext_net_probe' );
            $ms     = (int) ( $parity['max_request_ms'] ?? 0 );
            $bots   = $parity['bot_results'] ?? array();
            $mp_ok  = $bots['Mediapartners-Google'] ?? null;
            $llms_c = (string) ( $net['llms_conflict'] ?? '' );
            if ( null === $mp_ok ) {
                self::push_issue( $state, 'MEDIUM', 'Bot access', 'Homepage probe incomplete', 'Check the public URL and recent crawler logs manually.', admin_url( 'admin.php?page=uask-audit' ) );
            }
            if ( '' !== $llms_c ) {
                self::push_issue( $state, 'MEDIUM', 'LLM Discovery', 'Review optional /llms.txt', $llms_c, admin_url( 'admin.php?page=uask-settings' ) );
            }
            if ( $ms > 1500 ) {
                self::push_issue( $state, 'MEDIUM', 'Server Performance', "Slow homepage request ({$ms} ms)", 'Measure with PageSpeed Insights before changing the cache.', admin_url( 'admin.php?page=uask-settings' ) );
            }

            $state['bot_summary'] = array( 'ok' => $mp_ok, 'llms_conflict' => $llms_c, 'max_request_ms' => $ms );
            $state['phase']       = 'crawl';
            $state['progress']    = 46;
            $state['status_text'] = 'Running chunked deep content, media & AI footprint crawl...';
            self::append_log( $state, 'Phase 2/4 Mediapartners simulation ' . ( null === $mp_ok ? 'incomplete' : ( $mp_ok ? 'OK' : 'failed' ) ) . ( $ms ? ", longest homepage request {$ms} ms." : '.' ) . ( '' !== $llms_c ? ' Review /llms.txt.' : '' ) );
        } elseif ( 'crawl' === $phase ) {
            $offset = (int) ( $state['offset'] ?? 0 );
            $batch  = 15;
            $items  = get_posts( array(
                'post_type'              => array( 'post', 'page' ),
                'post_status'            => 'publish',
                'posts_per_page'         => $batch,
                'offset'                 => $offset,
                'orderby'                => 'ID',
                'order'                  => 'ASC',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ) );

            $batch_flags = 0;
            foreach ( $items as $p ) {
                $state['crawl_counts']['scanned']++;
                $html  = (string) $p->post_content;
                $plain = wp_strip_all_tags( str_replace( '>', '> ', $html ) );
                $words = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $plain );
                $edit  = admin_url( 'post.php?post=' . (int) $p->ID . '&action=edit' );

                if ( preg_match( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', $plain ) ) {
                    $state['crawl_counts']['placeholders']++;
                    $batch_flags++;
                    self::push_issue( $state, 'CRITICAL', 'Unresolved Draft Markers', 'Unresolved [VERIFY] / [ADD YOUR OWN]: ' . $p->post_title, 'Published item still contains verification placeholder text.', $edit );
                }
                if ( 'post' === $p->post_type && $words < 600 ) {
                    $state['crawl_counts']['thin']++;
                    $batch_flags++;
                    self::push_issue( $state, 'MEDIUM', 'Content review', 'Short article (' . $words . 'w) ' . $p->post_title, 'Check whether this page fully answers its question. Length alone cannot establish quality.', $edit );
                }
                if ( preg_match( '~<(?:img|audio|video|iframe|script|source)\b[^>]*\s(?:src|poster)\s*=\s*["\x27]http://~i', $html ) && is_ssl() ) {
                    $state['crawl_counts']['broken_or_http']++;
                    $batch_flags++;
                    self::push_issue( $state, 'MEDIUM', 'Mixed Content / Links', 'Insecure http:// Reference in ' . $p->post_title, 'Update http:// asset/link URLs to https:// cleanly.', $edit );
                }
                if ( 'post' === $p->post_type && $words >= 120 && preg_match_all( '/\b(delve into|in today\x27s fast-paced digital world|game-?changer|seamless experience)\b/i', $plain ) >= 2 ) {
                    $state['crawl_counts']['ai_high']++;
                    $batch_flags++;
                    self::push_issue( $state, 'MEDIUM', 'Editorial review', 'Repeated stock phrases in ' . $p->post_title, 'Replace boilerplate with a specific example. This signal cannot identify authorship.', $edit );
                }
            }

            $scanned = (int) $state['crawl_counts']['scanned'];
            $total   = max( 1, (int) ( $state['total_items'] ?? 1 ) );
            $state['offset'] = $offset + count( $items );

            if ( count( $items ) < $batch || $state['offset'] >= $total ) {
                $state['phase']       = 'finalize';
                $state['progress']    = 88;
                $state['status_text'] = 'Checking server environment, WebP & 404 logs, computing overall score...';
                self::append_log( $state, "Phase 3/4 Content Crawl complete: {$scanned} item(s) analyzed ({$batch_flags} new flag(s) in final batch)." );
            } else {
                $pct                  = 46 + (int) round( ( min( $total, $scanned ) / $total ) * 39 );
                $state['progress']    = min( 85, max( 47, $pct ) );
                $state['status_text'] = "Scanning published content ({$scanned} / {$total})...";
                self::append_log( $state, "Phase 3/4 Batch ({$scanned}/{$total}): flagged {$batch_flags} item(s)." );
            }
        } else {
            // Phase 4/4: Environment, WebP, 404 Monitor spikes & Final Weighted Score.
            $seo       = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::get_settings() : array();
            $has_webp  = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::has_webp_support() : false;
            $log_404   = get_option( 'uask_404_log', array() );
            $cnt_404   = is_array( $log_404 ) ? count( $log_404 ) : 0;
            $has_https = 'https' === wp_parse_url( (string) get_option( 'home', home_url() ), PHP_URL_SCHEME );

            if ( ! $has_https ) {
                self::push_issue( $state, 'CRITICAL', 'Security & HTTPS', 'HTTPS / SSL Not Active', 'Verify the public site URL and TLS certificate.', admin_url( 'options-general.php' ) );
            }
            if ( ! $has_webp ) {
                self::push_issue( $state, 'MEDIUM', 'Speed & Media', 'PHP GD/Imagick WebP Missing', 'Enable PHP GD webp or Imagick for automatic <=100KB WebP conversion.', admin_url( 'admin.php?page=uask-settings' ) );
            }
            if ( $cnt_404 >= 5 ) {
                self::push_issue( $state, 'MEDIUM', '404 Health', $cnt_404 . ' Unresolved 404 Path(s) Logged', 'Convert frequent 404 URLs into 1-click 301 redirects under SEO Settings.', admin_url( 'admin.php?page=uask-settings' ) );
            }

            $audit_score   = (int) ( $state['audit_counts']['score'] ?? 100 );
            $tech_score    = max( 20, ( false === ( $state['bot_summary']['ok'] ?? null ) ? 55 : 100 ) - ( (int) ( $state['bot_summary']['max_request_ms'] ?? 0 ) > 1500 ? 15 : 0 ) );
            $cc            = $state['crawl_counts'];
            $content_pen   = ( (int) $cc['placeholders'] * 15 ) + ( (int) $cc['thin'] * 6 ) + ( (int) $cc['broken_or_http'] * 4 );
            $content_score = max( 15, 100 - min( 85, $content_pen ) );
            $speed_score   = max( 30, 100 - ( $has_https ? 0 : 25 ) - ( $has_webp ? 0 : 10 ) - ( $cnt_404 >= 5 ? 10 : 0 ) - ( ! empty( $seo['trim_wp_bloat'] ) ? 0 : 8 ) );

            $overall = (int) round( ( $audit_score * 0.35 ) + ( $content_score * 0.30 ) + ( $tech_score * 0.20 ) + ( $speed_score * 0.15 ) );
            $overall = max( 0, min( 100, $overall ) );

            $grade = ( $overall >= 85 ) ? 'A — AdSense Ready' : ( ( $overall >= 70 ) ? 'B — Good (Minor Fixes)' : ( ( $overall >= 50 ) ? 'C — Needs Action' : 'D — Critical Blockers' ) );

            $issues = array_values( $state['major_issues'] ?? array() );
            $order  = array( 'CRITICAL' => 0, 'HIGH' => 1, 'MEDIUM' => 2 );
            usort( $issues, function ( $a, $b ) use ( $order ) {
                return ( $order[ $a['severity'] ] ?? 9 ) <=> ( $order[ $b['severity'] ] ?? 9 );
            } );

            self::append_log( $state, "Phase 4/4 Complete! Overall DeepScan Score: {$overall}/100 ({$grade}). Major issues: " . count( $issues ) . '.' );

            $report = array(
                'completed_at'  => current_time( 'mysql' ),
                'overall_score' => $overall,
                'grade'         => $grade,
                'pillars'       => array(
                    'Policy & Audit'  => $audit_score,
                    'Content & AI'    => $content_score,
                    'Bots & Tech SEO' => $tech_score,
                    'Speed & Server'  => $speed_score,
                ),
                'major_issues'  => array_slice( $issues, 0, 30 ),
                'logs'          => $state['logs'],
            );
            update_option( self::REPORT_OPT, $report, false );

            $state['running']     = false;
            $state['phase']       = 'done';
            $state['progress']    = 100;
            $state['status_text'] = 'DeepScan complete!';
            wp_clear_scheduled_hook( self::CRON_HOOK );
        }

        $state['updated_at'] = time();
        update_option( self::STATE_OPT, $state, false );

        if ( ! empty( $state['running'] ) ) {
            self::schedule_bg_tick( 2 );
        }
        return $state;
    }

    /**
     * Background WP-Cron callback so unfinished scans keep progressing without an open browser tab.
     */
    public static function run_bg_tick() {
        self::execute_next_step();
    }

    /**
     * AJAX endpoint for UI controls: start, tick, status, reset.
     */
    public static function ajax_handle() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_deep_health_nonce', 'nonce' );

        $sub = sanitize_key( wp_unslash( $_POST['sub_action'] ?? 'status' ) );
        if ( 'start' === $sub ) {
            $state = self::start_scan();
            wp_send_json_success( array( 'state' => $state, 'report' => get_option( self::REPORT_OPT, array() ) ) );
        } elseif ( 'tick' === $sub ) {
            $state = self::execute_next_step();
            wp_send_json_success( array( 'state' => $state, 'report' => get_option( self::REPORT_OPT, array() ) ) );
        } elseif ( 'reset' === $sub ) {
            $lease = UASK_AdSense_SEO::claim_lease( 'uask_scan_lease', 120 );
            if ( ! $lease ) {
                wp_send_json_error( array( 'message' => 'A scan step is finishing. Retry Clear shortly.' ), 409 );
            }
            try {
                delete_option( self::STATE_OPT );
                delete_option( self::REPORT_OPT );
                delete_transient( 'uask_deepscan_lock' );
                wp_clear_scheduled_hook( self::CRON_HOOK );
            } finally {
                UASK_AdSense_SEO::release_lease( 'uask_scan_lease', $lease );
            }
            wp_send_json_success( array( 'state' => array(), 'report' => array() ) );
        }

        // Status is read-only. The authenticated tick action advances the scan.
        wp_send_json_success( self::get_snapshot() );
    }

    /**
     * Render DeepScan Health Monitor screen.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $snap   = self::get_snapshot();
        $state  = $snap['state'];
        $report = $snap['report'];
        $nonce  = wp_create_nonce( 'uask_deep_health_nonce' );
        $score  = isset( $report['overall_score'] ) ? (int) $report['overall_score'] : null;
        $ring_c = ( null === $score ) ? '' : ( $score >= 85 ? 'uask-score-high' : ( $score >= 65 ? 'uask-score-mid' : 'uask-score-low' ) );
        ?>
        <div class="wrap uask-wrap uask-health-page">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
              <h1 style="margin-bottom:4px;"><?php esc_html_e( 'Site Health & Overall Background DeepScan', 'universal-adsense-kit' ); ?></h1>
              <p class="description" style="margin:0;"><?php esc_html_e( 'Runs multi-phase AdSense Policy, Bot Parity, Chunked Link/Thin/AI Footprint, and Speed Health analysis cleanly in background steps.', 'universal-adsense-kit' ); ?></p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button type="button" class="button button-primary" id="uask-dh-start">Start Background DeepScan</button>
              <button type="button" class="button button-secondary" id="uask-dh-reset">Clear Logs &amp; Score</button>
            </div>
          </div>
          <?php if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) : ?>
            <p class="notice notice-warning inline">Automatic WP-Cron is off. Keep this tab open for browser scanning, or configure a system cron. Reopening this page resumes an unfinished scan.</p>
          <?php endif; ?>
          <div class="uask-audit-hero">
            <div class="uask-score-ring <?php echo esc_attr( $ring_c ); ?>" id="uask-dh-ring">
              <strong id="uask-dh-score"><?php echo ( null !== $score ) ? esc_html( $score . '/100' ) : '&mdash;'; ?></strong>
              <span>DeepScan Score</span>
            </div>
            <div style="flex:1;min-width:260px;">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                <strong id="uask-dh-grade" style="font-size:17px;color:#0f172a;"><?php echo esc_html( $report['grade'] ?? 'Not scanned yet — click Start Background DeepScan' ); ?></strong>
                <span id="uask-dh-pct" class="uask-pill <?php echo ! empty( $state['running'] ) ? 'uask-pill-warn' : 'uask-pill-ok'; ?>">
                  <?php echo ! empty( $state['running'] ) ? esc_html( (int) ( $state['progress'] ?? 0 ) . '% RUNNING' ) : esc_html( ( null !== $score ) ? 'COMPLETE' : 'READY' ); ?>
                </span>
              </div>
              <div class="uask-health-progress-track">
                <div class="uask-health-progress-fill" id="uask-dh-bar" style="width:<?php echo esc_attr( (string) ( ! empty( $state['running'] ) ? (int) ( $state['progress'] ?? 5 ) : ( null !== $score ? 100 : 0 ) ) ); ?>%;"></div>
              </div>
              <p id="uask-dh-status" class="description" style="margin-top:8px;">
                <?php echo esc_html( ! empty( $state['running'] ) ? ( $state['status_text'] ?? 'Background scan running...' ) : ( ! empty( $report['completed_at'] ) ? 'Last DeepScan finished: ' . $report['completed_at'] . '.' : 'Scans Readiness Audit, Live Google Bots, /llms.txt conflicts, published articles (thin/AI/broken links) & server health.' ) ); ?>
              </p>
            </div>
          </div>

          <div class="uask-health-pillars" id="uask-dh-pillars">
            <?php
            $pillars = ( isset( $report['pillars'] ) && is_array( $report['pillars'] ) )
                ? $report['pillars']
                : array( 'Policy & Audit' => '--', 'Content & AI' => '--', 'Bots & Tech SEO' => '--', 'Speed & Server' => '--' );
            foreach ( $pillars as $p_lbl => $p_val ) :
                $val_disp = is_numeric( $p_val ) ? ( $p_val . '%' ) : (string) $p_val;
                ?>
              <div class="uask-health-pillar">
                <div class="uask-hp-lbl"><?php echo esc_html( $p_lbl ); ?></div>
                <div class="uask-hp-val"><?php echo esc_html( $val_disp ); ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="uask-card" style="margin-top:18px;border-left:4px solid #dc2626;">
            <h2><?php esc_html_e( 'Major Issues & Priority Fixes', 'universal-adsense-kit' ); ?></h2>
            <div id="uask-dh-issues">
              <?php
              $issues = ( isset( $report['major_issues'] ) && is_array( $report['major_issues'] ) ) ? $report['major_issues'] : array();
              if ( empty( $issues ) ) :
                  ?>
                <p class="description"><?php echo ( null !== $score ) ? esc_html__( 'No major blockers detected in the last DeepScan.', 'universal-adsense-kit' ) : esc_html__( 'Run a Background DeepScan above to uncover major blockers across the site.', 'universal-adsense-kit' ); ?></p>
              <?php else : ?>
                <table class="widefat striped">
                  <thead><tr><th style="width:96px;">Severity</th><th style="width:170px;">Category</th><th>Issue &amp; Recommended Action</th></tr></thead>
                  <tbody>
                    <?php foreach ( $issues as $it ) : ?>
                      <?php
                      $sev = (string) ( $it['severity'] ?? 'MEDIUM' );
                      $cls = ( 'CRITICAL' === $sev ) ? 'uask-pill-bad' : ( ( 'HIGH' === $sev ) ? 'uask-pill-warn' : 'uask-pill-ok' );
                      ?>
                      <tr>
                        <td><span class="uask-pill <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $sev ); ?></span></td>
                        <td><strong><?php echo esc_html( $it['area'] ?? '' ); ?></strong></td>
                        <td>
                          <strong><?php echo esc_html( $it['title'] ?? '' ); ?></strong> &mdash; <?php echo esc_html( $it['detail'] ?? '' ); ?>
                          <?php if ( ! empty( $it['fix_url'] ) ) : ?>
                            <a href="<?php echo esc_url( $it['fix_url'] ); ?>" style="margin-left:8px;">Fix &rarr;</a>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              <?php endif; ?>
            </div>
          </div>

          <div class="uask-card" style="margin-top:18px;">
            <h2><?php esc_html_e( 'Background DeepScan Logs', 'universal-adsense-kit' ); ?></h2>
            <?php
            $logs = ! empty( $state['running'] ) ? ( $state['logs'] ?? array() ) : ( $report['logs'] ?? ( $state['logs'] ?? array() ) );
            ?>
            <div class="uask-health-log-box" id="uask-dh-logs"><?php echo esc_html( ! empty( $logs ) ? implode( "\n", (array) $logs ) : 'Waiting for DeepScan run...' ); ?></div>
          </div>
        </div>

        <script>
        (function(){
          var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
          var nonce   = <?php echo wp_json_encode( $nonce ); ?>;
          var startBtn = document.getElementById('uask-dh-start');
          var resetBtn = document.getElementById('uask-dh-reset');
          var ringEl   = document.getElementById('uask-dh-ring');
          var scoreEl  = document.getElementById('uask-dh-score');
          var gradeEl  = document.getElementById('uask-dh-grade');
          var pctEl    = document.getElementById('uask-dh-pct');
          var barEl    = document.getElementById('uask-dh-bar');
          var statEl   = document.getElementById('uask-dh-status');
          var pilEl    = document.getElementById('uask-dh-pillars');
          var issEl    = document.getElementById('uask-dh-issues');
          var logEl    = document.getElementById('uask-dh-logs');
          var running  = <?php echo ! empty( $state['running'] ) ? 'true' : 'false'; ?>;
          var timer = null, retries = 0, generation = 0;
          function interrupted(message) {
            running = false;
            if (statEl) statEl.textContent = message;
            if (startBtn) startBtn.disabled = false;
          }

          function esc(s){
            return String(s == null ? '' : s).replace(/[&<>"']/g, function(m){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[m]; });
          }
          function post(sub){
            var fd = new FormData();
            fd.append('action', 'uask_deep_health_action');
            fd.append('nonce', nonce);
            fd.append('sub_action', sub);
            var ctrl = typeof AbortController === 'function' ? new AbortController() : null;
            var timeout = setTimeout(function(){ if (ctrl) ctrl.abort(); }, 60000);
            return fetch(ajaxUrl, {method:'POST',credentials:'same-origin',body:fd,signal:ctrl ? ctrl.signal : undefined})
              .then(function(r){ return r.json(); }).finally(function(){ clearTimeout(timeout); });
          }
          function render(data){
            var st = (data && data.state) || {};
            var rp = (data && data.report) || {};
            var isRun = !!st.running;
            running = isRun;
            if (startBtn) startBtn.disabled = isRun;

            var logs = isRun ? (st.logs || []) : (rp.logs || st.logs || []);
            if (logEl) {
              logEl.textContent = logs.length ? logs.join('\n') : 'Waiting for DeepScan run...';
              logEl.scrollTop = logEl.scrollHeight;
            }
            if (isRun) {
              var p = Number(st.progress || 5);
              if (barEl) barEl.style.width = p + '%';
              if (pctEl) { pctEl.className = 'uask-pill uask-pill-warn'; pctEl.textContent = p + '% RUNNING'; }
              if (statEl) statEl.textContent = st.status_text || 'Scanning in background...';
              if (gradeEl) gradeEl.textContent = 'DeepScan in progress. Keep this tab open for browser scanning.';
            } else if (typeof rp.overall_score === 'number') {
              var sc = rp.overall_score;
              if (scoreEl) scoreEl.textContent = sc + '/100';
              if (ringEl) ringEl.className = 'uask-score-ring ' + (sc >= 85 ? 'uask-score-high' : (sc >= 65 ? 'uask-score-mid' : 'uask-score-low'));
              if (gradeEl) gradeEl.textContent = rp.grade || 'Scan Complete';
              if (barEl) barEl.style.width = '100%';
              if (pctEl) { pctEl.className = 'uask-pill uask-pill-ok'; pctEl.textContent = 'COMPLETE'; }
              if (statEl) statEl.textContent = 'Last DeepScan finished: ' + (rp.completed_at || 'just now');
              if (pilEl && rp.pillars) {
                var ph = '';
                Object.keys(rp.pillars).forEach(function(k){
                  ph += '<div class="uask-health-pillar"><div class="uask-hp-lbl">' + esc(k) + '</div><div class="uask-hp-val">' + esc(rp.pillars[k]) + '%</div></div>';
                });
                pilEl.innerHTML = ph;
              }
              if (issEl) {
                var list = rp.major_issues || [];
                if (!list.length) {
                  issEl.innerHTML = '<p class="description">No major blockers detected in the last DeepScan.</p>';
                } else {
                  var th = '<table class="widefat striped"><thead><tr><th style="width:96px;">Severity</th><th style="width:170px;">Category</th><th>Issue &amp; Recommended Action</th></tr></thead><tbody>';
                  list.forEach(function(it){
                    var cls = it.severity === 'CRITICAL' ? 'uask-pill-bad' : (it.severity === 'HIGH' ? 'uask-pill-warn' : 'uask-pill-ok');
                    th += '<tr><td><span class="uask-pill ' + cls + '">' + esc(it.severity) + '</span></td><td><strong>' + esc(it.area) + '</strong></td><td><strong>' + esc(it.title) + '</strong> &mdash; ' + esc(it.detail) + (it.fix_url ? ' <a href="' + esc(it.fix_url) + '" style="margin-left:8px;">Fix &rarr;</a>' : '') + '</td></tr>';
                  });
                  th += '</tbody></table>';
                  issEl.innerHTML = th;
                }
              }
            } else {
              if (scoreEl) scoreEl.innerHTML = '&mdash;';
              if (ringEl) ringEl.className = 'uask-score-ring';
              if (barEl) barEl.style.width = '0%';
              if (pctEl) { pctEl.className = 'uask-pill uask-pill-ok'; pctEl.textContent = 'READY'; }
              if (gradeEl) gradeEl.textContent = 'Not scanned yet — click Start Background DeepScan';
            }
          }
          function stepLoop(){
            if (!running) return;
            var run = generation;
            post('tick').then(function(j){
              if (generation !== run) return;
              if (!j || !j.success || !j.data) throw new Error('Scan interrupted');
              retries = 0;
              render(j.data);
              if (running) timer = setTimeout(stepLoop, 850);
            }).catch(function(){
              if (generation !== run) return;
              if (++retries <= 3) timer = setTimeout(stepLoop, 2500 * retries);
              else interrupted('Scan interrupted. Reload to resume from the last saved step.');
            });
          }
          if (startBtn) {
            startBtn.addEventListener('click', function(){
              clearTimeout(timer);
              var run = ++generation;
              retries = 0;
              startBtn.disabled = true;
              post('start').then(function(j){
              if (run !== generation) return;
                if (j && j.success && j.data) {
                  render(j.data);
                  stepLoop();
                } else {
                  interrupted('Could not start. Reload and try again.');
                }
              }).catch(function(){ if (run === generation) interrupted('Could not start. Reload and try again.'); });
            });
          }
          if (resetBtn) {
            resetBtn.addEventListener('click', function(){
              clearTimeout(timer);
              var run = ++generation;
              running = false;
              post('reset').then(function(j){
                if (run !== generation) return;
                if (j && j.success) render(j.data);
                else interrupted('Clear failed. Reload to resume, or retry Clear shortly.');
              }).catch(function(){ if (run === generation) interrupted('Clear failed. Reload to resume.'); });
            });
          }
          if (running) {
            timer = setTimeout(stepLoop, 700);
          }
        })();
        </script>
        <?php
    }
}
