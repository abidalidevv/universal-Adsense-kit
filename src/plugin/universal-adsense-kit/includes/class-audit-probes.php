<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Anonymous public checks. Keep response bodies and cookies out of stored evidence. */
final class UASK_Audit_Probes {
    const LIMIT = 1048576;

    public static function agents() {
        return array(
            'Desktop-Ref' => 'Mozilla/5.0 (compatible; SiteReview/1.0)',
            'Mediapartners-Google' => 'Mediapartners-Google/2.1',
            'Google-Display-Ads-Bot' => 'Google-Display-Ads-Bot',
            'Google-InspectionTool' => 'Google-InspectionTool/1.0',
            'Googlebot-Smartphone' => 'Mozilla/5.0 (Linux; Android 10) AppleWebKit/537.36 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'AdsBot-Google' => 'AdsBot-Google (+http://www.google.com/adsbot.html)',
            'AdsBot-Google-Mobile' => 'Mozilla/5.0 (Linux; Android 10) Mobile (compatible; AdsBot-Google-Mobile; +http://www.google.com/mobile/adsbot.html)',
        );
    }

    public static function origin() {
        return preg_replace( '~^(https?://[^/]+).*~i', '$1', home_url( '/' ) );
    }

    public static function host( $www = false ) {
        $h = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        return ! $www ? $h : ( 0 === strpos( $h, 'www.' ) ? substr( $h, 4 ) : 'www.' . $h );
    }

    /** Resolve relative links against the page that actually contained them. */
    public static function absolute( $raw, $base ) {
        $raw = trim( html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' ) );
        if ( '' === $raw || '#' === $raw[0] || preg_match( '~^(?!https?:)[a-z][a-z0-9+.-]*:~i', $raw ) ) {
            return '';
        }
        $url = WP_Http::make_absolute_url( explode( '#', $raw, 2 )[0], $base );
        return is_string( $url ) ? $url : '';
    }

    public static function allowed( $url, $alias = false ) {
        $p = wp_parse_url( $url );
        if ( ! $p || empty( $p['host'] ) || strlen( $url ) > 2048 || preg_match( '~[\x00-\x20\x7f\\\\]~', $url )
            || ! in_array( $p['scheme'] ?? '', array( 'http', 'https' ), true ) || isset( $p['user'] ) || isset( $p['pass'] )
            || ( isset( $p['port'] ) && (int) $p['port'] !== ( 'https' === $p['scheme'] ? 443 : 80 ) ) ) {
            return false;
        }
        $host = strtolower( $p['host'] );
        if ( self::host() !== $host && ( ! $alias || self::host( true ) !== $host ) ) {
            return false;
        }
        $path = rawurldecode( $p['path'] ?? '/' );
        if ( preg_match( '~(?:^|/)(?:wp-admin|wp-login\.php|wp-cron\.php|xmlrpc\.php|wp-json/.+|logout|\.{1,2})(?:/|$)|[\x00-\x1f\\\\]~i', $path ) ) {
            return false;
        }
        // No action links, signed query parameters, preview tokens or arbitrary REST routes.
        return empty( $p['query'] ) || preg_match( '~^(?:p=\d+|page_id=\d+|author=\d+|cat=\d+|rest_route=(?:/|%2F)|sitemap=index|feed=rss2|utm_source=test&fbclid=test123)$~iD', $p['query'] );
    }

    private static function addresses( $host ) {
        if ( ! preg_match( '/^[a-z0-9.-]+\.(?:[a-z]{2,}|xn--[a-z0-9-]+)$/iD', $host ) || ! function_exists( 'gethostbynamel' ) ) {
            return false;
        }
        $v4 = @gethostbynamel( $host );
        $v6 = function_exists( 'dns_get_record' ) && defined( 'DNS_AAAA' ) ? @dns_get_record( $host, DNS_AAAA ) : false;
        $six = is_array( $v6 ) ? array_column( $v6, 'ipv6' ) : null;
        foreach ( array_merge( $v4 ?: array(), $six ?: array() ) as $ip ) {
            if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE )
                || preg_match( '~^(?:0\.|100\.(?:6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.|169\.254\.|192\.0\.|198\.(?:18|19|51\.100)\.|203\.0\.113\.|2[2-5]\d\.|::|f[cd]|fe[89ab]|ff|2001:db8:)~i', $ip ) ) {
                return false;
            }
        }
        return $v4 || $six ? array( 'v4' => $v4, 'v6' => $six ) : false;
    }

    /** Follow at most two validated redirects. An IPv6 test requires an actual v6 socket. */
    public static function request( $url, $agent = 'Desktop-Ref', $kind = 'page' ) {
        $start = microtime( true );
        $chain = array();
        $alias = 'www' === $kind;
        $ipv6 = 'ipv6' === $kind;
        for ( $hop = 0; $hop <= 2; $hop++ ) {
            if ( ! self::allowed( $url, $alias ) || ! wp_http_validate_url( $url ) ) {
                return new WP_Error( 'unsafe', 'Outside the permitted public origin, port or path.' );
            }
            $host = strtolower( wp_parse_url( $url, PHP_URL_HOST ) );
            $addresses = self::addresses( $host );
            if ( ! $addresses ) {
                return new WP_Error( 'dns', 'Public DNS could not be verified. Check the hostname and loopback access.' );
            }
            if ( $ipv6 && array() === $addresses['v6'] ) {
                return new WP_Error( 'na', 'No AAAA record returned for this hostname.' );
            }
            if ( $ipv6 && ( ! $addresses['v6'] || ! defined( 'CURL_IPRESOLVE_V6' ) ) ) {
                return new WP_Error( 'ipv6', 'IPv6 DNS or transport unavailable. Test externally.' );
            }
            $remaining = 3.0 - ( microtime( true ) - $start );
            if ( $remaining < 0.4 ) {
                return new WP_Error( 'budget', 'Redirect time budget exhausted.' );
            }
            $forced = false;
            $pin = static function ( $handle, $args, $target ) use ( $url, $ipv6, &$forced ) {
                if ( $ipv6 && $url === $target ) {
                    $forced = curl_setopt( $handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V6 );
                }
            };
            add_action( 'http_api_curl', $pin, 20, 3 );
            try {
                $r = wp_safe_remote_get( $url, array(
                    'timeout' => min( 2.5, $remaining ), 'redirection' => 0, 'limit_response_size' => self::LIMIT + 1,
                    'sslverify' => true, 'cookies' => array(), 'headers' => array( 'Cache-Control' => 'no-cache' ),
                    'user-agent' => self::agents()[ $agent ] ?? 'SiteReview/1.0',
                ) );
            } finally {
                remove_action( 'http_api_curl', $pin, 20 );
            }
            if ( $ipv6 && ! $forced ) {
                return new WP_Error( 'ipv6', 'Could not confirm an IPv6-only transport.' );
            }
            if ( is_wp_error( $r ) ) {
                return new WP_Error( 'network', 'Request failed. Check DNS, TLS, loopback, firewall or timeout and retest.' );
            }
            $code = (int) wp_remote_retrieve_response_code( $r );
            $chain[] = $code;
            if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
                $next = self::absolute( wp_remote_retrieve_header( $r, 'location' ), $url );
                if ( ! $next || ( 0 === strpos( $url, 'https:' ) && 0 !== strpos( $next, 'https:' ) ) ) {
                    return new WP_Error( 'redirect', 'Invalid redirect target or HTTPS downgrade.' );
                }
                $url = $next;
                continue;
            }
            $body = (string) wp_remote_retrieve_body( $r );
            if ( strlen( $body ) > self::LIMIT ) {
                return new WP_Error( 'budget', 'Response exceeds 1 MiB. Inspect the full response manually.' );
            }
            return array( 'url' => $url, 'code' => $code, 'chain' => $chain, 'body' => $body,
                'type' => strtolower( (string) wp_remote_retrieve_header( $r, 'content-type' ) ),
                'ms' => (int) round( 1000 * ( microtime( true ) - $start ) ),
                'cache' => (string) ( wp_remote_retrieve_header( $r, 'x-litespeed-cache' ) ?: wp_remote_retrieve_header( $r, 'x-cache' ) ?: wp_remote_retrieve_header( $r, 'cf-cache-status' ) ),
                'perm_pol' => (string) wp_remote_retrieve_header( $r, 'permissions-policy' ), 'ref_pol' => (string) wp_remote_retrieve_header( $r, 'referrer-policy' ),
            );
        }
        return new WP_Error( 'redirect', 'More than two redirects. Correct the chain.' );
    }

    public static function seller( $body, $type, $pub, $extra = '' ) {
        if ( false !== strpos( strtolower( $type ), 'html' ) || preg_match( '~<\s*[!/?a-z]~i', $body )
            || ( $pub && ! UASK_AdSense_SEO::has_google_seller_record( $body, $pub ) ) ) {
            return false;
        }
        $lines = array_map( 'trim', preg_split( '/\R/', $body ) );
        foreach ( preg_split( '/\R/', $extra ) as $line ) {
            if ( '' !== trim( $line ) && ! in_array( trim( $line ), $lines, true ) ) {
                return false;
            }
        }
        return (bool) ( $pub || trim( $extra ) );
    }

    /** Parse XML without external entities. Return only usable, local sample URLs. */
    public static function parse_map( $body ) {
        if ( ! class_exists( 'DOMDocument' ) || preg_match( '/<!DOCTYPE|<!ENTITY/i', $body ) || '' === trim( $body ) ) {
            return false;
        }
        $xml = new DOMDocument();
        if ( ! @$xml->loadXML( $body, LIBXML_NONET ) || ! $xml->documentElement ) {
            return false;
        }
        $kind = $xml->documentElement->localName;
        if ( ! in_array( $kind, array( 'sitemapindex', 'urlset' ), true ) ) {
            return false;
        }
        $path = new DOMXPath( $xml );
        $tag = 'sitemapindex' === $kind ? 'sitemap' : 'url';
        $urls = array();
        foreach ( $path->query( '/*/*[local-name()="' . $tag . '"]/*[local-name()="loc"]' ) as $node ) {
            $url = trim( $node->textContent );
            if ( ! self::allowed( $url ) ) {
                return false;
            }
            if ( count( $urls ) < 3 || ( 'sitemap' === $tag && preg_match( '~/[^/]*post[^/]*\.xml~i', $url ) ) ) {
                $urls[] = $url;
            }
            if ( count( $urls ) >= 6 ) {
                break;
            }
        }
        if ( 'sitemap' === $tag ) {
            usort( $urls, static function ( $a, $b ) {
                return (int) preg_match( '/post/i', $b ) <=> (int) preg_match( '/post/i', $a );
            } );
        }
        return $urls ? array( $kind, array_slice( $urls, 0, 3 ) ) : false;
    }

    public static function enqueue( &$s, $kind, $url, $id = 0, $agent = 'Desktop-Ref' ) {
        $key = hash( 'sha256', $kind . '|' . $url . '|' . $id . '|' . $agent );
        if ( isset( $s['queued'][ $key ] ) ) {
            return;
        }
        if ( count( $s['queued'] ) >= 5000 ) {
            $s['limited'] = true;
            return;
        }
        $s['queued'][ $key ] = 1;
        $s['queue'][] = array( $kind, $url, $id, $agent );
    }

    public static function seed( &$s ) {
        $home = home_url( '/' );
        foreach ( self::agents() as $name => $ua ) {
            self::enqueue( $s, 'home', $home, 0, $name );
        }
        $s['roles'] = self::roles();
        $seo = UASK_AdSense_SEO::get_settings();
        $sitekit = get_option( 'googlesitekit_adsense_settings', array() );
        $kit_id = UASK_AdSense_SEO::normalize_pub_id( $sitekit['accountID'] ?? '' );
        $id = UASK_AdSense_SEO::normalize_pub_id( $seo['adsense_pub_id'] );
        $s['publisher'] = $id ?: $kit_id;
        $s['conflict'] = $kit_id && $id && $kit_id !== $id;
        if ( $s['publisher'] || trim( $seo['ads_txt_custom'] ) || trim( $seo['adsense_pub_id'] ) ) {
            self::enqueue( $s, 'seller', self::origin() . '/ads.txt' );
        }
        self::enqueue( $s, 'robots', self::origin() . '/robots.txt' );
        self::enqueue( $s, 'missing', home_url( '/uask-check-missing-' . wp_generate_password( 18, false, false ) . '/' ) );
        self::enqueue( $s, 'rest', get_rest_url() );
        self::enqueue( $s, 'www', 'https://' . self::host( true ) . wp_parse_url( $home, PHP_URL_PATH ) );
        self::enqueue( $s, 'https', set_url_scheme( $home, 'https' ) );
        self::enqueue( $s, 'http', set_url_scheme( $home, 'http' ) );
        self::enqueue( $s, 'ipv6', $home );
        self::enqueue( $s, 'utm', add_query_arg( array( 'utm_source' => 'test', 'fbclid' => 'test123' ), $home ) );
        self::enqueue( $s, 'feed', get_feed_link( 'rss2' ) );
        $upload = wp_get_upload_dir();
        if ( ! empty( $upload['baseurl'] ) && self::allowed( $upload['baseurl'] ) ) {
            self::enqueue( $s, 'uploads', trailingslashit( $upload['baseurl'] ) );
        }
        if ( ! empty( $seo['enable_llms_txt'] ) ) {
            self::enqueue( $s, 'llms', home_url( '/llms.txt' ) );
        }
    }

    public static function roles() {
        $roles = array();
        $saved = (array) get_option( 'uask_trust_page_ids', array() );
        $saved['privacy-policy'] = get_option( 'wp_page_for_privacy_policy' ) ?: ( $saved['privacy-policy'] ?? 0 );
        foreach ( array( 'about-us', 'contact-us', 'privacy-policy', 'terms-and-conditions', 'cookie-policy', 'disclaimer', 'editorial-policy', 'html-sitemap' ) as $slug ) {
            $p = ! empty( $saved[ $slug ] ) ? get_post( (int) $saved[ $slug ] ) : get_page_by_path( $slug );
            $roles[ $slug ] = $p && 'page' === $p->post_type && 'publish' === $p->post_status && ! $p->post_password ? (int) $p->ID : 0;
        }
        return $roles;
    }

    private static function sitemap( &$s, $robots ) {
        $map = '';
        if ( preg_match_all( '/^Sitemap:\s*(https?:\/\/\S+)/mi', $robots, $matches ) ) {
            foreach ( $matches[1] as $candidate ) {
                if ( self::allowed( $candidate ) ) {
                    $map = $candidate;
                    break;
                }
            }
        }
        if ( ! $map ) {
            $map = UASK_AdSense_SEO::has_external_seo_plugin() ? home_url( '/sitemap_index.xml' ) : get_sitemap_url( 'index' );
        }
        self::enqueue( $s, 'sitemap', $map ?: home_url( '/wp-sitemap.xml' ) );
    }

    private static function html( &$s, &$row, $r, $id ) {
        if ( ! class_exists( 'DOMDocument' ) ) {
            $row['status'] = 'unknown';
            $row['note'] = 'Enable the PHP DOM extension for rendered HTML checks.';
            return;
        }
        $dom = new DOMDocument();
        if ( ! @$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $r['body'], LIBXML_NONET ) ) {
            $row['status'] = 'unknown';
            return;
        }
        $xp = new DOMXPath( $dom );
        $kind = $row['kind'];
        $text = trim( wp_strip_all_tags( $r['body'] ) );
        $row['words'] = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $text );
        $row['title'] = hash( 'sha256', trim( $xp->evaluate( 'string(//title)' ) ) );
        if ( ! $text || ! $row['words'] || preg_match( '/cf-challenge|<title[^>]*>\s*(Just a moment|404\b|Page not found)/i', $r['body'] ) ) {
            $row['status'] = 'fix';
            $row['note'] = 'Empty body, challenge or possible soft 404. Check the page signed out.';
            return;
        }
        if ( 'Desktop-Ref' !== $row['agent'] ) {
            $ref = $s['refs'][ $id ] ?? array();
            if ( $ref && ( $ref[0] !== $row['title'] || ( $ref[1] > 80 && $row['words'] < 0.55 * $ref[1] ) ) ) {
                $row['status'] = 'fix';
                $row['note'] = 'Different title or substantially shorter body. Compare rendered variants and cache rules.';
            }
            return;
        }
        if ( ! in_array( $kind, array( 'home', 'page' ), true ) ) {
            return;
        }
        $s['refs'][ $id ] = array( $row['title'], $row['words'] );
        $row['cmp'] = (bool) preg_match( '~<script\b[^>]*src\s*=\s*["\'](?:https:)?//fundingchoicesmessages\.google\.com/~i', $r['body'] );
        $row['noindex'] = (bool) $xp->query( '//meta[@name="robots" or @name="googlebot"][contains(translate(@content,"NOINDEX","noindex"),"noindex")]' )->length;
        if ( $row['noindex'] ) {
            $row['status'] = 'fix';
            $row['note'] = 'Rendered noindex. Verify whether this URL should be discoverable.';
        }
        if ( $id && $id === $s['roles']['contact-us'] ) {
            $row['form'] = (bool) $xp->query( '//form[.//textarea or .//input[@type="email"]][.//button or .//input[@type="submit"]]' )->length;
            $row['mailto'] = (bool) $xp->query( '//a[starts-with(@href,"mailto:")]' )->length;
        }
        $canonical = $xp->evaluate( 'string(//link[@rel="canonical"]/@href)' );
        if ( $canonical ) {
            $target = self::absolute( $canonical, $r['url'] );
            if ( ! self::allowed( $target ) ) {
                $row['status'] = 'fix';
                $row['note'] = 'Review an external or unsupported canonical URL.';
            } elseif ( self::key( $target ) !== self::key( $r['url'] ) ) {
                self::enqueue( $s, 'canonical', $target );
                $row['status'] = 'fix';
                $row['note'] = 'Canonical points elsewhere. Review ' . $target;
            }
        }
        if ( $id && self::key( $row['url'] ) !== self::key( $r['url'] ) ) {
            $row['status'] = 'fix';
            $row['note'] = 'This public permalink redirects elsewhere. Verify its destination.';
        }
        $author = $s['items'][ $id ]['author'] ?? 0;
        if ( $author ) {
            $user = get_userdata( $author );
            $name = $user ? trim( $user->display_name ) : '';
            $row['byline'] = '' !== $name && false !== stripos( $text, $name );
            $row['author_link'] = false;
            $author_url = get_author_posts_url( $author );
            self::enqueue( $s, 'author', $author_url );
        }
        foreach ( $xp->query( '//a[@href]' ) as $anchor ) {
            $target = self::absolute( $anchor->getAttribute( 'href' ), $r['url'] );
            if ( ! $target || ! self::allowed( $target ) ) {
                continue;
            }
            $key = self::key( $target );
            if ( $author && self::key( $author_url ) === $key ) {
                $row['author_link'] = true;
            }
            if ( $key === self::key( $r['url'] ) ) {
                continue;
            }
            if ( $id && $xp->evaluate( 'count(ancestor::article|ancestor::main)', $anchor ) ) {
                $s['rendered'][ $key ] = true;
            }
            if ( ! isset( $s['known'][ $key ] ) && ! preg_match( '~\.(?:zip|pdf|jpe?g|png|webp|gif|mp[34])$~i', $target ) ) {
                self::enqueue( $s, 'link', $target );
            }
        }
    }

    public static function key( $url ) {
        return untrailingslashit( preg_replace( '~^https?://~i', '', (string) $url ) );
    }

    /** Persist observations only, never page text or the full request headers. */
    public static function probe( &$s, $job ) {
        list( $kind, $url, $id, $agent ) = $job;
        $r = self::request( $url, $agent, $kind );
        $row = compact( 'kind', 'url', 'id', 'agent' ) + array( 'status' => 'unknown', 'code' => 0, 'note' => 'Check the URL and repeat DeepScan.' );
        if ( 'robots' === $kind ) {
            self::sitemap( $s, is_wp_error( $r ) ? '' : $r['body'] );
        }
        if ( is_wp_error( $r ) ) {
            $row['status'] = 'na' === $r->get_error_code() ? 'na' : 'unknown';
            $row['note'] = $r->get_error_message();
            if ( ! self::allowed( $url, 'www' === $kind ) ) {
                $row['url'] = '[unsupported URL]';
            }
            return $row;
        }
        $code = $r['code'];
        $body = $r['body'];
        $row['code'] = $code;
        $row['time_ms'] = $r['ms'];
        $row['chain'] = $r['chain'];
        $row['final'] = $r['url'];
        $ok = 200 === $code && '' !== trim( $body );
        if ( 'missing' === $kind ) {
            $ok = 404 === $code && 1 === count( $r['chain'] );
            $row['note'] = 'Expected a real 404 for a random missing URL. Review catch-all redirects or soft 404 pages.';
        } elseif ( 'uploads' === $kind ) {
            $ok = in_array( $code, array( 401, 403, 404 ), true ) || ( $ok && false === stripos( $body, 'Index of /' ) );
        } elseif ( 'seller' === $kind ) {
            $seo = UASK_AdSense_SEO::get_settings();
            $ok = $ok && ! $s['conflict'] && ( ! trim( $seo['adsense_pub_id'] ) || UASK_AdSense_SEO::normalize_pub_id( $seo['adsense_pub_id'] ) )
                && self::seller( $body, $r['type'], $s['publisher'], $seo['ads_txt_custom'] );
            $row['note'] = 'Verify the root ads.txt seller lines, Site Kit ID and response format.';
        } elseif ( 'sitemap' === $kind || 'child' === $kind ) {
            $map = $ok ? self::parse_map( $body ) : false;
            $ok = $map && ( 'child' !== $kind || 'urlset' === $map[0] );
            if ( $ok ) {
                foreach ( $map[1] as $loc ) {
                    self::enqueue( $s, 'urlset' === $map[0] ? 'sample' : 'child', $loc );
                }
            }
            $row['note'] = 'Expected a readable XML sitemap with local URLs. Check the SEO provider and sitemap cache.';
        } elseif ( 'robots' === $kind ) {
            $ok = $ok && ! preg_match( '~<html|<!doctype~i', $body ) && preg_match( '/^(?:user-agent|sitemap)\s*:/im', $body );
        } elseif ( 'rest' === $kind ) {
            $json = json_decode( $body, true );
            $ok = $ok && is_array( $json ) && isset( $json['routes'] );
        } elseif ( 'feed' === $kind ) {
            $ok = $ok && preg_match( '/<(rss|feed)\b/i', $body );
        } elseif ( 'llms' === $kind ) {
            $ok = $ok && false === stripos( $body, '<html' ) && false !== strpos( $body, '## ' );
        } else {
            if ( in_array( $kind, array( 'www', 'https', 'http' ), true ) ) {
                $ok = $ok && 'https' === wp_parse_url( $r['url'], PHP_URL_SCHEME ) && self::key( $r['url'] ) === self::key( home_url( '/' ) );
                $row['note'] = 'Check HTTPS, certificate and redirects to the configured public homepage.';
            }
            if ( 'home' === $kind && 'Desktop-Ref' === $agent ) {
                $s['headers'] = array(
                    'cache'    => preg_match( '/\b(hit|miss|dynamic|bypass|stale|expired|revalidated)\b/i', $r['cache'], $m ) ? strtoupper( $m[1] ) : '',
                    'perm_pol' => $r['perm_pol'] ? 'present' : 'unverified',
                    'ref_pol'  => $r['ref_pol'] ? 'present' : 'unverified',
                );
                // Optional DNS signal only for a contact mailbox on this public site.
                $email = get_option( 'ap_public_contact_email', '' ) ?: ( UASK_AdSense_SEO::get_settings()['public_contact_email'] ?? '' );
                $domain = is_email( $email ) ? strtolower( substr( strrchr( $email, '@' ), 1 ) ) : '';
                if ( $domain && $domain === preg_replace( '/^www\./', '', self::host() )
                    && defined( 'DNS_MX' ) && function_exists( 'dns_get_record' ) ) {
                    $mx = @dns_get_record( $domain, DNS_MX );
                    $s['mx'] = is_array( $mx ) && array_filter( array_column( $mx, 'target' ), static function ( $target ) {
                        return '' !== trim( $target, '.' );
                    } );
                }
            }
            if ( $ok ) {
                $row['status'] = 'pass';
                $row['note'] = '';
                self::html( $s, $row, $r, $id );
                return $row;
            }
        }
        $row['status'] = $ok ? 'pass' : 'fix';
        if ( $ok ) {
            $row['note'] = '';
        }
        return $row;
    }
}
