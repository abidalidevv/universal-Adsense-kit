<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Duplicate-content guard for bulk site deployments.
 *
 * - Builds compact MinHash fingerprints (64 ints) of page text (5-word shingles, Unicode safe).
 * - Compares fresh AI copy against the offline blueprints bundled in this plugin.
 * - Optional "Hub" mode: one of your sites stores only hashes of every other site's pages and
 *   replies with the highest overlap, so 100 sites can be checked automatically (no text leaves a site).
 */
class UASK_Similarity {

    const SIG_SIZE  = 64;
    const SHINGLE_K = 5;
    const PRIME     = 4294967311;
    const THRESHOLD = 0.30;

    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
    }

    /**
     * Normalised word list (letters/numbers/marks of any script).
     */
    public static function tokens( $html ) {
        $text = wp_strip_all_tags( (string) $html );
        $text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
        $parts = preg_split( '/[^\p{L}\p{N}\p{M}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
        return is_array( $parts ) ? $parts : array();
    }

    /**
     * Set of hashed k-word shingles.
     */
    public static function shingle_set( $html ) {
        $t   = self::tokens( $html );
        $n   = count( $t );
        $k   = self::SHINGLE_K;
        $set = array();
        if ( $n < $k ) {
            if ( $n > 0 ) {
                $set[ crc32( implode( ' ', $t ) ) ] = true;
            }
            return $set;
        }
        for ( $i = 0; $i <= $n - $k; $i++ ) {
            $set[ crc32( implode( ' ', array_slice( $t, $i, $k ) ) ) ] = true;
        }
        return $set;
    }

    /**
     * Exact Jaccard similarity between two texts (0..1).
     */
    public static function jaccard( $html_a, $html_b ) {
        $a = self::shingle_set( $html_a );
        $b = self::shingle_set( $html_b );
        if ( empty( $a ) || empty( $b ) ) {
            return 0.0;
        }
        $inter = count( array_intersect_key( $a, $b ) );
        $union = count( $a ) + count( $b ) - $inter;
        return $union > 0 ? $inter / $union : 0.0;
    }

    /**
     * Deterministic hash-permutation coefficients (identical on every site).
     */
    private static function coeffs() {
        static $c = null;
        if ( null === $c ) {
            $c = array();
            for ( $i = 0; $i < self::SIG_SIZE; $i++ ) {
                $c[] = array( ( crc32( 'a' . $i ) & 0x3FFFFFFF ) | 1, crc32( 'b' . $i ) );
            }
        }
        return $c;
    }

    /**
     * MinHash signature (array of SIG_SIZE ints) for a text.
     */
    public static function signature( $html ) {
        $set = self::shingle_set( $html );
        if ( empty( $set ) ) {
            return array();
        }
        $sig = array_fill( 0, self::SIG_SIZE, PHP_INT_MAX );
        foreach ( self::coeffs() as $i => $ab ) {
            $min = PHP_INT_MAX;
            foreach ( $set as $h => $_ ) {
                $v = ( ( (int) $h * $ab[0] ) + $ab[1] ) % self::PRIME;
                if ( $v < $min ) {
                    $min = $v;
                }
            }
            $sig[ $i ] = $min;
        }
        return $sig;
    }

    /**
     * Estimated Jaccard from two signatures (0..1).
     */
    public static function sig_similarity( $a, $b ) {
        if ( count( $a ) !== self::SIG_SIZE || count( $b ) !== self::SIG_SIZE ) {
            return 0.0;
        }
        $same = 0;
        for ( $i = 0; $i < self::SIG_SIZE; $i++ ) {
            if ( (int) $a[ $i ] === (int) $b[ $i ] ) {
                $same++;
            }
        }
        return $same / self::SIG_SIZE;
    }

    /**
     * Compare generated pages with every offline blueprint variant of the same niche.
     *
     * @param array $pages key => html (about, editorial, contact).
     * @param array $ctx   Context for UASK_Niche_Blueprints::build_offline_pages().
     * @return array { max: float, detail: array }
     */
    public static function baseline_report( $pages, $ctx ) {
        $map    = array(
            'about'     => 'about-us',
            'editorial' => 'editorial-policy',
            'contact'   => 'contact-us',
        );
        $max    = 0.0;
        $detail = array();
        if ( ! class_exists( 'UASK_Niche_Blueprints' ) ) {
            return array( 'max' => 0.0, 'detail' => array() );
        }
        for ( $v = 0; $v < 3; $v++ ) {
            $ctx['copy_variant'] = $v;
            $off = UASK_Niche_Blueprints::build_offline_pages( $ctx );
            foreach ( $map as $key => $slug ) {
                if ( empty( $pages[ $key ] ) || empty( $off['pages'][ $slug ]['content'] ) ) {
                    continue;
                }
                $s = self::jaccard( $pages[ $key ], $off['pages'][ $slug ]['content'] );
                if ( $s > $max ) {
                    $max = $s;
                }
                if ( ! isset( $detail[ $key ] ) || $s > $detail[ $key ] ) {
                    $detail[ $key ] = round( $s, 3 );
                }
            }
        }
        return array( 'max' => round( $max, 3 ), 'detail' => $detail );
    }

    /**
     * Compare/commit fingerprints against the Hub (remote or this site).
     *
     * @param array  $pages  key => html.
     * @param string $site   Host name of the current site.
     * @param bool   $commit Store these fingerprints in the hub.
     * @return array { ok:bool, max:float, with:string, message:string, mode:string }
     */
    public static function hub_report( $pages, $site, $commit ) {
        $cfg    = get_option( 'uask_autopilot_cfg', array() );
        $url    = trim( (string) ( $cfg['hub_url'] ?? '' ) );
        $secret = trim( (string) ( $cfg['hub_secret'] ?? '' ) );

        $sigs = array();
        foreach ( $pages as $key => $html ) {
            $sig = self::signature( $html );
            if ( ! empty( $sig ) ) {
                $sigs[ sanitize_key( $key ) ] = $sig;
            }
        }
        if ( empty( $sigs ) || '' === $secret ) {
            return array( 'ok' => true, 'max' => 0.0, 'with' => '', 'mode' => 'off', 'message' => '' );
        }

        if ( '' === $url ) {
            $res = self::hub_compare_local( $sigs, $site, $commit );
            $res['mode'] = 'local-hub';
            return $res;
        }

        $endpoint = add_query_arg( 'rest_route', '/uask/v1/fingerprint', trailingslashit( esc_url_raw( $url ) ) );
        $resp     = wp_remote_post(
            $endpoint,
            array(
                'timeout' => 15,
                'headers' => array(
                    'Content-Type'   => 'application/json',
                    'X-UASK-Secret'  => $secret,
                ),
                'body'    => wp_json_encode( array( 'site' => $site, 'pages' => $sigs, 'commit' => (bool) $commit ) ),
            )
        );
        if ( is_wp_error( $resp ) ) {
            return array( 'ok' => true, 'max' => 0.0, 'with' => '', 'mode' => 'remote-error', 'message' => $resp->get_error_message() );
        }
        $code = (int) wp_remote_retrieve_response_code( $resp );
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( 200 !== $code || ! is_array( $body ) || ! isset( $body['max'] ) ) {
            return array( 'ok' => true, 'max' => 0.0, 'with' => '', 'mode' => 'remote-error', 'message' => 'Hub HTTP ' . $code );
        }
        $max = (float) $body['max'];
        return array(
            'ok'      => $max < self::THRESHOLD,
            'max'     => round( $max, 3 ),
            'with'    => sanitize_text_field( (string) ( $body['with'] ?? '' ) ),
            'mode'    => 'remote-hub',
            'message' => '',
        );
    }

    /**
     * Core comparison against stored fingerprints (used by REST route and local hub mode).
     */
    private static function hub_compare_local( $sigs, $site, $commit ) {
        $store = get_option( 'uask_hub_fingerprints', array() );
        if ( ! is_array( $store ) ) {
            $store = array();
        }
        $site = sanitize_text_field( (string) $site );
        $max  = 0.0;
        $with = '';
        foreach ( $store as $other => $pages ) {
            if ( $other === $site || ! is_array( $pages ) ) {
                continue;
            }
            foreach ( $sigs as $key => $sig ) {
                if ( empty( $pages[ $key ] ) ) {
                    continue;
                }
                $s = self::sig_similarity( $sig, $pages[ $key ] );
                if ( $s > $max ) {
                    $max  = $s;
                    $with = $other;
                }
            }
        }
        if ( $commit ) {
            $store[ $site ] = $sigs;
            if ( count( $store ) > 500 ) {
                $store = array_slice( $store, -500, null, true );
            }
            update_option( 'uask_hub_fingerprints', $store, false );
        }
        return array(
            'ok'      => $max < self::THRESHOLD,
            'max'     => round( $max, 3 ),
            'with'    => $with,
            'message' => '',
        );
    }

    public static function register_routes() {
        $secret = trim( (string) ( get_option( 'uask_autopilot_cfg', array() )['hub_secret'] ?? '' ) );
        $url    = trim( (string) ( get_option( 'uask_autopilot_cfg', array() )['hub_url'] ?? '' ) );
        if ( '' === $secret || '' !== $url ) {
            return; // Only a site with a secret and NO remote hub URL acts as the hub.
        }
        register_rest_route(
            'uask/v1',
            '/fingerprint',
            array(
                'methods'             => 'POST',
                'callback'            => array( __CLASS__, 'rest_fingerprint' ),
                'permission_callback' => array( __CLASS__, 'rest_permission' ),
            )
        );
    }

    public static function rest_permission( $request ) {
        $secret = trim( (string) ( get_option( 'uask_autopilot_cfg', array() )['hub_secret'] ?? '' ) );
        $sent   = (string) $request->get_header( 'x-uask-secret' );
        return '' !== $secret && hash_equals( $secret, $sent );
    }

    public static function rest_fingerprint( $request ) {
        $p     = $request->get_json_params();
        $site  = sanitize_text_field( (string) ( $p['site'] ?? '' ) );
        $pages = is_array( $p['pages'] ?? null ) ? $p['pages'] : array();
        if ( '' === $site || empty( $pages ) || count( $pages ) > 8 ) {
            return new WP_REST_Response( array( 'message' => 'bad request' ), 400 );
        }
        $clean = array();
        foreach ( $pages as $key => $sig ) {
            if ( ! is_array( $sig ) || count( $sig ) !== self::SIG_SIZE ) {
                continue;
            }
            $clean[ sanitize_key( $key ) ] = array_map( 'intval', array_values( $sig ) );
        }
        if ( empty( $clean ) ) {
            return new WP_REST_Response( array( 'message' => 'bad signature' ), 400 );
        }
        $res = self::hub_compare_local( $clean, $site, ! empty( $p['commit'] ) );
        return new WP_REST_Response( array( 'max' => $res['max'], 'with' => $res['with'] ), 200 );
    }
}
