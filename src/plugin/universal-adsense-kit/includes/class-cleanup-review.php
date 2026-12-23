<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Read-only evidence and handoff checks. Never compiled into the lean runtime. */
final class UASK_Cleanup_Review {
    /** A database error must never be interpreted as an empty table. */
    private static function rows( $sql ) {
        global $wpdb;
        $rows = $wpdb->get_results( $sql, ARRAY_A );
        if ( $wpdb->last_error || ! is_array( $rows ) ) {
            throw new RuntimeException( 'Database inspection failed. Check database access before retrying.' );
        }
        return $rows;
    }

    public static function inbox_count() {
        $name = UASK_Contact_Form::table_name();
        $rows = self::rows( "SELECT COUNT(*) AS total FROM {$name}" );
        if ( ! isset( $rows[0]['total'] ) ) {
            throw new RuntimeException( 'Could not count inbox messages.' );
        }
        return (int) $rows[0]['total'];
    }

    /** Separate private download. Omit IP hashes and never persist a public export file. */
    public static function inbox_export() {
        $table = UASK_Contact_Form::table_name();
        $total = self::inbox_count();
        $rows  = self::rows( "SELECT id, sender_name, sender_email, subject, message, status, created_at FROM {$table} ORDER BY id" );
        if ( count( $rows ) !== $total || self::inbox_count() !== $total ) {
            throw new RuntimeException( 'Inbox changed during export. Retry to get a consistent count.' );
        }
        return array( 'count' => $total, 'messages' => $rows );
    }

    /** Include translated pages and content stored outside ordinary page bodies. */
    public static function privacy_page() {
        $id = (int) get_option( 'wp_page_for_privacy_policy' );
        return $id ? get_post( $id ) : get_page_by_path( 'privacy-policy' );
    }

    private static function inspect_text( &$data, $content, $place ) {
        foreach ( array( 'uask_contact_form', 'uask_sitemap', 'contact-form-7' ) as $tag ) {
            if ( false !== stripos( $content, '[' . $tag ) ) {
                $data['placements'][ $tag ][] = $place;
            }
        }
        if ( false !== stripos( $content, 'wp:contact-form-7/' ) ) {
            $data['placements']['contact-form-7'][] = $place;
        }
        if ( false !== stripos( $content, '[contact-form-7' ) || false !== stripos( $content, 'wp:contact-form-7/' ) ) {
            preg_match_all( '~\[contact-form-7\b([^\]]*)\]|<!--\s*wp:contact-form-7/\S+\s+(\{.*?\})\s*/?-->~is', $content, $matches, PREG_SET_ORDER );
            if ( ! $matches ) {
                $data['unverified_cf7'][] = $place;
            }
            foreach ( $matches as $match ) {
                $attrs = ! empty( $match[2] ) ? json_decode( $match[2], true ) : shortcode_parse_atts( $match[1] );
                $id = $attrs['id'] ?? ( $attrs['hash'] ?? '' );
                $form = false;
                if ( is_scalar( $id ) && '' !== (string) $id ) {
                    if ( preg_match( '/^\d+$/D', (string) $id ) && function_exists( 'wpcf7_contact_form' ) ) {
                        $form = wpcf7_contact_form( (int) $id );
                    } elseif ( function_exists( 'wpcf7_get_contact_form_by_hash' ) ) {
                        $form = wpcf7_get_contact_form_by_hash( (string) $id );
                    }
                }
                if ( ! is_object( $form ) || ! is_callable( array( $form, 'id' ) ) || 'publish' !== get_post_status( $form->id() ) ) {
                    $data['unverified_cf7'][] = $place;
                }
            }
        }
        if ( false !== stripos( $content, 'wp:embed' ) || false !== stripos( $content, '<iframe' ) ) {
            $data['embeds'][] = $place;
        }
    }

    /** Fetch bounded batches with an ID cursor. Only digests, IDs and public URLs leave this routine. */
    public static function inventory() {
        global $wpdb;
        $theme = wp_get_theme();
        $data  = array(
            'plugin' => UASK_VERSION, 'theme' => $theme->get_stylesheet(),
            'theme_version' => $theme->get( 'Version' ), 'inbox_rows' => self::inbox_count(),
            'counts' => array(), 'items' => array(), 'placements' => array(), 'embeds' => array(),
            'terms' => array(), 'widgets' => array(), 'menus' => get_nav_menu_locations(),
            'redirect_count' => count( (array) get_option( 'uask_redirects_301', array() ) ),
            'redirect_hash' => hash( 'sha256', serialize( get_option( 'uask_redirects_301', array() ) ) ),
            'seo_hash' => hash( 'sha256', serialize( get_option( 'uask_seo_settings', array() ) ) ),
            'design_hash' => hash( 'sha256', serialize( get_option( 'uask_design_settings', array() ) ) ),
            'language' => UASK_Languages::current_lang(),
            'xml_sitemap' => home_url( '/wp-sitemap.xml' ),
        );
        $seo = UASK_AdSense_SEO::get_settings();
        foreach ( array( 'adsense_pub_id', 'enable_auto_ads', 'enable_schema', 'enable_meta_og', 'gsc_verification', 'bing_verification', 'safe_ad_staging', 'protect_staff_self_clicks', 'enable_llms_txt' ) as $key ) {
            $data['configured'][ $key ] = ! empty( $seo[ $key ] );
        }
        $cursor = 0;
        do {
            $rows = self::rows( $wpdb->prepare(
                "SELECT ID,post_type,post_status,post_name,post_parent,post_title,post_content,post_excerpt,post_password FROM {$wpdb->posts}
                 WHERE ID > %d AND post_type <> 'revision' AND post_status NOT IN ('trash','auto-draft') ORDER BY ID LIMIT 100", $cursor
            ) );
            foreach ( $rows as $row ) {
                $cursor = (int) $row['ID'];
                $type   = $row['post_type'];
                $key    = $type . '/' . $row['post_status'];
                $data['counts'][ $key ] = 1 + ( $data['counts'][ $key ] ?? 0 );
                $place  = $type . ' #' . $cursor;
                $public = 'publish' === $row['post_status'] && '' === $row['post_password'] && is_post_type_viewable( $type );
                $item   = array( 'id' => $cursor, 'state' => $key, 'sha256' => hash( 'sha256', serialize( $row ) ) );
                if ( $public ) {
                    $item['url'] = get_permalink( $cursor );
                }
                if ( 'attachment' === $type ) {
                    $item['media'] = hash( 'sha256', serialize( array( get_post_meta( $cursor, '_wp_attached_file', true ), get_post_meta( $cursor, '_wp_attachment_metadata', true ) ) ) );
                }
                $data['items'][] = $item;
                self::inspect_text( $data, $row['post_content'] . "\n" . $row['post_excerpt'], $place );
            }
        } while ( 100 === count( $rows ) );
        foreach ( self::rows( "SELECT t.term_id,t.slug,t.name,x.taxonomy,x.description,x.parent FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} x ON t.term_id=x.term_id ORDER BY x.term_taxonomy_id" ) as $row ) {
            $place = $row['taxonomy'] . ' #' . $row['term_id'];
            $data['terms'][ $place ] = hash( 'sha256', serialize( $row ) );
            self::inspect_text( $data, $row['description'], $place );
        }
        foreach ( self::rows( $wpdb->prepare( "SELECT option_name,option_value FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name='sidebars_widgets' ORDER BY option_name", 'widget\_%', 'theme\_mods\_%' ) ) as $row ) {
            $name = $row['option_name'];
            $data['widgets'][ $name ] = hash( 'sha256', $row['option_value'] );
            self::inspect_text( $data, $row['option_value'], $name );
        }
        // Page builders, post-based templates and block metadata. Never export raw meta.
        $meta = self::rows( $wpdb->prepare(
            "SELECT m.post_id,m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON m.post_id=p.ID
             WHERE p.post_type <> 'revision' AND p.post_status NOT IN ('trash','auto-draft')
             AND (m.meta_value LIKE %s OR m.meta_value LIKE %s OR m.meta_value LIKE %s) ORDER BY m.meta_id",
            '%[uask\_%', '%[contact-form-7%', '%wp:contact-form-7/%'
        ) );
        foreach ( $meta as $row ) {
            self::inspect_text( $data, $row['meta_value'], 'metadata #' . $row['post_id'] );
        }
        $privacy = self::privacy_page();
        $data['privacy'] = $privacy ? array( 'id' => $privacy->ID, 'status' => $privacy->post_status ) : null;
        return $data;
    }

    /** Owner-requested report. Omit arbitrary audit detail, credentials, message bodies and ad code. */
    public static function evidence() {
        $result = array(
            'captured_utc' => gmdate( 'c' ),
            'inventory'    => self::inventory(),
            'last_run'     => get_option( 'uask_cleanup_journal', array() ),
            'review'       => array( 'Check privacy and contact pages as a visitor', 'Inspect ads.txt and the XML sitemap', 'Confirm mail receipt and clear all caches', 'Keep the files and DB restore point' ),
        );
        $scan = (array) get_option( 'uask_deepscan_report', array() );
        $result['scan'] = array_intersect_key( $scan, array_flip( array( 'completed_at', 'overall_score', 'pillars' ) ) );
        if ( class_exists( 'UASK_Readiness_Audit' ) ) {
            $audit = UASK_Readiness_Audit::run_audit();
            foreach ( $audit['checks'] as $check ) {
                $result['checks'][] = array_intersect_key( $check, array_flip( array( 'title', 'status', 'group' ) ) );
            }
        }
        $result['coverage'] = array( 'processed' => 0, 'complete' => false, 'reason' => 'Crawler removed or unavailable' );
        if ( class_exists( 'UASK_Precheck_Crawler' ) ) {
            $offset = 0;
            $start  = microtime( true );
            do {
                $batch = UASK_Precheck_Crawler::crawl_post_batch( $offset, 20 );
                foreach ( $batch['issues'] as $issue ) {
                    $id = (int) $issue['id'];
                    $result['issues'][] = array( 'id' => $id, 'url' => get_permalink( $id ), 'warnings' => array_map( static function ( $message ) {
                        // Strip untrusted fragments, file names and embedded URLs from the portable summary.
                        return preg_replace( '/\s*\(.*$/s', '', (string) $message );
                    }, $issue['warnings'] ) );
                }
                $offset = (int) $batch['next_offset'];
            } while ( ! $batch['done'] && $batch['processed'] && microtime( true ) - $start < 8 );
            $result['coverage'] = array( 'processed' => $offset, 'total' => $batch['total'], 'complete' => $offset >= $batch['total'] );
        }
        return $result;
    }

    /** No cross-origin redirects. A blocked loopback is unknown, never a passing result. */
    private static function fetch( $url ) {
        $site = wp_parse_url( home_url() );
        $uri  = wp_parse_url( $url );
        foreach ( array( 'scheme', 'host', 'port' ) as $part ) {
            if ( ( $site[ $part ] ?? '' ) !== ( $uri[ $part ] ?? '' ) ) {
                throw new RuntimeException( 'Public URL is outside this site. Check the canonical site address.' );
            }
        }
        $response = wp_safe_remote_get( $url, array(
            'timeout' => 6, 'redirection' => 0, 'limit_response_size' => 2097152,
            'headers' => array( 'Cache-Control' => 'no-cache' ),
        ) );
        if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            throw new RuntimeException( 'Could not confirm HTTP 200 for ' . wp_parse_url( $url, PHP_URL_PATH ) . '. Check the URL, cache and server loopback. Keep Stage 2 active.' );
        }
        return (string) wp_remote_retrieve_body( $response );
    }

    /** Read the actual origin-root file. Do not rewrite a shared root or remove other sellers during cleanup. */
    public static function ads() {
        $s = UASK_AdSense_SEO::get_settings();
        $pub = UASK_AdSense_SEO::normalize_pub_id( $s['adsense_pub_id'] );
        $extra = trim( (string) $s['ads_txt_custom'] );
        if ( '' === $pub && '' !== trim( (string) $s['adsense_pub_id'] ) ) {
            throw new RuntimeException( 'Correct the invalid publisher ID in settings.' );
        }
        if ( '' === $pub && '' === $extra ) {
            return 'Not configured';
        }
        $root = preg_replace( '~^(https?://[^/]+).*~i', '$1', home_url( '/' ) );
        $text = self::fetch( $root . '/ads.txt' );
        if ( false !== stripos( $text, '<html' ) || ( $pub && ! UASK_AdSense_SEO::has_google_seller_record( $text, $pub ) ) ) {
            throw new RuntimeException( 'The public root ads.txt does not match the configured seller. Save settings, check the physical file and clear caches.' );
        }
        $lines = array_map( 'trim', preg_split( '/\r?\n/', $text ) );
        foreach ( preg_split( '/\r?\n/', $extra ) as $line ) {
            if ( '' !== trim( $line ) && ! in_array( trim( $line ), $lines, true ) ) {
                throw new RuntimeException( 'A custom seller line is missing from the public root ads.txt.' );
            }
        }
        return hash( 'sha256', $text );
    }

    /** Never rewrite an editor's page or expose a private email address. */
    public static function check_dependencies( $data ) {
        $forms = $data['placements']['uask_contact_form'] ?? array();
        if ( $forms ) {
            throw new RuntimeException( 'Built-in form still used in ' . implode( ', ', array_slice( $forms, 0, 8 ) ) . '. Keep Stage 2 for the form and inbox, or replace each embed with an independently tested form first. See the review export for all locations.' );
        }
        if ( ! empty( $data['placements']['contact-form-7'] ) ) {
            if ( ! shortcode_exists( 'contact-form-7' ) || ! class_exists( 'WPCF7_ContactForm' ) ) {
                throw new RuntimeException( 'Contact Form 7 embeds found but the provider is inactive.' );
            }
            // Ask CF7 itself to resolve numeric and hash-based IDs in each location.
            if ( ! empty( $data['unverified_cf7'] ) ) {
                throw new RuntimeException( 'Check the Contact Form 7 references in ' . implode( ', ', array_slice( $data['unverified_cf7'], 0, 8 ) ) . '.' );
            }
        }
        $page = self::privacy_page();
        if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status || '' !== $page->post_password ) {
            throw new RuntimeException( 'Review and publish a public Privacy Policy, then select it in Settings → Privacy. Existing drafts are preserved.' );
        }
    }

    /** Verify with the regular plugin actually deactivated. A fresh marker rules out a stale cached response. */
    public static function verify_public( $mu ) {
        $page = self::privacy_page();
        $url  = get_permalink( $page );
        if ( ! $url ) {
            throw new RuntimeException( 'Privacy Policy has no public address.' );
        }
        $fresh = wp_generate_password( 32, false, false );
        $html  = self::fetch( add_query_arg( 'uask_probe', $fresh, $url ) );
        if ( '' === trim( $html ) ) {
            throw new RuntimeException( 'Empty Privacy Policy response.' );
        }
        if ( $mu ) {
            $proof = wp_hash( $fresh . '|' . UASK_VERSION . '|' . $page->ID . '|' . UASK_Languages::current_lang() );
            if ( false === strpos( $html, '<!-- uask-check-' . $proof . ' -->' ) ) {
                throw new RuntimeException( 'Independent MU response missing or cached. Clear caches and check the public Privacy Policy and theme head hook.' );
            }
        }
        return array( 'privacy' => 200, 'ads' => self::ads(), 'runtime' => $mu ? 'MU independently verified' : 'regular' );
    }
}

