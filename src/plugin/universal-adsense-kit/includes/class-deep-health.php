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
        $state = (array) get_option( self::STATE_OPT, array() );
        $report = (array) get_option( self::REPORT_OPT, array() );
        if ( ! empty( $state['running'] ) ) {
            $report = array();
        } elseif ( $report && UASK_Audit_Evidence::stale( $state ) ) {
            $report = array( 'grade' => 'STALE · run DeepScan again' );
        } elseif ( $report && 'done' === ( $state['phase'] ?? '' ) ) {
            // Re-grade current settings and expiring owner checks without sending new requests.
            $report = self::report( $state, false );
        }
        // Never serialize the queued requests or editorial inventory to the progress poll.
        $public = array_intersect_key( $state, array_flip( array( 'job','running','phase','progress','offset','cursor','total_items','updated_at','started_at','status_text','logs','error' ) ) );
        return array( 'state' => $public, 'report' => $report );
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
        $old = get_option( self::STATE_OPT, array() );
        if ( ! empty( $old['running'] ) && ! UASK_Audit_Evidence::stale( $old ) ) {
            self::schedule_bg_tick();
            return self::get_snapshot()['state'];
        }
        $state = UASK_Audit_Evidence::begin();
        self::store( $state );
        delete_option( self::REPORT_OPT );
        self::schedule_bg_tick();
        return self::get_snapshot()['state'];
    }

    /**
     * Schedule non-blocking background WP-Cron tick so scan finishes even if tab closes.
     *
     * @param int $delay Seconds delay.
     */
    private static function schedule_bg_tick( $delay = 2 ) {
        // Schedule even with DISABLE_WP_CRON: an external wp-cron.php runner can still claim it.
        $next = wp_next_scheduled( self::CRON_HOOK );
        if ( $next && $next < time() - 60 ) {
            wp_unschedule_event( $next, self::CRON_HOOK );
            $next = false;
        }
        if ( ! $next ) {
            wp_schedule_single_event( time() + max( 1, (int) $delay ), self::CRON_HOOK );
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
        if ( empty( $state['running'] ) ) {
            return self::get_snapshot()['state'];
        }
        try {
            UASK_Audit_Evidence::advance( $state );
            self::append_log( $state, $state['status_text'] );
            self::store( $state );
            if ( $state['running'] ) {
                self::schedule_bg_tick();
            } else {
                self::report( $state );
                wp_clear_scheduled_hook( self::CRON_HOOK );
            }
        } catch ( Throwable $e ) {
            $state['running'] = false;
            $state['phase'] = 'error';
            $state['error'] = $e instanceof RuntimeException ? $e->getMessage() : 'Scan interrupted. Check server limits and restart.';
            $state['status_text'] = $state['error'];
            self::append_log( $state, $state['error'] );
            self::store( $state );
            delete_option( self::REPORT_OPT );
        }
        return self::get_snapshot()['state'];
    }

    private static function store( $state ) {
        if ( ! update_option( self::STATE_OPT, $state, false ) && get_option( self::STATE_OPT ) !== $state ) {
            throw new RuntimeException( 'Progress could not be saved. Check the database before resuming.' );
        }
    }

    private static function report( $state, $save = true ) {
        $audit = UASK_Readiness_Audit::run_audit();
        $groups = array();
        foreach ( $audit['checks'] as $row ) {
            $groups[ $row['group'] ][] = $row;
            if ( in_array( $row['status'], array( 'pass', 'na' ), true ) ) {
                continue;
            }
            self::push_issue( $state, 'critical' === $row['severity'] && 'fix' === $row['status'] ? 'CRITICAL' : ( 'fix' === $row['status'] ? 'HIGH' : 'MEDIUM' ),
                $row['group'], strtoupper( $row['status'] ) . ' · ' . $row['title'], $row['detail'], $row['fix_url'] ?? '' );
        }
        $pillars = array();
        foreach ( $groups as $name => $rows ) {
            $pillars[ $name ] = UASK_Audit_Evidence::grade( $rows )['score'];
        }
        $issues = array_values( $state['major_issues'] ?? array() );
        $order = array( 'CRITICAL' => 0, 'HIGH' => 1, 'MEDIUM' => 2 );
        usort( $issues, static function ( $a, $b ) use ( $order ) { return $order[ $a['severity'] ] <=> $order[ $b['severity'] ]; } );
        $r3      = isset( $audit['readiness_v3'] ) && is_array( $audit['readiness_v3'] ) ? $audit['readiness_v3'] : null;
        $eff_sc  = $r3 ? (int) $r3['score_capped'] : (int) $audit['score'];
        $eff_dec = $r3 && ! empty( $r3['decision'] ) ? (string) $r3['decision'] : (string) $audit['decision'];
        $blocked = $r3 ? ! $r3['ready_internal'] : (bool) ( $audit['critical'] || $audit['failed'] );
        $report  = array(
            'completed_at' => current_time( 'mysql' ), 'overall_score' => $eff_sc, 'raw_score' => (int) $audit['score'], 'grade' => $eff_dec,
            'pillars' => $pillars, 'major_issues' => $issues, 'logs' => $state['logs'], 'coverage' => $audit['coverage'],
            'blocked' => $blocked, 'decision' => $eff_dec,
            'complete' => $audit['coverage']['complete'] && ! $audit['pending'] && ! $audit['failed'] && ( ! $r3 || ! empty( $r3['ready_internal'] ) ), 'job' => $state['job'],
        );
        if ( ! $save ) {
            return $report;
        }
        if ( ! update_option( self::REPORT_OPT, $report, false ) && get_option( self::REPORT_OPT ) !== $report ) {
            throw new RuntimeException( 'Could not save the report. Recheck database limits.' );
        }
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
            wp_send_json_success( self::get_snapshot() );
        } elseif ( 'tick' === $sub ) {
            $state = self::execute_next_step();
            wp_send_json_success( self::get_snapshot() );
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
        $ring_c = null === $score ? '' : ( ! empty( $report['blocked'] ) ? 'uask-score-low' : ( 100 === $score ? 'uask-score-high' : 'uask-score-mid' ) );
        ?>
        <div class="wrap uask-wrap uask-health-page">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
              <h1 style="margin-bottom:4px;"><?php esc_html_e( 'Site Health & Overall Background DeepScan', 'universal-adsense-kit' ); ?></h1>
                    <p class="description">Check published content, public responses and simulated crawler access. Elapsed time and coverage are saved after each batch. <a href="<?php echo esc_url( admin_url( 'admin.php?page=uask-audit' ) ); ?>">Review URLs and export results</a></p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="button button-primary" id="uask-dh-start"><?php echo ! empty( $state['running'] ) ? 'Resume DeepScan' : 'Start DeepScan'; ?></button>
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
                        <span id="uask-dh-pct" class="uask-pill <?php echo ! empty( $report['complete'] ) ? 'uask-pill-ok' : 'uask-pill-warn'; ?>">
                            <?php echo esc_html( ! empty( $state['running'] ) ? $state['progress'] . '% RUNNING' : ( ! empty( $report['complete'] ) ? 'CHECKED' : 'INCOMPLETE' ) ); ?>
                </span>
              </div>
              <div class="uask-health-progress-track">
                <div class="uask-health-progress-fill" id="uask-dh-bar" style="width:<?php echo esc_attr( (string) ( ! empty( $state['running'] ) ? (int) ( $state['progress'] ?? 5 ) : ( null !== $score ? 100 : 0 ) ) ); ?>%;"></div>
              </div>
              <p id="uask-dh-status" class="description" style="margin-top:8px;">
                        <?php echo esc_html( $state['status_text'] ?? 'Start a scan to collect evidence.' ); ?>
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
            if (startBtn) { startBtn.disabled = false; startBtn.textContent = 'Resume DeepScan'; }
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
            if (startBtn) { startBtn.disabled = isRun; startBtn.textContent = isRun ? 'Scanning…' : 'Start DeepScan'; }

            var logs = isRun ? (st.logs || []) : (rp.logs || st.logs || []);
            if (logEl) {
              logEl.textContent = logs.length ? logs.join('\n') : 'Waiting for DeepScan run...';
              logEl.scrollTop = logEl.scrollHeight;
            }
            if (isRun) {
                    if (scoreEl) scoreEl.textContent = '…';
                    if (ringEl) ringEl.className = 'uask-score-ring';
                    if (pilEl) pilEl.textContent = '';
                    if (issEl) issEl.textContent = '';
              var p = Number(st.progress || 5);
              if (barEl) barEl.style.width = p + '%';
              if (pctEl) { pctEl.className = 'uask-pill uask-pill-warn'; pctEl.textContent = p + '% RUNNING'; }
              if (statEl) statEl.textContent = st.status_text || 'Scanning in background...';
              if (gradeEl) gradeEl.textContent = 'DeepScan in progress. Keep this tab open for browser scanning.';
            } else if (typeof rp.overall_score === 'number') {
              var sc = rp.overall_score;
              if (scoreEl) scoreEl.textContent = sc + '/100';
                    if (ringEl) ringEl.className = 'uask-score-ring ' + (rp.blocked ? 'uask-score-low' : (sc === 100 ? 'uask-score-high' : 'uask-score-mid'));
              if (gradeEl) gradeEl.textContent = rp.grade || 'Scan Complete';
              if (barEl) barEl.style.width = '100%';
                    if (pctEl) { pctEl.className = 'uask-pill ' + (rp.complete ? 'uask-pill-ok' : 'uask-pill-warn'); pctEl.textContent = rp.complete ? 'CHECKED' : 'INCOMPLETE'; }
                    if (statEl) statEl.textContent = (st.status_text || '') + ' · ' + (rp.completed_at || '');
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
                    var cls = it.severity === 'CRITICAL' ? 'uask-pill-bad' : 'uask-pill-warn';
                    var fixOk = it.fix_url && /^https?:\/\//i.test(String(it.fix_url));
                    th += '<tr><td><span class="uask-pill ' + cls + '">' + esc(it.severity) + '</span></td><td><strong>' + esc(it.area) + '</strong></td><td><strong>' + esc(it.title) + '</strong> &mdash; ' + esc(it.detail) + (fixOk ? ' <a href="' + esc(it.fix_url) + '" style="margin-left:8px;">Fix &rarr;</a>' : '') + '</td></tr>';
                  });
                  th += '</tbody></table>';
                  issEl.innerHTML = th;
                }
              }
            } else {
              if (scoreEl) scoreEl.innerHTML = '&mdash;';
              if (ringEl) ringEl.className = 'uask-score-ring';
              if (barEl) barEl.style.width = '0%';
                    if (pctEl) { pctEl.className = 'uask-pill uask-pill-warn'; pctEl.textContent = 'INCOMPLETE'; }
                    if (statEl) statEl.textContent = st.error || 'Start DeepScan to collect evidence.';
                    if (gradeEl) gradeEl.textContent = rp.grade || st.error || 'Not scanned yet';
                    if (pilEl) pilEl.textContent = '';
                    if (issEl) issEl.textContent = '';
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
