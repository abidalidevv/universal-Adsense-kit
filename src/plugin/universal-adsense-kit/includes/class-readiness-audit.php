<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Runs automated AdSense, Navigation, Content Depth, Link/Media Hygiene, Bot Parity, SEO & Core Web Vitals checks.
 */
class UASK_Readiness_Audit {

    /**
     * Hook admin actions if needed.
     */
    public static function init() {
        add_action( 'admin_post_uask_audit_confirm', array( 'UASK_Audit_Evidence', 'confirm' ) );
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
        $is_ssl   = 'https' === wp_parse_url( (string) get_option( 'home', home_url() ), PHP_URL_SCHEME );
        $checks[] = self::item( 'Technical & Crawl', 'HTTPS address configured', $is_ssl, $is_ssl ? 'The public address uses HTTPS. Verify the certificate in a browser.' : 'Enable SSL and update WordPress Address/Site Address to https://.' );

        // 2. Canonical host consistency.
        $h_host   = wp_parse_url( home_url(), PHP_URL_HOST );
        $s_host   = wp_parse_url( site_url(), PHP_URL_HOST );
        $host_ok  = ( $h_host && $h_host === $s_host );
        $checks[] = self::item( 'Technical & Crawl', 'WordPress and site host settings', $host_ok, $host_ok ? "Both WordPress & Site URLs match ({$h_host})." : 'Home URL and Site URL hosts do not match; align them under Settings > General.' );

        // 3. Search Engine Visibility.
        $public   = (bool) get_option( 'blog_public' );
        $checks[] = self::item( 'Technical & Crawl', 'Search Engine Indexing Allowed', $public, $public ? 'Search engines are allowed to index this site.' : 'CRITICAL: "Discourage search engines" is checked under Settings > Reading!', admin_url( 'options-reading.php' ) );

        // 4. Clean Permalinks.
        $perma    = (string) get_option( 'permalink_structure', '' );
        $perma_ok = ( '' !== $perma && false === strpos( $perma, '?p=' ) );
        $checks[] = self::item( 'Technical & Crawl', 'Clean Permalink Structure', $perma_ok, $perma_ok ? "Using {$perma}." : 'Plain ?p=123 URLs hurt SEO. Set Post name (/%postname%/) in Permalinks.', admin_url( 'options-permalink.php' ) );

        // Public verification belongs to the resumable worker, never to a dashboard page load.
        $scan = UASK_Audit_Evidence::current();
        $total = (int) wp_count_posts( 'post' )->publish + (int) wp_count_posts( 'page' )->publish;
        $coverage = UASK_Audit_Evidence::coverage( $scan, $total );
        $checks = array_merge( $checks, UASK_Audit_Evidence::checks( $scan, $coverage ) );

        // 7. Theme & CWV (supports explicit PRO-08 user-selected active themes cleanly).
        // Stage 1 removes the installer, including its theme status helper.
        $theme_ok = 'advantage-press' === get_template() || 'advantage-press' === get_stylesheet();
        $skip_ap  = ! empty( $seo['skip_theme_install'] );
        $t_pass   = $theme_ok || $skip_ap;
        $t_msg    = $theme_ok
            ? 'Active with deferred theme JS and reserved media space. Test a live page to measure layout shifts.'
            : ( $skip_ap ? 'Custom active theme retained (external theme compatibility mode active for Schema, SEO & Policy Guards).' : 'Activate AdVantage Press (or keep compatible active theme via Wizard Step 1) for built-in CWV optimization.' );
        $checks[] = self::item( 'Core Web Vitals & UX', 'AdVantage Press Lightweight Theme Active', $t_pass, $t_msg, admin_url( class_exists( 'UASK_Setup_Wizard' ) ? 'admin.php?page=universal-adsense-kit' : 'themes.php' ) );

        // 8. WP Bloat trimmed.
        $bloat_ok = ! empty( $seo['trim_wp_bloat'] );
        $checks[] = self::item( 'Core Web Vitals & UX', 'WordPress Head Bloat Trimmed', $bloat_ok, $bloat_ok ? 'Emoji scripts, RSD, WLW, and shortlinks removed.' : 'Enable head bloat trimming in SEO, Ads & Indexing.', admin_url( 'admin.php?page=uask-settings' ) );

        // 9. Logo & Favicon.
        $logo_ok  = has_custom_logo() || '' !== (string) get_option( 'uask_generated_logo_svg', '' );
        $icon_ok  = has_site_icon() || '' !== (string) get_option( 'uask_generated_logo_svg', '' );
        $checks[] = self::item( 'Trust & E-E-A-T', 'Brand Logo Configured', $logo_ok, $logo_ok ? 'Brand SVG/custom logo is active.' : 'Generate or upload a site logo in Setup Wizard.', admin_url( class_exists( 'UASK_Setup_Wizard' ) ? 'admin.php?page=universal-adsense-kit' : 'themes.php' ) );
        $checks[] = self::item( 'Trust & E-E-A-T', 'Site Icon (Favicon) Configured', $icon_ok, $icon_ok ? 'Favicon / SVG icon is active.' : 'Set a Site Icon so browser tabs & Google Search show your brand.', admin_url( class_exists( 'UASK_Setup_Wizard' ) ? 'admin.php?page=universal-adsense-kit' : 'themes.php' ) );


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
        $all_pub = $scan['items'] ?? array();
        $thin_posts  = array();
        $no_thumb    = array();
        $heavy_imgs  = array();
        $dummy_links = array();
        $mixed_imgs  = array();
        $no_dim_imgs = array();
        $pub_posts     = array();
        $roman_flagged = array();
        $protected = $empty_bodies = $duplicates = array();
        $cliche_posts = 0;
        $orphan_titles = array();
        $missing_bytes = 0;
        $issues = array();
        foreach ( $all_pub as $id => $item ) {
            if ( $item['protected'] ) {
                $protected[] = '#' . $id;
                continue;
            }
            $title = '#' . $id . ' ' . $item['title'];
            if ( $item['demo'] || $item['markers'] ) {
                $junk_found[] = $title . ' · demo or [VERIFY]/[ADD YOUR OWN] markers';
            }
            if ( $item['dummy'] ) { $dummy_links[] = $title; }
            if ( $item['mixed'] ) { $mixed_imgs[] = $title; }
            if ( $item['dimensions'] ) { $no_dim_imgs[] = $title; }
            if ( 'post' === $item['type'] ) {
                $pub_posts[] = $id;
                $cliche_posts += (int) $item['cliche'];
                if ( $item['empty'] ) { $empty_bodies[] = $title; }
                if ( $item['duplicate'] ) { $duplicates[] = $title . ' / #' . $item['duplicate']; }
                if ( $item['roman'] ) { $roman_flagged[] = $title; }
                if ( $item['words'] < 400 ) { $thin_posts[] = $title . ' (' . $item['words'] . 'w)'; }
                if ( ! $item['thumbnail'] ) {
                    $no_thumb[] = $title;
                } elseif ( null === $item['kb'] ) {
                    ++$missing_bytes;
                } elseif ( $item['kb'] > 150 ) {
                    $heavy_imgs[] = $title;
                }
                $key = UASK_Audit_Probes::key( $item['url'] );
                if ( ! isset( $scan['links'][ $key ] ) && ! isset( $scan['rendered'][ $key ] ) ) {
                    $orphan_titles[] = $title;
                    $item['warnings'][] = 'No inbound article link observed. Check contextual links.';
                }
            }
            if ( $item['warnings'] ) {
                $issues[] = array( 'id' => $id, 'url' => $item['url'], 'warnings' => $item['warnings'] );
            }
        }
        $junk_ok  = empty( $junk_found );
        $checks[] = self::item( 'Content Quality (Manual Articles)', 'Zero Default Junk / Placeholder Text', $junk_ok, $junk_ok ? 'No Hello World, Sample Page, Lorem Ipsum, or [VERIFY]/[ADD YOUR OWN] placeholders detected.' : implode( '; ', array_slice( $junk_found, 0, 5 ) ) );

        $edit_posts = admin_url( 'edit.php' );
        $front_id   = (int) get_option( 'page_on_front' );
        $static     = 'page' === get_option( 'show_on_front' );
        $front_ok   = $static ? ( $front_id && self::is_public_page( get_post( $front_id ) ) ) : (bool) get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'fields' => 'ids', 'numberposts' => 1 ) );
        $checks[]   = self::item( 'Navigation & Structure', 'Public homepage source', $front_ok, $front_ok ? 'Public content is assigned. Open the homepage signed out.' : 'Choose a public front page or publish a public post for the feed.', admin_url( 'options-reading.php' ) );
        foreach ( array(
            'Password-protected pages or posts' => $protected,
            'Articles without visible body text' => $empty_bodies,
            'Matching article bodies' => $duplicates,
        ) as $label => $matches ) {
            $checks[] = self::item( 'Content Quality (Manual Articles)', $label, ! $matches, $matches ? 'Review ' . implode( ', ', array_slice( $matches, 0, 5 ) ) : 'No matches in this inventory.', $edit_posts, $matches ? 'advisory' : 'pass' );
        }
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
                ? 'Empty categories (' . implode( ', ', $empty_cats ) . ') are ' . ( $hide_on ? 'configured to hide. Check the public menus.' : 'potentially visible. Check links or populate them.' ) . $nav_warn
                : "Consider adding {$cat_min}+ posts in: " . implode( ', ', $weak_cats ) . $nav_warn );
        $checks[] = self::item( 'Navigation & Structure', 'Category depth and navigation settings', $cat_ok, $cat_msg );

        $pub_count = count( $pub_posts );
        $depth_ok    = ( $pub_count >= 15 );
        $checks[]    = self::item(
            'Content Quality (Manual Articles)',
            'Published Articles Depth (15 as a planning guideline)',
            true,
            $depth_ok ? "{$pub_count} published articles." : "Currently {$pub_count} reviewed articles. The kit suggests 15 for planning. Google does not specify this threshold in its public eligibility guide.",
            admin_url( 'post-new.php' ),
            $depth_ok ? 'pass' : 'advisory',
            'strategy_planning_15',
            'owner_strategy'
        );

        // 17. Thin Articles check.
        $thin_ok  = ( $pub_count > 0 && empty( $thin_posts ) );
        $checks[] = self::item(
            'Content Quality (Manual Articles)',
            'Article depth review (400-word heuristic)',
            $thin_ok,
            0 === $pub_count ? 'No articles published yet.' : ( empty( $thin_posts ) ? 'Review whether each article solves its intended task.' : 'Check completeness in ' . implode( ', ', array_slice( $thin_posts, 0, 5 ) ) ),
            $edit_posts,
            $thin_ok ? 'pass' : ( $pub_count ? 'advisory' : 'fix' )
        );

        // 18. Featured Images check.
        $thumb_ok = ( $pub_count > 0 && empty( $no_thumb ) );
        $checks[] = self::item(
            'Core Web Vitals & UX',
            'Featured Images Present on Articles',
            $thumb_ok,
            0 === $pub_count ? 'No articles published yet.' : ( empty( $no_thumb ) ? 'All inspected articles have featured images.' : 'Missing featured images on: ' . implode( ', ', array_slice( $no_thumb, 0, 5 ) ) )
        );

        // 19. Heavy Image LCP guard.
        $lcp_ok = ( $pub_count > 0 && empty( $heavy_imgs ) && 0 === $missing_bytes );
        $checks[] = self::item(
            'Core Web Vitals & UX',
            'Featured Images Under 150 KB (LCP Guard)',
            $lcp_ok,
            0 === $pub_count
                ? 'No published posts yet — publish articles with compressed featured images to measure.'
                : ( $lcp_ok ? 'Measured thumbnails at or below 150 KB.' : $missing_bytes . ' unavailable for measurement. Review size on ' . implode( ', ', array_slice( $heavy_imgs, 0, 5 ) ) ),
            '',
            0 === $pub_count ? 'advisory' : ( $lcp_ok ? 'pass' : 'fix' )
        );

        // 20. Comment / Pingback hygiene.
        $ping_ok  = ( 'closed' === get_option( 'default_ping_status' ) );
        $checks[] = self::item( 'AdSense & Compliance', 'Pingback Spam Disabled', $ping_ok, $ping_ok ? 'Default pingbacks are closed.' : 'Disable pingbacks under Settings > Discussion to prevent spam.', admin_url( 'options-discussion.php' ) );

        // 21. Schema & Meta active.
        $schema_ok = ! empty( $seo['enable_schema'] ) || UASK_AdSense_SEO::has_external_seo_plugin();
        $checks[]  = self::item( 'Technical & Crawl', 'Structured Data (JSON-LD Schema)', $schema_ok, $schema_ok ? 'A schema provider is configured. Validate the rendered JSON-LD.' : 'Enable Schema JSON-LD in SEO, Ads & Indexing.' );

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
        $aio_stat  = $aio_ok && $gsc_set ? 'pass' : 'advisory';
        $aio_msg   = 'Search Console tag: ' . ( $gsc_set ? 'Set' : 'Advisory — verify via DNS/Cloudflare/Site Kit or paste tag' )
            . ' | GA4: ' . ( $ga4_set ? (string) $seo['ga4_measurement_id'] : 'Optional' )
            . ' | /llms.txt: ' . ( $llms_on ? 'Active' : 'Disabled' )
            . ' | Uncropped Featured Images: ' . ( $uncrop_on ? 'Protected on any theme' : 'Off' );
        $checks[] = self::item( 'Technical & Crawl', 'Search Console, AIO /llms.txt & Uncropped Images', $aio_ok, $aio_msg, admin_url( 'admin.php?page=uask-settings' ), $aio_stat );

        // 24. AdSense Supported Language & Roman Urdu Policy Guard (reuses single-pass $roman_flagged scan).
        $lang_code = UASK_Languages::current_lang();
        $lang_ok   = empty( $roman_flagged );
        $lang_msg = $lang_ok
            ? "Configured language ({$lang_code}). Confirm that each page uses a supported primary language."
            : 'Possible transliterated text in ' . implode( ', ', array_slice( $roman_flagged, 0, 4 ) ) . '. Check the primary language manually.';
        $checks[] = self::item( 'AdSense & Compliance', 'Primary language review', $lang_ok, $lang_msg, 'https://support.google.com/adsense/answer/9727', $lang_ok ? 'pass' : 'advisory' );

        // 25. Official Google CMP & Consent Mode Consistency (auto-heals stale v2.0 cookie_notice flag & detects 3rd-party popup conflicts).
        $active_pl   = (array) get_option( 'active_plugins', array() );
        $cmp_plugins = array();
        foreach ( $active_pl as $apl ) {
            if ( preg_match( '/(?:complianz|cookieyes|cookie-law-info|cookie-notice|borlabs-cookie|cookiebot)/i', (string) $apl ) ) {
                $cmp_plugins[] = $apl;
            }
        }
        $consent_ok = empty( $cmp_plugins );
        $consent_msg = $consent_ok ? 'Kit configured for Google CMP. No second banner detected in the plugin list. Verify publication separately.'
            : 'Check for duplicate consent banners. Review the active consent plugins.';
        $checks[] = self::item( 'AdSense & Compliance', 'Google CMP mode and local banner conflicts', $consent_ok, $consent_msg, admin_url( 'plugins.php' ) );

        // 26. Pre-Review Link, Mixed-Content, Image Dimension & Orphan Crawl Check.
        $crawl_issues = array();
        if ( ! empty( $dummy_links ) ) {
            $crawl_issues[] = 'Dummy href="#"/empty/example.com link in: ' . implode( ', ', array_slice( $dummy_links, 0, 3 ) );
        }
        if ( ! empty( $mixed_imgs ) ) {
            $crawl_issues[] = 'Mixed HTTP resource in: ' . implode( ', ', array_slice( $mixed_imgs, 0, 3 ) );
        }
        if ( ! empty( $no_dim_imgs ) ) {
            $crawl_issues[] = 'Image missing width/height in: ' . implode( ', ', array_slice( $no_dim_imgs, 0, 3 ) );
        }
        if ( ! empty( $orphan_titles ) ) {
            $crawl_issues[] = 'Orphan posts with 0 internal backlinks: ' . implode( ', ', array_slice( $orphan_titles, 0, 3 ) );
        }
        $crawl_ok = ! $crawl_issues;
        $checks[] = self::item(
            'Technical & Crawl',
            'Pre-Review Link, Mixed-Content & Image Audit',
            $crawl_ok,
            empty( $crawl_issues ) ? 'No dummy links, mixed HTTP resources, missing img dimensions, or orphan posts found.' : implode( ' | ', $crawl_issues )
        );

        // 27. AdSense Bot Accessibility (Mediapartners-Google / request time) + Site Kit Shield.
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

            $checks[] = self::item(
                'Content Quality (Manual Articles)',
                'Soft Cliché & Boilerplate Phrase Hint',
                true,
                0 === $cliche_posts ? 'Zero common cliché markers noticed across audited posts.' : "Advisory: {$cliche_posts} post(s) contain repetitive cliché phrases — consider replacing with concrete proof (non-blocking).",
                '',
                0 === $cliche_posts ? 'pass' : 'advisory'
            );
        }

        if ( class_exists( 'UASK_Trust_Pages' ) ) {
            $drift         = UASK_Trust_Pages::drift_status();
            $site_prof_opt = (array) get_option( 'uask_site_profile', array() );
            $missing       = UASK_Trust_Pages::missing_items( null, (string) ( $site_prof_opt['niche'] ?? '' ) );
            if ( ! empty( $drift['stale'] ) ) {
                $checks[] = self::item(
                    'Trust & Legal Disclosures',
                    'Disclosure Drift vs Active Services',
                    false,
                    implode( ' ', $drift['reasons'] ),
                    admin_url( 'admin.php?page=uask-settings' ),
                    'advisory'
                );
            } else {
                $checks[] = self::item(
                    'Trust & Legal Disclosures',
                    'Trust Facts & Disclosure Review',
                    empty( $missing ),
                    empty( $missing ) ? 'No disclosure drift detected against configured analytics/ads/contact flags.' : 'Review items pending: ' . implode( ' · ', array_slice( $missing, 0, 3 ) ),
                    '',
                    empty( $missing ) ? 'pass' : 'advisory'
                );
            }
        }

        // Stable ID & explicit canonical report_bucket on every row (no fragile title matching).
        $incomplete = $coverage['processed'] !== $coverage['total'] || ! $coverage['processed'];
        foreach ( $checks as &$chk ) {
            $chk['status'] = $chk['status'] ?? ( $chk['passed'] ? 'pass' : 'fix' );
            if ( empty( $chk['check_id'] ) ) {
                $chk['check_id'] = self::stable_check_id( (string) $chk['group'], (string) $chk['title'] );
            }
            if ( empty( $chk['report_bucket'] ) ) {
                $chk['report_bucket'] = self::default_report_bucket( (string) $chk['group'], (string) $chk['title'], (string) $chk['check_id'] );
            }
            if ( $incomplete && ( 'Content Quality (Manual Articles)' === $chk['group'] ||
                in_array( $chk['check_id'], array( 'tech_featured_images', 'tech_lcp_images', 'policy_language_review', 'tech_prereview_links' ), true ) ) &&
                ! preg_match( '/^strategy_|advisory/i', $chk['check_id'] ) && 'content_contribution_p3' !== $chk['check_id'] && empty( $chk['bucket'] ) ) {
                if ( 'pass' === $chk['status'] || ! $coverage['processed'] ) {
                    $chk['status'] = $coverage['stale'] ? 'stale' : 'unknown';
                    $chk['detail'] = 'Run or resume DeepScan to inspect the full local inventory.';
                }
            }
            $chk['passed'] = 'pass' === $chk['status'];
            $critical = in_array( $chk['check_id'], array( 'tech_indexing', 'tech_homepage_source', 'content_zero_junk', 'content_empty_body', 'tech_https', 'content_duplicates' ), true )
                || preg_match( '/Indexing Allowed|homepage source|Placeholder Text|without visible body|HTTPS address configured|Matching article bodies/i', $chk['title'] );
            $chk['severity'] = $chk['severity'] ?? ( $critical ? 'critical' : ( 'advisory' === $chk['status'] ? 'advisory' : 'review' ) );
            $chk['reference'] = $chk['reference'] ?? '';
            $chk['threshold'] = in_array( $chk['check_id'], array( 'strategy_planning_15', 'content_depth_400', 'tech_lcp_images' ), true ) ? 'Kit guideline only' : '';
            $chk['id'] = $chk['check_id'];
        }
        unset( $chk );

        // Live Owner Strategy (30 eligible published posts x 1,400 substantive words) across DB inventory.
        $inv_data       = self::collect_live_post_inventory();
        $owner_strategy = class_exists( 'UASK_Readiness_Report' )
            ? UASK_Readiness_Report::evaluate_owner_strategy( $inv_data['items'], UASK_Readiness_Report::get_strategy_exceptions() )
            : array( 'eligible_posts' => 0, 'short_posts' => 0, 'documented_short' => 0, 'target_posts' => 30, 'target_words' => 1400, 'meets_min_posts' => false, 'needs_short_review' => false, 'meets_strategy' => false, 'short_items' => array(), 'documented_items' => array() );
        $strat_status   = ! $owner_strategy['meets_min_posts'] ? 'fix' : ( $owner_strategy['short_posts'] > 0 ? 'unknown' : 'pass' );
        $strat_detail   = sprintf(
            '%d/%d eligible published articles reach >= %d words (%d undocumented short, %d documented exception(s)). Pages, drafts & password-protected posts excluded.',
            (int) $owner_strategy['eligible_posts'],
            (int) $owner_strategy['target_posts'],
            (int) $owner_strategy['target_words'],
            (int) $owner_strategy['short_posts'],
            (int) $owner_strategy['documented_short']
        );
        $checks[] = array(
            'id'            => 'strategy_owner_30_1400',
            'check_id'      => 'strategy_owner_30_1400',
            'report_bucket' => 'owner_strategy',
            'group'         => 'Owner Editorial Strategy',
            'title'         => 'Owner Strategy: 30+ Eligible Articles (>= 1,400 Words)',
            'status'        => $strat_status,
            'passed'        => 'pass' === $strat_status,
            'severity'      => 'review',
            'threshold'     => 'Owner target',
            'reference'     => '',
            'detail'        => $strat_detail,
            'fix_url'       => admin_url( 'edit.php?post_type=post' ),
        );

        // Live P3 Original Contribution Checker summary aggregated incrementally during bounded inventory pagination.
        $p3_summary = $inv_data['p3_summary'];
        $p3_status  = $p3_summary['critical'] > 0 || $p3_summary['weak'] > 0
            ? 'fix'
            : ( ( $p3_summary['total'] === 0 || ! $p3_summary['is_complete'] ) ? 'unknown' : 'pass' );
        $p3_sev     = $p3_summary['critical'] > 0 ? 'critical' : 'review';
        $p3_detail  = 0 === $p3_summary['total']
            ? 'No eligible published articles to verify with the Original Contribution Checker yet.'
            : sprintf(
                '%d/%d reviewed cleanly · %d unchecked · %d stale · %d critical · %d weak · %d pending.',
                $p3_summary['reviewed'],
                $p3_summary['total'],
                $p3_summary['unchecked'],
                $p3_summary['stale'],
                $p3_summary['critical'],
                $p3_summary['weak'],
                $p3_summary['pending']
            );
        $checks[] = array(
            'id'            => 'content_contribution_p3',
            'check_id'      => 'content_contribution_p3',
            'report_bucket' => 'content_contribution',
            'group'         => 'Content Quality (Manual Articles)',
            'title'         => 'Original Contribution Checker (All Eligible Articles)',
            'status'        => $p3_status,
            'passed'        => 'pass' === $p3_status,
            'severity'      => $p3_sev,
            'threshold'     => 'Required editorial evidence',
            'reference'     => '',
            'detail'        => $p3_detail,
            'fix_url'       => admin_url( 'edit.php?post_type=post' ),
        );

        $plan = (int) $owner_strategy['eligible_posts'];
        $res = UASK_Audit_Evidence::grade( $checks ) + array(
            'checks'               => $checks,
            'coverage'             => $coverage,
            'issues'               => $issues,
            'observations'         => $scan['results'] ?? array(),
            'checked_at'           => $scan['updated_at'] ?? 0,
            'articles'             => max( $pub_count, count( $inv_data['posts'] ) ),
            'owner_target'         => $plan,
            'owner_strategy'       => $owner_strategy,
            'contribution_summary' => $p3_summary,
            'inventory_truncated'  => ! empty( $inv_data['truncated'] ),
            'inventory_total'      => (int) ( $inv_data['total_found'] ?? count( $inv_data['items'] ) ),
            'published'            => (int) wp_count_posts( 'post' )->publish,
            'job'                  => $scan['job'] ?? '',
        );
        if ( class_exists( 'UASK_Readiness_Report' ) ) {
            $res['readiness_v3'] = UASK_Readiness_Report::build_summary( $res );
            $res['score_capped'] = $res['readiness_v3']['score_capped'];
            $res['decision']     = $res['readiness_v3']['decision'];
        }
        return $res;
    }

    /**
     * Collect live published posts via bounded pagination (replaces the old 500-post cutoff).
     * Processes 100 posts/page up to 5,000 published posts, explicitly reporting truncation if exceeded.
     *
     * @return array{posts:array,items:array,total_found:int,truncated:bool}
     */
    private static function collect_live_post_inventory() {
        $items       = array();
        $p3_agg      = array( 'total' => 0, 'reviewed' => 0, 'unchecked' => 0, 'stale' => 0, 'critical' => 0, 'weak' => 0, 'pending' => 0, 'incomplete' => 0, 'is_complete' => false, 'flagged' => array() );
        $paged       = 1;
        $per_page    = 100;
        $max_pages   = 50; // 5,000 posts bounded safety ceiling
        $total_found = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
        $truncated   = false;
        do {
            $posts = get_posts( array(
                'post_type'              => 'post',
                'post_status'            => 'publish',
                'posts_per_page'         => $per_page,
                'paged'                  => $paged,
                'orderby'                => 'ID',
                'order'                  => 'ASC',
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
            ) );
            $batch_eligible = array();
            foreach ( (array) $posts as $p ) {
                if ( ! $p || 'post' !== $p->post_type || 'publish' !== $p->post_status ) {
                    continue;
                }
                $prot  = '' !== (string) $p->post_password;
                $plain = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $p->post_content ) ), ENT_QUOTES, 'UTF-8' );
                $words = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $plain );
                $items[] = array(
                    'id'        => (int) $p->ID,
                    'title'     => (string) $p->post_title,
                    'type'      => 'post',
                    'status'    => 'publish',
                    'protected' => $prot,
                    'words'     => $words,
                );
                if ( ! $prot ) {
                    $batch_eligible[] = $p;
                }
            }
            if ( ! empty( $batch_eligible ) ) {
                $bp = self::evaluate_p3_contributions( $batch_eligible );
                foreach ( array( 'total', 'reviewed', 'unchecked', 'stale', 'critical', 'weak', 'pending', 'incomplete' ) as $ck ) {
                    $p3_agg[ $ck ] += (int) ( $bp[ $ck ] ?? 0 );
                }
                if ( count( $p3_agg['flagged'] ) < 50 && ! empty( $bp['flagged'] ) ) {
                    $p3_agg['flagged'] = array_slice( array_merge( $p3_agg['flagged'], $bp['flagged'] ), 0, 50 );
                }
            }
            $fetched = count( (array) $posts );
            if ( function_exists( 'clean_post_cache' ) ) {
                foreach ( (array) $posts as $cp ) {
                    if ( isset( $cp->ID ) ) {
                        clean_post_cache( (int) $cp->ID );
                    }
                }
            }
            unset( $posts, $batch_eligible );
            ++$paged;
            if ( $paged > $max_pages && $fetched === $per_page ) {
                $truncated = true;
                break;
            }
        } while ( $fetched === $per_page );
        $p3_agg['is_complete'] = ( $p3_agg['total'] > 0 && 0 === $p3_agg['incomplete'] );
        if ( $total_found > count( $items ) ) {
            $truncated = true;
        }
        return array(
            'posts'       => array(),
            'items'       => $items,
            'p3_summary'  => $p3_agg,
            'total_found' => max( $total_found, count( $items ) ),
            'truncated'   => $truncated,
        );
    }

    /**
     * Aggregate P3 Original Contribution Checker state across all eligible published posts.
     *
     * @param array $posts Eligible non-protected published WP_Post objects.
     * @return array
     */
    public static function evaluate_p3_contributions( $posts ) {
        $counts = array(
            'total'     => 0,
            'reviewed'  => 0,
            'unchecked' => 0,
            'stale'     => 0,
            'critical'  => 0,
            'weak'      => 0,
            'pending'   => 0,
        );
        $flagged = array();
        $has_p3  = class_exists( 'UASK_Contribution' );
        foreach ( (array) $posts as $p ) {
            if ( ! $p || 'post' !== $p->post_type || 'publish' !== $p->post_status || '' !== (string) $p->post_password ) {
                continue;
            }
            ++$counts['total'];
            $id    = (int) $p->ID;
            $rec   = get_post_meta( $id, '_uask_contribution', true );
            $state = (string) get_post_meta( $id, '_uask_contribution_state', true );
            $edit  = (string) get_edit_post_link( $id, 'raw' );
            $label = '' !== trim( (string) $p->post_title ) ? (string) $p->post_title : ( '#' . $id );
            if ( ! is_array( $rec ) || empty( $rec['grade'] ) ) {
                ++$counts['unchecked'];
                $flagged[] = array( 'id' => $id, 'title' => $label, 'state' => 'unchecked', 'edit_url' => $edit );
                continue;
            }
            $is_stale = ( 'stale' === $state );
            if ( $has_p3 ) {
                if ( UASK_Contribution::VERSION !== (string) ( $rec['rules'] ?? '' ) || UASK_Contribution::revision( $p ) !== (string) ( $rec['revision'] ?? '' ) ) {
                    $is_stale = true;
                }
            }
            if ( $is_stale ) {
                ++$counts['stale'];
                $flagged[] = array( 'id' => $id, 'title' => $label, 'state' => 'stale', 'edit_url' => $edit );
                continue;
            }
            $grade = (array) $rec['grade'];
            if ( ! empty( $grade['critical'] ) ) {
                ++$counts['critical'];
                $flagged[] = array( 'id' => $id, 'title' => $label, 'state' => 'critical', 'edit_url' => $edit );
            } elseif ( 'weak' === $state || ! empty( $grade['counts']['improve'] ) ) {
                ++$counts['weak'];
                $flagged[] = array( 'id' => $id, 'title' => $label, 'state' => 'weak', 'edit_url' => $edit );
            } elseif ( 'reviewed' === $state && empty( $grade['counts']['pending'] ) ) {
                ++$counts['reviewed'];
            } else {
                ++$counts['pending'];
                $flagged[] = array( 'id' => $id, 'title' => $label, 'state' => 'pending', 'edit_url' => $edit );
            }
        }
        $incomplete = $counts['unchecked'] + $counts['stale'] + $counts['critical'] + $counts['weak'] + $counts['pending'];
        return $counts + array(
            'incomplete'  => $incomplete,
            'is_complete' => ( $counts['total'] > 0 && 0 === $incomplete ),
            'flagged'     => array_slice( $flagged, 0, 50 ),
        );
    }

    /** Map legacy group+title pairs to stable check_ids. */
    private static function stable_check_id( $group, $title ) {
        $map = array(
            'HTTPS address configured'                             => 'tech_https',
            'WordPress and site host settings'                     => 'tech_host',
            'Search Engine Indexing Allowed'                       => 'tech_indexing',
            'Clean Permalink Structure'                            => 'tech_permalinks',
            'AdVantage Press Lightweight Theme Active'             => 'tech_theme_cwv',
            'WordPress Head Bloat Trimmed'                         => 'tech_head_bloat',
            'Brand Logo Configured'                                => 'policy_logo',
            'Site Icon (Favicon) Configured'                       => 'policy_favicon',
            'Zero Default Junk / Placeholder Text'                 => 'content_zero_junk',
            'Public homepage source'                               => 'tech_homepage_source',
            'Password-protected pages or posts'                    => 'content_protected',
            'Articles without visible body text'                   => 'content_empty_body',
            'Matching article bodies'                              => 'content_duplicates',
            'Primary & Footer Menus Assigned'                      => 'tech_menus',
            'Category depth and navigation settings'               => 'tech_cat_depth',
            'Published Articles Depth (15 as a planning guideline)' => 'strategy_planning_15',
            'Article depth review (400-word heuristic)'            => 'content_depth_400',
            'Featured Images Present on Articles'                  => 'tech_featured_images',
            'Featured Images Under 150 KB (LCP Guard)'             => 'tech_lcp_images',
            'Pingback Spam Disabled'                               => 'policy_pingbacks',
            'Structured Data (JSON-LD Schema)'                     => 'tech_schema',
            'IndexNow Auto-Submission (Bing/Yandex Optional)'      => 'tech_indexnow',
            'Search Console, AIO /llms.txt & Uncropped Images'     => 'tech_gsc_aio_llms',
            'Primary language review'                              => 'policy_language_review',
            'Google CMP mode and local banner conflicts'           => 'policy_cmp_conflicts',
            'Pre-Review Link, Mixed-Content & Image Audit'         => 'tech_prereview_links',
            'Niche Risk Tier & Topical Focus Advisory'             => 'content_niche_tier',
            'Publishing Cadence & Anti-Dump Advisory'              => 'content_cadence',
            'Soft Cliché & Boilerplate Phrase Hint'                => 'content_cliche_hint',
            'Disclosure Drift vs Active Services'                  => 'policy_disclosure_drift',
            'Trust Facts & Disclosure Review'                      => 'policy_trust_facts',
        );
        return $map[ $title ] ?? ( 'chk_' . substr( hash( 'sha256', $group . '|' . $title ), 0, 12 ) );
    }

    /** Map group/title/check_id to one of the 5 canonical P9 report buckets. */
    private static function default_report_bucket( $group, $title, $check_id ) {
        if ( 0 === strpos( $check_id, 'strategy_' ) ) {
            return 'owner_strategy';
        }
        if ( 0 === strpos( $check_id, 'content_' ) ) {
            return 'content_contribution';
        }
        if ( 0 === strpos( $check_id, 'tech_' ) ) {
            return 'technical_coverage';
        }
        if ( 0 === strpos( $check_id, 'manual_' ) ) {
            return 'human_review';
        }
        if ( 0 === strpos( $check_id, 'policy_' ) ) {
            return 'policy_access';
        }
        return 'policy_access';
    }

    private static function is_public_page( $page ) {
        return $page && 'page' === $page->post_type && 'publish' === $page->post_status && '' === $page->post_password;
    }
    /**
     * Probe homepage accessibility as Mediapartners-Google (reuses cached parity probe when available).
     *
     * @return array{ok:bool,message:string}
     */
    public static function probe_bot_accessibility() {
        $parity = UASK_Precheck_Crawler::probe_bot_parity_and_supply_chain();
        $result = $parity['bot_results']['Mediapartners-Google'] ?? null;
        return array( 'ok' => true === $result, 'unknown' => null === $result,
            'message' => null === $result ? 'Run DeepScan to check the homepage.' : ( $result ? 'Simulated response observed.' : 'Check firewall and server logs.' ) );
    }

    /**
     * Build check item row.
     */
    private static function item( $group, $title, $passed, $detail, $fix_url = '', $status = '', $check_id = '', $report_bucket = '' ) {
        $st = in_array( $status, array( 'pass', 'fix', 'advisory', 'na', 'unknown', 'stale' ), true )
            ? $status
            : ( $passed ? 'pass' : 'fix' );
        $row = array(
            'group'   => $group,
            'title'   => $title,
            'passed'  => ( 'pass' === $st ),
            'status'  => $st,
            'detail'  => $detail,
            'fix_url' => $fix_url,
        );
        if ( '' !== $check_id ) {
            $row['check_id'] = $check_id;
        }
        if ( '' !== $report_bucket ) {
            $row['report_bucket'] = $report_bucket;
        }
        return $row;
    }

    /**
     * Render AdSense Readiness Audit Dashboard.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $audit   = self::run_audit();
        $r3      = isset( $audit['readiness_v3'] ) && is_array( $audit['readiness_v3'] ) ? $audit['readiness_v3'] : null;
        $score   = $r3 ? (int) $r3['score_capped'] : (int) $audit['score'];
        $badge_c = $audit['critical'] || $audit['failed'] ? 'uask-score-low' : ( $audit['pending'] || $audit['advisories'] ? 'uask-score-mid' : 'uask-score-high' );
        $grouped = array();
        foreach ( $audit['checks'] as $chk ) {
            $grouped[ $chk['group'] ][] = $chk;
        }
        ?>
        <div class="wrap uask-wrap uask-audit-page">
          <h1><?php esc_html_e( 'AdSense & Core Web Vitals Readiness Audit', 'universal-adsense-kit' ); ?></h1>

          <div class="uask-audit-hero">
            <div class="uask-score-ring <?php echo esc_attr( $badge_c ); ?>">
              <strong><?php echo esc_html( $score . '%' ); ?></strong>
              <span><?php echo esc_html( "{$audit['passed']}/{$audit['total']} Passed" ); ?></span>
            </div>
            <div>
              <h2 style="margin:0 0 6px;">
                <?php
                    echo esc_html( $r3 ? $r3['decision'] : $audit['decision'] );
                ?>
              </h2>
              <p style="margin:0;color:#475569;">
                    <?php echo esc_html( sprintf( '%d/%d local · %d/%d public pages · %d unknown HTTP results', $audit['coverage']['processed'], $audit['coverage']['total'], $audit['coverage']['pages'], $audit['coverage']['public'], $audit['coverage']['unknown'] ) ); ?>
                    <br>Only explained N/A rows are excluded. Advisory and manual checks remain visible. This is not an approval prediction.
                    <br><?php echo esc_html( sprintf( 'Owner plan · %d of %d inspected articles reach 1,400 words. Target 30–42 useful articles. Separate from kit checks.', $audit['owner_target'], $audit['articles'] ) ); ?>
              </p>
              <p style="margin:10px 0 0;">
                    <a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-deep-health' ) ); ?>">Run or resume DeepScan</a>
                <a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'Write New Article', 'universal-adsense-kit' ); ?></a>
                <?php if ( class_exists( 'UASK_Setup_Wizard' ) ) : ?>
                  <a class="button" href="<?php echo esc_url( admin_url( class_exists( 'UASK_Setup_Wizard' ) ? 'admin.php?page=universal-adsense-kit' : 'themes.php' ) ); ?>"><?php esc_html_e( 'Re-open Setup Wizard', 'universal-adsense-kit' ); ?></a>
                <?php endif; ?>
                <a class="button" href="https://pagespeed.web.dev/analysis?url=<?php echo rawurlencode( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Test Live PageSpeed Insights', 'universal-adsense-kit' ); ?></a>
              </p>
            </div>
          </div>

          <?php if ( $r3 && class_exists( 'UASK_Readiness_Report' ) ) :
              $rejs = UASK_Readiness_Report::get_rejections();
              ?>
            <div class="uask-card" id="uask-readiness-v3-panel" style="margin-bottom:18px;border-left:4px solid <?php echo $r3['ready_internal'] ? '#16a34a' : '#d97706'; ?>;">
              <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;align-items:center;">
                <h2 style="margin:0;">5-Bucket Internal Readiness Summary (Hard 100% Cap)</h2>
                <a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_readiness_v3' ), 'uask_export_readiness_v3' ) ); ?>">Export Sanitized Evidence (.json)</a>
              </div>
              <p class="description" style="margin:6px 0 10px;"><?php echo esc_html( $r3['disclaimer'] ); ?> Coverage: <strong><?php echo (int) $r3['coverage_pct']; ?>%</strong> &middot; Raw: <?php echo (int) $r3['raw_score']; ?>% &rarr; Capped: <strong><?php echo (int) $r3['score_capped']; ?>%</strong></p>
              <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;margin-bottom:10px;">
                <?php foreach ( $r3['buckets'] as $bkey => $bvals ) : ?>
                  <div style="border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;background:#f8fafc;font-size:12.5px;">
                    <strong><?php echo esc_html( ucwords( str_replace( '_', ' ', $bkey ) ) ); ?></strong><br>
                    Pass: <?php echo (int) $bvals['pass']; ?> &middot; Fix: <?php echo (int) $bvals['fix']; ?> &middot; Unknown: <?php echo (int) $bvals['unknown']; ?> &middot; Adv: <?php echo (int) $bvals['advisory']; ?><?php if ( ! empty( $bvals['na'] ) ) : ?> &middot; N/A: <?php echo (int) $bvals['na']; ?><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
              <?php if ( ! empty( $r3['owner_strategy']['short_items'] ) ) : ?>
                <details style="margin:8px 0;">
                  <summary style="cursor:pointer;font-weight:600;color:#b45309;">Short Articles Requiring Review or Documented Exception (<?php echo (int) $r3['owner_strategy']['short_posts']; ?>)</summary>
                  <ul style="margin:8px 0 0 18px;list-style:disc;">
                    <?php foreach ( $r3['owner_strategy']['short_items'] as $si ) : ?>
                      <li style="margin-bottom:6px;">
                        <a href="<?php echo esc_url( (string) get_edit_post_link( (int) $si['id'], 'raw' ) ); ?>">#<?php echo (int) $si['id']; ?> <?php echo esc_html( $si['title'] ); ?></a>
                        (<?php echo (int) $si['words']; ?> words)
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-flex;gap:4px;flex-wrap:wrap;margin-left:8px;vertical-align:middle;">
                          <input type="hidden" name="action" value="uask_save_strategy_exception">
                          <input type="hidden" name="exception_post_id" value="<?php echo (int) $si['id']; ?>">
                          <?php wp_nonce_field( 'uask_save_strategy_exception' ); ?>
                          <input type="text" name="exception_reason" placeholder="Document reason (e.g. reference calculator)" style="width:240px;" required>
                          <button type="submit" class="button button-small">Save Exception</button>
                        </form>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </details>
              <?php endif; ?>
              <?php if ( ! empty( $r3['owner_strategy']['documented_items'] ) ) : ?>
                <details style="margin:6px 0;">
                  <summary style="cursor:pointer;font-weight:600;">Documented Short-Article Exceptions (<?php echo (int) $r3['owner_strategy']['documented_short']; ?>)</summary>
                  <ul style="margin:6px 0 0 18px;list-style:disc;">
                    <?php foreach ( $r3['owner_strategy']['documented_items'] as $di ) : ?>
                      <li>
                        #<?php echo (int) $di['id']; ?> <?php echo esc_html( $di['title'] ); ?> (<?php echo (int) $di['words']; ?>w) — <?php echo esc_html( $di['reason'] ); ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;margin-left:6px;">
                          <input type="hidden" name="action" value="uask_remove_strategy_exception">
                          <input type="hidden" name="exception_post_id" value="<?php echo (int) $di['id']; ?>">
                          <?php wp_nonce_field( 'uask_remove_strategy_exception' ); ?>
                          <button type="submit" class="button-link">Remove</button>
                        </form>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </details>
              <?php endif; ?>
              <?php if ( ! empty( $r3['contribution_summary']['flagged'] ) ) : ?>
                <details style="margin:6px 0;">
                  <summary style="cursor:pointer;font-weight:600;color:#b91c1c;">P3 Original Contribution Checker — Flagged Articles (<?php echo (int) $r3['contribution_summary']['incomplete']; ?>)</summary>
                  <ul style="margin:8px 0 0 18px;list-style:disc;">
                    <?php foreach ( $r3['contribution_summary']['flagged'] as $fp ) : ?>
                      <li style="margin-bottom:4px;">
                        <span class="uask-pill uask-pill-warn"><?php echo esc_html( strtoupper( $fp['state'] ) ); ?></span>
                        <a href="<?php echo esc_url( $fp['edit_url'] ); ?>" style="margin-left:6px;">#<?php echo (int) $fp['id']; ?> <?php echo esc_html( $fp['title'] ); ?> &rarr; Review</a>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </details>
              <?php endif; ?>
              <details style="margin-top:8px;">
                <summary style="cursor:pointer;font-weight:600;">AdSense Rejection Recovery Log (<?php echo count( $rejs ); ?> recorded)</summary>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px;">
                  <input type="hidden" name="action" value="uask_record_rejection">
                  <?php wp_nonce_field( 'uask_record_rejection' ); ?>
                  <textarea name="rejection_message" rows="2" class="large-text" placeholder="Paste exact rejection message from AdSense console..."></textarea>
                  <input type="text" name="rejection_notes" class="large-text" style="margin-top:6px;" placeholder="Optional before/after recovery notes">
                  <button type="submit" class="button" style="margin-top:6px;">Record Rejection Message</button>
                </form>
                <?php if ( ! empty( $rejs ) ) : ?>
                  <ul style="margin:10px 0 0 18px;list-style:disc;">
                    <?php foreach ( $rejs as $rj ) : ?>
                      <li style="margin-bottom:6px;">
                        <strong>[<?php echo esc_html( $rj['status'] ); ?>]</strong> <?php echo esc_html( $rj['message'] ); ?>
                        <span style="color:#64748b;">(<?php echo esc_html( substr( (string) $rj['recorded_at'], 0, 10 ) ); ?>)</span>
                        <?php if ( 'open' === $rj['status'] ) : ?>
                          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;margin-left:8px;">
                            <input type="hidden" name="action" value="uask_resolve_rejection">
                            <input type="hidden" name="rejection_id" value="<?php echo esc_attr( $rj['id'] ); ?>">
                            <?php wp_nonce_field( 'uask_resolve_rejection' ); ?>
                            <button type="submit" class="button button-small">Mark Retested</button>
                          </form>
                        <?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </details>
            </div>
          <?php endif; ?>
          <div class="uask-card">
            <h2>Before you request AdSense review</h2>
                <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
                    <input type="hidden" name="action" value="uask_audit_confirm">
                    <?php wp_nonce_field( 'uask_audit_confirm_' . UASK_Audit_Evidence::signature() );
                    $marks = UASK_Audit_Evidence::confirmed();
                    foreach ( UASK_Audit_Evidence::manual() as $key => $label ) : ?>
                        <p><label><input type="checkbox" name="verified[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( isset( $marks[ $key ] ) ); ?>> <?php echo esc_html( $label ); ?></label></p>
                    <?php endforeach; ?>
                    <button class="button">Save owner confirmations</button>
                    <p>Valid for seven days or until relevant changes. These are manual checks. Uncheck to withdraw.</p>
                </form>
                <p>Additional reminders below reset on reload.</p>
            <?php foreach ( array(
                'Confirm account eligibility, ownership and the exact domain in AdSense Sites.',
                'Visit the homepage, an article and each menu on a phone while signed out. Check redirects, robots.txt and access challenges.',
                'Review every section for original work, accurate sources, licensed media and a clear purpose. Remove test content and empty sections.',
                'Check the primary language, publisher policies, comments, restricted topics and any sensitive audience settings.',
                'Verify the privacy notice covers actual data uses. Publish and test the Google consent message where required.',
                'Check verification and seller IDs against your account. Avoid duplicate tags, ads beside controls and ad-heavy or empty screens.',
                'Test contact delivery and review traffic sources. Exclude paid clicks, incentivized visits and automated traffic.',
            ) as $task ) : ?>
              <p><label><input type="checkbox"> <?php echo esc_html( $task ); ?></label></p>
            <?php endforeach; ?>
            <a href="https://support.google.com/adsense/answer/7299563">Site readiness</a> &middot;
            <a href="https://support.google.com/adsense/answer/10502938">Publisher policies</a> &middot;
            <a href="https://support.google.com/adsense/answer/13554116">Consent requirements</a>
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
                    $pill_lbl = 'na' === $st ? 'N/A' : ( 'advisory' === $st ? 'ADVISORY' : strtoupper( $st ) );
                    ?>
                    <tr>
                      <td>
                        <span class="uask-pill <?php echo esc_attr( $pill_cls ); ?>">
                          <?php echo esc_html( $pill_lbl ); ?>
                        </span>
                      </td>
                                <td><strong><?php echo esc_html( $chk['title'] ); ?></strong><br><small><?php echo esc_html( $chk['severity'] . ' ' . $chk['threshold'] ); ?></small>
                                <?php if ( $chk['reference'] ) : ?><a href="<?php echo esc_url( $chk['reference'] ); ?>">Reference</a><?php endif; ?></td>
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

            <div class="uask-card" style="overflow-wrap:anywhere">
                <h2>URL evidence and retest</h2>
                <p>Open each affected URL signed out. Correct the response or page, clear caches and rerun DeepScan. Download JSON for every observation.</p>
                <?php foreach ( $audit['observations'] as $row ) :
                    if ( ! in_array( $row['status'], array( 'fix', 'unknown' ), true ) ) { continue; } ?>
                    <p><?php echo esc_html( $row['url'] . ' · ' . $row['kind'] . ' · ' . $row['agent'] . ' · expected ' . ( 'missing' === $row['kind'] ? '404' : 'valid response' ) . ' · observed ' . ( $row['code'] ?: 'unknown' ) . ' · ' . $row['note'] ); ?></p>
                <?php endforeach; ?>
                <?php foreach ( $audit['issues'] as $row ) : ?>
                    <p><a href="<?php echo esc_url( get_edit_post_link( $row['id'], 'raw' ) ); ?>"><?php echo esc_html( '#' . $row['id'] . ' ' . $row['url'] ); ?></a> <?php echo esc_html( implode( ' · ', $row['warnings'] ) ); ?></p>
                <?php endforeach; ?>
            </div>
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
