<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Groq (or Gemini/OpenAI) Autopilot: turns "domain + niche" into a complete, per-site profile.
 *
 * Two short AJAX calls keep every request well under typical 30s PHP limits:
 *   1) identity: site name, slogan, author, palette, logo style + icon
 *   2) pages: About / Editorial / Contact copy + best-fit categories (+ duplicate-content guard)
 */
class UASK_Autopilot {

    private static $palettes = array(
        'ocean-editorial', 'emerald-trust', 'burgundy-classic', 'indigo-tech', 'amber-warm', 'teal-modern',
        'botanical-sage', 'terracotta-kitchen', 'slate-devtools', 'espresso-journal', 'nordic-cobalt',
        'olive-garden', 'plum-editorial', 'crimson-review', 'pacific-travel', 'charcoal-finance',
    );

    public static function init() {
        add_action( 'wp_ajax_uask_autopilot_identity', array( __CLASS__, 'ajax_identity' ) );
        add_action( 'wp_ajax_uask_autopilot_pages', array( __CLASS__, 'ajax_pages' ) );
    }

    /* ---------------------------------------------------------------------
     * Shared helpers
     * ------------------------------------------------------------------ */

    private static function guard() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 120 ); // phpcs:ignore
        }
    }

    private static function post( $key, $default = '' ) {
        return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $default; // phpcs:ignore WordPress.Security
    }

    /**
     * API key: request field first, then wp-config constant / environment (handy for bulk installs).
     */
    private static function resolve_provider_and_key() {
        $key      = trim( (string) self::post( 'ai_key', '' ) );
        $provider = sanitize_key( self::post( 'ai_provider', '' ) );
        if ( '' === $provider ) {
            $provider = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::get_default_provider() : 'cerebras';
        }
        if ( class_exists( 'UASK_AI_Writer' ) ) {
            $resolved = UASK_AI_Writer::resolve_api_key( $key, $provider );
            if ( '' === $resolved && '' === $key ) {
                foreach ( array( 'cerebras', 'openrouter', 'groq', 'gemini', 'openai' ) as $fb ) {
                    $try = UASK_AI_Writer::resolve_api_key( '', $fb );
                    if ( '' !== $try && false === strpos( $try, '*' ) ) {
                        return array( $fb, $try );
                    }
                }
            }
            return array( $provider, $resolved );
        }
        if ( '' === $key && defined( 'UASK_GROQ_API_KEY' ) ) {
            $key = trim( (string) UASK_GROQ_API_KEY );
        }
        if ( '' === $key ) {
            $env = getenv( 'UASK_GROQ_API_KEY' );
            $key = $env ? trim( (string) $env ) : '';
        }
        return array( $provider, $key );
    }

    private static function save_cfg() {
        $cfg = array(
            'hub_url'    => esc_url_raw( trim( (string) self::post( 'hub_url', '' ) ) ),
            'hub_secret' => sanitize_text_field( (string) self::post( 'hub_secret', '' ) ),
        );
        update_option( 'uask_autopilot_cfg', $cfg, false );
    }

    private static function lang_name( $code ) {
        $langs = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        return $langs[ $code ]['ai_name'] ?? 'English';
    }

    private static function hex_to_rgb( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( 3 === strlen( $hex ) ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
    }

    private static function luminance( $rgb ) {
        $c = array();
        foreach ( $rgb as $v ) {
            $v   = $v / 255;
            $c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
        }
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /**
     * Darken until white text reaches WCAG AA (4.5:1) so buttons/badges stay readable.
     */
    public static function ensure_contrast( $hex ) {
        $hex = sanitize_hex_color( $hex );
        if ( ! $hex ) {
            return '';
        }
        $rgb = self::hex_to_rgb( $hex );
        for ( $i = 0; $i < 20; $i++ ) {
            $ratio = 1.05 / ( self::luminance( $rgb ) + 0.05 );
            if ( $ratio >= 4.5 ) {
                break;
            }
            $rgb = array( (int) round( $rgb[0] * 0.92 ), (int) round( $rgb[1] * 0.92 ), (int) round( $rgb[2] * 0.92 ) );
        }
        return sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
    }

    private static function category_names( $niche_key, $lang, $topic = '' ) {
        return array_keys( UASK_Languages::category_catalog( $niche_key, $lang, $topic ) );
    }

    private static function words_count( $s ) {
        $p = preg_split( '/\s+/u', trim( (string) $s ), -1, PREG_SPLIT_NO_EMPTY );
        return is_array( $p ) ? count( $p ) : 0;
    }

    /* ---------------------------------------------------------------------
     * Call 1: identity
     * ------------------------------------------------------------------ */

    public static function ajax_identity() {
        self::guard();
        self::save_cfg();

        list( $provider, $key ) = self::resolve_provider_and_key();
        if ( '' === $key ) {
            wp_send_json_error( array( 'message' => __( 'No AI API key found. Save one in Universal Kit -> AI & Detector APIs or paste it here.', 'universal-adsense-kit' ) ) );
        }

        $model    = sanitize_text_field( (string) self::post( 'ai_model', '' ) );
        $domain   = sanitize_text_field( (string) self::post( 'domain', wp_parse_url( home_url(), PHP_URL_HOST ) ) );
        $lang     = sanitize_key( self::post( 'language', 'en' ) );
        $niche_in = sanitize_key( self::post( 'niche', 'auto' ) );
        $custom   = sanitize_text_field( (string) self::post( 'custom_niche', '' ) );
        $facts    = sanitize_textarea_field( (string) self::post( 'facts', '' ) );
        $real_au  = sanitize_text_field( (string) self::post( 'author_name', '' ) );

        $niches   = UASK_Niche_Blueprints::get_niches();
        $guess    = class_exists( 'UASK_Setup_Wizard' ) ? UASK_Setup_Wizard::suggest_site_name_from_domain( $domain ) : 'Editorial Site';
        $niche_lines = array();
        foreach ( $niches as $k => $n ) {
            $niche_lines[] = $k . ' = ' . $n['label'];
        }
        $styles = array_keys( UASK_Branding_Generator::get_styles() );
        $icons  = array_values( array_diff( array_keys( UASK_Branding_Generator::get_icons() ), array( 'monogram' ) ) );

        $niche_hint = ( 'auto' === $niche_in || ! isset( $niches[ $niche_in ] ) )
            ? 'AUTO: infer the closest niche from the domain words; use "custom" + custom_niche only if none fits.'
            : 'FIXED: ' . $niche_in . ( 'custom' === $niche_in && '' !== $custom ? ' (' . $custom . ')' : '' );

        $system = 'You are a brand strategist and editorial director who builds distinctive, believable identities for independent niche websites. '
            . 'Be specific, restrained and human. Never use hype words (ultimate, unlock, discover, elevate, game-changer, journey, seamless, vibrant, cutting-edge). '
            . 'Output ONLY one valid JSON object, no markdown.';

        $prompt = "Create the identity for this website.\n"
            . "- Domain: {$domain}\n"
            . "- Words found in domain (reference only): {$guess}\n"
            . '- Output language for slogan/bio/labels: ' . self::lang_name( $lang ) . "\n"
            . "- Niche: {$niche_hint}\n"
            . '- Owner facts (TRUE, never contradict, never invent beyond them): ' . ( '' !== $facts ? $facts : 'none' ) . "\n"
            . '- Real author name from owner: ' . ( '' !== $real_au ? $real_au : "none (use \"{$guess} Editorial Team\" — never invent a fake person name)" ) . "\n\n"
            . 'Allowed niche keys: ' . implode( '; ', $niche_lines ) . ", custom\n"
            . 'Allowed logo_style: ' . implode( ', ', $styles ) . "\n"
            . 'Allowed palette: ' . implode( ', ', self::$palettes ) . "\n"
            . 'Allowed logo_icon (pick the single most fitting for THIS site): ' . implode( ', ', $icons ) . "\n\n"
            . "RULES\n"
            . "1. site_name: 2-3 words, Title Case, built from the domain words with correct spacing, no extension.\n"
            . "2. slogan: 2-5 words, max 38 characters, specific to this site's niche, concrete not generic, no ending period, no hype words, must sound like a real publication tagline. Style examples only (never reuse): \"Cook more, stress less\", \"Money, minus the jargon\", \"Roads, repairs & real costs\".\n"
            . "3. sub_angle: one specific editorial angle (12-20 words) that differs from the obvious niche definition.\n"
            . "4. author_bio: 2 sentences. State only the role and topical focus. NEVER invent degrees, employers, awards, certifications, years of experience or statistics.\n"
            . "5. accent: a deep, rich brand hex colour (white text must stay readable on it) that suits the niche and is NOT default blue unless the niche demands it.\n\n"
            . "Return exactly this JSON:\n"
            . "{\"niche\":\"\",\"custom_niche\":\"\",\"site_name\":\"\",\"slogan\":\"\",\"sub_angle\":\"\",\"audience\":\"\",\"country\":\"\",\"author_name\":\"\",\"author_role\":\"\",\"author_bio\":\"\",\"hero_eyebrow\":\"2-4 words\",\"hero_heading\":\"5-9 words\",\"hero_subtext\":\"1-2 sentences\",\"accent\":\"#RRGGBB\",\"palette\":\"\",\"logo_style\":\"\",\"logo_icon\":\"\"}";

        $deadline = microtime( true ) + 25.0;
        $data     = UASK_AI_Writer::chat_json( $provider, $key, $model, $system, $prompt, 700, 25 );
        if ( is_wp_error( $data ) ) {
            wp_send_json_error( array( 'message' => $data->get_error_message() ) );
        }

        // A weak or over-long slogan gets one cheap, focused retry ONLY if enough shared 25s budget remains.
        $slogan_raw = trim( sanitize_text_field( (string) ( $data['slogan'] ?? '' ) ), " \t\n\r\0\x0B.。" );
        $rem_sec    = (int) floor( $deadline - microtime( true ) );
        if ( ! self::slogan_ok( $slogan_raw ) && $rem_sec >= 5 ) {
            $fix = UASK_AI_Writer::chat_json(
                $provider,
                $key,
                $model,
                'You write short, memorable publication taglines. Output ONLY a JSON object.',
                'Write ONE tagline in ' . self::lang_name( $lang ) . ' for the website "' . ( $data['site_name'] ?? $guess ) . '" about ' . ( $data['sub_angle'] ?? 'its niche' )
                    . '. 2-5 words, max 38 characters, concrete, no hype words (ultimate, unlock, discover, journey), no ending period. Return {"slogan":""}',
                120,
                min( 10, $rem_sec )
            );
            if ( ! is_wp_error( $fix ) ) {
                $data['slogan'] = $fix['slogan'] ?? '';
            }
        }

        wp_send_json_success( self::sanitize_identity( $data, $niches, $styles, $icons, $guess, $real_au, $lang ) );
    }

    private static function ulen( $s ) {
        return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $s, 'UTF-8' ) : strlen( (string) $s );
    }

    private static function slogan_ok( $slogan ) {
        return '' !== $slogan && self::words_count( $slogan ) <= 6 && self::ulen( $slogan ) <= 44;
    }

    private static function sanitize_identity( $d, $niches, $styles, $icons, $guess, $real_author, $lang ) {
        $niche = sanitize_key( (string) ( $d['niche'] ?? '' ) );
        if ( ! isset( $niches[ $niche ] ) ) {
            $niche = 'custom';
        }
        $custom = sanitize_text_field( (string) ( $d['custom_niche'] ?? '' ) );
        if ( 'custom' === $niche && '' === $custom ) {
            $custom = $guess;
        }

        $site = sanitize_text_field( (string) ( $d['site_name'] ?? '' ) );
        if ( '' === $site || self::ulen( $site ) > 40 ) {
            $site = $guess;
        }

        $slogan = trim( sanitize_text_field( (string) ( $d['slogan'] ?? '' ) ), " \t\n\r\0\x0B.。" );
        if ( ! self::slogan_ok( $slogan ) ) {
            $tags   = $niches[ $niche ]['taglines'] ?? array();
            $slogan = $tags ? (string) $tags[ array_rand( $tags ) ] : '';
        }

        $icon = sanitize_key( (string) ( $d['logo_icon'] ?? '' ) );
        if ( ! in_array( $icon, $icons, true ) ) {
            $icon = UASK_Branding_Generator::default_icon_for_niche( $niche );
        }
        $style = sanitize_key( (string) ( $d['logo_style'] ?? '' ) );
        if ( ! in_array( $style, $styles, true ) ) {
            $style = $styles[ array_rand( $styles ) ];
        }
        $palette = sanitize_key( (string) ( $d['palette'] ?? '' ) );
        if ( ! in_array( $palette, self::$palettes, true ) ) {
            $pal     = $niches[ $niche ]['palettes'] ?? array();
            $palette = $pal ? (string) $pal[0] : 'ocean-editorial';
        }

        $clean_real = class_exists( 'UASK_Setup_Wizard' ) ? UASK_Setup_Wizard::normalize_person_name( $real_author ) : trim( (string) $real_author );
        if ( '' === $clean_real || preg_match( '/\beditorial\s*(team|desk)\b/i', $clean_real ) ) {
            $author = class_exists( 'UASK_Setup_Wizard' )
                ? UASK_Setup_Wizard::resolve_editorial_team_name( $site )
                : ( '' !== $site ? $site . ' Editorial Team' : 'Editorial Team' );
        } else {
            $author = $clean_real;
        }

        $headers = function_exists( 'ap_get_header_presets' )
            ? array_keys( ap_get_header_presets() )
            : array(
                'newsfy-topbar', 'newsfy-slim', 'saas-cta', 'coney-circle', 'broadsheet-masthead',
                'floating-pill', 'accent-strip', 'dark-nav', 'light-date', 'modern-ticker',
                'vivid-full', 'dark-masthead-bar', 'colored-band', 'insider-split', 'search-bar-split',
            );
        $footers = function_exists( 'ap_get_footer_presets' )
            ? array_keys( ap_get_footer_presets() )
            : array(
                'kicker-dark', 'soledad-5col', 'split-contrast', 'editorial-white', 'warm-card',
                'dark-overlay', 'newsroom-3col', 'central-mega', 'navy-corporate', 'maktub-light',
                'charcoal-editorial', 'veen-dot-light',
            );

        $out = array(
            'niche'        => $niche,
            'custom_niche' => $custom,
            'niche_label'  => 'custom' === $niche ? $custom : ( $niches[ $niche ]['label'] ?? '' ),
            'site_name'    => $site,
            'slogan'       => $slogan,
            'sub_angle'    => sanitize_text_field( (string) ( $d['sub_angle'] ?? '' ) ),
            'audience'     => sanitize_text_field( (string) ( $d['audience'] ?? '' ) ),
            'country'      => sanitize_text_field( (string) ( $d['country'] ?? '' ) ),
            'author_name'  => $author,
            'author_role'  => sanitize_text_field( (string) ( $d['author_role'] ?? 'Managing Editor' ) ),
            'author_bio'   => sanitize_textarea_field( (string) ( $d['author_bio'] ?? '' ) ),
            'hero_eyebrow' => sanitize_text_field( (string) ( $d['hero_eyebrow'] ?? '' ) ),
            'hero_heading' => sanitize_text_field( (string) ( $d['hero_heading'] ?? '' ) ),
            'hero_subtext' => sanitize_text_field( (string) ( $d['hero_subtext'] ?? '' ) ),
            'accent'       => self::ensure_contrast( (string) ( $d['accent'] ?? '' ) ),
            'palette'      => $palette,
            'logo_style'   => $style,
            'logo_icon'    => $icon,
            'header_style' => $headers[ array_rand( $headers ) ],
            'footer_style' => $footers[ array_rand( $footers ) ],
        );
        // Respect owner-locked profile fields and saved design choices across Autopilot runs.
        if ( class_exists( 'UASK_Site_Profile' ) ) {
            $prof   = UASK_Site_Profile::get( false );
            $design = get_option( 'uask_design_settings', array() );
            $locked = (array) ( $prof['locked_fields'] ?? array() );
            foreach ( $locked as $lf ) {
                if ( 'tagline' === $lf && ! empty( $prof['tagline'] ) ) {
                    $out['slogan'] = (string) $prof['tagline'];
                } elseif ( in_array( $lf, array( 'header_style', 'footer_style', 'palette' ), true ) && is_array( $design ) && ! empty( $design[ $lf ] ) ) {
                    $out[ $lf ] = (string) $design[ $lf ];
                    if ( 'palette' === $lf ) {
                        $out['accent'] = ! empty( $design['custom_accent'] ) ? (string) $design['custom_accent'] : '';
                    }
                } elseif ( isset( $out[ $lf ], $prof[ $lf ] ) && '' !== (string) $prof[ $lf ] ) {
                    $out[ $lf ] = (string) $prof[ $lf ];
                }
            }
        }
        return $out;
    }

    /* ---------------------------------------------------------------------
     * Call 2: pages + categories (+ duplicate guard)
     * ------------------------------------------------------------------ */

    public static function ajax_pages() {
        self::guard();
        self::save_cfg();

        list( $provider, $key ) = self::resolve_provider_and_key();
        if ( '' === $key ) {
            wp_send_json_error( array( 'message' => __( 'No AI API key found.', 'universal-adsense-kit' ) ) );
        }

        $model    = sanitize_text_field( (string) self::post( 'ai_model', '' ) );
        $lang     = sanitize_key( self::post( 'language', 'en' ) );
        $niche    = sanitize_key( self::post( 'niche', 'technology' ) );
        $custom   = sanitize_text_field( (string) self::post( 'custom_niche', '' ) );
        $site     = sanitize_text_field( (string) self::post( 'site_name', '' ) );
        $domain   = sanitize_text_field( (string) self::post( 'domain', '' ) );
        $email    = sanitize_email( (string) self::post( 'email', get_option( 'admin_email' ) ) );
        $angle    = sanitize_text_field( (string) self::post( 'sub_angle', '' ) );
        $aud      = sanitize_text_field( (string) self::post( 'audience', '' ) );
        $country  = sanitize_text_field( (string) self::post( 'country', '' ) );
        $author   = sanitize_text_field( (string) self::post( 'author_name', '' ) );
        $role     = sanitize_text_field( (string) self::post( 'author_role', 'Managing Editor' ) );
        $facts    = sanitize_textarea_field( (string) self::post( 'facts', '' ) );
        $attempt  = max( 1, min( 3, absint( self::post( 'attempt', 1 ) ) ) );
        $prev     = (float) self::post( 'prev_similarity', 0 );
        $prev_with = sanitize_text_field( (string) self::post( 'prev_with', '' ) );

        $niches = UASK_Niche_Blueprints::get_niches();
        if ( ! isset( $niches[ $niche ] ) ) {
            wp_send_json_error( array( 'message' => 'Unknown niche' ) );
        }
        $niche_label = ( 'custom' === $niche && '' !== $custom ) ? $custom : $niches[ $niche ]['label'];
        $cats = self::category_names( $niche, $lang, $custom );
        if ( count( $cats ) < 4 ) {
            wp_send_json_error( array( 'message' => 'Choose a supported language and enter a topic for Custom before continuing.' ) );
        }
        $count       = count( $cats );
        $cat_lines   = array();
        foreach ( $cats as $i => $c ) {
            $cat_lines[] = $i . ': ' . $c;
        }

        $about_styles = array(
            'story-led: open with the concrete problem readers have, then who runs the site, then how articles get made, then what readers will not find here',
            'question-led: use four real reader questions as the <h2> headings and answer each plainly',
            'principles-led: five short numbered editorial principles, each with a one-paragraph explanation',
            'reader-journey-led: where a first-time visitor should start, how topics are organised, how often content is reviewed, how to reach the team',
        );
        $edit_styles = array(
            'process-led: research, writing, review, correction, in that order',
            'promise-led: what the site promises readers, what it refuses to publish, how corrections are handled',
            'checklist-led: a plain checklist of sourcing and accuracy rules followed by a corrections section',
        );
        $about_pick = $about_styles[ ( $attempt - 1 + wp_rand( 0, 3 ) ) % count( $about_styles ) ];
        $edit_pick  = $edit_styles[ ( $attempt - 1 + wp_rand( 0, 2 ) ) % count( $edit_styles ) ];
        $seed       = wp_generate_password( 8, false, false );

        $system = 'You are a senior editorial copywriter. Write grounded, natural human prose for ONE specific website. '
            . 'STRICT TARGET LANGUAGE AND SCRIPT: ' . self::lang_name( $lang ) . '. '
            . 'Never use these words/phrases: delve, tapestry, realm, seamless, vibrant, embark, ever-evolving, unlock, game-changer, cutting-edge, testament, elevate, unleash, "in today\'s fast-paced", "welcome to". '
            . 'NEVER invent facts: no degrees, employers, awards, certifications, years in business, team size, statistics, street addresses or phone numbers. '
            . 'Do not claim expert, medical, legal or financial review unless the owner facts say so. '
            . 'Output ONLY one valid JSON object.';

        $retry = '';
        if ( $attempt > 1 ) {
            $retry = "\nIMPORTANT: the previous draft overlapped about " . round( $prev * 100 ) . '% with ' . ( '' !== $prev_with ? 'the site ' . $prev_with : 'existing pages' ) . '. Change structure, headings, sentence openings and vocabulary completely.';
        }

        $part = sanitize_key( self::post( 'part', 'all' ) );
        $ctx_block = "Site details:\n"
            . "- Site: {$site} ({$domain})\n- Niche: {$niche_label}\n- Angle: {$angle}\n- Audience: {$aud}\n- Country/region: {$country}\n"
            . "- Lead editor: {$author} ({$role})\n- Contact email: {$email}\n"
            . '- Owner facts (true; use them, add nothing beyond them): ' . ( '' !== $facts ? $facts : 'none' ) . "\n"
            . "- Variation seed: {$seed}{$retry}\n\n";

        if ( 'about' === $part ) {
            $prompt = $ctx_block
                . "Write ONE authentic, natural human-sounding About Us page.\n"
                . "Structure: {$about_pick}.\n"
                . "Length: 220-290 words. Use ONLY <h2>, <p>, <ul>, <li>, <strong> tags. Mention {$email} naturally.\n\n"
                . "Return ONLY valid JSON: {\"about_html\":\"\"}";
            $data = UASK_AI_Writer::chat_json( $provider, $key, $model, $system, $prompt, 650, 25 );
            if ( is_wp_error( $data ) ) {
                wp_send_json_error( array( 'message' => $data->get_error_message() ) );
            }
            $about = preg_replace( '#</?h1[^>]*>#i', '', wp_kses_post( (string) ( $data['about_html'] ?? '' ) ) );
            if ( self::words_count( wp_strip_all_tags( $about ) ) < 90 ) {
                $offline = UASK_Niche_Blueprints::build_offline_pages( array(
                    'language'      => $lang,
                    'niche'         => $niche,
                    'custom_niche'  => $custom,
                    'site_name'     => $site,
                    'domain'        => $domain,
                    'email'         => $email,
                    'sub_angle'     => $angle,
                    'audience'      => $aud ? $aud : 'everyday readers seeking clear practical guides',
                    'country'       => $country ? $country : 'international readers',
                    'author_name'   => $author,
                    'author_role'   => $role,
                    'selected_cats' => array_slice( $cats, 0, 5 ),
                    'copy_variant'  => 0,
                ) );
                $about = $offline['pages']['about-us']['content'] ?? $about;
            }
            wp_send_json_success( array(
                'part'       => 'about',
                'about_html' => $about,
            ) );
        }

        if ( 'editorial_cats' === $part ) {
            $prompt = $ctx_block
                . "Write Editorial Policy, Contact Intro, and select 5 or 6 best-fit categories.\n"
                . "Structure for editorial_html: {$edit_pick}.\n"
                . "Length: editorial_html 170-230 words, contact_intro_html 2 short <p>. Use only <h2>, <p>, <ul>, <li>, <strong> tags. Mention {$email}.\n\n"
                . "From this numbered category list choose 5 or 6 index numbers, and write 1 short sentence per chosen index in target language:\n"
                . implode( "\n", $cat_lines ) . "\n\n"
                . "Return ONLY valid JSON: {\"editorial_html\":\"\",\"contact_intro_html\":\"\",\"category_indexes\":[0,1,2,3,4],\"category_descriptions\":{\"0\":\"sentence\"}}";
            $data = UASK_AI_Writer::chat_json( $provider, $key, $model, $system, $prompt, 780, 25 );
        } else {
            $prompt = $ctx_block
                . "Structure for about_html: {$about_pick}.\nStructure for editorial_html: {$edit_pick}.\n"
                . "Length: about_html 220-280 words, editorial_html 170-220 words, contact_intro_html 2 short <p>. Use only <h2>, <p>, <ul>, <li>, <strong> tags. Mention {$email} naturally.\n\n"
                . "From this numbered category list choose the 5 or 6 that best fit the angle (index numbers only), then write one specific sentence for each chosen category in the target language:\n"
                . implode( "\n", $cat_lines ) . "\n\n"
                . "Return exactly: {\"about_html\":\"\",\"editorial_html\":\"\",\"contact_intro_html\":\"\",\"category_indexes\":[0,1,2,3,4],\"category_descriptions\":{\"0\":\"sentence\"}}";
            $data = UASK_AI_Writer::chat_json( $provider, $key, $model, $system, $prompt, 950, 25 );
        }
        if ( is_wp_error( $data ) ) {
            wp_send_json_error( array( 'message' => $data->get_error_message() ) );
        }

        $pages = array(
            'about'     => 'editorial_cats' === $part ? preg_replace( '#</?h1[^>]*>#i', '', wp_kses_post( (string) self::post( 'about_html', '' ) ) ) : wp_kses_post( (string) ( $data['about_html'] ?? '' ) ),
            'editorial' => wp_kses_post( (string) ( $data['editorial_html'] ?? '' ) ),
            'contact'   => wp_kses_post( (string) ( $data['contact_intro_html'] ?? '' ) ),
        );
        foreach ( $pages as $k => $html ) {
            $pages[ $k ] = preg_replace( '#</?h1[^>]*>#i', '', $html );
        }

        $idx = array();
        foreach ( (array) ( $data['category_indexes'] ?? array() ) as $i ) {
            $i = (int) $i;
            if ( $i >= 0 && $i < $count && ! in_array( $i, $idx, true ) ) {
                $idx[] = $i;
            }
        }
        if ( count( $idx ) < 4 ) {
            $idx = array_slice( range( 0, max( 0, $count - 1 ) ), 0, 5 );
        }
        $idx = array_slice( $idx, 0, 6 );

        $descs = array();
        $raw_d = is_array( $data['category_descriptions'] ?? null ) ? $data['category_descriptions'] : array();
        $default_descs = array_values( UASK_Languages::category_catalog( $niche, $lang, $custom ) );
        foreach ( $idx as $i ) {
            $text = sanitize_text_field( (string) ( $raw_d[ (string) $i ] ?? ( $raw_d[ $i ] ?? '' ) ) );
            if ( '' === $text && isset( $default_descs[ $i ] ) ) {
                $text = (string) $default_descs[ $i ]; // Blueprint description when the model skipped one.
            }
            $descs[ (string) $i ] = $text;
        }

        // Duplicate-content guard & context assembly:
        $selected = array();
        foreach ( $idx as $i ) {
            $selected[] = $cats[ $i ];
        }
        $ctx = array(
            'language'      => $lang,
            'niche'         => $niche,
            'custom_niche'  => $custom,
            'site_name'     => $site,
            'domain'        => $domain,
            'email'         => $email,
            'sub_angle'     => $angle,
            'audience'      => $aud ? $aud : 'everyday readers seeking clear practical guides',
            'country'       => $country ? $country : 'international readers',
            'author_name'   => $author,
            'author_role'   => $role,
            'selected_cats' => $selected,
        );

        $offline = UASK_Niche_Blueprints::build_offline_pages( $ctx + array( 'copy_variant' => 0 ) );

        // If AI returned thin or interrupted copy, fallback gracefully to offline blueprint rather than breaking setup:
        if ( self::words_count( wp_strip_all_tags( $pages['about'] ) ) < 120 && ! empty( $offline['pages']['about-us']['content'] ) ) {
            $pages['about'] = $offline['pages']['about-us']['content'];
        }
        if ( self::words_count( wp_strip_all_tags( $pages['editorial'] ) ) < 90 && ! empty( $offline['pages']['editorial-policy']['content'] ) ) {
            $pages['editorial'] = $offline['pages']['editorial-policy']['content'];
        }
        if ( empty( trim( wp_strip_all_tags( $pages['contact'] ) ) ) && ! empty( $offline['pages']['contact-us']['content'] ) ) {
            $pages['contact'] = $offline['pages']['contact-us']['content'];
        }

        $base  = class_exists( 'UASK_Similarity' ) ? UASK_Similarity::baseline_report( $pages, $ctx ) : array( 'max' => 0.0 );
        $final = ( $attempt >= 3 );
        $hub   = class_exists( 'UASK_Similarity' ) ? UASK_Similarity::hub_report( $pages, $domain, false ) : array( 'max' => 0.0, 'mode' => 'off', 'message' => '', 'with' => '' );
        $max   = max( (float) ( $base['max'] ?? 0 ), (float) ( $hub['max'] ?? 0 ) );
        $threshold = defined( 'UASK_Similarity::THRESHOLD' ) ? UASK_Similarity::THRESHOLD : 0.30;
        $ok    = $max < $threshold;
        if ( ( $ok || $final ) && 'off' !== ( $hub['mode'] ?? 'off' ) && 'remote-error' !== ( $hub['mode'] ?? 'off' ) && class_exists( 'UASK_Similarity' ) ) {
            UASK_Similarity::hub_report( $pages, $domain, true ); // Commit fingerprints.
        }

        wp_send_json_success( array(
            'about_html'            => $pages['about'],
            'editorial_html'        => $pages['editorial'],
            'contact_intro_html'    => $pages['contact'],
            'disclaimer_html'       => $offline['pages']['disclaimer']['content'] ?? '',
            'category_indexes'      => $idx,
            'category_labels' => $cats,
            'category_descriptions' => $descs,
            'similarity'            => array(
                'ok'        => $ok,
                'max'       => round( $max, 3 ),
                'baseline'  => $base['max'],
                'hub'       => $hub['max'],
                'hub_mode'  => $hub['mode'],
                'hub_note'  => $hub['message'],
                'with'      => $hub['with'],
                'threshold' => $threshold,
                'attempt'   => $attempt,
            ),
        ) );
    }
}
