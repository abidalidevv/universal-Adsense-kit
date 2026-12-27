<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Phase 11 (v3.2.0 — Optional Independence & Local Portfolio Comparison).
 * Read-only dependency classifier distinguishing full-tools, lean-production, retained MU,
 * and independent-theme modes, plus sanitized offline multi-site signature comparison.
 *
 * Zero network calls, zero central server requirement, zero deletions, zero MU footprint.
 */
class UASK_Independence_Tools {

    /**
     * Classify current installation mode and measure dependencies before any cleanup step.
     * NEVER deletes or suggests removing unrelated themes, MU files, shared tables, or uploads.
     *
     * @return array
     */
    public static function measure_dependencies() {
        $has_wizard = class_exists( 'UASK_Setup_Wizard' );
        $has_audit  = class_exists( 'UASK_Readiness_Audit' );
        $has_mu     = defined( 'WPMU_PLUGIN_DIR' ) && is_file( rtrim( WPMU_PLUGIN_DIR, '/\\' ) . '/uask-runtime.php' );
        $theme_slug = function_exists( 'get_template' ) ? (string) get_template() : '';
        $is_ap      = ( 'advantage-press' === $theme_slug );
        $seo_opt    = (array) get_option( 'uask_seo_settings', array() );
        $cf7_sc     = trim( (string) ( $seo_opt['cf7_shortcode'] ?? '' ) );
        $inbox_rows = 0;
        if ( class_exists( 'UASK_Cleanup_Review' ) ) {
            try {
                $inbox_rows = (int) UASK_Cleanup_Review::inbox_count();
            } catch ( Exception $e ) {
                $inbox_rows = -1;
            }
        }
        $pub_posts  = function_exists( 'wp_count_posts' ) ? (int) ( wp_count_posts( 'post' )->publish ?? 0 ) : 0;

        if ( ! $is_ap && '' !== $theme_slug ) {
            $mode = 'independent-theme';
        } elseif ( $has_wizard ) {
            $mode = 'full-tools';
        } elseif ( $has_audit ) {
            $mode = 'stage1-lean';
        } elseif ( $has_mu ) {
            $mode = 'mu-runtime';
        } else {
            $mode = 'lean-production';
        }

        $blockers = array();
        if ( $inbox_rows < 0 ) {
            $blockers[] = 'Could not verify Contact Inbox row count; inspect database before Stage 3 removal.';
        } elseif ( $inbox_rows > 0 ) {
            $blockers[] = "Contact Inbox stores {$inbox_rows} message(s); export or keep Stage 2 before Stage 3 removal.";
        }
        if ( ! empty( $seo_opt['enable_auto_ads'] ) || ! empty( $seo_opt['adsense_pub_id'] ) ) {
            $blockers[] = 'AdSense verification/ads.txt depends on retained MU runtime or theme fallback after Stage 3.';
        }
        if ( '' === $cf7_sc && ! $has_mu && ! $has_wizard ) {
            $blockers[] = 'No Contact Form 7 shortcode configured; verify public contact route before uninstalling plugin.';
        }

        return array(
            'mode'                => $mode,
            'has_wizard'          => $has_wizard,
            'has_audit'           => $has_audit,
            'has_mu_runtime'      => $has_mu,
            'active_theme'        => $theme_slug,
            'uses_advantage_theme'=> $is_ap,
            'cf7_configured'      => '' !== $cf7_sc,
            'inbox_rows'          => $inbox_rows,
            'published_posts'     => $pub_posts,
            'safe_to_stay_lean'   => true,
            'removal_blockers'    => $blockers,
            'offline_operator_ok' => true,
            'modes_summary'       => array(
                'full-tools'        => 'All wizard, AI writer, audit, and maintenance modules active.',
                'stage1-lean'       => 'Setup Wizard & Blueprints removed; Audit, AI tools, Inbox, and runtime active.',
                'lean-production'   => 'Runtime SEO, sitemap, 301 redirects, ads.txt, and built-in Contact Inbox retained.',
                'mu-runtime'        => 'Single-file uask-runtime.php active inside mu-plugins/; full plugin removed.',
                'independent-theme' => 'External theme or standalone fallback handles layout; unrelated assets never touched.',
            ),
        );
    }

    /**
     * Build a strictly sanitized, credential-free site signature for optional local comparison.
     * NEVER includes API keys, emails, passwords, private drafts, or editorial notes.
     *
     * @param array $args Keys: domain, niche, language, design, titles, media_hashes.
     * @return array
     */
    public static function build_site_signature( $args = array() ) {
        $args    = is_array( $args ) ? $args : array();
        $domain  = strtolower( trim( (string) ( $args['domain'] ?? '' ) ) );
        $niche   = sanitize_key( (string) ( $args['niche'] ?? 'general' ) );
        $lang    = sanitize_key( (string) ( $args['language'] ?? 'en' ) );
        $design  = is_array( $args['design'] ?? null ) ? $args['design'] : array();
        $ds_keys = array(
            'design_skin'      => (string) ( $design['design_skin'] ?? 'clean-editorial' ),
            'home_layout'      => (string) ( $design['home_layout'] ?? 'magazine' ),
            'article_layout'   => (string) ( $design['article_layout'] ?? 'standard' ),
            'header_style'     => (string) ( $design['header_style'] ?? 'newsfy-topbar' ),
            'footer_style'     => (string) ( $design['footer_style'] ?? 'kicker-dark' ),
            'palette'          => (string) ( $design['palette'] ?? 'ocean-editorial' ),
            'font_preset'      => (string) ( $design['font_preset'] ?? 'modern-sans' ),
            'reading_width'    => (string) ( $design['reading_width'] ?? 'standard' ),
        );
        $stop = array( 'the', 'and', 'for', 'with', 'how', 'what', 'why', 'when', 'where', 'best', 'guide', 'your', 'from', 'that', 'this' );
        $topic_tokens = array();
        foreach ( (array) ( $args['titles'] ?? array() ) as $title ) {
            $lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $title, 'UTF-8' ) : strtolower( (string) $title );
            preg_match_all( '/[\p{L}\p{N}]{3,}/u', $lower, $m );
            foreach ( ( $m[0] ?? array() ) as $tok ) {
                if ( ! in_array( $tok, $stop, true ) ) {
                    $topic_tokens[ $tok ] = true;
                }
            }
        }
        $media = array();
        foreach ( (array) ( $args['media_hashes'] ?? array() ) as $mh ) {
            $clean = strtolower( trim( (string) $mh ) );
            if ( preg_match( '/^[a-f0-9]{12,64}$/', $clean ) ) {
                $media[ $clean ] = true;
            }
        }
        ksort( $topic_tokens );
        ksort( $media );

        return array(
            'schema_version'   => 1,
            'site_id'          => substr( hash( 'sha256', $domain ), 0, 12 ),
            'domain_label'     => '' !== $domain ? $domain : 'unknown-site',
            'niche'            => $niche,
            'language'         => $lang,
            'design'           => $ds_keys,
            'design_signature' => substr( hash( 'sha256', wp_json_encode( $ds_keys ) ), 0, 16 ),
            'topic_tokens'     => array_slice( array_keys( $topic_tokens ), 0, 80 ),
            'media_hashes'     => array_slice( array_keys( $media ), 0, 80 ),
        );
    }

    /**
     * Compare sanitized local site signatures offline to catch accidental cloning across domains.
     *
     * @param array $signatures List of outputs from build_site_signature().
     * @return array
     */
    public static function compare_local_signatures( $signatures ) {
        $list             = array_values( array_filter( (array) $signatures, 'is_array' ) );
        $design_clones    = array();
        $topic_overlaps   = array();
        $stock_reuse      = array();
        $count            = count( $list );

        for ( $i = 0; $i < $count; $i++ ) {
            for ( $j = $i + 1; $j < $count; $j++ ) {
                $a = $list[ $i ];
                $b = $list[ $j ];
                $pair = ( $a['domain_label'] ?? $i ) . ' <-> ' . ( $b['domain_label'] ?? $j );

                if ( ! empty( $a['design_signature'] ) && $a['design_signature'] === ( $b['design_signature'] ?? '' ) ) {
                    $design_clones[] = array( 'pair' => $pair, 'design_signature' => $a['design_signature'] );
                }

                $ta = (array) ( $a['topic_tokens'] ?? array() );
                $tb = (array) ( $b['topic_tokens'] ?? array() );
                if ( ! empty( $ta ) && ! empty( $tb ) ) {
                    $inter = count( array_intersect( $ta, $tb ) );
                    $union = count( array_unique( array_merge( $ta, $tb ) ) );
                    $sim   = $union > 0 ? ( $inter / $union ) : 0.0;
                    if ( $sim >= 0.5 ) {
                        $topic_overlaps[] = array( 'pair' => $pair, 'similarity' => round( $sim, 2 ) );
                    }
                }

                $ma = (array) ( $a['media_hashes'] ?? array() );
                $mb = (array) ( $b['media_hashes'] ?? array() );
                $shared_media = array_values( array_intersect( $ma, $mb ) );
                if ( ! empty( $shared_media ) ) {
                    $stock_reuse[] = array( 'pair' => $pair, 'shared_count' => count( $shared_media ) );
                }
            }
        }

        return array(
            'sites_compared'      => $count,
            'design_clones'       => $design_clones,
            'topic_overlaps'      => $topic_overlaps,
            'stock_reuse'         => $stock_reuse,
            'offline_operator_ok' => true,
        );
    }
}
