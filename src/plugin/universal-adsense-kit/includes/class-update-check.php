<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Temporary Upgrade & Migration Menu ("Update Check").
 * Built for sites upgrading from older Universal AdSense Kit versions:
 * scans old options, theme version, legacy MU file, trust pages, leftover placeholders,
 * orphan crons, and Site Kit coexistence — and offers snapshot-backed 1-click safe fixes.
 *
 * Removed cleanly during Stage 2 Lockdown (0 bytes in Stage 3 MU runtime).
 * Never deletes other plugins (e.g., Site Kit, FluentSMTP, LiteSpeed Cache), posts, media, or themes.
 */
class UASK_Update_Check {

    const SNAPSHOT_OPT = 'uask_pre_update_snapshot';
    const VER_OPT      = 'uask_last_version';
    const DISMISS_OPT  = 'uask_update_notice_dismissed';

    /**
     * Register temporary menu, handlers, and gentle upgrade notice.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 25 );
        add_action( 'admin_post_uask_run_update_fix', array( __CLASS__, 'handle_apply_fixes' ) );
        add_action( 'admin_post_uask_restore_update_snapshot', array( __CLASS__, 'handle_restore_snapshot' ) );
        add_action( 'admin_post_uask_dismiss_update_notice', array( __CLASS__, 'handle_dismiss_notice' ) );
        add_action( 'admin_notices', array( __CLASS__, 'maybe_show_upgrade_notice' ) );
    }

    /**
     * Register temporary submenu under Universal Kit.
     */
    public static function register_menu() {
        $parent = class_exists( 'UASK_Plugin' ) ? UASK_Plugin::get_parent_menu_slug() : 'universal-adsense-kit';
        add_submenu_page(
            $parent,
            __( 'Update Check & Migration', 'universal-adsense-kit' ),
            __( 'Update Check', 'universal-adsense-kit' ),
            'manage_options',
            'uask-update-check',
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * Show one-time dismissible notice when an already-configured site was upgraded.
     */
    public static function maybe_show_upgrade_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $page = sanitize_key( (string) ( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( 'uask-update-check' === $page ) {
            return;
        }
        $setup_done = get_option( 'uask_setup_complete', array() );
        $has_old    = ! empty( $setup_done ) || ! empty( get_option( 'uask_seo_settings', array() ) ) || ! empty( get_option( 'uask_design_settings', array() ) );
        if ( ! $has_old ) {
            return;
        }
        $last = (string) get_option( self::VER_OPT, '' );
        if ( version_compare( $last, UASK_VERSION, '>=' ) ) {
            return;
        }
        if ( (string) get_option( self::DISMISS_OPT, '' ) === UASK_VERSION ) {
            return;
        }
        $check_url   = admin_url( 'admin.php?page=uask-update-check' );
        $dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=uask_dismiss_update_notice' ), 'uask_dismiss_update_notice' );
        ?>
        <div class="notice notice-warning">
          <p>
            <strong><?php esc_html_e( 'Universal AdSense Kit:', 'universal-adsense-kit' ); ?></strong>
            <?php printf( esc_html__( 'Plugin updated to v%s. Run the temporary Update Check to detect missing new settings, old theme version, or legacy defaults and fix them safely.', 'universal-adsense-kit' ), esc_html( UASK_VERSION ) ); ?>
            <a class="button button-primary" style="margin-left:8px;" href="<?php echo esc_url( $check_url ); ?>"><?php esc_html_e( 'Open Update Check', 'universal-adsense-kit' ); ?></a>
            <a class="button" style="margin-left:4px;" href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'universal-adsense-kit' ); ?></a>
          </p>
        </div>
        <?php
    }

    /**
     * Dismiss upgrade banner cleanly for current plugin version.
     */
    public static function handle_dismiss_notice() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Forbidden', 'universal-adsense-kit' ) );
        }
        check_admin_referer( 'uask_dismiss_update_notice' );
        update_option( self::DISMISS_OPT, UASK_VERSION, false );
        wp_safe_redirect( admin_url( 'index.php' ) );
        exit;
    }

    /**
     * Read-only diagnostic scan comparing live site against current plugin version standards.
     *
     * @return array
     */
    public static function run_scan() {
        global $wpdb;

        $rows     = array();
        $seo      = (array) get_option( 'uask_seo_settings', array() );
        $design   = (array) get_option( 'uask_design_settings', array() );
        $profile  = (array) get_option( 'uask_site_profile', array() );
        $lang     = class_exists( 'UASK_Languages' ) ? (string) UASK_Languages::current_lang() : (string) get_option( 'uask_site_language', 'en' );
        $api      = (array) get_option( 'uask_api_settings', array() );
        $last_ver = (string) get_option( self::VER_OPT, '' );

        $add = static function ( $id, $group, $label, $status, $detail, $fix_key = '' ) use ( &$rows ) {
            $rows[] = array(
                'id'      => $id,
                'group'   => $group,
                'label'   => $label,
                'status'  => $status, // pass | fix | warn | info
                'detail'  => $detail,
                'fix_key' => $fix_key,
            );
        };

        // 1. Plugin & Bundled Theme Versions
        $prev_label = '' !== $last_ver ? "v{$last_ver}" : 'older / pre-3.2.8 (unrecorded)';
        $add(
            'plugin_version',
            'Version & Theme',
            'Plugin Version Sync',
            version_compare( $last_ver, UASK_VERSION, '>=' ) ? 'pass' : 'fix',
            "Active plugin: v" . UASK_VERSION . " | Previous synced record: {$prev_label}.",
            'fix_profile_api'
        );

        $parent_theme  = wp_get_theme( 'advantage-press' );
        $active_slug   = get_stylesheet();
        $template_slug = get_template();
        $has_zip       = class_exists( 'UASK_Theme_Installer' ) && file_exists( UASK_Theme_Installer::bundled_zip_path() );
        $theme_old     = $parent_theme->exists() && version_compare( (string) $parent_theme->get( 'Version' ), UASK_VERSION, '<' );
        if ( 'advantage-press' === $template_slug ) {
            $tver = (string) $parent_theme->get( 'Version' );
            if ( $theme_old && $has_zip ) {
                $child_note = ( 'advantage-press-child' === $active_slug ) ? ' (child theme will stay active)' : '';
                $add( 'theme_sync', 'Version & Theme', 'AdVantage Press Theme Version', 'fix', "Installed parent theme is v{$tver}, bundled is v" . UASK_VERSION . "{$child_note}. Theme mods & custom logo are backed up before updating.", 'fix_update_theme' );
            } else {
                $add( 'theme_sync', 'Version & Theme', 'AdVantage Press Theme Version', 'pass', "AdVantage Press v{$tver} is up to date." );
            }
        } else {
            $add( 'theme_sync', 'Version & Theme', 'Active Theme', 'info', "Site uses '{$active_slug}' (not AdVantage Press). No theme overwrite will run." );
        }

        // 2. Legacy Stage 3 MU Runtime coexistence check
        $mu_file = defined( 'WPMU_PLUGIN_DIR' ) ? trailingslashit( WPMU_PLUGIN_DIR ) . 'uask-runtime.php' : WP_CONTENT_DIR . '/mu-plugins/uask-runtime.php';
        if ( file_exists( $mu_file ) ) {
            $mu_sha = @hash_file( 'sha256', $mu_file ) ?: 'unknown';
            $add( 'legacy_mu', 'Version & Theme', 'Legacy MU Runtime Found', 'fix', 'Old wp-content/mu-plugins/uask-runtime.php detected (sha256: ' . substr( $mu_sha, 0, 12 ) . '...). Back it up and move it out of mu-plugins before running full tools.' );
        } else {
            $add( 'legacy_mu', 'Version & Theme', 'No Conflicting MU Runtime', 'pass', 'No legacy uask-runtime.php inside mu-plugins/.' );
        }

        // 3. SEO & CMP Migration
        $seo_missing = array();
        foreach ( array( 'enable_schema', 'enable_meta_og', 'enable_llms_txt', 'prevent_featured_crop', 'noindex_thin_archives', 'noindex_author_archives', 'redirect_attachments', 'trim_wp_bloat', 'use_google_cmp', 'cookie_notice' ) as $sk ) {
            if ( ! array_key_exists( $sk, $seo ) ) {
                $seo_missing[] = $sk;
            }
        }
        $bad_cmp_seo = ! empty( $seo['cookie_notice'] ) || ( array_key_exists( 'use_google_cmp', $seo ) && empty( $seo['use_google_cmp'] ) );
        if ( ! empty( $seo_missing ) || $bad_cmp_seo ) {
            $parts = array();
            if ( ! empty( $seo_missing ) ) {
                $parts[] = 'Missing keys: ' . implode( ', ', $seo_missing );
            }
            if ( $bad_cmp_seo ) {
                $parts[] = 'Custom cookie banner / non-Google CMP detected (can cause duplicate consent banners)';
            }
            $add( 'seo_cmp_migration', 'SEO & Design Defaults', 'SEO / CMP New Defaults', 'fix', implode( ' | ', $parts ), 'fix_seo_cmp' );
        } else {
            $add( 'seo_cmp_migration', 'SEO & Design Defaults', 'SEO / CMP New Defaults', 'pass', 'All modern SEO, /llms.txt, and Google CMP defaults are present.' );
        }

        if ( ! empty( $seo['auto_webp_upload'] ) || ! empty( $seo['auto_image_alt'] ) ) {
            $on = array();
            if ( ! empty( $seo['auto_webp_upload'] ) ) {
                $on[] = 'Auto-WebP';
            }
            if ( ! empty( $seo['auto_image_alt'] ) ) {
                $on[] = 'Auto-ALT';
            }
            $add( 'media_old_defaults', 'SEO & Design Defaults', 'Auto-WebP / Auto-ALT Active', 'warn', implode( ' & ', $on ) . ' currently ON (v3.2.x defaults are OFF so logos/screenshots & explicit empty alt="" stay untouched). Optional reset checkbox below.', 'fix_media_defaults' );
        } else {
            $add( 'media_old_defaults', 'SEO & Design Defaults', 'Auto-WebP / Auto-ALT Defaults', 'pass', 'Safe opt-in defaults active (OFF unless intentionally enabled).' );
        }

        // 4. Design Engine v3 Migration
        $design_missing = array();
        foreach ( array( 'design_skin', 'palette', 'font_preset', 'header_style', 'footer_style', 'home_layout', 'single_layout', 'archive_layout', 'reading_width', 'type_scale', 'show_hero', 'cookie_notice', 'use_google_cmp' ) as $dk ) {
            if ( ! array_key_exists( $dk, $design ) ) {
                $design_missing[] = $dk;
            }
        }
        $bad_cmp_design = ! empty( $design['cookie_notice'] ) || ( array_key_exists( 'use_google_cmp', $design ) && empty( $design['use_google_cmp'] ) );
        if ( ! empty( $design_missing ) || $bad_cmp_design ) {
            $add( 'design_defaults', 'SEO & Design Defaults', 'Design v3 Settings Keys', 'fix', ( ! empty( $design_missing ) ? 'Missing: ' . implode( ', ', $design_missing ) : 'Google CMP flag mismatch in design settings' ) . '.', 'fix_design_defaults' );
        } else {
            $add( 'design_defaults', 'SEO & Design Defaults', 'Design v3 Settings Keys', 'pass', 'All Design Engine v3 keys and Google CMP flags are synced.' );
        }

        if ( ! empty( $design['show_hero'] ) ) {
            $add( 'old_hero_on', 'SEO & Design Defaults', 'Header .ap-hero Banner Active', 'warn', 'Old .ap-hero banner box is ON (new default is OFF: show_hero=0). Use optional checkbox below if you want it hidden.', 'fix_hero_off' );
        } else {
            $add( 'old_hero_on', 'SEO & Design Defaults', 'Header .ap-hero Banner', 'pass', 'Hidden by default (show_hero=0).' );
        }

        // 5. Site Profile, Language & API Keys
        $prof_missing = array();
        foreach ( array( 'niche', 'audience', 'country' ) as $pk ) {
            if ( empty( $profile[ $pk ] ) ) {
                $prof_missing[] = $pk;
            }
        }
        if ( ! empty( $prof_missing ) ) {
            $add( 'site_profile', 'Profile & AI Settings', 'Site Profile Completeness', 'warn', 'Missing profile fields: ' . implode( ', ', $prof_missing ) . ' (recommended for AI Article Writer & /llms.txt context).' );
        } else {
            $add( 'site_profile', 'Profile & AI Settings', 'Site Profile Completeness', 'pass', "Niche: {$profile['niche']} | Lang: {$lang}." );
        }

        $has_masked = false;
        foreach ( array( 'cerebras_key', 'groq_key', 'openrouter_key', 'gemini_key', 'openai_key' ) as $ak ) {
            if ( isset( $api[ $ak ] ) && is_string( $api[ $ak ] ) && false !== strpos( $api[ $ak ], '*' ) ) {
                $has_masked = true;
            }
        }
        if ( $has_masked ) {
            $add( 'api_keys_state', 'Profile & AI Settings', 'API Key Integrity', 'fix', 'At least one saved API key contains "*" placeholder characters. Re-enter it in AI & Detector APIs.' );
        } elseif ( ! isset( $api['auto_fallback'] ) ) {
            $add( 'api_keys_state', 'Profile & AI Settings', 'AI Auto-Failover Flag', 'fix', 'New auto_fallback setting missing (recommended ON: cerebras -> groq -> openrouter -> gemini).', 'fix_profile_api' );
        } else {
            $add( 'api_keys_state', 'Profile & AI Settings', 'AI Settings Integrity', 'pass', 'No masked keys found; auto_fallback configured.' );
        }

        // 6. Trust Pages Check
        $required_pages = array(
            'privacy-policy'   => 'Privacy Policy',
            'about-us'         => 'About Us',
            'contact-us'       => 'Contact Us',
            'editorial-policy' => 'Editorial Policy',
        );
        $missing_pages = array();
        $draft_pages   = array();
        foreach ( $required_pages as $slug => $label ) {
            $pg = get_page_by_path( $slug );
            if ( ! $pg && 'contact-us' === $slug ) {
                $pg = get_page_by_path( 'contact' );
            }
            if ( ! $pg && 'about-us' === $slug ) {
                $pg = get_page_by_path( 'about' );
            }
            if ( ! $pg ) {
                $missing_pages[] = $label;
            } elseif ( 'publish' !== $pg->post_status ) {
                $draft_pages[] = $label . " ({$pg->post_status})";
            }
        }
        if ( ! empty( $missing_pages ) || ! empty( $draft_pages ) ) {
            $msg = array();
            if ( ! empty( $missing_pages ) ) {
                $msg[] = 'Missing: ' . implode( ', ', $missing_pages );
            }
            if ( ! empty( $draft_pages ) ) {
                $msg[] = 'Not published: ' . implode( ', ', $draft_pages );
            }
            $add( 'trust_pages', 'Content & Site Health', 'Required Trust Pages', 'fix', implode( ' | ', $msg ) . '. Check Pages -> All Pages.' );
        } else {
            $add( 'trust_pages', 'Content & Site Health', 'Required Trust Pages', 'pass', 'Privacy Policy, About Us, Contact Us, and Editorial Policy are all published.' );
        }

        // 7. Content Depth, Leftover Placeholders & Meta Descriptions
        $pub_count = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
        if ( $pub_count >= 30 ) {
            $add( 'post_depth', 'Content & Site Health', 'Published Articles (Owner Strategy 30+)', 'pass', "{$pub_count} published articles." );
        } elseif ( $pub_count >= 15 ) {
            $add( 'post_depth', 'Content & Site Health', 'Published Articles (ADVISORY)', 'warn', "{$pub_count} published articles (15-article minimum ADVISORY met; owner strategy target is 30-42 x 1,400 words)." );
        } else {
            $add( 'post_depth', 'Content & Site Health', 'Published Articles (ADVISORY)', 'warn', "{$pub_count} published articles (ADVISORY: build genuine content toward 30+ before applying)." );
        }

        $ph_posts = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT ID) FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish' AND (post_content LIKE '%[VERIFY%' OR post_content LIKE '%[ADD YOUR OWN%')" );
        if ( $ph_posts > 0 ) {
            $add( 'placeholders', 'Content & Site Health', 'Leftover Draft Placeholders', 'fix', "{$ph_posts} published post(s) still contain [VERIFY] or [ADD YOUR OWN] placeholders." );
        } else {
            $add( 'placeholders', 'Content & Site Health', 'Leftover Draft Placeholders', 'pass', '0 published posts contain [VERIFY] or [ADD YOUR OWN].' );
        }

        $no_meta = (int) $wpdb->get_var( "SELECT COUNT(p.ID) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON (p.ID = m.post_id AND m.meta_key = '_uask_meta_desc' AND m.meta_value <> '') WHERE p.post_type='post' AND p.post_status='publish' AND m.meta_id IS NULL" );
        if ( $no_meta > 0 ) {
            $add( 'missing_meta', 'Content & Site Health', 'Posts Missing Meta Description', 'warn', "{$no_meta} published post(s) have no custom _uask_meta_desc (excerpt fallback runs automatically)." );
        } else {
            $add( 'missing_meta', 'Content & Site Health', 'Meta Descriptions', 'pass', 'All published posts have custom meta descriptions.' );
        }

        // 8. Technical Basics & Site Kit Coexistence
        $perm = (string) get_option( 'permalink_structure', '' );
        $add( 'permalinks', 'Technical & Site Kit', 'Pretty Permalinks', '' !== $perm ? 'pass' : 'fix', '' !== $perm ? "Structure: {$perm}" : 'Plain ?p= permalinks active — switch to /%postname%/ in Settings -> Permalinks.', 'fix_flush_rewrites' );

        $blog_pub = (int) get_option( 'blog_public', 1 );
        $add( 'blog_public', 'Technical & Site Kit', 'Search Engine Visibility', 1 === $blog_pub ? 'pass' : 'fix', 1 === $blog_pub ? 'Site is indexable (blog_public=1).' : 'Site is discouraging search engines (Settings -> Reading)!' );

        $site_kit = class_exists( 'UASK_AdSense_SEO' ) && method_exists( 'UASK_AdSense_SEO', 'has_site_kit_active' ) && UASK_AdSense_SEO::has_site_kit_active();
        if ( $site_kit ) {
            $dup_ads = ! empty( $seo['inject_auto_ads'] );
            $add( 'site_kit', 'Technical & Site Kit', 'Google Site Kit Detected', $dup_ads ? 'warn' : 'pass', $dup_ads ? 'Site Kit is active AND UASK Auto Ads injection is ON — turn one OFF to avoid duplicate AdSense tags.' : 'Site Kit is active. Deleting Universal AdSense Kit via Plugins -> Delete will NEVER delete Site Kit or any other plugin.' );
        } else {
            $add( 'site_kit', 'Technical & Site Kit', 'Site Kit & Safe Delete Guarantee', 'info', 'Site Kit not installed yet. When ready to apply, install Site Kit first, then safely deactivate & delete Universal AdSense Kit (other plugins, posts, media & theme stay untouched).' );
        }

        // 9. Orphan Crons, Recovery Locks & Dynamic Transients
        $orphan_cron = wp_next_scheduled( 'uask_bg_deepscan_tick' );
        $stale_tr    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_uask\_aw\_intlinks\_%' OR option_name LIKE '\_transient\_uask\_mu\_ws\_%' OR option_name LIKE '\_transient\_uask\_cf\_rate\_%'" );
        $has_merge   = (bool) get_option( 'uask_merge_recovery', false );
        $has_writer  = (bool) get_option( 'uask_writer_pending', false );
        if ( $orphan_cron || $stale_tr > 0 || $has_merge || $has_writer ) {
            $bits = array();
            if ( $orphan_cron ) {
                $bits[] = 'scheduled uask_bg_deepscan_tick cron';
            }
            if ( $stale_tr > 0 ) {
                $bits[] = "{$stale_tr} cached transient(s)";
            }
            if ( $has_merge ) {
                $bits[] = 'pending uask_merge_recovery lock (resolve in Content Ops first)';
            }
            if ( $has_writer ) {
                $bits[] = 'pending uask_writer_pending draft lock';
            }
            $add( 'stale_state', 'Technical & Site Kit', 'Stale Caches & Background Locks', 'warn', implode( ' | ', $bits ), ( $orphan_cron || $stale_tr > 0 ) ? 'fix_stale_state' : '' );
        } else {
            $add( 'stale_state', 'Technical & Site Kit', 'Stale Caches & Crons', 'pass', 'No stale caches, orphan crons, or pending locks found.' );
        }

        $counts = array( 'pass' => 0, 'fix' => 0, 'warn' => 0, 'info' => 0 );
        foreach ( $rows as $r ) {
            $counts[ $r['status'] ] = ( $counts[ $r['status'] ] ?? 0 ) + 1;
        }
        return array( 'rows' => $rows, 'counts' => $counts, 'theme_old' => $theme_old && $has_zip );
    }

    /**
     * Save a pre-update rollback snapshot and apply selected safe migration fixes.
     *
     * @param array $selected Fix keys enabled by administrator.
     * @return array Summary of applied actions and errors.
     */
    public static function apply_fixes( $selected ) {
        global $wpdb;
        $selected = array_map( 'sanitize_key', (array) $selected );

        // Always record rollback snapshot before any modification.
        $snapshot = array(
            'saved_at'   => gmdate( 'c' ),
            'version'    => UASK_VERSION,
            'last_ver'   => get_option( self::VER_OPT, '' ),
            'seo'        => get_option( 'uask_seo_settings', null ),
            'design'     => get_option( 'uask_design_settings', null ),
            'api'        => get_option( 'uask_api_settings', null ),
            'theme_mods' => get_option( 'theme_mods_advantage-press', null ),
        );
        update_option( self::SNAPSHOT_OPT, $snapshot, false );

        $applied = array();
        $errors  = array();

        if ( in_array( 'fix_seo_cmp', $selected, true ) ) {
            $seo      = (array) get_option( 'uask_seo_settings', array() );
            $defaults = array(
                'enable_schema'           => 1,
                'enable_meta_og'          => 1,
                'enable_llms_txt'         => 1,
                'prevent_featured_crop'   => 1,
                'noindex_thin_archives'   => 1,
                'noindex_author_archives' => 1,
                'redirect_attachments'    => 1,
                'trim_wp_bloat'           => 1,
                'enable_faq_schema'       => 0,
            );
            foreach ( $defaults as $k => $v ) {
                if ( ! array_key_exists( $k, $seo ) ) {
                    $seo[ $k ] = $v;
                }
            }
            $seo['cookie_notice']  = 0;
            $seo['use_google_cmp'] = 1;
            update_option( 'uask_seo_settings', $seo );
            $applied[] = 'SEO & Google CMP defaults synced';
        }

        if ( in_array( 'fix_media_defaults', $selected, true ) ) {
            $seo                     = (array) get_option( 'uask_seo_settings', array() );
            $seo['auto_webp_upload'] = 0;
            $seo['auto_image_alt']   = 0;
            update_option( 'uask_seo_settings', $seo );
            $applied[] = 'Auto-WebP & Auto-ALT reset to safe OFF defaults';
        }

        if ( in_array( 'fix_design_defaults', $selected, true ) ) {
            $design   = (array) get_option( 'uask_design_settings', array() );
            $defaults = array(
                'design_skin'    => 'clean-editorial',
                'palette'        => 'royal-navy',
                'font_preset'    => 'modern-sans',
                'header_style'   => 'classic-clean',
                'footer_style'   => 'clean-minimal',
                'home_layout'    => 'magazine-grid',
                'single_layout'  => 'editorial-clean',
                'archive_layout' => 'grid-cards',
                'reading_width'  => 'comfortable',
                'type_scale'     => 'balanced',
                'show_hero'      => 0,
            );
            foreach ( $defaults as $k => $v ) {
                if ( ! array_key_exists( $k, $design ) ) {
                    $design[ $k ] = $v;
                }
            }
            $design['cookie_notice']  = 0;
            $design['use_google_cmp'] = 1;
            update_option( 'uask_design_settings', $design );
            $applied[] = 'Design Engine v3 missing keys & Google CMP synced';
        }

        if ( in_array( 'fix_hero_off', $selected, true ) ) {
            $design              = (array) get_option( 'uask_design_settings', array() );
            $design['show_hero'] = 0;
            update_option( 'uask_design_settings', $design );
            $applied[] = '.ap-hero banner disabled (show_hero=0)';
        }

        if ( in_array( 'fix_profile_api', $selected, true ) ) {
            $api = (array) get_option( 'uask_api_settings', array() );
            if ( ! isset( $api['auto_fallback'] ) ) {
                $api['auto_fallback'] = 1;
                update_option( 'uask_api_settings', $api );
            }
            update_option( self::VER_OPT, UASK_VERSION, false );
            $applied[] = 'Plugin version synced to v' . UASK_VERSION . ' & AI auto_fallback verified (existing keys preserved)';
        }

        if ( in_array( 'fix_stale_state', $selected, true ) ) {
            wp_clear_scheduled_hook( 'uask_bg_deepscan_tick' );
            $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_uask\_aw\_intlinks\_%' OR option_name LIKE '\_transient\_timeout\_uask\_aw\_intlinks\_%' OR option_name LIKE '\_transient\_uask\_mu\_ws\_%' OR option_name LIKE '\_transient\_timeout\_uask\_mu\_ws\_%' OR option_name LIKE '\_transient\_uask\_cf\_rate\_%' OR option_name LIKE '\_transient\_timeout\_uask\_cf\_rate\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            update_option( 'uask_audit_revision', wp_generate_uuid4(), false );
            $applied[] = 'Orphan DeepScan cron & dynamic transient caches cleared; audit revision refreshed';
        }

        if ( in_array( 'fix_flush_rewrites', $selected, true ) ) {
            flush_rewrite_rules();
            $applied[] = 'Rewrite rules flushed (/ads.txt, /llms.txt & permalinks)';
        }

        if ( in_array( 'fix_update_theme', $selected, true ) && class_exists( 'UASK_Theme_Installer' ) ) {
            $res = UASK_Theme_Installer::install_and_activate( true );
            if ( is_wp_error( $res ) ) {
                $errors[] = 'Theme update failed: ' . $res->get_error_message();
            } else {
                $applied[] = 'AdVantage Press theme safely updated to v' . UASK_VERSION . ' (theme mods & child theme preserved)';
            }
        }

        return array( 'applied' => $applied, 'errors' => $errors );
    }

    /**
     * Restore options from the last saved pre-update snapshot.
     *
     * @return true|WP_Error
     */
    public static function restore_snapshot() {
        $snap = get_option( self::SNAPSHOT_OPT, null );
        if ( ! is_array( $snap ) ) {
            return new WP_Error( 'uask_no_snap', __( 'No pre-update snapshot found.', 'universal-adsense-kit' ) );
        }
        $map = array(
            'seo'        => 'uask_seo_settings',
            'design'     => 'uask_design_settings',
            'api'        => 'uask_api_settings',
            'theme_mods' => 'theme_mods_advantage-press',
            'last_ver'   => self::VER_OPT,
        );
        foreach ( $map as $skey => $okey ) {
            if ( array_key_exists( $skey, $snap ) ) {
                if ( null === $snap[ $skey ] ) {
                    delete_option( $okey );
                } else {
                    update_option( $okey, $snap[ $skey ] );
                }
            }
        }
        update_option( 'uask_audit_revision', wp_generate_uuid4(), false );
        return true;
    }

    /**
     * Handle POST request for applying selected safe migration fixes.
     */
    public static function handle_apply_fixes() {
        if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Forbidden', 'universal-adsense-kit' ) );
        }
        check_admin_referer( 'uask_update_check_fix' );
        $selected = isset( $_POST['uask_fixes'] ) && is_array( $_POST['uask_fixes'] ) ? wp_unslash( $_POST['uask_fixes'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $res      = self::apply_fixes( $selected );
        set_transient( 'uask_uc_last_result', $res, 120 );
        wp_safe_redirect( admin_url( 'admin.php?page=uask-update-check&updated=1' ) );
        exit;
    }

    /**
     * Handle POST request to restore the pre-update snapshot.
     */
    public static function handle_restore_snapshot() {
        if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Forbidden', 'universal-adsense-kit' ) );
        }
        check_admin_referer( 'uask_restore_update_snapshot' );
        $r = self::restore_snapshot();
        set_transient( 'uask_uc_last_result', is_wp_error( $r ) ? array( 'applied' => array(), 'errors' => array( $r->get_error_message() ) ) : array( 'applied' => array( 'Pre-update snapshot restored.' ), 'errors' => array() ), 120 );
        wp_safe_redirect( admin_url( 'admin.php?page=uask-update-check&restored=1' ) );
        exit;
    }

    /**
     * Render the temporary Update Check admin screen (self-contained CSS — never touches locked admin.css).
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'universal-adsense-kit' ) );
        }
        $scan   = self::run_scan();
        $last   = get_transient( 'uask_uc_last_result' );
        if ( is_array( $last ) ) {
            delete_transient( 'uask_uc_last_result' );
        }
        $snap   = get_option( self::SNAPSHOT_OPT, null );
        $badges = array(
            'pass' => array( 'PASS', '#dcfce7', '#166534' ),
            'fix'  => array( 'FIX', '#fee2e2', '#991b1b' ),
            'warn' => array( 'CHECK', '#fef3c7', '#92400e' ),
            'info' => array( 'INFO', '#dbeafe', '#1e40af' ),
        );
        ?>
        <div class="wrap" style="max-width:1080px;">
          <h1 style="margin-bottom:6px;"><?php esc_html_e( 'Update Check & Safe Migration (Temporary)', 'universal-adsense-kit' ); ?></h1>
          <p style="color:#475569;margin-top:0;">
            <?php printf( esc_html__( 'Live site rescan against Universal AdSense Kit v%s. Compares old settings, theme version, legacy files, trust pages & stale caches — fixes are snapshot-backed and reversible. This temporary menu is cleanly removed in Stage 2 Lockdown.', 'universal-adsense-kit' ), esc_html( UASK_VERSION ) ); ?>
          </p>

          <div style="background:#eff6ff;border:1px solid #bfdbfe;border-left:4px solid #1d4ed8;border-radius:8px;padding:12px 16px;margin:14px 0;">
            <strong><?php esc_html_e( 'Safe Delete Guarantee (Site Kit & Other Plugins):', 'universal-adsense-kit' ); ?></strong>
            <?php esc_html_e( 'Jab aap Site Kit by Google install kar ke AdSense apply karne lagein aur Universal AdSense Kit ko Plugins -> Deactivate -> Delete karein, to Site Kit, FluentSMTP, LiteSpeed Cache, posts, pages, media, categories ya AdVantage Press theme BILKUL delete nahi honge.', 'universal-adsense-kit' ); ?>
          </div>

          <?php if ( is_array( $last ) ) : ?>
            <?php if ( ! empty( $last['applied'] ) ) : ?>
              <div class="notice notice-success"><p><strong><?php esc_html_e( 'Applied:', 'universal-adsense-kit' ); ?></strong> <?php echo esc_html( implode( ' | ', $last['applied'] ) ); ?></p></div>
            <?php endif; ?>
            <?php if ( ! empty( $last['errors'] ) ) : ?>
              <div class="notice notice-error"><p><strong><?php esc_html_e( 'Errors:', 'universal-adsense-kit' ); ?></strong> <?php echo esc_html( implode( ' | ', $last['errors'] ) ); ?></p></div>
            <?php endif; ?>
          <?php endif; ?>

          <div style="display:flex;gap:10px;flex-wrap:wrap;margin:12px 0 18px;">
            <?php foreach ( array( 'pass' => 'Passed', 'fix' => 'Needs Fix', 'warn' => 'Review', 'info' => 'Info' ) as $k => $lbl ) : list( , $bg, $fg ) = $badges[ $k ]; ?>
              <div style="background:<?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $fg ); ?>;padding:8px 14px;border-radius:8px;font-weight:600;font-size:13px;">
                <?php echo esc_html( $lbl . ': ' . (int) ( $scan['counts'][ $k ] ?? 0 ) ); ?>
              </div>
            <?php endforeach; ?>
            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-update-check' ) ); ?>"><?php esc_html_e( 'Re-Scan Live Site', 'universal-adsense-kit' ); ?></a>
          </div>

          <div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;margin-bottom:18px;">
            <table class="widefat striped" style="border:0;">
              <thead><tr><th style="width:160px;">Group</th><th style="width:220px;">Check</th><th style="width:90px;">Status</th><th>Details</th></tr></thead>
              <tbody>
                <?php foreach ( $scan['rows'] as $row ) : list( $bt, $bb, $bf ) = $badges[ $row['status'] ] ?? $badges['info']; ?>
                  <tr>
                    <td><?php echo esc_html( $row['group'] ); ?></td>
                    <td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
                    <td><span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:<?php echo esc_attr( $bb ); ?>;color:<?php echo esc_attr( $bf ); ?>;"><?php echo esc_html( $bt ); ?></span></td>
                    <td><?php echo esc_html( $row['detail'] ); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:18px 20px;margin-bottom:16px;">
            <input type="hidden" name="action" value="uask_run_update_fix">
            <?php wp_nonce_field( 'uask_update_check_fix' ); ?>
            <h2 style="margin-top:0;font-size:16px;"><?php esc_html_e( '1-Click Safe Migration Fixes (Snapshot Saved Automatically)', 'universal-adsense-kit' ); ?></h2>
            <p><label><input type="checkbox" name="uask_fixes[]" value="fix_seo_cmp" checked> <?php esc_html_e( 'Sync missing SEO defaults (/llms.txt, Schema, noindex, anti-crop, bloat trim) & enable Google CMP (disables duplicate custom cookie banner)', 'universal-adsense-kit' ); ?></label></p>
            <p><label><input type="checkbox" name="uask_fixes[]" value="fix_design_defaults" checked> <?php esc_html_e( 'Backfill missing Design Engine v3 keys & sync Google CMP flags (keeps your chosen colors/fonts/logo intact)', 'universal-adsense-kit' ); ?></label></p>
            <p><label><input type="checkbox" name="uask_fixes[]" value="fix_profile_api" checked> <?php esc_html_e( 'Sync plugin version record & enable AI auto_fallback if unset (existing API keys untouched)', 'universal-adsense-kit' ); ?></label></p>
            <p><label><input type="checkbox" name="uask_fixes[]" value="fix_stale_state" checked> <?php esc_html_e( 'Clear orphan DeepScan cron & dynamic transient caches, refresh audit revision', 'universal-adsense-kit' ); ?></label></p>
            <p><label><input type="checkbox" name="uask_fixes[]" value="fix_flush_rewrites" checked> <?php esc_html_e( 'Flush rewrite rules (/ads.txt, /llms.txt & permalinks)', 'universal-adsense-kit' ); ?></label></p>
            <?php if ( ! empty( $scan['theme_old'] ) ) : ?>
              <p><label><input type="checkbox" name="uask_fixes[]" value="fix_update_theme" checked> <strong><?php printf( esc_html__( 'Safely update bundled AdVantage Press theme to v%s (preserves theme_mods, logo & active child theme)', 'universal-adsense-kit' ), esc_html( UASK_VERSION ) ); ?></strong></label></p>
            <?php endif; ?>
            <p><label><input type="checkbox" name="uask_fixes[]" value="fix_hero_off"> <?php esc_html_e( 'Optional: Hide old .ap-hero banner (sets show_hero=0)', 'universal-adsense-kit' ); ?></label></p>
            <p><label><input type="checkbox" name="uask_fixes[]" value="fix_media_defaults"> <?php esc_html_e( 'Optional: Reset Auto-WebP & Auto-ALT to OFF defaults', 'universal-adsense-kit' ); ?></label></p>
            <p style="margin-bottom:0;">
              <button type="submit" class="button button-primary"><?php esc_html_e( 'Backup & Apply Selected Safe Fixes', 'universal-adsense-kit' ); ?></button>
            </p>
          </form>

          <?php if ( is_array( $snap ) ) : ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;align-items:center;gap:12px;">
              <input type="hidden" name="action" value="uask_restore_update_snapshot">
              <?php wp_nonce_field( 'uask_restore_update_snapshot' ); ?>
              <button type="submit" class="button"><?php esc_html_e( 'Restore Last Pre-Update Snapshot', 'universal-adsense-kit' ); ?></button>
              <span style="color:#64748b;font-size:12.5px;"><?php printf( esc_html__( 'Saved at: %s', 'universal-adsense-kit' ), esc_html( (string) ( $snap['saved_at'] ?? '' ) ) ); ?></span>
            </form>
          <?php endif; ?>
        </div>
        <?php
    }
}
