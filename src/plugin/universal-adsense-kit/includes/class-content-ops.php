<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Isolated Stage 2 Content Operations:
 * - 5-Bucket Forensic Grouping & Export (TODO-710, PRO-06)
 * - Gutenberg / Classic Pattern Quick-Inserter (PRO-06)
 * - Auto-Stagger Draft Scheduler & Publishing Velocity Monitor (TODO-202, TODO-502)
 * - Thin-Post (<900w) Consolidator -> uask_redirects_301 (TODO-401)
 * - Built-In GD / Imagick WebP Optimizer <=100KB (PRO-04)
 * - Niche Risk Tier Evaluator & Topical Drift Checker (TODO-706p1, TODO-205)
 */
class UASK_Content_Ops {

    /**
     * Wire Stage 2 content ops endpoints, dashboard widget & submenu.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 26 );
        add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
        add_action( 'admin_post_uask_export_audit', array( __CLASS__, 'handle_export_audit_report' ) );
        add_action( 'admin_post_uask_export_appeal_brief', array( __CLASS__, 'handle_export_appeal_brief' ) );
        add_action( 'admin_post_uask_stagger_drafts', array( __CLASS__, 'handle_stagger_drafts' ) );
        add_action( 'admin_post_uask_consolidate_posts', array( __CLASS__, 'handle_consolidate_posts' ) );
        add_action( 'wp_ajax_uask_optimize_webp', array( __CLASS__, 'ajax_optimize_webp' ) );
        add_action( 'uask_metabox_quick_patterns', array( __CLASS__, 'render_editor_pattern_inserter' ) );
    }

    /**
     * Register Stage 2 Content Ops & Stagger screen under Universal Kit.
     */
    public static function register_submenu() {
        $parent = class_exists( 'UASK_Plugin' ) ? UASK_Plugin::get_parent_menu_slug() : 'universal-adsense-kit';
        add_submenu_page(
            $parent,
            __( 'Content Ops, Stagger & Merge', 'universal-adsense-kit' ),
            __( 'Content Ops & Stagger', 'universal-adsense-kit' ),
            'manage_options',
            'uask-content-ops',
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * TODO-502: Register WordPress Dashboard Post-Approval Continuity widget.
     */
    public static function register_dashboard_widget() {
        if ( ! current_user_can( 'edit_posts' ) ) {
            return;
        }
        wp_add_dashboard_widget(
            'uask_continuity_widget',
            __( 'AdVantage Press — Editorial Cadence & Approval Continuity', 'universal-adsense-kit' ),
            array( __CLASS__, 'render_dashboard_widget' )
        );
    }

    /**
     * Render compact dashboard continuity summary.
     */
    public static function render_dashboard_widget() {
        $count_since = static function ( $days ) {
            $q = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids',
                'date_query' => array( array( 'after' => $days . ' days ago' ) ), 'no_found_rows' => false ) );
            return (int) $q->found_posts;
        };
        $cnt_7 = $count_since( 7 );
        $cnt_30 = $count_since( 30 );
        $fut    = wp_count_posts( 'post' );
        $sched  = isset( $fut->future ) ? (int) $fut->future : 0;
        $vel    = self::detect_velocity_spike();
        ?>
        <p style="margin-top:0;"><strong>Published Activity:</strong> <?php echo esc_html( (string) $cnt_7 ); ?> last 7 days &middot; <?php echo esc_html( (string) $cnt_30 ); ?> last 30 days &middot; <?php echo esc_html( (string) $sched ); ?> scheduled.</p>
        <?php if ( $vel['spike'] ) : ?>
          <p style="color:#b45309;"><strong>Cadence Advisory:</strong> <?php echo esc_html( $vel['message'] ); ?></p>
        <?php endif; ?>
        <p style="margin-bottom:0;">
          <a class="button button-small button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-content-ops' ) ); ?>">Open Content Ops &amp; Stagger</a>
          <a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-audit' ) ); ?>">Run Readiness Audit</a>
        </p>
        <?php
    }

    /**
     * Infer niche slug and display label from existing WordPress categories on upgraded/legacy sites
     * where `uask_site_profile` has not been saved yet (safe even after Stage 1 removes blueprints).
     *
     * @return array{niche:string,label:string}
     */
    public static function infer_niche_from_categories() {
        $wp_cats = function_exists( 'get_categories' ) ? get_categories( array( 'hide_empty' => false ) ) : array();
        $c_names = is_array( $wp_cats ) ? array_map( function ( $c ) { return strtolower( (string) ( $c->name ?? '' ) ); }, $wp_cats ) : array();
        $c_names = array_values( array_filter( $c_names, function ( $n ) { return '' !== $n && 'uncategorized' !== $n; } ) );

        if ( ! empty( $c_names ) && ( class_exists( 'UASK_Niche_Blueprints' ) || class_exists( 'UASK_Site_Profile' ) ) ) {
            $best_score = 0;
            $best_key   = '';
            $best_label = '';
            $bp_niches  = class_exists( 'UASK_Niche_Blueprints' ) ? UASK_Niche_Blueprints::get_niches() : array();
            if ( empty( $bp_niches ) && class_exists( 'UASK_Site_Profile' ) ) {
                foreach ( (array) ( UASK_Site_Profile::catalog()['niches'] ?? array() ) as $nk => $ncfg ) {
                    $bp_niches[ $nk ] = array( 'label' => (string) ( $ncfg['label'] ?? $nk ), 'categories' => array_fill_keys( (array) ( $ncfg['categories'] ?? array() ), '' ) );
                }
            }
            foreach ( $bp_niches as $nk => $ncfg ) {
                if ( 'custom' === $nk || empty( $ncfg['categories'] ) ) {
                    continue;
                }
                $score = 0;
                foreach ( array_keys( $ncfg['categories'] ) as $bp_cat ) {
                    if ( in_array( strtolower( (string) $bp_cat ), $c_names, true ) ) {
                        $score++;
                    }
                }
                if ( $score > $best_score ) {
                    $best_score = $score;
                    $best_key   = (string) $nk;
                    $best_label = (string) ( $ncfg['label'] ?? '' );
                }
            }
            if ( $best_score > 0 && '' !== $best_key ) {
                return array( 'niche' => $best_key, 'label' => $best_label );
            }
        }

        $joined = implode( ' ', $c_names );
        if ( '' !== $joined ) {
            $rules = array(
                array( 'finance', 'Personal Finance & Budgeting', '/\b(finance|loan|tax|taxes|credit|debt|saving|savings|invest|budget|crypto|forex)\b/i' ),
                array( 'health', 'Health & Wellness', '/\b(health|medical|nutrition|fitness|wellness|sleep|mental|diet)\b/i' ),
                array( 'automotive', 'Automotive & Maintenance', '/\b(auto|automotive|car|cars|vehicle|engine|tire|driving)\b/i' ),
                array( 'real-estate', 'Real Estate & Property', '/\b(real[\s-]?estate|property|mortgage|housing|rental)\b/i' ),
                array( 'food', 'Food & Recipes', '/\b(food|meal|meals|recipe|recipes|breakfast|brunch|kitchen|cook|cooking|dinner|vegetarian|snack|snacks)\b/i' ),
                array( 'business', 'Business & Productivity', '/\b(business|startup|marketing|career|remote|freelance)\b/i' ),
                array( 'travel', 'Travel & Guides', '/\b(travel|trip|destination|hotel|flight)\b/i' ),
                array( 'gaming', 'Gaming & Guides', '/\b(gaming|game|games|esports|console)\b/i' ),
                array( 'news', 'News & Explainability', '/\b(news|current events|politics|policy)\b/i' ),
                array( 'gardening', 'Gardening & Home Growing', '/\b(garden|gardening|plant|plants|lawn)\b/i' ),
                array( 'education', 'Education & Study Skills', '/\b(education|study|exam|learning|college)\b/i' ),
                array( 'technology', 'Technology & Software', '/\b(tech|technology|software|cloud|digital|gadget|gadgets)\b/i' ),
            );
            foreach ( $rules as $r ) {
                if ( preg_match( $r[2], $joined ) ) {
                    return array( 'niche' => $r[0], 'label' => $r[1] );
                }
            }
        }
        return array( 'niche' => '', 'label' => '' );
    }

    /**
     * TODO-706 Part 1: Classify niche & custom text into Tier 1 (Green), Tier 2 (Yellow), or Tier 3 (Red YMYL/Policy Risk).
     * Never offers policy-bypass tips — purely clear informational guidance.
     *
     * @param string $niche_key Primary niche slug.
     * @param string $custom    Optional custom niche/sub-angle string.
     * @return array{tier:int,badge:string,color:string,advice:string}
     */
    public static function evaluate_niche_risk_tier( $niche_key, $custom = '' ) {
        $text = strtolower( trim( $niche_key . ' ' . $custom ) );
        if ( preg_match( '/\b(health|medical|medicine|pharma|finance|loan|insurance|forex|crypto|bitcoin|casino|betting|gambling|apk|modded|crack|keygen|pirat|lyrics|adult|cbd)\b/i', $text ) ) {
            return array(
                'tier'   => 3,
                'badge'  => 'Tier 3 — High Risk / Strict Policy Review',
                'color'  => '#b91c1c',
                'advice' => 'High YMYL or prohibited-content scrutiny in AdSense. Mod APKs, cracks, gambling, unlicensed pharma, and copyrighted lyrics are disallowed. Genuine finance/health requires verified sources, transparent author background, and clear disclaimers.',
            );
        }
        if ( preg_match( '/\b(law|legal|news|reviews|jobs|career|automotive|real[\s-]?estate|gaming|travel|business)\b/i', $text ) ) {
            return array(
                'tier'   => 2,
                'badge'  => 'Tier 2 — Standard Review (Proof Matters)',
                'color'  => '#b45309',
                'advice' => 'Competitive or YMYL-adjacent category: prioritize original first-hand tests, photos, verified local figures, and clear disclaimers instead of generic summaries.',
            );
        }
        return array(
            'tier'   => 1,
            'badge'  => 'Tier 1 — Standard Editorial Topic',
            'color'  => '#15803d',
            'advice' => 'Lower YMYL policy sensitivity. Still requires original firsthand experience, clear structure, and genuine reader utility.',
        );
    }

    /**
     * TODO-202: Detect sudden bulk publishing bursts (>6 in 2h or >8 in 24h) as a soft cadence advisory.
     *
     * @return array{spike:bool,count_2h:int,count_24h:int,message:string}
     */
    public static function detect_velocity_spike() {
        $c2h = count( get_posts( array(
            'post_type'   => 'post',
            'post_status' => 'publish',
            'numberposts' => 20,
            'date_query'  => array( array( 'after' => '2 hours ago' ) ),
            'fields'      => 'ids',
        ) ) );
        $c24 = count( get_posts( array(
            'post_type'   => 'post',
            'post_status' => 'publish',
            'numberposts' => 30,
            'date_query'  => array( array( 'after' => '24 hours ago' ) ),
            'fields'      => 'ids',
        ) ) );
        $spike = ( $c2h > 6 || $c24 > 8 );
        return array(
            'spike'     => $spike,
            'count_2h'  => $c2h,
            'count_24h' => $c24,
            'message'   => $spike
                ? "Informational cadence notice: {$c2h} post(s) published in 2h and {$c24} in 24h. Prefer Auto-Stagger Scheduling across days for natural crawl & indexing pacing."
                : "Healthy publishing pace ({$c2h} in 2h / {$c24} in 24h).",
        );
    }

    /**
     * PRO-04: Detect whether server PHP has GD WebP or Imagick WebP conversion support.
     *
     * @return bool
     */
    public static function has_webp_support() {
        return class_exists( 'UASK_AdSense_SEO' )
            ? UASK_AdSense_SEO::has_webp_support()
            : ( function_exists( 'imagewebp' ) || class_exists( 'Imagick' ) );
    }

    /**
     * PRO-04: Convert & resize an attachment JPG/PNG to <= 100 KB WebP cleanly using shared runtime engine.
     *
     * @param int $attachment_id Attachment ID.
     * @param int $max_width     Maximum target width.
     * @param int $target_kb     Target weight cap in KB.
     * @return array|WP_Error
     */
    public static function optimize_attachment_to_webp( $attachment_id, $max_width = 1200, $target_kb = 100 ) {
        if ( class_exists( 'UASK_AdSense_SEO' ) ) {
            return UASK_AdSense_SEO::optimize_attachment_to_webp( $attachment_id, $max_width, $target_kb );
        }
        return new WP_Error( 'uask_no_webp', 'Core WebP optimizer module unavailable.' );
    }

    /**
     * AJAX (PRO-04): Optimize a post's featured image or attachment ID to <=100KB WebP.
     */
    public static function ajax_optimize_webp() {
        check_ajax_referer( 'uask_post_meta', 'nonce' );
        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $thumb_id = get_post_thumbnail_id( $post_id );
        if ( ! $thumb_id ) {
            wp_send_json_error( array( 'message' => 'No featured image set on this post.' ) );
        }
        $res = self::optimize_attachment_to_webp( $thumb_id );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }
        wp_send_json_success( array( 'message' => "Converted featured image to WebP ({$res['kb']} KB)." ) );
    }

    /**
     * TODO-202: Handle Auto-Stagger Drafts form post safely (skipping any drafts containing unresolved placeholders? No, leaves placeholder guard in PRO-02 & warns clearly).
     */
    public static function handle_stagger_drafts() {
        if ( ! current_user_can( 'publish_posts' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_stagger_drafts' );
        $ids   = array_map( 'absint', (array) ( $_POST['draft_ids'] ?? array() ) );
        $hours = max( 4, min( 168, absint( $_POST['interval_hours'] ?? 24 ) ) );
        $base  = time() + 3600;

        $count = 0;
        foreach ( $ids as $i => $pid ) {
            $p = get_post( $pid );
            if ( ! $p || 'post' !== $p->post_type || 'draft' !== $p->post_status || ! current_user_can( 'edit_post', $pid )
                || preg_match( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', html_entity_decode( wp_strip_all_tags( $p->post_title . ' ' . $p->post_content ), ENT_QUOTES, 'UTF-8' ) ) ) {
                continue;
            }
            $jitter = wp_rand( 7, 43 ) * 60;
            $ts_gmt = $base + ( $i * $hours * 3600 ) + $jitter;
            $gmt    = gmdate( 'Y-m-d H:i:s', $ts_gmt );
            $local  = get_date_from_gmt( $gmt );
            $scheduled = wp_update_post( array(
                'ID'            => $pid,
                'post_status'   => 'future',
                'post_date'     => $local,
                'post_date_gmt' => $gmt,
                'edit_date'     => true,
            ), true );
            if ( ! is_wp_error( $scheduled ) && 'future' === get_post_status( $pid ) ) {
                $count++;
            }
        }
        wp_safe_redirect( add_query_arg( 'staggered', $count, admin_url( 'admin.php?page=uask-content-ops' ) ) );
        exit;
    }

    /**
     * TODO-401: Consolidate 2-4 sparse published posts into a single comprehensive guide + record 301 redirects.
     */
    public static function handle_consolidate_posts() {
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_posts' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_consolidate_posts' );
        $ids       = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $_POST['thin_ids'] ?? array() ) ) ) ) );
        $new_title = sanitize_text_field( wp_unslash( $_POST['merged_title'] ?? 'Comprehensive Topic Guide' ) );
        $new_slug  = sanitize_title( wp_unslash( $_POST['merged_slug'] ?? $new_title ) );

        $lease = UASK_AdSense_SEO::claim_lease( 'uask_merge_lease', 180 );
        if ( ! $lease ) {
            wp_die( 'Another merge or recovery is in progress. Retry shortly.' );
        }
        try {
            $snapshot = get_option( 'uask_merge_recovery', false );
            if ( $snapshot ) {
                $result = ! empty( $_POST['recover_merge'] )
                    ? self::restore_merge( $snapshot, 'Recovery requested.' )
                    : new WP_Error( 'uask_pending', 'Resolve the previous merge in Content Ops first.' );
            } else {
                $result = self::consolidate( $ids, $new_title, $new_slug );
            }
        } finally {
            UASK_AdSense_SEO::release_lease( 'uask_merge_lease', $lease );
        }
        if ( is_wp_error( $result ) ) {
            wp_die( esc_html( $result->get_error_message() ), 'Content Ops', array( 'back_link' => true ) );
        }
        wp_safe_redirect( add_query_arg( 'merged', $result, admin_url( 'admin.php?page=uask-content-ops' ) ) );
        exit;
    }

    /** Persist the rollback journal before installing redirects or retiring any source. */
    private static function consolidate( $ids, $title, $slug ) {
        if ( count( $ids ) < 2 || count( $ids ) > 5 || '' === trim( $title ) ) {
            return new WP_Error( 'uask_selection', 'Select 2–5 posts and provide a title.' );
        }
        $map = get_option( 'uask_redirects_301', null );
        if ( null !== $map && ! is_array( $map ) ) {
            return new WP_Error( 'uask_map', 'Inspect the existing redirect map first.' );
        }
        $snapshot = array( 'map' => $map, 'posts' => array(), 'id' => 0, 'url' => '' );
        $chunks = array();
        $taken = array();
        foreach ( array_keys( (array) $map ) as $key ) {
            $taken[ trim( $key, '/' ) ] = true;
        }
        foreach ( $ids as $pid ) {
            $post = get_post( $pid );
            if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password || ! current_user_can( 'edit_post', $pid ) ) {
                return new WP_Error( 'uask_source', "Cannot merge post #{$pid}. No articles changed." );
            }
            $url  = get_permalink( $pid );
            $path = (string) wp_parse_url( $url, PHP_URL_PATH );
            if ( ! trim( $path, '/' ) || isset( $taken[ trim( $path, '/' ) ] ) || wp_parse_url( $url, PHP_URL_QUERY ) ) {
                return new WP_Error( 'uask_path', "Post #{$pid} needs a distinct path without an existing redirect." );
            }
            $taken[ trim( $path, '/' ) ] = true;
            $snapshot['posts'][ $pid ] = array( 'status' => $post->post_status, 'path' => $path, 'meta' => get_post_meta( $pid ) );
            $chunks[] = '<h2>' . esc_html( $post->post_title ) . "</h2>\n" . $post->post_content;
        }
        $phase = 'create replacement';
        try {
            $id = wp_insert_post( wp_slash( array(
                'post_type' => 'post', 'post_status' => 'draft', 'post_title' => $title,
                'post_name' => $slug, 'post_content' => implode( "\n\n", $chunks ),
            ) ), true );
            if ( is_wp_error( $id ) || ! $id ) {
                throw new RuntimeException();
            }
            $snapshot['id'] = $id;
            $phase = 'record recovery snapshot';
            if ( ! add_option( 'uask_merge_recovery', $snapshot, '', false ) || get_option( 'uask_merge_recovery' ) !== $snapshot ) {
                throw new RuntimeException();
            }
            $phase = 'publish replacement';
            $saved = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true );
            $snapshot['url'] = get_permalink( $id );
            $target = trim( (string) wp_parse_url( $snapshot['url'], PHP_URL_PATH ), '/' );
            if ( is_wp_error( $saved ) || ! $saved || 'publish' !== get_post_status( $id ) || ! $target || isset( $taken[ $target ] ) ) {
                throw new RuntimeException();
            }
            $phase = 'update recovery snapshot';
            if ( ! update_option( 'uask_merge_recovery', $snapshot, false ) || get_option( 'uask_merge_recovery' ) !== $snapshot ) {
                throw new RuntimeException();
            }
            $phase = 'save redirect map';
            $next = (array) $map;
            foreach ( $snapshot['posts'] as $row ) {
                $next[ $row['path'] ] = $snapshot['url'];
            }
            if ( get_option( 'uask_redirects_301', null ) !== $map || ! update_option( 'uask_redirects_301', $next )
                || get_option( 'uask_redirects_301' ) !== $next ) {
                throw new RuntimeException();
            }
            foreach ( $snapshot['posts'] as $pid => $row ) {
                $phase = "retire source #{$pid}";
                $saved = wp_update_post( array( 'ID' => $pid, 'post_status' => 'draft' ), true );
                if ( is_wp_error( $saved ) || ! $saved || 'draft' !== get_post_status( $pid ) ) {
                    throw new RuntimeException();
                }
            }
            $phase = 'verify final map and close snapshot';
            if ( get_option( 'uask_redirects_301' ) !== $next || ! delete_option( 'uask_merge_recovery' ) ) {
                throw new RuntimeException();
            }
            return count( $ids );
        } catch ( Throwable $error ) {
            return self::restore_merge( $snapshot, "Could not {$phase}." );
        }
    }

    /** Compensate only this merge. Keep the replacement public until its sources are safe. */
    private static function restore_merge( $snapshot, $reason ) {
        $id = $snapshot['id'];
        $issues = array();
        $states = array();
        $retain = array();
        foreach ( $snapshot['posts'] as $pid => $row ) {
            try {
                if ( 'draft' === get_post_status( $pid ) && current_user_can( 'edit_post', $pid ) ) {
                    wp_update_post( array( 'ID' => $pid, 'post_status' => $row['status'] ), true );
                }
            } catch ( Throwable $error ) {
                $issues[] = "restore hook failed #{$pid}";
            }
            $status = get_post_status( $pid ) ?: 'missing';
            $states[] = "#{$pid} {$status}";
            if ( $status !== $row['status'] || $row['path'] !== wp_parse_url( get_permalink( $pid ), PHP_URL_PATH ) ) {
                $issues[] = "check status/path #{$pid}";
                $retain[ $row['path'] ] = true;
            }
            // Never blindly overwrite another editor's metadata or unserialize third-party objects.
            $meta = get_post_meta( $pid );
            $volatile = array( '_edit_lock', '_edit_last', '_pingme', '_encloseme' );
            foreach ( array_unique( array_merge( array_keys( $row['meta'] ), array_keys( (array) $meta ) ) ) as $key ) {
                if ( in_array( $key, $volatile, true ) ) {
                    continue;
                }
                if ( ( $meta[ $key ] ?? null ) !== ( $row['meta'][ $key ] ?? null ) ) {
                    $issues[] = "metadata changed #{$pid} {$key}";
                }
            }
        }
        $map = get_option( 'uask_redirects_301', null );
        $fixed = (array) $map;
        foreach ( $snapshot['posts'] as $row ) {
            $path = $row['path'];
            if ( empty( $retain[ $path ] ) && isset( $fixed[ $path ] ) && $fixed[ $path ] === $snapshot['url'] ) {
                unset( $fixed[ $path ] );
            }
        }
        try {
            if ( $fixed !== (array) $map ) {
                if ( ! $fixed && null === $snapshot['map'] ) {
                    delete_option( 'uask_redirects_301' );
                } else {
                    update_option( 'uask_redirects_301', $fixed );
                }
            }
            $current = get_option( 'uask_redirects_301', null );
            if ( $current !== $snapshot['map'] ) {
                $issues[] = 'redirect map differs from snapshot';
                foreach ( $snapshot['posts'] as $row ) {
                    $path = $row['path'];
                    $states[] = $path . ' → ' . ( $current[ $path ] ?? '(no redirect)' );
                }
            }
            if ( ! $issues && $id && 'publish' === get_post_status( $id ) && current_user_can( 'edit_post', $id ) ) {
                wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true );
            }
            if ( $id && 'draft' !== get_post_status( $id ) ) {
                $issues[] = 'check replacement';
            }
            if ( ! $issues ) {
                $stored_snap = get_option( 'uask_merge_recovery' );
                $same_merge  = is_array( $stored_snap )
                    && (int) ( $stored_snap['id'] ?? -1 ) === (int) $id
                    && ( $stored_snap['posts'] ?? null ) === $snapshot['posts']
                    && ( $stored_snap['map'] ?? null ) === $snapshot['map'];
                if ( $same_merge && ! delete_option( 'uask_merge_recovery' ) ) {
                    $issues[] = 'snapshot still present';
                }
            }
        } catch ( Throwable $error ) {
            $issues[] = 'rollback write failed';
        }
        if ( $id ) {
            $states[] = "replacement #{$id} " . ( get_post_status( $id ) ?: 'missing' );
        }
        $message = $issues ? 'Partial recovery. ' . implode( ', ', $issues ) : 'Rolled back. Source statuses, metadata and redirects verified.';
        return new WP_Error( 'uask_merge', $reason . ' ' . $message . ' ' . implode( ', ', $states ) );
    }

    /**
     * Render Content Ops Admin Screen (Auto-Stagger, Thin Consolidator + 301 Map, Niche Risk Badge, Hybrid Starters).
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $profile   = get_option( 'uask_site_profile', array() );
        $niche_key = (string) ( $profile['niche'] ?? '' );
        if ( '' === $niche_key ) {
            $inferred  = self::infer_niche_from_categories();
            $niche_key = $inferred['niche'];
        }
        $tier      = self::evaluate_niche_risk_tier( $niche_key, (string) ( $profile['sub_angle'] ?? '' ) );
        $velocity  = self::detect_velocity_spike();
        $drafts    = get_posts( array( 'post_type' => 'post', 'post_status' => 'draft', 'numberposts' => 40, 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) );
        $published = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 80, 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) );
        $thin_list = array();
        foreach ( $published as $pp ) {
            $wc = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', wp_strip_all_tags( str_replace( '>', '> ', strip_shortcodes( (string) $pp->post_content ) ) ) );
            if ( $wc < 900 ) {
                $thin_list[] = array( 'id' => $pp->ID, 'title' => $pp->post_title, 'words' => $wc );
            }
        }
        $redirects = get_option( 'uask_redirects_301', array() );
        ?>
        <div class="wrap uask-wrap">
            <h1><?php esc_html_e( 'Content Ops, Auto-Stagger & Thin-Post Consolidator', 'universal-adsense-kit' ); ?></h1>
            <?php if ( class_exists( 'UASK_Contribution' ) ) { UASK_Contribution::shortcuts(); } ?>
            <?php $pending = get_option( 'uask_merge_recovery' ); if ( $pending ) : ?>
                <form class="notice notice-error" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="uask_consolidate_posts">
                    <?php wp_nonce_field( 'uask_consolidate_posts' ); ?>
                    <p>Unfinished merge. Inspect replacement #<?php echo (int) $pending['id']; ?> and source posts
                    <?php echo esc_html( implode( ', ', array_keys( $pending['posts'] ) ) ); ?> before restoring source publication and redirects.</p>
                    <p><button class="button" name="recover_merge" value="1">Retry rollback</button></p>
                </form>
            <?php endif; ?>
          <?php if ( isset( $_GET['staggered'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( 'Scheduled %d draft(s) cleanly with randomized minute offsets.', absint( $_GET['staggered'] ) ) ); ?></p></div>
          <?php endif; ?>
          <?php if ( isset( $_GET['merged'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( 'Merged %d sparse post(s) into one comprehensive guide and added 301 redirect mappings.', absint( $_GET['merged'] ) ) ); ?></p></div>
          <?php endif; ?>

          <div class="uask-card" style="border-left:4px solid <?php echo esc_attr( $tier['color'] ); ?>;">
            <h2 style="margin-top:0;">Niche Risk Tier &amp; Cadence Monitor</h2>
            <p><strong><?php echo esc_html( $tier['badge'] ); ?>:</strong> <?php echo esc_html( $tier['advice'] ); ?></p>
            <p style="margin-bottom:0;"><strong>Cadence Check:</strong> <?php echo esc_html( $velocity['message'] ); ?></p>
          </div>
          <?php if ( class_exists( 'UASK_Topic_Planner' ) ) : $tp_cov = UASK_Topic_Planner::coverage_summary(); if ( ! empty( $tp_cov['has_plan'] ) ) : ?>
          <div class="uask-card" style="margin-top:16px;">
            <h2 style="margin-top:0;">Editorial Topic Plan Coverage (<?php echo (int) $tp_cov['published']; ?> published / <?php echo (int) $tp_cov['planned']; ?> planned)</h2>
            <p class="description">Planned topics live privately in your site plan — no empty posts were published automatically.</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
              <?php foreach ( (array) $tp_cov['pillars'] as $pl ) : ?>
                <span class="uask-pill <?php echo (int) $pl['live_posts'] > 0 ? 'uask-pill-ok' : 'uask-pill-warn'; ?>"><?php echo esc_html( $pl['name'] . ': ' . (int) $pl['live_posts'] . '/' . (int) $pl['planned'] ); ?></span>
              <?php endforeach; ?>
            </div>
            <?php if ( ! empty( $tp_cov['warnings'] ) ) : ?>
              <p class="description" style="color:#b45309;margin-top:8px;"><strong>Plan Warnings:</strong> <?php echo esc_html( implode( ' · ', array_slice( (array) $tp_cov['warnings'], 0, 5 ) ) ); ?></p>
            <?php endif; ?>
          </div>
          <?php endif; endif; ?>

          <div class="uask-grid-2" style="margin-top:18px;">
            <div class="uask-card">
              <h2>Auto-Stagger Draft Scheduler</h2>
              <p class="description">Schedule drafts evenly without triggering sudden publish-burst flags. Paired safely with Missed-Schedule Healer &amp; Placeholder Guard.</p>
              <?php if ( empty( $drafts ) ) : ?>
                <p>No Draft articles available right now.</p>
              <?php else : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                  <input type="hidden" name="action" value="uask_stagger_drafts">
                  <?php wp_nonce_field( 'uask_stagger_drafts' ); ?>
                  <p><label>Interval (hours between posts): <input type="number" name="interval_hours" value="24" min="4" max="168" style="width:80px;"></label></p>
                  <div style="max-height:220px;overflow-y:auto;border:1px solid #e2e8f0;padding:8px;border-radius:8px;margin-bottom:10px;">
                    <?php foreach ( $drafts as $dr ) : ?>
                      <label style="display:block;margin:4px 0;"><input type="checkbox" name="draft_ids[]" value="<?php echo esc_attr( (string) $dr->ID ); ?>"> <?php echo esc_html( $dr->post_title ? $dr->post_title : '(Untitled #' . $dr->ID . ')' ); ?></label>
                    <?php endforeach; ?>
                  </div>
                  <button type="submit" class="button button-primary">Auto-Stagger Selected Drafts</button>
                </form>
              <?php endif; ?>
            </div>

            <div class="uask-card">
              <h2>Thin-Post Consolidator &rarr; 301 Redirects</h2>
              <p class="description">Merge 2–4 related sparse articles (&lt; 900 words) into one strong pillar guide, move old posts to Draft, and serve automatic 301 redirects.</p>
              <?php if ( count( $thin_list ) < 2 ) : ?>
                <p>Less than 2 sparse (&lt; 900w) published posts found.</p>
              <?php else : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                  <input type="hidden" name="action" value="uask_consolidate_posts">
                  <?php wp_nonce_field( 'uask_consolidate_posts' ); ?>
                  <p><input type="text" name="merged_title" class="regular-text" required placeholder="New Comprehensive Guide Title"></p>
                  <div style="max-height:200px;overflow-y:auto;border:1px solid #e2e8f0;padding:8px;border-radius:8px;margin-bottom:10px;">
                    <?php foreach ( $thin_list as $tp ) : ?>
                      <label style="display:block;margin:4px 0;"><input type="checkbox" name="thin_ids[]" value="<?php echo esc_attr( (string) $tp['id'] ); ?>"> <?php echo esc_html( "{$tp['title']} ({$tp['words']}w)" ); ?></label>
                    <?php endforeach; ?>
                  </div>
                  <button type="submit" class="button button-secondary">Consolidate &amp; Map 301 Redirects</button>
                </form>
              <?php endif; ?>
              <?php if ( ! empty( $redirects ) && is_array( $redirects ) ) : ?>
                <p class="description" style="margin-top:10px;"><strong>Active 301 Redirects:</strong> <?php echo esc_html( (string) count( $redirects ) ); ?> mapped slug(s) honored even after Stage 3 cleanup.</p>
              <?php endif; ?>
            </div>
          </div>

          <?php
          $tz_default = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'America/Los_Angeles';
          if ( '' === $tz_default || preg_match( '/^[+-]\d/', $tz_default ) ) {
              $tz_default = 'America/Los_Angeles';
          }
          $tz_choices = array(
              'America/Los_Angeles' => 'US Pacific (America/Los_Angeles)',
              'America/New_York'    => 'US Eastern (America/New_York)',
              'Europe/London'       => 'UK (Europe/London)',
              'Europe/Berlin'       => 'EU Central (Europe/Berlin)',
              'Asia/Dubai'          => 'UAE (Asia/Dubai)',
              'Asia/Karachi'        => 'Pakistan (Asia/Karachi)',
              'UTC'                 => 'UTC',
          );
          if ( ! isset( $tz_choices[ $tz_default ] ) ) {
              $tz_choices = array( $tz_default => 'Site Timezone (' . $tz_default . ')' ) + $tz_choices;
          }
          $appeal_u = wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_appeal_brief' ), 'uask_export_appeal_brief' );

          $pillar_rows = array();
          foreach ( $published as $pp ) {
              $wc = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', wp_strip_all_tags( str_replace( '>', '> ', strip_shortcodes( (string) $pp->post_content ) ) ) );
              $tc = (int) preg_match_all( '/<table\b/i', (string) $pp->post_content );
              $pillar_rows[] = array(
                  'id'     => (int) $pp->ID,
                  'title'  => (string) $pp->post_title,
                  'url'    => function_exists( 'get_permalink' ) ? (string) get_permalink( $pp->ID ) : home_url( '/?p=' . (int) $pp->ID ),
                  'words'  => $wc,
                  'tables' => $tc,
              );
          }
          usort( $pillar_rows, function ( $a, $b ) {
              return $b['words'] <=> $a['words'];
          } );
          ?>
          <details class="uask-card" style="margin-top:18px;">
            <summary style="cursor:pointer;font-weight:700;font-size:15px;">Optional Advanced Editorial, Campaign &amp; Utility Tools (Target Clock, Brief, Deep Links &amp; Interactive Starters)</summary>
            <div style="margin-top:14px;">
              <div class="uask-grid-2">
                <div class="uask-card" style="border-left:4px solid #2563eb;">
                  <h2>Target-Region Clock &amp; Appeal Summary Brief</h2>
                  <p class="description">Check local business hours in your target country and export a compact publisher brief summarizing depth, tables, legal/CMP compliance, <code>ads.txt</code>, and sitemap readiness.</p>
                  <p>
                    <label for="uask-target-tz"><strong>Target Timezone:</strong></label><br>
                    <select id="uask-target-tz" style="margin-top:4px;max-width:100%;">
                      <?php foreach ( $tz_choices as $tz_id => $tz_lbl ) : ?>
                        <option value="<?php echo esc_attr( $tz_id ); ?>" <?php selected( $tz_default, $tz_id ); ?>><?php echo esc_html( $tz_lbl ); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </p>
                  <p style="background:#f8fafc;border:1px solid #e2e8f0;padding:8px 12px;border-radius:8px;margin:8px 0;">
                    <strong>Current Target Time:</strong> <span id="uask-target-clock" style="font-family:ui-monospace,monospace;">Loading...</span>
                  </p>
                  <p style="margin-bottom:0;">
                    <a class="button button-primary" href="<?php echo esc_url( $appeal_u ); ?>">Generate Appeal Summary Brief (Markdown)</a>
                  </p>
                </div>

                <div class="uask-card" style="border-left:4px solid #9333ea;">
                  <h2>Manual Campaign UTM Deep-Link Builder</h2>
                  <p class="description">Tag deep pillar articles directly (never send paid traffic to homepage). Aim for <strong>15+ indexed articles</strong> before launching paid social campaigns.</p>
                  <?php if ( count( $pillar_rows ) < 15 ) : ?>
                    <p style="color:#b45309;background:#fffbeb;border:1px solid #fde68a;padding:6px 10px;border-radius:6px;margin:6px 0;">
                      <strong>Notice:</strong> You currently have <?php echo esc_html( (string) count( $pillar_rows ) ); ?> published post(s). Aim for 15+ indexed deep articles before running paid campaigns.
                    </p>
                  <?php endif; ?>
                  <?php if ( empty( $pillar_rows ) ) : ?>
                    <p>Publish deep pillar articles first before generating campaign deep links.</p>
                  <?php else : ?>
                    <p>
                      <label for="uask-utm-post"><strong>Select Deep Pillar Article:</strong></label><br>
                      <select id="uask-utm-post" style="width:100%;max-width:100%;margin-top:4px;">
                        <?php foreach ( array_slice( $pillar_rows, 0, 40 ) as $pr ) : ?>
                          <option value="<?php echo esc_url( $pr['url'] ); ?>"><?php echo esc_html( $pr['title'] . ' (' . $pr['words'] . 'w)' ); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </p>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                      <div><label for="uask-utm-source"><strong>Source</strong></label><input type="text" id="uask-utm-source" class="regular-text" style="width:100%;" value="meta"></div>
                      <div><label for="uask-utm-medium"><strong>Medium</strong></label><input type="text" id="uask-utm-medium" class="regular-text" style="width:100%;" value="cpc"></div>
                      <div><label for="uask-utm-campaign"><strong>Campaign</strong></label><input type="text" id="uask-utm-campaign" class="regular-text" style="width:100%;" value="pillar_guide"></div>
                    </div>
                    <p style="margin:10px 0 4px;"><strong>Copyable Tagged Deep Link:</strong></p>
                    <div style="display:flex;gap:6px;">
                      <input type="text" readonly id="uask-utm-output" class="large-text code" value="">
                      <button type="button" class="button" id="uask-utm-copy-btn">Copy URL</button>
                    </div>
                    <p style="color:#991b1b;background:#fef2f2;border:1px solid #fecaca;padding:7px 10px;border-radius:6px;margin:10px 0 0;font-size:12px;">
                      <strong>Invalid Traffic (ATQ) Warning:</strong> Never send bot traffic, proxy/VPN views, incentivized click rings, or self-clicks to monetized URLs.
                      Verify cache/query preservation (<code>?utm_source=test&amp;fbclid=test123</code> &rarr; HTTP 200) inside <a href="<?php echo esc_url( admin_url( 'admin.php?page=uask-audit' ) ); ?>">AdSense Readiness Audit</a>.
                    </p>
                  <?php endif; ?>
                </div>
              </div>
            </div>

          <script>
          (function(){
            var tzSel = document.getElementById('uask-target-tz');
            var clockEl = document.getElementById('uask-target-clock');
            function tickClock(){
              if (!tzSel || !clockEl) return;
              try {
                var fmt = new Intl.DateTimeFormat('en-US', {
                  timeZone: tzSel.value, weekday: 'short', month: 'short', day: 'numeric',
                  hour: '2-digit', minute: '2-digit', second: '2-digit'
                });
                clockEl.textContent = fmt.format(new Date()) + ' (' + tzSel.value + ')';
              } catch (e) {
                clockEl.textContent = new Date().toUTCString();
              }
            }
            if (tzSel && clockEl) {
              tzSel.addEventListener('change', tickClock);
              tickClock();
              setInterval(tickClock, 1000);
            }

            var postSel = document.getElementById('uask-utm-post');
            var srcEl = document.getElementById('uask-utm-source');
            var medEl = document.getElementById('uask-utm-medium');
            var cmpEl = document.getElementById('uask-utm-campaign');
            var outEl = document.getElementById('uask-utm-output');
            var copyBtn = document.getElementById('uask-utm-copy-btn');
            function updateUtm(){
              if (!postSel || !outEl || !postSel.value) return;
              try {
                var u = new URL(postSel.value);
                var s = (srcEl ? srcEl.value.trim() : '');
                var m = (medEl ? medEl.value.trim() : '');
                var c = (cmpEl ? cmpEl.value.trim() : '');
                if (s) u.searchParams.set('utm_source', s);
                if (m) u.searchParams.set('utm_medium', m);
                if (c) u.searchParams.set('utm_campaign', c);
                outEl.value = u.toString();
              } catch (e) {
                outEl.value = postSel.value;
              }
            }
            [postSel, srcEl, medEl, cmpEl].forEach(function(el){
              if (el) el.addEventListener('input', updateUtm);
              if (el) el.addEventListener('change', updateUtm);
            });
            updateUtm();
            if (copyBtn && outEl) {
              copyBtn.addEventListener('click', function(){
                outEl.select();
                if (navigator.clipboard && outEl.value) {
                  navigator.clipboard.writeText(outEl.value);
                } else {
                  document.execCommand('copy');
                }
                copyBtn.textContent = 'Copied!';
                setTimeout(function(){ copyBtn.textContent = 'Copy URL'; }, 1400);
              });
            }
          })();
          </script>

          <?php if ( class_exists( 'UASK_Hybrid_Starters' ) ) : ?>
            <div class="uask-card" style="margin-top:18px;border-left:4px solid #0f766e;">
              <h2>Optional Interactive Utility &amp; H5 Game Starters</h2>
              <p class="description">Optional only — normal editorial blogs need nothing here. Creates a Draft template page/post you can review before publishing.</p>
              <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <input type="hidden" name="action" value="uask_create_hybrid_draft">
                <?php wp_nonce_field( 'uask_create_hybrid_draft' ); ?>
                <select name="hybrid_kind">
                  <option value="word-counter">Tool Page: Word &amp; Reading-Time Counter</option>
                  <option value="unit-converter">Tool Page: Quick Unit Converter</option>
                  <option value="cost-calculator">Tool Page: Budget Cost Estimator</option>
                  <option value="garden-soil-calculator">Tool Page: Raised Garden Bed Soil Calculator (180 L)</option>
                  <option value="electricity-cost-calculator">Tool Page: Appliance Electricity Cost Estimator</option>
                  <option value="h5-hybrid">H5 Hybrid Post: Game / Interactive Guide Wrapper (&ge;600w)</option>
                </select>
                <input type="text" name="hybrid_title" class="regular-text" placeholder="H5 Post Title (only for H5 Hybrid)">
                <input type="url" name="hybrid_embed_url" class="regular-text" placeholder="Optional H5 self-hosted embed URL">
                <button type="submit" class="button">Create Draft Template</button>
              </form>
            </div>
          <?php endif; ?>

          <?php if ( class_exists( 'UASK_Maintenance_Planner' ) ) :
              $mp_rep = UASK_Maintenance_Planner::scan_current_site( array( 'stale_days' => 180 ) );
              $mp_cal = UASK_Maintenance_Planner::build_operator_calendar( $mp_rep, wp_get_current_user()->display_name ?: 'Assigned Editor' );
              ?>
            <div class="uask-card" id="uask-maintenance-panel" style="margin-top:18px;border-left:4px solid #6366f1;">
              <h2>Read-Only Editorial Maintenance &amp; Review Calendar</h2>
              <p class="description">Scans up to 200 published posts read-only (never modifies or deletes articles).<?php echo ! empty( $mp_rep['truncated'] ) ? ' <strong>Note: 200-post cap reached.</strong>' : ''; ?></p>
              <p style="margin:8px 0;">
                Stale (180d+): <strong><?php echo count( $mp_rep['stale'] ); ?></strong> &middot;
                Orphans: <strong><?php echo count( $mp_rep['orphans'] ); ?></strong> &middot;
                Overlapping titles: <strong><?php echo count( $mp_rep['overlaps'] ); ?></strong> &middot;
                Repeated thumbs: <strong><?php echo count( $mp_rep['repeated_thumbs'] ); ?></strong> &middot;
                Placeholders: <strong><?php echo count( $mp_rep['placeholders'] ); ?></strong> &middot;
                Wrong-brand: <strong><?php echo count( $mp_rep['wrong_brand'] ); ?></strong> &middot;
                Aging years: <strong><?php echo count( $mp_rep['aging_years'] ); ?></strong>
              </p>
              <?php if ( empty( $mp_cal['tasks'] ) ) : ?>
                <p style="color:#166534;margin:4px 0 0;">No maintenance tasks flagged across <?php echo (int) $mp_rep['scanned']; ?> scanned published post(s).</p>
              <?php else : ?>
                <ul style="margin:6px 0 0 18px;list-style:disc;">
                  <?php foreach ( $mp_cal['tasks'] as $mt ) : ?>
                    <li><strong><?php echo esc_html( $mt['cadence'] ); ?>:</strong> <?php echo esc_html( $mt['task'] ); ?> (<?php echo (int) $mt['count']; ?>)</li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          </details>
        </div>
        <?php
    }

    /**
     * TODO-710: Map Readiness Audit checks cleanly into AdSense's 5 official diagnostic buckets.
     *
     * @param array $audit Output from UASK_Readiness_Audit::run_audit().
     * @return array
     */
    public static function build_forensic_buckets( $audit ) {
        $buckets = array(
            '1. Low Value Content'             => array(),
            '2. Site Down / Unavailable'       => array(),
            '3. Site Behavior / Navigation'    => array(),
            '4. Policy Violations'             => array(),
            '5. Account / Technical Conflicts' => array(),
        );

        foreach ( (array) ( $audit['checks'] ?? array() ) as $chk ) {
            $b = (string) ( $chk['bucket'] ?? '' );
            if ( '' === $b || ! isset( $buckets[ $b ] ) ) {
                $g = (string) ( $chk['group'] ?? '' );
                $t = strtolower( (string) ( $chk['title'] ?? '' ) );
                if ( false !== strpos( $t, 'menu' ) || false !== strpos( $t, 'categor' ) || false !== strpos( $t, 'navigation' ) || false !== strpos( $t, 'orphan' ) || false !== strpos( $t, 'link' ) ) {
                    $b = '3. Site Behavior / Navigation';
                } elseif ( false !== strpos( $t, 'https' ) || false !== strpos( $t, 'crawler' ) || false !== strpos( $t, 'ttfb' ) || false !== strpos( $t, 'url consistency' ) || false !== strpos( $t, 'permalink' ) || false !== strpos( $t, 'sitemap' ) ) {
                    $b = '2. Site Down / Unavailable';
                } elseif ( false !== strpos( $t, 'language' ) || false !== strpos( $t, 'roman urdu' ) || false !== strpos( $t, 'cmp' ) || false !== strpos( $t, 'trust' ) || false !== strpos( $t, 'author' ) || false !== strpos( $t, 'pingback' ) ) {
                    $b = '4. Policy Violations';
                } elseif ( false !== strpos( $g, 'Content Quality' ) ) {
                    $b = '1. Low Value Content';
                } else {
                    $b = '5. Account / Technical Conflicts';
                }
            }
            $buckets[ $b ][] = $chk;
        }

        $summary = array();
        foreach ( $buckets as $label => $items ) {
            $fails = 0;
            foreach ( $items as $it ) {
                if ( empty( $it['passed'] ) && ! in_array( $it['status'] ?? '', array( 'na', 'advisory' ), true ) ) {
                    $fails++;
                }
            }
            $summary[ $label ] = array(
                'total'  => count( $items ),
                'failed' => $fails,
                'items'  => $items,
            );
        }
        return $summary;
    }

    /**
     * Render Pre-Submission Forensic 5-Bucket Summary card & JSON/Markdown export buttons (PRO-06 + TODO-710).
     *
     * @param array $audit Audit results array.
     */
    public static function render_forensic_summary_card( $audit ) {
        $buckets = self::build_forensic_buckets( $audit );
        $json_u  = wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_audit&fmt=json' ), 'uask_export_audit' );
        $md_u    = wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_audit&fmt=md' ), 'uask_export_audit' );
        $brief_u = wp_nonce_url( admin_url( 'admin-post.php?action=uask_export_appeal_brief' ), 'uask_export_appeal_brief' );
        ?>
        <div class="uask-card" style="margin-top:18px;border-left:4px solid #7c3aed;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
                    <h2>Site review · five kit categories</h2>
                    <p class="description">Use the individual results to distinguish observed problems from missing evidence. These are kit categories.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <a class="button" href="<?php echo esc_url( $brief_u ); ?>">Generate Appeal Summary Brief (.md)</a>
              <a class="button" href="<?php echo esc_url( $md_u ); ?>">Download Audit Report (.md)</a>
              <a class="button" href="<?php echo esc_url( $json_u ); ?>">Download Audit Report (.json)</a>
            </div>
          </div>

          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-top:14px;">
            <?php foreach ( $buckets as $name => $info ) : ?>
              <div style="background:#f8fafc;border:1px solid <?php echo 0 === $info['failed'] ? '#86efac' : '#fca5a5'; ?>;border-radius:8px;padding:12px;">
                <strong style="display:block;font-size:13px;"><?php echo esc_html( $name ); ?></strong>
                <span style="display:inline-block;margin-top:6px;font-size:12px;font-weight:700;color:<?php echo 0 === $info['failed'] ? '#15803d' : '#b91c1c'; ?>;">
                        <?php echo esc_html( "{$info['failed']} unresolved / {$info['total']} checks" ); ?>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php
    }

    /**
     * PRO-06: Export full Readiness Audit & 5-Bucket Diagnostic Report as Markdown or JSON.
     */
    public static function handle_export_audit_report() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_export_audit' );

        $fmt     = sanitize_key( wp_unslash( $_GET['fmt'] ?? 'json' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $audit   = class_exists( 'UASK_Readiness_Audit' ) ? UASK_Readiness_Audit::run_audit() : array( 'score' => 0, 'passed' => 0, 'total' => 0, 'checks' => array() );
        $buckets = self::build_forensic_buckets( $audit );
        $host    = sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

        if ( 'md' === $fmt ) {
            $eff_score = isset( $audit['readiness_v3']['score_capped'] ) ? (int) $audit['readiness_v3']['score_capped'] : (int) $audit['score'];
            $eff_dec   = isset( $audit['readiness_v3']['decision'] ) ? (string) $audit['readiness_v3']['decision'] : (string) $audit['decision'];
            $lines = array(
                "# AdSense Readiness Audit — {$host}",
                'Date: ' . gmdate( 'Y-m-d H:i:s' ) . ' UTC',
                "Capped readiness {$eff_score}% (raw kit checks {$audit['score']}%, {$audit['passed']}/{$audit['total']}). {$eff_dec}",
                "Coverage {$audit['coverage']['pages']}/{$audit['coverage']['public']} public URLs reached.",
                '',
            );
            foreach ( $buckets as $bname => $binfo ) {
                $lines[] = "## {$bname} ({$binfo['failed']} failed / {$binfo['total']} total)";
                foreach ( $binfo['items'] as $it ) {
                    $flag = strtoupper( $it['status'] ?? 'unknown' );
                    $lines[] = "- **[{$flag} · {$it['severity']}] " . self::md( $it['title'] ) . '** ' . self::md( $it['detail'] ) . ' ' . self::md( (string) $it['reference'] );
                }
                $lines[] = '';
            }
            $lines = array_merge( $lines, self::evidence_lines( $audit ) );
            nocache_headers();
            header( 'Content-Type: text/markdown; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="adsense-audit-' . $host . '.md"' );
            echo implode( "\n", $lines ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            exit;
        }

        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="adsense-audit-' . $host . '.json"' );
        echo wp_json_encode(
            array(
                'site'    => home_url( '/' ),
                'date'    => gmdate( 'c' ),
                'audit'   => $audit,
                'buckets' => $buckets,
            ),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
        );
        exit;
    }

    /**
     * TODO-403: Compile lightweight Stage 2 Markdown Appeal Summary Brief covering published posts,
     * average word depth, HTML table counts, legal/Google CMP status, ads.txt, and sitemap state.
     *
     * @return string
     */
    public static function build_appeal_summary_markdown() {
        $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $lines = array( '# AdSense Site & Appeal Summary Brief — ' . self::md( $host ), 'Generated ' . gmdate( 'c' ), '' );
        $audit = UASK_Readiness_Audit::run_audit();
        $scan = UASK_Audit_Evidence::current();
        $words = $tables = 0;
        $inventory = array();
        foreach ( $scan['items'] ?? array() as $item ) {
            if ( 'post' !== $item['type'] || $item['protected'] ) { continue; }
            $words += $item['words'];
            $tables += $item['tables'];
            $inventory[] = '- #' . $item['id'] . ' ' . self::md( $item['title'] ) . ' · ' . $item['words'] . ' words · ' . self::md( $item['url'] );
        }
        $count = count( $inventory );
        $avg = $count ? (string) round( $words / $count ) : 'not measured';
        $eff_dec = isset( $audit['readiness_v3']['decision'] ) ? (string) $audit['readiness_v3']['decision'] : (string) $audit['decision'];
        $eff_sc  = isset( $audit['readiness_v3']['score_capped'] ) ? (int) $audit['readiness_v3']['score_capped'] : (int) $audit['score'];
        $lines[] = "## {$eff_dec} ({$eff_sc}% capped)";
        $lines[] = "Published articles {$audit['published']}. Inspected {$count}. Protected posts and pages excluded {$audit['coverage']['excluded']}.";
        $lines[] = "Average words across {$count} inspected articles · {$avg}. Tables observed · {$tables}.";
        $lines[] = "Public pages reached {$audit['coverage']['pages']}/{$audit['coverage']['public']}.";
        $lines[] = 'Verify corrections and remove private notes before sharing this internal review.';
        foreach ( $audit['checks'] as $check ) {
            $lines[] = '- **' . strtoupper( $check['status'] ) . '** ' . self::md( $check['title'] . ' · ' . $check['detail'] );
        }
        return implode( "\n", array_merge( $lines, self::evidence_lines( $audit ), array( '', '## Inspected articles' ), $inventory ) ) . "\n";
    }

    private static function md( $value ) {
        return str_replace( array( "\r", "\n", '[', ']', '<', '>', chr( 96 ) ), array( ' ', ' ', '&#91;', '&#93;', '&lt;', '&gt;', '' ), (string) $value );
    }

    private static function evidence_lines( $audit ) {
        $lines = array( '', '## Findings by URL', 'Correct the URL, clear caches and rerun DeepScan.' );
        foreach ( $audit['issues'] as $it ) {
            $lines[] = '- #' . $it['id'] . ' ' . self::md( $it['url'] . ' · ' . implode( ' · ', $it['warnings'] ) );
        }
        foreach ( $audit['observations'] as $r ) {
            if ( in_array( $r['status'], array( 'fix', 'unknown' ), true ) ) {
                $lines[] = '- ' . self::md( $r['kind'] . ' · ' . $r['url'] . ' · ' . $r['agent'] . ' · HTTP ' . ( $r['code'] ?: 'unknown' ) . ' · ' . $r['note'] );
            }
        }
        return $lines;
    }

    /**
     * TODO-403: Download compiled Markdown Appeal Summary Brief securely.
     */
    public static function handle_export_appeal_brief() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'uask_export_appeal_brief' );
        $host = sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        header( 'Content-Type: text/markdown; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="adsense-appeal-brief-' . $host . '.md"' );
        echo self::build_appeal_summary_markdown(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    /**
     * PRO-06 + PRO-04: Quick-Inserter blocks + optional WebP Featured Image Optimizer inside Post Metabox.
     *
     * @param WP_Post $post Current post object.
     */
    public static function render_editor_pattern_inserter( $post ) {
        $thumb_id = $post && ! empty( $post->ID ) ? get_post_thumbnail_id( $post->ID ) : 0;
        ?>
        <div style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;">
          <p style="margin:0 0 6px;"><strong>Quick Editorial Blocks (AdSense UX):</strong></p>
          <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <button type="button" class="button button-small uask-insert-pat" data-pat="direct">+ Direct Answer Box</button>
            <button type="button" class="button button-small uask-insert-pat" data-pat="table">+ Comparison Table</button>
            <button type="button" class="button button-small uask-insert-pat" data-pat="faq">+ FAQ Q&amp;A</button>
          </div>
          <?php if ( $thumb_id && self::has_webp_support() ) : ?>
            <p style="margin:8px 0 0;">
              <button type="button" class="button button-small" id="uask-optimize-webp-btn" data-post="<?php echo esc_attr( (string) $post->ID ); ?>">Optimize Featured Image to WebP (&le;100 KB)</button>
              <span id="uask-webp-status" style="display:block;font-size:11px;margin-top:3px;color:#0369a1;"></span>
            </p>
          <?php endif; ?>
        </div>
        <script>
        (function(){
          var map = {
            direct: '<blockquote class="ap-direct-answer"><strong>Quick Answer:</strong> Replace with a crisp 40-word takeaway directly answering the reader query.</blockquote>',
            table: '<table><thead><tr><th>Option</th><th>Key Benefit</th><th>Best For</th></tr></thead><tbody><tr><td>Item A</td><td>Clear detail</td><td>Beginners</td></tr><tr><td>Item B</td><td>Advanced detail</td><td>Power users</td></tr></tbody></table>',
            faq: '<h2>Frequently Asked Questions</h2><h3>What should readers verify first?</h3><p>Add a direct 2-sentence factual answer here.</p><h3>How often is this guide updated?</h3><p>Explain when specifications or policies are re-checked.</p>'
          };
          document.querySelectorAll('.uask-insert-pat').forEach(function(btn){
            btn.addEventListener('click', function(){
              var html = map[btn.getAttribute('data-pat')] || '';
              if (!html) return;
              if (window.wp && wp.data && wp.data.dispatch && wp.blocks && wp.blocks.rawHandler) {
                var blocks = wp.blocks.rawHandler({ HTML: html });
                wp.data.dispatch('core/block-editor').insertBlocks(blocks);
              } else {
                var ed = document.getElementById('content');
                if (ed) { ed.value = (ed.value || '') + "\n\n" + html; }
              }
            });
          });
          var webpBtn = document.getElementById('uask-optimize-webp-btn');
          if (webpBtn) {
            webpBtn.addEventListener('click', function(){
              var nonceEl = document.getElementById('uask_post_meta_nonce');
              var st = document.getElementById('uask-webp-status');
              webpBtn.disabled = true;
              if (st) st.textContent = 'Converting to WebP...';
              var fd = new FormData();
              fd.append('action', 'uask_optimize_webp');
              fd.append('nonce', nonceEl ? nonceEl.value : '');
              fd.append('post_id', webpBtn.getAttribute('data-post') || '0');
              fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(j){
                  webpBtn.disabled = false;
                  if (st) st.textContent = (j && j.data && j.data.message) ? j.data.message : 'Done.';
                }).catch(function(){ webpBtn.disabled = false; });
            });
          }
        })();
        </script>
        <?php
    }
}
