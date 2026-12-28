<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Deterministic Topic Architecture & 30-42 Article Planner (P4 v2.5.0).
 *
 * Plans localized categories, reusable tags, pillars, reader tasks, search intents,
 * duplicate-intent overlap warnings, and coverage gaps without creating empty live posts.
 * Never included in Stage 3 MU runtime. Purged cleanly in Stage 2/3.
 */
class UASK_Topic_Planner {

    const PLAN_OPT = 'uask_topic_plan';

    /**
     * Build a deterministic 30-42 topic & taxonomy plan for a Site Profile.
     *
     * @param array $profile Site profile array (from UASK_Site_Profile::get()).
     * @param array $cats    Optional chosen category names (defaults to catalog/spec terms).
     * @param int   $target  Target topic count (clamped 30..42, default 36).
     * @return array
     */
    public static function build_plan( $profile, $cats = array(), $target = 36 ) {
        $niche   = sanitize_key( (string) ( $profile['niche'] ?? 'custom' ) );
        $lang    = sanitize_key( (string) ( $profile['language'] ?? 'en' ) );
        $custom  = trim( (string) ( $profile['custom_niche'] ?? '' ) );
        $sub     = trim( (string) ( $profile['sub_angle'] ?? '' ) );
        $aud     = trim( (string) ( $profile['audience'] ?? 'everyday readers' ) );
        $region  = sanitize_key( (string) ( $profile['target_regions'] ?? 'global' ) );
        $country = trim( (string) ( $profile['country'] ?? 'Worldwide' ) );
        $units   = sanitize_key( (string) ( $profile['units'] ?? 'metric' ) );
        $cur     = strtoupper( trim( (string) ( $profile['currency'] ?? 'USD' ) ) );
        $sid     = sanitize_key( (string) ( $profile['specialization_id'] ?? '' ) );
        $target  = max( 30, min( 42, (int) $target ) );

        $spec  = UASK_Site_Profile::niche_spec( $niche );
        $sdata = '' !== $sid ? ( UASK_Site_Profile::specializations( $niche )[ $sid ] ?? array() ) : array();
        $focus = '' !== $sub ? $sub : ( '' !== $custom ? $custom : ( (string) ( $sdata['label'] ?? ( $spec['label'] ?? 'Topic' ) ) ) );

        // Resolve ordered category names cleanly (never relies on Stage 1 classes if absent).
        $cat_names = array();
        foreach ( (array) $cats as $c ) {
            $c = class_exists( 'UASK_Languages' ) ? UASK_Languages::clean_label( $c ) : trim( sanitize_text_field( (string) $c ) );
            if ( '' !== $c ) {
                $cat_names[] = $c;
            }
        }
        if ( empty( $cat_names ) ) {
            if ( 'en' === $lang && ! empty( $sdata['terms'] ) ) {
                $cat_names = (array) $sdata['terms'];
            } elseif ( class_exists( 'UASK_Languages' ) ) {
                $catalog   = UASK_Languages::category_catalog( $niche, $lang, $custom ?: $focus );
                $cat_names = array_slice( array_keys( $catalog ), 0, 6 );
            }
            if ( empty( $cat_names ) ) {
                $cat_names = (array) ( $spec['categories'] ?? array( 'Foundations', 'Guides', 'Troubleshooting', 'Comparisons' ) );
            }
        }
        $cat_names = array_values( array_slice( $cat_names, 0, 6 ) );

        // Planned taxonomy objects (slug, native description, SEO title, intent, reusable tag links).
        $desc_tpls = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_category_desc_templates() : array();
        $desc_tpl  = $desc_tpls[ $lang ] ?? 'Practical guides, step-by-step explainers, and useful resources on %s.';
        $terms     = array();
        $term_seen = array();
        $warnings  = array();
        $base_tags = array_slice( (array) ( $spec['tags'] ?? array( 'beginners', 'how-to', 'checklists' ) ), 0, 6 );

        foreach ( $cat_names as $idx => $cname ) {
            $lkey = class_exists( 'UASK_Languages' ) ? UASK_Languages::label_key( $cname ) : strtolower( $cname );
            if ( isset( $term_seen[ $lkey ] ) ) {
                $warnings[] = 'Duplicate normalized category label: ' . $cname;
                continue;
            }
            $term_seen[ $lkey ] = true;
            $slug = sanitize_title( $cname );
            if ( '' === $slug ) {
                $slug = 'topic-' . ( $idx + 1 );
            }
            $terms[] = array(
                'id'            => 'term-' . ( $idx + 1 ),
                'name'          => $cname,
                'slug'          => $slug,
                'intent'        => ( 0 === $idx ) ? 'foundational' : ( 2 === $idx ? 'troubleshooting' : 'practical-guide' ),
                'description'   => sprintf( $desc_tpl, $cname ),
                'seo_title'     => $cname . ' — ' . ( '' !== $country ? $country : $focus ),
                'reusable_tags' => array_values( array_slice( $base_tags, $idx % 2, 3 ) ),
                'planned_count' => 0,
            );
        }

        // Deterministic angle templates tailored by article type & reader task.
        $angles = array(
            array( 'how-to', 'Getting started', 'How to set up %1$s for %2$s', 'Clear setup checklist before you spend money or change defaults' ),
            array( 'explainer', 'Core basics', 'Understanding %1$s: limits, units (%3$s) and trade-offs', 'Direct answer plus transparent worked example' ),
            array( 'troubleshooting', 'Problem solving', 'Fixing common %1$s mistakes step by step', 'Diagnosis checklist, root cause, and safe rollback step' ),
            array( 'comparison', 'Decision guide', 'Comparing %1$s options on a %4$s budget', 'Same-criteria comparison table with honest pros and limits' ),
            array( 'calculator', 'Worked math', '%1$s sizing and cost worksheet (%3$s / %4$s)', 'Worked calculation example with stated assumptions' ),
            array( 'how-to', 'Routine maintenance', 'Practical %1$s maintenance checklist for %2$s', 'Repeatable care schedule with signs to adjust early' ),
            array( 'explainer', 'Myths vs facts', 'Common misconceptions about %1$s in %5$s', 'Evidence-based clarifications citing official or primary docs' ),
        );

        $topics   = array();
        $t_hashes = array();
        $t_count  = max( 1, count( $terms ) );
        $pillars  = ! empty( $sdata['pillars'] ) ? (array) $sdata['pillars'] : array();
        $ev_req   = (string) ( $profile['evidence_limits'] ?? ( $spec['limits'] ?? 'Verify facts before publishing.' ) );

        for ( $i = 0; $i < $target; $i++ ) {
            $ti     = $i % $t_count;
            $ai     = (int) floor( $i / $t_count ) % count( $angles );
            $term   = &$terms[ $ti ];
            $ang    = $angles[ $ai ];
            $pillar = ! empty( $pillars ) ? (string) $pillars[ $i % count( $pillars ) ] : $term['name'];
            $title  = sprintf( $ang[2], $term['name'], $aud, $units, $cur, $country );
            if ( $i >= count( $angles ) * $t_count ) {
                $title .= ' — Scenario ' . ( $i + 1 );
            }
            $intent_key = ( class_exists( 'UASK_Languages' ) ? UASK_Languages::label_key( $term['name'] ) : strtolower( $term['name'] ) ) . '|' . $ang[0] . '|' . $ang[1];
            $dup = isset( $t_hashes[ $intent_key ] );
            if ( $dup ) {
                $warnings[] = 'Possible intent overlap in "' . $term['name'] . '": ' . $ang[1];
            }
            $t_hashes[ $intent_key ] = true;
            $term['planned_count']++;

            $tid = 'topic-' . str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) . '-' . substr( hash( 'sha256', $niche . '|' . $sid . '|' . $lang . '|' . $region . '|' . $i ), 0, 6 );
            $topics[] = array(
                'id'               => $tid,
                'title'            => $title,
                'pillar'           => $pillar,
                'category_name'    => $term['name'],
                'category_slug'    => $term['slug'],
                'article_type'     => $ang[0],
                'search_intent'    => $ang[1],
                'reader_problem'   => $ang[3] . ' (' . $focus . ')',
                'direct_answer'    => 'Open with the direct practical answer for ' . $term['name'] . ' in ' . $country . ' (' . $units . ', ' . $cur . ').',
                'evidence_needed'  => $ev_req,
                'contribution'     => 'Include at least one worked example, local constraint, or verified comparison.',
                'reusable_tags'    => $term['reusable_tags'],
                'related_term'     => $terms[ ( $ti + 1 ) % $t_count ]['slug'],
                'language'         => $lang,
                'market'           => $region,
                'owner'            => '',
                'status'           => 'planned',
                'overlap_warning'  => $dup,
            );
        }
        unset( $term );

        foreach ( $terms as $tm ) {
            if ( (int) $tm['planned_count'] < 2 ) {
                $warnings[] = 'Thin planned pillar: ' . $tm['name'] . ' (' . (int) $tm['planned_count'] . ' topic).';
            }
        }

        return array(
            'schema_version'   => UASK_Site_Profile::SCHEMA_VERSION,
            'profile_revision' => (int) ( $profile['profile_revision'] ?? 0 ),
            'updated_at'       => gmdate( 'c' ),
            'niche'            => $niche,
            'specialization'   => $sid,
            'language'         => $lang,
            'market'           => $region,
            'pillar_count'     => count( $terms ),
            'topic_count'      => count( $topics ),
            'terms'            => $terms,
            'topics'           => $topics,
            'warnings'         => array_values( array_unique( $warnings ) ),
        );
    }

    /**
     * Save generated topic plan (non-autoloaded) and verify persistence.
     *
     * @param array $plan Plan array from build_plan().
     * @return bool
     */
    public static function save_plan( $plan ) {
        if ( ! is_array( $plan ) || empty( $plan['topics'] ) ) {
            return false;
        }
        update_option( self::PLAN_OPT, $plan, false );
        $chk = get_option( self::PLAN_OPT, array() );
        return is_array( $chk ) && count( $chk['topics'] ?? array() ) === count( $plan['topics'] );
    }

    /**
     * Load saved topic plan.
     *
     * @return array
     */
    public static function get_plan() {
        $p = get_option( self::PLAN_OPT, array() );
        return is_array( $p ) ? $p : array();
    }

    /**
     * Return concise coverage summary comparing saved topic plan vs live published posts.
     *
     * @return array
     */
    public static function coverage_summary() {
        $plan = self::get_plan();
        if ( empty( $plan['topics'] ) ) {
            return array( 'has_plan' => false, 'planned' => 0, 'published' => 0, 'pillars' => array(), 'warnings' => array() );
        }
        $pub = 0;
        if ( function_exists( 'wp_count_posts' ) ) {
            $c   = wp_count_posts( 'post' );
            $pub = (int) ( $c->publish ?? 0 );
        }
        $pillars = array();
        foreach ( (array) ( $plan['terms'] ?? array() ) as $tm ) {
            $term_obj = function_exists( 'get_term_by' ) ? get_term_by( 'slug', (string) ( $tm['slug'] ?? '' ), 'category' ) : null;
            $pillars[] = array(
                'name'          => (string) ( $tm['name'] ?? '' ),
                'slug'          => (string) ( $tm['slug'] ?? '' ),
                'planned'       => (int) ( $tm['planned_count'] ?? 0 ),
                'live_posts'    => ( $term_obj && ! is_wp_error( $term_obj ) ) ? (int) $term_obj->count : 0,
            );
        }
        return array(
            'has_plan'  => true,
            'planned'   => count( $plan['topics'] ),
            'published' => $pub,
            'pillars'   => $pillars,
            'warnings'  => (array) ( $plan['warnings'] ?? array() ),
        );
    }
}
