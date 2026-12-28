<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Policy-safe fast indexing: IndexNow auto-push on publish/update + GSC quick links + accurate sitemap lastmod.
 */
class UASK_Indexing {

    /**
     * Hook publishing lifecycle and admin shortcuts.
     */
    public static function init() {
        add_action( 'transition_post_status', array( __CLASS__, 'on_post_publish' ), 10, 3 );
        add_action( 'wp_ajax_uask_test_indexnow', array( __CLASS__, 'ajax_test_indexnow' ) );
        add_filter( 'post_row_actions', array( __CLASS__, 'add_row_actions' ), 10, 2 );
        add_filter( 'wp_sitemaps_posts_entry', array( __CLASS__, 'ensure_sitemap_lastmod' ), 10, 2 );
        add_action( 'rss2_head', array( __CLASS__, 'output_websub_hub_link' ) );
        add_action( 'atom_head', array( __CLASS__, 'output_websub_hub_link' ) );
    }

    /**
     * Advertise WebSub / PubSubHubbub hub inside RSS2 feed for instant crawl notifications.
     */
    public static function output_websub_hub_link() {
        echo '<atom:link rel="hub" href="https://pubsubhubbub.appspot.com/" />' . "\n";
    }

    /**
     * Notify IndexNow when a post or page is published or updated while live.
     *
     * @param string  $new_status New status.
     * @param string  $old_status Previous status.
     * @param WP_Post $post       Post object.
     */
    private static function is_local_host( $host ) {
        $h = strtolower( trim( (string) $host, '[] ' ) );
        if ( '' === $h || in_array( $h, array( 'localhost', '127.0.0.1', '::1' ), true ) || preg_match( '/\.(?:local|test|invalid|localhost)$/', $h ) ) {
            return true;
        }
        if ( false !== filter_var( $h, FILTER_VALIDATE_IP ) ) {
            return false === filter_var( $h, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
        }
        return false;
    }

    public static function on_post_publish( $new_status, $old_status, $post ) {
        if ( 'publish' !== $new_status || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) || '' !== (string) $post->post_password ) {
            return;
        }
        if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
            return;
        }

        // Prevent duplicate ping within 5 minutes for the same post.
        $guard = 'uask_idx_lock_' . $post->ID;
        if ( get_transient( $guard ) ) {
            return;
        }

        $skip_slugs = array( 'privacy-policy', 'terms-and-conditions', 'cookie-policy', 'disclaimer', 'html-sitemap', 'editorial-policy', 'contact-us', 'about-us' );
        $want_websub = ( 'post' === $post->post_type && 'publish' !== $old_status );
        $want_inow   = (bool) get_option( 'uask_indexnow_enabled', 1 ) && ! ( 'page' === $post->post_type && in_array( (string) $post->post_name, $skip_slugs, true ) );
        if ( ! $want_websub && ! $want_inow ) {
            return;
        }
        set_transient( $guard, 1, 300 );

        $permalink = get_permalink( $post->ID );
        if ( $want_websub ) {
            self::push_websub( $permalink );
        }
        if ( $want_inow ) {
            self::push_indexnow( $permalink, false );
        }
    }

    /**
     * Ping WebSub (PubSubHubbub) hub with RSS2 feed & post URL for rapid discovery.
     *
     * @param string $post_url Optional published post URL.
     */
    public static function push_websub( $post_url = '' ) {
        $host = wp_parse_url( home_url(), PHP_URL_HOST );
        if ( self::is_local_host( $host ) ) {
            return;
        }
        $feed_url = function_exists( 'get_feed_link' ) ? get_feed_link( 'rss2' ) : home_url( '/feed/' );
        $targets  = array_unique( array_filter( array( $feed_url, $post_url ) ) );
        foreach ( $targets as $hub_target ) {
            wp_remote_post(
                'https://pubsubhubbub.appspot.com/',
                array(
                    'timeout'  => 2,
                    'blocking' => false,
                    'body'     => array(
                        'hub.mode' => 'publish',
                        'hub.url'  => $hub_target,
                    ),
                )
            );
        }
    }

    /**
     * Send URL to IndexNow endpoint cleanly (non-blocking during editor publish by default).
     *
     * @param string $url      Target permalink.
     * @param bool   $blocking Whether to wait synchronously for HTTP response code.
     */
    public static function push_indexnow( $url, $blocking = false ) {
        $key = (string) get_option( 'uask_indexnow_key', '' );
        if ( '' === $key || '' === $url ) {
            return;
        }
        $host = wp_parse_url( home_url(), PHP_URL_HOST );
        if ( self::is_local_host( $host ) ) {
            self::log_attempt( $url, 'Skipped (local/non-public host)' );
            return;
        }

        $resp = wp_remote_post(
            'https://api.indexnow.org/indexnow',
            array(
                'timeout'  => $blocking ? 3 : 2,
                'blocking' => (bool) $blocking,
                'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
                'body'     => wp_json_encode( array(
                    'host'        => $host,
                    'key'         => $key,
                    'keyLocation' => home_url( '/' . $key . '.txt' ),
                    'urlList'     => array( $url ),
                ) ),
            )
        );

        if ( ! $blocking ) {
            self::log_attempt( $url, is_wp_error( $resp ) ? 'Error: ' . $resp->get_error_message() : 'Dispatched async (non-blocking)' );
            return;
        }

        if ( is_wp_error( $resp ) ) {
            self::log_attempt( $url, 'Error: ' . $resp->get_error_message() );
            return;
        }

        $code = (int) wp_remote_retrieve_response_code( $resp );
        self::log_attempt( $url, 'HTTP ' . $code . ( in_array( $code, array( 200, 202 ), true ) ? ' (Accepted)' : '' ) );
    }

    /**
     * Append compact submission record (capped at last 20 entries).
     */
    private static function log_attempt( $url, $status ) {
        $log = get_option( 'uask_indexnow_log', array() );
        if ( ! is_array( $log ) ) {
            $log = array();
        }
        $log[] = array(
            'time'   => current_time( 'mysql' ),
            'url'    => esc_url_raw( $url ),
            'status' => sanitize_text_field( $status ),
        );
        if ( count( $log ) > 20 ) {
            $log = array_slice( $log, -20 );
        }
        update_option( 'uask_indexnow_log', $log, false );
    }

    /**
     * AJAX: Verify /{key}.txt reachability and dispatch one live blocking IndexNow test ping.
     */
    public static function ajax_test_indexnow() {
        check_ajax_referer( 'uask_test_indexnow', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $key = sanitize_text_field( (string) get_option( 'uask_indexnow_key', '' ) );
        if ( '' === $key ) {
            $key = wp_generate_password( 32, false, false );
            update_option( 'uask_indexnow_key', $key );
        }
        $key_url  = home_url( '/' . $key . '.txt' );
        $kr       = wp_safe_remote_get( $key_url, array( 'timeout' => 3, 'redirection' => 0, 'limit_response_size' => 1024 ) );
        $key_code = is_wp_error( $kr ) ? 0 : (int) wp_remote_retrieve_response_code( $kr );
        $key_ok   = ( 200 === $key_code && trim( (string) wp_remote_retrieve_body( $kr ) ) === $key );
        self::push_indexnow( home_url( '/' ), true );
        $log  = (array) get_option( 'uask_indexnow_log', array() );
        $last = ! empty( $log ) ? end( $log ) : array();
        wp_send_json_success( array(
            'key_ok'  => $key_ok,
            'key_url' => $key_url,
            'message' => ( $key_ok ? 'Key URL HTTP 200 OK' : "Key URL HTTP {$key_code}" ) . ' | Ping: ' . (string) ( $last['status'] ?? 'Sent' ),
        ) );
    }

    /**
     * Ensure native wp-sitemap.xml includes verified W3C lastmod timestamp.
     */
    public static function ensure_sitemap_lastmod( $entry, $post ) {
        if ( empty( $entry['lastmod'] ) && ! empty( $post->post_modified_gmt ) && '0000-00-00 00:00:00' !== (string) $post->post_modified_gmt ) {
            $ts = strtotime( $post->post_modified_gmt . ' UTC' );
            if ( false !== $ts && $ts > 0 ) {
                $entry['lastmod'] = gmdate( 'c', $ts );
            }
        }
        return $entry;
    }

    /**
     * Add 1-click Google Search Console Inspect shortcut in Posts list.
     */
    public static function add_row_actions( $actions, $post ) {
        if ( 'publish' === $post->post_status && current_user_can( 'manage_options' ) ) {
            $gsc_url = 'https://search.google.com/search-console/inspect?resource_id='
                . rawurlencode( trailingslashit( home_url( '/' ) ) )
                . '&id=' . rawurlencode( get_permalink( $post->ID ) );
            $actions['uask_gsc'] = '<a href="' . esc_url( $gsc_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Inspect in GSC', 'universal-adsense-kit' ) . '</a>';
        }
        return $actions;
    }
}
