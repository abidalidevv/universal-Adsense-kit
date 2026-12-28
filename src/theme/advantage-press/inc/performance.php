<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Add defer attribute to theme script for non-blocking render.
 */
function ap_defer_theme_script( $tag, $handle ) {
    if ( 'ap-main' === $handle && false === strpos( $tag, 'defer' ) ) {
        return str_replace( ' src=', ' defer src=', $tag );
    }
    return $tag;
}
add_filter( 'script_loader_tag', 'ap_defer_theme_script', 10, 2 );

/**
 * Optional Core Web Vitals head cleanup toggled via plugin or default-on safe optimizations.
 */
function ap_apply_cwv_hygiene() {
    $seo = get_option( 'uask_seo_settings', array() );
    $trim_bloat = ! isset( $seo['trim_wp_bloat'] ) || ! empty( $seo['trim_wp_bloat'] );

    if ( $trim_bloat ) {
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
        remove_action( 'admin_print_styles', 'print_emoji_styles' );
        remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
        remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
        remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
        remove_action( 'wp_head', 'wp_generator' );
        remove_action( 'wp_head', 'rsd_link' );
        remove_action( 'wp_head', 'wlwmanifest_link' );
        remove_action( 'wp_head', 'wp_shortlink_wp_head' );
        remove_action( 'wp_head', 'rest_output_link_wp_head' );
    }
}
add_action( 'init', 'ap_apply_cwv_hygiene' );

/**
 * Render an AdSense-safe container only when ad HTML/ID is configured.
 */
function ap_render_ad_slot( $slot_key ) {
    if ( ! apply_filters( 'uask_can_render_ad_slot', true, $slot_key ) ) {
        return;
    }
    do_action( 'uask_render_ad_slot', $slot_key );
}

/**
 * Fallback AdSense verification, Auto Ads, robots.txt & thin-archive SEO if user runs Stage 3 Plugin Uninstall.
 * Strict ad eligibility helper for standalone theme mode (mirrors plugin guard).
 */
function ap_can_display_ads() {
    if ( is_admin() || is_404() || is_search() || is_feed() || is_preview() || is_author() || is_date() || is_attachment() ) {
        return false;
    }
    if ( is_singular() && ( '' !== (string) get_post_field( 'post_password', get_queried_object_id(), 'raw' ) || 'publish' !== get_post_status( get_queried_object_id() ) ) ) {
        return false;
    }
    $seo_opt = get_option( 'uask_seo_settings', array() );
    if ( ! is_array( $seo_opt ) ) {
        $seo_opt = array();
    }
    $protect_staff = array_key_exists( 'protect_staff_self_clicks', $seo_opt ) ? ! empty( $seo_opt['protect_staff_self_clicks'] ) : true;
    if ( $protect_staff && function_exists( 'is_user_logged_in' ) && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
        return false;
    }
    $recovery = ! empty( $seo_opt['ad_limit_recovery'] );
    if ( is_page() ) {
        return $recovery ? false : (bool) apply_filters( 'uask_allow_ads_on_page', false, get_queried_object_id() );
    }
    if ( is_singular( 'post' ) ) {
        $post_id = get_queried_object_id();
        $raw = $post_id ? (string) get_post_field( 'post_content', $post_id ) : '';
        if ( preg_match( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', $raw ) ) {
            return false;
        }
        $plain = trim( wp_strip_all_tags( strip_shortcodes( $raw ) ) );
        $words   = '' !== $plain ? preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY ) : array();
        $min_w   = $recovery ? 1000 : 300;
        return is_array( $words ) && count( $words ) >= $min_w;
    }
    if ( $recovery ) {
        return false;
    }
    if ( is_home() || is_front_page() || is_archive() ) {
        global $wp_query;
        return ( $wp_query instanceof WP_Query ) && (int) $wp_query->post_count >= 3;
    }
    return have_posts() || is_singular();
}

/**
 * Fallback AdSense verification, guarded Auto Ads, robots.txt & thin-archive SEO if user runs Stage 3 Plugin Uninstall.
 */
function ap_standalone_runtime_hooks() {
    if ( class_exists( 'UASK_AdSense_SEO' ) ) {
        return;
    }
    $fallback = get_option( 'ap_standalone_seo', array() );
    if ( empty( $fallback ) || ! is_array( $fallback ) ) {
        return;
    }

    add_action( 'wp_head', function () use ( $fallback ) {
        $pub = sanitize_text_field( (string) ( $fallback['pub_id'] ?? '' ) );
        if ( '' !== $pub ) {
            $client = 'ca-' . $pub;
            echo '<meta name="google-adsense-account" content="' . esc_attr( $client ) . '">' . "\n";
            $sk_opt = get_option( 'googlesitekit_adsense_settings', null );
            $sk_ads = defined( 'GOOGLESITEKIT_VERSION' ) && ( ! is_array( $sk_opt ) || ! array_key_exists( 'useSnippet', $sk_opt ) || ! empty( $sk_opt['useSnippet'] ) );
            $settings = (array) get_option( 'uask_seo_settings', array() );
            $approved = (string) ( $settings['uask_approved_date'] ?? ( $fallback['uask_approved_date'] ?? '' ) );
            $start    = '' === $approved ? false : strtotime( $approved . ' 00:00:00 UTC' );
            $stg_flag = array_key_exists( 'safe_ad_staging', $settings ) ? ! empty( $settings['safe_ad_staging'] ) : ! empty( $fallback['safe_ad_staging'] );
            $rec_flag = array_key_exists( 'ad_limit_recovery', $settings ) ? ! empty( $settings['ad_limit_recovery'] ) : ! empty( $fallback['ad_limit_recovery'] );
            $staging  = $stg_flag && ( ! $start || time() - $start <= 14 * DAY_IN_SECONDS );
            // Fail closed: require explicit uask_seo_settings or ap_standalone_seo staging/recovery flags before Auto Ads.
            if ( ! $sk_ads && ! $staging && ! $rec_flag && ! empty( $fallback['enable_auto_ads'] ) && ( ! empty( $settings ) || array_key_exists( 'safe_ad_staging', $fallback ) ) && ap_can_display_ads() ) {
                echo '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . esc_attr( $client ) . '" crossorigin="anonymous"></script>' . "\n";
            }
        }
    }, 2 );

    add_filter( 'robots_txt', function ( $output, $public ) {
        if ( ! $public ) {
            return $output;
        }
        if ( false === stripos( $output, 'Mediapartners-Google' ) ) {
            $output .= "\nUser-agent: Mediapartners-Google\nAllow: /\n";
        }
        return $output;
    }, 20, 2 );

    $noindex_author = ! array_key_exists( 'noindex_author_archives', $fallback ) || ! empty( $fallback['noindex_author_archives'] );
    if ( ! empty( $fallback['noindex_thin_archives'] ) || $noindex_author ) {
        add_filter( 'wp_robots', function ( $robots ) use ( $fallback, $noindex_author ) {
            if ( $noindex_author && is_author() ) {
                $authors = get_users( array( 'has_published_posts' => array( 'post' ), 'fields' => 'ID', 'number' => 2 ) );
                if ( ! is_array( $authors ) || count( $authors ) < 2 ) {
                    $robots['noindex'] = true;
                    $robots['follow']  = true;
                }
            }
            if ( ! empty( $fallback['noindex_thin_archives'] ) && ( is_search() || is_date() || is_404() ) ) {
                $robots['noindex'] = true;
                $robots['follow']  = true;
            }
            return $robots;
        } );
    }
}
add_action( 'init', 'ap_standalone_runtime_hooks', 15 );
