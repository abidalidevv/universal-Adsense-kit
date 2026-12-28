<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** One revision-bound job shared by DeepScan, the dashboard and exports. */
final class UASK_Audit_Evidence {
    const STATE = 'uask_deepscan_state';

    public static function signature() {
        $parts = array( UASK_VERSION, home_url(), site_url(), get_stylesheet(), get_template() );
        foreach ( array( 'uask_audit_revision', 'uask_seo_settings', 'uask_design_settings', 'uask_trust_page_ids',
            'uask_site_language', 'ap_public_contact_email', 'wp_page_for_privacy_policy', 'active_plugins', 'permalink_structure',
            'uask_redirects_301', 'googlesitekit_adsense_settings', 'page_on_front', 'blog_public', 'show_on_front' ) as $key ) {
            // WordPress reloads scalar options as strings on the next HTTP or cron request.
            $value = get_option( $key );
            $parts[] = is_scalar( $value ) ? (string) $value : $value;
        }
        if ( class_exists( 'UASK_Site_Profile' ) ) {
            $parts[] = UASK_Site_Profile::evidence_fingerprint();
        }
        return hash( 'sha256', serialize( $parts ) );
    }

    public static function stale( $s ) {
        return empty( $s['signature'] ) || $s['signature'] !== self::signature()
            || ( empty( $s['running'] ) && time() - (int) ( $s['updated_at'] ?? 0 ) > 3600 );
    }

    public static function current() {
        $s = get_option( self::STATE, array() );
        if ( ! is_array( $s ) || ! isset( $s['signature'] ) ) {
            return array();
        }
        return self::stale( $s ) ? array( 'stale' => true ) : $s;
    }

    /** Enumerate public IDs in key order and never page a changing OFFSET result set. */
    public static function ids() {
        global $wpdb;
        $ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_status='publish' ORDER BY ID" );
        if ( $wpdb->last_error || ! is_array( $ids ) ) {
            throw new RuntimeException( 'Cannot read published inventory. Check the database.' );
        }
        return array_map( 'intval', $ids );
    }

    public static function begin() {
        $sig = self::signature();
        $ids = self::ids();
        $s = array(
            'signature' => $sig, 'job' => wp_generate_uuid4(), 'ids' => $ids, 'total_items' => count( $ids ),
            'running' => true, 'phase' => 'inventory', 'progress' => 1, 'offset' => 0, 'cursor' => 0,
            'started_at' => current_time( 'mysql' ), 'updated_at' => time(), 'started' => time(),
            'items' => array(), 'queue' => array(), 'queued' => array(), 'results' => array(),
            'known' => array(), 'links' => array(), 'refs' => array(), 'rendered' => array(), 'seen' => array(),
            'status_text' => 'Published inventory queued.', 'logs' => array( 'Inventory frozen by ID. Browser and cron share this run.' ),
        );
        UASK_Audit_Probes::seed( $s );
        return $s;
    }

    public static function links( $html, $source, &$lookup ) {
        if ( preg_match_all( '~<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1~is', $html, $m ) ) {
            foreach ( $m[2] as $href ) {
                $url = UASK_Audit_Probes::absolute( $href, $source );
                if ( $url && UASK_Audit_Probes::allowed( $url ) && UASK_Audit_Probes::key( $url ) !== UASK_Audit_Probes::key( $source ) ) {
                    $lookup[ UASK_Audit_Probes::key( $url ) ] = true;
                }
            }
        }
    }

    private static function local( &$s, $p ) {
        $id = (int) $p->ID;
        $url = (string) get_permalink( $p );
        $item = array( 'id' => $id, 'type' => $p->post_type, 'protected' => '' !== $p->post_password, 'warnings' => array() );
        if ( $item['protected'] ) {
            $s['items'][ $id ] = $item;
            return;
        }
        $html = $p->post_content;
        $text = trim( wp_strip_all_tags( str_replace( '>', '> ', strip_shortcodes( $html ) ) ) );
        $item['url'] = $url;
        $item['title'] = sanitize_text_field( $p->post_title );
        $item['words'] = (int) preg_match_all( '/[\p{L}\p{M}\p{N}]+/u', $text );
        $item['tables'] = (int) preg_match_all( '/<table\b/i', $html );
        $item['markers'] = UASK_Readiness_Audit::count_editor_placeholders( $p->post_title . "\n" . $text . "\n" . $p->post_excerpt );
        $item['demo'] = (bool) preg_match( '/\b(lorem ipsum|coming soon|under construction)\b/i', $text );
        $item['mixed'] = 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) && preg_match( '/<(?:img|video|audio|source|iframe|script)\b[^>]*\s(?:src|poster)\s*=\s*["\']?http:\/\//i', $html );
        $item['dummy'] = (bool) preg_match( '~<a\b[^>]+href=["\'](?:\s*["\']|\#["\']|javascript:|https?://(?:www\.)?example\.com\b)~i', $html );
        $item['dimensions'] = (bool) preg_match( '~<img\b(?!(?=[^>]*\bwidth=)(?=[^>]*\bheight=))[^>]*>~i', $html );
        if ( $item['markers'] || $item['demo'] ) {
            $item['warnings'][] = 'Replace editorial placeholders or sample copy and retest.';
        }
        if ( 'post' === $p->post_type ) {
            $item['author'] = (int) $p->post_author;
            $user = get_userdata( $p->post_author );
            $item['profile'] = $user && ! empty( $user->roles ) && ! in_array( strtolower( trim( $user->display_name ) ), array( '', 'admin' ), true ) && '' !== trim( wp_strip_all_tags( $user->description ) );
            $item['empty'] = '' === $text;
            $body_key = hash( 'sha256', preg_replace( '/\s+/u', ' ', $text ) );
            $item['duplicate'] = $item['empty'] ? 0 : ( $s['seen'][ $body_key ] ?? 0 );
            $s['seen'][ $body_key ] = $id;
            $site_lang = class_exists( 'UASK_Languages' ) ? UASK_Languages::current_lang() : 'en';
            $roman_pat = ( 'de' === $site_lang )
                ? '/\b(kya|hai|hain|nahi|karna|kaise|aur|apko|chahye|milega|krna|hoga)\b/i'
                : '/\b(kya|hai|hain|nahi|karna|kaise|aur|mein|apko|chahye|milega|krna|hoga)\b/i';
            $item['roman'] = ( 'ur' !== $site_lang ) && preg_match_all( $roman_pat, $text ) >= 4;
            $item['cliche'] = (bool) preg_match( '/\b(delve into|in today\'s fast-paced digital world|game-?changer|seamless experience)\b/i', $text );
            $item['thumbnail'] = has_post_thumbnail( $id );
            $file = $item['thumbnail'] ? get_attached_file( get_post_thumbnail_id( $id ) ) : '';
            $item['kb'] = $file && is_file( $file ) ? round( filesize( $file ) / 1024 ) : null;
            if ( $item['empty'] || $item['duplicate'] ) {
                $item['warnings'][] = 'Review empty or duplicate article text.';
            }
            if ( empty( $s['sample_post'] ) ) {
                $s['sample_post'] = $id;
            }
        }
        self::links( $html, $url, $s['links'] );
        $s['known'][ UASK_Audit_Probes::key( $url ) ] = $id;
        UASK_Audit_Probes::enqueue( $s, 'page', $url, $id );
        if ( $id === ( $s['sample_post'] ?? 0 ) || in_array( $id, $s['roles'], true ) ) {
            foreach ( array_keys( UASK_Audit_Probes::agents() ) as $agent ) {
                if ( 'Desktop-Ref' !== $agent ) {
                    UASK_Audit_Probes::enqueue( $s, 'variant', $url, $id, $agent );
                }
            }
        }
        $s['items'][ $id ] = $item;
    }

    /** A durable cursor advances only after a complete local item or public response. */
    public static function advance( &$s ) {
        if ( self::stale( $s ) ) {
            throw new RuntimeException( 'Site changed. Start a fresh scan.' );
        }
        $start = microtime( true );
        $mem = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
        $n = 0;
        while ( microtime( true ) - $start < 3.0 ) {
            if ( $mem > 0 && $mem - memory_get_usage( true ) < 8388608 ) {
                throw new RuntimeException( 'Insufficient PHP memory. Raise the limit, then restart.' );
            }
            if ( 'inventory' === $s['phase'] ) {
                if ( $s['offset'] === $s['total_items'] ) {
                    $s['phase'] = 'public';
                    break;
                }
                $batch = UASK_Precheck_Crawler::crawl_post_batch( $s['offset'], 12, $s['ids'], false );
                if ( ! $batch['processed'] ) {
                    throw new RuntimeException( 'Content batch incomplete. Verify the inventory and restart.' );
                }
                foreach ( $batch['ids'] as $id ) {
                    $p = get_post( $id );
                    if ( ! $p || 'publish' !== $p->post_status ) {
                        throw new RuntimeException( 'Published IDs changed. Restart to get a consistent inventory.' );
                    }
                    self::local( $s, $p );
                    ++$s['offset'];
                }
                foreach ( $batch['issues'] as $issue ) {
                    foreach ( $issue['warnings'] as $msg ) {
                        $s['items'][ $issue['id'] ]['warnings'][] = preg_replace( '/\s*\(.*$/s', '', $msg );
                    }
                }
                break;
            }
            if ( $s['cursor'] >= count( $s['queue'] ) ) {
                if ( self::ids() !== $s['ids'] || self::stale( $s ) ) {
                    throw new RuntimeException( 'The inventory changed. Restart DeepScan.' );
                }
                $s['phase'] = 'done';
                $s['running'] = false;
                unset( $s['queue'], $s['queued'], $s['refs'], $s['seen'], $s['known'], $s['ids'] );
                break;
            }
            $s['results'][] = UASK_Audit_Probes::probe( $s, $s['queue'][ $s['cursor'] ] );
            ++$s['cursor'];
            if ( ++$n >= 3 ) {
                break;
            }
        }
        $s['updated_at'] = time();
        $s['planned'] = isset( $s['queue'] ) ? count( $s['queue'] ) : $s['cursor'];
        $s['progress'] = ! $s['running'] ? 100 : min( 99, (int) ( 30 * $s['offset'] / max( 1, $s['total_items'] ) + 69 * $s['cursor'] / max( 1, $s['planned'] ) ) );
        $s['status_text'] = sprintf( '%d/%d local · %d/%d HTTP attempts · %ds elapsed', $s['offset'], $s['total_items'], $s['cursor'], $s['planned'], time() - $s['started'] );
    }

    public static function coverage( $s, $total ) {
        $pages = $excluded = $unknown = $failed = $page_failures = 0;
        foreach ( $s['items'] ?? array() as $it ) {
            $excluded += (int) $it['protected'];
        }
        foreach ( $s['results'] ?? array() as $r ) {
            $unknown += (int) ( 'unknown' === $r['status'] );
            $failed += (int) ( 'fix' === $r['status'] );
            $page_failures += (int) ( 'page' === $r['kind'] && 'fix' === $r['status'] );
            $pages += (int) ( 'page' === $r['kind'] && 'pass' === $r['status'] );
        }
        $processed = count( $s['items'] ?? array() );
        $public = max( 0, $total - $excluded );
        $complete = 'done' === ( $s['phase'] ?? '' ) && ! $unknown && ! $failed && empty( $s['limited'] )
            && $processed === $total && $public > 0 && $pages === $public;
        return compact( 'processed', 'total', 'excluded', 'pages', 'public', 'unknown', 'failed', 'complete', 'page_failures' )
            + array( 'stale' => ! empty( $s['stale'] ), 'limited' => ! empty( $s['limited'] ),
                'attempts' => count( $s['results'] ?? array() ), 'planned' => $s['planned'] ?? 0 );
    }

    public static function result( $title, $status, $note, $severity = 'review', $policy = '', $group = 'Public site evidence', $check_id = '', $report_bucket = '' ) {
        $row = array( 'title' => $title, 'status' => $status, 'passed' => 'pass' === $status, 'detail' => $note,
            'severity' => $severity, 'reference' => $policy, 'group' => $group, 'fix_url' => admin_url( 'admin.php?page=uask-deep-health' ) );
        if ( '' !== $check_id ) {
            $row['check_id'] = $check_id;
        }
        if ( '' !== $report_bucket ) {
            $row['report_bucket'] = $report_bucket;
        }
        return $row;
    }

    public static function manual() {
        return array(
            'contact' => 'I checked form validation, sent a test and confirmed actual receipt in the destination inbox.',
            'author' => 'I checked the public bylines, author roles and linked biographies for truthful attribution.',
            'backup' => 'I restored a recent private database and files backup on a separate installation.',
            'cmp' => 'I confirmed the published Google message, script loading and consent choices in applicable regions.',
        );
    }

    public static function confirm() {
        if ( ! current_user_can( 'manage_options' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
            wp_die( 'Unauthorized', '', array( 'response' => 403 ) );
        }
        $stamp = self::signature();
        check_admin_referer( 'uask_audit_confirm_' . $stamp );
        $old = get_option( 'uask_audit_confirmations', array() );
        $new = array();
        foreach ( self::manual() as $key => $text ) {
            if ( ! empty( $_POST['verified'][ $key ] ) ) {
                $prev = $old[ $key ] ?? array();
                $new[ $key ] = ( $prev['signature'] ?? '' ) === $stamp && ( $prev['at'] ?? 0 ) > time() - 7 * DAY_IN_SECONDS
                    ? $prev : array( 'signature' => $stamp, 'at' => time(), 'user' => get_current_user_id() );
            }
        }
        if ( ! update_option( 'uask_audit_confirmations', $new, false ) && get_option( 'uask_audit_confirmations', array() ) !== $new ) {
            wp_die( 'Could not save owner confirmations. Check database access and retry.' );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=uask-audit' ) );
        exit;
    }

    public static function confirmed() {
        $sig = self::signature();
        return array_filter( (array) get_option( 'uask_audit_confirmations', array() ), static function ( $item ) use ( $sig ) {
            return ( $item['signature'] ?? '' ) === $sig && ( $item['at'] ?? 0 ) > time() - 7 * DAY_IN_SECONDS;
        } );
    }

    public static function checks( $s, $coverage ) {
        $rows = array();
        $roles = $s['roles'] ?? UASK_Audit_Probes::roles();
        $by_id = $groups = array();
        $cmp = false;
        $authors = $missing = array();
        $readiness = 'https://support.google.com/adsense/answer/7299563';
        $cmp_ref = 'https://support.google.com/adsense/answer/13554116';
        $pending = ! empty( $s['stale'] ) ? 'stale' : 'unknown';
        $status = $coverage['complete'] ? 'pass' : ( $coverage['failed'] ? 'fix' : $pending );
        $rows[] = self::result( 'Coverage and public availability', $status,
            sprintf( '%d/%d local items. %d/%d public pages reached. %d protected excluded. HTTP attempts %d/%d, %d failed, %d unknown. ',
                $coverage['processed'], $coverage['total'], $coverage['pages'], $coverage['public'], $coverage['excluded'],
                $coverage['attempts'], $coverage['planned'], $coverage['failed'], $coverage['unknown'] )
            . ( $coverage['limited'] ? 'Reached 5,000 queued checks. Coverage is partial.' : 'Run DeepScan after changes or cache purges.' )
            . ( ! empty( $s['error'] ) ? ' ' . $s['error'] : '' ), $coverage['page_failures'] ? 'critical' : 'review', $readiness, 'Public site evidence', 'tech_coverage_public', 'technical_coverage' );
        foreach ( $s['results'] ?? array() as $r ) {
            $groups[ $r['kind'] ][] = $r;
            if ( 'page' === $r['kind'] ) {
                $by_id[ $r['id'] ] = $r;
            }
            $cmp = $cmp || ! empty( $r['cmp'] );
        }
        $types = array(
            'home' => 'Homepage and simulated crawlers', 'variant' => 'Policy pages and article · simulated user agents',
            'http' => 'HTTP to HTTPS', 'www' => 'Alternate www hostname', 'https' => 'HTTPS response',
            'rest' => 'REST discovery', 'ipv6' => 'IPv6 connection when AAAA exists', 'missing' => 'Missing URL returns 404',
            'robots' => 'Root robots.txt format', 'sitemap' => 'Parsed XML sitemap', 'child' => 'Sample child sitemaps',
            'sample' => 'Sample sitemap destinations', 'seller' => 'Public root ads.txt seller match',
            'canonical' => 'Canonical destinations', 'link' => 'Additional rendered internal links', 'author' => 'Author profile responses',
            'feed' => 'RSS feed response', 'uploads' => 'Uploads directory listing', 'utm' => 'Attribution query response', 'llms' => 'Optional llms.txt',
        );
        foreach ( $types as $kind => $title ) {
            $set = $groups[ $kind ] ?? array();
            if ( ! $set && ! in_array( $kind, array( 'home', 'seller', 'sitemap' ), true ) ) {
                continue;
            }
            $status = $set ? 'pass' : $pending;
            $message = count( $set ) . ' response(s) checked. ';
            if ( 'seller' === $kind && $s && empty( $s['stale'] ) && ! isset( $groups['seller'] ) && 'done' === ( $s['phase'] ?? '' ) && empty( $s['limited'] ) ) {
                $status = 'na';
                $message = 'No Pub ID set yet and no seller lines configured. Verify ownership separately.';
            }
            foreach ( $set as $r ) {
                if ( 'pass' !== $r['status'] && 'fix' !== $status ) {
                    $status = $r['status'];
                    $message = $r['url'] . ' · ' . $r['agent'] . ' · HTTP ' . ( $r['code'] ?: 'unknown' ) . '. ' . $r['note'];
                }
            }
            if ( in_array( $kind, array( 'home', 'variant' ), true ) ) {
                $message .= ' Local simulations only. Confirm crawler visits in verified logs.';
            }
            $ref = 'seller' === $kind ? 'https://support.google.com/adsense/answer/12171612' : ( 'variant' === $kind ? 'https://support.google.com/adsense/answer/99376' : '' );
            $rb  = in_array( $kind, array( 'seller', 'uploads' ), true ) ? 'policy_access' : 'technical_coverage';
            $rows[] = self::result( $title, $status, $message, in_array( $kind, array( 'home', 'https', 'variant' ), true ) ? 'critical' : 'review', $ref, 'Public site evidence', ( 'policy_access' === $rb ? 'policy_' : 'tech_' ) . $kind, $rb );
        }
        foreach ( $roles as $role => $id ) {
            $r = $by_id[ $id ] ?? array();
            if ( ! $id || 'pass' !== ( $r['status'] ?? '' ) || empty( $r['words'] ) || empty( $s['items'][ $id ]['words'] ) && ! in_array( $role, array( 'contact-us', 'html-sitemap' ), true ) ) {
                $missing[] = $role . ( $id ? ' #' . $id : ' (unassigned or private)' );
            }
        }
        $rows[] = self::result( 'Trust pages by purpose', ! $missing ? 'pass' : ( $coverage['processed'] ? 'fix' : $pending ),
            $missing ? 'Review content, assignment and public response for ' . implode( ', ', $missing ) : 'Eight kit page roles resolved and reachable. Verify their accuracy manually.', 'review', $readiness, 'Public site evidence', 'policy_trust_pages', 'policy_access' );
        $contact = $by_id[ $roles['contact-us'] ] ?? array();
        $rows[] = self::result( 'Rendered contact route', ! $contact ? $pending : ( ! empty( $contact['form'] ) ? 'pass' : 'advisory' ),
            ! empty( $contact['form'] ) ? 'Form controls rendered. Test validation and actual receipt.' : ( ! empty( $contact['mailto'] ) ? 'Email link only. Test delivery.' : 'No verified form. Open Contact signed out and test the route.' ), 'review', '', 'Public site evidence', 'policy_contact_route', 'policy_access' );
        $count = 0;
        foreach ( $s['items'] ?? array() as $id => $it ) {
            if ( isset( $it['author'] ) ) {
                ++$count;
                if ( ! $it['profile'] || empty( $by_id[ $id ]['byline'] ) || empty( $by_id[ $id ]['author_link'] ) ) {
                    $authors[] = '#' . $id;
                }
            }
        }
        $rows[] = self::result( 'Published bylines and author links', ! $count || empty( $by_id ) ? $pending : ( $authors ? 'fix' : 'pass' ),
            $authors ? 'Check byline, profile link, role and bio on ' . implode( ', ', array_slice( $authors, 0, 12 ) ) : $count . ' articles inspected. Attribution requires editorial review.', 'review', '', 'Public site evidence', 'policy_bylines', 'policy_access' );
        $rows[] = self::result( 'Consent script evidence', $cmp ? 'pass' : 'advisory',
            $cmp ? 'Google message script URL found in markup. Runtime loading and publication require confirmation.' : 'No script marker observed. Check Google Privacy & messaging and regional display.', 'review', $cmp_ref, 'Public site evidence', 'policy_cmp_script', 'policy_access' );
        $manual = self::confirmed();
        foreach ( self::manual() as $key => $text ) {
            $mark = $manual[ $key ] ?? array();
            $rows[] = self::result( 'Owner confirmation · ' . $key, $mark ? 'pass' : 'unknown',
                $mark ? 'Owner attestation on ' . gmdate( 'Y-m-d H:i', $mark['at'] ) . ' UTC. ' . $text : 'Awaiting manual confirmation below. ' . $text,
                'manual', 'cmp' === $key ? $cmp_ref : '', 'Public site evidence', 'manual_confirm_' . $key, 'human_review' );
        }
        return $rows;
    }

    public static function grade( $checks ) {
        $passed = $total = $advisories = $critical = $pending = $failed = 0;
        foreach ( $checks as $c ) {
            $st = $c['status'] ?? ( $c['passed'] ? 'pass' : 'fix' );
            if ( 'na' === $st && '' !== trim( $c['detail'] ?? '' ) ) {
                continue;
            }
            ++$total;
            if ( 'pass' === $st ) {
                ++$passed;
            } elseif ( 'advisory' === $st ) {
                ++$advisories;
            } elseif ( 'fix' === $st ) {
                ++$failed;
                $critical += (int) ( 'critical' === ( $c['severity'] ?? '' ) );
            } else {
                ++$pending;
            }
        }
        $score = $total ? (int) floor( 100 * $passed / $total ) : 0;
        $decision = $critical ? 'WAIT · critical issue' : ( $pending || ! $total ? 'INCOMPLETE · review evidence' : ( $failed ? 'WAIT · fixes required' : ( $advisories ? 'REVIEW · advisories' : 'Kit checks passed' ) ) );
        return compact( 'score', 'passed', 'total', 'advisories', 'critical', 'pending', 'failed', 'decision' );
    }
}
