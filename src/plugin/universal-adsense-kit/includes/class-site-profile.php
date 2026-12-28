<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Versioned Site Knowledge Profile (P4 v2.5.0).
 *
 * Separates:
 * - Public-safe `uask_site_profile` (flat backward-compatible keys + schema version & safe localization)
 * - Private non-autoloaded `uask_editorial_profile` (reader problem, expertise, evidence, sources, limits)
 * - Non-autoloaded `uask_topic_plan` (owned by UASK_Topic_Planner)
 *
 * Never included in Stage 3 MU runtime. Survives Stage 1 setup removal so Writer, Checker,
 * Content Ops, and Readiness Audit stay profile-aware. Purged cleanly in Stage 2/3.
 */
class UASK_Site_Profile {

    const SCHEMA_VERSION   = 1;
    const PUBLIC_OPT       = 'uask_site_profile';
    const EDITORIAL_OPT    = 'uask_editorial_profile';
    const TOPIC_PLAN_OPT   = 'uask_topic_plan';

    /**
     * Allowlisted keys permitted in public-safe `uask_site_profile` (never private notes or secrets).
     *
     * @var string[]
     */
    private static $public_keys = array(
        'schema_version', 'profile_revision', 'site_name', 'domain', 'niche', 'custom_niche',
        'niche_label', 'sub_angle', 'specialization_id', 'category_ids', 'audience',
        'knowledge_level', 'country', 'target_regions', 'language', 'locale', 'direction',
        'spelling_variant', 'currency', 'units', 'date_format', 'tagline', 'short_title',
        'tone', 'author_name', 'author_role', 'locked_fields', 'content_fingerprint',
        'updated_at', 'migration_version', 'design_family_hint', 'tool_hints',
    );

    /**
     * Private non-autoloaded keys stored strictly in `uask_editorial_profile`.
     *
     * @var string[]
     */
    private static $editorial_keys = array(
        'schema_version', 'profile_revision', 'reader_problem', 'expertise', 'vocabulary',
        'preferred_terms', 'avoided_terms', 'approved_sources', 'evidence_available',
        'evidence_limits', 'restricted_topics', 'review_requirements', 'field_provenance',
        'validation_status', 'updated_at',
    );

    /**
     * Load declarative niche catalog cleanly.
     *
     * @return array
     */
    public static function catalog() {
        static $cache = null;
        if ( null !== $cache ) {
            return $cache;
        }
        $file = UASK_PATH . 'includes/data-niche-profiles.php';
        $data = file_exists( $file ) ? include $file : array();
        $cache = is_array( $data ) ? $data : array( 'groups' => array(), 'regions' => array(), 'niches' => array() );
        return $cache;
    }

    /**
     * Retrieve region presets for independent market/currency/units selection.
     *
     * @return array
     */
    public static function regions() {
        return (array) ( self::catalog()['regions'] ?? array() );
    }

    /**
     * Return full niche definition or fallback custom definition.
     *
     * @param string $niche Niche slug.
     * @return array
     */
    public static function niche_spec( $niche ) {
        $niches = (array) ( self::catalog()['niches'] ?? array() );
        $key    = sanitize_key( (string) $niche );
        return $niches[ $key ] ?? ( $niches['custom'] ?? array() );
    }

    /**
     * Return specializations for a niche (or all specializations keyed by ID when empty).
     *
     * @param string $niche Optional niche key.
     * @return array
     */
    public static function specializations( $niche = '' ) {
        $niches = (array) ( self::catalog()['niches'] ?? array() );
        if ( '' !== $niche ) {
            $key = sanitize_key( (string) $niche );
            return (array) ( $niches[ $key ]['specializations'] ?? array() );
        }
        $all = array();
        foreach ( $niches as $nk => $cfg ) {
            foreach ( (array) ( $cfg['specializations'] ?? array() ) as $sid => $sdata ) {
                $sdata['niche'] = $nk;
                $all[ $sid ]    = $sdata;
            }
        }
        return $all;
    }

    /**
     * Infer sensible defaults for currency, units, spelling, locale, and direction from language + region.
     *
     * @param string $language Language code ('en', 'de', 'ur', etc.).
     * @param string $region   Region code ('uk', 'us', 'de', 'global', etc.).
     * @return array
     */
    public static function locale_defaults( $language, $region = '' ) {
        $lang = sanitize_key( (string) $language );
        $langs = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array();
        if ( ! isset( $langs[ $lang ] ) ) {
            $lang = 'en';
        }
        $lang_meta = $langs[ $lang ] ?? array( 'bcp47' => 'en-US', 'rtl' => false );
        $regions   = self::regions();
        $reg_map   = array(
            'en' => 'global', 'de' => 'de', 'fr' => 'fr', 'es' => 'es', 'it' => 'it',
            'pt' => 'br', 'tr' => 'tr', 'id' => 'id', 'ar' => 'mena', 'ur' => 'pk',
        );
        $rkey = sanitize_key( (string) $region );
        if ( '' === $rkey || ! isset( $regions[ $rkey ] ) ) {
            $rkey = $reg_map[ $lang ] ?? 'global';
        }
        $rm = $regions[ $rkey ] ?? array( 'currency' => 'USD', 'units' => 'metric', 'spelling' => $lang_meta['bcp47'] );
        return array(
            'language'         => $lang,
            'target_regions'   => $rkey,
            'locale'           => (string) ( $lang_meta['bcp47'] ?? 'en-US' ),
            'direction'        => ! empty( $lang_meta['rtl'] ) ? 'rtl' : 'ltr',
            'currency'         => (string) ( $rm['currency'] ?? 'USD' ),
            'units'            => (string) ( $rm['units'] ?? 'metric' ),
            'spelling_variant' => 'en' === $lang ? ( in_array( $rkey, array( 'uk', 'ca', 'au' ), true ) ? $rm['spelling'] : 'en-US' ) : (string) ( $lang_meta['bcp47'] ?? 'en-US' ),
            'date_format'      => 'en' === $lang && 'us' === $rkey ? 'M j, Y' : 'j M Y',
        );
    }

    /**
     * Load merged Site Knowledge Profile (migrates legacy v2.4.0 flat `uask_site_profile` in memory cleanly).
     * Never silently downgrades a newer unknown `schema_version`.
     *
     * @param bool $include_editorial Include private `uask_editorial_profile` fields (default true in admin).
     * @return array
     */
    public static function get( $include_editorial = true ) {
        $raw_pub = get_option( self::PUBLIC_OPT, array() );
        if ( ! is_array( $raw_pub ) ) {
            $raw_pub = array();
        }
        $raw_ed = $include_editorial ? get_option( self::EDITORIAL_OPT, array() ) : array();
        if ( ! is_array( $raw_ed ) ) {
            $raw_ed = array();
        }

        $legacy_ver = isset( $raw_pub['schema_version'] ) ? (int) $raw_pub['schema_version'] : 0;
        if ( $legacy_ver > self::SCHEMA_VERSION ) {
            // Preserve unknown newer schema verbatim without destructive downgrade.
            return array_merge( $raw_pub, array( '_newer_schema' => true ) );
        }

        $lang = sanitize_key( (string) ( $raw_pub['language'] ?? get_option( 'uask_site_language', 'en' ) ) );
        $ldef = self::locale_defaults( $lang, (string) ( $raw_pub['target_regions'] ?? '' ) );
        $nkey = sanitize_key( (string) ( $raw_pub['niche'] ?? '' ) );
        $spec = self::niche_spec( $nkey );
        $sid  = sanitize_key( (string) ( $raw_pub['specialization_id'] ?? '' ) );
        $sdef = '' !== $sid ? ( self::specializations( $nkey )[ $sid ] ?? array() ) : array();

        $defaults = array(
            'schema_version'      => self::SCHEMA_VERSION,
            'profile_revision'    => max( 0, (int) ( $raw_pub['profile_revision'] ?? 0 ) ),
            'site_name'           => trim( (string) get_bloginfo( 'name' ) ),
            'domain'              => strtolower( (string) ( wp_parse_url( home_url(), PHP_URL_HOST ) ?: '' ) ),
            'niche'               => $nkey,
            'custom_niche'        => '',
            'niche_label'         => 'custom' === $nkey ? '' : (string) ( $spec['label'] ?? '' ),
            'sub_angle'           => '',
            'specialization_id'   => '' !== $sid && ! empty( $sdef ) ? $sid : '',
            'category_ids'        => array(),
            'audience'            => (string) ( $sdef['audience'] ?? ( $spec['audience'] ?? '' ) ),
            'knowledge_level'     => 'beginner',
            'country'             => (string) ( self::regions()[ $ldef['target_regions'] ]['label'] ?? 'Worldwide' ),
            'target_regions'      => $ldef['target_regions'],
            'language'            => $ldef['language'],
            'locale'              => $ldef['locale'],
            'direction'           => $ldef['direction'],
            'spelling_variant'    => $ldef['spelling_variant'],
            'currency'            => $ldef['currency'],
            'units'               => $ldef['units'],
            'date_format'         => $ldef['date_format'],
            'tagline'             => trim( (string) get_bloginfo( 'description' ) ),
            'short_title'         => '',
            'tone'                => (string) ( $spec['tone'] ?? 'clear, practical, and helpful' ),
            'author_name'         => '',
            'author_role'         => 'Managing Editor',
            'locked_fields'       => array(),
            'content_fingerprint' => '',
            'updated_at'          => '',
            'migration_version'   => $legacy_ver < self::SCHEMA_VERSION ? $legacy_ver : self::SCHEMA_VERSION,
            'design_family_hint'  => (string) ( $spec['group'] ?? 'general' ),
            'tool_hints'          => (array) ( $spec['tools'] ?? array() ),
        );

        $merged = array_merge( $defaults, array_intersect_key( $raw_pub, array_flip( self::$public_keys ) ) );
        $merged['category_ids']  = array_values( array_unique( array_filter( array_map( 'intval', (array) ( $merged['category_ids'] ?? array() ) ) ) ) );
        $merged['locked_fields'] = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) ( $merged['locked_fields'] ?? array() ) ) ) ) );
        $merged['tool_hints']    = array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $merged['tool_hints'] ?? array() ) ) ) );

        if ( $include_editorial ) {
            $ed_defaults = array(
                'reader_problem'      => (string) ( $sdef['problem'] ?? ( $spec['problem'] ?? '' ) ),
                'expertise'           => '',
                'vocabulary'          => (array) ( $spec['vocabulary'] ?? array() ),
                'preferred_terms'     => array(),
                'avoided_terms'       => (array) ( $spec['avoid_terms'] ?? array() ),
                'approved_sources'    => array(),
                'evidence_available'  => '',
                'evidence_limits'     => (string) ( $spec['limits'] ?? '' ),
                'restricted_topics'   => array(),
                'review_requirements' => array(),
                'field_provenance'    => array(),
                'validation_status'   => 'unreviewed',
            );
            $ed_filtered = array_intersect_key( $raw_ed, array_flip( self::$editorial_keys ) );
            foreach ( $ed_defaults as $k => $dv ) {
                if ( isset( $ed_filtered[ $k ] ) && ( is_array( $ed_filtered[ $k ] ) ? ! empty( $ed_filtered[ $k ] ) : '' !== trim( (string) $ed_filtered[ $k ] ) ) ) {
                    $merged[ $k ] = $ed_filtered[ $k ];
                } else {
                    $merged[ $k ] = $dv;
                }
            }
        }

        if ( '' === (string) $merged['content_fingerprint'] ) {
            $merged['content_fingerprint'] = self::evidence_fingerprint( $merged );
        }
        return $merged;
    }

    /**
     * Split array strictly into normalized list of short terms.
     *
     * @param mixed $raw Array or CSV/newline string.
     * @param int   $max Max items.
     * @return string[]
     */
    public static function clean_list( $raw, $max = 30 ) {
        $items = is_array( $raw ) ? $raw : preg_split( '/[\r\n,،]+/u', (string) $raw );
        $out   = array();
        $seen  = array();
        foreach ( (array) $items as $it ) {
            if ( ! is_scalar( $it ) ) {
                continue;
            }
            $t = trim( sanitize_text_field( (string) $it ) );
            if ( '' === $t ) {
                continue;
            }
            $k = function_exists( 'mb_strtolower' ) ? mb_strtolower( $t, 'UTF-8' ) : strtolower( $t );
            if ( isset( $seen[ $k ] ) ) {
                continue;
            }
            $seen[ $k ] = true;
            $out[]      = $t;
            if ( count( $out ) >= $max ) {
                break;
            }
        }
        return $out;
    }

    /**
     * Hash ONLY evidence-bearing profile fields so cosmetic edits (e.g., short_title)
     * do NOT falsely invalidate P3 Contribution reviews or P2 DeepScan evidence.
     *
     * @param array|null $profile Optional profile array; loads stored if null.
     * @return string SHA-256 hex digest.
     */
    public static function evidence_fingerprint( $profile = null ) {
        $p = is_array( $profile ) ? $profile : self::get( true );
        $core = array(
            'niche'               => (string) ( $p['niche'] ?? '' ),
            'custom_niche'        => (string) ( $p['custom_niche'] ?? '' ),
            'specialization_id'   => (string) ( $p['specialization_id'] ?? '' ),
            'sub_angle'           => (string) ( $p['sub_angle'] ?? '' ),
            'audience'            => (string) ( $p['audience'] ?? '' ),
            'knowledge_level'     => (string) ( $p['knowledge_level'] ?? '' ),
            'country'             => (string) ( $p['country'] ?? '' ),
            'target_regions'      => (string) ( $p['target_regions'] ?? '' ),
            'language'            => (string) ( $p['language'] ?? '' ),
            'currency'            => (string) ( $p['currency'] ?? '' ),
            'units'               => (string) ( $p['units'] ?? '' ),
            'reader_problem'      => (string) ( $p['reader_problem'] ?? '' ),
            'expertise'           => (string) ( $p['expertise'] ?? '' ),
            'evidence_available'  => (string) ( $p['evidence_available'] ?? '' ),
            'evidence_limits'     => (string) ( $p['evidence_limits'] ?? '' ),
            'restricted_topics'   => (array) ( $p['restricted_topics'] ?? array() ),
            'review_requirements' => (array) ( $p['review_requirements'] ?? array() ),
        );
        return hash( 'sha256', (string) wp_json_encode( $core ) );
    }

    /**
     * Save versioned public + private editorial profiles with precedence & revision conflict check.
     *
     * @param array    $input             Submitted field map.
     * @param int|null $expected_revision Optional optimistic concurrency guard (null skips check).
     * @param string   $source            Provenance label ('owner', 'wizard', 'migration', 'import').
     * @return array|WP_Error Saved merged profile or WP_Error on conflict/newer schema/write failure.
     */
    public static function save( $input, $expected_revision = null, $source = 'owner' ) {
        $existing_pub = get_option( self::PUBLIC_OPT, array() );
        $existing_pub = is_array( $existing_pub ) ? $existing_pub : array();
        if ( isset( $existing_pub['schema_version'] ) && (int) $existing_pub['schema_version'] > self::SCHEMA_VERSION ) {
            return new WP_Error( 'uask_newer_schema', 'This site uses a newer Site Profile schema. Update the plugin before editing.' );
        }
        $cur_rev = max( 0, (int) ( $existing_pub['profile_revision'] ?? 0 ) );
        if ( null !== $expected_revision && (int) $expected_revision !== $cur_rev ) {
            return new WP_Error( 'uask_profile_conflict', 'The site profile was updated in another tab or by another editor. Reload before saving.' );
        }

        $prev_full = self::get( true );
        $prev_fp   = self::evidence_fingerprint( $prev_full );
        $existing_locked = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) ( $existing_pub['locked_fields'] ?? array() ) ) ) ) );
        $locked = ( ( 'owner' === $source || 0 === $cur_rev ) && isset( $input['locked_fields'] ) )
            ? array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) $input['locked_fields'] ) ) ) )
            : $existing_locked;

        $merged_in = is_array( $input ) ? $input : array();
        // Owner-locked fields resist ALL non-owner overwrites after initial creation (including autopilot & wizard re-runs).
        if ( 'owner' !== $source && $cur_rev > 0 ) {
            foreach ( $locked as $lf ) {
                if ( array_key_exists( $lf, $prev_full ) ) {
                    $merged_in[ $lf ] = $prev_full[ $lf ];
                }
            }
        }

        $lang_raw = sanitize_key( (string) ( $merged_in['language'] ?? $prev_full['language'] ) );
        $reg_raw  = sanitize_key( (string) ( $merged_in['target_regions'] ?? $prev_full['target_regions'] ) );
        $ldef     = self::locale_defaults( $lang_raw, $reg_raw );
        $niche    = sanitize_key( (string) ( $merged_in['niche'] ?? $prev_full['niche'] ) );
        $spec     = self::niche_spec( $niche );
        $sid      = sanitize_key( (string) ( $merged_in['specialization_id'] ?? $prev_full['specialization_id'] ) );
        if ( '' !== $sid && ! isset( self::specializations( $niche )[ $sid ] ) ) {
            $sid = '';
        }

        $new_rev = $cur_rev + 1;
        $now     = gmdate( 'c' );
        $cur_in  = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) ( $merged_in['currency'] ?? $ldef['currency'] ) ) );
        if ( 3 !== strlen( $cur_in ) ) {
            $cur_in = $ldef['currency'];
        }
        $units_in = sanitize_key( (string) ( $merged_in['units'] ?? $ldef['units'] ) );
        if ( ! in_array( $units_in, array( 'metric', 'imperial', 'mixed' ), true ) ) {
            $units_in = $ldef['units'];
        }
        $lvl_in = sanitize_key( (string) ( $merged_in['knowledge_level'] ?? $prev_full['knowledge_level'] ) );
        if ( ! in_array( $lvl_in, array( 'beginner', 'intermediate', 'advanced', 'mixed' ), true ) ) {
            $lvl_in = 'beginner';
        }
        $country_in = trim( sanitize_text_field( (string) ( $merged_in['country'] ?? '' ) ) );
        if ( '' === $country_in ) {
            $country_in = (string) ( self::regions()[ $ldef['target_regions'] ]['label'] ?? 'Worldwide' );
        }

        $pub = array(
            'schema_version'      => self::SCHEMA_VERSION,
            'profile_revision'    => $new_rev,
            'site_name'           => sanitize_text_field( (string) ( $merged_in['site_name'] ?? $prev_full['site_name'] ) ),
            'domain'              => strtolower( sanitize_text_field( (string) ( $merged_in['domain'] ?? $prev_full['domain'] ) ) ),
            'niche'               => $niche,
            'custom_niche'        => sanitize_text_field( (string) ( $merged_in['custom_niche'] ?? $prev_full['custom_niche'] ) ),
            'niche_label'         => sanitize_text_field( (string) ( $merged_in['niche_label'] ?? ( 'custom' === $niche ? ( $merged_in['custom_niche'] ?? '' ) : ( $spec['label'] ?? $niche ) ) ) ),
            'sub_angle'           => sanitize_text_field( (string) ( $merged_in['sub_angle'] ?? $prev_full['sub_angle'] ) ),
            'specialization_id'   => $sid,
            'category_ids'        => array_values( array_unique( array_filter( array_map( 'intval', (array) ( $merged_in['category_ids'] ?? $prev_full['category_ids'] ) ) ) ) ),
            'audience'            => sanitize_text_field( (string) ( $merged_in['audience'] ?? $prev_full['audience'] ) ),
            'knowledge_level'     => $lvl_in,
            'country'             => $country_in,
            'target_regions'      => $ldef['target_regions'],
            'language'            => $ldef['language'],
            'locale'              => $ldef['locale'],
            'direction'           => $ldef['direction'],
            'spelling_variant'    => sanitize_text_field( (string) ( $merged_in['spelling_variant'] ?? $ldef['spelling_variant'] ) ),
            'currency'            => $cur_in,
            'units'               => $units_in,
            'date_format'         => sanitize_text_field( (string) ( $merged_in['date_format'] ?? $ldef['date_format'] ) ),
            'tagline'             => sanitize_text_field( (string) ( $merged_in['tagline'] ?? $prev_full['tagline'] ) ),
            'short_title'         => sanitize_text_field( (string) ( $merged_in['short_title'] ?? $prev_full['short_title'] ) ),
            'tone'                => sanitize_text_field( (string) ( $merged_in['tone'] ?? $prev_full['tone'] ) ),
            'author_name'         => sanitize_text_field( (string) ( $merged_in['author_name'] ?? $prev_full['author_name'] ) ),
            'author_role'         => sanitize_text_field( (string) ( $merged_in['author_role'] ?? $prev_full['author_role'] ) ),
            'locked_fields'       => $locked,
            'updated_at'          => $now,
            'migration_version'   => self::SCHEMA_VERSION,
            'design_family_hint'  => (string) ( $spec['group'] ?? 'general' ),
            'tool_hints'          => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $spec['tools'] ?? array() ) ) ) ),
        );

        $provenance = is_array( $prev_full['field_provenance'] ?? null ) ? $prev_full['field_provenance'] : array();
        foreach ( array_keys( $merged_in ) as $pk ) {
            if ( is_string( $pk ) ) {
                $provenance[ sanitize_key( $pk ) ] = sanitize_key( $source );
            }
        }

        $ed = array(
            'schema_version'      => self::SCHEMA_VERSION,
            'profile_revision'    => $new_rev,
            'reader_problem'      => sanitize_textarea_field( (string) ( $merged_in['reader_problem'] ?? $prev_full['reader_problem'] ) ),
            'expertise'           => sanitize_textarea_field( (string) ( $merged_in['expertise'] ?? $prev_full['expertise'] ) ),
            'vocabulary'          => self::clean_list( $merged_in['vocabulary'] ?? $prev_full['vocabulary'], 40 ),
            'preferred_terms'     => self::clean_list( $merged_in['preferred_terms'] ?? $prev_full['preferred_terms'], 40 ),
            'avoided_terms'       => self::clean_list( $merged_in['avoided_terms'] ?? $prev_full['avoided_terms'], 40 ),
            'approved_sources'    => self::clean_list( $merged_in['approved_sources'] ?? $prev_full['approved_sources'], 40 ),
            'evidence_available'  => sanitize_textarea_field( (string) ( $merged_in['evidence_available'] ?? $prev_full['evidence_available'] ) ),
            'evidence_limits'     => sanitize_textarea_field( (string) ( $merged_in['evidence_limits'] ?? $prev_full['evidence_limits'] ) ),
            'restricted_topics'   => self::clean_list( $merged_in['restricted_topics'] ?? $prev_full['restricted_topics'], 30 ),
            'review_requirements' => self::clean_list( $merged_in['review_requirements'] ?? $prev_full['review_requirements'], 20 ),
            'field_provenance'    => $provenance,
            'validation_status'   => ( '' !== trim( (string) ( $merged_in['expertise'] ?? $prev_full['expertise'] ) ) || '' !== trim( (string) ( $merged_in['evidence_available'] ?? $prev_full['evidence_available'] ) ) ) ? 'owner_supplied' : 'defaults_only',
            'updated_at'          => $now,
        );

        $new_fp = self::evidence_fingerprint( array_merge( $pub, $ed ) );
        $pub['content_fingerprint'] = $new_fp;

        update_option( self::PUBLIC_OPT, $pub, false );
        update_option( self::EDITORIAL_OPT, $ed, false );

        // Verify persistence after write (guard against silent DB rejection).
        $chk_pub = get_option( self::PUBLIC_OPT, array() );
        $chk_ed  = get_option( self::EDITORIAL_OPT, array() );
        if ( (int) ( $chk_pub['profile_revision'] ?? 0 ) !== $new_rev || (int) ( $chk_ed['profile_revision'] ?? 0 ) !== $new_rev ) {
            return new WP_Error( 'uask_profile_write', 'Could not verify saved Site Profile in database. Check DB access and retry.' );
        }

        // Only invalidate audit revision when evidence-bearing fields actually changed.
        if ( $new_fp !== $prev_fp ) {
            update_option( 'uask_audit_revision', wp_generate_uuid4(), false );
        }
        return array_merge( $pub, $ed );
    }

    /**
     * Build 3 deterministic, editable brand / site-title / slogan alternatives with logo-fit guidance.
     * Never claims domain availability.
     *
     * @param array $profile Site profile input.
     * @return array[]
     */
    public static function brand_alternatives( $profile ) {
        $site  = trim( (string) ( $profile['site_name'] ?? get_bloginfo( 'name' ) ) );
        $niche = sanitize_key( (string) ( $profile['niche'] ?? 'custom' ) );
        $label = trim( (string) ( $profile['niche_label'] ?? '' ) );
        $sub   = trim( (string) ( $profile['sub_angle'] ?? '' ) );
        $focus = '' !== $sub ? $sub : ( '' !== $label ? $label : $site );
        $base  = '' !== $site ? $site : 'Editorial Hub';
        $short = trim( implode( ' ', array_slice( preg_split( '/\s+/u', $base ) ?: array( $base ), 0, 2 ) ) );

        $tag_pools = array(
            'gardening'  => array(
                'Grow fresh food in the space you have.',
                'Practical soil, watering, and seasonal plant guides.',
                'Clear container and garden steps for real homes.',
            ),
            'technology' => array(
                'Clear troubleshooting steps and safe tech guides.',
                'Practical fixes, checks, and setup notes.',
                'Version-aware software and hardware help.',
            ),
            'food'       => array(
                'Dependable everyday recipes with clear kitchen steps.',
                'Measured ingredients, smart swaps, and real timing.',
                'Practical home cooking for busy weeknights.',
            ),
        );
        $tags = $tag_pools[ $niche ] ?? array(
            "Practical {$focus} guides made clear.",
            "Helpful {$focus} steps, checks, and examples.",
            "Clear {$focus} answers for everyday readers.",
        );
        $short_fn = static function ( $s ) {
            return function_exists( 'mb_strlen' ) ? mb_strlen( $s, 'UTF-8' ) : strlen( $s );
        };

        return array(
            array(
                'id'          => 'direct',
                'title'       => $base,
                'short_title' => $short,
                'tagline'     => $tags[0],
                'rationale'   => 'Direct brand match for recognition and header clarity (domain availability not checked).',
                'logo_fit'    => $short_fn( $short ) <= 16 ? 'compact' : 'wide',
            ),
            array(
                'id'          => 'desk',
                'title'       => $short . ' Desk',
                'short_title' => $short,
                'tagline'     => $tags[1],
                'rationale'   => 'Editorial desk framing that separates publishing identity from individual staff names.',
                'logo_fit'    => $short_fn( $short . ' Desk' ) <= 18 ? 'compact' : 'wide',
            ),
            array(
                'id'          => 'guides',
                'title'       => $short . ' Guides',
                'short_title' => $short,
                'tagline'     => $tags[2],
                'rationale'   => 'Task-oriented label highlighting practical reader value on mobile and search snippets.',
                'logo_fit'    => $short_fn( $short . ' Guides' ) <= 18 ? 'compact' : 'wide',
            ),
        );
    }

    /**
     * Safe portable export (excludes private editorial notes, emails, publisher IDs, author identity, logos, secrets).
     *
     * @return array
     */
    public static function export_portable() {
        $p = self::get( false );
        unset( $p['author_name'], $p['author_role'], $p['category_ids'], $p['updated_at'] );
        $p['exported_from_domain'] = (string) ( $p['domain'] ?? '' );
        $p['portable_only']        = true;
        return $p;
    }

    /**
     * Validate & import portable profile JSON safely.
     * Requires explicit confirmation when imported from a different domain.
     *
     * @param array $data                 Decoded portable profile array.
     * @param bool  $confirm_cross_domain Explicit operator confirmation for cross-domain import.
     * @return array|WP_Error Saved profile or error.
     */
    public static function import_portable( $data, $confirm_cross_domain = false ) {
        if ( ! is_array( $data ) || empty( $data['schema_version'] ) ) {
            return new WP_Error( 'uask_bad_profile', 'Invalid portable profile JSON.' );
        }
        if ( (int) $data['schema_version'] > self::SCHEMA_VERSION ) {
            return new WP_Error( 'uask_newer_schema', 'Portable profile uses a newer schema version.' );
        }
        $src_domain = strtolower( trim( (string) ( $data['exported_from_domain'] ?? ( $data['domain'] ?? '' ) ) ) );
        $cur_domain = strtolower( (string) ( wp_parse_url( home_url(), PHP_URL_HOST ) ?: '' ) );
        if ( '' !== $src_domain && '' !== $cur_domain && $src_domain !== $cur_domain && ! $confirm_cross_domain ) {
            return new WP_Error( 'uask_cross_domain', 'Profile originated from ' . $src_domain . '. Confirm cross-domain import explicitly before applying.' );
        }
        // Strip identity, category IDs, private notes, emails, publisher IDs, secrets, and old internal URLs.
        $allowed = array(
            'niche', 'custom_niche', 'niche_label', 'sub_angle', 'specialization_id',
            'audience', 'knowledge_level', 'country', 'target_regions', 'language',
            'spelling_variant', 'currency', 'units', 'date_format', 'tone', 'tagline',
        );
        $clean = array_intersect_key( $data, array_flip( $allowed ) );
        $clean['domain']       = $cur_domain;
        $clean['category_ids'] = array();
        return self::save( $clean, null, 'import' );
    }

    /**
     * Check whether an external SEO plugin already owns meta/schema/sitemap output.
     *
     * @return string[] Detected active SEO plugin labels.
     */
    public static function detect_seo_conflicts() {
        $found = array();
        if ( defined( 'WPSEO_VERSION' ) ) { $found[] = 'Yoast SEO'; }
        if ( defined( 'RANK_MATH_VERSION' ) ) { $found[] = 'Rank Math'; }
        if ( defined( 'AIOSEO_VERSION' ) ) { $found[] = 'All in One SEO'; }
        if ( defined( 'SEOPRESS_VERSION' ) ) { $found[] = 'SEOPress'; }
        if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) { $found[] = 'The SEO Framework'; }
        return $found;
    }

    /**
     * Return concise sanitized Writer context (excludes private editorial notes & full DB dumps).
     *
     * @return array
     */
    public static function writer_context() {
        $p = self::get( true );
        return array(
            'site_name'         => (string) ( $p['site_name'] ?? '' ),
            'niche'             => (string) ( $p['niche'] ?? '' ),
            'niche_label'       => (string) ( $p['niche_label'] ?? '' ),
            'specialization_id' => (string) ( $p['specialization_id'] ?? '' ),
            'sub_angle'         => (string) ( $p['sub_angle'] ?? '' ),
            'audience'          => (string) ( $p['audience'] ?? '' ),
            'knowledge_level'   => (string) ( $p['knowledge_level'] ?? 'beginner' ),
            'country'           => (string) ( $p['country'] ?? '' ),
            'target_regions'    => (string) ( $p['target_regions'] ?? 'global' ),
            'language'          => (string) ( $p['language'] ?? 'en' ),
            'currency'          => (string) ( $p['currency'] ?? 'USD' ),
            'units'             => (string) ( $p['units'] ?? 'metric' ),
            'tone'              => (string) ( $p['tone'] ?? '' ),
            'author_name'       => (string) ( $p['author_name'] ?? '' ),
            'author_role'       => (string) ( $p['author_role'] ?? '' ),
            'vocabulary'        => array_slice( (array) ( $p['vocabulary'] ?? array() ), 0, 12 ),
            'avoided_terms'     => array_slice( (array) ( $p['avoided_terms'] ?? array() ), 0, 10 ),
            'evidence_limits'   => (string) ( $p['evidence_limits'] ?? '' ),
        );
    }
}
