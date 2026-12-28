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

    const REJECTION_OPT       = 'uask_rejection_log';
    const STRATEGY_EXC_OPT    = 'uask_owner_strategy_exceptions';
    const STRATEGY_MIN_POSTS  = 30;
    const STRATEGY_MIN_WORDS  = 1400;
    const BUCKETS             = array( 'policy_access', 'content_contribution', 'technical_coverage', 'owner_strategy', 'human_review' );

    /** Register admin-post handlers for sanitized evidence export, strategy exceptions and rejection log. */
    public static function init() {
        add_action( 'admin_post_uask_export_readiness_v3', array( __CLASS__, 'handle_export_evidence' ) );
        add_action( 'admin_post_uask_record_rejection', array( __CLASS__, 'handle_record_rejection' ) );
        add_action( 'admin_post_uask_resolve_rejection', array( __CLASS__, 'handle_resolve_rejection' ) );
        add_action( 'admin_post_uask_save_strategy_exception', array( __CLASS__, 'handle_save_strategy_exception' ) );
        add_action( 'admin_post_uask_remove_strategy_exception', array( __CLASS__, 'handle_remove_strategy_exception' ) );
    }

    /** Return documented owner exceptions for intentionally concise published posts. */
    public static function get_strategy_exceptions() {
        $raw = get_option( self::STRATEGY_EXC_OPT, array() );
        if ( ! is_array( $raw ) ) {
            return array();
        }
        $clean = array();
        foreach ( $raw as $pid => $reason ) {
            $id = (int) $pid;
            $r  = trim( (string) $reason );
            if ( $id > 0 && '' !== $r ) {
                $clean[ $id ] = substr( $r, 0, 240 );
            }
        }
        return $clean;
    }

    public static function handle_save_strategy_exception() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_save_strategy_exception' );
        $pid    = absint( $_POST['exception_post_id'] ?? 0 );
        $reason = trim( sanitize_text_field( (string) wp_unslash( $_POST['exception_reason'] ?? '' ) ) );
        $p_obj  = $pid > 0 ? get_post( $pid ) : null;
        if ( $p_obj && 'post' === $p_obj->post_type && '' !== $reason ) {
            $all         = self::get_strategy_exceptions();
            $all[ $pid ] = substr( $reason, 0, 240 );
            update_option( self::STRATEGY_EXC_OPT, $all, false );
            update_option( 'uask_audit_revision', wp_generate_uuid4(), false );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=uask-audit#uask-readiness-v3-panel' ) );
        exit;
    }

    public static function handle_remove_strategy_exception() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_remove_strategy_exception' );
        $pid = absint( $_POST['exception_post_id'] ?? 0 );
        $all = self::get_strategy_exceptions();
        if ( $pid > 0 && isset( $all[ $pid ] ) ) {
            unset( $all[ $pid ] );
            update_option( self::STRATEGY_EXC_OPT, $all, false );
            update_option( 'uask_audit_revision', wp_generate_uuid4(), false );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=uask-audit#uask-readiness-v3-panel' ) );
        exit;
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
     * Excludes legal/trust pages, password-protected posts, and drafts.
     * Supports documented per-post exceptions for intentionally concise posts.
     *
     * @param array $items      List of ['id'?, 'type', 'status', 'protected', 'words'].
     * @param array $exceptions Optional map of post_id => non-empty documented reason.
     * @return array
     */
    public static function evaluate_owner_strategy( $items, $exceptions = array() ) {
        $exc = array();
        foreach ( (array) $exceptions as $pid => $reason ) {
            if ( (int) $pid > 0 && '' !== trim( (string) $reason ) ) {
                $exc[ (int) $pid ] = trim( (string) $reason );
            }
        }
        $eligible_posts   = 0;
        $short_posts      = 0;
        $documented_short = 0;
        $excluded_other   = 0;
        $short_items      = array();
        $documented_items = array();
        foreach ( (array) $items as $idx => $it ) {
            if ( ! is_array( $it ) ) {
                continue;
            }
            $id     = (int) ( $it['id'] ?? ( is_int( $idx ) ? 0 : (int) $idx ) );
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
            } elseif ( $id > 0 && isset( $exc[ $id ] ) ) {
                ++$documented_short;
                $documented_items[] = array( 'id' => $id, 'title' => (string) ( $it['title'] ?? '' ), 'words' => $words, 'reason' => $exc[ $id ] );
            } else {
                ++$short_posts;
                $short_items[] = array( 'id' => $id, 'title' => (string) ( $it['title'] ?? '' ), 'words' => $words );
            }
        }
        $meets_min_posts    = $eligible_posts >= self::STRATEGY_MIN_POSTS;
        $needs_short_review = $short_posts > 0;
        return array(
            'eligible_posts'     => $eligible_posts,
            'short_posts'        => $short_posts,
            'documented_short'   => $documented_short,
            'excluded_other'     => $excluded_other,
            'target_posts'       => self::STRATEGY_MIN_POSTS,
            'target_words'       => self::STRATEGY_MIN_WORDS,
            'meets_min_posts'    => $meets_min_posts,
            'needs_short_review' => $needs_short_review,
            'meets_strategy'     => $meets_min_posts && ! $needs_short_review,
            'short_items'        => array_slice( $short_items, 0, 50 ),
            'documented_items'   => array_slice( $documented_items, 0, 50 ),
        );
    }

    /**
     * Classify a check into one of the 5 canonical buckets using explicit ID/bucket first.
     * Avoids fragile English substring matching (and never lets "Manual" override strategy/content).
     *
     * @param array $chk Check row.
     * @return string
     */
    public static function classify_bucket( $chk ) {
        $rb = (string) ( $chk['report_bucket'] ?? '' );
        if ( in_array( $rb, self::BUCKETS, true ) ) {
            return $rb;
        }
        $cid = (string) ( $chk['check_id'] ?? '' );
        if ( '' !== $cid ) {
            if ( 0 === strpos( $cid, 'strategy_' ) ) {
                return 'owner_strategy';
            }
            if ( 0 === strpos( $cid, 'content_' ) ) {
                return 'content_contribution';
            }
            if ( 0 === strpos( $cid, 'tech_' ) ) {
                return 'technical_coverage';
            }
            if ( 0 === strpos( $cid, 'manual_' ) ) {
                return 'human_review';
            }
            if ( 0 === strpos( $cid, 'policy_' ) ) {
                return 'policy_access';
            }
        }
        $sev   = (string) ( $chk['severity'] ?? '' );
        $grp   = (string) ( $chk['group'] ?? '' );
        $title = (string) ( $chk['title'] ?? '' );
        if ( 'manual' === $sev ) {
            return 'human_review';
        }
        // Owner strategy & content contribution BEFORE generic "Manual" substring fallback.
        if ( false !== stripos( $grp, 'Strategy' ) || false !== stripos( $title, 'Published Articles Depth' ) || false !== stripos( $title, 'Owner Strategy' ) ) {
            return 'owner_strategy';
        }
        if ( false !== stripos( $grp, 'Content Quality' ) || false !== stripos( $title, 'Original Contribution' ) ) {
            return 'content_contribution';
        }
        if ( false !== stripos( $grp, 'Manual' ) || false !== stripos( $title, 'Owner confirmation' ) ) {
            return 'human_review';
        }
        if ( false !== stripos( $grp, 'Crawl' ) || false !== stripos( $grp, 'SEO' ) || false !== stripos( $grp, 'Technical' ) || false !== stripos( $grp, 'Core Web Vitals' ) || false !== stripos( $grp, 'Navigation' ) ) {
            return 'technical_coverage';
        }
        return 'policy_access';
    }

    /**
     * Group audit results into 5 separate buckets and enforce the hard 100% cap:
     * Score can NEVER be 100 when coverage < 100%, critical > 0, owner strategy is incomplete,
     * P3 contribution evidence is incomplete, or any required check is unknown/stale/fix.
     * Explained N/A checks (status='na' with non-empty detail) are cleanly excluded.
     *
     * @param array $audit Audit array from UASK_Readiness_Audit::run_audit().
     * @return array
     */
    public static function build_summary( $audit ) {
        $checks   = (array) ( $audit['checks'] ?? array() );
        $coverage = (array) ( $audit['coverage'] ?? array() );
        $buckets  = array(
            'policy_access'        => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0, 'na' => 0 ),
            'content_contribution' => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0, 'na' => 0 ),
            'technical_coverage'   => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0, 'na' => 0 ),
            'owner_strategy'       => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0, 'na' => 0 ),
            'human_review'         => array( 'pass' => 0, 'fix' => 0, 'unknown' => 0, 'advisory' => 0, 'na' => 0 ),
        );
        $blockers        = array();
        $has_crit        = false;
        $has_unk         = false;
        $has_fix         = false;
        $excluded_na     = 0;
        $saw_strategy_id = false;
        $saw_p3_id       = false;

        foreach ( $checks as $chk ) {
            if ( ! is_array( $chk ) ) {
                continue;
            }
            $cid    = (string) ( $chk['check_id'] ?? '' );
            $title  = (string) ( $chk['title'] ?? '' );
            $detail = trim( (string) ( $chk['detail'] ?? '' ) );
            $status = (string) ( $chk['status'] ?? ( ! empty( $chk['passed'] ) ? 'pass' : 'fix' ) );
            $sev    = (string) ( $chk['severity'] ?? 'review' );
            $b      = self::classify_bucket( $chk );

            if ( 'strategy_owner_30_1400' === $cid ) {
                $saw_strategy_id = true;
            }
            if ( 'content_contribution_p3' === $cid ) {
                $saw_p3_id = true;
            }

            if ( 'na' === $status ) {
                if ( '' !== $detail ) {
                    ++$buckets[ $b ]['na'];
                    ++$excluded_na;
                    continue;
                }
                ++$buckets[ $b ]['unknown'];
                $has_unk    = true;
                $blockers[] = "[unknown] Unexplained N/A: {$title}";
                continue;
            }

            if ( 'pass' === $status ) {
                ++$buckets[ $b ]['pass'];
            } elseif ( 'advisory' === $status ) {
                ++$buckets[ $b ]['advisory'];
            } elseif ( 'unknown' === $status || 'stale' === $status ) {
                ++$buckets[ $b ]['unknown'];
                if ( 'advisory' !== $sev ) {
                    $has_unk    = true;
                    $blockers[] = "[{$status}] {$title}";
                }
            } else {
                ++$buckets[ $b ]['fix'];
                $has_fix = true;
                if ( 'critical' === $sev ) {
                    $has_crit = true;
                }
                $blockers[] = "[{$sev}] {$title}";
            }
        }

        // Enforce owner strategy (30 eligible published posts x 1,400 words) directly.
        $strategy = null;
        if ( isset( $audit['owner_strategy'] ) && is_array( $audit['owner_strategy'] ) ) {
            $strategy = $audit['owner_strategy'];
            if ( ! isset( $strategy['meets_min_posts'] ) ) {
                $strategy['meets_min_posts'] = (int) ( $strategy['eligible_posts'] ?? 0 ) >= self::STRATEGY_MIN_POSTS;
            }
            if ( ! isset( $strategy['needs_short_review'] ) ) {
                $strategy['needs_short_review'] = (int) ( $strategy['short_posts'] ?? 0 ) > 0;
            }
            $strategy['meets_strategy'] = (bool) $strategy['meets_min_posts'] && ! (bool) $strategy['needs_short_review'];
        } elseif ( isset( $audit['inventory'] ) && is_array( $audit['inventory'] ) ) {
            $strategy = self::evaluate_owner_strategy( $audit['inventory'], (array) ( $audit['strategy_exceptions'] ?? array() ) );
        } elseif ( isset( $audit['owner_target'] ) || isset( $audit['published'] ) ) {
            $elig  = max( 0, (int) ( $audit['owner_target'] ?? 0 ) );
            $pub   = isset( $audit['published'] ) ? max( $elig, (int) $audit['published'] ) : $elig;
            $short = max( 0, $pub - $elig );
            $strategy = array(
                'eligible_posts'     => $elig,
                'short_posts'        => $short,
                'documented_short'   => 0,
                'excluded_other'     => 0,
                'target_posts'       => self::STRATEGY_MIN_POSTS,
                'target_words'       => self::STRATEGY_MIN_WORDS,
                'meets_min_posts'    => $elig >= self::STRATEGY_MIN_POSTS,
                'needs_short_review' => $short > 0,
                'meets_strategy'     => ( $elig >= self::STRATEGY_MIN_POSTS ) && ( 0 === $short ),
                'short_items'        => array(),
                'documented_items'   => array(),
            );
        }

        if ( is_array( $strategy ) ) {
            $elig  = (int) ( $strategy['eligible_posts'] ?? 0 );
            $short = (int) ( $strategy['short_posts'] ?? 0 );
            if ( ! $strategy['meets_min_posts'] ) {
                if ( ! $saw_strategy_id ) {
                    ++$buckets['owner_strategy']['fix'];
                }
                $has_fix    = true;
                $blockers[] = '[strategy] Owner strategy incomplete: ' . $elig . '/' . self::STRATEGY_MIN_POSTS . ' eligible articles (>= ' . self::STRATEGY_MIN_WORDS . ' words).';
            } elseif ( $short > 0 ) {
                if ( ! $saw_strategy_id ) {
                    ++$buckets['owner_strategy']['unknown'];
                }
                $has_unk    = true;
                $blockers[] = '[strategy] Owner review required: ' . $short . ' short published article(s) below ' . self::STRATEGY_MIN_WORDS . ' words lack a documented exception.';
            } elseif ( ! $saw_strategy_id ) {
                ++$buckets['owner_strategy']['pass'];
            }
        } else {
            if ( ! $saw_strategy_id ) {
                ++$buckets['owner_strategy']['unknown'];
            }
            $has_unk    = true;
            $blockers[] = '[unknown] Missing owner strategy inventory evidence.';
        }

        // Enforce P3 Original Contribution Checker completeness (mandatory — missing evidence blocks 100%).
        $p3 = isset( $audit['contribution_summary'] ) && is_array( $audit['contribution_summary'] ) ? $audit['contribution_summary'] : null;
        if ( is_array( $p3 ) ) {
            $p3_crit = (int) ( $p3['critical'] ?? 0 );
            $p3_weak = (int) ( $p3['weak'] ?? 0 );
            $p3_inc  = (int) ( $p3['unchecked'] ?? 0 ) + (int) ( $p3['stale'] ?? 0 ) + (int) ( $p3['pending'] ?? 0 );
            if ( $p3_crit > 0 ) {
                if ( ! $saw_p3_id ) {
                    ++$buckets['content_contribution']['fix'];
                }
                $has_crit   = true;
                $has_fix    = true;
                $blockers[] = '[critical] P3 Original Contribution Checker: ' . $p3_crit . ' article(s) held for critical factual review.';
            } elseif ( $p3_weak > 0 ) {
                if ( ! $saw_p3_id ) {
                    ++$buckets['content_contribution']['fix'];
                }
                $has_fix    = true;
                $blockers[] = '[review] P3 Original Contribution Checker: ' . $p3_weak . ' article(s) need editorial improvements.';
            } elseif ( $p3_inc > 0 ) {
                if ( ! $saw_p3_id ) {
                    ++$buckets['content_contribution']['unknown'];
                }
                $has_unk    = true;
                $blockers[] = '[unknown] P3 Original Contribution Checker: ' . $p3_inc . ' article(s) unchecked, stale, or pending review.';
            } elseif ( (int) ( $p3['total'] ?? 0 ) === 0 ) {
                if ( ! $saw_p3_id ) {
                    ++$buckets['content_contribution']['unknown'];
                }
                $has_unk    = true;
                $blockers[] = '[unknown] P3 Original Contribution Checker: no eligible published articles reviewed yet.';
            } elseif ( ! $saw_p3_id ) {
                ++$buckets['content_contribution']['pass'];
            }
        } else {
            if ( ! $saw_p3_id ) {
                ++$buckets['content_contribution']['unknown'];
            }
            $has_unk    = true;
            $blockers[] = '[unknown] Missing P3 Original Contribution Checker evidence.';
        }

        // Flag incomplete/truncated inventory scans explicitly.
        if ( ! empty( $audit['inventory_truncated'] ) ) {
            $has_unk    = true;
            $blockers[] = '[unknown] Post inventory scan reached pagination ceiling; coverage is incomplete.';
        }

        $total_items = max( 0, (int) ( $coverage['total'] ?? 0 ) );
        $proc_items  = max( 0, (int) ( $coverage['processed'] ?? 0 ) );
        $cov_pct     = $total_items > 0 ? (int) floor( ( min( $proc_items, $total_items ) / $total_items ) * 100 ) : 0;
        if ( $total_items === 0 || $proc_items < $total_items || ! empty( $coverage['stale'] ) ) {
            $blockers[] = 'Incomplete or stale DeepScan coverage (' . $proc_items . '/' . $total_items . ').';
        }

        $raw_score    = (int) ( $audit['score'] ?? 0 );
        $blocked      = $has_crit || $has_unk || $has_fix || ! empty( $blockers ) || $cov_pct < 100;
        $capped_score = $blocked ? min( $raw_score, 99 ) : min( 100, max( 0, $raw_score ) );
        if ( $has_crit ) {
            $capped_score = min( $capped_score, 69 );
        }
        $decision = $has_crit
            ? 'WAIT · critical issue'
            : ( $has_fix
                ? 'WAIT · fixes required'
                : ( $has_unk || $blocked
                    ? 'INCOMPLETE · review evidence'
                    : 'Kit & owner readiness checks passed' ) );

        return array(
            'score_capped'         => $capped_score,
            'raw_score'            => $raw_score,
            'decision'             => $decision,
            'coverage_pct'         => $cov_pct,
            'ready_internal'       => ! $blocked,
            'excluded_na'          => $excluded_na,
            'owner_strategy'       => $strategy,
            'contribution_summary' => $p3,
            'buckets'              => $buckets,
            'blockers'             => array_values( array_unique( $blockers ) ),
            'disclaimer'           => 'Internal readiness checklist only — never predicts or guarantees Google AdSense approval.',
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
        $check_states = array();
        foreach ( (array) ( $audit['checks'] ?? array() ) as $chk ) {
            if ( ! is_array( $chk ) ) {
                continue;
            }
            $check_states[] = array(
                'check_id'      => (string) ( $chk['check_id'] ?? ( $chk['id'] ?? '' ) ),
                'report_bucket' => self::classify_bucket( $chk ),
                'status'        => (string) ( $chk['status'] ?? ( ! empty( $chk['passed'] ) ? 'pass' : 'fix' ) ),
                'severity'      => (string) ( $chk['severity'] ?? 'review' ),
            );
        }
        $p3_clean = null;
        if ( isset( $summary['contribution_summary'] ) && is_array( $summary['contribution_summary'] ) ) {
            $cs = $summary['contribution_summary'];
            $p3_clean = array(
                'total'       => (int) ( $cs['total'] ?? 0 ),
                'reviewed'    => (int) ( $cs['reviewed'] ?? 0 ),
                'unchecked'   => (int) ( $cs['unchecked'] ?? 0 ),
                'stale'       => (int) ( $cs['stale'] ?? 0 ),
                'critical'    => (int) ( $cs['critical'] ?? 0 ),
                'weak'        => (int) ( $cs['weak'] ?? 0 ),
                'pending'     => (int) ( $cs['pending'] ?? 0 ),
                'is_complete' => ! empty( $cs['is_complete'] ),
            );
        }
        return array(
            'schema_version'       => 2,
            'uask_version'         => defined( 'UASK_VERSION' ) ? UASK_VERSION : '3.2.2',
            'exported_at'          => gmdate( 'c' ),
            'settings_hash'        => $settings_hash,
            'summary'              => array_diff_key( $summary, array( 'contribution_summary' => true ) ),
            'owner_strategy'       => $summary['owner_strategy'],
            'contribution_summary' => $p3_clean,
            'checks'               => $check_states,
            'owner_target'         => (int) ( $audit['owner_target'] ?? 0 ),
            'published'            => (int) ( $audit['published'] ?? 0 ),
            'rejections'           => count( self::get_rejections() ),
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
