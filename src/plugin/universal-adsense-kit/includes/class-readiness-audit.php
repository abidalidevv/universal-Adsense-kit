<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Runs 27 automated AdSense, Navigation, Content Depth, Link/Media Hygiene, Bot Parity, SEO & Core Web Vitals checks.
 */
class UASK_Readiness_Audit {

    /**
     * Hook admin actions if needed.
     */
    public static function init() {
        // Rendered directly via menu page.
    }

    /**
     * Count unresolved [VERIFY: ...] and [ADD YOUR OWN: ...] editor placeholders.
     *
     * @param string $content Post content, title, or plain text.
     * @return int
     */
    public static function count_editor_placeholders( $content ) {
        $text = html_entity_decode( wp_strip_all_tags( (string) $content ), ENT_QUOTES, 'UTF-8' );
        return (int) preg_match_all( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', $text );
    }

    /**
     * Execute full site readiness audit and compute 0-100 score.
     *
     * @return array
     */
    public static function run_audit() {
        $checks = array();
        $seo    = UASK_AdSense_SEO::get_settings();
        $design = function_exists( 'ap_get_design_settings' ) ? ap_get_design_settings() : get_option( 'uask_design_settings', array() );

        // 1. HTTPS active.
        $is_ssl   = is_ssl() || 0 === strpos( home_url(), 'https://' );
        $checks[] = self::item( 'Technical & Crawl', 'HTTPS / SSL Active', $is_ssl, $is_ssl ? 'Site uses HTTPS.' : 'Enable SSL and update WordPress Address/Site Address to https://.' );

        // 2. Canonical host consistency.
        $h_host   = wp_parse_url( home_url(), PHP_URL_HOST );
        $s_host   = wp_parse_url( site_url(), PHP_URL_HOST );
        $host_ok  = ( $h_host && $h_host === $s_host );
        $checks[] = self::item( 'Technical & Crawl', 'URL Consistency (www vs non-www)', $host_ok, $host_ok ? "Both WordPress & Site URLs match ({$h_host})." : 'Home URL and Site URL hosts do not match; align them under Settings > General.' );

        // 3. Search Engine Visibility.
        $public   = (bool) get_option( 'blog_public' );
        $checks[] = self::item( 'Technical & Crawl', 'Search Engine Indexing Allowed', $public, $public ? 'Search engines are allowed to index this site.' : 'CRITICAL: "Discourage search engines" is checked under Settings > Reading!', admin_url( 'options-reading.php' ) );

        // 4. Clean Permalinks.
        $perma    = (string) get_option( 'permalink_structure', '' );
        $perma_ok = ( '' !== $perma && false === strpos( $perma, '?p=' ) );
        $checks[] = self::item( 'Technical & Crawl', 'Clean Permalink Structure', $perma_ok, $perma_ok ? "Using {$perma}." : 'Plain ?p=123 URLs hurt SEO. Set Post name (/%postname%/) in Permalinks.', admin_url( 'options-permalink.php' ) );

        // 5. XML Sitemap enabled.
        $sm_ok    = function_exists( 'wp_sitemaps_get_server' );
        $checks[] = self::item( 'Technical & Crawl', 'Native XML Sitemap Active', $sm_ok, $sm_ok ? home_url( '/wp-sitemap.xml' ) . ' is active.' : 'Enable XML sitemaps or check PHP extensions.' );

        // 6. ads.txt configured & live HTTP check.
        $pub      = UASK_AdSense_SEO::normalize_pub_id( $seo['adsense_pub_id'] );
        $ads_ok   = ( '' !== $pub ) || file_exists( ABSPATH . 'ads.txt' );
        $ads_note = $ads_ok ? 'Valid AdSense Publisher ID / ads.txt ready.' : 'Add your pub-xxxxxxxxxxxxxxxx ID under SEO, Ads & Indexing before final AdSense verification.';
        if ( $ads_ok && method_exists( 'UASK_AdSense_SEO', 'probe_ads_txt_endpoint' ) ) {
            $cached_probe = get_transient( 'uask_ads_txt_probe' );
            if ( ! is_array( $cached_probe ) ) {
                $cached_probe = UASK_AdSense_SEO::probe_ads_txt_endpoint();
                set_transient( 'uask_ads_txt_probe', $cached_probe, 120 );
            }
            $ads_note .= ' Live check: ' . $cached_probe['message'];
        }
        $checks[] = self::item( 'AdSense & Compliance', 'ads.txt Configured & Verified', $ads_ok, $ads_note, admin_url( 'admin.php?page=uask-settings' ) );

        // 7. Theme & CWV (supports explicit PRO-08 user-selected active themes cleanly).
        $theme_ok = UASK_Theme_Installer::is_theme_active();
        $skip_ap  = ! empty( $seo['skip_theme_install'] );
        $t_pass   = $theme_ok || $skip_ap;
        $t_msg    = $theme_ok
            ? 'Active (zero jQuery, deferred JS, zero-CLS ratios).'
            : ( $skip_ap ? 'Custom active theme retained (external theme compatibility mode active for Schema, SEO & Policy Guards).' : 'Activate AdVantage Press (or keep compatible active theme via Wizard Step 1) for built-in CWV optimization.' );
        $checks[] = self::item( 'Core Web Vitals & UX', 'AdVantage Press Lightweight Theme Active', $t_pass, $t_msg, admin_url( 'admin.php?page=universal-adsense-kit' ) );

        // 8. WP Bloat trimmed.
        $bloat_ok = ! empty( $seo['trim_wp_bloat'] );
        $checks[] = self::item( 'Core Web Vitals & UX', 'WordPress Head Bloat Trimmed', $bloat_ok, $bloat_ok ? 'Emoji scripts, RSD, WLW, and shortlinks removed.' : 'Enable head bloat trimming in SEO, Ads & Indexing.', admin_url( 'admin.php?page=uask-settings' ) );

        // 9. Logo & Favicon.
        $logo_ok  = has_custom_logo() || '' !== (string) get_option( 'uask_generated_logo_svg', '' );
        $icon_ok  = has_site_icon() || '' !== (string) get_option( 'uask_generated_logo_svg', '' );
        $checks[] = self::item( 'Trust & E-E-A-T', 'Brand Logo Configured', $logo_ok, $logo_ok ? 'Brand SVG/custom logo is active.' : 'Generate or upload a site logo in Setup Wizard.', admin_url( 'admin.php?page=universal-adsense-kit' ) );
        $checks[] = self::item( 'Trust & E-E-A-T', 'Site Icon (Favicon) Configured', $icon_ok, $icon_ok ? 'Favicon / SVG icon is active.' : 'Set a Site Icon so browser tabs & Google Search show your brand.', admin_url( 'admin.php?page=universal-adsense-kit' ) );

        // 10. Author Identity (not generic "admin").
        $users        = get_users( array( 'role__in' => array( 'administrator', 'editor', 'author' ), 'number' => 10 ) );
        $good_author  = false;
        foreach ( $users as $u ) {
            if ( 'admin' !== strtolower( trim( $u->display_name ) ) && '' !== trim( (string) $u->description ) ) {
                $good_author = true;
                break;
            }
        }
        $checks[] = self::item( 'Trust & E-E-A-T', 'Human Author Persona & Bio (No "admin" byline)', $good_author, $good_author ? 'Author display name and E-E-A-T bio are configured.' : 'Replace generic "admin" display name and add an author bio in Setup Wizard or Users > Profile.', admin_url( 'profile.php' ) );

        // 11. Required Trust Pages Published.
        $required_pages = array(
            'about-us'             => 'About Us',
            'contact-us'           => 'Contact Us',
            'privacy-policy'       => 'Privacy Policy',
            'terms-and-conditions' => 'Terms & Conditions',
            'cookie-policy'        => 'Cookie Policy',
            'disclaimer'           => 'Disclaimer',
            'editorial-policy'     => 'Editorial Policy',
            'html-sitemap'         => 'Sitemap',
        );
        $missing_pages = array();
        foreach ( $required_pages as $slug => $label ) {
            $p = get_page_by_path( $slug );
            if ( ! $p || 'publish' !== $p->post_status ) {
                $missing_pages[] = $label;
            }
        }
        $pages_ok = empty( $missing_pages );
        $checks[] = self::item( 'Trust & E-E-A-T', '8 Trust & Legal Pages Published', $pages_ok, $pages_ok ? 'All 8 essential trust, policy, and sitemap pages are published.' : 'Missing or still in Draft: ' . implode( ', ', $missing_pages ) . '.', admin_url( 'edit.php?post_type=page' ) );

        // 12. Working Contact Form & Public Contact Email.
        $contact_p     = get_page_by_path( 'contact-us' );
        $cf_ok         = $contact_p && ( false !== strpos( $contact_p->post_content, '[uask_contact_form]' ) || false !== strpos( $contact_p->post_content, '[contact-form-7' ) );
        $pub_email     = sanitize_email( (string) ( get_option( 'ap_public_contact_email', '' ) ?: ( $seo['public_contact_email'] ?? '' ) ?: get_option( 'admin_email' ) ) );
        $mail_ok       = is_email( $pub_email ) && false === strpos( $pub_email, 'example.com' );
        $has_forward   = is_email( (string) ( $seo['forward_email'] ?? '' ) );
        $mail_msg      = ( $cf_ok && $mail_ok )
            ? ( 'Public email (' . $pub_email . ') and contact form ready.' . ( $has_forward ? ' Form notifications forward centrally.' : ' Ensure mailbox/Cloudflare Email Routing + SMTP works for ' . $pub_email . ' (or set Central Forwarding Email).' ) )
            : 'Verify Contact Us form shortcode and valid public domain contact email.';
        $checks[]      = self::item( 'Trust & E-E-A-T', 'Working Contact Form & Public Email', ( $cf_ok && $mail_ok ), $mail_msg, admin_url( 'admin.php?page=uask-settings' ) );

        // 13. Fresh WP Defaults / Placeholder Scan.
        $junk_found = array();
        $hello      = get_page_by_path( 'hello-world', OBJECT, 'post' );
        if ( $hello && 'publish' === $hello->post_status ) {
            $junk_found[] = 'Default "Hello world!" post';
        }
        $sample = get_page_by_path( 'sample-page' );
        if ( $sample && 'publish' === $sample->post_status ) {
            $junk_found[] = 'Default "Sample Page"';
        }
        $all_pub = get_posts( array(
            'post_type'              => array( 'post', 'page' ),
            'post_status'            => 'publish',
            'numberposts'            => 200,
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ) );
        $thin_posts  = array();
        $no_thumb    = array();
        $heavy_imgs  = array();
        $dummy_links = array();
        $mixed_imgs  = array();
        $no_dim_imgs = array();
        $pub_posts   = array();
        $total_words = 0;

        foreach ( $all_pub as $item ) {
            $raw_html = (string) $item->post_content;
            $plain    = wp_strip_all_tags( strip_shortcodes( $raw_html ) );
            if ( preg_match( '/\b(lorem ipsum|coming soon|under construction)\b/i', $plain ) ) {
                $junk_found[] = 'Placeholder phrase in "' . $item->post_title . '"';
            }
            $ed_ph = self::count_editor_placeholders( $item->post_title . "\n" . $plain . "\n" . (string) $item->post_excerpt );
            if ( $ed_ph > 0 ) {
                $junk_found[] = "{$ed_ph} [VERIFY]/[ADD YOUR OWN] placeholder(s) in \"{$item->post_title}\"";
            }
            if ( preg_match( '/<a\b[^>]+href=["\'](?:#|javascript:|https?:\/\/(?:www\.)?example\.com)[^"\']*["\']|<a\b[^>]+href=["\']\s*["\']/i', $raw_html ) ) {
                $dummy_links[] = $item->post_title;
            }
            if ( $is_ssl && preg_match( '/<img\b[^>]+src=["\']http:\/\//i', $raw_html ) ) {
                $mixed_imgs[] = $item->post_title;
            }
            if ( preg_match_all( '/<img\b([^>]*)>/i', $raw_html, $img_tags ) ) {
                foreach ( $img_tags[1] as $attrs ) {
                    if ( false === stripos( $attrs, 'width=' ) || false === stripos( $attrs, 'height=' ) ) {
                        $no_dim_imgs[] = $item->post_title;
                        break;
                    }
                }
            }
            if ( 'post' === $item->post_type ) {
                $pub_posts[]  = $item;
                $wc           = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $plain );
                $total_words += $wc;
                if ( $wc < 400 ) {
                    $thin_posts[] = $item->post_title . " ({$wc}w)";
                }
                if ( ! has_post_thumbnail( $item->ID ) ) {
                    $no_thumb[] = $item->post_title;
                } else {
                    $file = get_attached_file( get_post_thumbnail_id( $item->ID ) );
                    if ( $file && file_exists( $file ) ) {
                        $kb = round( filesize( $file ) / 1024 );
                        if ( $kb > 150 ) {
                            $heavy_imgs[] = $item->post_title . " ({$kb}KB)";
                        }
                    }
                }
            }
        }
        $junk_ok  = empty( $junk_found );
        $checks[] = self::item( 'Content Quality (Manual Articles)', 'Zero Default Junk / Placeholder Text', $junk_ok, $junk_ok ? 'No Hello World, Sample Page, Lorem Ipsum, or [VERIFY]/[ADD YOUR OWN] placeholders detected.' : implode( '; ', array_slice( $junk_found, 0, 5 ) ) );

        // 14. Menus assigned.
        $locs     = get_nav_menu_locations();
        $menus_ok = ! empty( $locs['primary'] ) && ! empty( $locs['footer'] );
        $checks[] = self::item( 'Navigation & Structure', 'Primary & Footer Menus Assigned', $menus_ok, $menus_ok ? 'Header and Footer menus are assigned.' : 'Assign or run Setup Wizard to configure Primary & Footer menus.', admin_url( 'nav-menus.php' ) );

        // 15. Empty Category Shield, Depth & Primary Menu Crowding Check (TODO-702).
        $all_cats   = get_categories( array( 'hide_empty' => false ) );
        $cat_min    = max( 2, min( 6, (int) ( $seo['thin_cat_threshold'] ?? ( $design['thin_cat_threshold'] ?? 3 ) ) ) );
        $empty_cats = array();
        $weak_cats  = array();
        foreach ( $all_cats as $c ) {
            if ( 'uncategorized' === $c->slug ) {
                continue;
            }
            if ( (int) $c->count === 0 ) {
                $empty_cats[] = $c->name;
            } elseif ( (int) $c->count < $cat_min ) {
                $weak_cats[] = $c->name . " ({$c->count})";
            }
        }
        $top_nav_count = 0;
        if ( ! empty( $locs['primary'] ) ) {
            $nav_items = wp_get_nav_menu_items( (int) $locs['primary'] );
            foreach ( (array) $nav_items as $ni ) {
                if ( empty( $ni->menu_item_parent ) ) {
                    $top_nav_count++;
                }
            }
        }
        $hide_on  = ! empty( $design['auto_hide_empty_cats'] );
        $nav_warn = $top_nav_count > 6 ? " | Advisory: Primary header has {$top_nav_count} top-level links (aim for <= 5-6 clean items)." : '';
        $cat_ok   = empty( $empty_cats ) || $hide_on;
        $cat_msg  = empty( $empty_cats ) && empty( $weak_cats )
            ? "All active categories contain {$cat_min}+ published posts.{$nav_warn}"
            : ( ! empty( $empty_cats )
                ? 'Empty categories (' . implode( ', ', $empty_cats ) . ') are ' . ( $hide_on ? 'safely hidden from menus until populated.' : 'VISIBLE in menus — populate or hide them!' ) . $nav_warn
                : "Consider adding {$cat_min}+ posts in: " . implode( ', ', $weak_cats ) . $nav_warn );
        $checks[] = self::item( 'Navigation & Structure', 'No Empty Categories Exposed in Navigation', $cat_ok, $cat_msg );

        // 16. Published Articles Count (Manual Content Depth).
        $post_counts = wp_count_posts( 'post' );
        $pub_count   = isset( $post_counts->publish ) ? (int) $post_counts->publish : 0;
        $depth_ok    = ( $pub_count >= 15 );
        $checks[]    = self::item(
            'Content Quality (Manual Articles)',
            'Published Articles Depth (15-25+ Recommended)',
            $depth_ok,
            $depth_ok ? "{$pub_count} published articles ready." : "Currently {$pub_count} published articles. Publish at least 15 original articles (800+ words each) before submitting to AdSense.",
            admin_url( 'post-new.php' )
        );

        // 17. Thin Articles check.
        $thin_ok  = ( $pub_count > 0 && empty( $thin_posts ) );
        $checks[] = self::item(
            'Content Quality (Manual Articles)',
            'No Thin Articles (< 400 words)',
            $thin_ok,
            0 === $pub_count ? 'No articles published yet.' : ( empty( $thin_posts ) ? 'All published articles exceed 400 words.' : 'Expand thin posts: ' . implode( ', ', array_slice( $thin_posts, 0, 5 ) ) )
        );

        // 18. Featured Images check.
        $thumb_ok = ( $pub_count > 0 && empty( $no_thumb ) );
        $checks[] = self::item(
            'Core Web Vitals & UX',
            'Featured Images Present on Articles',
            $thumb_ok,
            0 === $pub_count ? 'No articles published yet.' : ( empty( $no_thumb ) ? 'All published articles have featured images.' : 'Missing featured images on: ' . implode( ', ', array_slice( $no_thumb, 0, 5 ) ) )
        );

        // 19. Heavy Image LCP guard.
        $lcp_ok   = empty( $heavy_imgs );
        $checks[] = self::item(
            'Core Web Vitals & UX',
            'Featured Images Under 150 KB (LCP Guard)',
            $lcp_ok,
            $lcp_ok ? 'All checked featured images are lightweight (< 150 KB).' : 'Compress heavy featured images for 98+ PageSpeed: ' . implode( ', ', array_slice( $heavy_imgs, 0, 5 ) )
        );

        // 20. Comment / Pingback hygiene.
        $ping_ok  = ( 'closed' === get_option( 'default_ping_status' ) );
        $checks[] = self::item( 'AdSense & Compliance', 'Pingback Spam Disabled', $ping_ok, $ping_ok ? 'Default pingbacks are closed.' : 'Disable pingbacks under Settings > Discussion to prevent spam.', admin_url( 'options-discussion.php' ) );

        // 21. Schema & Meta active.
        $schema_ok = ! empty( $seo['enable_schema'] ) || UASK_AdSense_SEO::has_external_seo_plugin();
        $checks[]  = self::item( 'Technical & Crawl', 'Structured Data (JSON-LD Schema)', $schema_ok, $schema_ok ? 'Organization, WebSite, BlogPosting & BreadcrumbList Schema active.' : 'Enable Schema JSON-LD in SEO, Ads & Indexing.' );

        // 22. IndexNow enabled (optional Bing/Yandex ping — Google discovers via XML Sitemap).
        $idx_ok   = (bool) get_option( 'uask_indexnow_enabled', 1 );
        $checks[] = self::item(
            'Technical & Crawl',
            'IndexNow Auto-Submission (Bing/Yandex Optional)',
            true,
            $idx_ok ? 'Enabled — new/updated blog articles auto-notify IndexNow.' : 'Optional Bing/Yandex ping: Off — Google discovers cleanly via XML Sitemap & Search Console.',
            '',
            $idx_ok ? 'pass' : 'advisory'
        );

        // 23. Search Console (DNS/Site Kit/Tag) + GA4 + /llms.txt + Uncropped Images.
        $gsc_set   = '' !== trim( (string) ( $seo['gsc_verification'] ?? '' ) );
        $ga4_set   = '' !== trim( (string) ( $seo['ga4_measurement_id'] ?? '' ) );
        $llms_on   = ! empty( $seo['enable_llms_txt'] );
        $uncrop_on = ! empty( $seo['prevent_featured_crop'] );
        $aio_ok    = ( $llms_on && $uncrop_on );
        $aio_stat  = ! $aio_ok ? 'fix' : ( $gsc_set ? 'pass' : 'advisory' );
        $aio_msg   = 'Search Console tag: ' . ( $gsc_set ? 'Set' : 'Advisory — verify via DNS/Cloudflare/Site Kit or paste tag' )
            . ' | GA4: ' . ( $ga4_set ? esc_html( (string) $seo['ga4_measurement_id'] ) : 'Optional' )
            . ' | /llms.txt: ' . ( $llms_on ? 'Active' : 'Disabled' )
            . ' | Uncropped Featured Images: ' . ( $uncrop_on ? 'Protected on any theme' : 'Off' );
        $checks[] = self::item( 'Technical & Crawl', 'Search Console, AIO /llms.txt & Uncropped Images', $aio_ok, $aio_msg, admin_url( 'admin.php?page=uask-settings' ), $aio_stat );

        // 24. AdSense Supported Language & Roman Urdu Policy Guard.
        $lang_code     = UASK_Languages::current_lang();
        $roman_flagged = array();
        foreach ( $all_pub as $item ) {
            if ( 'post' !== $item->post_type ) {
                continue;
            }
            $plain = strtolower( wp_strip_all_tags( strip_shortcodes( (string) $item->post_content ) ) );
            preg_match_all( '/\b(kya|hai|hain|nahi|karna|kaise|aur|mein|apko|chahye|milega|krna|hoga)\b/i', $plain, $rm );
            if ( ! empty( $rm[0] ) && count( $rm[0] ) >= 4 ) {
                $roman_flagged[] = $item->post_title;
            }
        }
        $lang_ok  = empty( $roman_flagged );
        $lang_msg = $lang_ok
            ? "Configured language ({$lang_code}) is officially supported by Google AdSense and no Roman Urdu patterns were detected."
            : 'WARNING: Possible Roman Urdu detected in: ' . implode( ', ', array_slice( $roman_flagged, 0, 4 ) ) . '. Google AdSense does NOT officially support Roman Urdu — use native Urdu script or English/Spanish/French/Italian/etc.';
        $checks[] = self::item( 'AdSense & Compliance', 'AdSense Supported Language (No Roman Urdu)', $lang_ok, $lang_msg );

        // 25. Official Google CMP & Consent Mode Consistency (auto-heals stale v2.0 cookie_notice flag & detects 3rd-party popup conflicts).
        $raw_d = get_option( 'uask_design_settings', array() );
        if ( is_array( $raw_d ) && ! empty( $raw_d['cookie_notice'] ) ) {
            $raw_d['cookie_notice']  = 0;
            $raw_d['use_google_cmp'] = 1;
            update_option( 'uask_design_settings', $raw_d );
        }
        $active_pl   = (array) get_option( 'active_plugins', array() );
        $cmp_plugins = array();
        foreach ( $active_pl as $apl ) {
            if ( preg_match( '/(?:complianz|cookieyes|cookie-law-info|cookie-notice|borlabs-cookie|cookiebot)/i', (string) $apl ) ) {
                $cmp_plugins[] = $apl;
            }
        }
        $auto_ads_on = ( '' !== $pub && ! empty( $seo['enable_auto_ads'] ) );
        $consent_ok  = empty( $cmp_plugins );
        $consent_msg = $consent_ok
            ? ( $auto_ads_on
                ? 'Official Google AdSense CMP mode active with Auto-Ads (publish GDPR message inside AdSense Privacy & messaging).'
                : 'Official Google AdSense CMP mode active & conflict-free (enable Privacy & messaging inside AdSense when ready — no custom popup rendered).' )
            : 'Third-party cookie popup plugin detected (' . implode( ', ', $cmp_plugins ) . ') — disable duplicate banner if using Official Google AdSense CMP.';
        $checks[] = self::item( 'AdSense & Compliance', 'Official Google CMP & Consent Mode Ready', $consent_ok, $consent_msg, admin_url( 'plugins.php' ) );

        // 26. Pre-Review Link, Mixed-Content, Image Dimension & Orphan Crawl Check.
        $orphan_titles = array();
        if ( count( $pub_posts ) >= 4 ) {
            $linked_map = array();
            foreach ( $pub_posts as $pp_scan ) {
                if ( preg_match_all( '/\bhref\s*=\s*["\']([^"\'#?\s]+)["\']/i', (string) $pp_scan->post_content, $hm ) ) {
                    foreach ( $hm[1] as $href ) {
                        $path = '/' . trim( (string) wp_parse_url( $href, PHP_URL_PATH ), '/' );
                        if ( '/' !== $path ) {
                            $linked_map[ strtolower( $path ) ] = true;
                            $base = strtolower( basename( $path ) );
                            if ( '' !== $base ) {
                                $linked_map[ $base ] = true;
                            }
                        }
                    }
                }
            }
            foreach ( $pub_posts as $pp ) {
                $slug = strtolower( (string) $pp->post_name );
                $path = '/' . trim( (string) wp_parse_url( (string) get_permalink( $pp->ID ), PHP_URL_PATH ), '/' );
                $hits = ( '' !== $slug && isset( $linked_map[ $slug ] ) ) || ( '/' !== $path && isset( $linked_map[ strtolower( $path ) ] ) );
                if ( ! $hits ) {
                    $orphan_titles[] = $pp->post_title;
                }
            }
        }
        $crawl_issues = array();
        if ( ! empty( $dummy_links ) ) {
            $crawl_issues[] = 'Dummy href="#"/empty/example.com link in: ' . implode( ', ', array_slice( $dummy_links, 0, 3 ) );
        }
        if ( ! empty( $mixed_imgs ) ) {
            $crawl_issues[] = 'Mixed http:// image in: ' . implode( ', ', array_slice( $mixed_imgs, 0, 3 ) );
        }
        if ( ! empty( $no_dim_imgs ) ) {
            $crawl_issues[] = 'Image missing width/height in: ' . implode( ', ', array_slice( $no_dim_imgs, 0, 3 ) );
        }
        if ( ! empty( $orphan_titles ) ) {
            $crawl_issues[] = 'Orphan posts with 0 internal backlinks: ' . implode( ', ', array_slice( $orphan_titles, 0, 3 ) );
        }
        $crawl_ok = empty( $dummy_links ) && empty( $mixed_imgs );
        $checks[] = self::item(
            'Technical & Crawl',
            'Pre-Review Link, Mixed-Content & Image Audit',
            $crawl_ok,
            empty( $crawl_issues ) ? 'No dummy links, http:// mixed-content images, missing img dimensions, or orphan posts found.' : implode( ' | ', $crawl_issues )
        );

        // 27. AdSense Bot Accessibility (Mediapartners-Google / TTFB) + Site Kit Shield.
        $bot_probe = self::probe_bot_accessibility();
        $sk_ads    = class_exists( 'UASK_AdSense_SEO' ) && UASK_AdSense_SEO::is_site_kit_handling( 'adsense' );
        $sk_note   = ( class_exists( 'UASK_AdSense_SEO' ) && UASK_AdSense_SEO::has_site_kit_active() )
            ? ( $sk_ads ? ' | Google Site Kit active (AdSense/GA4 snippet placement handed off; duplicate UASK tags guarded).' : ' | Google Site Kit active (Site Kit snippets off — UASK manages tags cleanly).' )
            : '';
        $checks[]  = self::item(
            'Technical & Crawl',
            'AdSense Crawler (Mediapartners-Google) & TTFB Check',
            $bot_probe['ok'],
            $bot_probe['message'] . $sk_note
        );

        if ( class_exists( 'UASK_Precheck_Crawler' ) ) {
            foreach ( UASK_Precheck_Crawler::collect_extended_audit_checks() as $ext_chk ) {
                $checks[] = $ext_chk;
            }
        }

        if ( class_exists( 'UASK_Content_Ops' ) ) {
            $profile   = get_option( 'uask_site_profile', array() );
            $niche_key = (string) ( $profile['niche'] ?? '' );
            if ( '' === $niche_key ) {
                $inferred  = UASK_Content_Ops::infer_niche_from_categories();
                $niche_key = $inferred['niche'];
            }
            $tier = UASK_Content_Ops::evaluate_niche_risk_tier( $niche_key, (string) ( $profile['sub_angle'] ?? '' ) );
            $tier_stat = ( 3 === (int) $tier['tier'] ) ? 'fix' : ( ( 2 === (int) $tier['tier'] ) ? 'advisory' : 'pass' );
            $checks[] = self::item(
                'Content Quality (Manual Articles)',
                'Niche Risk Tier & Topical Focus Advisory',
                ( 3 !== (int) $tier['tier'] ),
                $tier['badge'] . ' — ' . $tier['advice'],
                admin_url( 'admin.php?page=uask-content-ops' ),
                $tier_stat
            );

            $vel = UASK_Content_Ops::detect_velocity_spike();
            $checks[] = self::item(
                'Content Quality (Manual Articles)',
                'Publishing Cadence & Anti-Dump Advisory',
                ! $vel['spike'],
                $vel['message'],
                admin_url( 'admin.php?page=uask-content-ops' ),
                $vel['spike'] ? 'advisory' : 'pass'
            );

            $cliche_posts = 0;
            foreach ( $pub_posts as $pp ) {
                if ( preg_match( '/\b(delve into|in today\'s fast-paced digital world|game-?changer|seamless experience)\b/i', wp_strip_all_tags( (string) $pp->post_content ) ) ) {
                    $cliche_posts++;
                }
            }
            $checks[] = self::item(
                'Content Quality (Manual Articles)',
                'Soft Cliché & Boilerplate Phrase Hint',
                true,
                0 === $cliche_posts ? 'Zero common cliché markers noticed across audited posts.' : "Advisory: {$cliche_posts} post(s) contain repetitive cliché phrases — consider replacing with concrete proof (non-blocking).",
                '',
                0 === $cliche_posts ? 'pass' : 'advisory'
            );
        }

        $passed = 0;
        foreach ( $checks as $c ) {
            if ( $c['passed'] ) {
                $passed++;
            }
        }
        $total = count( $checks );
        $score = $total > 0 ? (int) round( ( $passed / $total ) * 100 ) : 0;

        return array(
            'score'  => $score,
            'passed' => $passed,
            'total'  => $total,
            'checks' => $checks,
        );
    }

    /**
     * Probe homepage accessibility as Mediapartners-Google (reuses cached parity probe when available).
     *
     * @return array{ok:bool,message:string}
     */
    public static function probe_bot_accessibility() {
        if ( class_exists( 'UASK_Precheck_Crawler' ) ) {
            $parity = UASK_Precheck_Crawler::probe_bot_parity_and_supply_chain();
            if ( ! empty( $parity['loopback_blocked'] ) ) {
                return array(
                    'ok'      => true,
                    'message' => 'Host blocked loopback crawler probe — verify homepage HTTP 200 in GSC Live Test.',
                );
            }
            foreach ( (array) ( $parity['bot_failures'] ?? array() ) as $fail ) {
                if ( 0 === strpos( (string) $fail, 'Mediapartners-Google:' ) ) {
                    return array(
                        'ok'      => false,
                        'message' => "Crawler blocked ({$fail}) — allowlist Mediapartners-Google in Cloudflare/WAF!",
                    );
                }
            }
            foreach ( (array) ( $parity['bot_summary'] ?? array() ) as $sum ) {
                if ( 0 === strpos( (string) $sum, 'Mediapartners-Google' ) ) {
                    return array(
                        'ok'      => true,
                        'message' => "Homepage {$sum} TTFB.",
                    );
                }
            }
        }

        $cached = get_transient( 'uask_mp_probe' );
        if ( is_array( $cached ) && isset( $cached['ok'], $cached['message'] ) ) {
            return $cached;
        }

        $url  = home_url( '/' );
        $t0   = microtime( true );
        $resp = wp_remote_get(
            $url,
            array(
                'timeout'    => 2,
                'user-agent' => 'Mediapartners-Google/2.1',
            )
        );
        $ms   = (int) round( ( microtime( true ) - $t0 ) * 1000 );
        if ( is_wp_error( $resp ) ) {
            $res = array(
                'ok'      => true,
                'message' => 'Host blocked loopback crawler probe — verify homepage HTTP 200 in GSC Live Test.',
            );
            set_transient( 'uask_mp_probe', $res, 120 );
            return $res;
        }
        $code = (int) wp_remote_retrieve_response_code( $resp );
        $body = (string) wp_remote_retrieve_body( $resp );
        $cf   = ( 403 === $code || 429 === $code || false !== stripos( $body, 'Just a moment' ) || false !== stripos( $body, 'cf-challenge' ) );
        if ( $cf ) {
            $res = array(
                'ok'      => false,
                'message' => "Crawler blocked (HTTP {$code} / WAF challenge, {$ms}ms) — allowlist Mediapartners-Google in Cloudflare/WAF!",
            );
            set_transient( 'uask_mp_probe', $res, 120 );
            return $res;
        }
        $ok  = ( 200 === $code );
        $res = array(
            'ok'      => $ok,
            'message' => $ok ? "Homepage HTTP 200 OK for Mediapartners-Google ({$ms}ms TTFB)." : "Unexpected HTTP {$code} ({$ms}ms) on homepage.",
        );
        set_transient( 'uask_mp_probe', $res, 120 );
        return $res;
    }

    /**
     * Build check item row.
     */
    private static function item( $group, $title, $passed, $detail, $fix_url = '', $status = '' ) {
        $st = in_array( $status, array( 'pass', 'fix', 'advisory' ), true )
            ? $status
            : ( $passed ? 'pass' : 'fix' );
        return array(
            'group'   => $group,
            'title'   => $title,
            'passed'  => ( 'fix' !== $st ),
            'status'  => $st,
            'detail'  => $detail,
            'fix_url' => $fix_url,
        );
    }

    /**
     * Render AdSense Readiness Audit Dashboard.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $audit   = self::run_audit();
        $score   = $audit['score'];
        $badge_c = $score >= 85 ? 'uask-score-high' : ( $score >= 60 ? 'uask-score-mid' : 'uask-score-low' );
        $grouped = array();
        foreach ( $audit['checks'] as $chk ) {
            $grouped[ $chk['group'] ][] = $chk;
        }
        ?>
        <div class="wrap uask-wrap">
          <h1><?php esc_html_e( 'AdSense & Core Web Vitals Readiness Audit', 'universal-adsense-kit' ); ?></h1>

          <div class="uask-audit-hero">
            <div class="uask-score-ring <?php echo esc_attr( $badge_c ); ?>">
              <strong><?php echo esc_html( $score . '%' ); ?></strong>
              <span><?php echo esc_html( "{$audit['passed']}/{$audit['total']} Passed" ); ?></span>
            </div>
            <div>
              <h2 style="margin:0 0 6px;">
                <?php
                if ( $score >= 90 ) {
                    esc_html_e( 'Technical & Policy Foundation Ready — Check Indexing on Google Before Applying', 'universal-adsense-kit' );
                } elseif ( $score >= 70 ) {
                    esc_html_e( 'Setup Complete — Publish Your Manual Articles & Fix Remaining Alerts Below', 'universal-adsense-kit' );
                } else {
                    esc_html_e( 'Action Required Before Submitting to Google AdSense', 'universal-adsense-kit' );
                }
                ?>
              </h2>
              <p style="margin:0;color:#475569;">
                <?php esc_html_e( 'Remember: Before clicking "Request Review" in AdSense, make sure your manual articles are indexed in Google Search Console (check site:yourdomain.com) and that every visible menu category contains 4-5+ thorough original guides.', 'universal-adsense-kit' ); ?>
              </p>
              <p style="margin:10px 0 0;">
                <a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'Write New Article', 'universal-adsense-kit' ); ?></a>
                <?php if ( class_exists( 'UASK_Setup_Wizard' ) ) : ?>
                  <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=universal-adsense-kit' ) ); ?>"><?php esc_html_e( 'Re-open Setup Wizard', 'universal-adsense-kit' ); ?></a>
                <?php endif; ?>
                <a class="button" href="https://pagespeed.web.dev/analysis?url=<?php echo rawurlencode( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Test Live PageSpeed Insights', 'universal-adsense-kit' ); ?></a>
              </p>
            </div>
          </div>

          <?php
          if ( class_exists( 'UASK_Content_Ops' ) ) {
              UASK_Content_Ops::render_forensic_summary_card( $audit );
          }
          ?>

          <?php foreach ( $grouped as $group_name => $items ) : ?>
            <div class="uask-card" style="margin-top:18px;">
              <h2><?php echo esc_html( $group_name ); ?></h2>
              <table class="widefat striped">
                <thead>
                  <tr>
                    <th style="width:90px;">Status</th>
                    <th style="width:280px;">Check</th>
                    <th>Details &amp; Recommendation</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ( $items as $chk ) : ?>
                    <?php
                    $st = (string) ( $chk['status'] ?? ( $chk['passed'] ? 'pass' : 'fix' ) );
                    $pill_cls = ( 'pass' === $st ) ? 'uask-pill-ok' : ( ( 'advisory' === $st ) ? 'uask-pill-warn' : 'uask-pill-bad' );
                    $pill_lbl = ( 'pass' === $st ) ? 'PASS' : ( ( 'advisory' === $st ) ? 'ADVISORY' : 'FIX' );
                    ?>
                    <tr>
                      <td>
                        <span class="uask-pill <?php echo esc_attr( $pill_cls ); ?>">
                          <?php echo esc_html( $pill_lbl ); ?>
                        </span>
                      </td>
                      <td><strong><?php echo esc_html( $chk['title'] ); ?></strong></td>
                      <td>
                        <?php echo esc_html( $chk['detail'] ); ?>
                        <?php if ( 'pass' !== $st && ! empty( $chk['fix_url'] ) ) : ?>
                          <a href="<?php echo esc_url( $chk['fix_url'] ); ?>" style="margin-left:8px;"><?php echo ( 'fix' === $st ) ? 'Fix now' : 'Review'; ?> &rarr;</a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endforeach; ?>

          <?php
          if ( class_exists( 'UASK_Precheck_Crawler' ) ) {
              UASK_Precheck_Crawler::render_audit_tools_panel();
          }
          if ( class_exists( 'UASK_Cleanup' ) ) {
              UASK_Cleanup::render_cleanup_card();
          }
          ?>
        </div>
        <?php
    }
}
