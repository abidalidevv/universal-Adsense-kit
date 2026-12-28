<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles ads.txt, IndexNow verification endpoint, clean robots.txt, Schema JSON-LD,
 * thin-archive noindex, attachment redirects, safe ad slots, and HTML sitemap.
 */
class UASK_AdSense_SEO {

    /**
     * Tracks whether 1 conservative manual slot already rendered during Day 1-14 Staging Mode.
     *
     * @var bool
     */
    private static $staging_slot_rendered = false;

    /**
     * Wire runtime hooks.
     */
    public static function init() {
        add_action( 'init', array( __CLASS__, 'heal_missed_schedules' ), 20 );
        add_action( 'template_redirect', array( __CLASS__, 'maybe_handle_301_redirects' ), 0 );
        add_action( 'template_redirect', array( __CLASS__, 'maybe_log_404' ), 99 );
        add_action( 'admin_post_uask_add_404_redirect', array( __CLASS__, 'handle_add_404_redirect' ) );
        add_action( 'admin_post_uask_clear_404_log', array( __CLASS__, 'handle_clear_404_log' ) );
        add_action( 'template_redirect', array( __CLASS__, 'serve_virtual_endpoints' ), 1 );
        add_action( 'template_redirect', array( __CLASS__, 'redirect_attachment_pages' ), 2 );
        add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 20, 2 );
        add_filter( 'post_thumbnail_size', array( __CLASS__, 'filter_uncropped_thumbnail_size' ), 99 );
        add_action( 'wp_head', array( __CLASS__, 'output_head_tags' ), 2 );
        add_filter( 'wp_robots', array( __CLASS__, 'filter_wp_robots' ) );
        add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'filter_sitemap_taxonomies' ) );
        add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'filter_sitemap_providers' ), 10, 2 );
        add_action( 'uask_render_ad_slot', array( __CLASS__, 'render_ad_slot_output' ) );
        add_filter( 'the_content', array( __CLASS__, 'inject_mid_article_ad' ), 18 );
        add_filter( 'the_content', array( __CLASS__, 'fill_missing_content_img_alts' ), 19 );
        add_filter( 'wp_handle_upload', array( __CLASS__, 'maybe_auto_convert_upload_webp' ) );
        add_action( 'add_attachment', array( __CLASS__, 'maybe_auto_fill_attachment_alt' ) );
        add_action( 'added_post_meta', array( __CLASS__, 'featured_alt_on_assignment' ), 10, 4 );
        add_action( 'updated_post_meta', array( __CLASS__, 'featured_alt_on_assignment' ), 10, 4 );
        add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'fallback_attachment_alt_attr' ), 20, 3 );
        add_shortcode( 'uask_sitemap', array( __CLASS__, 'render_html_sitemap' ) );
        add_action( 'admin_post_uask_save_settings', array( __CLASS__, 'handle_save_settings' ) );
        add_action( 'admin_post_uask_export_json', array( __CLASS__, 'handle_export_json' ) );
        add_filter( 'xmlrpc_enabled', array( __CLASS__, 'filter_xmlrpc_enabled' ) );
        add_action( 'show_user_profile', array( __CLASS__, 'render_author_social_fields' ) );
        add_action( 'edit_user_profile', array( __CLASS__, 'render_author_social_fields' ) );
        add_action( 'personal_options_update', array( __CLASS__, 'save_author_social_fields' ) );
        add_action( 'edit_user_profile_update', array( __CLASS__, 'save_author_social_fields' ) );
    }

    /**
     * Default SEO & AdSense settings.
     *
     * @return array
     */
    public static function get_settings( $defaults_only = false ) {
        $defaults = array(
            'adsense_pub_id'            => '',
            'enable_auto_ads'           => 0,
            'ads_txt_custom'            => '',
            'ad_slot_header'            => '',
            'ad_slot_before'            => '',
            'ad_slot_mid'               => '',
            'ad_slot_after'             => '',
            'ad_slot_footer'            => '',
            'enable_schema'             => 1,
            'enable_meta_og'            => 1,
            'noindex_thin_archives'     => 1,
            'noindex_author_archives'   => 1,
            'protect_staff_self_clicks' => 1,
            'safe_ad_staging'           => 0,
            'uask_approved_date'        => '',
            'ad_limit_recovery'         => 0,
            'redirect_attachments'      => 1,
            'trim_wp_bloat'             => 1,
            'disable_xmlrpc'            => 0,
            'thin_cat_threshold'        => 3,
            'disable_pingbacks'         => 1,
            'use_cf7_instead'           => 0,
            'cf7_shortcode'             => '',
            'public_contact_email'      => '',
            'forward_email'             => '',
            'gsc_verification'          => '',
            'bing_verification'         => '',
            'pinterest_verification'    => '',
            'yandex_verification'       => '',
            'ga4_measurement_id'        => '',
            'gtm_container_id'          => '',
            'ga4_track_admins'          => 0,
            'ga4_require_consent'       => 1,
            'enable_faq_schema'         => 0,
            'local_city_region'         => '',
            'social_profiles'           => '',
            'enable_llms_txt'           => 1,
            'prevent_featured_crop'     => 1,
            'auto_webp_upload'          => 0,
            'auto_image_alt'            => 0,
        );
        if ( $defaults_only ) {
            return $defaults;
        }

        $saved = get_option( 'uask_seo_settings', array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        return wp_parse_args( $saved, $defaults );
    }

    /**
     * Detect external full SEO plugins to avoid duplicate meta/schema tags.
     *
     * @return bool
     */
    public static function has_external_seo_plugin() {
        return defined( 'WPSEO_VERSION' )
            || defined( 'RANK_MATH_VERSION' )
            || defined( 'AIOSEO_VERSION' )
            || defined( 'SEOPRESS_VERSION' );
    }

    /**
     * Detect Google Site Kit so UASK avoids emitting duplicate GA4 or Auto Ads scripts.
     *
     * @return bool
     */
    public static function has_site_kit_active() {
        return defined( 'GOOGLESITEKIT_VERSION' );
    }

    /**
     * Check whether Google Site Kit is actively placing snippets for a specific module ('adsense' or 'analytics').
     *
     * @param string $module Module key.
     * @return bool
     */
    public static function is_site_kit_handling( $module ) {
        if ( ! self::has_site_kit_active() ) {
            return false;
        }
        if ( 'adsense' === $module ) {
            $opt = get_option( 'googlesitekit_adsense_settings', null );
            if ( is_array( $opt ) && array_key_exists( 'useSnippet', $opt ) ) {
                return ! empty( $opt['useSnippet'] );
            }
            return true;
        }
        if ( 'analytics' === $module ) {
            $opt4 = get_option( 'googlesitekit_analytics-4_settings', null );
            if ( is_array( $opt4 ) && array_key_exists( 'useSnippet', $opt4 ) ) {
                return ! empty( $opt4['useSnippet'] );
            }
            $opt = get_option( 'googlesitekit_analytics_settings', null );
            if ( is_array( $opt ) && array_key_exists( 'useSnippet', $opt ) ) {
                return ! empty( $opt['useSnippet'] );
            }
            return true;
        }
        return true;
    }

    /**
     * Resolve request path relative to WordPress home_url() (supports both root and subdirectory installs).
     *
     * @param string $request_uri Raw server REQUEST_URI.
     * @param string $home_url    WordPress home_url().
     * @return string
     */
    public static function relative_request_path( $request_uri, $home_url ) {
        $uri = (string) $request_uri;
        // Preserve percent-encoded UTF-8, strip query/fragment and never use forwarded hosts.
        if ( 0 === strpos( $uri, '/' ) ) {
            $path = preg_split( '/[?#]/', $uri, 2 )[0];
        } elseif ( 0 === strcasecmp( (string) wp_parse_url( $uri, PHP_URL_HOST ), (string) wp_parse_url( $home_url, PHP_URL_HOST ) ) ) {
            $path = (string) wp_parse_url( $uri, PHP_URL_PATH );
        } else {
            return '';
        }
        if ( preg_match( '~^//|[\x00-\x20\x7f<>"\\\\]~', $path ) || strlen( $path ) > 2048 ) {
            return '';
        }
        $base = rtrim( (string) wp_parse_url( $home_url, PHP_URL_PATH ), '/' );
        if ( '' !== $base && ( $path === $base || 0 === strpos( $path, $base . '/' ) ) ) {
            return substr( $path, strlen( $base ) ) ?: '/';
        }
        // A subsite must not claim another site's root files.
        if ( '' !== $base && function_exists( 'is_multisite' ) && is_multisite() ) {
            return '';
        }
        return $path ?: '/';
    }

    /**
     * Serve /ads.txt and /<indexnow-key>.txt cleanly with 200 OK without needing FTP file uploads.
     */
    public static function serve_virtual_endpoints() {
        $req_uri = self::relative_request_path( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), home_url() );
        if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) || '.txt' !== substr( $req_uri, -4 ) ) {
            return;
        }

        $settings = self::get_settings();
        $pub      = self::normalize_pub_id( $settings['adsense_pub_id'] );

        if ( '/ads.txt' === $req_uri ) {
            $lines = array();
            if ( '' !== $pub ) {
                $lines[] = "google.com, {$pub}, DIRECT, f08c47fec0942fa0";
            }
            if ( '' !== trim( (string) $settings['ads_txt_custom'] ) ) {
                $lines[] = trim( (string) $settings['ads_txt_custom'] );
            }
            if ( ! empty( $lines ) ) {
                status_header( 200 );
                header( 'Content-Type: text/plain; charset=utf-8' );
                header( 'X-Robots-Tag: noindex' );
                echo implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                exit;
            }
        }

        $key = sanitize_text_field( (string) get_option( 'uask_indexnow_key', '' ) );
        if ( '' !== $key && '/' . $key . '.txt' === $req_uri ) {
            status_header( 200 );
            header( 'Content-Type: text/plain; charset=utf-8' );
            echo $key . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            exit;
        }

        if ( '/llms.txt' === $req_uri && ! empty( $settings['enable_llms_txt'] ) ) {
            status_header( 200 );
            header( 'Content-Type: text/plain; charset=utf-8' );
            echo self::build_llms_txt(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            exit;
        }
    }

    /**
     * Build clean /llms.txt Markdown directory for AI Search Engines & LLM Chatbots (ChatGPT, Perplexity, Claude, Gemini).
     *
     * @return string
     */
    public static function build_llms_txt() {
        $site    = get_bloginfo( 'name' );
        $tagline = get_bloginfo( 'description' );
        $profile = get_option( 'uask_site_profile', array() );
        $lines   = array( '# ' . $site );
        if ( '' !== trim( (string) $tagline ) ) {
            $lines[] = '> ' . trim( (string) $tagline );
        }
        if ( is_array( $profile ) && ! empty( $profile['niche_label'] ) ) {
            $lines[] = sprintf(
                '- Primary Topic: %s | Audience: %s | Region: %s',
                (string) $profile['niche_label'],
                (string) ( $profile['audience'] ?? 'General Readers' ),
                (string) ( $profile['country'] ?? 'Global' )
            );
        }
        $lines[] = "\n## Key Pages";
        foreach ( get_pages( array( 'sort_column' => 'menu_order,post_title', 'post_status' => 'publish', 'number' => 12 ) ) as $pg ) {
            if ( ! empty( $pg->post_password ) ) {
                continue;
            }
            $lines[] = '- [' . $pg->post_title . '](' . get_permalink( $pg->ID ) . ')';
        }
        $lines[] = "\n## Published Guides";
        foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 30 ) ) as $p ) {
            $meta = trim( (string) get_post_meta( $p->ID, '_uask_meta_desc', true ) );
            $desc = '' !== $meta ? ': ' . $meta : '';
            $lines[] = '- [' . $p->post_title . '](' . get_permalink( $p->ID ) . ')' . $desc;
        }
        return implode( "\n", $lines ) . "\n";
    }

    /**
     * Prevent hard-cropping of featured images across any active WordPress theme by swapping cropped sizes to proportional uncropped sizes.
     *
     * @param string|int[] $size Requested image size.
     * @return string|int[]
     */
    public static function filter_uncropped_thumbnail_size( $size ) {
        if ( is_admin() ) {
            return $size;
        }
        $s = self::get_settings();
        if ( empty( $s['prevent_featured_crop'] ) ) {
            return $size;
        }
        if ( 'full' === $size || 'large' === $size || 'medium_large' === $size ) {
            return $size;
        }
        $in_main_post = is_singular() || ( in_the_loop() && is_main_query() );
        if ( is_array( $size ) ) {
            return $in_main_post ? ( is_singular() ? 'large' : 'medium_large' ) : $size;
        }
        // Leave small widget/avatar 'thumbnail' (150x150) alone outside main post loops to avoid LCP bloat.
        if ( 'thumbnail' === $size && ! $in_main_post ) {
            return $size;
        }
        global $_wp_additional_image_sizes;
        $is_cropped = ( 'post-thumbnail' === $size || 'ap-card' === $size || 'ap-lead' === $size || ( 'thumbnail' === $size && $in_main_post ) );
        if ( ! $is_cropped && is_string( $size ) && isset( $_wp_additional_image_sizes[ $size ] ) && ! empty( $_wp_additional_image_sizes[ $size ]['crop'] ) && $in_main_post ) {
            $is_cropped = true;
        }
        if ( $is_cropped ) {
            return is_singular() ? 'large' : 'medium_large';
        }
        return $size;
    }

    /**
     * Normalize Google Search Console or Bing token even if user pasted the entire HTML meta tag.
     */
    public static function clean_verification_token( $raw ) {
        $raw = trim( (string) $raw );
        if ( preg_match( '/content=["\']([^"\']+)["\']/i', $raw, $m ) ) {
            return sanitize_text_field( $m[1] );
        }
        return sanitize_text_field( $raw );
    }

    /**
     * Normalize Publisher ID (accepts ca-pub-... or pub-... and returns pub-...).
     *
     * @param string $raw Raw input.
     * @return string
     */
    public static function normalize_pub_id( $raw ) {
        $raw = strtolower( trim( (string) $raw ) );
        if ( 0 === strpos( $raw, 'ca-pub-' ) ) {
            $raw = substr( $raw, 3 );
        }
        if ( preg_match( '/^pub-\d{16}$/', $raw ) ) {
            return $raw;
        }
        return '';
    }

    /**
     * Redirect orphan attachment pages cleanly to parent post or homepage.
     */
    public static function redirect_attachment_pages() {
        $s = self::get_settings();
        if ( empty( $s['redirect_attachments'] ) || ! is_attachment() ) {
            return;
        }
        global $post;
        $target = ( $post && ! empty( $post->post_parent ) ) ? get_permalink( $post->post_parent ) : home_url( '/' );
        wp_safe_redirect( $target, 301 );
        exit;
    }

    /**
     * Ensure robots.txt explicitly allows Googlebot and Mediapartners-Google and links wp-sitemap.xml.
     */
    public static function filter_robots_txt( $output, $public ) {
        if ( ! $public ) {
            return $output;
        }
        if ( false === stripos( $output, 'Mediapartners-Google' ) ) {
            $output .= "\nUser-agent: Mediapartners-Google\nAllow: /\n";
        }
        if ( false === stripos( $output, 'Sitemap:' ) ) {
            $output .= "\nSitemap: " . esc_url_raw( home_url( '/wp-sitemap.xml' ) ) . "\n";
        }
        $s = self::get_settings();
        if ( ! empty( $s['enable_llms_txt'] ) && false === stripos( $output, 'llms.txt' ) ) {
            $output .= '# LLMs Directory: ' . esc_url_raw( home_url( '/llms.txt' ) ) . "\n";
        }
        return $output;
    }

    /**
     * Apply clean noindex on thin/duplicate WordPress archives (search, date, empty tags).
     */
    public static function filter_wp_robots( $robots ) {
        $s = self::get_settings();
        if ( self::has_external_seo_plugin() ) {
            return $robots;
        }
        if ( is_author() && ! empty( $s['noindex_author_archives'] ) ) {
            $authors = get_users( array(
                'has_published_posts' => array( 'post' ),
                'fields'              => 'ID',
                'number'              => 2,
            ) );
            if ( ! is_array( $authors ) || count( $authors ) < 2 ) {
                $robots['noindex'] = true;
                $robots['follow']  = true;
            }
        }
        if ( empty( $s['noindex_thin_archives'] ) ) {
            return $robots;
        }
        if ( is_search() || is_date() || is_404() ) {
            $robots['noindex'] = true;
            $robots['follow']  = true;
        } elseif ( is_tag() ) {
            $term = get_queried_object();
            if ( $term && isset( $term->count ) && (int) $term->count < 2 ) {
                $robots['noindex'] = true;
                $robots['follow']  = true;
            }
        } elseif ( is_category() ) {
            $term = get_queried_object();
            $min_c = max( 2, min( 6, (int) ( $s['thin_cat_threshold'] ?? 3 ) ) );
            if ( $term && isset( $term->count ) && (int) $term->count < $min_c ) {
                $robots['noindex'] = true;
                $robots['follow']  = true;
            }
        }
        return $robots;
    }

    /**
     * Exclude post_tag from wp-sitemap.xml when thin tag archives are set to noindex (prevents contradictory signals).
     */
    public static function filter_sitemap_taxonomies( $taxonomies ) {
        $s = self::get_settings();
        if ( ! empty( $s['noindex_thin_archives'] ) && ! self::has_external_seo_plugin() ) {
            unset( $taxonomies['post_tag'] );
        }
        return $taxonomies;
    }

    /**
     * Suppress users sitemap on single-author or zero-post sites to prevent duplicate archive and username leaks.
     */
    public static function filter_sitemap_providers( $provider, $name ) {
        $s = self::get_settings();
        if ( 'users' === $name && ! empty( $s['noindex_thin_archives'] ) && ! self::has_external_seo_plugin() ) {
            $authors = get_users( array(
                'has_published_posts' => array( 'post' ),
                'fields'              => 'ID',
                'number'              => 2,
            ) );
            if ( ! is_array( $authors ) || count( $authors ) < 2 ) {
                return false;
            }
        }
        return $provider;
    }

    /**
     * Output SVG Favicon fallback, AdSense Auto-Ads tag, Meta/OG tags, and JSON-LD Schema.
     */
    public static function output_head_tags() {
        $s = self::get_settings();

        // SVG Favicon fallback if WordPress site_icon PNG was not set.
        if ( ! has_site_icon() ) {
            $svg = get_option( 'uask_generated_logo_svg', '' );
            if ( is_string( $svg ) && false !== strpos( $svg, '<svg' ) ) {
                echo '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,' . rawurlencode( $svg ) . '">' . "\n";
            }
        }

        // Manual Google Search Console & Bing Webmaster meta verification.
        if ( ! empty( $s['gsc_verification'] ) ) {
            echo '<meta name="google-site-verification" content="' . esc_attr( (string) $s['gsc_verification'] ) . '">' . "\n";
        }
        if ( ! empty( $s['bing_verification'] ) ) {
            echo '<meta name="msvalidate.01" content="' . esc_attr( (string) $s['bing_verification'] ) . '">' . "\n";
        }
        if ( ! empty( $s['pinterest_verification'] ) ) {
            echo '<meta name="p:domain_verify" content="' . esc_attr( (string) $s['pinterest_verification'] ) . '">' . "\n";
        }
        if ( ! empty( $s['yandex_verification'] ) ) {
            echo '<meta name="yandex-verification" content="' . esc_attr( (string) $s['yandex_verification'] ) . '">' . "\n";
        }

        // Official Google Consent Mode v2 + Google Analytics 4 (GA4) / Google Tag Manager (GTM).
        // Zero custom cookie popup rendered — Official Google AdSense Privacy & Messaging CMP manages EU/UK consent.
        $ga4       = strtoupper( trim( (string) ( $s['ga4_measurement_id'] ?? '' ) ) );
        $ga4_valid = ( '' !== $ga4 && preg_match( '/^G-[A-Z0-9]{6,16}$/', $ga4 ) );
        $gtm       = strtoupper( trim( (string) ( $s['gtm_container_id'] ?? '' ) ) );
        $gtm_valid = ( '' !== $gtm && preg_match( '/^GTM-[A-Z0-9]{4,12}$/', $gtm ) );
        $allow_adm = ( ! empty( $s['ga4_track_admins'] ) || ! current_user_can( 'manage_options' ) );
        $sk_ga4    = self::is_site_kit_handling( 'analytics' );
        $sk_ads    = self::is_site_kit_handling( 'adsense' );
        if ( ! $sk_ga4 && $allow_adm && ( $ga4_valid || $gtm_valid ) ) {
            if ( ! empty( $s['ga4_require_consent'] ) ) {
                echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('consent','default',{ad_storage:'denied',analytics_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',wait_for_update:500});</script>\n";
            }
            if ( $ga4_valid ) {
                echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr( $ga4 ) . '"></script>' . "\n";
                echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . esc_js( $ga4 ) . "');</script>\n";
            }
            if ( $gtm_valid ) {
                echo "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $gtm ) . "');</script>\n";
            }
        }

        // Featured Image anti-crop guard scoped to main post/featured containers so sidebar/widget mini-thumbs are untouched.
        if ( ! empty( $s['prevent_featured_crop'] ) ) {
            echo "<style id=\"uask-uncropped-images\">.ap-featured-figure,body.single .post-thumbnail,body.single .wp-block-post-thumbnail,main .post-thumbnail,.entry-featured-media,.kadence-thumbnail-ratio,.nv-thumb-wrap{aspect-ratio:auto!important;max-height:none!important;height:auto!important}.ap-featured-figure img,body.single .post-thumbnail img,body.single .wp-post-thumbnail img,body.single img.wp-post-image,.entry-featured-media img{height:auto!important;max-width:100%!important;object-fit:contain!important;position:static!important}.ap-card-media{aspect-ratio:var(--ap-ratio,16/9)!important;height:auto!important;max-height:245px!important;display:flex!important;align-items:center!important;justify-content:center!important}.ap-card-media img{max-width:100%!important;max-height:100%!important;width:auto!important;height:auto!important;object-fit:contain!important}</style>\n";
        }

        // Local geo tags if configured.
        if ( ! empty( $s['local_city_region'] ) ) {
            echo '<meta name="geo.placename" content="' . esc_attr( (string) $s['local_city_region'] ) . '">' . "\n";
        }

        // AdSense lightweight meta verification (crawler-safe on all pages) + guarded Auto Ads JS snippet (skipped if Site Kit handles ads).
        $pub = self::normalize_pub_id( $s['adsense_pub_id'] );
        if ( '' !== $pub ) {
            $client = 'ca-' . $pub;
            echo '<meta name="google-adsense-account" content="' . esc_attr( $client ) . '">' . "\n";
            if ( ! $sk_ads && ! empty( $s['enable_auto_ads'] ) && self::can_display_ads_on_current_request() ) {
                echo '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . esc_attr( $client ) . '" crossorigin="anonymous"></script>' . "\n";
            }
        }

        if ( ! self::has_external_seo_plugin() && ! empty( $s['enable_meta_og'] ) ) {
            self::output_meta_and_og();
        }

        if ( ! self::has_external_seo_plugin() && ! empty( $s['enable_schema'] ) ) {
            self::output_json_ld();
        }
    }

    /**
     * Render clean Meta Description and OpenGraph tags.
     */
    private static function output_meta_and_og() {
        $site_name = get_bloginfo( 'name' );
        $desc      = get_bloginfo( 'description' );
        $title     = wp_get_document_title();
        $url       = home_url( '/' );
        $type      = 'website';
        $img       = '';
        $img_w     = 0;
        $img_h     = 0;
        $img_alt   = '';
        $pub_time  = '';
        $mod_time  = '';
        $section   = '';
        $lang_c    = class_exists( 'UASK_Languages' ) ? UASK_Languages::current_lang() : 'en';
        $langs     = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $locale    = str_replace( '-', '_', method_exists( 'UASK_Languages', 'public_tag' ) ? UASK_Languages::public_tag() : 'en-US' );

        if ( is_singular() ) {
            global $post;
            if ( $post ) {
                $custom_desc = get_post_meta( $post->ID, '_uask_meta_desc', true );
                $desc        = $custom_desc ? $custom_desc : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 26, '...' );
                $url         = get_permalink( $post->ID );
                $type        = is_single() ? 'article' : 'website';
                if ( is_single() ) {
                    $pub_time = get_the_date( 'c', $post->ID );
                    $mod_time = get_the_modified_date( 'c', $post->ID );
                    $cats     = get_the_category( $post->ID );
                    if ( ! empty( $cats[0]->name ) ) {
                        $section = $cats[0]->name;
                    }
                }
                if ( has_post_thumbnail( $post->ID ) ) {
                    $tid = get_post_thumbnail_id( $post->ID );
                    $src = wp_get_attachment_image_src( $tid, 'full' );
                    if ( ! empty( $src[0] ) ) {
                        $img     = $src[0];
                        $img_w   = (int) ( $src[1] ?? 0 );
                        $img_h   = (int) ( $src[2] ?? 0 );
                        $img_alt = (string) get_post_meta( $tid, '_wp_attachment_image_alt', true ) ?: get_the_title( $post->ID );
                    }
                }
            }
        } elseif ( is_home() || is_front_page() || is_category() || is_tag() || is_author() || is_date() || is_post_type_archive() ) {
            if ( is_category() || is_tag() ) {
                $term = get_queried_object();
                if ( $term && ! empty( $term->description ) ) {
                    $desc = wp_strip_all_tags( $term->description );
                }
            }
            $paged     = max( 1, (int) get_query_var( 'paged' ) );
            $page_link = get_pagenum_link( $paged );
            $url       = is_string( $page_link ) && '' !== $page_link ? $page_link : $url;
        } else {
            $url = '';
        }

        $desc = trim( preg_replace( '/\s+/', ' ', (string) $desc ) );
        if ( ! is_singular() && '' !== $url ) {
            echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
        }
        if ( '' !== $desc ) {
            echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
        }
        echo '<meta property="og:locale" content="' . esc_attr( $locale ) . '">' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
        echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
        if ( '' !== $desc ) {
            echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
        }
        echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
        if ( '' !== $pub_time ) {
            echo '<meta property="article:published_time" content="' . esc_attr( $pub_time ) . '">' . "\n";
            echo '<meta property="article:modified_time" content="' . esc_attr( $mod_time ) . '">' . "\n";
        }
        if ( '' !== $section ) {
            echo '<meta property="article:section" content="' . esc_attr( $section ) . '">' . "\n";
        }
        if ( '' !== $img ) {
            echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
            if ( $img_w > 0 && $img_h > 0 ) {
                echo '<meta property="og:image:width" content="' . esc_attr( (string) $img_w ) . '">' . "\n";
                echo '<meta property="og:image:height" content="' . esc_attr( (string) $img_h ) . '">' . "\n";
            }
            echo '<meta property="og:image:alt" content="' . esc_attr( $img_alt ) . '">' . "\n";
        }
        echo '<meta name="twitter:card" content="' . ( '' !== $img ? 'summary_large_image' : 'summary' ) . '">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
        if ( '' !== $desc ) {
            echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
        }
        if ( '' !== $img ) {
            echo '<meta name="twitter:image" content="' . esc_url( $img ) . '">' . "\n";
        }
    }

    /**
     * Render clean JSON-LD Schema (WebSite, Organization, BlogPosting, BreadcrumbList, optional JobPosting).
     */
    private static function output_json_ld() {
        $graph   = array();
        $home    = trailingslashit( home_url( '/' ) );
        $site    = get_bloginfo( 'name' );
        $lang_c  = class_exists( 'UASK_Languages' ) ? UASK_Languages::current_lang() : 'en';
        $langs   = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $in_lang = method_exists( 'UASK_Languages', 'public_tag' ) ? UASK_Languages::public_tag() : 'en-US';

        $s_seo   = self::get_settings();
        $org_obj = array(
            '@type' => 'Organization',
            '@id'   => $home . '#organization',
            'name'  => $site,
            'url'   => $home,
        );
        if ( ! empty( $s_seo['local_city_region'] ) ) {
            $org_obj['areaServed'] = (string) $s_seo['local_city_region'];
        }
        $same_as = array();
        if ( ! empty( $s_seo['social_profiles'] ) ) {
            foreach ( preg_split( '/[\r\n,]+/', (string) $s_seo['social_profiles'] ) as $su ) {
                $su = esc_url_raw( trim( $su ) );
                if ( '' !== $su ) {
                    $same_as[] = $su;
                }
            }
            $same_as = array_slice( $same_as, 0, 8 );
            if ( ! empty( $same_as ) ) {
                $org_obj['sameAs'] = $same_as;
            }
        }
        $graph[] = $org_obj;

        $graph[] = array(
            '@type'           => 'WebSite',
            '@id'             => $home . '#website',
            'url'             => $home,
            'name'            => $site,
            'inLanguage'      => $in_lang,
            'description'     => get_bloginfo( 'description' ),
            'publisher'       => array( '@id' => $home . '#organization' ),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => $home . '?s={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ),
        );

        if ( is_singular( 'post' ) ) {
            global $post;
            if ( $post ) {
                $author_name = get_the_author_meta( 'display_name', $post->post_author );
                $author_role = (string) get_user_meta( $post->post_author, 'uask_author_role', true );
                $post_url    = get_permalink( $post->ID );
                $meta_desc   = trim( (string) get_post_meta( $post->ID, '_uask_meta_desc', true ) );
                $focus_kw    = trim( (string) get_post_meta( $post->ID, '_uask_focus_keyword', true ) );
                $plain_body  = trim( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) );
                $word_count  = '' !== $plain_body ? count( preg_split( '/\s+/u', $plain_body, -1, PREG_SPLIT_NO_EMPTY ) ) : 0;
                $cats        = get_the_category( $post->ID );
                $author_obj  = array(
                    '@type' => 'Person',
                    'name'  => $author_name,
                    'url'   => get_author_posts_url( $post->post_author ),
                );
                if ( '' !== $author_role ) {
                    $author_obj['jobTitle'] = $author_role;
                }
                $author_photo = esc_url_raw( (string) get_user_meta( $post->post_author, 'uask_author_photo_url', true ) );
                if ( '' !== $author_photo ) {
                    $author_obj['image'] = $author_photo;
                }
                $author_same_as = array_values( array_unique( array_merge( self::get_author_same_as( $post->post_author ), $same_as ) ) );
                if ( ! empty( $author_same_as ) ) {
                    $author_obj['sameAs'] = $author_same_as;
                }
                $article     = array(
                    '@type'            => 'BlogPosting',
                    'headline'         => get_the_title( $post->ID ),
                    'description'      => '' !== $meta_desc ? $meta_desc : wp_trim_words( $plain_body, 26, '...' ),
                    'inLanguage'       => $in_lang,
                    'wordCount'        => $word_count,
                    'datePublished'    => get_the_date( 'c', $post->ID ),
                    'dateModified'     => get_the_modified_date( 'c', $post->ID ),
                    'mainEntityOfPage' => $post_url,
                    'author'           => $author_obj,
                    'publisher'        => array( '@id' => $home . '#organization' ),
                );
                if ( ! empty( $cats[0]->name ) ) {
                    $article['articleSection'] = $cats[0]->name;
                }
                if ( '' !== $focus_kw ) {
                    $article['keywords'] = $focus_kw;
                }
                if ( has_post_thumbnail( $post->ID ) ) {
                    $img = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'full' );
                    if ( ! empty( $img[0] ) ) {
                        $article['image'] = $img[0];
                    }
                }
                $graph[] = $article;

                // BreadcrumbList.
                $items = array(
                    array( '@type' => 'ListItem', 'position' => 1, 'name' => apply_filters( 'uask_translate_ui', 'Home', 'home' ), 'item' => $home ),
                );
                $pos   = 2;
                if ( ! empty( $cats ) ) {
                    $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $cats[0]->name, 'item' => get_category_link( $cats[0]->term_id ) );
                }
                $items[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title( $post->ID ), 'item' => $post_url );
                $graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $items );

                // Optional FAQPage Schema when enabled and post includes nested/localized FAQ H2 + H3 Q&A blocks.
                if ( ! empty( $s_seo['enable_faq_schema'] ) ) {
                    $faq_items = self::extract_faq_entities( (string) $post->post_content );
                    if ( count( $faq_items ) >= 2 ) {
                        $graph[] = array(
                            '@type'      => 'FAQPage',
                            'mainEntity' => $faq_items,
                        );
                    }
                }

                // Optional structured JobPosting ONLY when explicitly filled out for genuine job posts.
                $is_job = get_post_meta( $post->ID, '_uask_is_job_posting', true );
                $org    = get_post_meta( $post->ID, '_uask_job_org', true );
                $valid  = get_post_meta( $post->ID, '_uask_job_valid_through', true );
                $loc    = get_post_meta( $post->ID, '_uask_job_location', true );
                if ( '1' === $is_job && '' !== $org && '' !== $valid ) {
                    $graph[] = array(
                        '@type'              => 'JobPosting',
                        'title'              => get_the_title( $post->ID ),
                        'description'        => wp_trim_words( wp_strip_all_tags( $post->post_content ), 120 ),
                        'datePosted'         => get_the_date( 'Y-m-d', $post->ID ),
                        'validThrough'       => $valid,
                        'hiringOrganization' => array(
                            '@type' => 'Organization',
                            'name'  => $org,
                        ),
                        'jobLocation'        => array(
                            '@type'   => 'Place',
                            'address' => array(
                                '@type'           => 'PostalAddress',
                                'addressLocality' => $loc ? $loc : 'Remote',
                            ),
                        ),
                    );
                }
            }
        } elseif ( is_author() ) {
            $author_obj = get_queried_object();
            if ( $author_obj && isset( $author_obj->ID ) ) {
                $a_name         = $author_obj->display_name;
                $a_bio          = get_the_author_meta( 'description', $author_obj->ID );
                $a_url          = get_author_posts_url( $author_obj->ID );
                $a_photo        = esc_url_raw( (string) get_user_meta( $author_obj->ID, 'uask_author_photo_url', true ) );
                $a_same_as      = array_values( array_unique( array_merge( self::get_author_same_as( $author_obj->ID ), $same_as ) ) );
                $graph[] = array(
                    '@type'      => 'ProfilePage',
                    '@id'        => $a_url . '#profilepage',
                    'url'        => $a_url,
                    'mainEntity' => array_filter( array(
                        '@type'       => 'Person',
                        '@id'         => $a_url . '#person',
                        'name'        => $a_name,
                        'description' => wp_strip_all_tags( (string) $a_bio ),
                        'url'         => $a_url,
                        'image'       => '' !== $a_photo ? $a_photo : null,
                        'sameAs'      => ! empty( $a_same_as ) ? $a_same_as : null,
                    ) ),
                );
            }
        }

        echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
    }

    /**
     * Extract structured FAQPage Q&A pairs from FAQ sections in post HTML for AIO & LLM visibility.
     *
     * @param string $html Post HTML content.
     * @return array
     */
    private static function extract_faq_entities( $html ) {
        if ( ! preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>(.*?)(?=<h2\b|$)/is', $html, $blocks, PREG_SET_ORDER ) ) {
            return array();
        }
        $chunk = '';
        foreach ( $blocks as $blk ) {
            $heading_txt = strtolower( trim( wp_strip_all_tags( $blk[1] ) ) );
            if ( preg_match( '/\b(faq|frequently asked|questions|preguntas|häufige|domande|perguntas|pertanyaan)\b|الأسئلة|سوالات|sık sorulan/iu', $heading_txt ) ) {
                $chunk = $blk[2];
                break;
            }
        }
        if ( '' === $chunk ) {
            return array();
        }
        if ( ! preg_match_all( '/<h3[^>]*>(.*?)<\/h3>\s*(<p[^>]*>.*?<\/p>)/is', $chunk, $matches, PREG_SET_ORDER ) ) {
            return array();
        }
        $entities = array();
        foreach ( array_slice( $matches, 0, 8 ) as $m ) {
            $q = trim( wp_strip_all_tags( $m[1] ) );
            $a = trim( wp_strip_all_tags( $m[2] ) );
            if ( '' !== $q && '' !== $a ) {
                $entities[] = array(
                    '@type'          => 'Question',
                    'name'           => $q,
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => $a,
                    ),
                );
            }
        }
        return $entities;
    }

    /**
     * Enforce strict AdSense "ads only on substantial publisher-content pages" policy guard.
     * Excludes 404/search/feed/author/date/attachment, static pages, thin posts (<300 words),
     * and sparse home/archive views (<3 posts).
     *
     * @return bool
     */
    public static function can_display_ads_on_current_request( $slot_key = '' ) {
        if ( is_admin() || is_404() || is_search() || is_feed() || is_preview() || is_author() || is_date() || is_attachment() ) {
            return false;
        }
        $s = self::get_settings();
        if ( ! empty( $s['protect_staff_self_clicks'] ) && function_exists( 'is_user_logged_in' ) && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
            return false;
        }
        if ( is_singular() && ( '' !== (string) get_post_field( 'post_password', get_queried_object_id(), 'raw' ) || 'publish' !== get_post_status( get_queried_object_id() ) ) ) {
            return false;
        }
        $recovery = ! empty( $s['ad_limit_recovery'] );
        if ( $recovery && in_array( $slot_key, array( '', 'header', 'footer' ), true ) ) {
            return false;
        }
        if ( self::is_in_safe_staging_mode( $s ) && in_array( $slot_key, array( '', 'header', 'before_content', 'footer' ), true ) ) {
            return false;
        }
        // Static pages (Contact, Privacy, Terms, About, Editorial Policy, Advertise, Sitemap) carry no ad slots by default.
        if ( is_page() ) {
            return $recovery ? false : (bool) apply_filters( 'uask_allow_ads_on_page', false, get_queried_object_id() );
        }
        if ( is_singular( 'post' ) ) {
            $post_id = get_queried_object_id();
            $raw     = $post_id ? (string) get_post_field( 'post_content', $post_id ) : '';
            if ( preg_match( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', $raw ) ) {
                return false;
            }
            $min_w   = $recovery ? 1000 : 300;
            static $len_cache = array();
            $ck = $post_id . '_' . strlen( $raw );
            if ( ! isset( $len_cache[ $ck ] ) ) {
                $plain = trim( wp_strip_all_tags( strip_shortcodes( $raw ) ) );
                $words = '' !== $plain ? preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY ) : array();
                $len_cache[ $ck ] = is_array( $words ) ? count( $words ) : 0;
            }
            if ( $len_cache[ $ck ] < $min_w ) {
                return false;
            }
            return true;
        }
        if ( $recovery ) {
            return false;
        }
        if ( is_home() || is_front_page() || is_archive() ) {
            global $wp_query;
            $count = ( $wp_query instanceof WP_Query ) ? (int) $wp_query->post_count : 0;
            if ( $count < 3 ) {
                return false;
            }
            return true;
        }
        if ( ! have_posts() && ! is_singular() ) {
            return false;
        }
        return true;
    }

    /**
     * Render AdSense-safe ad container ONLY on publisher-content screens when ad code is configured.
     */
    public static function render_ad_slot_output( $slot_key ) {
        if ( ! self::can_display_ads_on_current_request( $slot_key ) ) {
            return;
        }
        $s = self::get_settings();
        if ( self::is_in_safe_staging_mode( $s ) && self::$staging_slot_rendered ) {
            return;
        }
        $map = array(
            'header'         => 'ad_slot_header',
            'before_content' => 'ad_slot_before',
            'mid_content'    => 'ad_slot_mid',
            'after_content'  => 'ad_slot_after',
            'footer'         => 'ad_slot_footer',
        );
        if ( ! isset( $map[ $slot_key ] ) ) {
            return;
        }
        $code = trim( (string) ( $s[ $map[ $slot_key ] ] ?? '' ) );
        if ( '' === $code ) {
            return;
        }
        if ( self::is_in_safe_staging_mode( $s ) ) {
            self::$staging_slot_rendered = true;
        }
        $ad_label = esc_html( apply_filters( 'uask_translate_ui', __( 'Advertisement', 'universal-adsense-kit' ), 'advertisement' ) );
        echo '<div class="ap-ad-slot" aria-label="' . $ad_label . '"><span class="ap-ad-label">' . $ad_label . '</span>' . $code . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Inject optional mid-article ad slot safely after paragraph 3 on long articles.
     */
    public static function inject_mid_article_ad( $content ) {
        if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || ! self::can_display_ads_on_current_request( 'mid_content' ) ) {
            return $content;
        }
        $s = self::get_settings();
        if ( self::is_in_safe_staging_mode( $s ) && self::$staging_slot_rendered ) {
            return $content;
        }
        $code = trim( (string) ( $s['ad_slot_mid'] ?? '' ) );
        if ( '' === $code ) {
            return $content;
        }
        // Track nesting depth so we only inject after a top-level </p> (never inside containers or beside UI controls).
        $parts = preg_split( '/(<\/?(?:blockquote|table|ul|ol|figure|pre|form|nav|iframe)\b[^>]*>|<\/p>)/is', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
        if ( ! is_array( $parts ) || count( $parts ) < 7 ) {
            return $content;
        }
        $depth     = 0;
        $top_p_idx = array();
        $unsafe_rx = '/<h1\b|\[uask_contact_form\]|<form\b|<nav\b|<iframe\b|ap-pagination|wp-block-button|<button\b/is';
        $total_p   = count( $parts );
        foreach ( $parts as $i => $tok ) {
            if ( preg_match( '/^<(?:blockquote|table|ul|ol|figure|pre|form|nav|iframe)\b/i', $tok ) ) {
                $depth++;
            } elseif ( preg_match( '/^<\/(?:blockquote|table|ul|ol|figure|pre|form|nav|iframe)\b/i', $tok ) ) {
                $depth = max( 0, $depth - 1 );
            } elseif ( 0 === $depth && 0 === strcasecmp( '</p>', $tok ) ) {
                $prev_chunk = $parts[ $i - 1 ] ?? '';
                $next_chunk = ( $i + 1 < $total_p ) ? (string) $parts[ $i + 1 ] : '';
                if ( preg_match( $unsafe_rx, $prev_chunk ) || preg_match( $unsafe_rx, $next_chunk ) ) {
                    continue;
                }
                $top_p_idx[] = $i;
            }
        }
        if ( count( $top_p_idx ) < 5 ) {
            return $content;
        }
        if ( self::is_in_safe_staging_mode( $s ) ) {
            self::$staging_slot_rendered = true;
        }
        $target_idx           = $top_p_idx[2];
        $ad_label             = esc_html( apply_filters( 'uask_translate_ui', __( 'Advertisement', 'universal-adsense-kit' ), 'advertisement' ) );
        $ad_box               = '<div class="ap-ad-slot" aria-label="' . $ad_label . '"><span class="ap-ad-label">' . $ad_label . '</span>' . $code . '</div>';
        $parts[ $target_idx ] = $parts[ $target_idx ] . $ad_box;
        return implode( '', $parts );
    }

    /**
     * Render clean HTML Sitemap via [uask_sitemap] shortcode.
     */
    public static function render_html_sitemap() {
        ob_start();
        ?>
        <div class="uask-sitemap">
          <h2><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Core Pages', 'universal-adsense-kit' ), 'sm_pages' ) ); ?></h2>
          <ul>
            <?php
            $pages = get_pages( array( 'sort_column' => 'post_title', 'post_status' => 'publish', 'number' => 200 ) );
            $pages = wp_list_filter( $pages, array( 'post_password' => '' ) );
            if ( ! $pages ) {
                echo '<li>' . esc_html( apply_filters( 'uask_translate_ui', 'No public pages yet.', 'no_pages' ) ) . '</li>';
            }
            foreach ( $pages as $p ) {
                    if ( '' !== (string) $p->post_password ) {
                        continue;
                    }
                echo '<li><a href="' . esc_url( get_permalink( $p->ID ) ) . '">' . esc_html( $p->post_title ) . '</a></li>';
            }
            ?>
          </ul>

          <h2><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Topics & Categories', 'universal-adsense-kit' ), 'sm_cats' ) ); ?></h2>
          <ul>
            <?php
            $cats = get_categories( array( 'hide_empty' => true, 'orderby' => 'name' ) );
            if ( empty( $cats ) ) {
                echo '<li>' . esc_html( apply_filters( 'uask_translate_ui', __( 'Categories will appear automatically as articles are published.', 'universal-adsense-kit' ), 'empty_topic' ) ) . '</li>';
            } else {
                foreach ( $cats as $c ) {
                    echo '<li><a href="' . esc_url( get_category_link( $c->term_id ) ) . '">' . esc_html( $c->name ) . '</a> (' . esc_html( (string) $c->count ) . ')</li>';
                }
            }
            ?>
          </ul>

          <h2><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Recent Articles', 'universal-adsense-kit' ), 'sm_posts' ) ); ?></h2>
          <ul>
            <?php
            $posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 50 ) );
            if ( empty( $posts ) ) {
                echo '<li>' . esc_html( apply_filters( 'uask_translate_ui', 'Articles will appear here once published.', 'no_posts' ) ) . '</li>';
            } else {
                foreach ( $posts as $post_obj ) {
                    echo '<li><a href="' . esc_url( get_permalink( $post_obj->ID ) ) . '">' . esc_html( $post_obj->post_title ) . '</a></li>';
                }
            }
            ?>
          </ul>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    private static function settings_page_url( $extra_query = array() ) {
        $base = class_exists( 'UASK_Plugin' )
            ? admin_url( 'admin.php?page=uask-settings' )
            : admin_url( 'options-general.php?page=uask-settings' );
        return ! empty( $extra_query ) ? add_query_arg( $extra_query, $base ) : $base;
    }

    /**
     * Save settings from SEO, Ads & Indexing admin screen.
     */
    public static function handle_save_settings() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_save_settings' );

        $allow_raw_ad = current_user_can( 'unfiltered_html' );
        $clean_ad     = function ( $field ) use ( $allow_raw_ad ) {
            $val = wp_unslash( $_POST[ $field ] ?? '' );
            return $allow_raw_ad ? trim( (string) $val ) : wp_kses_post( (string) $val );
        };

        $raw_pub = trim( (string) wp_unslash( $_POST['adsense_pub_id'] ?? '' ) );
        $norm_pub = self::normalize_pub_id( sanitize_text_field( $raw_pub ) );
        $pub_warn = ( '' !== $raw_pub && '' === $norm_pub );

        $raw_approved = sanitize_text_field( wp_unslash( $_POST['uask_approved_date'] ?? '' ) );
        $approved_ok  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw_approved ) ? $raw_approved : '';
        $raw_cf7      = trim( sanitize_text_field( wp_unslash( $_POST['cf7_shortcode'] ?? '' ) ) );
        $cf7_ok       = preg_match( '~^\[contact-form-7\b[^\]]*\]$~i', $raw_cf7 ) ? $raw_cf7 : '';

        $seo = array(
            'adsense_pub_id'            => $norm_pub,
            'enable_auto_ads'           => ! empty( $_POST['enable_auto_ads'] ) ? 1 : 0,
            'ads_txt_custom'            => sanitize_textarea_field( wp_unslash( $_POST['ads_txt_custom'] ?? '' ) ),
            'ad_slot_header'            => $clean_ad( 'ad_slot_header' ),
            'ad_slot_before'            => $clean_ad( 'ad_slot_before' ),
            'ad_slot_mid'               => $clean_ad( 'ad_slot_mid' ),
            'ad_slot_after'             => $clean_ad( 'ad_slot_after' ),
            'ad_slot_footer'            => $clean_ad( 'ad_slot_footer' ),
            'enable_schema'             => ! empty( $_POST['enable_schema'] ) ? 1 : 0,
            'enable_meta_og'            => ! empty( $_POST['enable_meta_og'] ) ? 1 : 0,
            'noindex_thin_archives'     => ! empty( $_POST['noindex_thin_archives'] ) ? 1 : 0,
            'noindex_author_archives'   => ! empty( $_POST['noindex_author_archives'] ) ? 1 : 0,
            'protect_staff_self_clicks' => ! empty( $_POST['protect_staff_self_clicks'] ) ? 1 : 0,
            'safe_ad_staging'           => ! empty( $_POST['safe_ad_staging'] ) ? 1 : 0,
            'uask_approved_date'        => $approved_ok,
            'ad_limit_recovery'         => ! empty( $_POST['ad_limit_recovery'] ) ? 1 : 0,
            'redirect_attachments'      => ! empty( $_POST['redirect_attachments'] ) ? 1 : 0,
            'trim_wp_bloat'             => ! empty( $_POST['trim_wp_bloat'] ) ? 1 : 0,
            'disable_xmlrpc'            => ! empty( $_POST['disable_xmlrpc'] ) ? 1 : 0,
            'thin_cat_threshold'        => max( 2, min( 6, absint( $_POST['thin_cat_threshold'] ?? 3 ) ) ),
            'disable_pingbacks'         => ! empty( $_POST['disable_pingbacks'] ) ? 1 : 0,
            'use_cf7_instead'           => ! empty( $_POST['use_cf7_instead'] ) ? 1 : 0,
            'cf7_shortcode'             => $cf7_ok,
            'public_contact_email'      => sanitize_email( wp_unslash( $_POST['public_contact_email'] ?? '' ) ),
            'forward_email'             => sanitize_email( wp_unslash( $_POST['forward_email'] ?? '' ) ),
            'gsc_verification'          => self::clean_verification_token( wp_unslash( $_POST['gsc_verification'] ?? '' ) ),
            'bing_verification'         => self::clean_verification_token( wp_unslash( $_POST['bing_verification'] ?? '' ) ),
            'pinterest_verification'    => self::clean_verification_token( wp_unslash( $_POST['pinterest_verification'] ?? '' ) ),
            'yandex_verification'       => self::clean_verification_token( wp_unslash( $_POST['yandex_verification'] ?? '' ) ),
            'ga4_measurement_id'        => strtoupper( sanitize_text_field( wp_unslash( $_POST['ga4_measurement_id'] ?? '' ) ) ),
            'gtm_container_id'          => strtoupper( sanitize_text_field( wp_unslash( $_POST['gtm_container_id'] ?? '' ) ) ),
            'ga4_track_admins'          => ! empty( $_POST['ga4_track_admins'] ) ? 1 : 0,
            'ga4_require_consent'       => ! empty( $_POST['ga4_require_consent'] ) ? 1 : 0,
            'enable_faq_schema'         => ! empty( $_POST['enable_faq_schema'] ) ? 1 : 0,
            'local_city_region'         => sanitize_text_field( wp_unslash( $_POST['local_city_region'] ?? '' ) ),
            'social_profiles'           => sanitize_textarea_field( wp_unslash( $_POST['social_profiles'] ?? '' ) ),
            'enable_llms_txt'           => ! empty( $_POST['enable_llms_txt'] ) ? 1 : 0,
            'prevent_featured_crop'     => ! empty( $_POST['prevent_featured_crop'] ) ? 1 : 0,
            'auto_webp_upload'          => ! empty( $_POST['auto_webp_upload'] ) ? 1 : 0,
            'auto_image_alt'            => ! empty( $_POST['auto_image_alt'] ) ? 1 : 0,
        );
        // Preserve wizard-only options (e.g. external theme mode) on subsequent saves.
        $seo = array_replace( self::get_settings(), $seo );
        update_option( 'uask_seo_settings', $seo );
        if ( '' !== $seo['public_contact_email'] && is_email( $seo['public_contact_email'] ) ) {
            update_option( 'ap_public_contact_email', $seo['public_contact_email'] );
        }

        $design = get_option( 'uask_design_settings', array() );
        if ( ! is_array( $design ) ) {
            $design = array();
        }
        $design['cookie_notice']        = 0;
        $design['use_google_cmp']       = 1;
        $design['auto_hide_empty_cats'] = ! empty( $_POST['auto_hide_empty_cats'] ) ? 1 : 0;
        $design['thin_cat_threshold']   = $seo['thin_cat_threshold'];
        if ( '' !== $seo['public_contact_email'] && is_email( $seo['public_contact_email'] ) ) {
            $design['contact_email'] = $seo['public_contact_email'];
        }
        update_option( 'uask_design_settings', $design );

        self::sync_ads_txt_file( $seo );
        delete_transient( 'uask_ads_txt_probe' );
        delete_transient( 'uask_bot_parity_probe' );
        delete_transient( 'uask_ext_net_probe' );

        if ( class_exists( 'UASK_Indexing' ) ) {
            update_option( 'uask_indexnow_enabled', ! empty( $_POST['indexnow_enabled'] ) ? 1 : 0 );
        }

        $args = array( 'saved' => '1' );
        if ( $pub_warn ) {
            $args['pub_warn'] = '1';
        }
        wp_safe_redirect( self::settings_page_url( $args ) );
        exit;
    }

    /**
     * Resolve physical domain web-root path for /ads.txt (supports subfolder WordPress installs).
     *
     * @return string
     */
    public static function resolve_ads_txt_path() {
        $abs       = defined( 'ABSPATH' ) ? str_replace( '\\', '/', rtrim( ABSPATH, '/\\' ) ) : '';
        $site_path = trim( (string) wp_parse_url( site_url(), PHP_URL_PATH ), '/' );
        if ( '' !== $site_path && '' !== $abs ) {
            if ( ! empty( $_SERVER['DOCUMENT_ROOT'] ) ) {
                $doc_root = str_replace( '\\', '/', rtrim( sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ), '/\\' ) );
                if ( '' !== $doc_root && is_dir( $doc_root ) ) {
                    return $doc_root . '/ads.txt';
                }
            }
            $suffix = '/' . $site_path;
            if ( strlen( $abs ) > strlen( $suffix ) && substr( $abs, -strlen( $suffix ) ) === $suffix ) {
                $parent_root = substr( $abs, 0, -strlen( $suffix ) );
                if ( '' !== $parent_root && is_dir( $parent_root ) ) {
                    return $parent_root . '/ads.txt';
                }
            }
        }
        return ( '' !== $abs ? $abs . '/' : '' ) . 'ads.txt';
    }

    /* UASK_TOOL_BEGIN */
    /** Check complete Google seller fields, including the configured account when available. */
    public static function has_google_seller_record( $body, $expected = '' ) {
        $id = '' === $expected ? 'pub-\d{16}' : preg_quote( $expected, '~' );
        return (bool) preg_match( '~^\h*google\.com\h*,\h*' . $id . '\h*,\h*DIRECT(?:\h*,\h*f08c47fec0942fa0)?\h*(?:\#[^\r\n]*)?\r?$~im', (string) $body );
    }
    /**
     * Test live HTTP reachability of /ads.txt (detects Nginx/WAF static .txt 404 traps without false loopback errors).
     *
     * @return array{ok:bool,code:int,loopback_blocked?:bool,message:string}
     */
    public static function probe_ads_txt_endpoint() {
        $scheme = (string) wp_parse_url( home_url(), PHP_URL_SCHEME );
        $host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $port   = wp_parse_url( home_url(), PHP_URL_PORT );
        $url    = ( '' !== $scheme && '' !== $host )
            ? $scheme . '://' . $host . ( $port ? ':' . (int) $port : '' ) . '/ads.txt'
            : home_url( '/ads.txt' );

        $pub  = self::normalize_pub_id( self::get_settings()['adsense_pub_id'] ?? '' );
        if ( ! class_exists( 'UASK_Audit_Probes' ) ) {
            return array( 'ok' => false, 'loopback_blocked' => true, 'code' => 0, 'message' => 'Verify the public root ads.txt manually.' );
        }
        $r = UASK_Audit_Probes::request( $url, 'Desktop-Ref', 'seller' );
        if ( is_wp_error( $r ) ) {
            return array( 'ok' => false, 'loopback_blocked' => true, 'code' => 0, 'message' => 'Seller response unverified. ' . $r->get_error_message() );
        }
        $ok = 200 === $r['code'] && UASK_Audit_Probes::seller( $r['body'], $r['type'], $pub, self::get_settings()['ads_txt_custom'] );
        return array( 'ok' => $ok, 'code' => $r['code'], 'message' => $ok ? 'Root seller response verified.' : 'Check the public seller ID, response type and root ads.txt.' );
    }
    /* UASK_TOOL_END */

    /**
     * Merge or write physical domain-root ads.txt cleanly while preserving other ad networks' lines
     * and replacing any stale AdSense pub ID line previously managed by this plugin.
     *
     * @param array|null $settings Optional SEO settings array.
     * @return bool
     */
    public static function sync_ads_txt_file( $settings = null ) {
        if ( ! is_array( $settings ) ) {
            $settings = self::get_settings();
        }
        $pub      = self::normalize_pub_id( $settings['adsense_pub_id'] ?? '' );
        $prev_pub = self::normalize_pub_id( (string) get_option( 'uask_last_synced_pub', '' ) );
        $extra    = trim( (string) ( $settings['ads_txt_custom'] ?? '' ) );

        $wanted_lines = array();
        if ( '' !== $pub ) {
            $wanted_lines[] = "google.com, {$pub}, DIRECT, f08c47fec0942fa0";
        }
        if ( '' !== $extra ) {
            foreach ( preg_split( '/\r?\n/', $extra ) as $eline ) {
                $eline = trim( (string) $eline );
                if ( '' !== $eline ) {
                    $wanted_lines[] = $eline;
                }
            }
        }
        if ( empty( $wanted_lines ) || ! defined( 'ABSPATH' ) ) {
            return false;
        }

        // A subdirectory site might share the public web root with a different publisher.
        if ( is_multisite() || '' !== trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' ) || ! wp_is_file_mod_allowed( 'uask_ads_txt' ) ) {
            return false; // Use virtual endpoints on shared and read-only hosts.
        }
        $ads_path = self::resolve_ads_txt_path();
        if ( is_link( $ads_path ) ) {
            return false;
        }
        $target_dir = dirname( $ads_path );
        if ( ! is_writable( file_exists( $ads_path ) ? $ads_path : $target_dir ) ) {
            return false;
        }

        $marker       = '# Managed by AdVantage Press / UASK';
        $merged_lines = array();
        $existing     = null;

        if ( file_exists( $ads_path ) ) {
            $existing = @file_get_contents( $ads_path );
            if ( false === $existing ) {
                return false;
            }
            $is_managed = ( false !== strpos( $existing, $marker ) );
            foreach ( preg_split( '/\r?\n/', $existing ) as $old_line ) {
                $t = trim( (string) $old_line );
                if ( '' === $t || $t === $marker ) {
                    continue;
                }
                // Drop current pub line (to re-append cleanly) and stale previously-synced typo pub IDs ONLY in plugin-managed files.
                if ( '' !== $pub && false !== stripos( $t, 'google.com,' ) && false !== stripos( $t, $pub ) ) {
                    continue;
                }
                if ( $is_managed && '' !== $prev_pub && false !== stripos( $t, 'google.com,' ) && false !== stripos( $t, $prev_pub ) ) {
                    continue;
                }
                $merged_lines[] = $t;
            }
        }

        foreach ( $wanted_lines as $wl ) {
            if ( ! in_array( $wl, $merged_lines, true ) ) {
                $merged_lines[] = $wl;
            }
        }

        $content = $marker . "\n" . implode( "\n", $merged_lines ) . "\n";
        // Stage in the same directory so a short write cannot truncate an existing seller file.
        $tmp = @tempnam( $target_dir, 'uask-ads-' );
        if ( ! $tmp ) {
            return false;
        }
        $mode = null === $existing ? 0644 : ( @fileperms( $ads_path ) & 0777 );
        $written = realpath( dirname( $tmp ) ) === realpath( $target_dir )
            && strlen( $content ) === @file_put_contents( $tmp, $content, LOCK_EX )
            && @file_get_contents( $tmp ) === $content && $mode && @chmod( $tmp, $mode )
            && ! is_link( $ads_path )
            && ( null === $existing ? ! file_exists( $ads_path ) : $existing === @file_get_contents( $ads_path ) )
            && @rename( $tmp, $ads_path );
        if ( ! $written ) {
            @unlink( $tmp );
        }
        if ( $written && '' !== $pub ) {
            update_option( 'uask_last_synced_pub', $pub, false );
        }
        return $written;
    }

    /**
     * Export portable non-secret site configuration JSON for multi-domain replication.
     */
    public static function handle_export_json() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_export_json' );

        $seo_safe = self::get_settings();
        foreach ( array( 'adsense_pub_id', 'ads_txt_custom', 'forward_email', 'public_contact_email', 'gsc_verification', 'bing_verification', 'pinterest_verification', 'yandex_verification', 'ga4_measurement_id', 'gtm_container_id', 'ad_slot_header', 'ad_slot_before', 'ad_slot_mid', 'ad_slot_after', 'ad_slot_footer' ) as $priv_k ) {
            unset( $seo_safe[ $priv_k ] );
        }
        $d_safe = (array) get_option( 'uask_design_settings', array() );
        unset( $d_safe['contact_email'] );
        $payload = array( 'version' => UASK_VERSION, 'design' => $d_safe, 'seo' => $seo_safe );
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="universal-kit-preset.json"' );
        echo wp_json_encode( $payload, JSON_PRETTY_PRINT );
        exit;
    }

    /* UASK_FULL_ADMIN_BEGIN */
    private static function render_full_fields( $s, $d ) {
        $idx_on  = (int) get_option( 'uask_indexnow_enabled', 1 );
        $idx_key = get_option( 'uask_indexnow_key', '' );
        $idx_log = get_option( 'uask_indexnow_log', array() );
        ?>
            <div class="uask-grid-2">
              <div class="uask-seo-col">
                <div class="uask-card">
                  <h2><?php esc_html_e( 'Google AdSense & ads.txt', 'universal-adsense-kit' ); ?></h2>
                  <table class="form-table">
                    <tr>
                      <th><label for="adsense_pub_id">Publisher ID</label></th>
                      <td>
                        <input type="text" class="regular-text" id="adsense_pub_id" name="adsense_pub_id" value="<?php echo esc_attr( $s['adsense_pub_id'] ); ?>" placeholder="pub-1234567890123456">
                        <p class="description">Automatically serves <code><?php echo esc_html( home_url( '/ads.txt' ) ); ?></code> with <code>200 OK</code>.</p>
                      </td>
                    </tr>
                    <tr>
                      <th>Auto Ads / Verification</th>
                      <td>
                        <label class="uask-chk-row"><input type="checkbox" name="enable_auto_ads" value="1" <?php checked( ! empty( $s['enable_auto_ads'] ) ); ?>> <span>Inject official AdSense <code>adsbygoogle.js</code> in &lt;head&gt;</span></label>
                        <?php if ( self::has_site_kit_active() ) : ?>
                          <p class="description" style="color:#0369a1;margin-top:4px;"><strong>Google Site Kit Active:</strong> Duplicate UASK Auto-Ads/GA4 tags are auto-suppressed when Site Kit handles snippets; <code>/ads.txt</code>, verification &lt;meta&gt;, Schema &amp; policy guards stay active.</p>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <tr>
                      <th>Safe Ad Controls</th>
                      <td>
                        <label class="uask-chk-row"><input type="checkbox" name="protect_staff_self_clicks" value="1" <?php checked( ! empty( $s['protect_staff_self_clicks'] ) ); ?>> <span><strong>Protect Staff from Accidental Self-Clicks</strong> (hides live ads for logged-in editors/admins while keeping verification &lt;meta&gt; active)</span></label>
                        <div class="uask-inline-row" style="margin-top:6px;">
                          <label class="uask-chk-row" style="margin:0;padding-right:0;"><input type="checkbox" name="safe_ad_staging" value="1" <?php checked( ! empty( $s['safe_ad_staging'] ) ); ?>> <span><strong>Post-Approval Staging Mode (Days 1–14)</strong></span></label>
                          <input type="date" name="uask_approved_date" class="uask-compact-ctrl" value="<?php echo esc_attr( $s['uask_approved_date'] ); ?>">
                        </div>
                        <p class="description" style="margin:4px 0 8px;">Suppresses header, before-article, and footer slots (max 1 conservative in-content/after-article slot) during Days 1–14; keep Vignette &amp; Anchor overlays OFF in AdSense while your account seasons.</p>
                        <label class="uask-chk-row"><input type="checkbox" name="ad_limit_recovery" value="1" <?php checked( ! empty( $s['ad_limit_recovery'] ) ); ?>> <span><strong style="color:#b45309;">Ad Limit Active — Low-Pressure Recovery Mode</strong> (restricts ads strictly to single posts &ge; 1,000 words; pauses header/footer/archive slots)</span></label>
                      </td>
                    </tr>
                    <tr>
                      <th>GDPR Cookie Consent</th>
                      <td>
                        <div class="uask-cmp-callout"><strong>Official Google AdSense CMP Mode Active:</strong> No custom plugin or theme cookie popup is shown. Enable GDPR consent inside <em>AdSense Dashboard &rarr; Privacy &amp; Messaging</em> so visitors never see duplicate banners.</div>
                      </td>
                    </tr>
                    <tr>
                      <th><label for="ads_txt_custom">Extra ads.txt lines</label></th>
                      <td><textarea id="ads_txt_custom" name="ads_txt_custom" rows="2" class="large-text"><?php echo esc_textarea( $s['ads_txt_custom'] ); ?></textarea></td>
                    </tr>
                  </table>
                </div>

                <div class="uask-card" style="border-left:4px solid #1d4ed8;">
                  <h2><?php esc_html_e( 'Manual Google Search Console, Analytics (GA4 / GTM) & Off-Page SEO', 'universal-adsense-kit' ); ?></h2>
                  <table class="form-table">
                    <tr>
                      <th><label for="uask_gsc_verification">Search &amp; Social Verification</label></th>
                      <td>
                        <input type="text" class="regular-text" id="uask_gsc_verification" name="gsc_verification" value="<?php echo esc_attr( $s['gsc_verification'] ); ?>" placeholder="Google Search Console token or &lt;meta name='google-site-verification' ...&gt;">
                        <div class="uask-seo-subgrid">
                          <div>
                            <label class="uask-sub-lbl" for="uask_bing_verification">Bing / Copilot (<code>msvalidate.01</code>)</label>
                            <input type="text" class="regular-text" id="uask_bing_verification" name="bing_verification" value="<?php echo esc_attr( $s['bing_verification'] ); ?>" placeholder="msvalidate.01 token">
                          </div>
                          <div>
                            <label class="uask-sub-lbl" for="uask_pinterest_verification">Pinterest (<code>p:domain_verify</code>)</label>
                            <input type="text" class="regular-text" id="uask_pinterest_verification" name="pinterest_verification" value="<?php echo esc_attr( $s['pinterest_verification'] ?? '' ); ?>" placeholder="Optional Pinterest token">
                          </div>
                          <div>
                            <label class="uask-sub-lbl" for="uask_yandex_verification">Yandex Verification</label>
                            <input type="text" class="regular-text" id="uask_yandex_verification" name="yandex_verification" value="<?php echo esc_attr( $s['yandex_verification'] ?? '' ); ?>" placeholder="Optional Yandex token">
                          </div>
                        </div>
                      </td>
                    </tr>
                    <tr>
                      <th><label for="uask_ga4_id">Google Analytics 4 &amp; GTM</label></th>
                      <td>
                        <div class="uask-seo-subgrid" style="margin-top:0;">
                          <div><input type="text" class="regular-text" id="uask_ga4_id" name="ga4_measurement_id" value="<?php echo esc_attr( $s['ga4_measurement_id'] ); ?>" placeholder="GA4 ID: G-XXXXXXXXXX"></div>
                          <div><input type="text" class="regular-text" id="uask_gtm_id" name="gtm_container_id" value="<?php echo esc_attr( $s['gtm_container_id'] ); ?>" placeholder="GTM ID (optional): GTM-XXXXXXX"></div>
                        </div>
                        <label class="uask-chk-row" style="margin-top:6px;"><input type="checkbox" name="ga4_require_consent" value="1" <?php checked( ! empty( $s['ga4_require_consent'] ) ); ?>> <span><strong>Send Google Consent Mode v2 defaults before GA4 &amp; GTM</strong> (integrates with Official AdSense CMP)</span></label>
                        <label class="uask-chk-row"><input type="checkbox" name="ga4_track_admins" value="1" <?php checked( ! empty( $s['ga4_track_admins'] ) ); ?>> <span>Track logged-in Admin visits in GA4 (recommended unchecked)</span></label>
                      </td>
                    </tr>
                    <tr>
                      <th><label for="uask_local_city_region">Local SEO Area &amp; Social Profiles (Off-Page Schema)</label></th>
                      <td>
                        <input type="text" class="regular-text" id="uask_local_city_region" name="local_city_region" value="<?php echo esc_attr( $s['local_city_region'] ); ?>" placeholder="City / Region / Country (e.g. Austin, Texas, US)">
                        <textarea name="social_profiles" rows="2" class="large-text" style="margin-top:8px;" placeholder="Official Social Profile URLs (1 per line or comma-separated for Schema sameAs: Facebook, X, YouTube, LinkedIn)"><?php echo esc_textarea( $s['social_profiles'] ); ?></textarea>
                      </td>
                    </tr>
                  </table>
                </div>
              </div>

              <div class="uask-card">
                <h2><?php esc_html_e( 'Core Web Vitals, SEO & Navigation', 'universal-adsense-kit' ); ?></h2>
                <table class="form-table">
                  <tr>
                    <th>Smart Navigation</th>
                    <td>
                      <label class="uask-chk-row"><input type="checkbox" name="auto_hide_empty_cats" value="1" <?php checked( ! empty( $d['auto_hide_empty_cats'] ) ); ?>> <span>Auto-hide sparse/empty categories from menus</span></label>
                      <div class="uask-inline-row" style="margin-top:6px;">
                        <span style="font-size:12.5px;color:#475569;">Min posts before category is indexed &amp; shown:</span>
                        <select name="thin_cat_threshold" class="uask-compact-ctrl">
                          <option value="3" <?php selected( 3 === (int) ( $s['thin_cat_threshold'] ?? 3 ) ); ?>>3 posts (Standard)</option>
                          <option value="4" <?php selected( 4 === (int) ( $s['thin_cat_threshold'] ?? 3 ) ); ?>>4 posts (Strict)</option>
                        </select>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <th>SEO, AIO, LLM &amp; Media</th>
                    <td>
                      <label class="uask-chk-row"><input type="checkbox" name="enable_schema" value="1" <?php checked( ! empty( $s['enable_schema'] ) ); ?>> <span>Output Schema JSON-LD (Organization, WebSite, BlogPosting, Breadcrumbs)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="enable_faq_schema" value="1" <?php checked( ! empty( $s['enable_faq_schema'] ) ); ?>> <span>Output optional <code>FAQPage</code> Schema from FAQ sections (Google limits rich results mainly to gov/health; useful for structured Q&amp;A)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="enable_meta_og" value="1" <?php checked( ! empty( $s['enable_meta_og'] ) ); ?>> <span>Output Meta Descriptions, OpenGraph &amp; Twitter/X Cards (WP core outputs <code>max-image-preview:large</code>)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="enable_llms_txt" value="1" <?php checked( ! empty( $s['enable_llms_txt'] ) ); ?>> <span>Serve AI/LLM discovery index at <code><?php echo esc_html( home_url( '/llms.txt' ) ); ?></code> (ChatGPT, Claude, Perplexity, Gemini)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="prevent_featured_crop" value="1" <?php checked( ! empty( $s['prevent_featured_crop'] ) ); ?>> <span><strong>Never crop Featured Images on any theme</strong> (preserves full proportions via uncropped sizes + CSS)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="auto_webp_upload" value="1" <?php checked( ! empty( $s['auto_webp_upload'] ) ); ?>> <span>Auto-convert uploaded JPG/PNG &gt;100 KB to smaller WebP (100 KB target) (1200px max, small logos/screenshots skipped, originals retained on disk)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="auto_image_alt" value="1" <?php checked( ! empty( $s['auto_image_alt'] ) ); ?>> <span>Auto-fill missing image <code>alt</code> attributes from adjacent captions or paragraphs. Explicit empty alt text stays empty.</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="noindex_thin_archives" value="1" <?php checked( ! empty( $s['noindex_thin_archives'] ) ); ?>> <span>Add <code>noindex, follow</code> on Search, Date &amp; Thin Tag archives</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="noindex_author_archives" value="1" <?php checked( ! empty( $s['noindex_author_archives'] ) ); ?>> <span>Add <code>noindex, follow</code> on single-author <code>/author/*</code> archives</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="redirect_attachments" value="1" <?php checked( ! empty( $s['redirect_attachments'] ) ); ?>> <span>Redirect orphan media attachment pages (301)</span></label>
                    </td>
                  </tr>
                  <tr>
                    <th>Speed &amp; Contact Form</th>
                    <td>
                      <label class="uask-chk-row"><input type="checkbox" name="trim_wp_bloat" value="1" <?php checked( ! empty( $s['trim_wp_bloat'] ) ); ?>> <span>Remove WordPress head bloat (emoji JS, RSD, WLW, shortlink)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="disable_xmlrpc" value="1" <?php checked( ! empty( $s['disable_xmlrpc'] ) ); ?>> <span>Disable legacy <code>xmlrpc.php</code> pingbacks/bruteforce surface (recommended unless using Jetpack app)</span></label>
                      <label class="uask-chk-row"><input type="checkbox" name="use_cf7_instead" value="1" <?php checked( ! empty( $s['use_cf7_instead'] ) ); ?>> <span>Swap built-in form with Contact Form 7 shortcode:</span></label>
                      <input type="text" class="regular-text" name="cf7_shortcode" value="<?php echo esc_attr( $s['cf7_shortcode'] ); ?>" placeholder='[contact-form-7 id="123"]' style="margin-top:6px;">
                      <label class="uask-sub-lbl" for="uask_public_contact_email" style="margin-top:10px;">Public Contact Email (Footer / Contact Page)</label>
                      <input type="email" class="regular-text" id="uask_public_contact_email" name="public_contact_email" value="<?php echo esc_attr( $s['public_contact_email'] ?: get_option( 'ap_public_contact_email', '' ) ); ?>" placeholder="support@yourdomain.com">
                      <label class="uask-sub-lbl" for="uask_forward_email" style="margin-top:10px;">Central Contact Forwarding Email (Multi-Site Delivery Inbox)</label>
                      <input type="email" class="regular-text" id="uask_forward_email" name="forward_email" value="<?php echo esc_attr( $s['forward_email'] ); ?>" placeholder="Leave blank to deliver to WP admin email">
                      <p class="description">Tip: If using <code>support@yourdomain.com</code> without a mailbox, enable <strong>Cloudflare Email Routing</strong> &rarr; your main inbox and install an SMTP plugin (e.g. FluentSMTP) so replies never land in Spam.</p>
                    </td>
                  </tr>
                </table>
              </div>
            </div>

            <div class="uask-card" style="margin-top:20px;">
              <h2><?php esc_html_e( 'Zero-CLS Safe Ad Slots (Leave blank during initial AdSense review)', 'universal-adsense-kit' ); ?></h2>
              <p class="description" style="margin-bottom:12px;"><?php esc_html_e( 'Ads automatically stay disabled on Contact, Privacy, Terms, Disclaimer, 404, and Search pages. Keep Header Banner blank above the fold; Mid-Article & After-Article are safest post-approval.', 'universal-adsense-kit' ); ?></p>
              <div class="uask-seo-slot-grid">
                <div><label class="uask-sub-lbl">Header Banner (Leave Blank Recommended)</label><textarea name="ad_slot_header" rows="2" class="large-text"><?php echo esc_textarea( $s['ad_slot_header'] ); ?></textarea></div>
                <div><label class="uask-sub-lbl">Before Article</label><textarea name="ad_slot_before" rows="2" class="large-text"><?php echo esc_textarea( $s['ad_slot_before'] ); ?></textarea></div>
                <div><label class="uask-sub-lbl">Mid-Article (After 3rd Paragraph)</label><textarea name="ad_slot_mid" rows="2" class="large-text"><?php echo esc_textarea( $s['ad_slot_mid'] ); ?></textarea></div>
                <div><label class="uask-sub-lbl">After Article</label><textarea name="ad_slot_after" rows="2" class="large-text"><?php echo esc_textarea( $s['ad_slot_after'] ); ?></textarea></div>
                <div style="grid-column:1 / -1;"><label class="uask-sub-lbl">Footer Banner</label><textarea name="ad_slot_footer" rows="2" class="large-text"><?php echo esc_textarea( $s['ad_slot_footer'] ); ?></textarea></div>
              </div>
            </div>

            <div class="uask-card" style="margin-top:20px;">
              <h2><?php esc_html_e( 'Fast Indexing (IndexNow Auto-Push + Policy-Safe Google Discovery)', 'universal-adsense-kit' ); ?></h2>
              <p><label><input type="checkbox" name="indexnow_enabled" value="1" <?php checked( 1 === $idx_on ); ?>> Automatically push published &amp; updated URLs to <strong>IndexNow</strong> (Bing, Yandex, Seznam, Naver)</label></p>
              <p class="description">
                IndexNow Key Verification URL: <code><?php echo esc_html( home_url( '/' . $idx_key . '.txt' ) ); ?></code>
                <button type="button" class="button button-small" id="uask-test-idx-btn" style="margin-left:8px;">Verify Key &amp; Test Ping Now</button>
                <span id="uask-test-idx-res" style="margin-left:8px;font-weight:600;"></span><br>
                <em>Note:</em> Per Google Search Central rules, Google Indexing API is reserved strictly for <code>JobPosting</code> &amp; <code>BroadcastEvent</code> pages — normal blog posts are discovered cleanly via <code>wp-sitemap.xml</code> (&lt;lastmod&gt;), <code>robots.txt</code>, and Google Search Console.
              </p>
              <script>
              (function(){
                var b=document.getElementById('uask-test-idx-btn'),r=document.getElementById('uask-test-idx-res');
                if(!b||!r)return;
                b.addEventListener('click',function(){
                  b.disabled=true;r.textContent='Checking...';
                  var fd=new FormData();fd.append('action','uask_test_indexnow');fd.append('nonce','<?php echo esc_js( wp_create_nonce( 'uask_test_indexnow' ) ); ?>');
                  fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',{method:'POST',credentials:'same-origin',body:fd}).then(function(x){return x.json();}).then(function(j){
                    b.disabled=false;r.style.color=(j&&j.success&&j.data&&j.data.key_ok)?'#15803d':'#b45309';
                    r.textContent=(j&&j.data&&j.data.message)||'Done';
                  }).catch(function(){b.disabled=false;r.style.color='#b91c1c';r.textContent='Test failed';});
                });
              })();
              </script>

              <?php if ( ! empty( $idx_log ) && is_array( $idx_log ) ) : ?>
                <table class="widefat striped" style="margin-top:12px;">
                  <thead><tr><th>Time</th><th>URL</th><th>Result</th></tr></thead>
                  <tbody>
                    <?php foreach ( array_slice( array_reverse( $idx_log ), 0, 10 ) as $entry ) : ?>
                      <tr>
                        <td><?php echo esc_html( $entry['time'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $entry['url'] ?? '' ); ?></td>
                        <td><?php echo esc_html( $entry['status'] ?? '' ); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              <?php endif; ?>
            </div>
        <?php
    }

    private static function render_checklist() {
          $cnt_7  = count( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 50, 'date_query' => array( array( 'after' => '7 days ago' ) ), 'fields' => 'ids' ) ) );
          $cnt_30 = count( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 100, 'date_query' => array( array( 'after' => '30 days ago' ) ), 'fields' => 'ids' ) ) );
          ?>
          <details class="uask-card" style="margin-top:16px;border-left:4px solid #16a34a;">
            <summary style="cursor:pointer;font-weight:700;font-size:15px;">Post-Approval Continuity &amp; AdSense Payout Checklist</summary>
            <p class="description" style="margin-top:8px;">Recent fresh output: <strong><?php echo esc_html( (string) $cnt_7 ); ?></strong> post(s) in last 7 days &middot; <strong><?php echo esc_html( (string) $cnt_30 ); ?></strong> post(s) in last 30 days.</p>
            <ul style="list-style:disc;margin-left:20px;line-height:1.6;">
              <li>Identity Verification submitted accurately in AdSense &rarr; Payments &rarr; Verification check</li>
              <li>Follow the verification steps and deadlines in your AdSense account</li>
              <li>Check tax information requests in the Payments section of your account</li>
              <li>Review unusual traffic sources and keep <strong>Protect Staff from Accidental Self-Clicks</strong> checked</li>
            </ul>
          </details>
        <?php
    }
    /* UASK_FULL_ADMIN_END */

    /** Keep all SEO fields editable without the full installer dashboard in Stage 3. */
    private static function render_runtime_fields( $s, $d ) {
        $defaults = self::get_settings( true );
        $defaults['auto_hide_empty_cats'] = 1;
        $s['auto_hide_empty_cats'] = $d['auto_hide_empty_cats'] ?? 1;
        echo '<p>Lean runtime active. IndexNow and setup tools are no longer installed.</p><table class="form-table">';
        foreach ( $defaults as $key => $default ) {
            $name = esc_attr( $key );
            echo '<tr><th><label for="uask-' . $name . '">' . esc_html( ucwords( str_replace( '_', ' ', $key ) ) ) . '</label></th><td>';
            $attrs = ' id="uask-' . $name . '" name="' . $name . '"';
            if ( is_int( $default ) && 'thin_cat_threshold' !== $key ) {
                echo '<input type="checkbox"' . $attrs . ' value="1" ' . checked( ! empty( $s[ $key ] ), true, false ) . '>';
            } elseif ( 0 === strpos( $key, 'ad_slot_' ) || in_array( $key, array( 'social_profiles', 'ads_txt_custom' ), true ) ) {
                echo '<textarea class="large-text" rows="3"' . $attrs . '>' . esc_textarea( $s[ $key ] ) . '</textarea>';
            } else {
                echo '<input class="regular-text"' . $attrs . ' value="' . esc_attr( $s[ $key ] ) . '">';
            }
            echo '</td></tr>';
        }
        echo '</table>';
    }

    /**
     * Render SEO, Ads & Indexing settings screen.
     */
    public static function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $s       = self::get_settings();
        $raw_d   = get_option( 'uask_design_settings', array() );
        if ( is_array( $raw_d ) && ( ! empty( $raw_d['cookie_notice'] ) || empty( $raw_d['use_google_cmp'] ) ) ) {
            $raw_d['cookie_notice']  = 0;
            $raw_d['use_google_cmp'] = 1;
            update_option( 'uask_design_settings', $raw_d );
        }
        $d       = function_exists( 'ap_get_design_settings' ) ? ap_get_design_settings() : get_option( 'uask_design_settings', array() );
        $export  = wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_json' ), 'uask_export_json' );
        ?>
        <div class="wrap uask-wrap uask-seo-page">
          <h1><?php echo esc_html( method_exists( __CLASS__, 'render_full_fields' ) ? __( 'AdSense, Core Web Vitals, SEO & Fast Indexing', 'universal-adsense-kit' ) : 'AdSense & Ads.txt' ); ?></h1>
          <?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'universal-adsense-kit' ); ?></p></div>
          <?php endif; ?>
          <?php if ( isset( $_GET['pub_warn'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
            <div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Invalid AdSense Publisher ID format ignored — use pub- followed by 16 digits (e.g. pub-1234567890123456).', 'universal-adsense-kit' ); ?></p></div>
          <?php endif; ?>

          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="uask_save_settings">
            <?php wp_nonce_field( 'uask_save_settings' ); ?>

            <?php
            if ( method_exists( __CLASS__, 'render_full_fields' ) ) {
                self::render_full_fields( $s, $d );
            } else {
                self::render_runtime_fields( $s, $d );
            }
            ?>

            <div class="uask-seo-actions">
              <?php submit_button( __( 'Save All Settings', 'universal-adsense-kit' ), 'primary', 'submit', false ); ?>
              <a class="button" href="<?php echo esc_url( $export ); ?>"><?php esc_html_e( 'Export Design/SEO Preset JSON', 'universal-adsense-kit' ); ?></a>
            </div>
          </form>

          <?php
          if ( method_exists( __CLASS__, 'render_checklist' ) ) {
              self::render_checklist();
          }
          $log_404 = get_option( 'uask_404_log', array() );
          if ( is_array( $log_404 ) && ! empty( $log_404 ) ) :
              uasort( $log_404, function ( $a, $b ) { return ( (int) ( $b['hits'] ?? 0 ) ) <=> ( (int) ( $a['hits'] ?? 0 ) ); } );
              ?>
            <details class="uask-card" style="margin-top:16px;border-left:4px solid #b45309;">
              <summary style="cursor:pointer;font-weight:700;font-size:15px;">404 Monitor &rarr; 1-Click 301 Redirect (<?php echo esc_html( (string) count( $log_404 ) ); ?> Path(s))</summary>
              <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:8px 0 0;">
                <input type="hidden" name="action" value="uask_clear_404_log">
                <?php wp_nonce_field( 'uask_clear_404_log' ); ?>
                <button type="submit" class="button button-small">Clear 404 Log</button>
              </form>
              <table class="widefat striped" style="margin-top:10px;">
                <thead><tr><th>404 Path</th><th>Hits</th><th>Redirect To (1-Click 301)</th></tr></thead>
                <tbody>
                  <?php foreach ( array_slice( $log_404, 0, 10, true ) as $p404 => $info404 ) : ?>
                    <tr>
                      <td><code><?php echo esc_html( $p404 ); ?></code></td>
                      <td><?php echo esc_html( (string) ( $info404['hits'] ?? 1 ) ); ?></td>
                      <td>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px;align-items:center;">
                          <input type="hidden" name="action" value="uask_add_404_redirect">
                          <?php wp_nonce_field( 'uask_add_404_redirect' ); ?>
                          <input type="hidden" name="from_path" value="<?php echo esc_attr( $p404 ); ?>">
                          <input type="text" name="to_url" class="regular-text" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" value="<?php echo esc_attr( home_url( '/' ) ); ?>" style="max-width:260px;">
                          <button type="submit" class="button button-small">301 Redirect</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </details>
          <?php endif; ?>

          <?php
          if ( class_exists( 'UASK_Cleanup' ) ) {
              UASK_Cleanup::render_cleanup_card();
          }
          ?>
        </div>
        <?php
    }

    /**
     * Check if Day 1-14 Post-Approval Staging Mode is currently active.
     *
     * @param array|null $s Optional SEO settings.
     * @return bool
     */
    public static function is_in_safe_staging_mode( $s = null ) {
        if ( ! is_array( $s ) ) {
            $s = self::get_settings();
        }
        if ( empty( $s['safe_ad_staging'] ) ) {
            return false;
        }
        $raw_date = trim( (string) ( $s['uask_approved_date'] ?? '' ) );
        if ( '' === $raw_date ) {
            return true;
        }
        $ts = strtotime( $raw_date . ' 00:00:00 UTC' );
        if ( ! $ts ) {
            return true;
        }
        $now = function_exists( 'current_time' ) ? (int) current_time( 'timestamp', true ) : time();
        return ( $now - $ts ) <= ( 14 * 86400 );
    }

    /**
     * Collect unique per-author social/profile URLs for Person Schema sameAs.
     *
     * @param int $author_id Author user ID.
     * @return array
     */
    public static function get_author_same_as( $author_id ) {
        $urls = array();
        foreach ( array( 'uask_author_linkedin', 'uask_author_x', 'uask_author_website' ) as $mk ) {
            $u = esc_url_raw( trim( (string) get_user_meta( $author_id, $mk, true ) ) );
            if ( '' !== $u ) {
                $urls[] = $u;
            }
        }
        $wp_url = esc_url_raw( trim( (string) get_the_author_meta( 'user_url', $author_id ) ) );
        if ( '' !== $wp_url ) {
            $urls[] = $wp_url;
        }
        return array_values( array_unique( $urls ) );
    }

    /**
     * Render clean Author Photo & Social profile inputs inside WordPress User Profile.
     *
     * @param WP_User $user User being edited.
     */
    public static function render_author_social_fields( $user ) {
        if ( ! current_user_can( 'edit_user', $user->ID ) ) {
            return;
        }
        wp_nonce_field( 'uask_author_meta', 'uask_author_meta_nonce' );
        $photo = (string) get_user_meta( $user->ID, 'uask_author_photo_url', true );
        $li    = (string) get_user_meta( $user->ID, 'uask_author_linkedin', true );
        $x_url = (string) get_user_meta( $user->ID, 'uask_author_x', true );
        $web   = (string) get_user_meta( $user->ID, 'uask_author_website', true );
        ?>
        <h2><?php esc_html_e( 'AdVantage Press E-E-A-T Author Profile & Schema', 'universal-adsense-kit' ); ?></h2>
        <table class="form-table" role="presentation">
          <tr>
            <th><label for="uask_author_photo_url">Author Photo URL</label></th>
            <td><input type="url" name="uask_author_photo_url" id="uask_author_photo_url" value="<?php echo esc_attr( $photo ); ?>" class="regular-text" placeholder="https://yourdomain.com/wp-content/uploads/author.jpg"></td>
          </tr>
          <tr>
            <th><label for="uask_author_linkedin">LinkedIn URL</label></th>
            <td><input type="url" name="uask_author_linkedin" id="uask_author_linkedin" value="<?php echo esc_attr( $li ); ?>" class="regular-text" placeholder="https://www.linkedin.com/in/username"></td>
          </tr>
          <tr>
            <th><label for="uask_author_x">X (Twitter) URL</label></th>
            <td><input type="url" name="uask_author_x" id="uask_author_x" value="<?php echo esc_attr( $x_url ); ?>" class="regular-text" placeholder="https://x.com/username"></td>
          </tr>
          <tr>
            <th><label for="uask_author_website">Author Website / Portfolio URL</label></th>
            <td><input type="url" name="uask_author_website" id="uask_author_website" value="<?php echo esc_attr( $web ); ?>" class="regular-text" placeholder="https://author-site.com"></td>
          </tr>
        </table>
        <?php
    }

    /**
     * Save custom author E-E-A-T photo & social links cleanly.
     *
     * @param int $user_id Saved user ID.
     */
    public static function save_author_social_fields( $user_id ) {
        if ( ! current_user_can( 'edit_user', $user_id ) ) {
            return;
        }
        if ( ! isset( $_POST['uask_author_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['uask_author_meta_nonce'] ) ), 'uask_author_meta' ) ) {
            return;
        }
        foreach ( array( 'uask_author_photo_url', 'uask_author_linkedin', 'uask_author_x', 'uask_author_website' ) as $key ) {
            if ( isset( $_POST[ $key ] ) ) {
                $val = esc_url_raw( trim( (string) wp_unslash( $_POST[ $key ] ) ) );
                update_user_meta( $user_id, $key, $val );
            }
        }
    }

    /**
     * Disable legacy xmlrpc.php surface when enabled in Settings.
     *
     * @param bool $enabled Current flag.
     * @return bool
     */
    public static function filter_xmlrpc_enabled( $enabled ) {
        $s = self::get_settings();
        return ! empty( $s['disable_xmlrpc'] ) ? false : $enabled;
    }

    /**
     * Redirect consolidated or retired slugs cleanly via 301 when mapped in uask_redirects_301 (TODO-401).
     */
    public static function maybe_handle_301_redirects() {
        if ( is_admin() ) {
            return;
        }
        $map = get_option( 'uask_redirects_301', array() );
        if ( empty( $map ) || ! is_array( $map ) || empty( $_SERVER['REQUEST_URI'] ) ) {
            return;
        }
        static $norm_map = array();
        static $last_map = null;
        if ( $map !== $last_map ) {
            $norm_map = array();
            foreach ( $map as $from => $to ) {
                $nf = '/' . trim( (string) $from, '/' );
                if ( '/' !== $nf && is_string( $to ) && '' !== trim( $to ) ) {
                    $norm_map[ $nf ] = (string) $to;
                }
            }
            $last_map = $map;
        }
        $uri = wp_unslash( $_SERVER['REQUEST_URI'] );
        $rel = self::relative_request_path( $uri, home_url() );
        if ( '' === $rel ) {
            return;
        }
        $raw  = '/' . trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
        $dest = $norm_map[ $raw ] ?? $norm_map[ '/' . trim( $rel, '/' ) ] ?? '';
        $dest = wp_validate_redirect( esc_url_raw( $dest ), '' );
        if ( $dest && $raw !== '/' . trim( (string) wp_parse_url( $dest, PHP_URL_PATH ), '/' ) && wp_safe_redirect( $dest, 301 ) ) {
            exit;
        }
    }

    /** Atomically claim a site-local lease. Option API reads are not atomic across workers. */
    public static function claim_lease( $name, $ttl ) {
        global $wpdb;
        $now = time();
        $until = $now + (int) $ttl;
        $won = $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%d,'no')", $name, $until
        ) );
        if ( 0 === $won ) {
            $won = $wpdb->query( $wpdb->prepare(
                "UPDATE {$wpdb->options} SET option_value=%d WHERE option_name=%s AND CAST(option_value AS UNSIGNED)<=%d",
                $until, $name, $now
            ) );
        }
        return 1 === $won ? $until : false;
    }

    public static function release_lease( $name, $until ) {
        global $wpdb;
        $wpdb->delete( $wpdb->options, array( 'option_name' => $name, 'option_value' => (string) $until ) );
    }

    public static function maybe_log_404() {
        if ( is_admin() || ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
            return;
        }
        $uri = wp_unslash( $_SERVER['REQUEST_URI'] );
        $relative = self::relative_request_path( $uri, home_url() );
        if ( '' === $relative || '/' === $relative ) {
            return;
        }
        $path = '/' . trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
        if ( '/' === $path || preg_match( '/\.(?:css|js|png|jpe?g|webp|gif|svg|ico|map|woff2?|php|aspx?|jsp|cgi|sql|bak|zip|tar|gz)$|wp-login|xmlrpc|\.env|phpmyadmin|wp-config|wlwmanifest|wp-content\/(?:plugins|themes)\//i', rawurldecode( $path ) ) ) {
            return;
        }
        if ( preg_match( '~^/uask-check-missing-[a-zA-Z0-9]{18}/?$~', $relative ) || strlen( $path ) > 512 ||
            ! preg_match( '//u', $path ) || preg_match( '/[\x00-\x1f\x7f]/', rawurldecode( $path ) ) ) {
            return;
        }
        // Bounded sampling per path. A burst on one missing asset must not hide every other URL.
        $key = 'uask_404_wlock_' . md5( $path );
        if ( get_transient( $key ) ) {
            return;
        }
        $lease = self::claim_lease( 'uask_404_lease', 15 );
        if ( ! $lease ) {
            return;
        }
        try {
            wp_cache_delete( 'uask_404_log', 'options' );
            $log = (array) get_option( 'uask_404_log', array() );
            if ( (int) ( $log[ $path ]['last'] ?? 0 ) > time() - 60 ) {
                if ( wp_using_ext_object_cache() ) { set_transient( $key, 1, 60 ); }
                return;
            }
            $hits = min( 50, (int) ( $log[ $path ]['hits'] ?? 0 ) + 1 );
            unset( $log[ $path ] );
            $log[ $path ] = array( 'hits' => $hits, 'last' => time() );
            update_option( 'uask_404_log', array_slice( $log, -25, null, true ), false );
            if ( wp_using_ext_object_cache() ) { set_transient( $key, 1, 60 ); }
        } finally {
            self::release_lease( 'uask_404_lease', $lease );
        }
    }

    public static function handle_add_404_redirect() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_add_404_redirect' );
        $from = '/' . trim( (string) wp_unslash( $_POST['from_path'] ?? '' ), '/' );
        $to = wp_validate_redirect( esc_url_raw( trim( (string) wp_unslash( $_POST['to_url'] ?? '' ) ) ), '' );
        if ( '/' !== $from && '' !== $to && $from !== '/' . trim( (string) wp_parse_url( $to, PHP_URL_PATH ), '/' )
            && '' !== self::relative_request_path( $from, home_url() ) && ! preg_match( '/[?#]/', $from ) ) {
            $map = get_option( 'uask_redirects_301', array() );
            if ( ! is_array( $map ) ) {
                $map = array();
            }
            $map[ $from ] = $to;
            update_option( 'uask_redirects_301', $map );
            if ( ( get_option( 'uask_redirects_301', array() )[ $from ] ?? '' ) !== $to ) {
                wp_die( 'Redirect was not saved. The log entry has been retained.' );
            }
            $lease = self::claim_lease( 'uask_404_lease', 15 );
            if ( ! $lease ) { wp_die( 'Redirect saved. Log busy. Reload to review.' ); }
            wp_cache_delete( 'uask_404_log', 'options' );
            $log = get_option( 'uask_404_log', array() );
            if ( is_array( $log ) && isset( $log[ $from ] ) ) {
                unset( $log[ $from ] );
                update_option( 'uask_404_log', $log, false );
            }
            self::release_lease( 'uask_404_lease', $lease );
        }
        wp_safe_redirect( self::settings_page_url( array( 'saved' => '1' ) ) );
        exit;
    }

    public static function handle_clear_404_log() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_clear_404_log' );
        $lease = self::claim_lease( 'uask_404_lease', 15 );
        if ( ! $lease ) { wp_die( 'Log busy. Please retry.' ); }
        delete_option( 'uask_404_log' );
        self::release_lease( 'uask_404_lease', $lease );
        wp_safe_redirect( self::settings_page_url( array( 'saved' => '1' ) ) );
        exit;
    }

    public static function has_webp_support() {
        if ( function_exists( 'imagewebp' ) ) {
            return true;
        }
        try {
            return class_exists( 'Imagick' ) && (bool) Imagick::queryFormats( 'WEBP' );
        } catch ( Throwable $e ) {
            return false;
        }
    }

    public static function convert_file_to_webp( $file, $max_width = 1200, $target_kb = 100 ) {
        if ( ! self::has_webp_support() ) {
            return new WP_Error( 'uask_no_webp', 'Server PHP lacks GD imagewebp() and Imagick.' );
        }
        if ( '' === $file || ! file_exists( $file ) ) {
            return new WP_Error( 'uask_no_file', 'Image file not found on disk.' );
        }
        $ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png' ), true ) ) {
            return new WP_Error( 'uask_bad_ext', 'Only JPG and PNG sources can be converted. Existing WebP images are left intact.' );
        }
        if ( ! function_exists( 'wp_get_image_editor' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/image.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $head = (string) @file_get_contents( $file, false, null, 0, 65536 );
        if ( 'png' === $ext && ( false !== strpos( $head, 'acTL' ) || false === strpos( $head, 'IDAT' ) ) ) {
            return new WP_Error( 'uask_animation', 'Animated or unrecognized PNG preserved.' );
        }
        if ( 'png' !== $ext && ! function_exists( 'exif_read_data' ) && false !== strpos( $head, "Exif\0\0" ) ) {
            return new WP_Error( 'uask_orientation', 'Cannot check JPEG orientation on this host.' );
        }

        $tmp = $dest = '';
        $keep = false;
        try {
            $ed = wp_get_image_editor( $file );
            if ( is_wp_error( $ed ) ) {
                return $ed;
            }
            // GD cannot encode indexed PNGs directly. Promote only those, preserving alpha.
            if ( 'png' === $ext && $ed instanceof WP_Image_Editor_GD && isset( $head[25] ) && 3 === ord( $head[25] ) ) {
                unset( $ed );
                $tmp = tempnam( dirname( $file ), 'uask-' );
                $im = imagecreatefrompng( $file );
                if ( ! $tmp || ! $im || ! imagepalettetotruecolor( $im ) || ! imagealphablending( $im, false )
                    || ! imagesavealpha( $im, true ) || ! imagepng( $im, $tmp ) ) {
                    return new WP_Error( 'uask_palette', 'Could not preserve PNG transparency.' );
                }
                unset( $im );
                $ed = wp_get_image_editor( $tmp, array( 'mime_type' => 'image/png' ) );
                if ( is_wp_error( $ed ) ) {
                    return $ed;
                }
            }
            if ( 'png' !== $ext ) {
                $rotate = $ed->maybe_exif_rotate();
                if ( is_wp_error( $rotate ) ) {
                    return $rotate;
                }
            }
            $sz = $ed->get_size();
            if ( $sz['width'] > $max_width ) {
                $resize = $ed->resize( $max_width, null, false );
                if ( is_wp_error( $resize ) ) {
                    return $resize;
                }
            }
            $dir = dirname( $file );
            $candidate = $dir . '/' . wp_unique_filename( $dir, pathinfo( $file, PATHINFO_FILENAME ) . '.webp' );
            $handle = @fopen( $candidate, 'xb' );
            if ( ! $handle ) {
                return new WP_Error( 'uask_dest', 'Cannot reserve a unique WebP file.' );
            }
            fclose( $handle );
            $dest = $candidate;
            $q_steps = ( filesize( $file ) > 409600 ) ? array( 74, 58 ) : array( 82, 62 );
            foreach ( $q_steps as $q ) {
                $ed->set_quality( $q );
                $saved = $ed->save( $dest, 'image/webp' );
                clearstatcache( true, $dest );
                if ( is_wp_error( $saved ) ) {
                    return $saved;
                }
                $image = @getimagesize( $dest );
                if ( empty( $saved['path'] ) || realpath( $saved['path'] ) !== realpath( $dest )
                    || 'image/webp' !== ( $image['mime'] ?? '' ) || ! filesize( $dest ) ) {
                    return new WP_Error( 'uask_webp_fail', 'WebP output did not validate.' );
                }
                if ( filesize( $dest ) <= $target_kb * 1024 ) {
                    break;
                }
            }
            $keep = true;
            return array( 'path' => $dest, 'kb' => (int) round( filesize( $dest ) / 1024 ) );
        } catch ( Throwable $e ) {
            return new WP_Error( 'uask_editor', 'Image processing failed. Original preserved.' );
        } finally {
            if ( $tmp ) {
                @unlink( $tmp );
            }
            if ( ! $keep && $dest ) {
                @unlink( $dest );
            }
        }
    }

    /* UASK_TOOL_BEGIN */
    public static function optimize_attachment_to_webp( $attachment_id, $max_width = 1200, $target_kb = 100 ) {
        $file = function_exists( 'get_attached_file' ) ? (string) get_attached_file( $attachment_id ) : '';
        $res  = self::convert_file_to_webp( $file, $max_width, $target_kb );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        $dest = $res['path'];
        if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $mime = get_post_mime_type( $attachment_id );
        $old = wp_get_attachment_metadata( $attachment_id, true );
        try {
            if ( ! update_attached_file( $attachment_id, $dest )
                || is_wp_error( wp_update_post( array( 'ID' => $attachment_id, 'post_mime_type' => 'image/webp' ), true ) ) ) {
                throw new RuntimeException();
            }
            $meta = wp_generate_attachment_metadata( $attachment_id, $dest );
            if ( empty( $meta['file'] ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
                throw new RuntimeException();
            }
            wp_update_attachment_metadata( $attachment_id, $meta );
            $stored = wp_get_attachment_metadata( $attachment_id, true );
            if ( ( $stored['file'] ?? '' ) !== $meta['file'] ) {
                throw new RuntimeException();
            }
        } catch ( Throwable $e ) {
            if ( isset( $dest ) && $dest !== $file && file_exists( $dest ) ) { @unlink( $dest ); }
            update_attached_file( $attachment_id, $file );
            wp_update_post( array( 'ID' => $attachment_id, 'post_mime_type' => $mime ) );
            wp_update_attachment_metadata( $attachment_id, $old );
            return new WP_Error( 'uask_webp_metadata', 'Metadata update failed. Original attachment restored.' );
        }
        return $res;
    }
    /* UASK_TOOL_END */

    public static function maybe_auto_convert_upload_webp( $upload ) {
        if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) || empty( $upload['type'] ) ) {
            return $upload;
        }
        if ( ! in_array( $upload['type'], array( 'image/jpeg', 'image/png' ), true ) || ! self::has_webp_support() ) {
            return $upload;
        }
        $s = self::get_settings();
        if ( empty( $s['auto_webp_upload'] ) ) {
            return $upload;
        }
        $src     = (string) $upload['file'];
        $orig_sz = file_exists( $src ) ? (int) filesize( $src ) : 0;
        $url = (string) ( $upload['url'] ?? '' );
        if ( $orig_sz <= 102400 || ! preg_match( '~/(?:[^/?#]+)\.(?:jpe?g|png)$~i', $url )
            || rawurldecode( basename( $url ) ) !== basename( $src ) ) {
            return $upload;
        }
        $res     = self::convert_file_to_webp( $src, 1200, 100 );
        if ( is_wp_error( $res ) || empty( $res['path'] ) ) {
            return $upload;
        }
        $dest = $res['path'];
        if ( $dest !== $src && (int) filesize( $dest ) < $orig_sz ) {
            $upload['file'] = $dest;
            $upload['url']  = substr( $url, 0, strrpos( $url, '/' ) + 1 ) . rawurlencode( basename( $dest ) );
            $upload['type'] = 'image/webp';
        } elseif ( $dest !== $src && file_exists( $dest ) ) {
            @unlink( $dest );
        }
        return $upload;
    }

    public static function build_clean_alt_text( $att_id, $fallback_title = '' ) {
        $parent_id = function_exists( 'wp_get_post_parent_id' ) ? (int) wp_get_post_parent_id( $att_id ) : 0;
        if ( $parent_id > 0 && '' === $fallback_title ) {
            $fallback_title = get_the_title( $parent_id );
        }
        $raw = '' !== trim( (string) $fallback_title ) ? $fallback_title : ( $att_id ? get_the_title( $att_id ) : '' );
        $raw = preg_replace( '/\.(?:jpe?g|png|webp|gif)$/i', '', (string) $raw );
        $raw = preg_replace( '/[-_]+/', ' ', $raw );
        return trim( ucwords( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $raw ) ) ) ) );
    }

    /** Featured images are commonly assigned after the upload hook has already run. */
    public static function featured_alt_on_assignment( $meta_id, $post_id, $key, $value ) {
        if ( '_thumbnail_id' !== $key || ! is_numeric( $value ) || empty( self::get_settings()['auto_image_alt'] ) ) {
            return;
        }
        $att_id = (int) $value;
        if ( $att_id && wp_attachment_is_image( $att_id ) && (int) wp_get_post_parent_id( $att_id ) === (int) $post_id
            && ! metadata_exists( 'post', $att_id, '_wp_attachment_image_alt' ) ) {
            $title = sanitize_text_field( (string) get_post_field( 'post_title', $post_id, 'raw' ) );
            if ( '' !== $title ) {
                add_post_meta( $att_id, '_wp_attachment_image_alt', wp_slash( $title ), true );
            }
        }
    }

    public static function maybe_auto_fill_attachment_alt( $att_id ) {
        $s = self::get_settings();
        if ( empty( $s['auto_image_alt'] ) || ( function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $att_id ) ) ) {
            return;
        }
        // Uploads are not necessarily featured. Never infer descriptive ALT from filenames.
        $parent = wp_get_post_parent_id( $att_id );
        if ( $parent && (int) get_post_thumbnail_id( $parent ) === (int) $att_id && ! metadata_exists( 'post', $att_id, '_wp_attachment_image_alt' ) ) {
            add_post_meta( $att_id, '_wp_attachment_image_alt', sanitize_text_field( (string) get_post_field( 'post_title', $parent, 'raw' ) ), true );
        }
    }

    public static function fallback_attachment_alt_attr( $attr, $attachment, $size = '' ) {
        if ( array_key_exists( 'alt', $attr ) || ! empty( $attr['aria-hidden'] ) || in_array( $attr['role'] ?? '', array( 'none', 'presentation' ), true ) ) {
            return $attr;
        }
        $s = self::get_settings();
        if ( empty( $s['auto_image_alt'] ) ) {
            return $attr;
        }
        $att_id = ( is_object( $attachment ) && isset( $attachment->ID ) ) ? (int) $attachment->ID : 0;
        $post_id = get_the_ID();
        $alt = $att_id && $post_id && (int) get_post_thumbnail_id( $post_id ) === $att_id ? wp_strip_all_tags( get_the_title( $post_id ) ) : '';
        if ( '' !== $alt ) {
            $attr['alt'] = $alt;
        }
        return $attr;
    }

    public static function fill_missing_content_img_alts( $content ) {
        $html = (string) $content;
        if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || false === stripos( $html, '<img' ) ) {
            return $content;
        }
        $s = self::get_settings();
        if ( empty( $s['auto_image_alt'] ) ) {
            return $content;
        }
        // Byte offsets splice the original HTML. Only read complete UTF-8 context.
        $pattern = '~(?:<!--.*?-->|<(script|style|textarea|pre|code)\b[^>]*>.*?</\1\s*>)(*SKIP)(*F)|<img\b((?:[^>"\']++|"[^"]*"|\'[^\']*\')*)>~is';
        if ( ! preg_match_all( $pattern, $html, $images, PREG_OFFSET_CAPTURE ) ) {
            return $content;
        }
        $out = '';
        $pos = 0;
        foreach ( $images[0] as $idx => $match ) {
            list( $tag, $start ) = $match;
            $out .= substr( $html, $pos, $start - $pos );
            $pos = $start + strlen( $tag );
            $attrs = $images[2][ $idx ][0];
            if ( preg_match( '~\salt(?=\s|=|/|$)|data:image/|\.svg(?:[?#"\'\s]|$)|\s(?:width|height)\s*=\s*["\']?[01](?:px)?(?=["\'\s/]|$)|\s(?:aria-hidden\s*=\s*["\']?true|role\s*=\s*["\']?(?:presentation|none))~i', $attrs ) ) {
                $out .= $tag;
                continue;
            }
            $end = min( strlen( $html ), $pos + 1280 );
            while ( $end > $pos && isset( $html[ $end ] ) && 128 === ( ord( $html[ $end ] ) & 192 ) ) {
                --$end;
            }
            $window = substr( $html, $pos, $end - $pos );
            if ( ! preg_match( '~^\s*(?:</(?:a|picture|p)>\s*)*(?:<!--.*?-->\s*)*<(figcaption|p)\b[^>]*>((?:(?!<img\b).)*?)</\1\s*>~isu', $window, $ctx ) ) {
                $out .= $tag;
                continue;
            }
            $plain = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $ctx[2] ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            $plain = preg_replace( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/iu', '', $plain );
            $words = preg_split( '/\s+/u', trim( $plain ), 9, PREG_SPLIT_NO_EMPTY );
            $snippet = trim( implode( ' ', array_slice( (array) $words, 0, 8 ) ), " \t\n\r\0\x0B.,;:!-" );
            $out .= '' === $snippet ? $tag : '<img alt="' . esc_attr( $snippet ) . '"' . $attrs . '>';
        }
        return $out . substr( $html, $pos );
    }

    /**
     * Lightweight Missed-Schedule Auto-Healer throttled to once per 15 minutes.
     * Strictly skips overdue posts still containing [VERIFY] or [ADD YOUR OWN] placeholders.
     */
    public static function heal_missed_schedules() {
        if ( ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) {
            return;
        }
        if ( get_transient( 'uask_missed_sched_lock' ) ) {
            return;
        }
        set_transient( 'uask_missed_sched_lock', 1, 900 );
        global $wpdb;
        if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || empty( $wpdb->posts ) ) {
            return;
        }
        $overdue = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_status = 'future' AND post_type = 'post' AND post_date_gmt > '0000-00-00 00:00:00' AND post_date_gmt <= %s ORDER BY post_date_gmt ASC LIMIT 5",
                gmdate( 'Y-m-d H:i:s' )
            )
        );
        if ( empty( $overdue ) || ! function_exists( 'wp_publish_post' ) ) {
            return;
        }
        foreach ( $overdue as $row ) {
            $blob = (string) ( $row->post_title ?? '' ) . "\n" . (string) ( $row->post_content ?? '' );
            if ( preg_match( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', html_entity_decode( wp_strip_all_tags( $blob ), ENT_QUOTES, 'UTF-8' ) ) ) {
                continue;
            }
            wp_publish_post( (int) $row->ID );
        }
    }
}
