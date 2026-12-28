<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Staged cleanup & lockdown manager:
 * - Stage 1: Purge Setup Wizard, 14 Niche Blueprints, Logo Generator & Bundled Theme ZIP.
 * - Stage 2: Purge AdSense Audit, Writer, Scanner & Editor Quality Metabox (leaves only pure lean Runtime).
 * - Stage 3: Full Self-Uninstall (verifies independent runtime and keeps editor content intact).
 */
class UASK_Cleanup {

    /**
     * Hook cleanup post handler.
     */
    public static function init() {
        if ( ! is_admin() && 'cli' !== PHP_SAPI ) {
            return;
        }
        require_once UASK_PATH . 'includes/class-cleanup-review.php';
        require_once UASK_PATH . 'includes/class-cleanup-files.php';
        add_action( 'admin_init', array( __CLASS__, 'protect_writes' ), 1 );
        add_action( 'after_plugin_row_' . UASK_BASENAME, array( __CLASS__, 'warn_deactivation' ) );
        add_action( 'admin_post_uask_cleanup_export', array( __CLASS__, 'export_review' ) );
        add_action( 'admin_post_uask_cleanup', array( __CLASS__, 'handle_cleanup_action' ) );
        add_action( 'admin_post_uask_export_snapshot', array( __CLASS__, 'handle_export_snapshot' ) );
        add_action( 'admin_post_uask_restore_snapshot', array( __CLASS__, 'handle_restore_snapshot' ) );
        add_action( 'admin_post_uask_clear_abandoned_launch', array( __CLASS__, 'handle_clear_abandoned_launch' ) );
    }

    /**
     * Exact relative paths removed in Stage 1 (Setup Engine + Bundled ZIP).
     *
     * @return array
     */
    public static function stage1_paths() {
        return array(
            'bundled/advantage-press.zip',
            'bundled',
            'includes/class-theme-installer.php',
            'includes/class-niche-blueprints.php',
            'includes/class-autopilot.php',
            'includes/class-similarity.php',
            'includes/data-icons.php',
            'includes/class-branding-generator.php',
            'includes/class-hybrid-starters.php',
            'includes/class-setup-wizard.php',
            'assets/admin.js',
        );
    }

    /**
     * Exact relative paths removed in Stage 2 (Audit, AI Writer/Scanner & Editor Checkers).
     *
     * @return array
     */
    public static function stage2_paths() {
        return array(
            'includes/class-readiness-audit.php',
            'includes/class-deep-health.php',
            'includes/class-update-check.php',
            'includes/class-audit-probes.php',
            'includes/class-audit-evidence.php',
            'includes/class-precheck-crawler.php',
            'includes/class-content-ops.php',
            'includes/class-post-quality-metabox.php',
            'includes/data-niche-profiles.php',
            'includes/class-site-profile.php',
            'includes/class-topic-planner.php',
            'includes/class-trust-pages.php',
            'includes/class-media-tools.php',
            'includes/class-readiness-report.php',
            'includes/class-maintenance-planner.php',
            'includes/class-independence-tools.php',
            'includes/class-contribution.php',
            'includes/class-ai-writer.php',
            'includes/class-ai-settings.php',
            'includes/class-article-writer.php',
            'includes/class-ai-scanner.php',
            'assets/article-writer.js',
            'assets/ai-scanner.js',
            'assets/editor-check.js',
            'assets/contribution.css',
            'assets/admin.css',
            'assets',
        );
    }

    /**
     * Check the complete manifests. A missing sentinel is not proof of a complete stage.
     */
    public static function get_status() {
        $remaining = static function ( $paths ) {
            foreach ( $paths as $rel ) {
                if ( file_exists( UASK_PATH . $rel ) || is_link( UASK_PATH . $rel ) ) {
                    return true;
                }
            }
            return false;
        };
        return array(
            'has_setup_files' => $remaining( self::stage1_paths() ),
            'has_audit_files' => $remaining( self::stage2_paths() ),
        );
    }

    const JOURNAL = 'uask_cleanup_journal';

    private static function persist( $name, $value ) {
        update_option( $name, $value, 'active_plugins' === $name ? null : false );
        if ( get_option( $name, null ) !== $value ) {
            throw new RuntimeException( 'Could not verify database write for ' . $name . '.' );
        }
    }

    private static function record( &$job, $state, $message = '' ) {
        $next = $job;
        $next['state'] = $state;
        $next['message'] = $message;
        $next['updated'] = gmdate( 'c' );
        self::persist( self::JOURNAL, $next );
        $job = $next;
    }

    private static function pending( $job ) {
        return ! empty( $job ) && ! in_array( $job['state'] ?? '', array( 'complete', 'rolled_back', 'reinstalled' ), true );
    }

    /** Serialize authenticated kit writes with cleanup, including AJAX exits. */
    public static function protect_writes() {
        $action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
        if ( 0 !== strpos( $action, 'uask_' ) || in_array( $action, array( 'uask_cleanup', 'uask_export_snapshot', 'uask_cleanup_export', 'uask_contribution' ), true )
            || ! current_user_can( 'manage_options' ) || ! method_exists( 'UASK_AdSense_SEO', 'claim_lease' ) ) {
            return;
        }
        self::lock_review();
    }

    /** Also used by authenticated post editors after their post-specific nonce check. */
    public static function lock_review() {
        if ( self::pending( get_option( self::JOURNAL, array() ) ) ) {
            wp_die( 'Resolve the interrupted cleanup in Kit Settings first.', '', array( 'response' => 409 ) );
        }
        $lock = UASK_AdSense_SEO::claim_lease( 'uask_operation_lease', 300 );
        if ( ! $lock ) {
            wp_die( 'Another kit operation is running. Wait for it to finish and retry.', '', array( 'response' => 409 ) );
        }
        register_shutdown_function( array( 'UASK_AdSense_SEO', 'release_lease' ), 'uask_operation_lease', $lock );
    }

    private static function idle( $reviewed = '' ) {
        global $wpdb;
        $scan = get_option( 'uask_deepscan_state', array() );
        $pending = get_option( 'uask_writer_pending', array() );
        if ( $pending && ( ! $reviewed || ! hash_equals( hash( 'sha256', serialize( $pending ) ), $reviewed ) ) ) {
            throw new RuntimeException( 'A pending draft save needs review. Check Posts and the writer before cleanup.' );
        }
        if ( get_option( 'uask_merge_recovery' ) || ! empty( $scan['running'] ) || get_transient( 'uask_deepscan_lock' ) ) {
            throw new RuntimeException( 'Finish or recover the pending draft, merge or DeepScan first. No pending work was discarded.' );
        }
        $launch = $wpdb->get_var( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 1", $wpdb->esc_like( 'uask_launch_cats_opt_' ) . '%' ) );
        if ( $wpdb->last_error || $launch ) {
            throw new RuntimeException( 'An unfinished setup launch or database error needs attention. Resume the wizard before cleanup.' );
        }
    }

    /**
     * Remove background scan cron hooks, caches, and persistent tool state only after commit.
     * The active writer, scan and merge leases are released by their owners, never force-deleted.
     *
     * @param bool $full_uninstall True on Stage 3 uninstall.
     */
    private static function purge_cleanup_state( $full_uninstall = false, $reviewed = '' ) {
        global $wpdb;
        self::idle( $reviewed );
        $cron = wp_clear_scheduled_hook( 'uask_bg_deepscan_tick', array(), true );
        if ( is_wp_error( $cron ) || false === $cron || wp_next_scheduled( 'uask_bg_deepscan_tick' ) ) {
            throw new RuntimeException( 'Background scan schedule was not cleared.' );
        }
        $remove = array( 'uask_setup_complete', 'uask_deepscan_state', 'uask_deepscan_report', 'uask_writer_pending',
            'uask_api_settings', 'uask_detector_endpoint', 'uask_autopilot_cfg', 'uask_audit_confirmations', 'uask_audit_revision',
            'uask_editorial_profile', 'uask_topic_plan', 'uask_trust_facts', 'uask_trust_disclosure_sig', 'uask_watermark_settings', 'uask_rejection_log', 'uask_owner_strategy_exceptions',
            'uask_pre_update_snapshot', 'uask_last_version', 'uask_update_notice_dismissed' );
        if ( $full_uninstall ) {
            $remove[] = 'uask_indexnow_log';
            $remove[] = 'uask_404_log';
            delete_transient( 'uask_unread_count' );
        }
        foreach ( $remove as $key ) {
            self::remove_option( $key );
        }
        foreach ( array( 'uask_activation_redirect', 'uask_deepscan_lock', 'uask_ext_net_probe', 'uask_mp_probe',
            'uask_bot_parity_probe', 'uask_inbound_link_lookup', 'uask_ads_txt_probe', 'uask_uc_last_result' ) as $key ) {
            delete_transient( $key );
        }
        delete_post_meta_by_key( '_uask_writer_session' );
        if ( $wpdb->get_var( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key='_uask_writer_session' LIMIT 1" ) || $wpdb->last_error ) {
            throw new RuntimeException( 'Writer session cleanup incomplete. Published content and drafts were retained.' );
        }
        foreach ( array( '_uask_contribution', '_uask_contribution_state', '_uask_file_sha256' ) as $key ) {
            delete_post_meta_by_key( $key );
            if ( $wpdb->get_var( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key=%s LIMIT 1", $key ) ) || $wpdb->last_error ) {
                throw new RuntimeException( 'Plugin cache/review cleanup incomplete. Retry cleanup.' );
            }
        }
        // Clear dynamic transient caches introduced in v3.2.x (safe: never touches posts, media, or runtime options).
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_uask\_aw\_intlinks\_%' OR option_name LIKE '\_transient\_timeout\_uask\_aw\_intlinks\_%' OR option_name LIKE '\_transient\_uask\_mu\_ws\_%' OR option_name LIKE '\_transient\_timeout\_uask\_mu\_ws\_%' OR option_name LIKE '\_transient\_uask\_cf\_rate\_%' OR option_name LIKE '\_transient\_timeout\_uask\_cf\_rate\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }

    private static function remove_option( $key ) {
        delete_option( $key );
        if ( null !== get_option( $key, null ) ) {
            throw new RuntimeException( 'Could not clear ' . $key . '. Repair database access and retry.' );
        }
    }

    /** Process cleanup buttons safely. Stale or replayed requests cannot advance a different job. */
    public static function handle_cleanup_action() {
        if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'delete_plugins' ) ) {
            wp_die( 'Unauthorized cleanup request.', '', array( 'response' => 403 ) );
        }
        check_admin_referer( 'uask_cleanup_action' );
        $stage = sanitize_key( wp_unslash( $_POST['cleanup_stage'] ?? '' ) );
        if ( empty( $_POST['verified_backup'] ) || ! empty( $_POST['drop_inbox_table'] ) ) {
            wp_die( 'Confirm a verified files and database backup. Inbox deletion is unavailable during cleanup.' );
        }
        if ( in_array( $stage, array( 'stage2', 'stage3' ), true ) && empty( $_POST['remove_tools'] ) ) {
            wp_die( 'Confirm that finished tool data and local AI settings may be cleared.' );
        }
        if ( 'stage3' === $stage && empty( $_POST['verified_contact'] ) ) {
            wp_die( 'Confirm an independently tested contact route and review the inbox export first.' );
        }
        $reviewed = '';
        if ( in_array( $stage, array( 'stage2', 'stage3' ), true ) && ! empty( $_POST['reviewed_pending'] ) ) {
            $reviewed = sanitize_key( wp_unslash( $_POST['reviewed_pending'] ) );
            check_admin_referer( 'uask_reviewed_' . $reviewed, 'reviewed_nonce' );
        }
        $result = self::run_cleanup( $stage, sanitize_key( wp_unslash( $_POST['recovery_id'] ?? '' ) ), $reviewed );
        if ( is_wp_error( $result ) ) {
            wp_die( esc_html( $result->get_error_message() ), 'Cleanup stopped', array( 'response' => 409, 'back_link' => true ) );
        }
        if ( 'stage3' === $result['stage'] && 'complete' === $result['state'] ) {
            self::download( 'handoff', $result );
        }
        $page = file_exists( UASK_PATH . 'includes/class-readiness-audit.php' ) ? 'uask-audit' : 'uask-settings';
        wp_safe_redirect( admin_url( 'admin.php?page=' . $page . '&uask_cleaned=' . $result['id'] ) );
        exit;
    }

    /** Lock all writers before reading the inventory. Every exit releases only leases we acquired. */
    public static function run_cleanup( $stage, $recovery_id = '', $reviewed = '' ) {
        if ( is_multisite() || ! wp_is_file_mod_allowed( 'uask_cleanup' ) || ! current_user_can( 'manage_options' ) ||
            ! current_user_can( 'delete_plugins' ) || ! current_user_can( 'activate_plugins' ) ||
            ! method_exists( 'UASK_AdSense_SEO', 'claim_lease' ) || ! in_array( $stage, array( 'stage1', 'stage2', 'stage3', 'recover' ), true ) ) {
            return new WP_Error( 'uask_denied', 'Cleanup requires a supported single site, an authorized administrator and permission to modify plugin files.' );
        }
        $locks = array();
        $job = array();
        try {
            foreach ( array( 'uask_operation_lease', 'uask_scan_lease', 'uask_writer_lease', 'uask_merge_lease' ) as $name ) {
                $until = UASK_AdSense_SEO::claim_lease( $name, 300 );
                if ( ! $until ) {
                    throw new RuntimeException( 'Another operation is active. Wait for setup, scan, writer or merge work to finish.' );
                }
                $locks[ $name ] = $until;
            }
            $last = get_option( self::JOURNAL, array() );
            if ( 'recover' === $stage ) {
                if ( ! self::pending( $last ) || empty( $last['id'] ) || $last['id'] !== $recovery_id ) {
                    throw new RuntimeException( 'Recovery ID expired. Reload settings.' );
                }
                $job = $last;
                if ( 'committed' === $job['state'] ) {
                    if ( 'stage3' === $job['stage'] ) {
                        // A restored regular plugin must not repeat a prior purge on newly saved credentials.
                        $old_dir = UASK_Cleanup_Files::staging( $job );
                        if ( file_exists( $old_dir ) || is_link( $old_dir ) || ! in_array( UASK_BASENAME, (array) get_option( 'active_plugins' ), true ) ) {
                            throw new RuntimeException( 'Check the backup and move the leftover folder outside plugins before closing this handoff. Folder ' . basename( $old_dir ) );
                        }
                        foreach ( UASK_Cleanup_Files::manifest( 'stage3' ) as $rel ) {
                            if ( ! file_exists( UASK_PATH . $rel ) || is_link( UASK_PATH . $rel ) ) {
                                throw new RuntimeException( 'Restore the full verified plugin first. Missing or linked path ' . $rel );
                            }
                        }
                        self::record( $job, 'reinstalled', 'Regular plugin restored. Old purge cancelled. Check retained credentials and MU before a new run.' );
                        return $job;
                    }
                    self::finish( $job );
                } else {
                    self::compensate( $job );
                }
                return $job;
            }
            if ( self::pending( $last ) ) {
                throw new RuntimeException( 'An earlier cleanup needs recovery. Open Kit Settings first.' );
            }
            self::idle( $reviewed );
            // A first public request can initialize theme widgets. Establish the baseline after it.
            if ( 'stage3' === $stage ) {
                UASK_Cleanup_Review::check_dependencies( UASK_Cleanup_Review::inventory() );
                $public = UASK_Cleanup_Review::verify_public( false );
            }
            $inventory = UASK_Cleanup_Review::inventory();
            $job = array(
                'id' => bin2hex( random_bytes( 16 ) ), 'stage' => $stage, 'version' => UASK_VERSION,
                'theme' => $inventory['theme'], 'theme_version' => $inventory['theme_version'],
                'counts' => $inventory['counts'], 'inbox_rows' => $inventory['inbox_rows'], 'reviewed_pending' => $reviewed,
                'before' => hash( 'sha256', serialize( $inventory ) ),
                'privacy' => $inventory['privacy'], 'placements' => $inventory['placements'],
                'next' => 'Clear caches. Verify public articles, contact delivery, privacy, sitemap, redirects, ad controls and seller records. Keep the rollback copy.',
            );
            $job += UASK_Cleanup_Files::plan( $job );
            if ( ! $job['files'] && ! $job['dirs'] ) {
                throw new RuntimeException( 'This stage has already been applied. No changes made.' );
            }
            if ( 'stage3' === $stage ) {
                UASK_Cleanup_Review::check_dependencies( $inventory );
                $job['preflight'] = $public;
                $code = self::prepare_pages_before_full_uninstall();
                $job['mu'] = UASK_Cleanup_Files::mu_plan( $code );
                $job['active_index'] = array_search( UASK_BASENAME, (array) get_option( 'active_plugins' ), true );
                if ( false === $job['active_index'] ) {
                    throw new RuntimeException( 'The normal plugin is not active. Reload the Plugins screen.' );
                }
            }
            self::save_pre_cleanup_snapshot();
            self::record( $job, 'prepared' );
            if ( 'stage3' === $stage ) {
                UASK_Cleanup_Files::install_mu( $job, $code );
                self::record( $job, 'testing' );
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
                deactivate_plugins( UASK_BASENAME, true );
                if ( in_array( UASK_BASENAME, (array) get_option( 'active_plugins' ), true ) ) {
                    throw new RuntimeException( 'Could not deactivate the regular plugin.' );
                }
                $job['independent'] = UASK_Cleanup_Review::verify_public( true );
                if ( $job['preflight']['ads'] !== $job['independent']['ads'] ) {
                    throw new RuntimeException( 'Public seller file changed during handoff.' );
                }
            }
            self::record( $job, 'moving' );
            UASK_Cleanup_Files::stage( $job );
            self::idle( $reviewed );
            $after = UASK_Cleanup_Review::inventory();
            $job['after'] = hash( 'sha256', serialize( $after ) );
            if ( $job['before'] !== $job['after'] || time() >= min( $locks ) - 30 ) {
                $changed = array();
                foreach ( $inventory as $key => $value ) {
                    if ( $value !== $after[ $key ] ) {
                        $changed[] = $key;
                        if ( 'widgets' === $key ) {
                            $changed = array_merge( $changed, array_keys( array_diff_assoc( $value, $after[ $key ] ) ), array_keys( array_diff_assoc( $after[ $key ], $value ) ) );
                        }
                    }
                }
                throw new RuntimeException( $changed ? 'Site state changed in ' . implode( ', ', $changed ) . '. Check the inventory and retry.' : 'The work window expired. Retry in a quiet period.' );
            }
            self::record( $job, 'committed' );
            self::finish( $job );
            return $job;
        } catch ( Throwable $error ) {
            $reason = $error instanceof RuntimeException ? $error->getMessage() : 'Unexpected error. Check the server log and recovery state.';
            if ( ! empty( $job['state'] ) ) {
                try {
                    if ( 'committed' === $job['state'] ) {
                        self::record( $job, 'committed', $reason );
                        $reason .= ' Committed but incomplete. Check the journal and staged folder ' . basename( UASK_Cleanup_Files::staging( $job ) ) . '.';
                    } elseif ( 'recover' !== $stage ) {
                        self::compensate( $job, $reason );
                        $reason .= ' File changes rolled back.';
                    }
                } catch ( Throwable $secondary ) {
                    $reason .= ' Recovery incomplete. Check uask_cleanup_journal and restore the verified backup if needed. ' . $secondary->getMessage();
                }
            }
            return new WP_Error( 'uask_cleanup_stopped', $reason );
        } finally {
            foreach ( $locks as $key => $until ) {
                UASK_AdSense_SEO::release_lease( $key, $until );
            }
        }
    }


    /** Restore only staged bytes. Concurrent edits are never overwritten. */
    private static function compensate( &$job, $reason = 'Recovered the previous state.' ) {
        if ( 'moving' === $job['state'] ) {
            UASK_Cleanup_Files::rollback( $job );
        }
        if ( 'stage3' === $job['stage'] ) {
            if ( in_array( $job['state'], array( 'testing', 'moving' ), true ) ) {
                $active = (array) get_option( 'active_plugins' );
                if ( ! in_array( UASK_BASENAME, $active, true ) ) {
                    array_splice( $active, (int) $job['active_index'], 0, array( UASK_BASENAME ) );
                    self::persist( 'active_plugins', $active );
                }
            }
            UASK_Cleanup_Files::restore_mu( $job );
        }
        self::record( $job, 'rolled_back', $reason );
    }

    private static function finish( &$job ) {
        if ( 'stage1' === $job['stage'] ) {
            self::remove_option( 'uask_setup_complete' );
            delete_transient( 'uask_activation_redirect' );
        } else {
            if ( 'stage3' === $job['stage'] ) {
                $seo = UASK_AdSense_SEO::get_settings();
                self::persist( 'ap_standalone_seo', array(
                    'pub_id' => UASK_AdSense_SEO::normalize_pub_id( $seo['adsense_pub_id'] ),
                    'enable_auto_ads' => (int) ! empty( $seo['enable_auto_ads'] ),
                    'noindex_thin_archives' => (int) ! empty( $seo['noindex_thin_archives'] ),
                    'noindex_author_archives' => (int) ! empty( $seo['noindex_author_archives'] ),
                    'redirect_attachments' => (int) ! empty( $seo['redirect_attachments'] ),
                ) );
                self::persist( 'uask_owned_mu_hash', $job['mu']['target'] );
            }
            self::purge_cleanup_state( 'stage3' === $job['stage'], $job['reviewed_pending'] ?? '' );
        }
        UASK_Cleanup_Files::finish( $job );
        if ( function_exists( 'wp_clean_plugins_cache' ) ) {
            wp_clean_plugins_cache( false );
        }
        self::record( $job, 'complete', 'Verified content and file inventory. Review the public site after clearing caches.' );
    }


    /**
     * Build standalone lean runtime MU-plugin with a compact settings form preserving
     * Schema JSON-LD, OpenGraph, thin-archive/tag/user sitemap guards, attachment redirects,
     * ads.txt, Ad Slots, RTL language hooks, and Settings -> AdSense & Ads.txt admin UI.
     *
     * @return string|WP_Error
     */
    public static function build_mu_runtime_code() {
        $strip = function ( $path ) {
            if ( ! file_exists( $path ) ) {
                return '';
            }
            $code = (string) file_get_contents( $path );
            $begin = '/* UASK_FULL_ADMIN_BEGIN */';
            $end   = '/* UASK_FULL_ADMIN_END */';
            $left  = strpos( $code, $begin );
            $right = strpos( $code, $end );
            if ( 1 !== substr_count( $code, $begin ) || 1 !== substr_count( $code, $end )
                || 2 !== substr_count( $code, '/* UASK_TOOL_BEGIN */' ) || 2 !== substr_count( $code, '/* UASK_TOOL_END */' ) ) {
                return '';
            }
            if ( false === $left || false === $right || $right <= $left || ! function_exists( 'token_get_all' ) ) {
                return '';
            }
            $code = substr( $code, 0, $left ) . substr( $code, $right + strlen( $end ) );
            // Attachment backfill and network probes belong to the removable admin tools.
            $code = preg_replace( '~/\* UASK_TOOL_BEGIN \*/.*?/\* UASK_TOOL_END \*/~s', '', $code );
            if ( ! is_string( $code ) || false !== strpos( $code, 'UASK_TOOL_' ) || false !== strpos( $code, 'function render_full_fields' ) ) {
                return '';
            }
            $code = preg_replace( '/^\s*<\?php\s*/i', '', $code );
            $code = preg_replace( '/^\s*if\s*\(\s*!\s*defined\(\s*[\'"]ABSPATH[\'"]\s*\)\s*\)\s*\{\s*exit;\s*\}\s*/is', '', $code );
            if ( function_exists( 'token_get_all' ) ) {
                $tokens   = token_get_all( "<?php\n" . $code );
                $clean    = '';
                $prev_id  = 0;
                foreach ( $tokens as $ti => $tok ) {
                    if ( is_array( $tok ) ) {
                        if ( 0 === $ti && T_OPEN_TAG === $tok[0] ) {
                            $prev_id = $tok[0];
                            continue;
                        }
                        if ( T_DOC_COMMENT === $tok[0] || T_COMMENT === $tok[0] ) {
                            if ( '' !== $clean && "\n" !== substr( $clean, -1 ) && ' ' !== substr( $clean, -1 ) ) {
                                $clean .= ( T_END_HEREDOC === $prev_id ) ? "\n" : ' ';
                            }
                            continue;
                        }
                        if ( T_WHITESPACE === $tok[0] ) {
                            $last_ch = ( '' !== $clean ) ? substr( $clean, -1 ) : '';
                            if ( T_END_HEREDOC === $prev_id ) {
                                $clean .= "\n";
                            } elseif ( '' !== $clean && ! in_array( $last_ch, array( ' ', "\n", ';', '{', '}', '(', ')', ',', '[', ']' ), true ) ) {
                                $clean .= ' ';
                            }
                            continue;
                        }
                        if ( T_INLINE_HTML === $tok[0] ) {
                            $h = preg_replace( '/<!--[\s\S]*?-->/', '', $tok[1] );
                            $h = preg_replace( '/^[ \t]+/m', '', $h );
                            $h = preg_replace( '/>\r?\n+[ \t]*</', '><', $h );
                            $clean .= preg_replace( '/[ \t]{2,}/', ' ', $h );
                            $prev_id = $tok[0];
                            continue;
                        }
                        $clean  .= $tok[1];
                        $prev_id = $tok[0];
                    } else {
                        $clean  .= $tok;
                        $prev_id = 0;
                    }
                }
                $code = preg_replace( '/\n{2,}/', "\n", $clean );
            }
            return trim( $code );
        };

        $seo_src = $strip( UASK_PATH . 'includes/class-adsense-seo.php' );
        if ( '' === $seo_src ) {
            return new WP_Error( 'uask_mu_src', __( 'Cannot build lean runtime. Check PHP tokenizer and the SEO source file.', 'universal-adsense-kit' ) );
        }

        if ( ! class_exists( 'UASK_Languages' ) || ! method_exists( 'UASK_AdSense_SEO', 'render_html_sitemap' ) ) {
            return new WP_Error( 'uask_mu_context', 'Missing language or sitemap support. Restore the plugin ZIP.' );
        }
        // Export ONLY lightweight language metadata & UI dictionary (no offline page templates).
        $langs_meta = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array(
            'en' => array( 'label' => 'English', 'bcp47' => 'en-US', 'rtl' => false ),
        );
        $ui_strings = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_ui_dictionary() : array();

        $langs_exp = preg_replace( '/\r?\n[ \t]*/', '', var_export( $langs_meta, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
        // Compress only inert translation data when supported. No executable code is encoded.
        $json = json_encode( $ui_strings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        $data = $json && function_exists( 'gzcompress' ) && function_exists( 'gzuncompress' ) ? gzcompress( $json, 9 ) : false;
        $ui_exp = $data
            ? "( function_exists( 'gzuncompress' ) ? json_decode( gzuncompress( base64_decode( '" . base64_encode( $data ) . "' ) ), true ) : array() )"
            : var_export( $ui_strings, true );

        $source = file_get_contents( UASK_PATH . 'includes/class-languages.php' );
        if ( ! $source || ! preg_match( '~// UASK_PUBLIC_LOCALE_BEGIN(.*?)// UASK_PUBLIC_LOCALE_END~s', $source, $methods ) ) {
            return new WP_Error( 'uask_mu_locale', 'Missing public locale methods. Restore the plugin before cleanup.' );
        }
        $lang_stub = "class UASK_Languages {\n"
            . "    public static function init() {\n"
            . "        add_filter( 'language_attributes', array( __CLASS__, 'filter_language_attributes' ) );\n"
            . "        add_filter( 'uask_translate_ui', array( __CLASS__, 'translate_ui' ), 10, 2 );\n"
            . "    }\n"
            . "    public static function get_supported_languages() { return {$langs_exp}; }\n"
            . "    public static function get_ui_dictionary() { static \$dict; return \$dict ?? ( \$dict = {$ui_exp} ); }\n"
            . "    public static function get_strings_for( \$lang ) {\n"
            . "        \$d = self::get_ui_dictionary();\n"
            . "        return \$d[ \$lang ] ?? ( \$d['en'] ?? array() );\n"
            . "    }\n"
            . "    public static function current_lang() {\n"
            . "        \$l = sanitize_key( (string) get_option( 'uask_site_language', 'en' ) );\n"
            . "        \$all = self::get_supported_languages();\n"
            . "        return isset( \$all[ \$l ] ) ? \$l : 'en';\n"
            . "    }\n"
            . $methods[1]
            . "    public static function translate_ui( \$default, \$key ) {\n"
            . "        \$dict = self::get_ui_dictionary();\n"
            . "        \$l = self::current_lang();\n"
            . "        if ( 'en' === \$l ) return \$default;\n"
            . "        return \$dict[ \$l ][ \$key ] ?? \$default;\n"
            . "    }\n"
            . "}";

        $ver  = defined( 'UASK_VERSION' ) ? UASK_VERSION : '2.0.0';
        $out  = "<?php\n";
        $out .= "/**\n * Plugin Name: AdVantage Press Lean Runtime (MU)\n * Description: Preserves ads.txt, guarded Auto Ads, Manual Ad Slots, JSON-LD Schema, OpenGraph, Attachment Redirects, Sitemap filters, and Settings UI after Stage 3 uninstall.\n * Version: {$ver}\n */\n";
        $out .= "if ( ! defined( 'ABSPATH' ) ) { exit; }\n";
        // Delay declarations too, so re-installing the regular plugin cannot redeclare MU classes.
        $out .= "add_action( 'plugins_loaded', function() {\n";
        $out .= "    if ( class_exists( 'UASK_Plugin' ) ) { return; }\n";
        $out .= "if ( ! defined( 'UASK_VERSION' ) ) { define( 'UASK_VERSION', '{$ver}' ); }\n\n";
        $out .= "if ( ! class_exists( 'UASK_Languages' ) ) {\n" . $lang_stub . "\n}\n\n";
        $out .= "if ( ! class_exists( 'UASK_AdSense_SEO' ) ) {\n" . $seo_src . "\n}\n\n";
        $out .= "    if ( ! class_exists( 'UASK_Plugin' ) ) {\n";
        $out .= "        UASK_Languages::init();\n";
        $out .= "        UASK_AdSense_SEO::init();\n";
        $out .= "        add_action( 'rss2_head', function() { echo '<atom:link rel=\"hub\" href=\"https://pubsubhubbub.appspot.com/\" />' . \"\\n\"; } );\n";
        $out .= "        add_action( 'atom_head', function() { echo '<link rel=\"hub\" href=\"https://pubsubhubbub.appspot.com/\" />' . \"\\n\"; } );\n";
        $out .= "        add_action( 'transition_post_status', function( \$new_s, \$old_s, \$p ) {\n";
        $out .= "            if ( 'publish' === \$new_s && 'publish' !== \$old_s && \$p && 'post' === \$p->post_type && '' === (string) \$p->post_password ) {\n";
        $out .= "                \$h = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );\n";
        $out .= "                if ( ! \$h || in_array( \$h, array( 'localhost', '127.0.0.1', '::1' ), true ) || preg_match( '/\\.(?:local|test)$/', \$h ) ) { return; }\n";
        $out .= "                \$lk = 'uask_mu_ws_' . (int) \$p->ID;\n";
        $out .= "                if ( get_transient( \$lk ) ) { return; }\n";
        $out .= "                set_transient( \$lk, 1, 300 );\n";
        $out .= "                foreach ( array_unique( array_filter( array( get_bloginfo( 'rss2_url' ), get_permalink( \$p->ID ) ) ) ) as \$u ) {\n";
        $out .= "                    wp_remote_post( 'https://pubsubhubbub.appspot.com/', array( 'timeout' => 2, 'blocking' => false, 'body' => array( 'hub.mode' => 'publish', 'hub.url' => \$u ) ) );\n";
        $out .= "                }\n";
        $out .= "            }\n";
        $out .= "        }, 10, 3 );\n";
        $out .= "        add_action( 'admin_menu', function() {\n";
        $out .= "            add_options_page( 'AdSense & Ads.txt', 'AdSense & Ads.txt', 'manage_options', 'uask-settings', array( 'UASK_AdSense_SEO', 'render_settings_page' ) );\n";
        $out .= "        } );\n";
        // A short-lived, per-request proof of a real front-end boot. No marker on ordinary pages.
        $out .= <<<'UASK_PROBE'
        if ( isset( $_GET['uask_probe'] ) && is_string( $_GET['uask_probe'] ) && preg_match( '/^[A-Za-z0-9]{32}$/D', $_GET['uask_probe'] ) ) {
            $challenge = $_GET['uask_probe'];
            add_action( 'wp_head', static function () use ( $challenge ) {
                $job = get_option( 'uask_cleanup_journal', array() );
                if ( 'testing' !== ( $job['state'] ?? '' ) || ! is_page() || class_exists( 'UASK_Plugin', false )
                    || ! shortcode_exists( 'uask_sitemap' ) || ! has_action( 'wp_head', array( 'UASK_AdSense_SEO', 'output_head_tags' ) )
                    || false === has_action( 'template_redirect', array( 'UASK_AdSense_SEO', 'maybe_handle_301_redirects' ) )
                    || ! has_action( 'uask_render_ad_slot', array( 'UASK_AdSense_SEO', 'render_ad_slot_output' ) ) ) {
                    return;
                }
                echo '<!-- uask-check-' . esc_html( wp_hash( $challenge . '|' . UASK_VERSION . '|' . get_queried_object_id() . '|' . UASK_Languages::current_lang() ) ) . ' -->';
            }, 99 );
        }
        add_action( 'admin_notices', static function () {
            if ( ! current_user_can( 'manage_options' ) ) {
                return;
            }
            $job = get_option( 'uask_cleanup_journal', array() );
            if ( 'stage3' === ( $job['stage'] ?? '' ) && ! in_array( $job['state'] ?? '', array( 'complete', 'rolled_back', 'reinstalled' ), true ) ) {
                echo '<div class="notice notice-error"><p>Kit handoff interrupted. Keep this runtime active. Inspect uask_cleanup_journal and the plugin folders. If the original folder is intact, reactivate it for recovery. Otherwise restore matching files, database and MU backup. Operation ' . esc_html( (string) $job['id'] ) . '</p></div>';
            }
        } );

UASK_PROBE;

        $out .= "    }\n";
        $out .= "}, 5 );\n";
        if ( preg_match( '/\b(?:UASK_PATH|UASK_FILE|UASK_BASENAME|UASK_Cleanup_(?:Files|Review)|UASK_Contact_Form|UASK_AI_Writer)\b/', $out ) ) {
            return new WP_Error( 'uask_mu_dependency', 'Generated runtime references a removable module. Keep the current installation.' );
        }
        if ( strlen( $out ) > 102400 ) {
            return new WP_Error( 'uask_mu_size', 'Runtime exceeds the 102,400-byte limit. Keep Stage 2 active.' );
        }
        try {
            token_get_all( $out, TOKEN_PARSE );
        } catch ( Throwable $e ) {
            return new WP_Error( 'uask_mu_parse', 'Generated runtime failed PHP validation. Keep Stage 2 active.' );
        }
        return $out;
    }

    /**
     * Prepare a verified standalone runtime. Keep page bodies and the dynamic sitemap unchanged.
     * Site-owned form migrations happen before this handoff, never inside an uninstall.
     */
    private static function prepare_pages_before_full_uninstall() {
        $code = self::build_mu_runtime_code();
        if ( is_wp_error( $code ) ) {
            throw new RuntimeException( $code->get_error_message() );
        }
        return $code;
    }

    public static function warn_deactivation( $file ) {
        if ( UASK_BASENAME === $file && current_user_can( 'manage_options' ) ) {
            echo '<tr class="plugin-update-tr"><td colspan="4" class="plugin-update colspanchange"><div class="notice inline notice-warning"><p>Ordinary deactivation or deletion skips the kit handoff. Check contact forms, the sitemap and SEO first. Use Kit Settings for verified cleanup.</p></div></td></tr>';
        }
    }

    private static function download( $name, $value ) {
        $json = wp_json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
        if ( false === $json ) {
            wp_die( 'Export failed. No data has been deleted by the export.' );
        }
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="uask-' . sanitize_file_name( $name ) . '-' . gmdate( 'Ymd-His' ) . '.json"' );
        echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    public static function export_review() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized', '', array( 'response' => 403 ) );
        }
        $type = sanitize_key( wp_unslash( $_GET['kind'] ?? '' ) );
        check_admin_referer( 'uask_cleanup_export_' . $type );
        try {
            if ( 'inbox' === $type ) {
                self::download( 'private-inbox', UASK_Cleanup_Review::inbox_export() );
            } elseif ( 'review' === $type ) {
                self::download( 'review', UASK_Cleanup_Review::evidence() );
            }
        } catch ( Throwable $error ) {
            wp_die( esc_html( $error->getMessage() ), 'Export failed', array( 'response' => 500 ) );
        }
        wp_die( 'Invalid export.' );
    }

    /**
     * Render cleanup and recovery controls in Audit and Settings. No changes to wizard or inbox styles.
     */
    public static function render_cleanup_card() {
        $st = self::get_status();
        $job = get_option( self::JOURNAL, array() );
        $pending = self::pending( $job );
        $privacy = UASK_Cleanup_Review::privacy_page();
        $theme = wp_get_theme();
        $can = ! is_multisite() && current_user_can( 'delete_plugins' ) && current_user_can( 'activate_plugins' ) && wp_is_file_mod_allowed( 'uask_cleanup' );
        try {
            $count = UASK_Cleanup_Review::inbox_count();
        } catch ( Throwable $e ) {
            $count = 'unknown';
            $can = false;
        }
        $abandoned_launch = '';
        ?>
        <div class="uask-card uask-cleanup-card" style="margin-top:22px;border-left:4px solid #b45309;">
          <h2>Cleanup and recovery</h2>
          <p>Kit <?php echo esc_html( UASK_VERSION ); ?> · <?php echo esc_html( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ); ?> · Inbox records <?php echo esc_html( (string) $count ); ?></p>
          <p>Keep the full kit if you still use Setup. Keep the writer through Stage 1. Stage 2 keeps the built-in contact form, inbox and IndexNow. Ordinary WordPress deletion skips this process.</p>
          <?php if ( ! $privacy || 'publish' !== $privacy->post_status || $privacy->post_password ) : ?>
            <div class="notice notice-error inline"><p>Privacy Policy needs review. Its public URL is unverified. Stage 3 will stop.
              <a href="<?php echo esc_url( $privacy ? get_edit_post_link( $privacy->ID, 'raw' ) : admin_url( 'options-privacy.php' ) ); ?>">Review the policy</a></p></div>
          <?php endif; ?>
          <?php if ( $job ) : ?>
            <p><strong>Last operation</strong> <?php echo esc_html( $job['stage'] . ' · ' . $job['state'] . ' · ' . $job['updated'] . ' · ' . $job['message'] ); ?></p>
          <?php endif; ?>
          <p>Save the review before removing the audit. It includes content hashes, public URLs, form locations and crawl coverage. Check incomplete results manually. The separate inbox file contains personal information. Store it privately and verify its count.</p>
            <?php if ( class_exists( 'UASK_Contribution' ) ) { UASK_Contribution::shortcuts( false ); } ?>
          <p>
          <?php foreach ( array( 'review' => 'Export review and inventory', 'inbox' => 'Export private inbox' ) as $type => $label ) : ?>
            <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=uask_cleanup_export&kind=' . $type ), 'uask_cleanup_export_' . $type ) ); ?>"><?php echo esc_html( $label ); ?></a>
          <?php endforeach; ?>
          </p>
          <?php if ( ! $can ) : ?>
            <p>Cleanup unavailable. Check single-site mode, permissions, file modifications and inbox access.</p>
          <?php else : ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="uask_cleanup">
              <?php wp_nonce_field( 'uask_cleanup_action' ); ?>
              <p><label><input type="checkbox" name="verified_backup" value="1" required> I verified a private database and files restore point and saved the reports I need.</label></p>
              <?php if ( $pending ) : ?>
                <input type="hidden" name="recovery_id" value="<?php echo esc_attr( $job['id'] ); ?>">
                <p>Previous operation interrupted. Keep the backup. Never overwrite new edits.</p>
                <button class="button button-primary" name="cleanup_stage" value="recover"><?php echo 'committed' === $job['state'] ? ( 'stage3' === $job['stage'] ? 'Confirm full reinstall and cancel the old purge' : 'Retry remaining cleanup' ) : 'Restore staged files'; ?></button>
              <?php else : ?>
                <?php if ( $st['has_setup_files'] ) : ?>
                  <p><button class="button" name="cleanup_stage" value="stage1">1. Remove setup and bundled theme ZIP</button></p>
                <?php endif; ?>
                <p><label><input type="checkbox" name="remove_tools" value="1"> For Stage 2 or 3, remove AI tools, saved provider settings, detector endpoint, setup credentials, scan history and finished writer session mappings. My drafts are saved.</label></p>
                <?php $unsure = get_option( 'uask_writer_pending', array() ); ?>
                <?php
                global $wpdb;
                $abandoned_launch = $wpdb->get_var( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 1", $wpdb->esc_like( 'uask_launch_cats_opt_' ) . '%' ) );
                if ( $abandoned_launch ) :
                ?>
                  <div class="notice notice-warning inline">
                    <p>An unfinished setup launch lock exists (<code><?php echo esc_html( (string) $abandoned_launch ); ?></code>). Resume the wizard if still setting up, or clear it explicitly below after checking Posts &amp; Categories.</p>
                  </div>
                <?php endif; ?>
                <?php if ( $unsure ) : ?>
                  <?php $digest = hash( 'sha256', serialize( $unsure ) ); ?>
                  <?php wp_nonce_field( 'uask_reviewed_' . $digest, 'reviewed_nonce', false ); ?>
                  <div class="notice notice-warning inline">
                    <p>There are <?php echo (int) count( (array) $unsure ); ?> unconfirmed writer saves. Check <a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" target="_blank" rel="noopener">Posts and Drafts</a> with each author. Save recovered text and close their writer tabs. Do not retry an uncertain save as a new article.</p>
                    <p><label><input type="checkbox" name="reviewed_pending" value="<?php echo esc_attr( $digest ); ?>"> I verified every affected draft. Retire these exact reservations only when removing the writer in Stage 2 or 3.</label></p>
                  </div>
                <?php endif; ?>
                <p>External keys, browser sessions and backup copies require separate review. Cleanup cannot revoke a provider key.</p>
                <?php if ( $st['has_setup_files'] || $st['has_audit_files'] ) : ?>
                  <p><button class="button button-primary" name="cleanup_stage" value="stage2">2. Keep the site runtime and inbox</button></p>
                <?php endif; ?>
                <hr>
                <p><strong>Stage 3 removes the regular plugin.</strong> A must-use runtime retains SEO, ad controls, language and the dynamic sitemap with the latest 50 articles. The built-in form, inbox UI and IndexNow stop. Stored messages stay in the database. Replace all built-in form embeds first or stay on Stage 2.</p>
                <p><label><input type="checkbox" name="verified_contact" value="1"> I tested independent contact delivery, reviewed the inbox export and accept the loss of its dashboard.</label></p>
                <p><button class="button" name="cleanup_stage" value="stage3">3. Verify MU runtime and remove regular plugin</button></p>
                <p>Keep the final JSON receipt. If interrupted, check Plugins and the journal before retrying. Restore files, database and the matching MU together if WordPress cannot start.</p>
              <?php endif; ?>
            </form>
          <?php endif; ?>
          <hr>

          <div class="uask-snapshot-box">
            <h3>Pre-Cleanup Configuration Snapshot &amp; 1-Click Restore</h3>
            <p class="description" style="margin-bottom:10px;">The database keeps the last two settings snapshots. The portable download omits private routing, ad code and tracking values. Pasting it merges the included settings. Back up database, uploads and plugin files separately.</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
              <a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_snapshot' ), 'uask_export_snapshot' ) ); ?>">Download portable settings (.json)</a>
              <?php if ( ! empty( get_option( 'uask_pre_cleanup_snapshot' ) ) ) : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                  <input type="hidden" name="action" value="uask_restore_snapshot">
                  <?php wp_nonce_field( 'uask_restore_snapshot' ); ?>
                  <button type="submit" class="button">Restore Last Auto-Saved Snapshot</button>
                  <?php if ( get_option( 'uask_previous_cleanup_snapshot' ) ) : ?>
                    <button type="submit" name="previous_snapshot" value="1" class="button">Restore Previous Snapshot</button>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
            </div>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="uask_restore_snapshot">
              <?php wp_nonce_field( 'uask_restore_snapshot' ); ?>
              <textarea name="snapshot_json" rows="2" class="large-text" placeholder="Optional: paste saved snapshot JSON here to restore..."></textarea>
              <button type="submit" class="button" style="margin-top:6px;">Restore From Pasted JSON</button>
            </form>
          </div>
          <?php if ( class_exists( 'UASK_Independence_Tools' ) ) :
              $ind = UASK_Independence_Tools::measure_dependencies();
              ?>
            <div class="uask-snapshot-box" id="uask-independence-panel" style="margin-top:12px;border-left:4px solid #2563eb;">
              <h3 style="margin-top:0;">Installation Mode &amp; Dependency Check</h3>
              <p style="margin:4px 0 8px;"><strong>Active Mode:</strong> <code><?php echo esc_html( $ind['mode'] ); ?></code> &middot; Theme: <code><?php echo esc_html( $ind['active_theme'] ); ?></code> &middot; Inbox rows: <strong><?php echo (int) $ind['inbox_rows']; ?></strong> &middot; CF7 fallback: <strong><?php echo $ind['cf7_configured'] ? 'Configured' : 'None'; ?></strong></p>
              <p class="description" style="margin:0 0 6px;"><?php echo esc_html( $ind['modes_summary'][ $ind['mode'] ] ?? '' ); ?> All operators remain fully independent offline.</p>
              <?php if ( ! empty( $ind['removal_blockers'] ) ) : ?>
                <ul style="margin:6px 0 0 18px;list-style:disc;font-size:12.5px;color:#92400e;">
                  <?php foreach ( $ind['removal_blockers'] as $blk ) : ?>
                    <li><?php echo esc_html( $blk ); ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
              <?php UASK_Independence_Tools::render_signature_panel(); ?>
            </div>
          <?php endif; ?>
          <?php if ( ! empty( $abandoned_launch ) && $can ) : ?>
            <div class="uask-snapshot-box" style="margin-top:12px;border-left:4px solid #d97706;">
              <h3 style="margin-top:0;">Abandoned Launch Lock Recovery</h3>
              <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="uask_clear_abandoned_launch">
                <?php wp_nonce_field( 'uask_clear_abandoned_launch' ); ?>
                <p><label><input type="checkbox" name="confirm_clear_launch" value="1" required> I reviewed Posts &amp; Categories and want to clear unfinished temporary launch options.</label></p>
                <button type="submit" class="button">Clear Abandoned Launch Lock</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Build portable configuration snapshot across SEO, Design, Redirects, Language & Contact state.
     *
     * @return array
     */
    public static function build_config_snapshot() {
        $locs = function_exists( 'get_nav_menu_locations' ) ? get_nav_menu_locations() : array();
        return array(
            'uask_snapshot_version'   => defined( 'UASK_VERSION' ) ? UASK_VERSION : '2.1.0',
            'saved_at'                => gmdate( 'c' ),
            'uask_seo_settings'       => get_option( 'uask_seo_settings', array() ),
            'uask_design_settings'    => get_option( 'uask_design_settings', array() ),
            'uask_redirects_301'      => get_option( 'uask_redirects_301', array() ),
            'uask_site_language'      => get_option( 'uask_site_language', 'en' ),
            'ap_public_contact_email' => get_option( 'ap_public_contact_email', '' ),
            'nav_menu_locations'      => is_array( $locs ) ? $locs : array(),
        );
    }

    /**
     * Persist pre-cleanup snapshot option automatically before deleting files.
     */
    public static function save_pre_cleanup_snapshot() {
        $previous = get_option( 'uask_pre_cleanup_snapshot' );
        if ( $previous ) {
            self::persist( 'uask_previous_cleanup_snapshot', $previous );
        }
        self::persist( 'uask_pre_cleanup_snapshot', self::build_config_snapshot() );
    }

    /**
     * Apply a validated snapshot array cleanly back into WordPress options.
     *
     * @param array $snap Decoded snapshot array.
     * @return bool
     */
    public static function apply_config_snapshot( $snap ) {
        if ( ! is_array( $snap ) || empty( $snap['uask_snapshot_version'] ) ) {
            return false;
        }
        foreach ( array( 'uask_design_settings', 'uask_seo_settings', 'uask_redirects_301', 'nav_menu_locations' ) as $key ) {
            if ( isset( $snap[ $key ] ) && ( ! is_array( $snap[ $key ] ) || count( $snap[ $key ] ) !== count( array_filter( $snap[ $key ], 'is_scalar' ) ) ) ) {
                return false;
            }
        }
        if ( ! empty( $snap['partial'] ) ) {
            foreach ( array( 'uask_seo_settings', 'uask_design_settings', 'uask_redirects_301' ) as $key ) {
                if ( isset( $snap[ $key ] ) ) {
                    $snap[ $key ] = array_replace( (array) get_option( $key, array() ), $snap[ $key ] );
                }
            }
        }
        if ( isset( $snap['uask_seo_settings'] ) && is_array( $snap['uask_seo_settings'] ) ) {
            $allowed_seo = class_exists( 'UASK_AdSense_SEO' ) ? array_keys( UASK_AdSense_SEO::get_settings( true ) ) : array();
            $clean_seo   = array();
            foreach ( $snap['uask_seo_settings'] as $key => $value ) {
                if ( ! is_scalar( $value ) ) {
                    return false;
                }
                $k = sanitize_key( (string) $key );
                if ( '' === $k || ( ! empty( $allowed_seo ) && ! in_array( $k, $allowed_seo, true ) ) ) {
                    continue;
                }
                if ( 0 === strpos( $k, 'ad_slot_' ) ) {
                    $clean_seo[ $k ] = current_user_can( 'unfiltered_html' ) ? (string) $value : wp_kses_post( (string) $value );
                } elseif ( 'ads_txt_custom' === $k ) {
                    $clean_seo[ $k ] = sanitize_textarea_field( (string) $value );
                } elseif ( 'cf7_shortcode' === $k ) {
                    $cf7_v = trim( sanitize_text_field( (string) $value ) );
                    $clean_seo[ $k ] = preg_match( '~^\[contact-form-7\b[^\]]*\]$~i', $cf7_v ) ? $cf7_v : '';
                } elseif ( 'thin_cat_threshold' === $k ) {
                    $clean_seo[ $k ] = max( 2, min( 6, absint( $value ) ) );
                } elseif ( 'uask_approved_date' === $k ) {
                    $dv = sanitize_text_field( (string) $value );
                    $clean_seo[ $k ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dv ) ? $dv : '';
                } else {
                    $clean_seo[ $k ] = sanitize_text_field( (string) $value );
                }
            }
            update_option( 'uask_seo_settings', $clean_seo );
        }
        if ( isset( $snap['uask_design_settings'] ) && is_array( $snap['uask_design_settings'] ) ) {
            $d                   = $snap['uask_design_settings'];
            $d['cookie_notice']  = 0;
            $d['use_google_cmp'] = 1;
            update_option( 'uask_design_settings', $d );
        }
        if ( isset( $snap['uask_redirects_301'] ) && is_array( $snap['uask_redirects_301'] ) ) {
            $clean_red = array();
            foreach ( array_slice( $snap['uask_redirects_301'], 0, 200, true ) as $rk => $rv ) {
                if ( ! is_scalar( $rv ) ) {
                    continue;
                }
                $from = '/' . trim( sanitize_text_field( (string) $rk ), '/' );
                $to   = wp_validate_redirect( esc_url_raw( trim( (string) $rv ) ), '' );
                if ( '/' !== $from && '' !== $to ) {
                    $clean_red[ $from ] = $to;
                }
            }
            update_option( 'uask_redirects_301', $clean_red, false );
        }
        if ( ! empty( $snap['uask_site_language'] ) ) {
            $lang_v = sanitize_key( (string) $snap['uask_site_language'] );
            $langs  = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array( 'en' => true );
            if ( isset( $langs[ $lang_v ] ) ) {
                update_option( 'uask_site_language', $lang_v );
            }
        }
        if ( isset( $snap['ap_public_contact_email'] ) ) {
            update_option( 'ap_public_contact_email', sanitize_email( (string) $snap['ap_public_contact_email'] ) );
        }
        if ( isset( $snap['nav_menu_locations'] ) && is_array( $snap['nav_menu_locations'] ) && function_exists( 'set_theme_mod' ) ) {
            $clean_nav = array();
            foreach ( $snap['nav_menu_locations'] as $loc => $tid ) {
                $clean_nav[ sanitize_key( (string) $loc ) ] = absint( $tid );
            }
            set_theme_mod( 'nav_menu_locations', $clean_nav );
        }
        return true;
    }

    /**
     * Download JSON configuration snapshot before Stage 1/2/3 cleanup.
     */
    public static function handle_export_snapshot() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_export_snapshot' );
        self::download( 'portable-settings', self::portable_snapshot() );
    }

    /** Keep unknown options, privileged HTML, tracking IDs and private routing out of downloads. */
    private static function portable_snapshot() {
        $data = self::build_config_snapshot();
        $allow = array(
            'enable_auto_ads', 'enable_schema', 'enable_meta_og', 'noindex_thin_archives', 'noindex_author_archives',
            'protect_staff_self_clicks', 'safe_ad_staging', 'ad_limit_recovery', 'redirect_attachments',
            'trim_wp_bloat', 'disable_xmlrpc', 'thin_cat_threshold', 'disable_pingbacks', 'enable_faq_schema',
            'enable_llms_txt', 'prevent_featured_crop', 'auto_webp_upload', 'auto_image_alt', 'ga4_require_consent',
        );
        $data['uask_seo_settings'] = array_map( 'intval', array_intersect_key( (array) $data['uask_seo_settings'], array_flip( $allow ) ) );
        $style = array( 'design_skin', 'home_layout', 'header_style', 'sticky_header', 'show_header_tagline',
            'palette', 'custom_accent', 'font_preset', 'card_style', 'aspect_ratio', 'footer_style', 'show_hero',
            'auto_hide_empty_cats', 'show_breadcrumbs', 'show_toc', 'cookie_notice', 'use_google_cmp' );
        $data['uask_design_settings'] = array_filter( array_intersect_key( (array) $data['uask_design_settings'], array_flip( $style ) ), 'is_scalar' );
        unset( $data['ap_public_contact_email'] );
        $data['partial'] = true;
        foreach ( (array) $data['uask_redirects_301'] as $from => $to ) {
            if ( ! is_string( $to ) || preg_match( '~[?#@]~', $from . $to ) ) {
                unset( $data['uask_redirects_301'][ $from ] );
            }
        }
        return $data;
    }


    /**
     * Explicit operator recovery for an abandoned launch lock (`uask_launch_cats_*`).
     * Never called automatically; requires admin capability, nonce, and explicit confirmation checkbox.
     */
    public static function handle_clear_abandoned_launch() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_clear_abandoned_launch' );
        if ( empty( $_POST['confirm_clear_launch'] ) ) {
            wp_die( 'Confirm abandoned launch cleanup before clearing temporary launch keys.' );
        }
        global $wpdb;
        $names = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like( 'uask_launch_cats_' ) . '%',
                $wpdb->esc_like( 'uask_launch_cats_opt_' ) . '%'
            )
        );
        foreach ( (array) $names as $opt_name ) {
            delete_option( (string) $opt_name );
        }
        wp_safe_redirect( add_query_arg( 'launch_cleared', '1', admin_url( 'admin.php?page=uask-settings' ) ) );
        exit;
    }

    /**
     * Restore either last auto-saved snapshot or pasted snapshot JSON.
     */
    public static function handle_restore_snapshot() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_restore_snapshot' );
        $raw  = trim( (string) wp_unslash( $_POST['snapshot_json'] ?? '' ) );
        $key = ! empty( $_POST['previous_snapshot'] ) ? 'uask_previous_cleanup_snapshot' : 'uask_pre_cleanup_snapshot';
        $snap = '' !== $raw ? json_decode( $raw, true ) : get_option( $key, array() );
        if ( ! self::apply_config_snapshot( $snap ) ) {
            wp_die( 'Invalid configuration snapshot.' );
        }
        wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=uask-settings' ) ) );
        exit;
    }
}
