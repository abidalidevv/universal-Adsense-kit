<?php
/**
 * Plugin Name: Universal AdSense & Site Setup Kit
 * Plugin URI: https://github.com/abidalidevv/universal-Adsense-kit
 * Description: All-in-one WordPress setup kit for niche content & AdSense-ready sites. Includes staged post-setup cleanup so setup blueprints and bundled archives can be removed once configuration is finished.
 * Version: 3.2.8
 * Author: Abid Ali
 * Author URI: https://abidalidev.com
 * Requires at least: 6.0
 * Tested up to: 6.7
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * Text Domain: universal-adsense-kit
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'UASK_VERSION' ) ) {
    define( 'UASK_VERSION', '3.2.8' );
}
define( 'UASK_FILE', __FILE__ );
define( 'UASK_PATH', plugin_dir_path( __FILE__ ) );
define( 'UASK_URL', plugin_dir_url( __FILE__ ) );
define( 'UASK_BASENAME', plugin_basename( __FILE__ ) );

// Core lean runtime modules (kept active until Stage 3 Full Uninstall).
// Re-activation can happen after the prior MU runtime has already loaded.
if ( ! class_exists( 'UASK_Languages', false ) ) {
    require_once UASK_PATH . 'includes/class-languages.php';
}
require_once UASK_PATH . 'includes/class-contact-form.php';
if ( ! class_exists( 'UASK_AdSense_SEO', false ) ) {
    require_once UASK_PATH . 'includes/class-adsense-seo.php';
}
require_once UASK_PATH . 'includes/class-indexing.php';
require_once UASK_PATH . 'includes/class-cleanup.php';

// Runtime context check: skip heavy admin/setup/AI modules on public frontend visitor hits.
$uask_req_uri      = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
$uask_req_path     = (string) ( parse_url( $uask_req_uri, PHP_URL_PATH ) ?: '' );
$uask_load_admin   = ( 'cli' === PHP_SAPI )
    || ( function_exists( 'is_admin' ) && is_admin() )
    || ( defined( 'DOING_CRON' ) && DOING_CRON )
    || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() )
    || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
    || ( defined( 'WP_CLI' ) && WP_CLI )
    || ( 0 === strpos( $uask_req_path, '/wp-json/' ) )
    || isset( $_GET['rest_route'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

// Frontend submission plugins can save posts outside admin and REST. Load only on a reviewed write.
if ( ! $uask_load_admin && file_exists( UASK_PATH . 'includes/class-contribution.php' ) ) {
    $uask_recheck = static function ( $id ) {
        if ( metadata_exists( 'post', $id, '_uask_contribution' ) && file_exists( UASK_PATH . 'includes/class-contribution.php' ) ) {
            require_once UASK_PATH . 'includes/class-contribution.php';
            UASK_Contribution::invalidate( $id );
        }
    };
    add_action( 'wp_after_insert_post', $uask_recheck );
    add_action( 'set_object_terms', $uask_recheck );
    foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $uask_hook ) {
        add_action( $uask_hook, static function ( $mid, $id, $key ) use ( $uask_recheck ) {
            if ( in_array( $key, array( '_thumbnail_id', '_uask_meta_desc' ), true ) ) { $uask_recheck( $id ); }
        }, 10, 3 );
    }
    unset( $uask_recheck, $uask_hook );
}

// Lightweight invalidation on public, REST and admin writes. Synchronous so same-request scan signatures stay exact.
if ( file_exists( UASK_PATH . 'includes/class-audit-evidence.php' ) ) {
    $uask_dirty = static function () {
        update_option( 'uask_audit_revision', wp_generate_uuid4(), false );
    };
    foreach ( array( 'save_post_post', 'save_post_page', 'deleted_post', 'profile_update', 'edited_term',
        'wp_update_nav_menu', 'wp_update_nav_menu_item', 'switch_theme', 'after_switch_theme',
        'litespeed_purged_all', 'after_rocket_clean_domain', 'wp_cache_cleared', 'w3tc_flush_all' ) as $event ) {
        add_action( $event, $uask_dirty, 99, 0 );
    }
    unset( $uask_dirty, $event );
}

// The 2.2.0 MU file declares its reduced classes before normal plugins load.
// Keep its runtime running until the administrator can remove that legacy copy.
if ( ! method_exists( 'UASK_AdSense_SEO', 'claim_lease' ) ) {
    $uask_load_admin = false;
    add_action( 'admin_notices', static function () {
        if ( current_user_can( 'manage_options' ) ) {
            echo '<div class="notice notice-warning"><p>Universal Kit detected an earlier Stage 3 runtime. Keep the regular plugin active, back up the old mu-plugins/uask-runtime.php, move that file outside mu-plugins and reload to enable setup and audit tools.</p></div>';
        }
    } );
}

// A stopped Stage 1/2 move may have only some of its dependencies. Keep recovery available.
if ( $uask_load_admin && is_dir( UASK_PATH . '.uask-pending' ) ) {
    $uask_load_admin = false;
}

// Setup & Audit modules (lazy-loaded on Admin/Cron/REST/CLI; skipped on live frontend & after Stage 2 Cleanup).
$uask_optional_modules = $uask_load_admin ? array(
    'includes/class-theme-installer.php',
    'includes/class-niche-blueprints.php',
    'includes/class-ai-writer.php',
    'includes/class-branding-generator.php',
    'includes/class-similarity.php',
    'includes/class-autopilot.php',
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
    'includes/class-ai-settings.php',
    'includes/class-article-writer.php',
    'includes/class-ai-scanner.php',
    'includes/class-audit-probes.php',
    'includes/class-audit-evidence.php',
    'includes/class-precheck-crawler.php',
    'includes/class-content-ops.php',
    'includes/class-hybrid-starters.php',
    'includes/class-readiness-audit.php',
    'includes/class-deep-health.php',
    'includes/class-update-check.php',
    'includes/class-setup-wizard.php',
) : array();
foreach ( $uask_optional_modules as $uask_rel ) {
    if ( file_exists( UASK_PATH . $uask_rel ) ) {
        require_once UASK_PATH . $uask_rel;
    }
}

/**
 * Main plugin coordinator.
 */
final class UASK_Plugin {
    /**
     * Singleton instance.
     *
     * @var UASK_Plugin|null
     */
    private static $instance = null;

    /**
     * Get singleton instance.
     *
     * @return UASK_Plugin
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Wire hooks and module initializers.
     */
    private function __construct() {
        UASK_Languages::init();
        UASK_Contact_Form::init();
        UASK_AdSense_SEO::init();
        UASK_Indexing::init();
        UASK_Cleanup::init();

        if ( class_exists( 'UASK_Theme_Installer' ) ) {
            UASK_Theme_Installer::init();
        }
        if ( class_exists( 'UASK_Post_Quality_Metabox' ) ) {
            UASK_Post_Quality_Metabox::init();
        }
if ( class_exists( 'UASK_Contribution' ) && class_exists( 'UASK_Post_Quality_Metabox' ) ) {
    UASK_Contribution::init();
}
        if ( class_exists( 'UASK_AI_Settings' ) ) {
            UASK_AI_Settings::init();
        }
        if ( class_exists( 'UASK_Article_Writer' ) ) {
            UASK_Article_Writer::init();
        }
        if ( class_exists( 'UASK_AI_Scanner' ) ) {
            UASK_AI_Scanner::init();
        }
        if ( class_exists( 'UASK_Precheck_Crawler' ) ) {
            UASK_Precheck_Crawler::init();
        }
        if ( class_exists( 'UASK_Content_Ops' ) ) {
            UASK_Content_Ops::init();
        }
        if ( class_exists( 'UASK_Hybrid_Starters' ) ) {
            UASK_Hybrid_Starters::init();
        }
        if ( class_exists( 'UASK_Readiness_Audit' ) ) {
            UASK_Readiness_Audit::init();
        }
        if ( class_exists( 'UASK_Readiness_Report' ) ) {
            UASK_Readiness_Report::init();
        }
        if ( class_exists( 'UASK_Media_Tools' ) ) {
            UASK_Media_Tools::init();
        }
        if ( class_exists( 'UASK_Independence_Tools' ) ) {
            UASK_Independence_Tools::init();
        }
        if ( class_exists( 'UASK_Deep_Health' ) ) {
            UASK_Deep_Health::init();
        }
        if ( class_exists( 'UASK_Update_Check' ) ) {
            UASK_Update_Check::init();
        }
        if ( class_exists( 'UASK_Similarity' ) ) {
            UASK_Similarity::init();
        }
        if ( class_exists( 'UASK_Autopilot' ) ) {
            UASK_Autopilot::init();
        }
        if ( class_exists( 'UASK_Setup_Wizard' ) ) {
            UASK_Setup_Wizard::init();
        }

        add_action( 'admin_menu', array( $this, 'register_admin_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'admin_init', array( $this, 'maybe_redirect_after_activation' ) );
        add_filter( 'plugin_action_links_' . UASK_BASENAME, array( $this, 'plugin_action_links' ) );
    }

    /**
     * Create DB tables and schedule setup redirect on activation.
     */
    public static function activate() {
        UASK_Contact_Form::create_table();

        if ( '' === get_option( 'uask_indexnow_key', '' ) ) {
            update_option( 'uask_indexnow_key', wp_generate_password( 32, false, false ) );
        }

        if ( ! is_network_admin() && ! isset( $_GET['activate-multi'] ) && class_exists( 'UASK_Setup_Wizard' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            set_transient( 'uask_activation_redirect', 1, 60 );
        }
    }

    /**
     * Flush rewrite rules on deactivation.
     */
    public static function deactivate() {
        wp_clear_scheduled_hook( 'uask_bg_deepscan_tick' );
        flush_rewrite_rules();
    }

    /**
     * Redirect cleanly to Setup Wizard right after single plugin activation.
     */
    public function maybe_redirect_after_activation() {
        if ( ! get_transient( 'uask_activation_redirect' ) ) {
            return;
        }
        delete_transient( 'uask_activation_redirect' );

        if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() || ! class_exists( 'UASK_Setup_Wizard' ) ) {
            return;
        }

        $done = get_option( 'uask_setup_complete', array() );
        if ( empty( $done ) ) {
            wp_safe_redirect( admin_url( 'admin.php?page=universal-adsense-kit' ) );
            exit;
        }
    }

    /** Read the current names of the last selected terms, including editor renames. */
    private static function wizard_topics() {
        $profile = (array) get_option( 'uask_site_profile', array() );
        $names = array();
        foreach ( (array) ( $profile['category_ids'] ?? array() ) as $id ) {
            $term = get_term( (int) $id, 'category' );
            if ( $term && ! is_wp_error( $term ) ) {
                $names[] = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
            }
        }
        return array( 'language' => $profile['language'] ?? '', 'niche' => $profile['niche'] ?? '',
            'topic' => $profile['custom_niche'] ?? '', 'names' => $names );
    }

    /**
     * Resolve current top-level plugin menu slug dynamically (survives Stage 1 Wizard deletion).
     *
     * @return string
     */
    public static function get_parent_menu_slug() {
        if ( class_exists( 'UASK_Setup_Wizard' ) ) {
            return 'universal-adsense-kit';
        }
        return class_exists( 'UASK_Readiness_Audit' ) ? 'uask-audit' : 'uask-settings';
    }

    /**
     * Register admin menus dynamically based on which setup/audit stages are still present.
     */
    public function register_admin_menus() {
        $unread      = UASK_Contact_Form::count_unread();
        $inbox_label = $unread > 0
            ? sprintf( 'Contact Inbox <span class="awaiting-mod">%d</span>', $unread )
            : 'Contact Inbox';

        $has_wizard = class_exists( 'UASK_Setup_Wizard' );
        $has_audit  = class_exists( 'UASK_Readiness_Audit' );
        $top_slug   = self::get_parent_menu_slug();

        if ( $has_wizard ) {
            $top_cb = array( 'UASK_Setup_Wizard', 'render_page' );
        } elseif ( $has_audit ) {
            $top_cb = array( 'UASK_Readiness_Audit', 'render_page' );
        } else {
            $top_cb = array( 'UASK_AdSense_SEO', 'render_settings_page' );
        }

        add_menu_page(
            __( 'Universal AdSense Kit', 'universal-adsense-kit' ),
            $has_wizard ? __( 'Universal Kit', 'universal-adsense-kit' ) : __( 'Site Runtime', 'universal-adsense-kit' ),
            'manage_options',
            $top_slug,
            $top_cb,
            'dashicons-superhero-alt',
            3
        );

        if ( $has_wizard ) {
            add_submenu_page(
                $top_slug,
                __( 'Guided Setup Wizard', 'universal-adsense-kit' ),
                __( 'Setup Wizard', 'universal-adsense-kit' ),
                'manage_options',
                'universal-adsense-kit',
                array( 'UASK_Setup_Wizard', 'render_page' )
            );
        }

        if ( $has_audit ) {
            add_submenu_page(
                $top_slug,
                __( 'AdSense Readiness Audit', 'universal-adsense-kit' ),
                __( 'AdSense Audit', 'universal-adsense-kit' ),
                'manage_options',
                'uask-audit',
                array( 'UASK_Readiness_Audit', 'render_page' )
            );
        }

        add_submenu_page(
            $top_slug,
            __( 'Contact Form Inbox', 'universal-adsense-kit' ),
            $inbox_label,
            'manage_options',
            'uask-inbox',
            array( 'UASK_Contact_Form', 'render_inbox_page' )
        );

        add_submenu_page(
            $top_slug,
            __( 'AdSense, Ads.txt & SEO', 'universal-adsense-kit' ),
            __( 'AdSense, Ads.txt & SEO', 'universal-adsense-kit' ),
            'manage_options',
            'uask-settings',
            array( 'UASK_AdSense_SEO', 'render_settings_page' )
        );
    }

    /**
     * Enqueue admin CSS & JS only if files have not been cleaned up yet.
     *
     * @param string $hook Current admin screen hook.
     */
    public function enqueue_admin_assets( $hook ) {
        $page_q       = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $is_uask_page = ( false !== strpos( $hook, 'universal-adsense-kit' ) || false !== strpos( $hook, 'uask-' ) || 'universal-adsense-kit' === $page_q || 0 === strpos( $page_q, 'uask-' ) );
        $is_editor    = in_array( $hook, array( 'post.php', 'post-new.php' ), true );
        if ( 'edit.php' === $hook && class_exists( 'UASK_Contribution' ) && 'post' === ( get_current_screen()->post_type ?? '' ) ) {
            $is_editor = true;
        }

        if ( $is_uask_page ) {
            if ( class_exists( 'UASK_Setup_Wizard' ) && function_exists( 'wp_enqueue_media' ) ) {
                wp_enqueue_media();
            }
            $is_wizard_screen = ( false !== strpos( $hook, 'universal-adsense-kit' ) && class_exists( 'UASK_Setup_Wizard' ) );
            if ( $is_wizard_screen ) {
                add_action( 'admin_head', function () {
                    echo '<style id="uask-fullscreen-critical">html.wp-toolbar{padding-top:0!important}#wpadminbar,#adminmenumain,#adminmenuback,#adminmenuwrap,#wpfooter,.update-nag,#screen-meta,#screen-meta-links{display:none!important}#wpcontent,#wpbody-content{margin:0!important;padding:0!important}body{background:#f1f5f9!important;overflow-x:hidden}</style>';
                }, 1 );
            }
            if ( file_exists( UASK_PATH . 'assets/admin.css' ) ) {
                $css_ver = UASK_VERSION . '.' . (int) @filemtime( UASK_PATH . 'assets/admin.css' );
                wp_enqueue_style( 'uask-admin', UASK_URL . 'assets/admin.css', array(), $css_ver );
            } else {
                add_action( 'admin_head', function () {
                    echo '<style>.uask-wrap{max-width:1140px}.uask-card,.uask-cleanup-card{background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:20px 22px;margin-top:16px}.uask-card h2{margin:0 0 12px;padding-bottom:10px;border-bottom:1px solid #e2e8f0;font-size:16px}.uask-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start}.uask-seo-col{display:flex;flex-direction:column;gap:20px}.uask-seo-page .uask-grid-2 .form-table tr,.uask-seo-page .uask-grid-2 .form-table th,.uask-seo-page .uask-grid-2 .form-table td{display:block;width:100%;padding:0}.uask-seo-page .uask-grid-2 .form-table th{margin-bottom:6px}.uask-seo-page .uask-grid-2 .form-table tr{padding-bottom:12px;margin-bottom:12px;border-bottom:1px solid #f1f5f9}.uask-chk-row{display:flex;align-items:flex-start;gap:8px;padding:4px 0}.uask-seo-subgrid,.uask-seo-slot-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:8px}.uask-cmp-callout{background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;border-radius:8px;padding:10px 12px}.uask-pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700}.uask-pill-ok{background:#dcfce7;color:#166534}.uask-pill-warn{background:#fef3c7;color:#92400e}.uask-seo-page .regular-text,.uask-seo-page .large-text,.uask-cleanup-card textarea{width:100%;max-width:100%;box-sizing:border-box;border:1px solid #cbd5e1;border-radius:8px;padding:7px 11px}.uask-tools-btn-row,.uask-seo-actions{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}.uask-cleanup-stage3-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.uask-snapshot-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px}.uask-seo-page :is(.uask-seo-col,.uask-card,.uask-grid-2>*,.uask-seo-subgrid>*,.uask-seo-slot-grid>*){min-width:0;overflow-wrap:anywhere}.uask-seo-page :is(input,textarea,select,.button){max-width:100%;box-sizing:border-box}.uask-seo-page .button{white-space:normal;height:auto}.uask-seo-page .widefat form{flex-wrap:wrap}@media(max-width:960px){.uask-seo-page :is(.uask-grid-2,.uask-seo-subgrid,.uask-seo-slot-grid){grid-template-columns:minmax(0,1fr)}.uask-seo-page .uask-card{padding:14px}}</style>';
                } );
            }
            if ( file_exists( UASK_PATH . 'assets/admin.js' ) && class_exists( 'UASK_Niche_Blueprints' ) ) {
                $js_ver = UASK_VERSION . '.' . (int) @filemtime( UASK_PATH . 'assets/admin.js' );
                wp_enqueue_script( 'uask-admin', UASK_URL . 'assets/admin.js', array(), $js_ver, true );
                wp_localize_script( 'uask-admin', 'UASKAdmin', array(
                    'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
                    'nonce'         => wp_create_nonce( 'uask_wizard_ajax' ),
                    'blueprints'       => UASK_Niche_Blueprints::get_js_metadata(),
                    'authorPools'      => class_exists( 'UASK_Languages' ) ? UASK_Languages::get_author_name_pools() : array(),
                    'localizedCats'    => 'universal-adsense-kit' === $page_q && class_exists( 'UASK_Languages' ) ? UASK_Languages::get_localized_categories_map() : array(),
                    'savedTopics'  => 'universal-adsense-kit' === $page_q ? self::wizard_topics() : array(),
                    'siteProfile'      => 'universal-adsense-kit' === $page_q && class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::get( true ) : array(),
                    'nicheSpecs'       => 'universal-adsense-kit' === $page_q && class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::catalog()['niches'] : array(),
                    'regionPresets'    => 'universal-adsense-kit' === $page_q && class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::regions() : array(),
                    'seoConflicts'     => 'universal-adsense-kit' === $page_q && class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::detect_seo_conflicts() : array(),
                    'brandAlts'        => 'universal-adsense-kit' === $page_q && class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::brand_alternatives( UASK_Site_Profile::get( false ) ) : array(),
                    'localizedCatDesc' => class_exists( 'UASK_Languages' ) ? UASK_Languages::get_category_desc_templates() : array(),
                    'logoIcons'        => class_exists( 'UASK_Branding_Generator' ) ? UASK_Branding_Generator::get_icons() : array(),
                    'hasCf7'           => class_exists( 'WPCF7' ) || defined( 'WPCF7_VERSION' ),
                    'themeActive'      => class_exists( 'UASK_Theme_Installer' ) && UASK_Theme_Installer::is_theme_active(),
                    'savedProviders'   => array_map(
                        function ( $pk ) {
                            $k = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::resolve_api_key( '', $pk ) : '';
                            return ( '' !== $k && false === strpos( (string) $k, '*' ) );
                        },
                        array(
                            'cerebras'   => 'cerebras',
                            'openrouter' => 'openrouter',
                            'groq'       => 'groq',
                            'gemini'     => 'gemini',
                            'openai'     => 'openai',
                        )
                    ),
                    'adsTxtUrl'        => home_url( '/ads.txt' ),
                    'siteHost'         => wp_parse_url( home_url(), PHP_URL_HOST ),
                    'siteName'         => get_bloginfo( 'name' ),
                    'domainFreqWords'  => class_exists( 'UASK_Setup_Wizard' ) ? UASK_Setup_Wizard::get_domain_freq_words() : '',
                ) );
            }
        } elseif ( $is_editor && file_exists( UASK_PATH . 'assets/editor-check.js' ) ) {
            $ed_ver = UASK_VERSION . '.' . (int) @filemtime( UASK_PATH . 'assets/editor-check.js' );
            wp_enqueue_script( 'uask-editor-check', UASK_URL . 'assets/editor-check.js', array(), $ed_ver, true );
            if ( class_exists( 'UASK_Contribution' ) && file_exists( UASK_PATH . 'assets/contribution.css' ) ) {
                wp_enqueue_style( 'uask-contribution', UASK_URL . 'assets/contribution.css', array(), $ed_ver );
            }
        }
    }

    /**
     * Add quick links on Plugins screen based on active modules.
     *
     * @param array $links Existing links.
     * @return array
     */
    public function plugin_action_links( $links ) {
        $added = array();
        if ( class_exists( 'UASK_Setup_Wizard' ) ) {
            $added[] = '<a href="' . esc_url( admin_url( 'admin.php?page=universal-adsense-kit' ) ) . '">' . esc_html__( 'Setup Wizard', 'universal-adsense-kit' ) . '</a>';
        }
        if ( class_exists( 'UASK_Readiness_Audit' ) ) {
            $added[] = '<a href="' . esc_url( admin_url( 'admin.php?page=uask-audit' ) ) . '">' . esc_html__( 'AdSense Audit', 'universal-adsense-kit' ) . '</a>';
        }
        if ( class_exists( 'UASK_Update_Check' ) ) {
            $added[] = '<a href="' . esc_url( admin_url( 'admin.php?page=uask-update-check' ) ) . '">' . esc_html__( 'Update Check', 'universal-adsense-kit' ) . '</a>';
        }
        $added[] = '<a href="' . esc_url( admin_url( 'admin.php?page=uask-settings' ) ) . '">' . esc_html__( 'Settings & Cleanup', 'universal-adsense-kit' ) . '</a>';
        return array_merge( $added, $links );
    }
}

register_activation_hook( UASK_FILE, array( 'UASK_Plugin', 'activate' ) );
register_deactivation_hook( UASK_FILE, array( 'UASK_Plugin', 'deactivate' ) );
UASK_Plugin::instance();
