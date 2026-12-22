<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Staged cleanup & lockdown manager:
 * - Stage 1: Purge Setup Wizard, 14 Niche Blueprints, AI Writer, Logo Generator & Bundled Theme ZIP.
 * - Stage 2: Purge AdSense Audit & Editor Quality Metabox (leaves only pure lean Runtime).
 * - Stage 3: Full Self-Uninstall (migrates shortcodes cleanly, removes transients/plugin folder).
 */
class UASK_Cleanup {

    /**
     * Hook cleanup post handler.
     */
    public static function init() {
        add_action( 'admin_post_uask_cleanup', array( __CLASS__, 'handle_cleanup_action' ) );
        add_action( 'admin_post_uask_export_snapshot', array( __CLASS__, 'handle_export_snapshot' ) );
        add_action( 'admin_post_uask_restore_snapshot', array( __CLASS__, 'handle_restore_snapshot' ) );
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
            'includes/class-precheck-crawler.php',
            'includes/class-content-ops.php',
            'includes/class-post-quality-metabox.php',
            'includes/class-ai-writer.php',
            'includes/class-ai-settings.php',
            'includes/class-article-writer.php',
            'includes/class-ai-scanner.php',
            'assets/article-writer.js',
            'assets/ai-scanner.js',
            'assets/editor-check.js',
            'assets/admin.css',
            'assets',
        );
    }

    /**
     * Check current cleanup status.
     *
     * @return array
     */
    public static function get_status() {
        return array(
            'has_setup_files' => file_exists( UASK_PATH . 'includes/class-setup-wizard.php' ) || file_exists( UASK_PATH . 'bundled/advantage-press.zip' ),
            'has_audit_files' => file_exists( UASK_PATH . 'includes/class-readiness-audit.php' ),
        );
    }

    /**
     * Remove background scan cron hooks, caches, and optional persistent plugin logs on Stage 2/3 cleanup.
     *
     * @param bool $full_uninstall True on Stage 3 uninstall.
     */
    private static function purge_cleanup_state( $full_uninstall = false ) {
        wp_clear_scheduled_hook( 'uask_bg_deepscan_tick' );
        delete_option( 'uask_setup_complete' );
        delete_option( 'uask_deepscan_state' );
        delete_option( 'uask_deepscan_report' );
        delete_transient( 'uask_activation_redirect' );
        delete_transient( 'uask_deepscan_lock' );
        delete_transient( 'uask_ext_net_probe' );
        delete_transient( 'uask_mp_probe' );
        delete_transient( 'uask_bot_parity_probe' );
        delete_transient( 'uask_inbound_link_lookup' );
        delete_transient( 'uask_404_wlock' );
        delete_transient( 'uask_ads_txt_probe' );
        delete_option( 'uask_404_lease' );
        delete_option( 'uask_scan_lease' );
        delete_option( 'uask_writer_lease' );
        delete_option( 'uask_writer_pending' );
        delete_option( 'uask_merge_lease' );
        delete_post_meta_by_key( '_uask_writer_session' );
        if ( $full_uninstall ) {
            delete_option( 'uask_indexnow_log' );
            delete_option( 'uask_404_log' );
            delete_option( 'uask_api_settings' );
            delete_option( 'uask_detector_endpoint' );
            delete_option( 'uask_autopilot_cfg' );
            delete_transient( 'uask_unread_count' );
            delete_transient( 'uask_missed_sched_lock' );
        }
    }

    /**
     * Process cleanup buttons safely.
     */
    public static function handle_cleanup_action() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_cleanup_action' );

        // Plugin files and MU plugins are shared across a network.
        if ( is_multisite() || ! current_user_can( 'delete_plugins' ) || ! wp_is_file_mod_allowed( 'uask_cleanup' ) ) {
            wp_die( 'Cleanup requires a single-site installation and authorization to delete plugin files.' );
        }

        $stage = sanitize_key( wp_unslash( $_POST['cleanup_stage'] ?? '' ) );
        if ( in_array( $stage, array( 'stage2', 'stage3' ), true ) && get_option( 'uask_merge_recovery' ) ) {
            wp_die( 'Finish merge recovery in Content Ops before removing its tools.' );
        }
        if ( 'stage1' === $stage ) {
            self::save_pre_cleanup_snapshot();
            self::delete_whitelisted_paths( self::stage1_paths() );
            delete_option( 'uask_setup_complete' );
            delete_transient( 'uask_activation_redirect' );
            $dest = file_exists( UASK_PATH . 'includes/class-readiness-audit.php' )
                ? admin_url( 'admin.php?page=uask-audit&uask_cleaned=stage1' )
                : admin_url( 'admin.php?page=uask-settings&uask_cleaned=stage1' );
            wp_safe_redirect( $dest );
            exit;
        }

        if ( 'stage2' === $stage ) {
            self::save_pre_cleanup_snapshot();
            self::delete_whitelisted_paths( array_merge( self::stage1_paths(), self::stage2_paths() ) );
            self::purge_cleanup_state( false );
            wp_safe_redirect( admin_url( 'admin.php?page=uask-settings&uask_cleaned=stage2' ) );
            exit;
        }

        if ( 'stage3' === $stage ) {
            if ( ! current_user_can( 'delete_plugins' ) ) {
                wp_die( esc_html__( 'You do not have permission to delete plugins.', 'universal-adsense-kit' ) );
            }

            self::save_pre_cleanup_snapshot();
            $mu_res = self::prepare_pages_before_full_uninstall();
            if ( is_wp_error( $mu_res ) ) {
                wp_die(
                    '<h2>' . esc_html__( 'Stage 3 Uninstall Halted (Zero-Loss Guard)', 'universal-adsense-kit' ) . '</h2><p>' . esc_html( $mu_res->get_error_message() ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=uask-settings' ) ) . '">&larr; ' . esc_html__( 'Return to Settings', 'universal-adsense-kit' ) . '</a></p>',
                    esc_html__( 'Uninstall Guard', 'universal-adsense-kit' ),
                    array( 'response' => 500 )
                );
            }

            // Clean transient/log/API options while keeping uask_pre_cleanup_snapshot & theme options intact.
            self::purge_cleanup_state( true );

            if ( ! empty( $_POST['drop_inbox_table'] ) ) {
                global $wpdb;
                $table = UASK_Contact_Form::table_name();
                $wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            }

            require_once ABSPATH . 'wp-admin/includes/plugin.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            deactivate_plugins( UASK_BASENAME );
            $del = delete_plugins( array( UASK_BASENAME ) );
            if ( true !== $del ) {
                wp_die( is_wp_error( $del ) ? esc_html( $del->get_error_message() ) : 'The runtime is active, but WordPress could not delete the original plugin.' );
            }

            wp_safe_redirect( admin_url( 'plugins.php?deleted=true' ) );
            exit;
        }

        wp_safe_redirect( admin_url( 'admin.php?page=uask-settings' ) );
        exit;
    }

    /**
     * Safely delete whitelisted relative paths inside UASK_PATH only.
     */
    private static function delete_whitelisted_paths( $rel_paths ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
        global $wp_filesystem;

        $base_real = str_replace( '\\', '/', realpath( UASK_PATH ) );
        if ( ! $base_real ) {
            return;
        }

        foreach ( $rel_paths as $rel ) {
            $rel  = ltrim( str_replace( '\\', '/', (string) $rel ), '/' );
            $full = UASK_PATH . $rel;
            if ( ! file_exists( $full ) ) {
                continue;
            }
            $target_real = str_replace( '\\', '/', realpath( $full ) );
            if ( ! $target_real || is_link( $full ) || $target_real !== rtrim( $base_real, '/' ) . '/' . $rel ) {
                continue;
            }

            if ( is_dir( $full ) ) {
                // Never delete unlisted files or traverse a symlink.
                if ( 2 === count( (array) @scandir( $full ) ) ) {
                    @rmdir( $full );
                }
            } else {
                if ( $wp_filesystem ) {
                    $wp_filesystem->delete( $full, false );
                }
                if ( file_exists( $full ) ) {
                    @unlink( $full );
                }
                clearstatcache( true, $full );
                if ( file_exists( $full ) ) {
                    wp_die( 'Cleanup stopped. Could not remove ' . esc_html( $rel ) . '. Check permissions and retry.' );
                }
            }
        }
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
            if ( false === $left || false === $right || $right <= $left || ! function_exists( 'token_get_all' ) ) {
                return '';
            }
            $code = substr( $code, 0, $left ) . substr( $code, $right + strlen( $end ) );
            // Attachment backfill and network probes belong to the removable admin tools.
            $code = preg_replace( '~/\* UASK_TOOL_BEGIN \*/.*?/\* UASK_TOOL_END \*/~s', '', $code );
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
            . "    public static function filter_language_attributes( \$out ) {\n"
            . "        \$l = self::current_lang();\n"
            . "        if ( 'en' === \$l ) return \$out;\n"
            . "        \$all = self::get_supported_languages();\n"
            . "        if ( empty( \$all[ \$l ] ) ) return \$out;\n"
            . "        \$m = \$all[ \$l ];\n"
            . "        \$out = preg_replace( '/lang=\"[^\"]*\"/i', 'lang=\"' . esc_attr( \$m['bcp47'] ) . '\"', \$out );\n"
            . "        if ( ! empty( \$m['rtl'] ) && false === stripos( \$out, 'dir=' ) ) \$out .= ' dir=\"rtl\"';\n"
            . "        return \$out;\n"
            . "    }\n"
            . "    public static function translate_ui( \$default, \$key ) {\n"
            . "        \$dict = self::get_ui_dictionary();\n"
            . "        \$l = self::current_lang();\n"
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
        $out .= "        add_action( 'rss2_head', function() { echo '<link rel=\"hub\" href=\"https://pubsubhubbub.appspot.com/\" />' . \"\\n\"; } );\n";
        $out .= "        add_action( 'atom_head', function() { echo '<link rel=\"hub\" href=\"https://pubsubhubbub.appspot.com/\" />' . \"\\n\"; } );\n";
        $out .= "        add_action( 'transition_post_status', function( \$new_s, \$old_s, \$p ) {\n";
        $out .= "            if ( 'publish' === \$new_s && 'publish' !== \$old_s && \$p && 'post' === \$p->post_type ) {\n";
        $out .= "                foreach ( array_unique( array_filter( array( get_bloginfo( 'rss2_url' ), get_permalink( \$p->ID ) ) ) ) as \$u ) {\n";
        $out .= "                    wp_remote_post( 'https://pubsubhubbub.appspot.com/', array( 'timeout' => 2, 'blocking' => false, 'body' => array( 'hub.mode' => 'publish', 'hub.url' => \$u ) ) );\n";
        $out .= "                }\n";
        $out .= "            }\n";
        $out .= "        }, 10, 3 );\n";
        $out .= "        add_action( 'admin_menu', function() {\n";
        $out .= "            add_options_page( 'AdSense & Ads.txt', 'AdSense & Ads.txt', 'manage_options', 'uask-settings', array( 'UASK_AdSense_SEO', 'render_settings_page' ) );\n";
        $out .= "        } );\n";
        $out .= "    }\n";
        $out .= "}, 5 );\n";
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
     * Deploy MU-plugin and migrate pages/ads.txt safely before Stage 3 deletes plugin files.
     *
     * @return true|WP_Error
     */
    private static function prepare_pages_before_full_uninstall() {
        $mu_code = self::build_mu_runtime_code();
        if ( is_wp_error( $mu_code ) ) {
            return $mu_code;
        }

        $mu_dir = defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : WP_CONTENT_DIR . '/mu-plugins';
        if ( ! is_dir( $mu_dir ) ) {
            wp_mkdir_p( $mu_dir );
        }
        if ( ! is_dir( $mu_dir ) || ! is_writable( $mu_dir ) ) {
            return new WP_Error(
                'uask_mu_unwritable',
                sprintf(
                    /* translators: %s: mu-plugins directory path */
                    __( 'Stage 3 aborted: %s is not writable, so Schema/OG/Ad Slots/Sitemap filters could not be preserved. Make wp-content/mu-plugins writable or use Stage 2 Lockdown instead.', 'universal-adsense-kit' ),
                    $mu_dir
                )
            );
        }

        $mu_file = rtrim( $mu_dir, '/\\' ) . '/uask-runtime.php';
        if ( is_link( $mu_file ) || ( file_exists( $mu_file ) && false === strpos( (string) @file_get_contents( $mu_file, false, null, 0, 512 ), 'AdVantage Press Lean Runtime' ) ) ) {
            return new WP_Error( 'uask_mu_conflict', 'An unrelated runtime file exists. Stage 3 stopped.' );
        }
        $tmp = @tempnam( $mu_dir, 'uask-' );
        if ( ! $tmp || realpath( dirname( $tmp ) ) !== realpath( $mu_dir )
            || strlen( $mu_code ) !== @file_put_contents( $tmp, $mu_code, LOCK_EX )
            || @file_get_contents( $tmp ) !== $mu_code
            || ! @chmod( $tmp, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 )
            || ! @rename( $tmp, $mu_file ) ) {
            if ( $tmp ) {
                @unlink( $tmp );
            }
            return new WP_Error( 'uask_mu_write_fail', __( 'Stage 3 aborted: failed writing wp-content/mu-plugins/uask-runtime.php.', 'universal-adsense-kit' ) );
        }

        $seo      = UASK_AdSense_SEO::get_settings();
        $email    = sanitize_email( (string) ( $seo['public_contact_email'] ?: get_option( 'ap_public_contact_email', '' ) ?: get_option( 'admin_email' ) ) );
        $cf7_code = trim( (string) ( $seo['cf7_shortcode'] ?? '' ) );

        $contact = get_page_by_path( 'contact-us' );
        if ( $contact && false !== strpos( $contact->post_content, '[uask_contact_form]' ) ) {
            $replacement = ( ! empty( $seo['use_cf7_instead'] ) && '' !== $cf7_code )
                ? $cf7_code
                : '<p><strong>Email:</strong> <a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></p>';
            $updated = wp_update_post( wp_slash( array(
                'ID'           => $contact->ID,
                'post_content' => str_replace( '[uask_contact_form]', $replacement, $contact->post_content ),
            ) ), true );
            if ( is_wp_error( $updated ) ) {
                return $updated;
            }
        }

        $sitemap = get_page_by_path( 'html-sitemap' );
        if ( $sitemap && false !== strpos( $sitemap->post_content, '[uask_sitemap]' ) ) {
            $static_html = UASK_AdSense_SEO::render_html_sitemap();
            $updated = wp_update_post( wp_slash( array(
                'ID'           => $sitemap->ID,
                'post_content' => str_replace( '[uask_sitemap]', $static_html, $sitemap->post_content ),
            ) ), true );
            if ( is_wp_error( $updated ) ) {
                return $updated;
            }
        }

        // Persist critical AdSense / SEO verification rules so Stage 3 plugin removal NEVER drops ads.txt or meta tag.
        // Preserve merged ads.txt cleanly and store theme fallback option as backup.
        UASK_AdSense_SEO::sync_ads_txt_file( $seo );
        $pub = UASK_AdSense_SEO::normalize_pub_id( $seo['adsense_pub_id'] ?? '' );

        update_option( 'ap_standalone_seo', array(
            'pub_id'                  => $pub,
            'enable_auto_ads'         => ! empty( $seo['enable_auto_ads'] ) ? 1 : 0,
            'noindex_thin_archives'   => ! empty( $seo['noindex_thin_archives'] ) ? 1 : 0,
            'noindex_author_archives' => ! empty( $seo['noindex_author_archives'] ) ? 1 : 0,
            'redirect_attachments'    => ! empty( $seo['redirect_attachments'] ) ? 1 : 0,
        ) );

        return true;
    }

    /**
     * Render cleanup & lockdown card in Audit and Settings screens.
     */
    public static function render_cleanup_card() {
        $st = self::get_status();
        ?>
        <div class="uask-card uask-cleanup-card" style="margin-top:22px;border-left:4px solid #b45309;">
          <h2><?php esc_html_e( 'Post-Setup Cleanup & Footprint Removal (Before Applying to AdSense)', 'universal-adsense-kit' ); ?></h2>
          <p class="description">
            <?php esc_html_e( 'Once your site setup is finished, remove the Setup Wizard, 14 Niche Blueprints, AI Writer, Logo Generator, and Bundled Theme ZIP so no template/demo setup code sits on your live sites.', 'universal-adsense-kit' ); ?>
          </p>

          <?php if ( isset( $_GET['uask_cleaned'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
            <div class="notice notice-success inline" style="margin:10px 0;"><p>
              <?php
              $c = sanitize_key( wp_unslash( $_GET['uask_cleaned'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
              echo ( 'stage1' === $c )
                  ? esc_html__( 'Stage 1 complete: Setup Wizard, Niche Blueprints, Logo Builder, and Bundled Theme ZIP have been deleted from this site (Article Writer & Scanner remain active until Stage 2).', 'universal-adsense-kit' )
                  : esc_html__( 'Stage 2 Lockdown complete: AI Writer/Scanner, Audit & Editor Checker files deleted. Only the lean production runtime (Contact Form, ads.txt, Schema, IndexNow, Languages) remains.', 'universal-adsense-kit' );
              ?>
            </p></div>
          <?php endif; ?>

          <div class="uask-tools-btn-row">
            <?php if ( $st['has_setup_files'] ) : ?>
              <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Delete Setup Wizard, 14 Niche Blueprints and bundled theme ZIP? The AI Writer stays until Stage 2. Your created pages, categories, logo, and design settings stay intact.');">
                <input type="hidden" name="action" value="uask_cleanup">
                <input type="hidden" name="cleanup_stage" value="stage1">
                <?php wp_nonce_field( 'uask_cleanup_action' ); ?>
                <button type="submit" class="button button-secondary">
                  1. Delete Setup Wizard, Blueprints &amp; Bundled ZIP (Keep Audit + Runtime)
                </button>
              </form>
            <?php else : ?>
              <span class="uask-pill uask-pill-ok" style="align-self:center;">Stage 1 Setup Files Removed</span>
            <?php endif; ?>

            <?php if ( $st['has_audit_files'] ) : ?>
              <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Final Lockdown: Delete Audit & Setup files and keep ONLY the ultra-lean live runtime (Contact Form, ads.txt, Schema, IndexNow, Languages)?');">
                <input type="hidden" name="action" value="uask_cleanup">
                <input type="hidden" name="cleanup_stage" value="stage2">
                <?php wp_nonce_field( 'uask_cleanup_action' ); ?>
                <button type="submit" class="button button-primary">
                  2. Final Pre-Approval Lockdown (Keep Lean Runtime Only — Recommended)
                </button>
              </form>
            <?php else : ?>
              <span class="uask-pill uask-pill-ok" style="align-self:center;">Stage 2 Lockdown Active (Lean Runtime Only)</span>
            <?php endif; ?>
          </div>

          <hr>
          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uask-cleanup-stage3-row" onsubmit="return confirm('Completely deactivate and DELETE the entire Universal AdSense Kit plugin from this site? Your Theme, Pages, Categories, and Logo remain, while [uask_contact_form] and [uask_sitemap] will be converted automatically.');">
            <input type="hidden" name="action" value="uask_cleanup">
            <input type="hidden" name="cleanup_stage" value="stage3">
            <?php wp_nonce_field( 'uask_cleanup_action' ); ?>
            <label style="margin:0;">
              <input type="checkbox" name="drop_inbox_table" value="1"> Also drop stored Contact Inbox table
            </label>
            <button type="submit" class="button" style="color:#b91c1c;border-color:#fca5a5;">
              3. Install MU Runtime &amp; Delete Plugin Folder
            </button>
          </form>

          <hr>
          <div class="uask-snapshot-box">
            <h3>Pre-Cleanup Configuration Snapshot &amp; 1-Click Restore</h3>
            <p class="description" style="margin-bottom:10px;">Automatically saved in database before any Stage 1/2/3 cleanup. Export or paste JSON below to restore SEO, Design, Redirects, Language, Contact &amp; Menu mappings.</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
              <a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_snapshot' ), 'uask_export_snapshot' ) ); ?>">Download Pre-Cleanup Config Snapshot (.json)</a>
              <?php if ( ! empty( get_option( 'uask_pre_cleanup_snapshot' ) ) ) : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                  <input type="hidden" name="action" value="uask_restore_snapshot">
                  <?php wp_nonce_field( 'uask_restore_snapshot' ); ?>
                  <button type="submit" class="button">Restore Last Auto-Saved Snapshot</button>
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
        update_option( 'uask_pre_cleanup_snapshot', self::build_config_snapshot(), false );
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
        if ( isset( $snap['uask_seo_settings'] ) && is_array( $snap['uask_seo_settings'] ) ) {
            foreach ( $snap['uask_seo_settings'] as $key => $value ) {
                if ( ! is_scalar( $value ) ) {
                    return false;
                }
                if ( 0 === strpos( $key, 'ad_slot_' ) && ! current_user_can( 'unfiltered_html' ) ) {
                    $snap['uask_seo_settings'][ $key ] = wp_kses_post( (string) $value );
                }
            }
            update_option( 'uask_seo_settings', $snap['uask_seo_settings'] );
        }
        if ( isset( $snap['uask_design_settings'] ) && is_array( $snap['uask_design_settings'] ) ) {
            $d                   = $snap['uask_design_settings'];
            $d['cookie_notice']  = 0;
            $d['use_google_cmp'] = 1;
            update_option( 'uask_design_settings', $d );
        }
        if ( isset( $snap['uask_redirects_301'] ) && is_array( $snap['uask_redirects_301'] ) ) {
            update_option( 'uask_redirects_301', $snap['uask_redirects_301'] );
        }
        if ( ! empty( $snap['uask_site_language'] ) ) {
            update_option( 'uask_site_language', sanitize_key( (string) $snap['uask_site_language'] ) );
        }
        if ( ! empty( $snap['ap_public_contact_email'] ) ) {
            update_option( 'ap_public_contact_email', sanitize_email( (string) $snap['ap_public_contact_email'] ) );
        }
        if ( isset( $snap['nav_menu_locations'] ) && is_array( $snap['nav_menu_locations'] ) && function_exists( 'set_theme_mod' ) ) {
            set_theme_mod( 'nav_menu_locations', $snap['nav_menu_locations'] );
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
        $host = sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="uask-snapshot-' . $host . '.json"' );
        echo wp_json_encode( self::build_config_snapshot(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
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
        $snap = '' !== $raw ? json_decode( $raw, true ) : get_option( 'uask_pre_cleanup_snapshot', array() );
        if ( ! self::apply_config_snapshot( $snap ) ) {
            wp_die( 'Invalid configuration snapshot.' );
        }
        wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=uask-settings' ) ) );
        exit;
    }
}
