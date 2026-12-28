<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Truthful Trust Pages, Owner-Fact Questionnaire & Disclosure Drift Engine (P5 v2.6.0).
 *
 * Ensures generated About, Contact, Editorial, Privacy, Terms, Cookies, and Disclaimer
 * pages reflect owner-confirmed facts only — never inventing response times, testing claims,
 * qualifications, company history, or legal-compliance guarantees.
 *
 * Survives Stage 1 setup removal so Readiness Audit keeps disclosure-drift checking active.
 * Purged cleanly in Stage 2/3. Never included in Stage 3 MU runtime.
 */
class UASK_Trust_Pages {

    const FACTS_OPT = 'uask_trust_facts';
    const SIG_OPT   = 'uask_trust_disclosure_sig';

    /**
     * Default questionnaire answers (unknown facts start blank, never invented).
     *
     * @return array
     */
    public static function defaults() {
        return array(
            'who_writes'         => 'editorial-team', // editorial-team | real-author | pen-name | author-reviewer
            'mission'            => '',
            'has_testing'        => 0,
            'uses_ai'            => 0,
            'has_adsense'        => 1,
            'has_analytics'      => 0,
            'has_gtm'            => 0,
            'has_affiliate'      => 0,
            'has_comments'       => 0,
            'has_newsletter'     => 0,
            'stores_contact_db'  => 1,
            'data_retention'     => '',
            'reply_window'       => '',
            'source_process'     => '',
            'corrections_process'=> '',
            'operating_location' => '',
            'sensitive_reviewed' => 0,
            'last_reviewed'      => '',
        );
    }

    /**
     * Load saved trust questionnaire merged with safe defaults.
     *
     * @return array
     */
    public static function get_facts() {
        $raw = get_option( self::FACTS_OPT, array() );
        $raw = is_array( $raw ) ? $raw : array();
        return array_merge( self::defaults(), array_intersect_key( $raw, self::defaults() ) );
    }

    /**
     * Sanitize incoming trust questionnaire array without inventing missing details.
     *
     * @param array $in Raw input array.
     * @return array
     */
    public static function sanitize_facts( $in ) {
        $in  = is_array( $in ) ? $in : array();
        $def = self::defaults();
        $who = sanitize_key( (string) ( $in['who_writes'] ?? $def['who_writes'] ) );
        if ( ! in_array( $who, array( 'editorial-team', 'real-author', 'pen-name', 'author-reviewer' ), true ) ) {
            $who = 'editorial-team';
        }
        $out = array(
            'who_writes'         => $who,
            'mission'            => sanitize_textarea_field( (string) ( $in['mission'] ?? '' ) ),
            'has_testing'        => ! empty( $in['has_testing'] ) ? 1 : 0,
            'uses_ai'            => ! empty( $in['uses_ai'] ) ? 1 : 0,
            'has_adsense'        => ! empty( $in['has_adsense'] ) ? 1 : 0,
            'has_analytics'      => ! empty( $in['has_analytics'] ) ? 1 : 0,
            'has_gtm'            => ! empty( $in['has_gtm'] ) ? 1 : 0,
            'has_affiliate'      => ! empty( $in['has_affiliate'] ) ? 1 : 0,
            'has_comments'       => ! empty( $in['has_comments'] ) ? 1 : 0,
            'has_newsletter'     => ! empty( $in['has_newsletter'] ) ? 1 : 0,
            'stores_contact_db'  => ! empty( $in['stores_contact_db'] ) ? 1 : 0,
            'data_retention'     => sanitize_text_field( (string) ( $in['data_retention'] ?? '' ) ),
            'reply_window'       => sanitize_text_field( (string) ( $in['reply_window'] ?? '' ) ),
            'source_process'     => sanitize_textarea_field( (string) ( $in['source_process'] ?? '' ) ),
            'corrections_process'=> sanitize_textarea_field( (string) ( $in['corrections_process'] ?? '' ) ),
            'operating_location' => sanitize_text_field( (string) ( $in['operating_location'] ?? '' ) ),
            'sensitive_reviewed' => ! empty( $in['sensitive_reviewed'] ) ? 1 : 0,
            'last_reviewed'      => sanitize_text_field( (string) ( $in['last_reviewed'] ?? gmdate( 'Y-m-d' ) ) ),
        );
        return $out;
    }

    /**
     * Save questionnaire facts, stamp disclosure signature, and verify persistence.
     *
     * @param array $in Raw input array.
     * @return array|WP_Error
     */
    public static function save_facts( $in ) {
        $prev_sig = (string) get_option( self::SIG_OPT, '' );
        $clean    = self::sanitize_facts( $in );
        update_option( self::FACTS_OPT, $clean, false );
        $new_sig = self::disclosure_fingerprint( $clean );
        update_option( self::SIG_OPT, $new_sig, false );
        if ( (string) get_option( self::SIG_OPT, '' ) !== $new_sig ) {
            return new WP_Error( 'uask_trust_write', 'Could not verify saved trust questionnaire.' );
        }
        if ( '' !== $prev_sig && $prev_sig !== $new_sig ) {
            update_option( 'uask_audit_revision', wp_generate_uuid4(), false );
        }
        return $clean;
    }

    /**
     * Hash disclosure-relevant facts + live analytics/ads/contact options for drift detection.
     *
     * @param array|null $facts Optional facts array.
     * @return string
     */
    public static function disclosure_fingerprint( $facts = null ) {
        $f   = is_array( $facts ) ? self::sanitize_facts( $facts ) : self::get_facts();
        $seo = (array) get_option( 'uask_seo_settings', array() );
        $sig = array(
            'who_writes'        => $f['who_writes'],
            'has_testing'       => $f['has_testing'],
            'uses_ai'           => $f['uses_ai'],
            'has_adsense'       => $f['has_adsense'],
            'has_analytics'     => $f['has_analytics'],
            'has_gtm'           => $f['has_gtm'],
            'has_affiliate'     => $f['has_affiliate'],
            'has_comments'      => $f['has_comments'],
            'has_newsletter'    => $f['has_newsletter'],
            'stores_contact_db' => $f['stores_contact_db'],
            'data_retention'    => $f['data_retention'],
            'enable_auto_ads'   => (int) ( $seo['enable_auto_ads'] ?? 0 ),
            'ga4_id'            => (string) ( $seo['ga4_measurement_id'] ?? '' ),
            'gtm_id'            => (string) ( $seo['gtm_container_id'] ?? '' ),
            'use_cf7'           => (int) ( $seo['use_cf7_instead'] ?? 0 ),
            'contact_email'     => (string) get_option( 'ap_public_contact_email', '' ),
        );
        return hash( 'sha256', (string) wp_json_encode( $sig ) );
    }

    /**
     * Detect whether live ads/analytics/contact settings drifted away from reviewed trust disclosures.
     *
     * @return array{configured:bool,stale:bool,reasons:string[]}
     */
    public static function drift_status() {
        $saved_sig = (string) get_option( self::SIG_OPT, '' );
        $facts     = self::get_facts();
        $seo       = (array) get_option( 'uask_seo_settings', array() );
        $reasons   = array();

        if ( ! empty( $seo['ga4_measurement_id'] ) && empty( $facts['has_analytics'] ) ) {
            $reasons[] = 'GA4 Measurement ID is active, but Privacy/Cookie disclosure analytics flag is unchecked.';
        }
        if ( ! empty( $seo['gtm_container_id'] ) && empty( $facts['has_gtm'] ) ) {
            $reasons[] = 'Google Tag Manager ID is active, but GTM disclosure flag is unchecked.';
        }
        if ( '' === $saved_sig ) {
            return array(
                'configured' => false,
                'stale'      => ! empty( $reasons ),
                'reasons'    => $reasons,
            );
        }
        $live_sig = self::disclosure_fingerprint( $facts );
        if ( $live_sig !== $saved_sig && empty( $reasons ) ) {
            $reasons[] = 'Advertising, analytics, contact, or data-collection settings changed after trust disclosures were last reviewed.';
        }
        return array(
            'configured' => true,
            'stale'      => ( $live_sig !== $saved_sig ) || ! empty( $reasons ),
            'reasons'    => $reasons,
        );
    }

    /**
     * Return private review items for facts not yet confirmed by the site owner.
     *
     * @param array|null $facts Optional facts array.
     * @param string     $niche Optional niche key.
     * @return string[]
     */
    public static function missing_items( $facts = null, $niche = '' ) {
        $f     = is_array( $facts ) ? self::sanitize_facts( $facts ) : self::get_facts();
        $items = array();
        if ( '' === trim( (string) $f['mission'] ) ) {
            $items[] = 'Site mission is blank — review About Us intro manually.';
        }
        if ( '' === trim( (string) $f['source_process'] ) ) {
            $items[] = 'Research/source workflow not confirmed — avoid claiming pre-publication fact-checking until accurate.';
        }
        if ( '' === trim( (string) $f['data_retention'] ) ) {
            $items[] = 'Contact data retention period is blank — confirm how long submissions are kept.';
        }
        if ( '' === trim( (string) $f['reply_window'] ) ) {
            $items[] = 'Contact reply window omitted — no response-time promise added.';
        }
        if ( in_array( sanitize_key( (string) $niche ), array( 'health', 'finance', 'real-estate' ), true ) && empty( $f['sensitive_reviewed'] ) ) {
            $items[] = 'Sensitive topic (' . sanitize_key( (string) $niche ) . ') requires human editorial/disclaimer review before publishing.';
        }
        return $items;
    }

    /**
     * Return truthful conditional disclosure HTML blocks matching niche + confirmed owner facts only.
     *
     * @param string $niche Niche slug.
     * @param array  $facts Sanitized facts array.
     * @return array{disclaimer_extra:string,privacy_extra:string,editorial_extra:string}
     */
    public static function conditional_blocks( $niche, $facts ) {
        $f    = self::sanitize_facts( $facts );
        $nkey = sanitize_key( (string) $niche );

        $niche_notes = array(
            'gardening'   => '<h2>Growing Conditions &amp; Plant Safety</h2><p>Plant care notes depend on local climate, indoor light, soil drainage, and water quality. Check toxicity guidance separately if children or pets share the space.</p>',
            'food'        => '<h2>Recipe Scope &amp; Food Safety</h2><p>Ingredient brands, oven calibration, and substitutions change texture and cooking times. Verify food allergens and safe internal temperatures independently before serving.</p>',
            'technology'  => '<h2>Software Versions &amp; Backup Caution</h2><p>Menus, commands, and plugin screens vary by software version and host setup. Back up files and databases before applying system or server changes.</p>',
            'finance'     => '<h2>General Information Only (Not Financial Advice)</h2><p>Calculations and examples illustrate general concepts using stated assumptions. Tax, credit, and banking rules vary by jurisdiction; consult a licensed advisor for personal decisions.</p>',
            'health'      => '<h2>Health &amp; Wellness Scope</h2><p>Articles share general educational context only and do not diagnose, treat, or replace guidance from a qualified healthcare professional.</p>',
            'automotive'  => '<h2>Vehicle Safety &amp; Model-Year Scope</h2><p>Service intervals, fluids, and torque values differ by make, model, and year. Always consult the official owner manual and follow safe lifting procedures.</p>',
            'travel'      => '<h2>Travel Information Updates</h2><p>Fares, transit schedules, entry rules, and seasonal access change frequently. Confirm requirements with official carriers and authorities before booking.</p>',
            'real-estate' => '<h2>Property &amp; Lease Notice</h2><p>Property rules, closing fees, and tenant rights differ by locality. Verify contracts and legal obligations with a qualified local professional.</p>',
            'news'        => '<h2>Corrections &amp; Updates</h2><p>Developing stories change as primary agencies publish new information. Dated updates and corrections appear directly on the affected article.</p>',
            'education'   => '<h2>Curriculum &amp; Exam Scope</h2><p>Worked examples match the stated syllabus and method. Confirm official exam rules and updated requirements with the relevant testing body.</p>',
            'gaming'      => '<h2>Patch &amp; Platform Scope</h2><p>Settings, menu names, and gameplay mechanics depend on platform and patch version at the time an article was written or updated.</p>',
        );

        $disc_extra = $niche_notes[ $nkey ] ?? '';
        if ( ! empty( $f['has_affiliate'] ) ) {
            $disc_extra .= '<h2>Affiliate &amp; Commercial Disclosure</h2><p>Some outbound product links may earn a commission if you purchase through them, at no extra cost to you. Commercial links are marked clearly and do not alter factual specifications.</p>';
        }

        $priv_extra = '';
        if ( ! empty( $f['has_analytics'] ) ) {
            $priv_extra .= '<h2>Website Analytics</h2><p>We use aggregated analytics tools where enabled to understand page performance and reader navigation. Non-essential measurement follows applicable consent preferences.</p>';
        }
        if ( ! empty( $f['has_gtm'] ) ) {
            $priv_extra .= '<h2>Tag Management</h2><p>This site may use a tag manager to load approved site tags in line with your consent settings.</p>';
        }
        if ( ! empty( $f['has_comments'] ) ) {
            $priv_extra .= '<h2>Reader Comments</h2><p>When comments are enabled, submitted names, emails, comment text, and technical spam-prevention metadata may be stored for moderation.</p>';
        }
        if ( ! empty( $f['has_newsletter'] ) ) {
            $priv_extra .= '<h2>Email Updates</h2><p>If you subscribe to email updates, your address is used only for the messages you requested and includes an unsubscribe option.</p>';
        }
        if ( '' !== trim( (string) $f['data_retention'] ) ) {
            $priv_extra .= '<p><strong>Data Retention:</strong> ' . esc_html( $f['data_retention'] ) . '</p>';
        }

        $ed_extra = '';
        if ( ! empty( $f['has_testing'] ) ) {
            $ed_extra .= '<h2>Hands-On Checks</h2><p>Where an article states direct testing or measurements, we describe the conditions, equipment, or steps actually used.</p>';
        } else {
            $ed_extra .= '<h2>Research Basis</h2><p>Guides on this site rely on documented references, calculations, and publicly verifiable information unless direct testing is explicitly documented inside an article.</p>';
        }
        if ( ! empty( $f['uses_ai'] ) ) {
            $ed_extra .= '<h2>AI-Assisted Drafting Disclosure</h2><p>Editorial drafts may use AI assistance for outlining, clarity, or structure, and require human review before publication.</p>';
        }
        if ( '' !== trim( (string) $f['source_process'] ) ) {
            $ed_extra .= '<p><strong>Sourcing Workflow:</strong> ' . esc_html( $f['source_process'] ) . '</p>';
        }
        if ( '' !== trim( (string) $f['corrections_process'] ) ) {
            $ed_extra .= '<p><strong>Corrections Process:</strong> ' . esc_html( $f['corrections_process'] ) . '</p>';
        }

        return array(
            'disclaimer_extra' => $disc_extra,
            'privacy_extra'    => $priv_extra,
            'editorial_extra'  => $ed_extra,
        );
    }

    /**
     * Audit trust-page copy for placeholders, foreign domains, unverified reply promises, or missing contact email.
     *
     * @param string $html      Page HTML.
     * @param string $site_name Expected site name.
     * @param string $domain    Expected clean domain.
     * @param string $email     Expected contact email.
     * @return string[] Issues found (empty when clean).
     */
    public static function check_copy( $html, $site_name = '', $domain = '', $email = '' ) {
        $issues = array();
        $plain  = wp_strip_all_tags( (string) $html );
        if ( preg_match( '/\[(?:VERIFY|ADD YOUR OWN)\b|\blorem ipsum\b|example\.com\b/i', $plain ) ) {
            $issues[] = 'Contains unresolved placeholder or example.com reference.';
        }
        if ( preg_match( '/\b(?:1\s*(?:to|[-–])\s*3\s+business\s+days|typically\s+respond\s+within\s+\d+|24\/7\s+support)\b/i', $plain ) ) {
            $issues[] = 'Contains fixed response-time promise — verify your team can honor it.';
        }
        if ( '' !== trim( (string) $email ) && false === stripos( (string) $html, $email ) && false === stripos( $plain, 'uask_contact_form' ) ) {
            $issues[] = 'Expected contact email is missing from page copy.';
        }
        $clean_dom = strtolower( preg_replace( '/^www\./i', '', trim( (string) $domain ) ) );
        if ( '' !== $clean_dom && preg_match_all( '~https?://(?:www\.)?([a-z0-9.-]+\.[a-z]{2,})~i', (string) $html, $m ) ) {
            $allow = array( $clean_dom, 'policies.google.com', 'adssettings.google.com', 'www.aboutads.info', 'aboutads.info', 'support.google.com' );
            foreach ( array_unique( array_map( 'strtolower', $m[1] ) ) as $host ) {
                if ( ! in_array( $host, $allow, true ) && false === strpos( $host, $clean_dom ) ) {
                    $issues[] = 'Verify external link domain inside trust page: ' . $host;
                    break;
                }
            }
        }
        return $issues;
    }
}
