<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Phase 9 (v3.0.0): Integrated 5-bucket AdSense readiness report, hard 100% cap
 * on missing/unknown/critical items, sanitized evidence export, and rejection recovery log.
 *
 * Stage 2 isolated (zero MU runtime footprint). Never predicts Google's final decision.
 */
class UASK_Readiness_Report {

    const REJECTION_OPT = 'uask_rejection_log';
    const STRATEGY_MIN_POSTS = 30;
    const STRATEGY_MIN_WORDS = 1400;

    /** Register admin-post handlers for sanitized evidence export and rejection log. */
    public static function init() {
        add_action( 'admin_post_uask_export_readiness_v3', array( __CLASS__, 'handle_export_evidence' ) );
        add_action( 'admin_post_uask_record_rejection', array( __CLASS__, 'handle_record_rejection' ) );
        add_action( 'admin_post_uask_resolve_rejection', array( __CLASS__, 'handle_resolve_rejection' ) );
    }

    public static function handle_export_evidence() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_export_readiness_v3' );
        $audit = class_exists( 'UASK_Readiness_Audit' ) ? UASK_Readiness_Audit::run_audit() : array();
        $data  = self::export_evidence( $audit );
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="uask-readiness-evidence.json"' );
        echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
        exit;
    }

    public static function handle_record_rejection() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_record_rejection' );
        $msg   = (string) wp_unslash( $_POST['rejection_message'] ?? '' );
        $notes = (string) wp_unslash( $_POST['rejection_notes'] ?? '' );
        self::record_rejection( $msg, array(), $notes );
        wp_safe_redirect( admin_url( 'admin.php?page=uask-audit' ) );
        exit;
    }

    public static function handle_resolve_rejection() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_resolve_rejection' );
        $id = sanitize_key( wp_unslash( $_POST['rejection_id'] ?? '' ) );
        self::resolve_rejection( $id );
        wp_safe_redirect( admin_url( 'admin.php?page=uask-audit' ) );
        exit;
    }

    /**
     * Evaluate owner editorial strategy using eligible published posts ONLY.
     * Excludes legal/trust pages, password-protected posts, drafts, and short/filler bodies.
     *
     * @param array $items List of ['type','status','protected','words'].
     * @return array
     */
    public static function evaluate_owner_strategy( $items ) {
        $eligible_posts = 0;
        $short_posts    = 0;
        $excluded_other = 0;
        foreach ( (array) $items as $it ) {
            if ( ! is_array( $it ) ) {
                continue;
            }
            $type   = (string) ( $it['type'] ?? 'post' );
            $status = (string) ( $it['status'] ?? 'publish' );
            $prot   = ! empty( $it['protected'] );
            $words  = max( 0, (int) ( $it['words'] ?? 0 ) );
            if ( 'post' !== $type || 'publish' !== $status || $prot ) {
                ++$excluded_other;
                continue;
            }
            if ( $words >= self::STRATEGY_MIN_WORDS ) {
                ++$eligible_posts;
            } else {
                ++$short_posts;
            }
        }
        return array(
            'eligible_posts'  => $eligible_posts,
            'short_posts'     => $short_posts,
            'excluded_other'  => $excluded_other,
            'target_posts'    => self::STRATEGY_MIN_POSTS,
            'target_words'    => self::STRATEGY_MIN_WORDS,
            'meets_strategy'  => $eligible_posts >= self::STRATEGY_MIN_POSTS,
        );
    }

    /**
     * Group audit results into 5 separate buckets and enforce the hard 100% cap:
     * Score can NEVER be 100 when coverage < 100%, critical > 0, or any required check is unknown/stale/fix.
     *
     * @param array $audit Audit array from UASK_Readiness_Audit::run_audit().
     * @return array
     */
    public static function build_summary( $audit ) {
        $checks   = (array) ( $audit['checks'] ?? array() );
        $coverage = (array) ( $audit['coverage'] ?? array() );
        $buckets  = array(
            'policy_access'        => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0 ),
            'content_contribution' => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0 ),
            'technical_coverage'   => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0 ),
            'owner_strategy'       => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0 ),
            'human_review'         => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0 ),
        );
        $blockers = array();
        $has_crit = false;
        $has_unk  = false;

        foreach ( $checks as $chk ) {
            if ( ! is_array( $chk ) ) {
                continue;
            }
            $grp    = (string) ( $chk['group'] ?? '' );
            $title  = (string) ( $chk['title'] ?? '' );
            $status = (string) ( $chk['status'] ?? ( ! empty( $chk['passed'] ) ? 'pass' : 'fix' ) );
            $sev    = (string) ( $chk['severity'] ?? 'review' );

            if ( false !== stripos( $grp, 'Manual' ) || false !== stripos( $title, 'Manual' ) ) {
                $b = 'human_review';
            } elseif ( false !== stripos( $title, 'Published Articles Depth' ) || false !== stripos( $grp, 'Strategy' ) ) {
                $b = 'owner_strategy';
            } elseif ( false !== stripos( $grp, 'Content Quality' ) || false !== stripos( $title, 'Original' ) ) {
                $b = 'content_contribution';
            } elseif ( false !== stripos( $grp, 'Crawl' ) || false !== stripos( $grp, 'SEO' ) || false !== stripos( $grp, 'Technical' ) ) {
                $b = 'technical_coverage';
            } else {
                $b = 'policy_access';
            }

            if ( 'pass' === $status ) {
                ++$buckets[ $b ]['pass'];
            } elseif ( 'advisory' === $status ) {
                ++$buckets[ $b ]['advisory'];
            } elseif ( 'unknown' === $status || 'stale' === $status ) {
                ++$buckets[ $b ]['unknown'];
                if ( 'review' === $sev || 'critical' === $sev ) {
                    $has_unk    = true;
                    $blockers[] = "[{$status}] {$title}";
                }
            } else {
                ++$buckets[ $b ]['fix'];
                if ( 'critical' === $sev ) {
                    $has_crit = true;
                }
                $blockers[] = "[{$sev}] {$title}";
            }
        }

        $total_items = max( 0, (int) ( $coverage['total'] ?? 0 ) );
        $proc_items  = max( 0, (int) ( $coverage['processed'] ?? 0 ) );
        $cov_pct     = $total_items > 0 ? (int) floor( ( min( $proc_items, $total_items ) / $total_items ) * 100 ) : 0;
        if ( $total_items === 0 || $proc_items < $total_items || ! empty( $coverage['stale'] ) ) {
            $blockers[] = 'Incomplete or stale DeepScan coverage (' . $proc_items . '/' . $total_items . ').';
        }

        $raw_score    = (int) ( $audit['score'] ?? 0 );
        $blocked      = $has_crit || $has_unk || ! empty( $blockers ) || $cov_pct < 100;
        $capped_score = $blocked ? min( $raw_score, 99 ) : min( 100, max( 0, $raw_score ) );
        if ( $has_crit ) {
            $capped_score = min( $capped_score, 69 );
        }

        return array(
            'score_capped'   => $capped_score,
            'raw_score'      => $raw_score,
            'coverage_pct'   => $cov_pct,
            'ready_internal' => ! $blocked,
            'buckets'        => $buckets,
            'blockers'       => array_values( array_unique( $blockers ) ),
            'disclaimer'     => 'Internal readiness checklist only — never predicts or guarantees Google AdSense approval.',
        );
    }

    /**
     * Build a dated, sanitized evidence export containing ZERO API keys, emails, or private drafts.
     *
     * @param array $audit Audit array.
     * @return array
     */
    public static function export_evidence( $audit ) {
        $summary  = self::build_summary( $audit );
        $seo_opt  = (array) get_option( 'uask_seo_settings', array() );
        $des_opt  = (array) get_option( 'uask_design_settings', array() );
        $settings_hash = substr( hash( 'sha256', wp_json_encode( array(
            'seo'    => array_keys( array_filter( $seo_opt ) ),
            'design' => array(
                'skin'   => $des_opt['design_skin'] ?? '',
                'layout' => $des_opt['home_layout'] ?? '',
                'font'   => $des_opt['font_preset'] ?? '',
            ),
        ) ) ), 0, 16 );
        return array(
            'schema_version' => 1,
            'uask_version'   => defined( 'UASK_VERSION' ) ? UASK_VERSION : '3.0.0',
            'exported_at'    => gmdate( 'c' ),
            'settings_hash'  => $settings_hash,
            'summary'        => $summary,
            'owner_target'   => (int) ( $audit['owner_target'] ?? 0 ),
            'published'      => (int) ( $audit['published'] ?? 0 ),
            'rejections'     => count( self::get_rejections() ),
        );
    }

    /**
     * Return stored Google AdSense rejection log entries.
     *
     * @return array
     */
    public static function get_rejections() {
        $rows = get_option( self::REJECTION_OPT, array() );
        return is_array( $rows ) ? array_values( $rows ) : array();
    }

    /**
     * Record an exact owner-supplied rejection message without inventing reasons or auto-resubmitting.
     *
     * @param string $message         Exact message from AdSense console.
     * @param array  $matching_issues Matching local check IDs/titles.
     * @param string $notes           Before/after operator notes.
     * @return array|WP_Error
     */
    public static function record_rejection( $message, $matching_issues = array(), $notes = '' ) {
        $msg = trim( sanitize_textarea_field( (string) $message ) );
        if ( '' === $msg ) {
            return new WP_Error( 'uask_rej_empty', 'Paste the exact message from your AdSense account.' );
        }
        $rows = self::get_rejections();
        $entry = array(
            'id'              => 'rej_' . substr( hash( 'sha256', microtime( true ) . $msg ), 0, 10 ),
            'recorded_at'     => gmdate( 'c' ),
            'message'         => substr( $msg, 0, 2000 ),
            'matching_issues' => array_slice( array_map( 'sanitize_text_field', (array) $matching_issues ), 0, 20 ),
            'notes'           => substr( sanitize_textarea_field( (string) $notes ), 0, 2000 ),
            'status'          => 'open',
            'retested_at'     => '',
        );
        array_unshift( $rows, $entry );
        $rows = array_slice( $rows, 0, 25 );
        update_option( self::REJECTION_OPT, $rows, false );
        return $entry;
    }

    /**
     * Mark a stored rejection recovery record resolved after manual retest.
     *
     * @param string $id    Entry ID.
     * @param string $notes Resolution notes.
     * @return bool
     */
    public static function resolve_rejection( $id, $notes = '' ) {
        $rows  = self::get_rejections();
        $found = false;
        foreach ( $rows as &$r ) {
            if ( ( $r['id'] ?? '' ) === $id ) {
                $r['status']      = 'retested';
                $r['retested_at'] = gmdate( 'c' );
                if ( '' !== trim( (string) $notes ) ) {
                    $r['notes'] = substr( sanitize_textarea_field( (string) $notes ), 0, 2000 );
                }
                $found = true;
                break;
            }
        }
        unset( $r );
        if ( $found ) {
            update_option( self::REJECTION_OPT, $rows, false );
        }
        return $found;
    }
}
