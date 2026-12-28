<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Full-Screen Modern SaaS Onboarding Studio (Astra / Kadence / Merlin WP style)
 * guiding Theme + Child Theme, Identity & Brand Logo, Design Studio, Niches, Pages & AI, and AdSense Launch.
 */
class UASK_Setup_Wizard {

    /**
     * Hook wizard handlers and AJAX actions.
     */
    public static function init() {
        add_action( 'admin_post_uask_run_setup', array( __CLASS__, 'handle_run_setup' ) );
        add_action( 'wp_ajax_uask_generate_preview', array( __CLASS__, 'ajax_generate_preview' ) );
        add_action( 'wp_ajax_uask_preview_logo', array( __CLASS__, 'ajax_preview_logo' ) );
        add_action( 'wp_ajax_uask_launch_step', array( __CLASS__, 'ajax_launch_step' ) );
        add_action( 'wp_ajax_uask_install_rec_plugin', array( __CLASS__, 'ajax_install_rec_plugin' ) );
    }

    /**
     * Whitelisted WordPress.org companion plugins offered optionally in Setup Wizard Step 6.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function get_recommended_plugins() {
        $srv_sw = sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ?? '' ) );
        $is_ls  = ( false !== stripos( $srv_sw, 'LiteSpeed' ) ) || ! empty( $_SERVER['X-LSCACHE'] ) || ! empty( $_SERVER['LSWS_EDITION'] );
        return array(
            'litespeed-cache' => array(
                'file'    => 'litespeed-cache/litespeed-cache.php',
                'name'    => 'LiteSpeed Cache' . ( $is_ls ? ' (LiteSpeed Host Detected)' : ' (LiteSpeed Hosts Only)' ),
                'desc'    => 'Fast HTML page cache for LiteSpeed/OpenLiteSpeed hosts (auto-ticked only on LiteSpeed servers; keep CSS/JS combine, WebP, and /ads.txt caching OFF).',
                'default' => $is_ls,
            ),
            'fluent-smtp' => array(
                'file'    => 'fluent-smtp/fluent-smtp.php',
                'name'    => 'FluentSMTP',
                'desc'    => 'Ensures Contact Us form replies and site emails land in Inbox via SMTP / Cloudflare Routing.',
                'default' => true,
            ),
            'google-site-kit' => array(
                'file'    => 'google-site-kit/google-site-kit.php',
                'name'    => 'Site Kit by Google (Optional)',
                'desc'    => 'Shows Analytics & Search Console graphs inside WP Admin (optional; UASK auto-detects & yields tags cleanly).',
                'default' => false,
            ),
        );
    }

    /**
     * AJAX: Safely install and activate one whitelisted WordPress.org companion plugin.
     */
    public static function ajax_install_rec_plugin() {
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );
        if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized: plugin install capability required.' ), 403 );
        }

        $slug  = sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) );
        $rec   = self::get_recommended_plugins();
        if ( '' === $slug || ! isset( $rec[ $slug ] ) ) {
            wp_send_json_error( array( 'message' => 'Unknown or non-whitelisted plugin slug.' ), 400 );
        }

        $meta = $rec[ $slug ];
        $file = $meta['file'];

        if ( ! function_exists( 'get_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( is_plugin_active( $file ) ) {
            wp_send_json_success( array( 'slug' => $slug, 'status' => 'active', 'message' => $meta['name'] . ' is already active.' ) );
        }

        $installed = get_plugins();
        if ( isset( $installed[ $file ] ) || ( defined( 'WP_PLUGIN_DIR' ) && file_exists( WP_PLUGIN_DIR . '/' . $file ) ) ) {
            $act = activate_plugin( $file, '', false, true );
            if ( is_wp_error( $act ) ) {
                wp_send_json_error( array( 'message' => $meta['name'] . ': ' . $act->get_error_message() ) );
            }
            wp_send_json_success( array( 'slug' => $slug, 'status' => 'active', 'message' => $meta['name'] . ' activated.' ) );
        }

        if ( ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) || ( function_exists( 'wp_is_file_mod_allowed' ) && ! wp_is_file_mod_allowed( 'can_install_plugin' ) ) ) {
            wp_send_json_error( array( 'message' => 'File modifications are disabled (DISALLOW_FILE_MODS) — install ' . $meta['name'] . ' manually.' ) );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/misc.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        $api = plugins_api( 'plugin_information', array(
            'slug'   => $slug,
            'fields' => array( 'sections' => false, 'tested' => false, 'requires' => false, 'rating' => false, 'downloaded' => false, 'last_updated' => false ),
        ) );
        if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
            $msg = is_wp_error( $api ) ? $api->get_error_message() : 'Download package unavailable from WordPress.org.';
            wp_send_json_error( array( 'message' => $meta['name'] . ': ' . $msg ) );
        }

        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 60 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
        }
        WP_Filesystem();
        $skin     = new Automatic_Upgrader_Skin();
        $upgrader = new Plugin_Upgrader( $skin );
        ob_start();
        $res = $upgrader->install( $api->download_link );
        ob_end_clean();

        if ( is_wp_error( $res ) || ! $res ) {
            $skin_errs = ( method_exists( $skin, 'get_errors' ) && is_wp_error( $skin->get_errors() ) && $skin->get_errors()->has_errors() )
                ? $skin->get_errors()->get_error_message()
                : '';
            $err_msg = is_wp_error( $res )
                ? $res->get_error_message()
                : ( '' !== $skin_errs ? $skin_errs : 'Could not unpack plugin ZIP on this server (check folder permissions / FS_METHOD).' );
            wp_send_json_error( array( 'message' => $meta['name'] . ': ' . $err_msg ) );
        }

        $target_file = $upgrader->plugin_info() ?: $file;
        $act         = activate_plugin( $target_file, '', false, true );
        if ( is_wp_error( $act ) ) {
            wp_send_json_error( array( 'message' => $meta['name'] . ' installed, activation failed: ' . $act->get_error_message() ) );
        }

        wp_send_json_success( array( 'slug' => $slug, 'status' => 'active', 'message' => $meta['name'] . ' installed & activated!' ) );
    }

    /**
     * Normalize Latin person names to clean Title Case (e.g. "Farooq mirza" -> "Farooq Mirza")
     * without altering intentionally mixed names (like McDonald) or non-Latin scripts.
     *
     * @param string $name Raw author name.
     * @return string Normalized name.
     */
    public static function normalize_person_name( $name ) {
        $clean = preg_replace( '/\s+/u', ' ', trim( sanitize_text_field( (string) $name ) ) );
        if ( '' === $clean || ( preg_match( '/[^\x00-\x7F]/', $clean ) && ! preg_match( '/[A-Za-z]/', $clean ) ) ) {
            return $clean;
        }
        $parts = explode( ' ', $clean );
        foreach ( $parts as &$part ) {
            $len = strlen( $part );
            if ( $len > 0 && ( preg_match( '/^[a-z]+$/', $part ) || preg_match( '/^[A-Z]{2,}$/', $part ) ) ) {
                $part = ucfirst( strtolower( $part ) );
            } elseif ( preg_match( '/^[a-z]/', $part ) ) {
                $part = ucfirst( $part );
            }
        }
        return implode( ' ', $parts );
    }

    /**
     * Auto-derive Target Reader Audience from Niche and Primary Region/Country from Selected Language.
     *
     * @param string $niche        Niche slug.
     * @param string $custom_niche Custom niche label if $niche === 'custom'.
     * @param string $sub_angle    Optional focus angle.
     * @param string $language     Language code ('en', 'it', 'de', etc.).
     * @return array{audience:string,country:string}
     */
    public static function derive_audience_and_country( $niche, $custom_niche, $sub_angle, $language ) {
        $lang_regions = array(
            'en' => 'Worldwide Top Countries (United States, United Kingdom, Canada, Australia)',
            'it' => 'Italy',
            'de' => 'Germany, Austria & Switzerland',
            'fr' => 'France, Canada & Francophone Readers',
            'es' => 'Spain & Latin America',
            'pt' => 'Brazil & Portugal',
            'tr' => 'Turkey',
            'id' => 'Indonesia',
            'ar' => 'Middle East & Arab Region',
            'ur' => 'Pakistan & Urdu Readers',
        );
        $country = $lang_regions[ sanitize_key( $language ) ] ?? 'Worldwide Readers';

        $niche_audiences = array(
            'technology'  => 'everyday tech users, learners, and smart buyers seeking clear practical guides',
            'finance'     => 'everyday savers, households, and earners building practical financial habits',
            'health'      => 'health-conscious readers looking for realistic everyday wellness habits',
            'food'        => 'home cooks and busy families searching for reliable everyday recipes',
            'education'   => 'students, learners, and educators seeking step-by-step study skills',
            'business'    => 'small business owners, freelancers, and remote teams streamlining daily work',
            'travel'      => 'independent travelers planning practical routes, budgets, and local stays',
            'lifestyle'   => 'everyday readers creating calmer daily routines and organized living spaces',
            'gardening'   => 'home gardeners growing healthy indoor and backyard plants',
            'news'        => 'engaged readers looking for clear context behind everyday developments',
            'automotive'  => 'car owners and everyday drivers researching maintenance and practical ownership',
            'real-estate' => 'homebuyers, renters, and property owners making informed decisions',
            'gaming'      => 'PC and console gamers looking for setup tips, performance guides, and honest picks',
        );
        $n_key    = sanitize_key( $niche );
        $audience = $niche_audiences[ $n_key ] ?? '';
        if ( '' === $audience ) {
            $topic    = '' !== trim( (string) $custom_niche ) ? trim( (string) $custom_niche ) : 'this topic';
            $audience = "everyday readers interested in {$topic} seeking clear practical guides";
        }
        if ( '' !== trim( (string) $sub_angle ) ) {
            $audience .= ' focused on ' . trim( (string) $sub_angle );
        }
        return array(
            'audience' => $audience,
            'country'  => $country,
        );
    }

    /**
     * AJAX: Generate editable preview copy (either Offline Blueprint Variant or Groq/Gemini/OpenAI).
     */
    public static function ajax_generate_preview() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );

        $mode         = sanitize_key( wp_unslash( $_POST['mode'] ?? 'offline' ) );
        $language     = sanitize_key( wp_unslash( $_POST['language'] ?? 'en' ) );
        $langs        = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        $niche = sanitize_key( wp_unslash( $_POST['niche'] ?? 'technology' ) );
        if ( ! isset( $langs[ $language ] ) ) {
            wp_send_json_error( array( 'message' => 'Select a supported website language.' ) );
        }
        $custom_niche = sanitize_text_field( wp_unslash( $_POST['custom_niche'] ?? '' ) );
        $site_name    = sanitize_text_field( wp_unslash( $_POST['site_name'] ?? get_bloginfo( 'name' ) ) );
        $domain       = sanitize_text_field( wp_unslash( $_POST['domain'] ?? wp_parse_url( home_url(), PHP_URL_HOST ) ) );
        $email        = sanitize_email( wp_unslash( $_POST['email'] ?? ( get_option( 'ap_public_contact_email', '' ) ?: get_option( 'admin_email' ) ) ) );
        $sub_angle    = sanitize_text_field( wp_unslash( $_POST['sub_angle'] ?? '' ) );
        $derived      = self::derive_audience_and_country( $niche, $custom_niche, $sub_angle, $language );
        $audience_in  = trim( sanitize_text_field( wp_unslash( $_POST['audience'] ?? '' ) ) );
        $country_in   = trim( sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ) );
        $audience     = '' !== $audience_in ? $audience_in : $derived['audience'];
        $country      = '' !== $country_in ? $country_in : $derived['country'];
        $author_raw   = trim( (string) wp_unslash( $_POST['author_name'] ?? '' ) );
        $author_name  = '' !== $author_raw ? self::normalize_person_name( $author_raw ) : self::resolve_editorial_team_name( $site_name );
        $author_role  = sanitize_text_field( wp_unslash( $_POST['author_role'] ?? 'Managing Editor' ) );
        $variant      = absint( $_POST['copy_variant'] ?? 0 );
        $cats_raw     = sanitize_text_field( wp_unslash( $_POST['categories_csv'] ?? '' ) );
        $selected = array_values( array_filter( array_map( 'trim', preg_split( '/[,،]/u', $cats_raw ) ) ) );
        if ( 'custom' === $niche && '' === trim( $custom_niche ) ) {
            wp_send_json_error( array( 'message' => 'Enter your Custom topic to preview pages.' ) );
        }

        $tf_preview = array();
        if ( isset( $_POST['trust_facts'] ) && is_array( $_POST['trust_facts'] ) ) {
            $tf_preview = array_map( static function ( $v ) { return is_scalar( $v ) ? wp_unslash( $v ) : ''; }, $_POST['trust_facts'] );
        } elseif ( class_exists( 'UASK_Trust_Pages' ) ) {
            $tf_preview = UASK_Trust_Pages::get_facts();
        }
        $offline = UASK_Niche_Blueprints::build_offline_pages( array(
            'language'             => $language,
            'niche'                => $niche,
            'custom_niche'         => $custom_niche,
            'site_name'            => $site_name,
            'domain'               => $domain,
            'email'                => $email,
            'sub_angle'            => $sub_angle,
            'audience'             => $audience ? $audience : 'everyday readers seeking clear practical guides',
            'country'              => $country ? $country : 'international readers',
            'author_name'          => $author_name,
            'author_role'          => $author_role ? $author_role : 'Managing Editor',
            'selected_cats'        => $selected,
            'copy_variant'         => $variant,
            'entity_location'      => sanitize_text_field( wp_unslash( $_POST['entity_location'] ?? ( $_POST['publisher_location'] ?? '' ) ) ),
            'affiliate_disclosure' => ! empty( $_POST['affiliate_disclosure'] ),
            'trust_facts'          => $tf_preview,
        ) );

        if ( 'ai' === $mode ) {
            $provider = sanitize_key( wp_unslash( $_POST['ai_provider'] ?? ( $_POST['provider'] ?? 'groq' ) ) );
            $api_key  = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::resolve_api_key( wp_unslash( $_POST['ai_key'] ?? '' ), $provider ) : trim( (string) wp_unslash( $_POST['ai_key'] ?? '' ) );
            if ( '' === $api_key ) {
                wp_send_json_error( array( 'message' => sprintf( __( 'Please paste or save your %s API key first under Universal Kit -> AI & Detector APIs (or define it in wp-config.php).', 'universal-adsense-kit' ), strtoupper( $provider ) ) ) );
            }

            $niches      = UASK_Niche_Blueprints::get_niches();
            $niche_label = ( 'custom' === $niche && '' !== $custom_niche )
                ? $custom_niche
                : ( $niches[ $niche ]['label'] ?? 'General Content' );
            $chunk = sanitize_key( wp_unslash( $_POST['ai_chunk'] ?? 'all' ) );

            $ai_res = UASK_AI_Writer::generate_unique_copy( array(
                'language'           => $language,
                'provider'           => $provider,
                'api_key'            => $api_key,
                'model'              => sanitize_text_field( wp_unslash( $_POST['ai_model'] ?? '' ) ),
                'chunk'              => $chunk,
                'site_name'          => $site_name,
                'domain'             => $domain,
                'email'              => $email,
                'niche_label'        => $niche_label,
                'sub_angle'          => $sub_angle,
                'audience'           => $audience ? $audience : 'everyday readers seeking clear practical guides',
                'country'            => $country ? $country : 'international readers',
                'author_name'        => $author_name,
                'author_role'        => $author_role ? $author_role : 'Managing Editor',
                'publisher_location' => sanitize_text_field( wp_unslash( $_POST['publisher_location'] ?? '' ) ),
                'founded_year'       => sanitize_text_field( wp_unslash( $_POST['founded_year'] ?? '' ) ),
                'research_method'    => sanitize_text_field( wp_unslash( $_POST['research_method'] ?? '' ) ),
                'categories'         => $selected,
            ) );

            if ( is_wp_error( $ai_res ) ) {
                wp_send_json_error( array( 'message' => $ai_res->get_error_message() ) );
            }

            $payload = array(
                'source' => 'ai',
                'chunk'  => $chunk,
            );
            if ( 'all' === $chunk || 'meta' === $chunk ) {
                $payload['tagline']      = ! empty( $ai_res['tagline'] ) ? $ai_res['tagline'] : $offline['tagline'];
                $payload['hero_eyebrow'] = ! empty( $ai_res['hero_eyebrow'] ) ? $ai_res['hero_eyebrow'] : $offline['hero_eyebrow'];
                $payload['hero_heading'] = ! empty( $ai_res['hero_heading'] ) ? $ai_res['hero_heading'] : $offline['hero_heading'];
                $payload['hero_subtext'] = ! empty( $ai_res['hero_subtext'] ) ? $ai_res['hero_subtext'] : $offline['hero_subtext'];
                $payload['author_bio']   = ! empty( $ai_res['author_bio'] ) ? $ai_res['author_bio'] : $offline['author_bio'];
            }
            if ( 'all' === $chunk || 'about' === $chunk ) {
                $payload['about_html'] = ! empty( $ai_res['about_html'] ) ? $ai_res['about_html'] : $offline['pages']['about-us']['content'];
            }
            if ( 'all' === $chunk || 'editorial' === $chunk ) {
                $payload['editorial_html'] = ! empty( $ai_res['editorial_html'] ) ? $ai_res['editorial_html'] : $offline['pages']['editorial-policy']['content'];
            }
            if ( 'all' === $chunk || 'contact_cats' === $chunk ) {
                $payload['contact_intro_html']    = ! empty( $ai_res['contact_intro_html'] ) ? $ai_res['contact_intro_html'] : $offline['pages']['contact-us']['content'];
                $payload['disclaimer_html']       = $offline['pages']['disclaimer']['content'];
                $payload['category_descriptions'] = $ai_res['category_descriptions'] ?? array();
            }

            wp_send_json_success( $payload );
        }

        wp_send_json_success( array(
            'source'                => 'offline',
            'tagline'               => $offline['tagline'],
            'hero_eyebrow'          => $offline['hero_eyebrow'],
            'hero_heading'          => $offline['hero_heading'],
            'hero_subtext'          => $offline['hero_subtext'],
            'author_bio'            => $offline['author_bio'],
            'about_html'            => $offline['pages']['about-us']['content'],
            'editorial_html'        => $offline['pages']['editorial-policy']['content'],
            'contact_intro_html'    => $offline['pages']['contact-us']['content'],
            'disclaimer_html'       => $offline['pages']['disclaimer']['content'],
            'category_descriptions' => $offline['categories'],
        ) );
    }

    /**
     * AJAX: Live SVG logo preview inside Step 2.
     */
    public static function ajax_preview_logo() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(), 403 );
        }
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );

        $name   = sanitize_text_field( wp_unslash( $_POST['site_name'] ?? get_bloginfo( 'name' ) ) );
        $style  = sanitize_key( wp_unslash( $_POST['logo_style'] ?? 'gradient-squircle' ) );
        $icon   = sanitize_key( wp_unslash( $_POST['logo_icon'] ?? 'auto' ) );
        $niche  = sanitize_key( wp_unslash( $_POST['niche'] ?? 'technology' ) );
        $accent = sanitize_hex_color( wp_unslash( $_POST['accent'] ?? '#1d4ed8' ) ) ?: '#1d4ed8';
        $ink    = sanitize_hex_color( wp_unslash( $_POST['ink'] ?? '#0f172a' ) ) ?: '#0f172a';

        if ( 'auto' === $icon ) {
            $icon = UASK_Branding_Generator::default_icon_for_niche( $niche );
        }

        $svg = UASK_Branding_Generator::build_svg_logo( $name, $style, $accent, $ink, $icon );
        wp_send_json_success( array( 'svg' => $svg, 'icon' => $icon ) );
    }

    /**
     * Parse and validate full Setup Wizard submission cleanly for both AJAX steps and full POST fallback.
     *
     * @return array|WP_Error
     */
    private static function parse_wizard_request() {
        $site_name = sanitize_text_field( wp_unslash( $_POST['site_name'] ?? get_bloginfo( 'name' ) ) );
        $domain    = sanitize_text_field( wp_unslash( $_POST['domain'] ?? '' ) );
        $domain    = strtolower( preg_replace( '#^[a-z][a-z0-9+.-]*://#i', '', $domain ) );
        $domain    = preg_replace( '#^www\.#i', '', strtok( $domain, '/?#' ) );
        $domain    = preg_replace( '#:\d+$#', '', (string) $domain );
        if ( '' === $domain ) {
            $domain = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        }

        $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        if ( ! is_email( $email ) ) {
            return new WP_Error( 'uask_bad_email', __( 'Please enter a valid Public Contact Email (e.g. support@yourdomain.com) in Step 2.', 'universal-adsense-kit' ) );
        }

        $author_raw  = trim( (string) wp_unslash( $_POST['author_name'] ?? '' ) );
        $author_name = '' !== $author_raw ? self::normalize_person_name( $author_raw ) : self::resolve_editorial_team_name( $site_name );
        $author_role = sanitize_text_field( wp_unslash( $_POST['author_role'] ?? 'Managing Editor' ) );
        if ( '' === $author_role ) {
            $author_role = 'Managing Editor';
        }
        $author_bio   = sanitize_textarea_field( wp_unslash( $_POST['author_bio'] ?? '' ) );
        $language_pre = sanitize_key( wp_unslash( $_POST['site_language'] ?? 'en' ) );
        $niche_pre    = sanitize_key( wp_unslash( $_POST['niche'] ?? '' ) );
        $custom_pre   = sanitize_text_field( wp_unslash( $_POST['custom_niche'] ?? '' ) );
        $sub_pre      = sanitize_text_field( wp_unslash( $_POST['sub_angle'] ?? '' ) );
        $derived_req  = self::derive_audience_and_country( $niche_pre, $custom_pre, $sub_pre, $language_pre );
        $aud_in       = trim( sanitize_text_field( wp_unslash( $_POST['audience'] ?? '' ) ) );
        $ctry_in      = trim( sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ) );
        $audience     = '' !== $aud_in ? $aud_in : $derived_req['audience'];
        $country      = '' !== $ctry_in ? $ctry_in : $derived_req['country'];

        $preset_json = trim( (string) wp_unslash( $_POST['preset_import_json'] ?? '' ) );
        $imported    = array();
        if ( '' !== $preset_json ) {
            $decoded = json_decode( $preset_json, true );
            if ( is_array( $decoded ) ) {
                $imported = $decoded;
            }
        }

        $niche        = sanitize_key( wp_unslash( $_POST['niche'] ?? ( $imported['niche'] ?? '' ) ) );
        $valid_niches = UASK_Niche_Blueprints::get_niches();
        if ( '' === $niche || ! isset( $valid_niches[ $niche ] ) ) {
            return new WP_Error( 'uask_no_niche', __( 'Please choose a Primary Niche and 4-6 categories in Step 4 before launching.', 'universal-adsense-kit' ) );
        }

        $language     = sanitize_key( wp_unslash( $_POST['site_language'] ?? 'en' ) );
        $supported_ls = UASK_Languages::get_supported_languages();
        if ( ! isset( $supported_ls[ $language ] ) ) {
            return new WP_Error( 'uask_bad_language', 'Select a supported website language. Setup is incomplete.' );
        }

        $raw_pub = trim( (string) wp_unslash( $_POST['adsense_pub_id'] ?? '' ) );
        $norm_pub = UASK_AdSense_SEO::normalize_pub_id( sanitize_text_field( $raw_pub ) );
        if ( '' !== $raw_pub && '' === $norm_pub ) {
            return new WP_Error( 'uask_bad_pub', __( 'Invalid AdSense Publisher ID format. Expected pub- followed by 16 digits (e.g. pub-1234567890123456), or leave blank for now.', 'universal-adsense-kit' ) );
        }

        $use_cf7_requested = ! empty( $_POST['use_cf7_instead'] );
        $has_cf7_plugin    = class_exists( 'WPCF7' ) || defined( 'WPCF7_VERSION' );
        if ( $use_cf7_requested && ! $has_cf7_plugin ) {
            return new WP_Error( 'uask_no_cf7', __( 'Contact Form 7 plugin is not installed/active. Uncheck "Use Contact Form 7" in Step 6 or install Contact Form 7 first.', 'universal-adsense-kit' ) );
        }

        $custom_niche = sanitize_text_field( wp_unslash( $_POST['custom_niche'] ?? '' ) );
        $sub_angle    = sanitize_text_field( wp_unslash( $_POST['sub_angle'] ?? '' ) );
        $copy_variant = absint( $_POST['copy_variant'] ?? 0 );

        $catalog = UASK_Languages::category_catalog( $niche, $language, $custom_niche );
        if ( ! $catalog ) {
            return new WP_Error( 'uask_no_topics', 'Enter a specific Custom topic and review categories in Step 4.' );
        }
        $selected = (array) wp_unslash( $_POST['selected_cats'] ?? array() );
        $labels = array();
        foreach ( $selected as $label ) {
            $label = UASK_Languages::clean_label( $label );
            if ( ! isset( $catalog[ $label ] ) ) {
                return new WP_Error( 'uask_old_topics', 'Category choices changed. Review Step 4 or add a manual label.' );
            }
            $labels[] = $label;
        }
        $manual = wp_unslash( $_POST['custom_cats_csv'] ?? '' );
        $labels = array_merge( $labels, preg_split( '/[,،]/u', is_string( $manual ) ? $manual : '' ) );
        $unique = array();
        foreach ( $labels as $label ) {
            $label = UASK_Languages::clean_label( $label );
            $key = UASK_Languages::label_key( $label );
            if ( '' === $key || isset( $unique[ $key ] ) ) { continue; }
            if ( ! preg_match( '/[\p{L}\p{N}]/u', $label ) || preg_match( '/^.{201}/us', $label ) ) {
                return new WP_Error( 'uask_bad_label', 'Use a category name with letters or digits and at most 200 characters.' );
            }
            $unique[ $key ] = $label;
        }
        $all_cats = array_values( $unique );
        if ( count( $all_cats ) < 4 || count( $all_cats ) > 6 ) {
            return new WP_Error( 'uask_topic_count', 'Select 4–6 distinct categories in Step 4. Repeated names count once.' );
        }

        $entity_location      = sanitize_text_field( wp_unslash( $_POST['entity_location'] ?? '' ) );
        $affiliate_disclosure = ! empty( $_POST['affiliate_disclosure'] ) ? 1 : 0;
        $specialization_id    = sanitize_key( wp_unslash( $_POST['specialization_id'] ?? '' ) );
        $target_regions       = sanitize_key( wp_unslash( $_POST['target_regions'] ?? '' ) );
        $currency_in          = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) wp_unslash( $_POST['currency'] ?? '' ) ) );
        $units_in             = sanitize_key( wp_unslash( $_POST['units'] ?? '' ) );
        $knowledge_level      = sanitize_key( wp_unslash( $_POST['knowledge_level'] ?? 'beginner' ) );
        $reader_problem       = sanitize_textarea_field( wp_unslash( $_POST['reader_problem'] ?? '' ) );
        $expertise_in         = sanitize_textarea_field( wp_unslash( $_POST['expertise'] ?? '' ) );
        $evidence_available   = sanitize_textarea_field( wp_unslash( $_POST['evidence_available'] ?? '' ) );
        $evidence_limits      = sanitize_textarea_field( wp_unslash( $_POST['evidence_limits'] ?? '' ) );
        $restricted_topics    = sanitize_textarea_field( wp_unslash( $_POST['restricted_topics'] ?? '' ) );
        $short_title          = sanitize_text_field( wp_unslash( $_POST['short_title'] ?? '' ) );
        $tone_in              = sanitize_text_field( wp_unslash( $_POST['tone'] ?? '' ) );
        $locked_fields        = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['locked_fields'] ?? array() ) ) ) ) );
        $has_exp_rev          = isset( $_POST['expected_profile_revision'] ) && '' !== trim( (string) wp_unslash( $_POST['expected_profile_revision'] ) );
        $exp_rev              = $has_exp_rev ? absint( wp_unslash( $_POST['expected_profile_revision'] ) ) : null;
        $topic_target_count   = max( 30, min( 42, absint( $_POST['topic_target_count'] ?? 36 ) ) );

        $trust_facts = array();
        if ( isset( $_POST['trust_facts'] ) && is_array( $_POST['trust_facts'] ) ) {
            $trust_facts = array_map( static function ( $v ) { return is_scalar( $v ) ? wp_unslash( $v ) : ''; }, $_POST['trust_facts'] );
        } elseif ( class_exists( 'UASK_Trust_Pages' ) ) {
            $trust_facts = UASK_Trust_Pages::get_facts();
        }
        if ( $affiliate_disclosure ) {
            $trust_facts['has_affiliate'] = 1;
        }
        if ( '' !== $entity_location && empty( $trust_facts['operating_location'] ) ) {
            $trust_facts['operating_location'] = $entity_location;
        }

        $offline = UASK_Niche_Blueprints::build_offline_pages( array(
            'language'             => $language,
            'niche'                => $niche,
            'custom_niche'         => $custom_niche,
            'site_name'            => $site_name,
            'domain'               => $domain,
            'email'                => $email,
            'sub_angle'            => $sub_angle,
            'audience'             => $audience,
            'country'              => $country,
            'author_name'          => $author_name,
            'author_role'          => $author_role,
            'selected_cats'        => $all_cats,
            'copy_variant'         => $copy_variant,
            'use_cf7'              => $use_cf7_requested,
            'cf7_shortcode'        => sanitize_text_field( wp_unslash( $_POST['cf7_shortcode'] ?? '' ) ),
            'entity_location'      => $entity_location,
            'affiliate_disclosure' => (bool) $affiliate_disclosure,
            'trust_facts'          => $trust_facts,
        ) );

        $raw_tag     = trim( sanitize_text_field( wp_unslash( $_POST['tagline'] ?? '' ) ) );
        $raw_eyebrow = trim( sanitize_text_field( wp_unslash( $_POST['hero_eyebrow'] ?? '' ) ) );
        $raw_heading = trim( sanitize_text_field( wp_unslash( $_POST['hero_heading'] ?? '' ) ) );
        $raw_subtext = trim( sanitize_text_field( wp_unslash( $_POST['hero_subtext'] ?? '' ) ) );

        return array(
            'site_name'                => $site_name,
            'domain'                   => $domain,
            'email'                    => $email,
            'author_name'              => $author_name,
            'author_role'              => $author_role,
            'author_bio'               => $author_bio,
            'audience'                 => $audience,
            'country'                  => $country,
            'imported'                 => $imported,
            'niche'                    => $niche,
            'language'                 => $language,
            'custom_niche'             => $custom_niche,
            'sub_angle'                => $sub_angle,
            'copy_variant'             => $copy_variant,
            'all_cats'                 => $all_cats,
            'offline'                  => $offline,
            'tagline'                  => '' !== $raw_tag ? $raw_tag : $offline['tagline'],
            'hero_eyebrow'             => '' !== $raw_eyebrow ? $raw_eyebrow : $offline['hero_eyebrow'],
            'hero_heading'             => '' !== $raw_heading ? $raw_heading : $offline['hero_heading'],
            'hero_subtext'             => '' !== $raw_subtext ? $raw_subtext : $offline['hero_subtext'],
            'norm_pub'                 => $norm_pub,
            'use_cf7'                  => $use_cf7_requested,
            'cf7_shortcode'            => sanitize_text_field( wp_unslash( $_POST['cf7_shortcode'] ?? '' ) ),
            'entity_location'          => $entity_location,
            'affiliate_disclosure'     => $affiliate_disclosure,
            'overwrite_existing_pages' => ! empty( $_POST['overwrite_existing_pages'] ),
            'cleanup_defaults'         => ! empty( $_POST['cleanup_defaults'] ),
            'enable_child_theme'       => ! empty( $_POST['enable_child_theme'] ),
            'skip_theme_install'       => ! empty( $_POST['skip_theme_install'] ),
            'starter_mode'             => sanitize_key( wp_unslash( $_POST['starter_post_mode'] ?? ( ! empty( $_POST['create_showcase_draft'] ) ? 'draft' : 'none' ) ) ),
            'specialization_id'        => $specialization_id,
            'target_regions'           => $target_regions,
            'currency'                 => $currency_in,
            'units'                    => $units_in,
            'knowledge_level'          => $knowledge_level,
            'reader_problem'           => $reader_problem,
            'expertise'                => $expertise_in,
            'evidence_available'       => $evidence_available,
            'evidence_limits'          => $evidence_limits,
            'restricted_topics'        => $restricted_topics,
            'short_title'              => $short_title,
            'tone'                     => $tone_in,
            'locked_fields'            => $locked_fields,
            'expected_profile_revision'=> $exp_rev,
            'topic_target_count'       => $topic_target_count,
            'trust_facts'              => $trust_facts,
        );
    }

    /**
     * Match category description across exact, case-insensitive, and localized fallback maps.
     */
    private static function match_category_description( $cat_name, $ai_cat_descs, $offline_cats, $language ) {
        if ( isset( $ai_cat_descs[ $cat_name ] ) && '' !== trim( (string) $ai_cat_descs[ $cat_name ] ) ) {
            return sanitize_text_field( (string) $ai_cat_descs[ $cat_name ] );
        }
        $needle = UASK_Languages::label_key( $cat_name );
        foreach ( $ai_cat_descs as $k => $v ) {
            $norm_k = UASK_Languages::label_key( (string) $k );
            if ( $norm_k === $needle && '' !== trim( (string) $v ) ) {
                return sanitize_text_field( (string) $v );
            }
        }
        if ( isset( $offline_cats[ $cat_name ] ) && '' !== trim( (string) $offline_cats[ $cat_name ] ) ) {
            return sanitize_text_field( (string) $offline_cats[ $cat_name ] );
        }
        return class_exists( 'UASK_Languages' ) ? UASK_Languages::format_localized_category_desc( $language, $cat_name ) : '';
    }

    /**
     * Launch Phase 1: Install/activate theme (+ child theme) and clean fresh WP defaults.
     *
     * @return true|WP_Error
     */
    private static function phase_theme_and_cleanup( $req ) {
        if ( empty( $req['skip_theme_install'] ) && class_exists( 'UASK_Theme_Installer' ) ) {
            $theme_res = true;
            if ( $req['enable_child_theme'] && ! UASK_Theme_Installer::is_child_theme_active() ) {
                $theme_res = UASK_Theme_Installer::install_child_theme();
            } elseif ( ! UASK_Theme_Installer::is_theme_active() ) {
                $theme_res = UASK_Theme_Installer::install_and_activate( false );
            }
            if ( is_wp_error( $theme_res ) ) {
                return $theme_res;
            }
        }

        if ( $req['cleanup_defaults'] ) {
            $hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
            if ( $hello && current_user_can( 'delete_post', $hello->ID ) && $hello->post_title === __( 'Hello world!' ) && $hello->post_date === $hello->post_modified ) {
                wp_trash_post( $hello->ID );
            }
            $sample = get_page_by_path( 'sample-page' );
            if ( $sample && current_user_can( 'delete_post', $sample->ID ) && $sample->post_title === __( 'Sample Page' ) && $sample->post_date === $sample->post_modified ) {
                wp_trash_post( $sample->ID );
            }
            update_option( 'default_ping_status', 'closed' );

            // Preserve user widgets on reruns, including third-party theme sidebars.

            if ( '' === get_option( 'permalink_structure' ) ) {
                global $wp_rewrite;
                if ( is_object( $wp_rewrite ) && method_exists( $wp_rewrite, 'set_permalink_structure' ) ) {
                    $wp_rewrite->set_permalink_structure( '/%postname%/' );
                } else {
                    update_option( 'permalink_structure', '/%postname%/' );
                }
            }
        }
        return true;
    }

    /**
     * Match on normalized names instead of assuming that a matching slug means the same term.
     * Existing term descriptions, slugs, parents and post relationships remain editor-owned.
     */
    private static function save_categories( $req ) {
        $descs = json_decode( (string) wp_unslash( $_POST['cat_descriptions_json'] ?? '{}' ), true );
        $descs = is_array( $descs ) ? array_filter( $descs, 'is_string' ) : array();
        $terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'id=>name' ) );
        if ( is_wp_error( $terms ) ) { return $terms; }
        $known = array();
        foreach ( $terms as $id => $name ) {
            $known[ UASK_Languages::label_key( $name ) ][] = (int) $id;
        }
        $ids = array();
        foreach ( $req['all_cats'] as $name ) {
            $key = UASK_Languages::label_key( $name );
            $matches = $known[ $key ] ?? array();
            if ( count( $matches ) > 1 ) {
                return new WP_Error( 'uask_ambiguous_topic', 'Several categories match ' . $name . '. Review them in Posts before continuing.' );
            }
            if ( $matches ) {
                $ids[ $name ] = $matches[0];
                continue;
            }
            $desc = self::match_category_description( $name, $descs, $req['offline']['categories'], $req['language'] );
            $term = wp_insert_term( $name, 'category', array( 'description' => $desc ) );
            if ( is_wp_error( $term ) || empty( $term['term_id'] ) ) {
                return new WP_Error( 'uask_term_save', 'Could not create ' . $name . '. Review Posts → Categories and retry. Earlier terms are retained.' );
            }
            $ids[ $name ] = (int) $term['term_id'];
        }
        return $ids;
    }

    /**
     * Launch Phase 2. Save language, identity, author slug, branding and selected categories.
     * @return array|WP_Error Created category ID map or a recoverable error.
     */
    private static function phase_brand_and_categories( $req ) {
        $created_cat_ids = self::save_categories( $req );
        if ( is_wp_error( $created_cat_ids ) ) { return $created_cat_ids; }
        update_option( 'uask_site_language', $req['language'] );
        if ( '' !== $req['site_name'] ) {
            update_option( 'blogname', $req['site_name'] );
        }
        update_option( 'blogdescription', $req['tagline'] );
        update_option( 'ap_public_contact_email', $req['email'] );

        $all_niches  = class_exists( 'UASK_Niche_Blueprints' ) ? UASK_Niche_Blueprints::get_niches() : array();
        $niche_lbl   = ( 'custom' === $req['niche'] && '' !== $req['custom_niche'] )
            ? $req['custom_niche']
            : ( $all_niches[ $req['niche'] ]['label'] ?? $req['niche'] );
        $profile_payload = array(
            'site_name'          => $req['site_name'],
            'domain'             => $req['domain'],
            'niche'              => $req['niche'],
            'category_ids'       => array_values( $created_cat_ids ),
            'custom_niche'       => $req['custom_niche'],
            'niche_label'        => $niche_lbl,
            'sub_angle'          => $req['sub_angle'],
            'specialization_id'  => (string) ( $req['specialization_id'] ?? '' ),
            'audience'           => $req['audience'],
            'knowledge_level'    => (string) ( $req['knowledge_level'] ?? 'beginner' ),
            'country'            => $req['country'],
            'target_regions'     => (string) ( $req['target_regions'] ?? '' ),
            'language'           => $req['language'],
            'currency'           => (string) ( $req['currency'] ?? '' ),
            'units'              => (string) ( $req['units'] ?? '' ),
            'tagline'            => $req['tagline'],
            'short_title'        => (string) ( $req['short_title'] ?? '' ),
            'tone'               => (string) ( $req['tone'] ?? '' ),
            'author_name'        => $req['author_name'],
            'author_role'        => $req['author_role'],
            'locked_fields'      => (array) ( $req['locked_fields'] ?? array() ),
            'reader_problem'     => (string) ( $req['reader_problem'] ?? '' ),
            'expertise'          => (string) ( $req['expertise'] ?? '' ),
            'evidence_available' => (string) ( $req['evidence_available'] ?? '' ),
            'evidence_limits'    => (string) ( $req['evidence_limits'] ?? '' ),
            'restricted_topics'  => (string) ( $req['restricted_topics'] ?? '' ),
        );
        if ( class_exists( 'UASK_Site_Profile' ) ) {
            $saved_profile = UASK_Site_Profile::save( $profile_payload, $req['expected_profile_revision'] ?? null, 'wizard' );
            if ( is_wp_error( $saved_profile ) ) {
                return $saved_profile;
            }
            if ( class_exists( 'UASK_Topic_Planner' ) ) {
                $plan = UASK_Topic_Planner::build_plan( $saved_profile, $req['all_cats'], (int) ( $req['topic_target_count'] ?? 36 ) );
                UASK_Topic_Planner::save_plan( $plan );
            }
        } else {
            update_option( 'uask_site_profile', $profile_payload, false );
        }

        $uid = get_current_user_id();
        if ( $uid > 0 ) {
            if ( '' !== $req['author_name'] ) {
                $name_parts   = preg_split( '/\s+/', trim( $req['author_name'] ), 2 );
                $new_nicename = sanitize_title( $req['author_name'] );
                $user_args    = array(
                    'ID'           => $uid,
                    'display_name' => $req['author_name'],
                    'nickname'     => $req['author_name'],
                    'description'  => $req['author_bio'] ? $req['author_bio'] : $req['offline']['author_bio'],
                );
                if ( ! empty( $name_parts[0] ) && false === stripos( $req['author_name'], 'editorial team' ) ) {
                    $user_args['first_name'] = $name_parts[0];
                    $user_args['last_name']  = $name_parts[1] ?? '';
                }
                if ( '' !== $new_nicename && ! in_array( $new_nicename, array( 'admin', 'administrator', 'user', 'root' ), true ) ) {
                    $existing_slug_user         = get_user_by( 'slug', $new_nicename );
                    $user_args['user_nicename'] = ( ! $existing_slug_user || (int) $existing_slug_user->ID === (int) $uid )
                        ? $new_nicename
                        : $new_nicename . '-' . (int) $uid;
                }
                wp_update_user( $user_args );
                clean_user_cache( $uid );
            } elseif ( '' !== $req['author_bio'] ) {
                wp_update_user( array( 'ID' => $uid, 'description' => $req['author_bio'] ) );
                clean_user_cache( $uid );
            }
            update_user_meta( $uid, 'uask_author_role', $req['author_role'] );
        }

        $imported   = $req['imported'];
        $hdr_legacy = array( 'left-inline' => 'newsfy-topbar', 'centered' => 'broadsheet-masthead', 'minimal' => 'newsfy-slim' );
        $ftr_legacy = array( 'three-col' => 'kicker-dark', 'two-col' => 'editorial-white', 'centered' => 'maktub-light' );
        $raw_hdr    = sanitize_key( wp_unslash( $_POST['header_style'] ?? ( $imported['design']['header_style'] ?? 'newsfy-topbar' ) ) );
        $raw_ftr    = sanitize_key( wp_unslash( $_POST['footer_style'] ?? ( $imported['design']['footer_style'] ?? 'kicker-dark' ) ) );

        $use_custom_acc = ! empty( $_POST['use_custom_accent'] );
        $custom_accent  = $use_custom_acc
            ? ( sanitize_hex_color( wp_unslash( $_POST['custom_accent'] ?? '' ) ) ?: '' )
            : ( sanitize_hex_color( (string) ( $imported['design']['custom_accent'] ?? '' ) ) ?: '' );
        if ( '' !== $custom_accent && function_exists( 'ap_ensure_aa_accent' ) ) {
            $custom_accent = ap_ensure_aa_accent( $custom_accent );
        }

        $prev_design = get_option( 'uask_design_settings', array() );
        $prev_design = is_array( $prev_design ) ? $prev_design : array();
        $site_prof   = (array) get_option( 'uask_site_profile', array() );
        $prof_rev    = (int) ( $site_prof['profile_revision'] ?? 0 );
        $locked_arr  = array_map( 'strval', (array) ( $site_prof['locked_fields'] ?? array() ) );
        $design = array(
            'design_skin'          => sanitize_key( wp_unslash( $_POST['design_skin'] ?? ( $imported['design']['design_skin'] ?? ( $prev_design['design_skin'] ?? 'clean-editorial' ) ) ) ),
            'home_layout'          => sanitize_key( wp_unslash( $_POST['home_layout'] ?? ( $imported['design']['home_layout'] ?? ( $prev_design['home_layout'] ?? 'magazine' ) ) ) ),
            'article_layout'       => sanitize_key( wp_unslash( $_POST['article_layout'] ?? ( $imported['design']['article_layout'] ?? ( $prev_design['article_layout'] ?? 'standard' ) ) ) ),
            'archive_layout'       => sanitize_key( wp_unslash( $_POST['archive_layout'] ?? ( $imported['design']['archive_layout'] ?? ( $prev_design['archive_layout'] ?? 'auto' ) ) ) ),
            'reading_width'        => sanitize_key( wp_unslash( $_POST['reading_width'] ?? ( $imported['design']['reading_width'] ?? ( $prev_design['reading_width'] ?? 'standard' ) ) ) ),
            'type_scale'           => sanitize_key( wp_unslash( $_POST['type_scale'] ?? ( $imported['design']['type_scale'] ?? ( $prev_design['type_scale'] ?? 'balanced' ) ) ) ),
            'card_shape'           => sanitize_key( wp_unslash( $_POST['card_shape'] ?? ( $imported['design']['card_shape'] ?? ( $prev_design['card_shape'] ?? 'rounded' ) ) ) ),
            'author_box_style'     => sanitize_key( wp_unslash( $_POST['author_box_style'] ?? ( $imported['design']['author_box_style'] ?? ( $prev_design['author_box_style'] ?? 'card' ) ) ) ),
            'toc_style'            => sanitize_key( wp_unslash( $_POST['toc_style'] ?? ( $imported['design']['toc_style'] ?? ( $prev_design['toc_style'] ?? 'box' ) ) ) ),
            'related_style'        => sanitize_key( wp_unslash( $_POST['related_style'] ?? ( $imported['design']['related_style'] ?? ( $prev_design['related_style'] ?? 'grid-3' ) ) ) ),
            'header_style'         => ( $prof_rev > 0 && in_array( 'header_style', $locked_arr, true ) && ! empty( $prev_design['header_style'] ) ) ? $prev_design['header_style'] : ( $hdr_legacy[ $raw_hdr ] ?? $raw_hdr ),
            'sticky_header'        => ! empty( $_POST['sticky_header'] ) ? 1 : 0,
            'show_header_tagline'  => ! empty( $_POST['show_header_tagline'] ) ? 1 : 0,
            'palette'              => ( $prof_rev > 0 && in_array( 'palette', $locked_arr, true ) && ! empty( $prev_design['palette'] ) ) ? $prev_design['palette'] : sanitize_key( wp_unslash( $_POST['palette'] ?? ( $imported['design']['palette'] ?? ( $prev_design['palette'] ?? 'ocean-editorial' ) ) ) ),
            'custom_accent'        => ( $prof_rev > 0 && in_array( 'custom_accent', $locked_arr, true ) && isset( $prev_design['custom_accent'] ) ) ? (string) $prev_design['custom_accent'] : $custom_accent,
            'font_preset'          => sanitize_key( wp_unslash( $_POST['font_preset'] ?? ( $imported['design']['font_preset'] ?? ( $prev_design['font_preset'] ?? 'modern-sans' ) ) ) ),
            'card_style'           => sanitize_key( wp_unslash( $_POST['card_style'] ?? ( $imported['design']['card_style'] ?? ( $prev_design['card_style'] ?? 'elevated' ) ) ) ),
            'aspect_ratio'         => sanitize_text_field( wp_unslash( $_POST['aspect_ratio'] ?? ( $prev_design['aspect_ratio'] ?? '16 / 9' ) ) ),
            'footer_style'         => ( $prof_rev > 0 && in_array( 'footer_style', $locked_arr, true ) && ! empty( $prev_design['footer_style'] ) ) ? $prev_design['footer_style'] : ( $ftr_legacy[ $raw_ftr ] ?? $raw_ftr ),
            'show_hero'            => ! empty( $_POST['show_hero'] ) ? 1 : 0,
            'hero_eyebrow'         => $req['hero_eyebrow'],
            'hero_heading'         => $req['hero_heading'],
            'hero_subtext'         => $req['hero_subtext'],
            'auto_hide_empty_cats' => ! empty( $_POST['auto_hide_empty_cats'] ) ? 1 : 0,
            'show_breadcrumbs'     => isset( $prev_design['show_breadcrumbs'] ) ? (int) $prev_design['show_breadcrumbs'] : 1,
            'show_toc'             => isset( $prev_design['show_toc'] ) ? (int) $prev_design['show_toc'] : 1,
            'show_author_box'      => isset( $prev_design['show_author_box'] ) ? (int) $prev_design['show_author_box'] : 1,
            'show_related_posts'   => isset( $prev_design['show_related_posts'] ) ? (int) $prev_design['show_related_posts'] : 1,
            'show_share_links'     => isset( $prev_design['show_share_links'] ) ? (int) $prev_design['show_share_links'] : 1,
            'thin_cat_threshold'   => isset( $prev_design['thin_cat_threshold'] ) ? (int) $prev_design['thin_cat_threshold'] : 3,
            'cookie_notice'        => 0,
            'use_google_cmp'       => 1,
            'contact_email'        => $req['email'],
        );
        update_option( 'uask_design_settings', $design );

        $custom_upload_id = absint( $_POST['custom_logo_upload_id'] ?? 0 );
        if ( ! empty( $_POST['generate_brand_assets'] ) || $custom_upload_id > 0 ) {
            $logo_style = sanitize_key( wp_unslash( $_POST['logo_style'] ?? 'gradient-squircle' ) );
            $logo_icon  = sanitize_key( wp_unslash( $_POST['logo_icon'] ?? 'auto' ) );
            if ( 'auto' === $logo_icon ) {
                $logo_icon = UASK_Branding_Generator::default_icon_for_niche( $req['niche'] );
            }
            $palette_map = array(
                'ocean-editorial'  => array( '#1d4ed8', '#0f172a' ),
                'emerald-trust'    => array( '#047857', '#111827' ),
                'burgundy-classic' => array( '#9f1239', '#1c1917' ),
                'indigo-tech'      => array( '#4338ca', '#0f172a' ),
                'amber-warm'       => array( '#b45309', '#18181b' ),
                'teal-modern'      => array( '#0f766e', '#0f172a' ),
            );
            if ( function_exists( 'ap_get_palettes' ) ) {
                foreach ( ap_get_palettes() as $pk => $pv ) {
                    $palette_map[ $pk ] = array( (string) ( $pv['accent'] ?? '#1d4ed8' ), (string) ( $pv['ink'] ?? '#0f172a' ) );
                }
            }
            $pair     = $palette_map[ $design['palette'] ] ?? array( '#1d4ed8', '#0f172a' );
            $accent   = $design['custom_accent'] ? $design['custom_accent'] : $pair[0];
            $fav_b64  = trim( (string) wp_unslash( $_POST['generated_favicon_png_b64'] ?? '' ) );
            $word_b64 = trim( (string) wp_unslash( $_POST['generated_logo_png_b64'] ?? '' ) );
            $use_png  = ! empty( $_POST['attach_png_logo'] );
            UASK_Branding_Generator::apply_brand_assets( $req['site_name'], $logo_style, $accent, $pair[1], $logo_icon, $fav_b64, $word_b64, $use_png, $custom_upload_id );
        }

        if ( $req['cleanup_defaults'] && ! empty( $created_cat_ids ) ) {
            $new_default_cat = (int) reset( $created_cat_ids );
            update_option( 'default_category', $new_default_cat );
            $uncat = get_category_by_slug( 'uncategorized' );
            if ( $uncat && ! is_wp_error( $uncat ) && 0 === (int) $uncat->count && (int) $uncat->term_id !== $new_default_cat ) {
                if ( function_exists( 'wp_delete_category' ) ) {
                    wp_delete_category( (int) $uncat->term_id );
                } else {
                    wp_delete_term( (int) $uncat->term_id, 'category' );
                }
            }
        }

        return $created_cat_ids;
    }

    /**
     * Launch Phase 3: Create non-overwriting Pages, clean 4-item Header Menu (with Topics dropdown), AdSense/SEO & flush rewrites.
     */
    private static function phase_pages_menus_and_seo( $req, $created_cat_ids ) {
        // Persist indexing toggles BEFORE inserting/publishing foundation pages so disabled IndexNow does not fire during Launch.
        if ( isset( $_POST['allow_search_indexing_present'] ) ) {
            update_option( 'blog_public', ! empty( $_POST['allow_search_indexing'] ) ? 1 : 0 );
        }
        update_option( 'uask_indexnow_enabled', ! empty( $_POST['indexnow_enabled'] ) ? 1 : 0 );

        $offline           = $req['offline'];
        $page_status       = ! empty( $_POST['publish_pages'] ) ? 'publish' : 'draft';
        $chosen_pages      = array_map( 'sanitize_key', (array) wp_unslash( $_POST['create_pages'] ?? array_keys( $offline['pages'] ) ) );
        $custom_about      = wp_kses_post( wp_unslash( $_POST['preview_about_html'] ?? '' ) );
        $custom_editorial  = wp_kses_post( wp_unslash( $_POST['preview_editorial_html'] ?? '' ) );
        $custom_contact    = wp_kses_post( wp_unslash( $_POST['preview_contact_html'] ?? '' ) );
        $custom_disclaimer = wp_kses_post( wp_unslash( $_POST['preview_disclaimer_html'] ?? '' ) );

        $page_ids = array();
        foreach ( $offline['pages'] as $slug => $pdata ) {
            if ( ! in_array( $slug, $chosen_pages, true ) ) {
                continue;
            }
            $existing = get_page_by_path( $slug );
            if ( $existing && ! $req['overwrite_existing_pages'] ) {
                // Protect already-existing pages & statuses from accidental wipe on wizard re-run.
                $page_ids[ $slug ] = (int) $existing->ID;
                continue;
            }

            if ( ! current_user_can( $existing ? 'edit_post' : 'edit_pages', $existing ? $existing->ID : 0 )
                || ( 'publish' === $page_status && ! current_user_can( 'publish_pages' ) ) ) {
                return new WP_Error( 'uask_page_permission', 'Cannot save the selected page ' . $slug . '. Check page permissions.' );
            }
            $content = $pdata['content'];
            if ( 'about-us' === $slug && '' !== trim( $custom_about ) ) {
                $content = $custom_about;
            } elseif ( 'editorial-policy' === $slug && '' !== trim( $custom_editorial ) ) {
                $content = $custom_editorial;
            } elseif ( 'contact-us' === $slug && '' !== trim( $custom_contact ) ) {
                $content = $custom_contact;
                if ( false === strpos( $content, '[uask_contact_form]' ) && false === strpos( $content, '[contact-form-7' ) ) {
                    $sc       = ( $req['use_cf7'] && '' !== $req['cf7_shortcode'] ) ? $req['cf7_shortcode'] : '[uask_contact_form]';
                    $content .= "\n\n" . $sc;
                }
            } elseif ( 'disclaimer' === $slug && '' !== trim( $custom_disclaimer ) ) {
                $content = $custom_disclaimer;
            }

            $post_arr = array(
                'post_title'   => $pdata['title'],
                'post_name'    => $slug,
                'post_content' => $content,
                'post_status'  => $page_status,
                'post_type'    => 'page',
            );
            if ( $existing ) {
                $post_arr['ID'] = $existing->ID;
                $pid            = wp_update_post( wp_slash( $post_arr ), true );
            } else {
                $pid = wp_insert_post( wp_slash( $post_arr ), true );
            }
            if ( is_wp_error( $pid ) ) {
                return $pid;
            }
            $page_ids[ $slug ] = (int) $pid;
        }

        // Keep the role when an editor later translates or renames a page.
        update_option( 'uask_trust_page_ids', array_replace( (array) get_option( 'uask_trust_page_ids', array() ), $page_ids ), false );
        if ( class_exists( 'UASK_Trust_Pages' ) && ! empty( $req['trust_facts'] ) ) {
            UASK_Trust_Pages::save_facts( (array) $req['trust_facts'] );
        }

        // Primary Header Menu: crisp 4-item bar -> Home + Topics (dropdown of selected categories) + About + Contact.
        $ui_loc     = UASK_Languages::get_strings_for( $req['language'] );
        $primary_id = self::ensure_menu( 'Primary Navigation' );
        if ( $primary_id ) {
            $existing_items = wp_get_nav_menu_items( $primary_id );
            if ( ! empty( $existing_items ) && (int) get_option( 'uask_managed_primary_menu_id', 0 ) === $primary_id ) {
                foreach ( $existing_items as $old_item ) {
                    wp_delete_post( (int) $old_item->ID, true );
                }
                $existing_items = array();
            }
            if ( empty( $existing_items ) ) {
                update_option( 'uask_managed_primary_menu_id', $primary_id );
                wp_update_nav_menu_item( $primary_id, 0, array(
                    'menu-item-title'  => $ui_loc['home'],
                    'menu-item-url'    => home_url( '/' ),
                    'menu-item-type'   => 'custom',
                    'menu-item-status' => 'publish',
                ) );
                if ( ! empty( $created_cat_ids ) ) {
                    $topics_parent_id = wp_update_nav_menu_item( $primary_id, 0, array(
                        'menu-item-title'  => $ui_loc['topics'] ?? 'Topics',
                        'menu-item-url'    => '#topics',
                        'menu-item-type'   => 'custom',
                        'menu-item-status' => 'publish',
                    ) );
                    if ( $topics_parent_id && ! is_wp_error( $topics_parent_id ) ) {
                        foreach ( $created_cat_ids as $cname => $cid ) {
                            wp_update_nav_menu_item( $primary_id, 0, array(
                                'menu-item-title'     => $cname,
                                'menu-item-object'    => 'category',
                                'menu-item-object-id' => $cid,
                                'menu-item-parent-id' => (int) $topics_parent_id,
                                'menu-item-type'      => 'taxonomy',
                                'menu-item-status'    => 'publish',
                            ) );
                        }
                    }
                }
                foreach ( array( 'about-us' => $ui_loc['about'], 'contact-us' => $ui_loc['contact'] ) as $pslug => $plabel ) {
                    if ( ! empty( $page_ids[ $pslug ] ) ) {
                        wp_update_nav_menu_item( $primary_id, 0, array(
                            'menu-item-title'     => $plabel,
                            'menu-item-object'    => 'page',
                            'menu-item-object-id' => $page_ids[ $pslug ],
                            'menu-item-type'      => 'post_type',
                            'menu-item-status'    => 'publish',
                        ) );
                    }
                }
            }
        }

        $footer_id = self::ensure_menu( 'Footer Legal Menu' );
        if ( $footer_id ) {
            $existing_footer = wp_get_nav_menu_items( $footer_id );
            if ( empty( $existing_footer ) ) {
                foreach ( $offline['pages'] as $pslug => $pdata ) {
                    if ( ! empty( $page_ids[ $pslug ] ) ) {
                        wp_update_nav_menu_item( $footer_id, 0, array(
                            'menu-item-title'     => $pdata['title'],
                            'menu-item-object'    => 'page',
                            'menu-item-object-id' => $page_ids[ $pslug ],
                            'menu-item-type'      => 'post_type',
                            'menu-item-status'    => 'publish',
                        ) );
                    }
                }
            }
        }

        $locs = get_theme_mod( 'nav_menu_locations' );
        if ( ! is_array( $locs ) ) {
            $locs = array();
        }
        if ( $primary_id ) {
            $locs['primary'] = $primary_id;
        }
        if ( $footer_id ) {
            $locs['footer'] = $footer_id;
        }
        set_theme_mod( 'nav_menu_locations', $locs );

        $clean_tok   = function ( $raw ) {
            return method_exists( 'UASK_AdSense_SEO', 'clean_verification_token' )
                ? UASK_AdSense_SEO::clean_verification_token( $raw )
                : sanitize_text_field( (string) $raw );
        };
        $seo_current = UASK_AdSense_SEO::get_settings();
        $seo_new     = array_merge(
            $seo_current,
            array(
                'adsense_pub_id'        => $req['norm_pub'],
                'enable_auto_ads'       => ! empty( $_POST['enable_auto_ads'] ) ? 1 : 0,
                'gsc_verification'      => $clean_tok( wp_unslash( $_POST['gsc_verification'] ?? ( $seo_current['gsc_verification'] ?? '' ) ) ),
                'bing_verification'     => $clean_tok( wp_unslash( $_POST['bing_verification'] ?? ( $seo_current['bing_verification'] ?? '' ) ) ),
                'ga4_measurement_id'    => strtoupper( sanitize_text_field( wp_unslash( $_POST['ga4_measurement_id'] ?? ( $seo_current['ga4_measurement_id'] ?? '' ) ) ) ),
                'enable_schema'         => ! empty( $_POST['enable_schema'] ) ? 1 : 0,
                'enable_meta_og'        => ! empty( $_POST['enable_meta_og'] ) ? 1 : 0,
                'noindex_thin_archives' => ! empty( $_POST['noindex_thin_archives'] ) ? 1 : 0,
                'redirect_attachments'  => ! empty( $_POST['redirect_attachments'] ) ? 1 : 0,
                'trim_wp_bloat'         => ! empty( $_POST['trim_wp_bloat'] ) ? 1 : 0,
                'disable_pingbacks'     => $req['cleanup_defaults'] ? 1 : 0,
                'use_cf7_instead'       => $req['use_cf7'] ? 1 : 0,
                'cf7_shortcode'         => $req['cf7_shortcode'],
                'public_contact_email'  => $req['email'],
                'forward_email'         => sanitize_email( wp_unslash( $_POST['forward_email'] ?? '' ) ),
                'local_city_region'     => ! empty( $req['entity_location'] ) ? $req['entity_location'] : ( $seo_current['local_city_region'] ?? '' ),
                'skip_theme_install'    => ! empty( $req['skip_theme_install'] ) ? 1 : 0,
            )
        );
        update_option( 'uask_seo_settings', $seo_new );
        UASK_AdSense_SEO::sync_ads_txt_file( $seo_new );
        update_option( 'uask_setup_complete', array(
            'niche'     => $req['niche'],
            'sub_angle' => $req['sub_angle'],
            'domain'    => $req['domain'],
            'completed' => current_time( 'mysql' ),
        ), false );
        delete_transient( 'uask_ads_txt_probe' );
        delete_transient( 'uask_bot_parity_probe' );
        delete_transient( 'uask_ext_net_probe' );
        flush_rewrite_rules();
    }

    /**
     * Launch Phase 4 (Isolated Optional Step): Create Starter Post safely AFTER core setup + rewrite flush finish.
     */
    private static function phase_optional_starter_post( $req, $created_cat_ids ) {
        $starter_mode = $req['starter_mode'] ?? 'none';
        if ( ! in_array( $starter_mode, array( 'draft', 'publish' ), true ) || ! method_exists( 'UASK_Niche_Blueprints', 'build_showcase_draft_post' ) ) {
            return array( 'created' => false );
        }

        $stop = static function ( $message ) {
            return array( 'created' => false, 'warning' => $message );
        };
        if ( ! current_user_can( 'edit_posts' ) ) {
            return $stop( 'Starter skipped. Check post permissions.' );
        }
        // One starter per site brief. Never rewrite an existing post, even our own draft.
        $key = hash( 'sha256', wp_json_encode( array( $req['niche'], $req['custom_niche'], $req['language'], $req['sub_angle'] ) ) );
        $saved = get_posts( array( 'post_type' => 'post', 'post_status' => array_keys( get_post_stati() ),
            'meta_key' => '_uask_starter_origin', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids' ) );
        if ( $saved ) {
            return $stop( 'Starter already exists. Review post #' . (int) $saved[0] . '. No changes made.' );
        }
        $first_cat_name = ! empty( $created_cat_ids ) ? (string) array_key_first( $created_cat_ids ) : '';
        $first_cat_id   = ! empty( $created_cat_ids ) ? (int) reset( $created_cat_ids ) : 0;
        $starter_ai_prv = sanitize_key( wp_unslash( $_POST['starter_ai_provider'] ?? 'groq' ) );
        $starter_ai_key = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::resolve_api_key( wp_unslash( $_POST['starter_ai_key'] ?? '' ), $starter_ai_prv ) : trim( (string) wp_unslash( $_POST['starter_ai_key'] ?? '' ) );
        $starter_ai_mdl = sanitize_text_field( wp_unslash( $_POST['starter_ai_model'] ?? '' ) );

        $draft = null;
        if ( ! empty( $_POST['starter_use_ai'] ) && '' !== $starter_ai_key && class_exists( 'UASK_AI_Writer' ) ) {
            $niches      = UASK_Niche_Blueprints::get_niches();
            $niche_label = ( 'custom' === $req['niche'] && '' !== $req['custom_niche'] ) ? $req['custom_niche'] : ( $niches[ $req['niche'] ]['label'] ?? 'General Content' );
            $ai_post     = UASK_AI_Writer::generate_starter_article( array(
                'provider'    => $starter_ai_prv,
                'api_key'     => $starter_ai_key,
                'model'       => $starter_ai_mdl,
                'site_name'   => $req['site_name'],
                'niche_label' => $niche_label,
                'sub_angle'   => $req['sub_angle'] ? $req['sub_angle'] : $niche_label,
                'primary_cat' => $first_cat_name ? $first_cat_name : $niche_label,
                'language'    => $req['language'],
            ) );
            if ( is_array( $ai_post ) && ! empty( $ai_post['content'] ) ) {
                $draft = $ai_post;
            }
        }

        if ( ! is_array( $draft ) && ! empty( $_POST['starter_use_ai'] ) ) {
            return $stop( 'AI starter failed or credentials are unavailable. No fallback was created. Check the provider and retry.' );
        }
        if ( ! is_array( $draft ) ) {
            $draft = UASK_Niche_Blueprints::build_showcase_draft_post( array(
                'language'     => $req['language'],
                'niche'        => $req['niche'],
                'custom_niche' => $req['custom_niche'],
                'site_name'    => $req['site_name'],
                'sub_angle'    => $req['sub_angle'],
                'primary_cat'  => $first_cat_name,
            ) );
        }

        $title = sanitize_text_field( $draft['title'] ?? '' );
        $slug  = sanitize_title( $draft['slug'] ?? '' );
        $body  = wp_kses_post( $draft['content'] ?? '' );
        if ( '' === $title || '' === $slug || '' === trim( wp_strip_all_tags( $body ) ) ) {
            return $stop( 'Starter output was empty or invalid. Nothing was saved.' );
        }
        if ( get_page_by_path( $slug, OBJECT, array( 'post', 'page', 'attachment' ) ) ) {
            return $stop( 'Starter skipped because the slug is already in use. Existing content was preserved.' );
        }
        // Create privately first, then review and publish in the editor. Old publish requests follow the same rule.
        $args = array(
            'post_title' => $title, 'post_name' => $slug, 'post_content' => $body,
            'post_excerpt' => sanitize_text_field( $draft['excerpt'] ?? '' ),
            'post_status' => 'draft', 'post_type' => 'post',
            'post_category' => $first_cat_id > 0 ? array( $first_cat_id ) : array(),
            'meta_input' => array( '_uask_starter_origin' => $key ),
        );
        $id = wp_insert_post( wp_slash( $args ), true );
        if ( is_wp_error( $id ) || ! $id ) {
            return $stop( 'Starter could not be saved. Check Posts and database access before retrying.' );
        }
        $post = get_post( $id );
        if ( ! $post || 'post' !== $post->post_type || 'draft' !== $post->post_status ||
            $title !== $post->post_title || $body !== $post->post_content || $slug !== $post->post_name ||
            $key !== get_post_meta( $id, '_uask_starter_origin', true ) ) {
            return $stop( 'Starter save could not be verified. Inspect post #' . (int) $id . ' before retrying.' );
        }
        return array( 'created' => true, 'id' => (int) $id, 'status' => 'draft',
            'message' => 'Starter saved as draft #' . (int) $id . '. Review it in Posts before publishing.' );
    }

    /**
     * AJAX: Execute Launch in short chunked steps (preventing 30s timeout & isolating optional starter AI).
     */
    public static function ajax_launch_step() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );

        $phase = sanitize_key( wp_unslash( $_POST['launch_phase'] ?? '1' ) );
        $req   = self::parse_wizard_request();
        if ( is_wp_error( $req ) ) {
            wp_send_json_error( array( 'message' => $req->get_error_message() ) );
        }

        $uid      = get_current_user_id();
        $cat_k    = 'uask_launch_cats_' . $uid;
        $cat_opt  = 'uask_launch_cats_opt_' . $uid;

        if ( '1' === $phase ) {
            $res = self::phase_theme_and_cleanup( $req );
            if ( is_wp_error( $res ) ) {
                wp_send_json_error( array( 'message' => $res->get_error_message() ) );
            }
            wp_send_json_success( array( 'progress' => 25, 'message' => 'Theme activated & default WP junk cleaned.' ) );
        }

        if ( '2' === $phase ) {
            $cats = self::phase_brand_and_categories( $req );
            if ( is_wp_error( $cats ) ) { wp_send_json_error( array( 'message' => $cats->get_error_message() ) ); }
            set_transient( $cat_k, $cats, 600 );
            update_option( $cat_opt, $cats, false );
            wp_send_json_success( array(
                'progress'        => 55,
                'created_cat_ids' => $cats,
                'message'         => 'Identity, Design System & ' . count( $cats ) . ' categories saved.',
            ) );
        }

        // Use only the current operator's saved phase 2 IDs, never arbitrary IDs sent by a browser.
        $resolve_cats = static function () use ( $cat_k, $cat_opt, $req ) {
            $ids = get_option( $cat_opt, array() ) ?: get_transient( $cat_k );
            if ( ! is_array( $ids ) || array_map( 'strval', array_keys( $ids ) ) !== $req['all_cats']
                || UASK_Languages::current_lang() !== $req['language'] ) {
                wp_send_json_error( array( 'message' => 'Setup choices changed. Restart launch to verify category IDs.' ) );
            }
            foreach ( $ids as $name => $id ) {
                $term = get_term( (int) $id, 'category' );
                if ( ! $term || is_wp_error( $term ) || UASK_Languages::label_key( $term->name ) !== UASK_Languages::label_key( (string) $name ) ) {
                    wp_send_json_error( array( 'message' => 'A selected category changed. Review your categories and restart launch.' ) );
                }
            }
            return $ids;
        };

        if ( '3' === $phase ) {
            $cats = $resolve_cats();
            $result = self::phase_pages_menus_and_seo( $req, $cats );
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            }
            wp_send_json_success( array( 'progress' => 85, 'message' => 'Pages, Topics menu, SEO & ads.txt flushed cleanly.' ) );
        }

        if ( '4' === $phase ) {
            $cats        = $resolve_cats();
            $starter_res = self::phase_optional_starter_post( $req, $cats );
            delete_transient( $cat_k );
            delete_option( $cat_opt );

            $ads_probe = null;
            if ( '' !== $req['norm_pub'] && method_exists( 'UASK_AdSense_SEO', 'probe_ads_txt_endpoint' ) ) {
                $ads_probe = UASK_AdSense_SEO::probe_ads_txt_endpoint();
                set_transient( 'uask_ads_txt_probe', $ads_probe, 120 );
            }

            wp_send_json_success( array(
                'progress'    => 100,
                'starter'     => $starter_res,
                'ads_probe'   => $ads_probe,
                'home_url'    => home_url( '/' ),
                'new_post_url'=> admin_url( 'post-new.php' ),
                'audit_url'   => add_query_arg( 'uask_setup_done', '1', admin_url( 'admin.php?page=uask-audit' ) ),
                'message'     => 'Website launch complete!',
            ) );
        }

        wp_send_json_error( array( 'message' => 'Unknown launch step.' ) );
    }

    /**
     * Fallback non-AJAX POST handler (<noscript> & automated runs) sharing exact Launch phase helpers.
     */
    public static function handle_run_setup() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_run_setup' );

        $req = self::parse_wizard_request();
        if ( is_wp_error( $req ) ) {
            wp_die(
                '<h2>' . esc_html__( 'Launch Validation Error', 'universal-adsense-kit' ) . '</h2><p>' . esc_html( $req->get_error_message() ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=universal-adsense-kit' ) ) . '">&larr; ' . esc_html__( 'Return to Setup Studio', 'universal-adsense-kit' ) . '</a></p>',
                esc_html__( 'Launch Error', 'universal-adsense-kit' ),
                array( 'response' => 400 )
            );
        }

        $theme_res = self::phase_theme_and_cleanup( $req );
        if ( is_wp_error( $theme_res ) ) {
            wp_die(
                '<h2>' . esc_html__( 'Theme Activation Failed', 'universal-adsense-kit' ) . '</h2><p>' . esc_html( $theme_res->get_error_message() ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=universal-adsense-kit' ) ) . '">&larr; ' . esc_html__( 'Return to Setup Studio', 'universal-adsense-kit' ) . '</a></p>',
                esc_html__( 'Theme Installation Error', 'universal-adsense-kit' ),
                array( 'response' => 500 )
            );
        }

        $created_cat_ids = self::phase_brand_and_categories( $req );
        if ( is_wp_error( $created_cat_ids ) ) { wp_die( esc_html( $created_cat_ids->get_error_message() ) ); }
        $result = self::phase_pages_menus_and_seo( $req, $created_cat_ids );
        if ( is_wp_error( $result ) ) {
            wp_die( esc_html( $result->get_error_message() ) );
        }
        $starter = self::phase_optional_starter_post( $req, $created_cat_ids );
        if ( ! empty( $starter['warning'] ) ) {
            wp_die( esc_html( 'Core setup finished. ' . $starter['warning'] ), '', array( 'response' => 200, 'back_link' => true ) );
        }

        wp_safe_redirect( add_query_arg( 'uask_setup_done', '1', admin_url( 'admin.php?page=uask-audit' ) ) );
        exit;
    }

    /**
     * Get or create navigation menu ID.
     */
    private static function ensure_menu( $name ) {
        $menu = wp_get_nav_menu_object( $name );
        if ( $menu && ! is_wp_error( $menu ) ) {
            return (int) $menu->term_id;
        }
        $id = wp_create_nav_menu( $name );
        return is_wp_error( $id ) ? 0 : (int) $id;
    }

    /**
     * Resolve transparent Editorial Team fallback when no real personal author name is provided.
     *
     * @param string $site_name Website display title.
     * @return string
     */
    public static function resolve_editorial_team_name( $site_name ) {
        $clean = trim( sanitize_text_field( (string) $site_name ) );
        return '' !== $clean ? $clean . ' Editorial Team' : 'Editorial Team';
    }

    /**
     * Space-separated ranked unigram dictionary for frequency-weighted domain word segmentation (wordninja style).
     * Ordered roughly from highest everyday/editorial frequency to niche-specific terms so common roots outrank fragments.
     *
     * @return string
     */
    public static function get_domain_freq_words() {
        return 'the and for you with all your our new home life time work day food tech news help guide guides how care best good real smart simple simply easy quick free health money house world family people kids baby pet pets car cars auto game games travel learn study book books make get use one two top pro club hub hubs blog blogs site web net online daily weekly today live open true bright fresh green clean pure calm clear happy modern classic urban local global '
            . 'meal meals recipe recipes cook cooking kitchen dinner lunch breakfast snack snacks dish dishes pantry taste flavor bite bites spice sweet bake bakery coffee tea chef plate table prep diet nutrition wellness fit fitness gym yoga mind body sleep skin hair natural organic vegan keto herb herbs soup salad bread cake pasta grill sauce '
            . 'finance budget cash save saving savings wealth rich invest investing stock stocks trade trading crypto coin tax taxes bank banking credit loan loans debt income profit salary retire business startup office job jobs career remote team skill skills marketing market brand shop store buy buyer deal deals price cost value review reviews compare rating choice picks check verify safe trust truth plain direct honest '
            . 'digital cloud cyber code dev software app apps mobile phone laptop desktop server hardware gadget gadgets tool tools solar energy earth eco electric repair fix fixes build craft crafts diy decor room garden gardening plant plants flower seed root leaf bloom yard lawn patio '
            . 'school exam exams test tests college course notes note lesson paper mentor coach writer write writing read readers journal times post desk express herald tribune gazette chronicle mirror observer standard digest insider report story stories facts trivia info data portal zone spot central studio lab labs works focus pulse wave peak edge core base path pathway way step steps bridge spark orbit verse pedia point line link nest '
            . 'drive motor bike bikes tire engine oil garage road trip tour camp trail hike beach map flight hotel stay city town village north south east west park '
            . 'paw paws dog dogs cat cats puppy kitten bird fish vet grooming training treat treats '
            . 'gamer gaming play player console stream esports squad '
            . 'property estate rent mortgage landlord tenant roof heat cool plumbing '
            . 'ideas idea hacks hack tricks tips tip planner plan plans project projects starter basics handbook manual checklist advisor finder helper watch '
            . 'parent parenting mom moms dad dads toddler teen senior elder holiday gift gifts party wedding photo photography camera lens video audio music film movie show art draw design print fashion style lifestyle routine morning evening weekend tidy savvy pakistan india visa govt scheme result results scholarship scholarships';
    }

    /**
     * Segment unhyphenated compound domain slugs via frequency-weighted dynamic programming (wordninja style).
     */
    private static function segment_compound_word( $token ) {
        $token = strtolower( trim( (string) $token ) );
        $len   = strlen( $token );
        if ( $len < 6 || ! preg_match( '/^[a-z]+$/', $token ) ) {
            return $token;
        }

        static $cost_map = null;
        static $max_wlen = 0;
        static $unk_base = 0.0;
        if ( null === $cost_map ) {
            $words    = preg_split( '/\s+/', trim( self::get_domain_freq_words() ), -1, PREG_SPLIT_NO_EMPTY );
            $n_words  = max( 2, count( $words ) );
            $log_n    = log( (float) $n_words );
            $cost_map = array();
            foreach ( $words as $idx => $w ) {
                if ( strlen( $w ) >= 2 && ! isset( $cost_map[ $w ] ) ) {
                    $cost_map[ $w ] = log( ( $idx + 1 ) * $log_n );
                    if ( strlen( $w ) > $max_wlen ) {
                        $max_wlen = strlen( $w );
                    }
                }
            }
            $unk_base = log( $n_words * 60.0 );
        }

        $dp    = array_fill( 0, $len + 1, null );
        $cost  = array_fill( 0, $len + 1, 1e9 );
        $cost[0] = 0.0;
        $dp[0]   = array();

        for ( $i = 1; $i <= $len; $i++ ) {
            $start = max( 0, $i - max( 18, $max_wlen ) );
            for ( $j = $start; $j < $i; $j++ ) {
                if ( null === $dp[ $j ] ) {
                    continue;
                }
                $sub     = substr( $token, $j, $i - $j );
                $sub_len = $i - $j;
                $c       = isset( $cost_map[ $sub ] )
                    ? $cost_map[ $sub ]
                    : ( $sub_len >= 3 ? ( $unk_base + $sub_len * 3.2 ) : ( $unk_base * 2.5 + $sub_len * 8.0 ) );
                $cand_cost = $cost[ $j ] + $c;
                if ( $cand_cost < $cost[ $i ] ) {
                    $cost[ $i ] = $cand_cost;
                    $dp[ $i ]   = array_merge( $dp[ $j ], array( $sub ) );
                }
            }
        }

        if ( null !== $dp[ $len ] && count( $dp[ $len ] ) >= 2 ) {
            // Avoid emitting split result if every chunk was unknown gibberish.
            $known_hits = 0;
            foreach ( $dp[ $len ] as $part ) {
                if ( isset( $cost_map[ $part ] ) ) {
                    $known_hits++;
                }
            }
            if ( $known_hits >= 1 ) {
                return implode( ' ', $dp[ $len ] );
            }
        }
        return $token;
    }

    /**
     * Derive clean Title-Case site name from domain host (e.g. familyfoodjournal.online -> Family Food Journal).
     */
    public static function suggest_site_name_from_domain( $host ) {
        $clean = preg_replace( '/^www\./i', '', strtolower( trim( (string) $host ) ) );
        $clean = preg_replace( '/\.(co\.uk|com\.pk|com\.au|co\.in|org\.uk|com|net|org|info|io|pk|in|uk|de|fr|es|it|blog|news|site|online|xyz|tech|club|store|shop|pro|me|co)$/i', '', $clean );
        $parts = explode( '.', $clean );
        $raw   = str_replace( array( '-', '_' ), ' ', $parts[0] ?? 'Editorial Site' );
        $words = array_filter( array_map( 'trim', explode( ' ', $raw ) ) );
        $out   = array();
        foreach ( $words as $w ) {
            $out[] = self::segment_compound_word( $w );
        }
        $title = ucwords( trim( implode( ' ', $out ) ) );
        return '' !== $title ? $title : 'Editorial Site';
    }

    /**
     * Render Full-Screen Merlin/Astra-Style Guided Onboarding Studio.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $theme_installed = UASK_Theme_Installer::is_theme_installed();
        $theme_active    = UASK_Theme_Installer::is_theme_active();
        $child_active    = UASK_Theme_Installer::is_child_theme_active();
        $child_installed = UASK_Theme_Installer::is_child_theme_installed();
        $theme_btn_url   = wp_nonce_url( admin_url( 'admin-post.php?action=uask_install_theme' ), 'uask_install_theme' );
        $exit_url        = class_exists( 'UASK_Readiness_Audit' ) ? admin_url( 'admin.php?page=uask-audit' ) : admin_url( 'index.php' );

        $host          = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'yourdomain.com';
        $clean_host    = preg_replace( '/^www\./i', '', $host );
        $raw_blogname  = trim( (string) get_bloginfo( 'name' ) );
        $generic_names = array( '', 'my blog', 'wordpress', 'my site', 'blog', 'just another wordpress site', 'localhost' );
        $host_slug     = preg_replace( '/[^a-z0-9]/i', '', strtolower( (string) strtok( $clean_host, '.' ) ) );
        $blog_slug     = preg_replace( '/[^a-z0-9]/i', '', strtolower( $raw_blogname ) );
        $is_squished   = ( false === strpos( $raw_blogname, ' ' ) && '' !== $host_slug && $blog_slug === $host_slug );
        $site_name     = ( in_array( strtolower( $raw_blogname ), $generic_names, true ) || $is_squished )
            ? self::suggest_site_name_from_domain( $clean_host )
            : $raw_blogname;

        $seo           = UASK_AdSense_SEO::get_settings();
        $wp_admin_mail = sanitize_email( (string) get_option( 'admin_email' ) );
        $contact_email = sanitize_email( (string) ( get_option( 'ap_public_contact_email', '' ) ?: ( $seo['public_contact_email'] ?? '' ) ) );
        if ( ! is_email( $contact_email ) || false !== strpos( $contact_email, 'example.com' ) ) {
            $contact_email = 'support@' . $clean_host;
        }

        $cur_lang    = UASK_Languages::current_lang();
        $user        = wp_get_current_user();
        $raw_author  = $user ? trim( (string) $user->display_name ) : '';
        $generic_usr = array( '', 'admin', 'administrator', 'user', 'root', 'wordpress', 'editor' );
        $author_name = ( ! in_array( strtolower( $raw_author ), $generic_usr, true ) )
            ? self::normalize_person_name( $raw_author )
            : self::resolve_editorial_team_name( $site_name );

        $niches     = UASK_Niche_Blueprints::get_niches();
        $site_prof  = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::get( true ) : array();
        $regions    = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::regions() : array();
        $all_specs  = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::specializations() : array();
        $seo_confl  = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::detect_seo_conflicts() : array();
        $brand_alts = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::brand_alternatives( array_merge( $site_prof, array( 'site_name' => $site_name ) ) ) : array();
        $locked_fs  = (array) ( $site_prof['locked_fields'] ?? array() );
        $design     = function_exists( 'ap_get_design_settings' ) ? ap_get_design_settings() : get_option( 'uask_design_settings', array() );
        $palettes   = function_exists( 'ap_get_palettes' ) ? ap_get_palettes() : array(
            'ocean-editorial'  => array( 'label' => 'Ocean Editorial', 'accent' => '#1d4ed8', 'ink' => '#0f172a' ),
            'emerald-trust'    => array( 'label' => 'Emerald Trust', 'accent' => '#047857', 'ink' => '#111827' ),
            'burgundy-classic' => array( 'label' => 'Classic Burgundy', 'accent' => '#9f1239', 'ink' => '#1c1917' ),
            'indigo-tech'      => array( 'label' => 'Indigo Tech', 'accent' => '#4338ca', 'ink' => '#0f172a' ),
            'amber-warm'       => array( 'label' => 'Warm Amber', 'accent' => '#b45309', 'ink' => '#18181b' ),
            'teal-modern'      => array( 'label' => 'Teal Modern', 'accent' => '#0f766e', 'ink' => '#0f172a' ),
        );
        $skins      = array(
            'clean-editorial'  => array( 'title' => 'Clean Editorial', 'desc' => 'Balanced magazine rhythm & airy header' ),
            'dark-newsroom'    => array( 'title' => 'Dark Newsroom', 'desc' => 'Bold dark masthead & crisp straight edges' ),
            'soft-minimal'     => array( 'title' => 'Soft Minimal', 'desc' => 'Floating soft cards & rounded pills' ),
            'broadsheet-print' => array( 'title' => 'Broadsheet Print', 'desc' => 'Classic newspaper hairline dividers' ),
            'modern-portal'    => array( 'title' => 'Modern Tech Portal', 'desc' => 'Top brand glow & structured cards' ),
            'compact-digest'   => array( 'title' => 'Compact Digest', 'desc' => 'Left sidebar flip for distinct fingerprint' ),
        );
        $layouts    = array(
            'magazine' => array( 'title' => 'Editorial Magazine', 'desc' => 'Lead hero + 2-col grid + sidebar' ),
            'grid'     => array( 'title' => 'Clean 3-Col Grid', 'desc' => 'Full-width 3-column article grid' ),
            'list'     => array( 'title' => 'Classic List Feed', 'desc' => 'Horizontal thumbnails + sidebar' ),
            'hub'      => array( 'title' => 'Topic Hub Portal', 'desc' => 'Split hero + grouped topic rows' ),
        );
        $headers    = array(
            'newsfy-topbar'       => array( 'title' => '1. Newsfy Topbar', 'desc' => 'Accent bar + links + pill CTA' ),
            'newsfy-slim'         => array( 'title' => '2. Newsfy Slim', 'desc' => 'Hairline stripe + inline nav' ),
            'saas-cta'            => array( 'title' => '3. Crisp CTA Bar', 'desc' => 'Tinted strip + solid Contact CTA' ),
            'coney-circle'        => array( 'title' => '4. Circle Search', 'desc' => 'Uppercase nav + round search' ),
            'broadsheet-masthead' => array( 'title' => '5. Broadsheet', 'desc' => 'Centered logo + double rule' ),
            'floating-pill'       => array( 'title' => '6. Floating Pill', 'desc' => 'Soft shadow container + pills' ),
            'accent-strip'        => array( 'title' => '7. Soft Nav Strip', 'desc' => 'Split masthead + light nav band' ),
            'dark-nav'            => array( 'title' => '8. Dark Nav Strip', 'desc' => 'Light logo + slate menu strip' ),
            'light-date'          => array( 'title' => '9. Crisp Masthead', 'desc' => 'Top rule + centered typography' ),
            'modern-ticker'       => array( 'title' => '10. News Ticker', 'desc' => 'Dark header + live ticker strip' ),
            'vivid-full'          => array( 'title' => '11. Solid Accent', 'desc' => 'Full accent bg + framed nav' ),
            'dark-masthead-bar'   => array( 'title' => '12. Dark Masthead', 'desc' => 'Full dark header + secondary nav' ),
            'colored-band'        => array( 'title' => '13. Accent + Dark', 'desc' => 'Vivid band + charcoal menu bar' ),
            'insider-split'       => array( 'title' => '14. Double Rule', 'desc' => 'Classic hairline + slogan tag' ),
            'search-bar-split'    => array( 'title' => '15. Inline Search', 'desc' => 'Header search input + dark bar' ),
        );
        $footers    = array(
            'kicker-dark'        => array( 'title' => '1. Kicker Dark', 'desc' => 'Charcoal 4-col + hairline base' ),
            'soledad-5col'       => array( 'title' => '2. Multi-Column', 'desc' => 'Directory columns + desk banner' ),
            'split-contrast'     => array( 'title' => '3. Split Contrast', 'desc' => 'Light / Dark / Light tri-panel' ),
            'editorial-white'    => array( 'title' => '4. Pinstripe Light', 'desc' => 'Clean white + diagonal stripe' ),
            'warm-card'          => array( 'title' => '5. Warm Sand', 'desc' => 'Editorial cream + framed CTA' ),
            'dark-overlay'       => array( 'title' => '6. Dark Textured', 'desc' => 'Deep slate 3-col + bottom bar' ),
            'newsroom-3col'      => array( 'title' => '7. Classic 3-Col', 'desc' => 'Dark newsroom + Recent Posts' ),
            'central-mega'       => array( 'title' => '8. Compact Dark', 'desc' => '2-row dark utility + links' ),
            'navy-corporate'     => array( 'title' => '9. Navy Corporate', 'desc' => 'Deep navy 3-col + contact card' ),
            'maktub-light'       => array( 'title' => '10. Accent Rule', 'desc' => 'Soft light + accented dividers' ),
            'charcoal-editorial' => array( 'title' => '11. Charcoal Desk', 'desc' => '4-col dark grid + contact desk' ),
            'veen-dot-light'     => array( 'title' => '12. Minimal Dot', 'desc' => 'Off-white + accent dot headers' ),
        );
        $logo_styles = UASK_Branding_Generator::get_styles();
        $logo_icons  = UASK_Branding_Generator::get_icons();
        ?>
        <div id="uask-wizard-overlay" class="uask-fs-canvas">
          <!-- Top Sticky Onboarding Header Bar -->
          <header class="uask-fs-header">
            <div class="uask-fs-brand">
              <span class="uask-fs-logo-mark">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
              </span>
              <div>
                <strong>AdVantage Press</strong>
                <span>Setup Studio v<?php echo esc_html( UASK_VERSION ); ?> &middot; <?php echo esc_html( $clean_host ); ?></span>
              </div>
            </div>

            <nav class="uask-stepper" aria-label="Setup Wizard Progress">
              <button type="button" class="uask-step-tab is-active" data-step="1"><span class="uask-step-num">1</span><span class="uask-step-name">Site Brief</span></button>
              <button type="button" class="uask-step-tab" data-step="2"><span class="uask-step-num">2</span><span class="uask-step-name">Brand Logo</span></button>
              <button type="button" class="uask-step-tab" data-step="3"><span class="uask-step-num">3</span><span class="uask-step-name">Design</span></button>
              <button type="button" class="uask-step-tab" data-step="4"><span class="uask-step-num">4</span><span class="uask-step-name">Topics</span></button>
              <button type="button" class="uask-step-tab" data-step="5"><span class="uask-step-num">5</span><span class="uask-step-name">Pages &amp; AI</span></button>
              <button type="button" class="uask-step-tab" data-step="6"><span class="uask-step-num">6</span><span class="uask-step-name">Launch</span></button>
            </nav>

            <a class="uask-fs-exit" href="<?php echo esc_url( $exit_url ); ?>">Exit to Dashboard &times;</a>
          </header>

          <div class="uask-progress-rail"><div id="uask-progress-fill" class="uask-progress-fill" style="width:16.66%;"></div></div>

          <!-- Centered Elevated Wizard Sheet -->
          <main class="uask-fs-main">
            <?php if ( isset( $_GET['uask_theme_ok'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
              <div class="uask-banner-msg is-ok">AdVantage Press theme installed and activated cleanly!</div>
            <?php elseif ( isset( $_GET['uask_theme_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
              <div class="uask-banner-msg is-err"><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['uask_theme_err'] ) ) ); ?></div>
            <?php endif; ?>

            <?php
            $ap_niches    = UASK_Niche_Blueprints::get_niches();
            $ap_langs     = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array( 'en' => array( 'label' => 'English' ) );
            $ap_cfg       = get_option( 'uask_autopilot_cfg', array() );
            $ap_def_prov  = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::get_default_provider() : 'cerebras';
            $ap_saved_key = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::resolve_api_key( '', $ap_def_prov ) : '';
            $ap_has_key   = ( '' !== $ap_saved_key && false === strpos( $ap_saved_key, '*' ) );
            ?>
            <form id="uask-wizard-form" class="uask-wizard-sheet" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
              <input type="hidden" name="action" value="uask_run_setup">
              <?php wp_nonce_field( 'uask_run_setup' ); ?>
              <input type="hidden" id="uask_cat_descriptions_json" name="cat_descriptions_json" value="{}">
              <input type="hidden" id="uask_starter_ai_provider" name="starter_ai_provider" value="<?php echo esc_attr( $ap_def_prov ); ?>">
              <input type="hidden" id="uask_starter_ai_key" name="starter_ai_key" value="">
              <input type="hidden" id="uask_starter_ai_model" name="starter_ai_model" value="">

              <!-- STEP 1: SITE BRIEF, AI AUTOPILOT & ADVANCED SETUP -->
              <section class="uask-step-panel is-active" data-step-panel="1">
                <div class="uask-sheet-body">
                  <div class="uask-welcome-hero">
                    <span class="uask-step-kicker">Step 1 of 6 &middot; Site Brief</span>
                    <h1>Site Brief &amp; 1-Click AI Autopilot</h1>
                    <p>Enter your site basics once here (or run AI Autopilot). Steps 2&ndash;5 stay focused on Logo, Design, Categories &amp; Page Review without asking anything twice.</p>
                    <p class="uask-req-legend">Fields marked with <span class="req">*</span> are required before moving ahead.</p>
                  </div>

                  <div class="uask-site-brief" id="uask-site-brief-card">
                    <div class="uask-detected-bar" style="margin-bottom:14px;">
                      <span><strong>Domain:</strong> <code id="uask-domain-badge"><?php echo esc_html( $clean_host ); ?></code></span>
                      <button type="button" class="uask-link-btn" id="uask-toggle-domain">Change</button>
                    </div>
                    <div id="uask-domain-edit-box" style="display:none;margin-bottom:12px;">
                      <label class="uask-field-label" for="uask_domain">Custom Domain Override</label>
                      <input class="uask-input" id="uask_domain" name="domain" value="<?php echo esc_attr( $clean_host ); ?>">
                    </div>

                    <div class="uask-grid-2">
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_site_name">Website Name <span class="req">*</span></label>
                        <input required class="uask-input" id="uask_site_name" name="site_name" value="<?php echo esc_attr( $site_name ); ?>">
                        <span class="uask-hint">Auto-segments from Domain unless edited manually. Supports full-length &amp; RTL titles.</span>
                      </div>

                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_email">Public Contact Email <span class="req">*</span></label>
                        <input required type="email" class="uask-input" id="uask_email" name="email" value="<?php echo esc_attr( $contact_email ); ?>">
                        <div class="uask-pill-row">
                          <button type="button" class="uask-chip-btn uask-email-pill" data-email-prefix="support">support@</button>
                          <button type="button" class="uask-chip-btn uask-email-pill" data-email-prefix="contact">contact@</button>
                          <button type="button" class="uask-chip-btn uask-email-pill" data-email-prefix="help">help@</button>
                          <button type="button" class="uask-chip-btn uask-email-pill" data-email-prefix="editorial">editorial@</button>
                        </div>
                        <span class="uask-hint">Shown publicly on Contact &amp; Footer (WP Admin Email <code><?php echo esc_html( $wp_admin_mail ); ?></code> stays untouched).</span>
                      </div>

                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_site_language">Website Language <span class="req">*</span></label>
                        <select id="uask_site_language" name="site_language" class="uask-select">
                          <?php foreach ( $ap_langs as $lcode => $lmeta ) : ?>
                            <option value="<?php echo esc_attr( $lcode ); ?>" <?php selected( $cur_lang, $lcode ); ?>><?php echo esc_html( $lmeta['label'] ?? $lcode ); ?></option>
                          <?php endforeach; ?>
                        </select>
                        <div class="uask-policy-note">
                    The setup screen stays in English. Review existing pages, menus and article language after switching. Use native script for Urdu.
                        </div>
                      </div>

                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_niche">Primary Niche <span class="req">*</span> <small style="font-weight:400;color:#64748b;">(Leave blank for AI auto-detect in Autopilot)</small></label>
                        <select id="uask_niche" name="niche" class="uask-select" required>
                          <option value="">&mdash; Auto-detect via AI or Select Niche &mdash;</option>
                          <?php foreach ( $niches as $key => $cfg ) : ?>
                            <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $cfg['label'] ); ?></option>
                          <?php endforeach; ?>
                        </select>
                        <div id="uask-niche-risk-badge" class="uask-hint" style="margin-top:6px;display:none;padding:6px 10px;border-radius:6px;font-weight:600;"></div>
                      </div>

                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_sub_angle">Specific Sub-Angle (Optional)</label>
                        <input class="uask-input" id="uask_sub_angle" name="sub_angle" placeholder="e.g. Budget 30-minute family meals &amp; pantry guides">
                      </div>

                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_entity_location">Operating City / Country (Optional)</label>
                        <input class="uask-input" id="uask_entity_location" name="entity_location" value="<?php echo esc_attr( $seo['local_city_region'] ?? '' ); ?>" placeholder="e.g. Austin, Texas, US (shown in About/Contact &amp; Schema)">
                      </div>

                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_author_name">Author / Editorial Name <span class="req">*</span></label>
                        <div style="display:flex;gap:8px;">
                          <input required class="uask-input" id="uask_author_name" name="author_name" value="<?php echo esc_attr( $author_name ); ?>" placeholder="Leave blank for '{Site} Editorial Team'">
                          <button type="button" class="uask-btn uask-btn-outline" id="uask-random-author-btn" title="Optional pen-name suggestion">&#127922; Suggest</button>
                        </div>
                        <span class="uask-hint">Defaults cleanly to <strong>{Site} Editorial Team</strong> unless you enter your real name (never use <code>admin</code> or fake credentials).</span>
                      </div>

                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_author_role">Editorial Role / Byline Title <span class="req">*</span></label>
                        <input required class="uask-input" id="uask_author_role" name="author_role" list="uask_role_presets" value="Managing Editor" placeholder="e.g. Managing Editor, Tech Reviewer, Editorial Desk">
                        <datalist id="uask_role_presets">
                          <option value="Managing Editor">
                          <option value="Senior Editor">
                          <option value="Lead Researcher">
                          <option value="Editorial Team">
                          <option value="Staff Writer">
                        </datalist>
                      </div>
                    </div>

                    <div id="uask_custom_niche_row" class="uask-field-group" style="display:none;margin-top:10px;">
                      <label class="uask-field-label" for="uask_custom_niche">Custom Niche Name <span class="req">*</span></label>
                      <input class="uask-input" id="uask_custom_niche" name="custom_niche" placeholder="e.g. Solar Energy, Pet Care, Photography">
                    </div>

                    <div class="uask-field-group" style="margin-top:10px;">
                      <label class="uask-field-label" for="uask_ap_facts">Verified Site Facts / How Guides Are Checked (Optional)</label>
                      <textarea id="uask_ap_facts" class="uask-input" rows="2" placeholder="e.g. Based in Austin, launched in 2026, focuses on hands-on 30-minute recipe tests. Only enter true facts &mdash; AI writes strictly from your details."></textarea>
                    </div>

                    <input type="hidden" id="uask_expected_profile_revision" name="expected_profile_revision" value="<?php echo (int) ( $site_prof['profile_revision'] ?? 0 ); ?>">
                    <details class="uask-accordion" id="uask-profile-targeting" style="margin-top:10px;">
                      <summary>Site Knowledge Profile &amp; Independent Market Settings (P4)</summary>
                      <div class="uask-accordion-body">
                        <div class="uask-grid-2">
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_specialization_id">Niche Specialization</label>
                            <select id="uask_specialization_id" name="specialization_id" class="uask-select">
                              <option value="">&mdash; General Niche Profile &mdash;</option>
                              <?php foreach ( $all_specs as $s_id => $s_row ) : ?>
                                <option value="<?php echo esc_attr( $s_id ); ?>" data-niche="<?php echo esc_attr( $s_row['niche'] ?? '' ); ?>" <?php selected( (string) ( $site_prof['specialization_id'] ?? '' ), $s_id ); ?>><?php echo esc_html( (string) ( $s_row['label'] ?? $s_id ) ); ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_target_regions">Target Region / Market (Independent of Language)</label>
                            <select id="uask_target_regions" name="target_regions" class="uask-select">
                              <?php foreach ( $regions as $r_code => $r_meta ) : ?>
                                <option value="<?php echo esc_attr( $r_code ); ?>" data-currency="<?php echo esc_attr( $r_meta['currency'] ?? 'USD' ); ?>" data-units="<?php echo esc_attr( $r_meta['units'] ?? 'metric' ); ?>" <?php selected( (string) ( $site_prof['target_regions'] ?? 'global' ), $r_code ); ?>><?php echo esc_html( (string) ( $r_meta['label'] ?? $r_code ) ); ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_currency">Currency (ISO Code)</label>
                            <input class="uask-input" id="uask_currency" name="currency" maxlength="3" value="<?php echo esc_attr( (string) ( $site_prof['currency'] ?? 'USD' ) ); ?>" placeholder="USD, GBP, EUR, PKR">
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_units">Measurement Units</label>
                            <select id="uask_units" name="units" class="uask-select">
                              <option value="metric" <?php selected( (string) ( $site_prof['units'] ?? 'metric' ), 'metric' ); ?>>Metric (cm, kg, L, &deg;C)</option>
                              <option value="imperial" <?php selected( (string) ( $site_prof['units'] ?? 'metric' ), 'imperial' ); ?>>Imperial (in, lb, gal, &deg;F)</option>
                              <option value="mixed" <?php selected( (string) ( $site_prof['units'] ?? 'metric' ), 'mixed' ); ?>>Mixed (Both)</option>
                            </select>
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_audience">Target Audience</label>
                            <input class="uask-input" id="uask_audience" name="audience" value="<?php echo esc_attr( (string) ( $site_prof['audience'] ?? '' ) ); ?>" placeholder="e.g. Beginner balcony growers in UK apartments">
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_country">Country / Market Label</label>
                            <input class="uask-input" id="uask_country" name="country" value="<?php echo esc_attr( (string) ( $site_prof['country'] ?? '' ) ); ?>" placeholder="e.g. United Kingdom">
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_knowledge_level">Reader Knowledge Level</label>
                            <select id="uask_knowledge_level" name="knowledge_level" class="uask-select">
                              <option value="beginner" <?php selected( (string) ( $site_prof['knowledge_level'] ?? 'beginner' ), 'beginner' ); ?>>Beginner</option>
                              <option value="intermediate" <?php selected( (string) ( $site_prof['knowledge_level'] ?? 'beginner' ), 'intermediate' ); ?>>Intermediate</option>
                              <option value="advanced" <?php selected( (string) ( $site_prof['knowledge_level'] ?? 'beginner' ), 'advanced' ); ?>>Advanced</option>
                              <option value="mixed" <?php selected( (string) ( $site_prof['knowledge_level'] ?? 'beginner' ), 'mixed' ); ?>>Mixed</option>
                            </select>
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_short_title">Short Mobile Brand Title</label>
                            <input class="uask-input" id="uask_short_title" name="short_title" value="<?php echo esc_attr( (string) ( $site_prof['short_title'] ?? '' ) ); ?>" placeholder="Optional compact header title">
                          </div>
                        </div>
                        <div class="uask-field-group" style="margin-top:8px;">
                          <label class="uask-field-label" for="uask_reader_problem">Main Reader Problem (Private Editorial Context)</label>
                          <textarea id="uask_reader_problem" name="reader_problem" class="uask-input" rows="2" placeholder="What concrete task or question brings readers here?"><?php echo esc_textarea( (string) ( $site_prof['reader_problem'] ?? '' ) ); ?></textarea>
                        </div>
                        <div class="uask-grid-2" style="margin-top:8px;">
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_expertise">Real Expertise / Available Evidence (Private)</label>
                            <textarea id="uask_expertise" name="expertise" class="uask-input" rows="2" placeholder="Only real skills, notes, photos, or tools you actually have."><?php echo esc_textarea( (string) ( $site_prof['expertise'] ?? '' ) ); ?></textarea>
                          </div>
                          <div class="uask-field-group">
                            <label class="uask-field-label" for="uask_evidence_limits">Evidence Limits &amp; Never-Claim Rules (Private)</label>
                            <textarea id="uask_evidence_limits" name="evidence_limits" class="uask-input" rows="2" placeholder="e.g. Do not invent product tests or regional frost dates."><?php echo esc_textarea( (string) ( $site_prof['evidence_limits'] ?? '' ) ); ?></textarea>
                          </div>
                        </div>
                        <div class="uask-field-group" style="margin-top:8px;">
                          <label class="uask-field-label">Lock Selected Choices (Protect from Autopilot / Rerun Overwrites)</label>
                          <div class="uask-pill-row">
                            <?php foreach ( array( 'site_name' => 'Site Name', 'tagline' => 'Tagline', 'author_name' => 'Author', 'palette' => 'Palette', 'header_style' => 'Header', 'footer_style' => 'Footer' ) as $lk => $ll ) : ?>
                              <label class="uask-inline-check"><input type="checkbox" name="locked_fields[]" value="<?php echo esc_attr( $lk ); ?>" <?php checked( in_array( $lk, $locked_fs, true ) ); ?>> <?php echo esc_html( $ll ); ?></label>
                            <?php endforeach; ?>
                          </div>
                        </div>
                      </div>
                    </details>
                    <p class="uask-hint" style="margin-top:8px;"><strong>Profile-Aware Setup:</strong> Edit language, region, currency, and units independently above. Private notes never appear in public <code>/llms.txt</code>.</p>
                  </div>

                  <div class="uask-autopilot" id="uask-autopilot-card">
                    <div class="uask-ap-head">
                      <span class="uask-badge-tag">AI Autopilot &mdash; Fast Track</span>
                      <h3>&#10024; Generate Brand, Categories &amp; Trust Pages with AI</h3>
                      <p>Uses your Site Brief above. With a saved AI key, Autopilot generates tagline, hero copy, localized categories, brand icon, color palette, and About/Editorial/Contact pages in ~15 seconds.</p>
                    </div>
                    <div class="uask-grid-2">
                      <div>
                        <label class="uask-field-label" for="uask_ap_provider">AI Provider <span id="uask-ap-key-badge" style="color:#16a34a;font-weight:600;<?php echo $ap_has_key ? '' : 'display:none;'; ?>">(Saved key ready)</span></label>
                        <select id="uask_ap_provider" class="uask-select">
                          <option value="cerebras" <?php selected( $ap_def_prov, 'cerebras' ); ?>>Cerebras Free</option>
                          <option value="openrouter" <?php selected( $ap_def_prov, 'openrouter' ); ?>>OpenRouter Free</option>
                          <option value="groq" <?php selected( $ap_def_prov, 'groq' ); ?>>Groq Free</option>
                          <option value="gemini" <?php selected( $ap_def_prov, 'gemini' ); ?>>Google Gemini</option>
                          <option value="openai" <?php selected( $ap_def_prov, 'openai' ); ?>>OpenAI</option>
                        </select>
                      </div>
                      <div>
                        <label class="uask-field-label" for="uask_ap_key">API Key Override (Optional)</label>
                        <input type="password" id="uask_ap_key" class="uask-input" placeholder="<?php echo $ap_has_key ? 'Leave blank to use saved key from AI & Detector APIs' : 'Paste key OR save in Universal Kit -> AI & Detector APIs'; ?>" autocomplete="off">
                      </div>
                    </div>
                    <label style="display:block;margin-top:10px;"><input type="checkbox" id="uask_ap_launch"> Launch site immediately after Autopilot completes</label>
                    <div style="margin-top:12px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                      <button type="button" class="uask-btn uask-btn-primary" id="uask-autopilot-btn">&#9889; Run Autopilot</button>
                      <span id="uask-autopilot-status" class="uask-ap-status" role="status"></span>
                    </div>
                    <div id="uask-ap-done-actions" style="display:none;margin-top:12px;padding:10px 12px;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;gap:8px;flex-wrap:wrap;align-items:center;">
                      <strong style="color:#166534;">Steps 2&ndash;5 Auto-Filled!</strong>
                      <button type="button" class="uask-btn uask-btn-outline uask-btn-sm" data-next-step="5">Review Pages &amp; Copy (Step 5) &rarr;</button>
                      <button type="button" class="uask-btn uask-btn-primary uask-btn-sm" data-next-step="6">Skip to SEO &amp; Launch (Step 6) &rarr;</button>
                    </div>
                  </div>

                  <details class="uask-accordion" id="uask-step1-advanced" style="margin-top:18px;" <?php echo $theme_active ? '' : 'open'; ?>>
                    <summary>Advanced Setup: Theme Engine (<?php echo $theme_active ? 'Active' : 'Action Required'; ?>), Child Theme, WP Cleanup, Hub &amp; Presets</summary>
                    <div class="uask-accordion-body">
                      <div class="uask-grid-2">
                        <div class="uask-onboard-box <?php echo $theme_active ? 'is-ready' : ''; ?>" id="uask-parent-theme-box">
                          <div class="uask-onboard-top">
                            <div>
                              <span class="uask-badge-tag">Required Engine</span>
                              <h3>AdVantage Press v<?php echo esc_html( UASK_VERSION ); ?></h3>
                            </div>
                            <span id="uask-parent-status-pill" class="uask-status-pill <?php echo $theme_active ? 'ok' : 'warn'; ?>">
                              <?php echo $theme_active ? 'Active' : ( $theme_installed ? 'Installed' : 'Not Installed' ); ?>
                            </span>
                          </div>
                          <p>Editorial speed theme (&lt;18 KB CSS, Zero jQuery, 0 CLS AdSense slots, Auto-TOC, Schema-friendly).</p>
                          <div style="margin-top:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                            <?php if ( ! $theme_active ) : ?>
                              <button type="button" class="uask-btn uask-btn-primary" id="uask-ajax-install-theme">
                                <?php echo $theme_installed ? 'Activate Theme' : 'Install &amp; Activate Theme'; ?>
                              </button>
                              <noscript><a class="uask-btn uask-btn-primary" href="<?php echo esc_url( $theme_btn_url ); ?>">Install &amp; Activate Theme</a></noscript>
                            <?php else : ?>
                              <button type="button" class="uask-btn uask-btn-outline" id="uask-ajax-refresh-theme" data-refresh="1">Refresh Theme Files</button>
                            <?php endif; ?>
                          </div>
                        </div>

                        <div class="uask-onboard-box <?php echo $child_active ? 'is-ready' : ''; ?>" id="uask-child-theme-box">
                          <div class="uask-onboard-top">
                            <div>
                              <span class="uask-badge-tag soft">Optional Safety Layer</span>
                              <h3>AdVantage Press Child</h3>
                            </div>
                            <span id="uask-child-status-pill" class="uask-status-pill <?php echo $child_active ? 'ok' : 'neutral'; ?>">
                              <?php echo $child_active ? 'Child Active' : ( $child_installed ? 'Ready' : 'Optional' ); ?>
                            </span>
                          </div>
                          <p>Creates <code>advantage-press-child</code> automatically so parent theme updates never erase your custom CSS/PHP tweaks.</p>
                          <div style="margin-top:14px;">
                            <?php if ( ! $child_active ) : ?>
                              <label class="uask-inline-check" style="margin-bottom:10px;">
                                <input type="checkbox" name="enable_child_theme" value="1">
                                <span>Create &amp; activate child theme automatically during Launch</span>
                              </label>
                              <button type="button" class="uask-btn uask-btn-secondary" id="uask-ajax-child-theme">Create Child Theme Now</button>
                            <?php else : ?>
                              <span style="color:#15803d;font-weight:700;font-size:13px;">&#10003; Child Theme is active &amp; protecting customizations</span>
                            <?php endif; ?>
                          </div>
                        </div>
                      </div>
                      <div id="uask-theme-ajax-msg" class="uask-ajax-note"></div>

                      <label class="uask-toggle-card" style="margin-top:14px;">
                        <input type="checkbox" name="skip_theme_install" value="1">
                        <div>
                          <strong>Keep My Current Active Theme (External Theme Mode &mdash; GeneratePress / Astra)</strong>
                          <span>Skips switching or overwriting your active theme during Launch while UASK still manages Legal Pages, Schema JSON-LD, <code>/ads.txt</code>, and Readiness Audit.</span>
                        </div>
                      </label>

                      <label class="uask-toggle-card" style="margin-top:10px;">
                        <input type="checkbox" name="cleanup_defaults" value="1" checked>
                        <div>
                          <strong>Clean Fresh WordPress Junk Automatically (Recommended)</strong>
                          <span>Trashes <em>"Hello world!"</em> &amp; <em>"Sample Page"</em>, clears default widgets, sets <code>/%postname%/</code> permalinks, disables pingbacks, and replaces <em>Uncategorized</em>.</span>
                        </div>
                      </label>

                      <div style="margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;">
                        <strong style="display:block;font-size:13px;margin-bottom:8px;">Duplicate-Content Hub (Optional Multi-Site Similarity Check)</strong>
                        <div class="uask-grid-2">
                          <div>
                            <label class="uask-field-label" for="uask_ap_hub_url">Hub Site URL (leave blank if this site is the hub)</label>
                            <input type="url" id="uask_ap_hub_url" class="uask-input" value="<?php echo esc_attr( $ap_cfg['hub_url'] ?? '' ); ?>" placeholder="https://your-hub-domain.com">
                          </div>
                          <div>
                            <label class="uask-field-label" for="uask_ap_hub_secret">Shared Secret (same across all your sites)</label>
                            <input type="text" id="uask_ap_hub_secret" class="uask-input" value="<?php echo esc_attr( $ap_cfg['hub_secret'] ?? '' ); ?>" placeholder="Any long random secret">
                          </div>
                        </div>
                      </div>

                      <div style="margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;">
                        <label class="uask-field-label" for="uask_preset_import">Preset JSON Import</label>
                        <textarea id="uask_preset_import" name="preset_import_json" rows="2" class="uask-input" placeholder="Paste preset JSON exported from another site"></textarea>
                        <button type="button" class="uask-btn uask-btn-outline" id="uask-apply-preset-btn" style="margin-top:8px;">Apply Preset JSON</button>
                      </div>
                    </div>
                  </details>
                </div>

                <div class="uask-sheet-footer">
                  <span class="uask-step-counter">Step 1 of 6</span>
                  <button type="button" class="uask-btn uask-btn-primary uask-btn-lg" data-next-step="2">Continue to Brand Logo &rarr;</button>
                </div>
              </section>

              <!-- STEP 2: BRAND LOGO STUDIO -->
              <section class="uask-step-panel" data-step-panel="2">
                <div class="uask-sheet-body">
                  <div class="uask-brief-summary">
                    <span><strong>Site Brief:</strong> <span data-brief-summary="all"><?php echo esc_html( $site_name . ' &middot; ' . $author_name ); ?></span></span>
                    <button type="button" class="uask-link-btn" data-prev-step="1">Edit Brief</button>
                  </div>
                  <div class="uask-welcome-hero compact">
                    <span class="uask-step-kicker">Step 2 of 6 &middot; Brand Logo Studio</span>
                    <h2>Modern Vector Logo &amp; 512px Favicon</h2>
                    <p>Preview your vector badge or upload a custom Canva/PNG logo. Site Name and Author come automatically from your Step 1 Brief.</p>
                  </div>

                  <div style="margin-top:18px;max-width:720px;">
                    <?php if ( ! empty( $brand_alts ) ) : ?>
                    <details class="uask-accordion" id="uask-brand-alts-box" style="margin-bottom:14px;">
                      <summary>3 Brand &amp; Tagline Alternatives (Domain availability not checked)</summary>
                      <div class="uask-accordion-body">
                        <div class="uask-grid-2">
                          <?php foreach ( $brand_alts as $ba ) : ?>
                            <div class="uask-onboard-box" style="padding:10px 12px;">
                              <strong><?php echo esc_html( $ba['title'] ); ?></strong>
                              <span class="uask-status-pill neutral" style="margin-left:6px;"><?php echo esc_html( 'Logo fit: ' . $ba['logo_fit'] ); ?></span>
                              <p style="margin:6px 0;font-size:12.5px;"><?php echo esc_html( $ba['tagline'] ); ?></p>
                              <p class="uask-hint" style="margin:0 0 8px;"><?php echo esc_html( $ba['rationale'] ); ?></p>
                              <button type="button" class="uask-btn uask-btn-outline uask-btn-sm uask-apply-brand-alt" data-title="<?php echo esc_attr( $ba['title'] ); ?>" data-short="<?php echo esc_attr( $ba['short_title'] ); ?>" data-tagline="<?php echo esc_attr( $ba['tagline'] ); ?>">Use This Idea</button>
                            </div>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    </details>
                    <?php endif; ?>
                    <div class="uask-studio-panel">
                      <div class="uask-studio-top">
                        <strong>Modern Vector Brand Studio</strong>
                        <span class="uask-status-pill ok">SVG + 512px PNG</span>
                      </div>

                      <div id="uask-logo-preview" class="uask-logo-stage"></div>

                      <div class="uask-logo-actions">
                        <button type="button" class="uask-btn uask-btn-outline uask-btn-sm" id="uask-dl-svg">Download SVG</button>
                        <button type="button" class="uask-btn uask-btn-outline uask-btn-sm" id="uask-dl-png">Download PNG</button>
                        <button type="button" class="uask-btn uask-btn-secondary uask-btn-sm" id="uask-upload-logo-btn">Upload Canva / PNG</button>
                        <button type="button" class="uask-link-btn danger" id="uask-clear-logo-btn" style="display:none;">Remove</button>
                      </div>
                      <div id="uask-custom-logo-preview" class="uask-custom-logo-note" style="display:none;"></div>

                      <input type="hidden" id="uask_favicon_png_b64" name="generated_favicon_png_b64" value="">
                      <input type="hidden" id="uask_logo_png_b64" name="generated_logo_png_b64" value="">
                      <input type="hidden" id="uask_custom_logo_upload_id" name="custom_logo_upload_id" value="0">

                      <label class="uask-field-label" style="margin-top:14px;">Badge Style (6 Styles)</label>
                      <div class="uask-logo-style-grid">
                        <?php
                        $first_style = true;
                        foreach ( $logo_styles as $skey => $slabel ) :
                            $sample_svg = UASK_Branding_Generator::build_svg_logo( $site_name, $skey, '#1d4ed8', '#0f172a', 'sparkles' );
                            ?>
                            <label class="uask-logo-style-card <?php echo $first_style ? 'is-selected' : ''; ?>">
                              <input type="radio" name="logo_style" value="<?php echo esc_attr( $skey ); ?>" <?php checked( $first_style ); ?>>
                              <span class="uask-mini-svg"><?php echo $sample_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                              <span class="uask-mini-label"><?php echo esc_html( strtok( $slabel, '(' ) ); ?></span>
                            </label>
                            <?php
                            $first_style = false;
                        endforeach;
                        ?>
                      </div>

                      <label class="uask-field-label" for="uask_logo_icon" style="margin-top:12px;">Vector Icon (<?php echo (int) count( $logo_icons ); ?> Crisp Icons)</label>
                      <select id="uask_logo_icon" name="logo_icon" class="uask-select">
                        <option value="auto">Auto-Match Chosen Niche</option>
                        <?php foreach ( $logo_icons as $ikey => $imeta ) : ?>
                          <option value="<?php echo esc_attr( $ikey ); ?>"><?php echo esc_html( $imeta['label'] ); ?></option>
                        <?php endforeach; ?>
                      </select>
                      <div class="uask-icon-grid" id="uask-icon-picker">
                        <button type="button" class="uask-icon-btn is-selected" data-icon="auto" title="Auto-Match Niche">Auto</button>
                        <?php foreach ( $logo_icons as $ikey => $imeta ) : ?>
                          <button type="button" class="uask-icon-btn" data-icon="<?php echo esc_attr( $ikey ); ?>" title="<?php echo esc_attr( $imeta['label'] ); ?>">
                            <?php if ( '' !== $imeta['path'] ) : ?>
                              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="<?php echo esc_attr( $imeta['path'] ); ?>"/></svg>
                            <?php else : ?>
                              <?php
                              $sn_words = preg_split( '/[\s\-_]+/', trim( (string) $site_name ), -1, PREG_SPLIT_NO_EMPTY );
                              $mono_lbl = ( count( $sn_words ) >= 2 )
                                  ? strtoupper( substr( $sn_words[0], 0, 1 ) . substr( $sn_words[1], 0, 1 ) )
                                  : strtoupper( substr( preg_replace( '/[^a-z0-9]/i', '', (string) $site_name ), 0, 2 ) );
                              ?>
                              <span id="uask-icon-monogram-lbl" style="font-weight:800;font-size:10px;"><?php echo esc_html( $mono_lbl ? $mono_lbl : 'Aa' ); ?></span>
                            <?php endif; ?>
                          </button>
                        <?php endforeach; ?>
                      </div>

                      <div class="uask-brand-checks">
                        <label><input type="checkbox" name="generate_brand_assets" value="1" checked> Apply &lt;1KB Vector SVG Logo + 512px PNG Favicon</label>
                        <label><input type="checkbox" name="attach_png_logo" value="1"> Force HD PNG Custom Logo instead of 0ms inline SVG</label>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="uask-sheet-footer">
                  <button type="button" class="uask-btn uask-btn-ghost" data-prev-step="1">&larr; Previous</button>
                  <span class="uask-step-counter">Step 2 of 6</span>
                  <button type="button" class="uask-btn uask-btn-primary uask-btn-lg" data-next-step="3">Continue to Design Studio &rarr;</button>
                </div>
              </section>

              <!-- STEP 3: VISUAL DESIGN STUDIO -->
              <section class="uask-step-panel" data-step-panel="3">
                <div class="uask-sheet-body">
                  <div class="uask-brief-summary">
                    <span><strong>Site Brief:</strong> <span data-brief-summary="all"><?php echo esc_html( $site_name . ' &middot; ' . $author_name ); ?></span></span>
                    <button type="button" class="uask-link-btn" data-prev-step="1">Edit Brief</button>
                  </div>
                  <div class="uask-card-head-row" style="border:0;margin:0;padding:0 0 14px;">
                    <div class="uask-welcome-hero compact">
                      <span class="uask-step-kicker">Step 3 of 6 &middot; Structural Look</span>
                      <h2>Visual Design Studio</h2>
                      <p>Pick a layout skin, post grid geometry, header framing, and color system so websites never look cloned.</p>
                    </div>
                    <button type="button" class="uask-btn uask-btn-secondary" id="uask-randomize-design">&#127922; Randomize Unique Look</button>
                  </div>

                  <div id="uask-step3-external-theme-note" class="uask-policy-note" style="display:none;background:#eff6ff;border-left-color:#2563eb;color:#1e3a8a;margin-bottom:10px;">
                    <strong>External Theme Mode Active:</strong> Visual Skin, Header Architecture, and Footer presets below apply only when AdVantage Press is active. Your currently active theme controls site layout while UASK manages Legal Pages, Schema JSON-LD, <code>/ads.txt</code>, and Policy Guards.
                  </div>

                  <label class="uask-field-label" style="margin-top:8px;">1. Theme Skin Preset (Live Mini Wireframes) <span class="req">*</span></label>
                  <div class="uask-wireframe-grid-3">
                    <?php
                    $active_skin = $design['design_skin'] ?? 'clean-editorial';
                    foreach ( $skins as $skey => $smeta ) :
                        $is_cur = ( $active_skin === $skey );
                        ?>
                        <label class="uask-wire-card <?php echo $is_cur ? 'is-selected' : ''; ?>">
                          <input type="radio" name="design_skin" value="<?php echo esc_attr( $skey ); ?>" <?php checked( $is_cur ); ?>>
                          <div class="uask-mini-frame wf-skin-<?php echo esc_attr( $skey ); ?>">
                            <div class="wf-bar"><span class="wf-dot"></span><span class="wf-nav"></span></div>
                            <div class="wf-body">
                              <div class="wf-main"><span></span><span></span></div>
                              <div class="wf-side"></div>
                            </div>
                          </div>
                          <div class="uask-wire-meta">
                            <strong><?php echo esc_html( $smeta['title'] ); ?></strong>
                            <span><?php echo esc_html( $smeta['desc'] ); ?></span>
                          </div>
                        </label>
                    <?php endforeach; ?>
                  </div>

                  <div class="uask-grid-2" style="margin-top:18px;">
                    <div>
                      <label class="uask-field-label">2. Homepage Grid Geometry <span class="req">*</span></label>
                      <div class="uask-wireframe-grid-2">
                        <?php
                        $active_layout = $design['home_layout'] ?? 'magazine';
                        foreach ( $layouts as $lkey => $lmeta ) :
                            $is_cur = ( $active_layout === $lkey );
                            ?>
                            <label class="uask-wire-card compact <?php echo $is_cur ? 'is-selected' : ''; ?>">
                              <input type="radio" name="home_layout" value="<?php echo esc_attr( $lkey ); ?>" <?php checked( $is_cur ); ?>>
                              <div class="uask-mini-frame wf-layout-<?php echo esc_attr( $lkey ); ?>">
                                <div class="wf-l-a"></div>
                                <div class="wf-l-b"></div>
                                <div class="wf-l-c"></div>
                              </div>
                              <div class="uask-wire-meta">
                                <strong><?php echo esc_html( $lmeta['title'] ); ?></strong>
                                <span><?php echo esc_html( $lmeta['desc'] ); ?></span>
                              </div>
                            </label>
                        <?php endforeach; ?>
                      </div>
                    </div>

                    <div>
                      <label class="uask-field-label">3. Color System &amp; Contrast Palettes <span class="req">*</span></label>
                      <div class="uask-palette-grid">
                        <?php
                        $active_pal = $design['palette'] ?? 'ocean-editorial';
                        foreach ( $palettes as $pkey => $pmeta ) :
                            $is_cur = ( $active_pal === $pkey );
                            ?>
                            <label class="uask-swatch-card <?php echo $is_cur ? 'is-selected' : ''; ?>">
                              <input type="radio" name="palette" value="<?php echo esc_attr( $pkey ); ?>" <?php checked( $is_cur ); ?>>
                              <span class="uask-swatch-dots">
                                <i style="background:<?php echo esc_attr( $pmeta['accent'] ); ?>"></i>
                                <i style="background:<?php echo esc_attr( $pmeta['ink'] ); ?>"></i>
                              </span>
                              <span><?php echo esc_html( strtok( $pmeta['label'], '(' ) ); ?></span>
                            </label>
                        <?php endforeach; ?>
                      </div>
                      <p class="uask-hint" style="margin-top:8px;">All 16 palettes enforce AA text contrast. Your accent color automatically drives Header ribbons, CTA buttons, and Footer rules.</p>
                    </div>
                  </div>

                  <div style="margin-top:18px;">
                    <label class="uask-field-label">4. Header Architecture (15 Unique Designs + Slide-In Off-Canvas Drawer) <span class="req">*</span></label>
                    <div class="uask-preset-grid-5">
                      <?php
                      $hdr_norm_map = array( 'left-inline' => 'newsfy-topbar', 'centered' => 'broadsheet-masthead', 'minimal' => 'newsfy-slim' );
                      $raw_hdr_cur  = $design['header_style'] ?? 'newsfy-topbar';
                      $active_hdr   = $hdr_norm_map[ $raw_hdr_cur ] ?? $raw_hdr_cur;
                      foreach ( $headers as $hkey => $hmeta ) :
                          $is_cur = ( $active_hdr === $hkey );
                          ?>
                          <label class="uask-wire-card compact <?php echo $is_cur ? 'is-selected' : ''; ?>" title="<?php echo esc_attr( $hmeta['desc'] ); ?>">
                            <input type="radio" name="header_style" value="<?php echo esc_attr( $hkey ); ?>" <?php checked( $is_cur ); ?>>
                            <div class="uask-mini-hdr wf-hdr-<?php echo esc_attr( $hkey ); ?>">
                              <span class="h-top"></span>
                              <span class="h-main"><i class="h-logo"></i><i class="h-menu"></i><i class="h-act"></i></span>
                              <span class="h-sub"></span>
                            </div>
                            <div class="uask-wire-meta">
                              <strong><?php echo esc_html( $hmeta['title'] ); ?></strong>
                              <span><?php echo esc_html( $hmeta['desc'] ); ?></span>
                            </div>
                          </label>
                      <?php endforeach; ?>
                    </div>
                  </div>

                  <div style="margin-top:16px;">
                    <label class="uask-field-label">5. Footer Architecture (12 Unique Designs) <span class="req">*</span></label>
                    <div class="uask-preset-grid-4">
                      <?php
                      $ftr_norm_map = array( 'three-col' => 'kicker-dark', 'two-col' => 'editorial-white', 'centered' => 'veen-dot-light' );
                      $raw_ftr_cur  = $design['footer_style'] ?? 'kicker-dark';
                      $active_ftr   = $ftr_norm_map[ $raw_ftr_cur ] ?? $raw_ftr_cur;
                      foreach ( $footers as $fkey => $fmeta ) :
                          $is_cur = ( $active_ftr === $fkey );
                          ?>
                          <label class="uask-wire-card compact <?php echo $is_cur ? 'is-selected' : ''; ?>" title="<?php echo esc_attr( $fmeta['desc'] ); ?>">
                            <input type="radio" name="footer_style" value="<?php echo esc_attr( $fkey ); ?>" <?php checked( $is_cur ); ?>>
                            <div class="uask-mini-ftr wf-ftr-<?php echo esc_attr( $fkey ); ?>">
                              <span class="f-main"><i></i><i></i><i></i></span>
                              <span class="f-bot"></span>
                            </div>
                            <div class="uask-wire-meta">
                              <strong><?php echo esc_html( $fmeta['title'] ); ?></strong>
                              <span><?php echo esc_html( $fmeta['desc'] ); ?></span>
                            </div>
                          </label>
                      <?php endforeach; ?>
                    </div>
                  </div>

                  <div class="uask-compact-options-row" style="margin-top:16px;">
                    <div>
                      <label class="uask-inline-check" style="margin-bottom:5px;font-size:11.5px;white-space:nowrap;">
                        <input type="checkbox" id="uask_use_custom_accent" name="use_custom_accent" value="1" <?php checked( ! empty( $design['custom_accent'] ) ); ?>>
                        <strong>Custom Accent</strong>
                      </label>
                      <div style="display:flex;gap:5px;align-items:center;">
                        <input type="color" id="uask_custom_accent" name="custom_accent" value="<?php echo esc_attr( ! empty( $design['custom_accent'] ) ? $design['custom_accent'] : '#1d4ed8' ); ?>" style="height:34px;width:54px;border:1px solid #cbd5e1;border-radius:6px;padding:2px;">
                        <button type="button" class="uask-chip-btn" id="uask-random-aa-color" title="Generate unique WCAG AA-safe brand color">&#127912;</button>
                      </div>
                      <span id="uask-accent-aa-badge" class="uask-hint" style="display:block;font-size:10.5px;margin-top:3px;">Palette default active</span>
                    </div>
                    <div>
                      <label class="uask-field-label" for="uask_font_preset">Typography (Zero-CDN)</label>
                      <select id="uask_font_preset" name="font_preset" class="uask-select">
                        <?php
                        $wiz_fonts = function_exists( 'ap_get_font_presets' ) ? ap_get_font_presets() : array(
                            'modern-sans'    => array( 'label' => 'Modern Sans' ),
                            'editorial-serif'=> array( 'label' => 'Editorial Serif + Sans' ),
                            'clean-humanist' => array( 'label' => 'Clean Humanist' ),
                        );
                        $cur_font = $design['font_preset'] ?? 'modern-sans';
                        foreach ( $wiz_fonts as $fkey => $fmeta ) :
                            ?>
                            <option value="<?php echo esc_attr( $fkey ); ?>" <?php selected( $cur_font, $fkey ); ?>><?php echo esc_html( $fmeta['label'] ?? $fkey ); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div>
                      <label class="uask-field-label" for="uask_card_style">Cards</label>
                      <select id="uask_card_style" name="card_style" class="uask-select">
                        <option value="elevated" <?php selected( $design['card_style'] ?? 'elevated', 'elevated' ); ?>>Elevated Shadow</option>
                        <option value="bordered" <?php selected( $design['card_style'] ?? 'elevated', 'bordered' ); ?>>Crisp Bordered</option>
                        <option value="minimal" <?php selected( $design['card_style'] ?? 'elevated', 'minimal' ); ?>>Minimal Divider</option>
                      </select>
                    </div>
                    <div>
                      <label class="uask-field-label" for="uask_aspect_ratio">Thumbnails</label>
                      <select id="uask_aspect_ratio" name="aspect_ratio" class="uask-select">
                        <option value="16 / 9" <?php selected( $design['aspect_ratio'] ?? '16 / 9', '16 / 9' ); ?>>16:9 Wide</option>
                        <option value="4 / 3" <?php selected( $design['aspect_ratio'] ?? '16 / 9', '4 / 3' ); ?>>4:3 Classic</option>
                        <option value="3 / 2" <?php selected( $design['aspect_ratio'] ?? '16 / 9', '3 / 2' ); ?>>3:2 Editorial</option>
                      </select>
                    </div>
                    <div style="display:flex;align-items:flex-end;padding-bottom:6px;">
                      <label class="uask-inline-check"><input type="checkbox" name="sticky_header" value="1" <?php checked( ! empty( $design['sticky_header'] ) ); ?>> Sticky Bar</label>
                    </div>
                    <div style="display:flex;align-items:flex-end;padding-bottom:6px;">
                      <label class="uask-inline-check"><input type="checkbox" name="show_header_tagline" value="1" <?php checked( ! empty( $design['show_header_tagline'] ) ); ?>> Show Short Slogan</label>
                    </div>
                  </div>

                  <details class="uask-accordion" id="uask-design-v3-box" style="margin-top:14px;">
                    <summary>Advanced Reading &amp; Article Structure (Design Engine v3 &mdash; Zero External Fonts)</summary>
                    <div class="uask-accordion-body">
                      <p class="uask-hint" style="margin:0 0 10px;">Customize article structure, category grid, reading width, font size scale, card geometry, author bio, TOC, and related posts so every site has a genuine editorial layout with 0ms external font requests.</p>
                      <div class="uask-grid-2">
                        <div>
                          <label class="uask-field-label" for="uask_article_layout">Single Article Layout</label>
                          <select id="uask_article_layout" name="article_layout" class="uask-select">
                            <?php
                            $art_opts = function_exists( 'ap_get_article_layouts' ) ? ap_get_article_layouts() : array( 'standard' => 'Centered Editorial Column' );
                            foreach ( $art_opts as $k => $lbl ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['article_layout'] ?? 'standard', $k ); ?>><?php echo esc_html( $lbl ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label class="uask-field-label" for="uask_archive_layout">Category / Archive Layout</label>
                          <select id="uask_archive_layout" name="archive_layout" class="uask-select">
                            <?php
                            $arch_opts = function_exists( 'ap_get_archive_layouts' ) ? ap_get_archive_layouts() : array( 'auto' => 'Match Homepage Layout' );
                            foreach ( $arch_opts as $k => $lbl ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['archive_layout'] ?? 'auto', $k ); ?>><?php echo esc_html( $lbl ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label class="uask-field-label" for="uask_reading_width">Reading Column Width</label>
                          <select id="uask_reading_width" name="reading_width" class="uask-select">
                            <?php
                            $rw_opts = function_exists( 'ap_get_reading_widths' ) ? ap_get_reading_widths() : array( 'standard' => array( 'label' => 'Standard (760px)' ) );
                            foreach ( $rw_opts as $k => $meta ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['reading_width'] ?? 'standard', $k ); ?>><?php echo esc_html( $meta['label'] ?? $k ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label class="uask-field-label" for="uask_type_scale">Body Font Size Scale</label>
                          <select id="uask_type_scale" name="type_scale" class="uask-select">
                            <?php
                            $ts_opts = function_exists( 'ap_get_type_scales' ) ? ap_get_type_scales() : array( 'balanced' => array( 'label' => 'Balanced (17px / 18px)' ) );
                            foreach ( $ts_opts as $k => $meta ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['type_scale'] ?? 'balanced', $k ); ?>><?php echo esc_html( $meta['label'] ?? $k ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label class="uask-field-label" for="uask_card_shape">Card Corner Shape</label>
                          <select id="uask_card_shape" name="card_shape" class="uask-select">
                            <?php
                            $cs_opts = function_exists( 'ap_get_card_shapes' ) ? ap_get_card_shapes() : array( 'rounded' => array( 'label' => 'Rounded (14px)' ) );
                            foreach ( $cs_opts as $k => $meta ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['card_shape'] ?? 'rounded', $k ); ?>><?php echo esc_html( $meta['label'] ?? $k ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label class="uask-field-label" for="uask_author_box_style">Author Box Style</label>
                          <select id="uask_author_box_style" name="author_box_style" class="uask-select">
                            <?php
                            $ab_opts = function_exists( 'ap_get_author_box_styles' ) ? ap_get_author_box_styles() : array( 'card' => 'Bordered Card' );
                            foreach ( $ab_opts as $k => $lbl ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['author_box_style'] ?? 'card', $k ); ?>><?php echo esc_html( $lbl ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label class="uask-field-label" for="uask_toc_style">Table of Contents Style</label>
                          <select id="uask_toc_style" name="toc_style" class="uask-select">
                            <?php
                            $toc_opts = function_exists( 'ap_get_toc_styles' ) ? ap_get_toc_styles() : array( 'box' => 'Subtle Box' );
                            foreach ( $toc_opts as $k => $lbl ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['toc_style'] ?? 'box', $k ); ?>><?php echo esc_html( $lbl ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div>
                          <label class="uask-field-label" for="uask_related_style">Related Posts Layout</label>
                          <select id="uask_related_style" name="related_style" class="uask-select">
                            <?php
                            $rel_opts = function_exists( 'ap_get_related_styles' ) ? ap_get_related_styles() : array( 'grid-3' => '3-Column Cards' );
                            foreach ( $rel_opts as $k => $lbl ) : ?>
                              <option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design['related_style'] ?? 'grid-3', $k ); ?>><?php echo esc_html( $lbl ); ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                    </div>
                  </details>
                </div>

                <div class="uask-sheet-footer">
                  <button type="button" class="uask-btn uask-btn-ghost" data-prev-step="2">&larr; Previous</button>
                  <span class="uask-step-counter">Step 3 of 6</span>
                  <button type="button" class="uask-btn uask-btn-primary uask-btn-lg" data-next-step="4">Continue to Niche &amp; Topics &rarr;</button>
                </div>
              </section>

              <!-- STEP 4: LOCALIZED CATEGORIES -->
              <section class="uask-step-panel" data-step-panel="4">
                <div class="uask-sheet-body">
                  <div class="uask-brief-summary">
                    <span><strong>Site Brief:</strong> <span data-brief-summary="all"><?php echo esc_html( $site_name . ' &middot; ' . $author_name ); ?></span></span>
                    <button type="button" class="uask-link-btn" data-prev-step="1">Edit Brief</button>
                  </div>
                  <div class="uask-welcome-hero compact">
                    <span class="uask-step-kicker">Step 4 of 6 &middot; Content Pillars</span>
                    <h2>Choose Categories for Your Topics Menu</h2>
                <p>Review suggestions in your website language. Choose 4–6 distinct topics. Existing terms retain their descriptions and URLs.</p>
                  </div>

                  <div class="uask-cat-header" style="margin-top:16px;">
                    <div>
                      <label class="uask-field-label" style="margin:0;">Select Categories for This Website <span class="req">*</span> <span id="uask-cat-count-pill" class="uask-status-pill neutral" style="margin-left:6px;">0 selected (Pick 4&ndash;6)</span></label>
                  <span class="uask-hint">Custom topics need editor review. You can also enter your own categories below.</span>
                    </div>
                    <button type="button" class="uask-btn uask-btn-outline" id="uask-shuffle-cats-btn">&#127922; Shuffle Unique 5</button>
                  </div>
                  <div id="uask-cat-status" class="uask-hint" style="margin-top:6px;display:none;color:#b45309;"></div>
                  <div id="uask-cat-pool" class="uask-cat-grid" style="margin-top:10px;"></div>

                  <div class="uask-field-group" style="margin-top:14px;">
                    <label class="uask-field-label" for="uask_custom_cats">Extra Custom Categories (comma-separated)</label>
                    <input class="uask-input" id="uask_custom_cats" name="custom_cats_csv" placeholder="e.g. Quick Reviews, Step-by-Step Guides, FAQs">
                  </div>

                  <div class="uask-grid-2" style="margin-top:12px;">
                    <div class="uask-field-group">
                      <label class="uask-field-label" for="uask_topic_target_count">Editorial Topic Plan Target (30&ndash;42 Planned Articles, No Empty Posts Created)</label>
                      <input type="number" class="uask-input" id="uask_topic_target_count" name="topic_target_count" min="30" max="42" value="36">
                      <span class="uask-hint">Saves a structured 30&ndash;42 topic plan with reader tasks, intents, SEO titles, and reusable tags under Content Ops.</span>
                    </div>
                    <?php if ( ! empty( $seo_confl ) ) : ?>
                      <div class="uask-policy-note" style="margin:0;align-self:end;">
                        <strong>SEO Plugin Detected:</strong> <?php echo esc_html( implode( ', ', $seo_confl ) ); ?> active. Review Settings &rarr; AdSense, Ads.txt &amp; SEO to avoid duplicate meta tags or sitemaps.
                      </div>
                    <?php endif; ?>
                  </div>

                  <label class="uask-toggle-card" style="margin-top:12px;">
                    <input type="checkbox" name="auto_hide_empty_cats" value="1" checked>
                    <div>
                      <strong>Smart Thin-Category Shield (Recommended)</strong>
                      <span>Hides thin categories (&lt; 3 published articles) from Header Navigation and marks them <code>noindex</code> until filled.</span>
                    </div>
                  </label>
                </div>

                <div class="uask-sheet-footer">
                  <button type="button" class="uask-btn uask-btn-ghost" data-prev-step="3">&larr; Previous</button>
                  <span class="uask-step-counter">Step 4 of 6</span>
                  <button type="button" class="uask-btn uask-btn-primary uask-btn-lg" data-next-step="5">Continue to Pages &amp; AI &rarr;</button>
                </div>
              </section>

              <!-- STEP 5: TRUST PAGES & GROQ/GEMINI AI -->
              <section class="uask-step-panel" data-step-panel="5">
                <div class="uask-sheet-body">
                  <div class="uask-brief-summary">
                    <span><strong>Site Brief:</strong> <span data-brief-summary="all"><?php echo esc_html( $site_name . ' &middot; ' . $author_name ); ?></span></span>
                    <button type="button" class="uask-link-btn" data-prev-step="1">Edit Brief</button>
                  </div>
                  <div class="uask-welcome-hero compact">
                    <span class="uask-step-kicker">Step 5 of 6 &middot; Trust &amp; Legal</span>
                    <h2>Policy Pages &amp; Groq / Gemini AI Copy Engine</h2>
                    <p>Header stays crisp (Home + Topics + About + Contact). Legal policies live cleanly in Footer. Review or rewrite any page before Launch.</p>
                  </div>

                  <div class="uask-ai-toolbar" style="margin-top:16px;">
                    <div class="uask-ai-group">
                      <label class="uask-field-label" for="uask_copy_variant">Offline Structural Variant</label>
                      <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <select id="uask_copy_variant" name="copy_variant" class="uask-select" style="width:auto;">
                          <option value="0">Blueprint A</option>
                          <option value="1">Blueprint B</option>
                          <option value="2">Blueprint C</option>
                        </select>
                        <button type="button" class="uask-btn uask-btn-outline" id="uask-load-offline-btn">Load Offline</button>
                      </div>
                    </div>

                    <div class="uask-ai-group uask-ai-divider">
                      <label class="uask-field-label" for="uask_ai_provider">AI Unique Rewrite (Free / Gemini / OpenAI) <span id="uask-s5-key-badge" style="color:#16a34a;font-weight:600;<?php echo $ap_has_key ? '' : 'display:none;'; ?>">(Saved key ready)</span></label>
                      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <select id="uask_ai_provider" name="ai_provider" class="uask-select" style="width:auto;">
                          <option value="cerebras" <?php selected( $ap_def_prov, 'cerebras' ); ?>>Cerebras Free (llama-3.3-70b &mdash; 1M/day)</option>
                          <option value="openrouter" <?php selected( $ap_def_prov, 'openrouter' ); ?>>OpenRouter Free (gemma-3-27b / deepseek-v3)</option>
                          <option value="groq" <?php selected( $ap_def_prov, 'groq' ); ?>>Groq Free API (Chunked Auto Model)</option>
                          <option value="gemini" <?php selected( $ap_def_prov, 'gemini' ); ?>>Google Gemini Free (Auto Flash)</option>
                          <option value="openai" <?php selected( $ap_def_prov, 'openai' ); ?>>OpenAI (GPT-4o-mini)</option>
                        </select>
                        <input type="password" id="uask_ai_key" class="uask-input" placeholder="<?php echo $ap_has_key ? 'Leave blank to use saved key' : 'Paste API key OR save in AI & Detector APIs'; ?>" style="width:210px;">
                        <button type="button" class="uask-btn uask-btn-outline uask-btn-sm" id="uask-toggle-key-vis">Show</button>
                        <input type="text" id="uask_ai_model" class="uask-input" placeholder="Model override (optional)" style="width:155px;">
                        <button type="button" class="uask-btn uask-btn-primary uask-btn-sm" id="uask-ai-generate-btn">Generate via AI</button>
                      </div>
                    </div>
                  </div>
                  <div id="uask-step5-stale-banner" class="uask-policy-note" style="display:none;background:#fffbeb;border-left-color:#d97706;color:#92400e;margin-top:10px;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                    <span><strong>Settings Changed Since Last Preview:</strong> Site name, email, language, author, or niche changed in Steps 2–4. Your existing text was kept safe — refresh when ready?</span>
                    <span style="display:flex;gap:8px;">
                      <button type="button" class="uask-btn uask-btn-outline uask-btn-sm" id="uask-stale-refresh-btn">Update Offline Copy</button>
                      <button type="button" class="uask-btn uask-btn-ghost uask-btn-sm" id="uask-stale-dismiss-btn">Keep Current Text</button>
                    </span>
                  </div>
                  <div id="uask-ai-status" class="uask-ai-status" style="margin-top:8px;"></div>
                  <?php
                  $tf_cur = class_exists( 'UASK_Trust_Pages' ) ? UASK_Trust_Pages::get_facts() : array();
                  $tf_miss = class_exists( 'UASK_Trust_Pages' ) ? UASK_Trust_Pages::missing_items( $tf_cur ) : array();
                  ?>
                  <details class="uask-accordion" id="uask-trust-facts-box" style="margin-top:12px;">
                    <summary>Truthful Trust Facts Questionnaire (P5 &mdash; <?php echo count( $tf_miss ); ?> review item(s) pending)</summary>
                    <div class="uask-accordion-body">
                      <p class="uask-hint" style="margin-top:0;">Generated pages use <strong>only facts you confirm below</strong> &mdash; blank items stay private review reminders (zero fake reply promises or invented testing claims).</p>
                      <div class="uask-grid-2">
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_tf_who">Who Writes Content?</label>
                          <select id="uask_tf_who" name="trust_facts[who_writes]" class="uask-select">
                            <option value="editorial-team" <?php selected( (string) ( $tf_cur['who_writes'] ?? 'editorial-team' ), 'editorial-team' ); ?>>Genuine Editorial Team</option>
                            <option value="real-author" <?php selected( (string) ( $tf_cur['who_writes'] ?? '' ), 'real-author' ); ?>>Real Author Name</option>
                            <option value="pen-name" <?php selected( (string) ( $tf_cur['who_writes'] ?? '' ), 'pen-name' ); ?>>Consistent Disclosed Pen Name</option>
                            <option value="author-reviewer" <?php selected( (string) ( $tf_cur['who_writes'] ?? '' ), 'author-reviewer' ); ?>>Author + Real Reviewer</option>
                          </select>
                        </div>
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_tf_reply">Actual Contact Reply Window (Optional)</label>
                          <input class="uask-input" id="uask_tf_reply" name="trust_facts[reply_window]" value="<?php echo esc_attr( (string) ( $tf_cur['reply_window'] ?? '' ) ); ?>" placeholder="Leave blank to avoid fixed promises">
                        </div>
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_tf_retention">Contact Data Retention (Optional)</label>
                          <input class="uask-input" id="uask_tf_retention" name="trust_facts[data_retention]" value="<?php echo esc_attr( (string) ( $tf_cur['data_retention'] ?? '' ) ); ?>" placeholder="e.g. Deleted after inquiry is resolved">
                        </div>
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_tf_mission">Site Mission (1&ndash;2 honest sentences)</label>
                          <input class="uask-input" id="uask_tf_mission" name="trust_facts[mission]" value="<?php echo esc_attr( (string) ( $tf_cur['mission'] ?? '' ) ); ?>" placeholder="Why this site exists for its readers">
                        </div>
                      </div>
                      <div class="uask-grid-2" style="margin-top:8px;">
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_tf_sources">Actual Research / Source Process (Optional)</label>
                          <textarea class="uask-input" rows="2" id="uask_tf_sources" name="trust_facts[source_process]" placeholder="Only describe checks your team really performs"><?php echo esc_textarea( (string) ( $tf_cur['source_process'] ?? '' ) ); ?></textarea>
                        </div>
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_tf_corrections">Corrections Process (Optional)</label>
                          <textarea class="uask-input" rows="2" id="uask_tf_corrections" name="trust_facts[corrections_process]" placeholder="How reader corrections are handled"><?php echo esc_textarea( (string) ( $tf_cur['corrections_process'] ?? '' ) ); ?></textarea>
                        </div>
                      </div>
                      <div class="uask-pill-row" style="margin-top:10px;flex-wrap:wrap;gap:12px;">
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[has_adsense]" value="1" <?php checked( ! empty( $tf_cur['has_adsense'] ) ); ?>> Google AdSense</label>
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[has_analytics]" value="1" <?php checked( ! empty( $tf_cur['has_analytics'] ) ); ?>> Analytics (GA4)</label>
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[has_gtm]" value="1" <?php checked( ! empty( $tf_cur['has_gtm'] ) ); ?>> Tag Manager (GTM)</label>
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[has_affiliate]" value="1" <?php checked( ! empty( $tf_cur['has_affiliate'] ) ); ?>> Affiliate Links</label>
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[uses_ai]" value="1" <?php checked( ! empty( $tf_cur['uses_ai'] ) ); ?>> AI-Assisted Drafts</label>
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[has_testing]" value="1" <?php checked( ! empty( $tf_cur['has_testing'] ) ); ?>> Direct Hands-On Testing</label>
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[has_comments]" value="1" <?php checked( ! empty( $tf_cur['has_comments'] ) ); ?>> Public Comments</label>
                        <label class="uask-inline-check"><input type="checkbox" name="trust_facts[has_newsletter]" value="1" <?php checked( ! empty( $tf_cur['has_newsletter'] ) ); ?>> Newsletter</label>
                      </div>
                      <?php if ( ! empty( $tf_miss ) ) : ?>
                        <p class="uask-hint" style="margin-top:8px;color:#b45309;"><strong>Private Review Items:</strong> <?php echo esc_html( implode( ' · ', $tf_miss ) ); ?></p>
                      <?php endif; ?>
                    </div>
                  </details>

                  <div class="uask-grid-2">
                    <div class="uask-fields-stack">
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_tagline">Site Tagline <span class="req">*</span></label>
                        <input class="uask-input" id="uask_tagline" name="tagline">
                      </div>
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_hero_eyebrow">Homepage Eyebrow</label>
                        <input class="uask-input" id="uask_hero_eyebrow" name="hero_eyebrow">
                      </div>
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_hero_heading">Homepage Headline</label>
                        <input class="uask-input" id="uask_hero_heading" name="hero_heading">
                      </div>
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_hero_subtext">Homepage Intro</label>
                        <textarea class="uask-input" rows="2" id="uask_hero_subtext" name="hero_subtext"></textarea>
                      </div>
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_author_bio">Author E-E-A-T Bio</label>
                        <textarea class="uask-input" rows="3" id="uask_author_bio" name="author_bio"></textarea>
                      </div>
                    </div>

                    <div>
                      <label class="uask-field-label">Pages Generated Automatically</label>
                      <div class="uask-page-checks">
                        <?php
                        $plist = array(
                            'about-us'             => array( 'About Us', 'Header + Footer' ),
                            'contact-us'           => array( 'Contact Us', 'Header + Footer' ),
                            'editorial-policy'     => array( 'Editorial Policy', 'Footer' ),
                            'privacy-policy'       => array( 'Privacy Policy', 'Required for AdSense' ),
                            'terms-and-conditions' => array( 'Terms & Conditions', 'Footer Legal' ),
                            'cookie-policy'        => array( 'Cookie Policy', 'Footer Legal' ),
                            'disclaimer'           => array( 'Niche Disclaimer', 'Footer Legal' ),
                            'html-sitemap'         => array( 'HTML Sitemap', 'Footer Index' ),
                        );
                        foreach ( $plist as $ps => $pinfo ) :
                            ?>
                            <label class="uask-page-check-item" <?php echo 'privacy-policy' === $ps ? 'style="border-color:#93c5fd;background:#eff6ff;"' : ''; ?>>
                              <input type="checkbox" name="create_pages[]" value="<?php echo esc_attr( $ps ); ?>" checked>
                              <span><strong><?php echo esc_html( $pinfo[0] ); ?></strong><small><?php echo esc_html( $pinfo[1] ); ?></small></span>
                            </label>
                        <?php endforeach; ?>
                      </div>
                      <label class="uask-toggle-card" style="margin-top:12px;">
                        <input type="checkbox" name="publish_pages" value="1" checked>
                        <div>
                          <strong>Publish Trust &amp; Legal Pages Immediately</strong>
                          <span>Uncheck only if you prefer keeping new pages in Drafts first.</span>
                        </div>
                      </label>
                      <label class="uask-toggle-card" style="margin-top:8px;">
                        <input type="checkbox" name="overwrite_existing_pages" value="1">
                        <div>
                          <strong>Overwrite Existing Pages on Re-Run</strong>
                          <span>Keep unchecked to protect any manual edits or statuses you already published.</span>
                        </div>
                      </label>
                      <label class="uask-toggle-card" style="margin-top:8px;">
                        <input type="checkbox" id="uask_affiliate_disclosure" name="affiliate_disclosure" value="1">
                        <div>
                          <strong>Include FTC Affiliate Disclosure Notice</strong>
                          <span>Adds a compliant FTC 16 CFR Part 255 / <code>rel="sponsored"</code> notice to Disclaimer for review &amp; referral sites.</span>
                        </div>
                      </label>
                    </div>
                  </div>

                  <div style="display:flex;justify-content:space-between;align-items:center;margin:18px 0 8px;flex-wrap:wrap;gap:8px;">
                    <h3 style="margin:0;font-size:15px;">Review &amp; Edit Page HTML <span style="color:#dc2626;font-weight:800;">*</span></h3>
                    <button type="button" class="uask-btn uask-btn-outline uask-btn-sm" id="uask-toggle-html-preview">Visual Preview</button>
                  </div>
                  <div class="uask-preview-tabs">
                    <button type="button" class="uask-chip-btn is-active" data-preview-tab="about">About Us</button>
                    <button type="button" class="uask-chip-btn" data-preview-tab="editorial">Editorial Policy</button>
                    <button type="button" class="uask-chip-btn" data-preview-tab="contact">Contact Us</button>
                    <button type="button" class="uask-chip-btn" data-preview-tab="disclaimer">Niche Disclaimer</button>
                  </div>
                  <div id="uask-html-lint-msg" class="uask-hint" style="margin:6px 0;display:none;color:#b91c1c;"></div>
                  <div id="uask-html-visual-preview" style="display:none;background:#ffffff;border:1px solid #cbd5e1;border-radius:10px;padding:16px 20px;max-height:280px;overflow-y:auto;line-height:1.6;"></div>
                  <textarea class="uask-input uask-preview-area is-active" data-preview-box="about" id="uask_preview_about" name="preview_about_html" rows="7"></textarea>
                  <textarea class="uask-input uask-preview-area" data-preview-box="editorial" id="uask_preview_editorial" name="preview_editorial_html" rows="7"></textarea>
                  <textarea class="uask-input uask-preview-area" data-preview-box="contact" id="uask_preview_contact" name="preview_contact_html" rows="7"></textarea>
                  <textarea class="uask-input uask-preview-area" data-preview-box="disclaimer" id="uask_preview_disclaimer" name="preview_disclaimer_html" rows="7"></textarea>
                </div>

                <div class="uask-sheet-footer">
                  <button type="button" class="uask-btn uask-btn-ghost" data-prev-step="4">&larr; Previous</button>
                  <span class="uask-step-counter">Step 5 of 6</span>
                  <button type="button" class="uask-btn uask-btn-primary uask-btn-lg" data-next-step="6">Continue to SEO &amp; Launch &rarr;</button>
                </div>
              </section>

              <!-- STEP 6: ADSENSE, SEO & LAUNCH -->
              <section class="uask-step-panel" data-step-panel="6">
                <div class="uask-sheet-body">
                  <div class="uask-welcome-hero compact">
                    <span class="uask-step-kicker">Step 6 of 6 &middot; Final Launch</span>
                    <h2>AdSense Verification, Technical SEO &amp; Starter Article</h2>
                    <p>Configure your AdSense publisher ID, Schema JSON-LD, IndexNow auto-ping, and optional starter post before building everything.</p>
                  </div>

                  <div class="uask-grid-2" style="margin-top:18px;">
                    <div class="uask-mini-card">
                      <h3>Google AdSense &amp; Privacy</h3>
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_adsense_pub">AdSense Publisher ID (Optional now)</label>
                        <input class="uask-input" id="uask_adsense_pub" name="adsense_pub_id" value="<?php echo esc_attr( $seo['adsense_pub_id'] ); ?>" placeholder="pub-1234567890123456">
                        <p class="uask-hint">Outputs official <code>&lt;meta name="google-adsense-account"&gt;</code> verification + <code>/ads.txt</code> automatically.</p>
                      </div>
                      <div class="uask-grid-2" style="gap:8px;">
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_wiz_gsc">Google Search Console (Optional)</label>
                          <input class="uask-input" id="uask_wiz_gsc" name="gsc_verification" value="<?php echo esc_attr( $seo['gsc_verification'] ?? '' ); ?>" placeholder="GSC verification token">
                        </div>
                        <div class="uask-field-group">
                          <label class="uask-field-label" for="uask_wiz_bing">Bing Webmaster (Optional)</label>
                          <input class="uask-input" id="uask_wiz_bing" name="bing_verification" value="<?php echo esc_attr( $seo['bing_verification'] ?? '' ); ?>" placeholder="msvalidate.01 token">
                        </div>
                      </div>
                      <div class="uask-field-group">
                        <label class="uask-field-label" for="uask_wiz_ga4">Google Analytics 4 ID (Optional)</label>
                        <input class="uask-input" id="uask_wiz_ga4" name="ga4_measurement_id" value="<?php echo esc_attr( $seo['ga4_measurement_id'] ?? '' ); ?>" placeholder="G-XXXXXXXXXX">
                      </div>
                      <div class="uask-stack-checks">
                        <label><input type="checkbox" name="enable_auto_ads" value="1" <?php checked( ! empty( $seo['enable_auto_ads'] ) ); ?>> Enable AdSense Auto-Ads JS script in <code>&lt;head&gt;</code></label>
                        <input type="hidden" name="use_google_cmp" value="1">
                        <p class="uask-hint" style="margin:4px 0 0;"><strong>Official Google AdSense CMP Active:</strong> No custom plugin/theme cookie bar is shown — configure your official GDPR popup directly inside AdSense &rarr; Privacy &amp; Messaging.</p>
                      </div>
                      <div class="uask-field-group" style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;">
                        <label class="uask-field-label" for="uask_wizard_forward_email">Central Contact Forwarding Email (Recommended)</label>
                        <input type="email" class="uask-input" id="uask_wizard_forward_email" name="forward_email" value="<?php echo esc_attr( $seo['forward_email'] ); ?>" placeholder="Forward messages to your main Gmail/inbox">
                        <p class="uask-hint">Configure <strong>Cloudflare Email Routing</strong> (<code>support@domain</code> &rarr; Gmail) + an SMTP plugin (e.g. FluentSMTP) so contact emails never bounce or hit Spam.</p>
                      </div>
                    </div>

                    <div class="uask-mini-card">
                      <h3>Technical SEO, Schema &amp; Contact Form</h3>
                      <input type="hidden" name="allow_search_indexing_present" value="1">
                      <div class="uask-stack-checks">
                        <label><input type="checkbox" name="allow_search_indexing" value="1" <?php checked( ! empty( get_option( 'blog_public', 1 ) ) ); ?>> <strong>Allow Search Engine Indexing</strong> (uncheck while writing first 15 posts privately; turn ON before AdSense/GSC submit)</label>
                        <label><input type="checkbox" name="indexnow_enabled" value="1"> <strong>Optional: IndexNow Auto-Push</strong> (Bing/Yandex only &mdash; Google discovers via XML Sitemap &amp; Search Console)</label>
                        <label><input type="checkbox" name="enable_schema" value="1" checked> JSON-LD Schema (Organization, WebSite, BlogPosting, Breadcrumb)</label>
                        <label><input type="checkbox" name="enable_meta_og" value="1" checked> Meta Descriptions &amp; OpenGraph (auto-yields to Yoast/RankMath)</label>
                        <label><input type="checkbox" name="noindex_thin_archives" value="1" checked> Set <code>noindex, follow</code> on Search/Date/Thin Tag/Thin Category archives</label>
                        <label><input type="checkbox" name="redirect_attachments" value="1" checked> Redirect orphan attachment pages (301)</label>
                        <label><input type="checkbox" name="trim_wp_bloat" value="1" checked> Trim WP bloat (emoji JS, RSD, WLW, shortlinks)</label>
                        <label><input type="checkbox" id="uask_show_hero" name="show_hero" value="1" <?php checked( ! empty( $design['show_hero'] ) && isset( get_option( 'uask_design_settings', array() )['show_hero'] ) ); ?>> <strong>Show Homepage Hero Intro Box</strong> (optional banner below header; keep unchecked for clean article-first layout)</label>
                      </div>
                      <div class="uask-field-group" style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;">
                        <label class="uask-inline-check"><input type="checkbox" id="uask_use_cf7" name="use_cf7_instead" value="1"> Use Contact Form 7 instead of built-in Inbox form</label>
                        <input class="uask-input" id="uask_cf7_shortcode" name="cf7_shortcode" placeholder='[contact-form-7 id="123"]' style="margin-top:6px;">
                      </div>
                    </div>
                  </div>

                  <div class="uask-mini-card" id="uask-preflight-card" style="margin-top:16px;background:#f8fafc;">
                    <h3 style="margin-bottom:8px;">Pre-Launch Safety Check (Preflight)</h3>
                    <div id="uask-preflight-list" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px;font-size:12.5px;"></div>
                  </div>

                  <div class="uask-starter-box" style="margin-top:16px;">
                    <h3>Optional Starter Article Layout (Isolated After Launch)</h3>
                    <p class="uask-hint" style="margin-bottom:10px;">Runs cleanly AFTER theme, pages, menus, and permalinks succeed so your core site setup never times out.</p>
                    <div class="uask-wireframe-grid-3">
                      <label class="uask-wire-card compact is-selected">
                        <input type="radio" name="starter_post_mode" value="none" checked>
                        <div class="uask-wire-meta">
                          <strong>Skip / Clean Start (Recommended)</strong>
                          <span>Avoid template posts — write every article manually.</span>
                        </div>
                      </label>
                      <label class="uask-wire-card compact">
                        <input type="radio" name="starter_post_mode" value="draft">
                        <div class="uask-wire-meta">
                          <strong>Save 1 Formatting Draft</strong>
                          <span>Private draft only to see Summary/TOC/Table styling.</span>
                        </div>
                      </label>
                      <div class="uask-wire-card compact"><div class="uask-wire-meta">
                                <strong>Publish after review</strong>
                                <span>Open Posts to verify facts, replace examples and publish your draft.</span>
                            </div></div>
                    </div>
                    <label class="uask-inline-check" style="margin-top:10px;">
                      <input type="checkbox" id="uask_starter_use_ai" name="starter_use_ai" value="1">
                      <span>Write this starter article via AI using my Step 5 or Saved API key (25s budget)</span>
                    </label>
                  </div>

                  <?php
                  $rec_plugins = self::get_recommended_plugins();
                  if ( ! function_exists( 'get_plugins' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
                      require_once ABSPATH . 'wp-admin/includes/plugin.php';
                  }
                  $all_installed = function_exists( 'get_plugins' ) ? get_plugins() : array();
                  ?>
                  <div class="uask-mini-card" id="uask-rec-plugins-card" style="margin-top:16px;border-left:4px solid #047857;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                      <div>
                        <h3 style="margin:0;">Optional Recommended Companion Plugins (Speed &amp; Email Delivery)</h3>
                        <p class="uask-hint" style="margin:2px 0 0;">Checked plugins auto-install &amp; activate right after Launch completes, or click <strong>Install &amp; Activate Selected</strong> now.</p>
                      </div>
                      <button type="button" class="uask-btn uask-btn-outline uask-btn-sm" id="uask-install-rec-plugins-btn">Install &amp; Activate Selected Plugins</button>
                    </div>
                    <div style="display:grid;gap:8px;">
                      <?php foreach ( $rec_plugins as $pslug => $pmeta ) : ?>
                        <?php
                        $pactive    = function_exists( 'is_plugin_active' ) && is_plugin_active( $pmeta['file'] );
                        $pinstalled = isset( $all_installed[ $pmeta['file'] ] );
                        $pchecked   = $pactive || ! empty( $pmeta['default'] );
                        $pbadge     = $pactive ? 'Active &#10003;' : ( $pinstalled ? 'Installed (Will Activate)' : ( ! empty( $pmeta['default'] ) ? 'Recommended' : 'Optional' ) );
                        $pcol       = $pactive ? '#166534' : ( $pinstalled ? '#92400e' : '#1e3a8a' );
                        $pbg        = $pactive ? '#dcfce7' : ( $pinstalled ? '#fef3c7' : '#eff6ff' );
                        ?>
                        <label class="uask-toggle-card" data-rec-row="<?php echo esc_attr( $pslug ); ?>" style="margin:0;align-items:center;justify-content:space-between;gap:12px;">
                          <div style="display:flex;align-items:flex-start;gap:10px;">
                            <input type="checkbox" class="uask-rec-plugin-cb" data-slug="<?php echo esc_attr( $pslug ); ?>" data-name="<?php echo esc_attr( $pmeta['name'] ); ?>" data-active="<?php echo $pactive ? '1' : '0'; ?>" <?php checked( $pchecked ); ?> <?php disabled( $pactive ); ?>>
                            <div>
                              <strong><?php echo esc_html( $pmeta['name'] ); ?></strong>
                              <span><?php echo esc_html( $pmeta['desc'] ); ?></span>
                            </div>
                          </div>
                          <span class="uask-rec-status" data-rec-badge="<?php echo esc_attr( $pslug ); ?>" style="white-space:nowrap;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:999px;background:<?php echo esc_attr( $pbg ); ?>;color:<?php echo esc_attr( $pcol ); ?>;"><?php echo $pbadge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        </label>
                      <?php endforeach; ?>
                    </div>
                    <div id="uask-rec-plugins-status" style="margin-top:8px;font-size:12.5px;font-weight:600;color:#334155;"></div>
                  </div>

                  <div id="uask-launch-progress-box" class="uask-mini-card" style="display:none;margin-top:16px;border-color:#93c5fd;background:#eff6ff;">
                    <h3 id="uask-launch-title" style="margin-bottom:8px;">Launching Website in Safe Chunked Steps...</h3>
                    <div style="height:10px;background:#dbeafe;border-radius:99px;overflow:hidden;margin-bottom:10px;">
                      <div id="uask-launch-bar" style="height:100%;width:0%;background:#1d4ed8;transition:width 0.25s ease;"></div>
                    </div>
                    <div id="uask-launch-status" style="font-size:13px;font-weight:600;color:#1e3a8a;">Starting...</div>
                    <div id="uask-launch-actions" style="display:none;margin-top:12px;gap:10px;flex-wrap:wrap;"></div>
                  </div>
                </div>

                <div class="uask-sheet-footer">
                  <button type="button" class="uask-btn uask-btn-ghost" data-prev-step="5">&larr; Previous</button>
                  <span class="uask-step-counter">Step 6 of 6 &middot; Ready</span>
                  <button type="submit" id="uask-launch-submit-btn" class="uask-btn uask-btn-launch uask-btn-lg">&#128640; Build &amp; Launch Website</button>
                </div>
              </section>
            </form>
          </main>
        </div>
        <?php
    }
}
