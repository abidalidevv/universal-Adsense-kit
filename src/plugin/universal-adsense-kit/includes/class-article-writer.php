<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin-only Chunked AI Article Writer submenu under Universal Kit.
 * Reads the website's saved profile (niche, sub-angle, audience, country, language, author, categories)
 * and saved API Settings automatically — user simply gives an Article Title and gets a complete,
 * structured, AdSense-friendly draft with live progress bar. Cleanly removed in Stage 2 Lockdown.
 */
class UASK_Article_Writer {

    /**
     * Wire admin menu, assets, and AJAX endpoints.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 22 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'wp_ajax_uask_write_article_chunk', array( __CLASS__, 'ajax_write_chunk' ) );
        add_action( 'wp_ajax_uask_save_written_post', array( __CLASS__, 'ajax_save_post' ) );
    }

    /**
     * Register submenu page under Universal Kit.
     */
    public static function register_submenu() {
        $parent = class_exists( 'UASK_Plugin' ) ? UASK_Plugin::get_parent_menu_slug() : 'universal-adsense-kit';
        add_submenu_page(
            $parent,
            __( 'AI Article Writer', 'universal-adsense-kit' ),
            __( 'AI Article Writer', 'universal-adsense-kit' ),
            'manage_options',
            'uask-article-writer',
            array( __CLASS__, 'render_page' )
        );
    }

    /**
     * Enqueue CSS + JS strictly on the AI Article Writer screen.
     */
    public static function enqueue_assets( $hook ) {
        $page_q = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( false === strpos( (string) $hook, 'uask-article-writer' ) && 'uask-article-writer' !== $page_q ) {
            return;
        }
        $js_ver = UASK_VERSION . '.' . (int) @filemtime( UASK_PATH . 'assets/article-writer.js' );
        wp_enqueue_script( 'uask-article-writer-js', UASK_URL . 'assets/article-writer.js', array(), $js_ver, true );
        wp_localize_script(
            'uask-article-writer-js',
            'UASKWriter',
            array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'uask_writer_ajax' ),
                'scope'      => get_current_blog_id() . '-' . get_current_user_id(),
                'scannerUrl' => admin_url( 'admin.php?page=uask-ai-scanner' ),
            )
        );
    }

    /**
     * Read saved site profile with clean WordPress fallbacks.
     *
     * @return array
     */
    public static function get_site_context() {
        $saved = class_exists( 'UASK_Site_Profile' ) ? UASK_Site_Profile::writer_context() : get_option( 'uask_site_profile', array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        $uid   = get_current_user_id();
        $user  = $uid > 0 ? get_userdata( $uid ) : null;
        $role  = $uid > 0 ? (string) get_user_meta( $uid, 'uask_author_role', true ) : '';

        $lang_c    = class_exists( 'UASK_Languages' ) ? UASK_Languages::current_lang() : ( $saved['language'] ?? 'en' );
        $raw_site  = ! empty( $saved['site_name'] ) ? (string) $saved['site_name'] : trim( (string) get_bloginfo( 'name' ) );
        $host      = wp_parse_url( home_url(), PHP_URL_HOST ) ?: '';
        $clean_h   = preg_replace( '/^www\./i', '', strtolower( (string) $host ) );
        $host_slug = preg_replace( '/[^a-z0-9]/i', '', (string) strtok( $clean_h, '.' ) );
        $blog_slug = preg_replace( '/[^a-z0-9]/i', '', strtolower( $raw_site ) );
        if ( empty( $saved['site_name'] ) && class_exists( 'UASK_Setup_Wizard' ) && '' !== $clean_h && ( '' === $raw_site || ( false === strpos( $raw_site, ' ' ) && $blog_slug === $host_slug ) ) ) {
            $raw_site = UASK_Setup_Wizard::suggest_site_name_from_domain( $clean_h );
        }

        $niche_l = ! empty( $saved['niche_label'] ) ? (string) $saved['niche_label'] : '';
        if ( '' === $niche_l && class_exists( 'UASK_Content_Ops' ) ) {
            $inferred = UASK_Content_Ops::infer_niche_from_categories();
            if ( '' !== $inferred['label'] ) {
                $niche_l = $inferred['label'];
            }
        }
        if ( '' === $niche_l ) {
            $niche_l = 'General Editorial';
        }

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
        $auto_country  = $lang_regions[ sanitize_key( $lang_c ) ] ?? 'Worldwide Readers';
        $auto_audience = 'everyday readers interested in ' . $niche_l . ' seeking clear practical guides';

        $raw_author  = ! empty( $saved['author_name'] ) ? (string) $saved['author_name'] : ( $user ? trim( (string) $user->display_name ) : '' );
        $generic_usr = array( '', 'admin', 'administrator', 'user', 'root', 'wordpress', 'editor' );
        if ( in_array( strtolower( $raw_author ), $generic_usr, true ) ) {
            $author_name = class_exists( 'UASK_Setup_Wizard' )
                ? UASK_Setup_Wizard::resolve_editorial_team_name( $raw_site )
                : ( '' !== $raw_site ? $raw_site . ' Editorial Team' : 'Editorial Team' );
        } else {
            $author_name = class_exists( 'UASK_Setup_Wizard' )
                ? UASK_Setup_Wizard::normalize_person_name( $raw_author )
                : $raw_author;
        }

        return array(
            'site_name'         => $raw_site,
            'domain'            => '' !== $clean_h ? $clean_h : (string) wp_parse_url( home_url(), PHP_URL_HOST ),
            'niche_label'       => $niche_l,
            'specialization_id' => (string) ( $saved['specialization_id'] ?? '' ),
            'sub_angle'         => ! empty( $saved['sub_angle'] ) ? (string) $saved['sub_angle'] : $niche_l,
            'audience'          => ! empty( $saved['audience'] ) ? (string) $saved['audience'] : $auto_audience,
            'knowledge_level'   => (string) ( $saved['knowledge_level'] ?? 'beginner' ),
            'country'           => ! empty( $saved['country'] ) ? (string) $saved['country'] : $auto_country,
            'language'          => $lang_c,
            'currency'          => (string) ( $saved['currency'] ?? 'USD' ),
            'units'             => (string) ( $saved['units'] ?? 'metric' ),
            'tone'              => (string) ( $saved['tone'] ?? '' ),
            'vocabulary'        => (array) ( $saved['vocabulary'] ?? array() ),
            'avoided_terms'     => (array) ( $saved['avoided_terms'] ?? array() ),
            'evidence_limits'   => (string) ( $saved['evidence_limits'] ?? '' ),
            'author_name'       => $author_name,
            'author_role'       => ! empty( $saved['author_role'] ) ? (string) $saved['author_role'] : ( '' !== $role ? $role : 'Managing Editor' ),
        );
    }

    /**
     * Gather published posts & populated categories sorted by topical keyword relevance (not just date sequence).
     *
     * @param string $category_name Primary category name.
     * @param string $topic         Optional target article title/topic for relevance scoring.
     * @param string $focus_kw        Optional focus keyword phrase for relevance scoring.
     * @param int    $exclude_post_id Optional current post ID to prevent self-links.
     * @return array
     */
    public static function get_internal_link_candidates( $category_name = '', $topic = '', $focus_kw = '', $exclude_post_id = 0 ) {
        $rev       = (string) get_option( 'uask_audit_revision', '0' );
        $cache_key = 'uask_aw_intlinks_' . substr( hash( 'sha256', $rev . '|' . $category_name . '|' . $topic . '|' . $focus_kw . '|' . (int) $exclude_post_id ), 0, 20 );
        $cached    = function_exists( 'get_transient' ) ? get_transient( $cache_key ) : false;
        if ( is_array( $cached ) ) {
            return $cached;
        }
        $links   = array();
        $cat_obj = '' !== trim( (string) $category_name ) ? get_term_by( 'name', $category_name, 'category' ) : null;
        $cat_id  = ( $cat_obj && ! is_wp_error( $cat_obj ) ) ? (int) $cat_obj->term_id : 0;

        $stop   = array( 'the', 'and', 'for', 'with', 'how', 'what', 'why', 'when', 'where', 'best', 'guide', 'guides', 'your', 'from', 'that', 'this', 'into', 'are', 'you', 'our', 'can', 'tips' );
        $raw_kw = strtolower( trim( $topic . ' ' . $focus_kw ) );
        preg_match_all( '/[\p{L}\p{N}\p{M}]{3,}/u', $raw_kw, $kw_matches );
        $terms  = array_values( array_diff( array_unique( $kw_matches[0] ?? array() ), $stop ) );

        // Rank the complete title inventory in keyset batches, retaining only the best links.
        global $wpdb;
        $last = PHP_INT_MAX;
        $idx = 0;
        $scored = array();
        $scan = class_exists( 'UASK_Audit_Evidence' ) ? UASK_Audit_Evidence::current() : array();
        do {
            $pool = $wpdb->get_results( $wpdb->prepare(
                "SELECT ID,post_title,post_name FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish' AND post_password='' AND ID < %d ORDER BY ID DESC LIMIT 100", $last
            ) );
            if ( ! $pool ) { break; }
            $matches = $cat_id ? wp_get_object_terms( wp_list_pluck( $pool, 'ID' ), 'category', array( 'fields' => 'all_with_object_id' ) ) : array();
            $in_category = array();
            foreach ( is_wp_error( $matches ) ? array() : $matches as $match ) {
                if ( (int) $match->term_id === $cat_id ) { $in_category[ $match->object_id ] = true; }
            }
            foreach ( $pool as $p ) {
                ++$idx;
                $last = (int) $p->ID;
                if ( $exclude_post_id > 0 && $last === (int) $exclude_post_id ) {
                    continue;
                }
                $score     = 0;
                if ( isset( $in_category[ $last ] ) ) {
                    $score += 5;
                }
                $hay = strtolower( (string) $p->post_title . ' ' . (string) $p->post_name );
                foreach ( $terms as $term ) {
                    if ( false !== strpos( $hay, $term ) ) {
                        $score += 3;
                    }
                }
                if ( $score > 0 && ! empty( $scan['items'][ $last ]['url'] ) && class_exists( 'UASK_Audit_Probes' ) ) {
                    $key = UASK_Audit_Probes::key( $scan['items'][ $last ]['url'] );
                    if ( ! isset( $scan['links'][ $key ] ) && ! isset( $scan['rendered'][ $key ] ) ) { ++$score; }
                }
                $scored[] = array(
                    'score' => $score,
                    'idx'   => $idx,
                    'title' => $p->post_title,
                    'id' => $last,
                );
            }
            usort( $scored, function ( $a, $b ) {
                if ( $a['score'] !== $b['score'] ) {
                    return $b['score'] <=> $a['score'];
                }
                return $a['idx'] <=> $b['idx'];
            } );
            $scored = array_slice( $scored, 0, 12 );
        } while ( count( $pool ) === 100 );
        $seen = array();
        foreach ( array_slice( $scored, 0, 12 ) as $item ) {
            $item['url'] = get_permalink( $item['id'] );
            if ( ! isset( $seen[ $item['url'] ] ) ) {
                $links[]              = array( 'title' => $item['title'], 'url' => $item['url'] );
                $seen[ $item['url'] ] = true;
            }
        }
        foreach ( get_categories( array( 'hide_empty' => true, 'number' => 6 ) ) as $cat ) {
            if ( 'uncategorized' !== $cat->slug && (int) $cat->count > 0 ) {
                $cu = get_category_link( $cat->term_id );
                if ( ! isset( $seen[ $cu ] ) ) {
                    $links[]     = array( 'title' => $cat->name . ' Guides', 'url' => $cu );
                    $seen[ $cu ] = true;
                }
            }
        }
        if ( count( $links ) < 3 ) {
            $about = get_page_by_path( 'about-us' );
            if ( $about && 'publish' === $about->post_status ) {
                $au = get_permalink( $about->ID );
                if ( ! isset( $seen[ $au ] ) ) {
                    $links[] = array( 'title' => $about->post_title, 'url' => $au );
                }
            }
        }
        $result = array_slice( $links, 0, 16 );
        if ( function_exists( 'set_transient' ) ) {
            set_transient( $cache_key, $result, 300 );
        }
        return $result;
    }

    /**
     * AJAX: Generate one safe article chunk using saved site identity & API settings.
     */
    public static function ajax_write_chunk() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_writer_ajax', 'nonce' );

        if ( ! class_exists( 'UASK_AI_Writer' ) ) {
            wp_send_json_error( array( 'message' => __( 'AI Writer module is missing.', 'universal-adsense-kit' ) ) );
        }

        $ctx      = self::get_site_context();
        $in_title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
        $in_kw    = sanitize_text_field( wp_unslash( $_POST['focus_keyword'] ?? '' ) );
        $in_cat   = sanitize_text_field( wp_unslash( $_POST['category'] ?? '' ) );
        $res      = UASK_AI_Writer::write_article_chunk( array(
            'step'               => sanitize_key( wp_unslash( $_POST['step'] ?? 'intro_outline' ) ),
            'title'              => $in_title,
            'focus_keyword'      => $in_kw,
            'secondary_keywords' => sanitize_textarea_field( wp_unslash( $_POST['secondary_keywords'] ?? '' ) ),
            'target_year'        => absint( $_POST['target_year'] ?? UASK_AI_Writer::default_target_year() ),
            'auto_faqs'          => ! empty( $_POST['auto_faqs'] ) ? 1 : 0,
            'faq_count'          => max( 8, min( 10, absint( $_POST['faq_count'] ?? 9 ) ) ),
            'category'           => $in_cat,
            'owner_facts'        => sanitize_textarea_field( wp_unslash( $_POST['owner_facts'] ?? $_POST['notes'] ?? '' ) ),
            'real_questions'     => sanitize_textarea_field( wp_unslash( $_POST['real_questions'] ?? '' ) ),
            'intent'             => sanitize_text_field( wp_unslash( $_POST['intent'] ?? '' ) ),
            'outline'            => sanitize_textarea_field( wp_unslash( $_POST['outline'] ?? '' ) ),
            'previous_summaries' => sanitize_textarea_field( wp_unslash( $_POST['previous_summaries'] ?? '' ) ),
            'draft'              => wp_kses_post( wp_unslash( $_POST['draft'] ?? '' ) ),
            'review_page'        => absint( $_POST['review_page'] ?? 1 ),
            'external_links'     => sanitize_textarea_field( wp_unslash( $_POST['external_links'] ?? '' ) ),
            'internal_links'     => self::get_internal_link_candidates( $in_cat, $in_title, $in_kw ),
            'sections_count'     => absint( $_POST['sections_count'] ?? 5 ),
            'section_title'      => sanitize_text_field( wp_unslash( $_POST['section_title'] ?? '' ) ),
            'section_index'      => absint( $_POST['section_index'] ?? 1 ),
            'provider'           => sanitize_key( wp_unslash( $_POST['provider'] ?? UASK_AI_Writer::get_default_provider() ) ),
            'api_key'            => (string) wp_unslash( $_POST['api_key'] ?? '' ),
            'model'              => sanitize_text_field( wp_unslash( $_POST['model'] ?? UASK_AI_Writer::get_default_model() ) ),
            'site_name'          => $ctx['site_name'],
            'domain'             => $ctx['domain'],
            'niche_label'        => sanitize_text_field( wp_unslash( $_POST['niche_override'] ?? '' ) ) ?: $ctx['niche_label'],
            'sub_angle'          => sanitize_text_field( wp_unslash( $_POST['angle_override'] ?? '' ) ) ?: $ctx['sub_angle'],
            'audience'           => $ctx['audience'],
            'country'            => sanitize_text_field( wp_unslash( $_POST['local_override'] ?? '' ) ) ?: $ctx['country'],
            'author_name'        => $ctx['author_name'],
            'author_role'        => $ctx['author_role'],
            'language'           => sanitize_key( wp_unslash( $_POST['language'] ?? $ctx['language'] ) ),
        ) );

        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }

        wp_send_json_success( $res );
    }

    /**
     * AJAX: Save generated article as WP Draft or Published post + SEO meta description.
     */
    public static function ajax_save_post() {
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( 'uask_writer_ajax', 'nonce' );

        $title   = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
        $slug    = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
        $focus   = sanitize_text_field( wp_unslash( $_POST['focus_keyword'] ?? '' ) );
        $img_alt = sanitize_text_field( wp_unslash( $_POST['img_alt'] ?? '' ) );
        $content = wp_kses_post( wp_unslash( $_POST['content'] ?? '' ) );
        $inc_toc = ! empty( $_POST['include_toc'] );
        if ( $inc_toc && class_exists( 'UASK_AI_Writer' ) && false === stripos( $content, 'uask-toc' ) ) {
            $toc_lang = sanitize_key( wp_unslash( $_POST['language'] ?? 'en' ) );
            $toc_res  = UASK_AI_Writer::build_toc_html( $content, $toc_lang );
            if ( ! empty( $toc_res['toc_html'] ) ) {
                $content = $toc_res['html'];
            }
        }
        $excerpt = sanitize_text_field( wp_unslash( $_POST['excerpt'] ?? '' ) );
        $cat_id  = absint( $_POST['category_id'] ?? 0 );
        $status  = ( 'publish' === sanitize_key( wp_unslash( $_POST['post_status'] ?? 'draft' ) ) ) ? 'publish' : 'draft';
        if ( 'publish' === $status && ! current_user_can( 'publish_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to publish posts.', 'universal-adsense-kit' ) ), 403 );
        }
        if ( 'publish' === $status ) {
            $combined_text = $title . "\n" . $excerpt . "\n" . $content;
            if ( class_exists( 'UASK_AI_Writer' ) ) {
                $ph_count = (int) UASK_AI_Writer::find_editor_placeholders( $combined_text )['total'];
            } else {
                $plain_chk = html_entity_decode( wp_strip_all_tags( $combined_text ), ENT_QUOTES, 'UTF-8' );
                $ph_count  = (int) preg_match_all( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', $plain_chk );
            }
            if ( $ph_count > 0 ) {
                wp_send_json_error(
                    array(
                        'message' => sprintf(
                            /* translators: %d: number of remaining editor placeholders */
                            __( 'Publish locked: %d [VERIFY] or [ADD YOUR OWN] placeholder(s) still remain. Save as Draft, verify facts & insert firsthand details first.', 'universal-adsense-kit' ),
                            $ph_count
                        ),
                    ),
                    400
                );
            }
        }

        if ( '' === $title || '' === trim( wp_strip_all_tags( $content ) ) ) {
            wp_send_json_error( array( 'message' => __( 'Title and article content are required.', 'universal-adsense-kit' ) ) );
        }

        $post_arr = array(
            'post_title'    => $title,
            'post_content'  => $content,
            'post_excerpt'  => $excerpt,
            'post_status'   => $status,
            'post_type'     => 'post',
            'post_category' => $cat_id > 0 ? array( $cat_id ) : array(),
        );
        if ( '' !== $slug ) {
            $post_arr['post_name'] = $slug;
        }
        $token = (string) wp_unslash( $_POST['draft_token'] ?? '' );
        $expected = absint( $_POST['post_id'] ?? 0 );
        if ( ! preg_match( '/\A[a-f0-9]{32}\z/', $token ) ) {
            wp_send_json_error( array( 'message' => 'Missing draft session. Reload the writer before saving.' ), 400 );
        }

        // Serialize the lookup and insert across workers, including retries after a lost response.
        $has_lease = class_exists( 'UASK_AdSense_SEO' ) && method_exists( 'UASK_AdSense_SEO', 'claim_lease' );
        $lease = $has_lease ? UASK_AdSense_SEO::claim_lease( 'uask_writer_lease', 120 ) : true;
        if ( ! $lease ) {
            wp_send_json_error( array( 'message' => 'Another save is in progress. Retry this draft shortly.' ), 409 );
        }
        try {
            $post_id = self::save_session_post( $post_arr, $token, $expected );
            if ( ! is_wp_error( $post_id ) ) {
                foreach ( array( '_uask_meta_desc' => $excerpt, '_uask_focus_keyword' => $focus, '_uask_featured_alt' => $img_alt ) as $field => $value ) {
                    if ( '' !== $value ) {
                        update_post_meta( $post_id, $field, wp_slash( $value ) );
                    }
                }
            }
        } finally {
            if ( $has_lease && false !== $lease ) {
                UASK_AdSense_SEO::release_lease( 'uask_writer_lease', $lease );
            }
        }
        if ( is_wp_error( $post_id ) ) {
            wp_send_json_error( array( 'message' => $post_id->get_error_message() ), 409 );
        }
        wp_send_json_success(
            array(
                'post_id'   => (int) $post_id,
                'edit_url'  => admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ),
                'view_url'  => get_permalink( (int) $post_id ),
                'status'    => get_post_status( $post_id ),
            )
        );
    }

    /** Called under the writer lease. No article text or credentials enter this option. */
    private static function store_pending( $pending ) {
        if ( ! $pending ) {
            return delete_option( 'uask_writer_pending' );
        }
        return update_option( 'uask_writer_pending', $pending, false ) && get_option( 'uask_writer_pending' ) === $pending;
    }

    /** One author and site per token. Resolve trashed or published posts too, never replace them. */
    private static function save_session_post( $post_arr, $token, $expected ) {
        global $wpdb;
        $author = get_current_user_id();
        $key    = hash( 'sha256', $author . ':' . $token );
        $ids    = $wpdb->get_col( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_uask_writer_session' AND meta_value = %s LIMIT 2",
            $key
        ) );
        if ( $wpdb->last_error || count( $ids ) > 1 || ( $expected && $expected !== (int) ( $ids[0] ?? 0 ) ) ) {
            return new WP_Error( 'uask_session', 'Draft identity could not be confirmed. Check Posts before continuing.' );
        }
        // Reserve only a hash before the first insert. A fatal error between the posts and
        // postmeta writes must not let an unacknowledged retry create another post.
        $pending = (array) get_option( 'uask_writer_pending', array() );
        if ( $ids ) {
            if ( isset( $pending[ $key ] ) ) {
                unset( $pending[ $key ] );
                self::store_pending( $pending );
            }
            $post = get_post( $ids[0] );
            if ( ! $post || 'post' !== $post->post_type || (int) $post->post_author !== $author || ! current_user_can( 'edit_post', $post->ID ) ) {
                return new WP_Error( 'uask_session', 'You cannot edit this draft.' );
            }
            if ( 'draft' !== $post->post_status ) {
                if ( 'publish' === $post->post_status && 'publish' === $post_arr['post_status']
                    && $post->post_content === $post_arr['post_content'] && $post->post_title === $post_arr['post_title']
                    && $post->post_excerpt === $post_arr['post_excerpt'] ) {
                    return $post->ID; // Acknowledgement was lost. Never demote a published post.
                }
                return new WP_Error( 'uask_session', 'This post is no longer a draft. Check Posts or start a new article.' );
            }
            $post_arr['ID'] = $post->ID;
            if ( ! $post_arr['post_category'] ) {
                unset( $post_arr['post_category'] );
            }
            $id = wp_update_post( wp_slash( $post_arr ), true );
        } else {
            if ( isset( $pending[ $key ] ) ) {
                return new WP_Error( 'uask_uncertain', 'An earlier insert could not be confirmed. Check WordPress Posts before starting a new session.' );
            }
            $pending[ $key ] = time();
            if ( ! self::store_pending( $pending ) ) {
                return new WP_Error( 'uask_reserve', 'Could not reserve this session. No post was inserted.' );
            }
            $post_arr['post_author'] = $author;
            $post_arr['meta_input']  = array( '_uask_writer_session' => $key );
            $id = wp_insert_post( wp_slash( $post_arr ), true );
            if ( is_wp_error( $id ) || ! $id || $key === get_post_meta( $id, '_uask_writer_session', true ) ) {
                unset( $pending[ $key ] );
                self::store_pending( $pending );
            }
        }
        if ( is_wp_error( $id ) ) {
            return $id;
        }
        if ( ! $id || get_post_meta( $id, '_uask_writer_session', true ) !== $key || $post_arr['post_status'] !== get_post_status( $id ) ) {
            return new WP_Error( 'uask_save', sprintf( 'Save could not be confirmed. Inspect post #%d before retrying.', $id ) );
        }
        return $id;
    }
    /**
     * Render AI Article Writer admin screen.
     */
    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $ctx      = self::get_site_context();
        $cats = get_categories( array( 'hide_empty' => false, 'orderby' => 'name' ) );
        // Show the actual saved WordPress terms first, including any later editor renames.
        $profile = (array) get_option( 'uask_site_profile', array() );
        $priority = array_flip( array_map( 'intval', (array) ( $profile['category_ids'] ?? array() ) ) );
        if ( $priority ) {
            usort( $cats, static function ( $a, $b ) use ( $priority ) {
                return ( $priority[ $a->term_id ] ?? PHP_INT_MAX ) <=> ( $priority[ $b->term_id ] ?? PHP_INT_MAX );
            } );
        }
        $langs    = class_exists( 'UASK_Languages' ) ? UASK_Languages::get_supported_languages() : array( 'en' => array( 'label' => 'English' ) );
        $def_prov    = class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::get_default_provider() : 'cerebras';
        $ready_provs = array();
        if ( class_exists( 'UASK_AI_Writer' ) ) {
            foreach ( array( 'cerebras', 'openrouter', 'groq', 'gemini', 'openai' ) as $pk ) {
                $rk = UASK_AI_Writer::resolve_api_key( '', $pk );
                if ( '' !== $rk && false === strpos( (string) $rk, '*' ) ) {
                    $ready_provs[] = $pk;
                }
            }
        }
        $has_def_key = in_array( $def_prov, $ready_provs, true );
        $has_any_key = ! empty( $ready_provs );
        $shown_prov  = $has_def_key ? $def_prov : ( $ready_provs[0] ?? $def_prov );
        $int_pool    = self::get_internal_link_candidates();
        ?>
        <div class="wrap uask-wrap uask-aw-page" style="max-width:1240px;padding-bottom:84px;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
              <h1 style="margin-bottom:4px;"><?php esc_html_e( 'Human-Editor-First AI Draft Writer', 'universal-adsense-kit' ); ?></h1>
              <p class="description" style="margin:0;"><?php esc_html_e( 'Generates an honest editorial DRAFT grounded strictly in your Owner Facts (min 3). Flags unverified facts as [VERIFY: ...] & first-hand slots as [ADD YOUR OWN: ...] — Publish stays locked until resolved.', 'universal-adsense-kit' ); ?></p>
            </div>
            <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=uask-api-settings' ) ); ?>">&#9881;&#65039; AI &amp; Detector API Settings</a>
          </div>
            <p><button type="button" class="button" id="uask-aw-new">Start new article</button>
                <span id="uask-aw-recovery" role="status">Draft and brief stay in this tab across refreshes. API keys are excluded.</span>
            </p>
          <!-- Saved Site Context Strip -->
          <div class="uask-card" style="margin-top:14px;background:#f8fafc;border-left:4px solid #047857;padding:12px 16px;">
            <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:12.5px;align-items:center;">
              <span><strong>Site:</strong> <?php echo esc_html( $ctx['site_name'] ); ?></span>
              <span><strong>Domain:</strong> <?php echo esc_html( $ctx['domain'] ); ?></span>
              <span><strong>Niche:</strong> <?php echo esc_html( $ctx['niche_label'] ); ?></span>
              <span><strong>Angle:</strong> <?php echo esc_html( $ctx['sub_angle'] ); ?></span>
              <span><strong>Audience:</strong> <?php echo esc_html( $ctx['audience'] ); ?></span>
              <span><strong>Region:</strong> <?php echo esc_html( $ctx['country'] ); ?></span>
              <span><strong>Author:</strong> <?php echo esc_html( $ctx['author_name'] . ' (' . $ctx['author_role'] . ')' ); ?></span>
              <span><strong>API Status:</strong>
                <?php if ( $has_any_key ) : ?>
                  <span style="color:#15803d;font-weight:700;">&#10003; <?php echo esc_html( strtoupper( $shown_prov ) ); ?> Key Ready<?php echo ( ! $has_def_key ) ? ' (Fallback)' : ''; ?></span>
                <?php else : ?>
                  <a href="<?php echo esc_url( admin_url( 'admin.php?page=uask-api-settings' ) ); ?>" style="color:#b91c1c;font-weight:700;">Add Free API Key &rarr;</a>
                <?php endif; ?>
              </span>
            </div>
          </div>

          <div class="uask-grid-2" style="margin-top:16px;align-items:start;">
            <!-- LEFT: Article Brief Inputs -->
            <div class="uask-card">
              <h2 style="margin-top:0;">1. Article Brief</h2>

              <div class="uask-field-group">
                <label class="uask-field-label" for="uask-aw-title">Article Title / Topic (50–60 chars SEO Target) <span class="req">*</span></label>
                <input type="text" id="uask-aw-title" class="uask-input" placeholder="e.g. 7 Practical Ways to Cut Summer Cooling Costs Without New Hardware">
                <small id="uask-aw-title-len" style="color:#64748b;">0 chars (target 50–60 chars)</small>
              </div>

              <div class="uask-grid-2" style="margin-top:10px;gap:10px;">
                <div class="uask-field-group">
                  <label class="uask-field-label" for="uask-aw-keyword">Focus Keyword (On-Page + Schema)</label>
                  <input type="text" id="uask-aw-keyword" class="uask-input" placeholder="e.g. start a vegetable garden at home">
                </div>
                <div class="uask-field-group">
                  <label class="uask-field-label" for="uask-aw-target-year">Target Year (Q0 Freshness Keyword)</label>
                  <input type="number" id="uask-aw-target-year" class="uask-input" min="2024" max="2035" value="<?php echo esc_attr( (string) ( class_exists( 'UASK_AI_Writer' ) ? UASK_AI_Writer::default_target_year() : (int) gmdate( 'Y' ) ) ); ?>">
                </div>
              </div>

              <div class="uask-field-group" style="margin-top:10px;">
                <label class="uask-field-label" for="uask-aw-sec-keywords">Secondary / People Also Search For Keywords (Up to 50)</label>
                <textarea id="uask-aw-sec-keywords" class="uask-input" rows="2" placeholder="Paste comma- or line-separated secondary &amp; PASF keywords (up to 50). Distributed naturally across sections — never stuffed."></textarea>
                <small id="uask-aw-sec-kw-count" style="color:#64748b;">0 / 50 secondary keywords</small>
              </div>

              <div class="uask-grid-2" style="margin-top:10px;gap:10px;">
                <div class="uask-field-group">
                  <label class="uask-field-label" for="uask-aw-cat">Website Category</label>
                  <select id="uask-aw-cat" class="uask-select">
                    <?php foreach ( $cats as $c ) : ?>
                      <option value="<?php echo esc_attr( (string) $c->term_id ); ?>" data-cat-name="<?php echo esc_attr( $c->name ); ?>"><?php echo esc_html( $c->name ); ?> (<?php echo esc_html( (string) $c->count ); ?>)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="uask-field-group">
                  <label class="uask-field-label" for="uask-aw-length">Target Depth / Safe Chunk Count</label>
                  <select id="uask-aw-length" class="uask-select">
                    <option value="3">950–1,200 Words (5 Safe Chunks + FAQ)</option>
                    <option value="4">1,250–1,600 Words (6 Safe Chunks + Table + FAQ)</option>
                    <option value="5" selected>1,600–2,200 Words (Master Prompt + Table + TOC + 8–10 FAQs)</option>
                    <option value="6">2,100–2,600 Words Deep Guide (8 Chunks)</option>
                    <option value="8">2,600–3,400+ Words Mega Pillar Guide (10 Chunks)</option>
                  </select>
                </div>
              </div>

              <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:8px;font-size:12.5px;">
                <label style="display:flex;align-items:center;gap:6px;font-weight:600;color:#1e293b;">
                  <input type="checkbox" id="uask-aw-auto-faqs" value="1" checked> Auto-generate 8–10 relevant FAQs (prioritizes pasted PAA questions)
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-weight:600;color:#1e293b;">
                  <input type="checkbox" id="uask-aw-include-toc" value="1" checked> Include accessible Table of Contents (TOC)
                </label>
              </div>

              <div class="uask-field-group" style="margin-top:10px;">
                <label class="uask-field-label" for="uask-aw-owner-facts">Owner Facts &amp; Tested Details (One Per Line &mdash; Min 3 Required) <span class="req">*</span></label>
                    <textarea id="uask-aw-owner-facts" class="uask-input" rows="4" aria-describedby="uask-aw-fact-help uask-aw-facts-count" placeholder="I measured 42 dB at one metre.&#10;The meter ran for 12 hours.&#10;The room was 24 degrees Celsius."></textarea>
                    <small id="uask-aw-fact-help">Enter 3 different observations, one per line. Each needs at least 3 distinct words or numbers and 10 letters or digits in total. Include real measurements or local details. Verify accuracy yourself.</small><br>
                    <small id="uask-aw-facts-count" role="status" style="color:#b45309;font-weight:600;">0 / 3 usable facts</small>
              </div>

              <div class="uask-field-group" style="margin-top:10px;">
                <label class="uask-field-label" for="uask-aw-real-questions">Real Reader Questions (Google PAA / Forums &mdash; Optional, 1 Per Line)</label>
                <textarea id="uask-aw-real-questions" class="uask-input" rows="2" placeholder="Paste real questions from Google People Also Ask, Reddit, or reader emails. Leave empty to skip FAQs cleanly (no invented FAQs)."></textarea>
              </div>

              <div class="uask-field-group" style="margin-top:8px;">
                <label class="uask-field-label" for="uask-aw-ext-urls">Verified External Source URLs (Optional)</label>
                <input type="text" id="uask-aw-ext-urls" class="uask-input" placeholder="Comma-separated official URLs (e.g. https://energy.gov/...) — AI never invents unprovided links">
              </div>

              <details style="margin-top:10px;">
                <summary style="cursor:pointer;font-size:12.5px;font-weight:600;color:#475569;">Override Provider / Local Region / View <?php echo esc_html( (string) count( $int_pool ) ); ?> Real Internal Links</summary>
                <div class="uask-grid-2" style="margin-top:8px;gap:8px;">
                  <div>
                    <label class="uask-field-label" for="uask-aw-provider">AI Provider</label>
                    <select id="uask-aw-provider" class="uask-select">
                      <option value="cerebras" <?php selected( $shown_prov, 'cerebras' ); ?>>Cerebras Free</option>
                      <option value="openrouter" <?php selected( $shown_prov, 'openrouter' ); ?>>OpenRouter Free</option>
                      <option value="groq" <?php selected( $shown_prov, 'groq' ); ?>>Groq Free</option>
                      <option value="gemini" <?php selected( $shown_prov, 'gemini' ); ?>>Google Gemini Free</option>
                      <option value="openai" <?php selected( $shown_prov, 'openai' ); ?>>OpenAI</option>
                    </select>
                  </div>
                  <div>
                    <label class="uask-field-label" for="uask-aw-key">API Key Override (Optional)</label>
                    <input type="password" id="uask-aw-key" class="uask-input" placeholder="Uses saved API Settings + Auto-Fallback" autocomplete="off">
                  </div>
                  <div>
                    <label class="uask-field-label" for="uask-aw-lang">Language</label>
                    <select id="uask-aw-lang" class="uask-select">
                      <?php foreach ( $langs as $lk => $lv ) : ?>
                        <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $ctx['language'], $lk ); ?>><?php echo esc_html( $lv['label'] ?? $lk ); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div>
                    <label class="uask-field-label" for="uask-aw-local">Local / Country Focus</label>
                    <input type="text" id="uask-aw-local" class="uask-input" value="<?php echo esc_attr( $ctx['country'] ); ?>">
                  </div>
                  <div>
                    <label class="uask-field-label" for="uask-aw-angle">Sub-Angle Override</label>
                    <input type="text" id="uask-aw-angle" class="uask-input" value="<?php echo esc_attr( $ctx['sub_angle'] ); ?>">
                  </div>
                </div>
                <?php if ( ! empty( $int_pool ) ) : ?>
                  <p class="description" style="margin-top:8px;font-size:11.5px;"><strong>Auto-passed Internal Link Targets:</strong> <?php echo esc_html( implode( ' | ', wp_list_pluck( array_slice( $int_pool, 0, 6 ), 'title' ) ) ); ?></p>
                <?php endif; ?>
              </details>

              <!-- Writer Progress Bar -->
              <div id="uask-aw-progress-wrap" style="display:none;margin-top:14px;">
                <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
                  <strong id="uask-aw-progress-text" style="color:#1e3a8a;">Starting...</strong>
                  <span id="uask-aw-progress-pct" style="font-weight:700;color:#1d4ed8;">0%</span>
                </div>
                <div style="height:10px;background:#e2e8f0;border-radius:99px;overflow:hidden;">
                  <div id="uask-aw-progress-bar" style="height:100%;width:0%;background:#1d4ed8;transition:width 0.3s ease;"></div>
                </div>
              </div>
            </div>

            <!-- RIGHT: Generated HTML & Quick Check -->
            <div class="uask-card">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:8px;">
                <h2 style="margin:0;">2. Draft HTML, Intent &amp; Editor Checklist</h2>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                  <span id="uask-aw-intent-pill" style="font-size:11.5px;background:#e0f2fe;color:#0369a1;padding:2px 8px;border-radius:99px;font-weight:700;">Intent: Auto</span>
                  <span id="uask-aw-stats" style="font-size:12px;color:#475569;font-weight:600;">0 words &middot; 0 headings &middot; 0 placeholders</span>
                </div>
              </div>
              <div class="uask-grid-2" style="gap:10px;margin-bottom:8px;">
                <div class="uask-field-group" style="margin-bottom:0;">
                  <label class="uask-field-label" for="uask-aw-slug">URL Slug (Auto-Generated)</label>
                  <input type="text" id="uask-aw-slug" class="uask-input" placeholder="Clean URL Slug (auto-generated)">
                </div>
                <div class="uask-field-group" style="margin-bottom:0;">
                  <label class="uask-field-label" for="uask-aw-img-alt">Featured Image SEO ALT Text</label>
                  <input type="text" id="uask-aw-img-alt" class="uask-input" placeholder="Featured Image SEO ALT Text (auto-suggested)">
                </div>
              </div>
              <div class="uask-field-group">
                <label class="uask-field-label" for="uask-aw-excerpt">Meta Description (135–155 chars target)</label>
                <input type="text" id="uask-aw-excerpt" class="uask-input" placeholder="Meta Description (135–155 chars target)" maxlength="170">
                <small id="uask-aw-desc-len" style="color:#64748b;">0 chars (target 135–155 chars)</small>
              </div>
              <div id="uask-aw-seo-audit" style="margin-bottom:8px;padding:8px 10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;color:#334155;">SEO + Editorial Gate: Ready to check once draft is generated.</div>
              <textarea id="uask-aw-output" class="uask-input" rows="16" style="font-family:ui-monospace,Consolas,monospace;font-size:13px;line-height:1.55;" placeholder="Add 3+ Owner Facts and click Write Draft in the bottom bar..."></textarea>

              <div id="uask-aw-review-box" style="display:none;margin-top:10px;padding:10px 12px;border-radius:8px;background:#fffbeb;border:1px solid #fcd34d;font-size:12px;color:#334155;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                  <strong style="color:#92400e;">Human Editor Brief &amp; Pre-Publish Checklist</strong>
                  <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button type="button" class="button button-small" id="uask-aw-clean-em-btn">&#9998; Clean Em-Dashes</button>
                    <button type="button" class="button button-small" id="uask-aw-toc-btn">&#128209; Rebuild TOC</button>
                    <button type="button" class="button button-small" id="uask-aw-check-btn">&#128269; Re-run Pre-Publish Check</button>
                  </div>
                </div>
                <div id="uask-aw-needs-editor" style="margin-bottom:6px;"></div>
                <div id="uask-aw-image-slots" style="margin-bottom:6px;"></div>
                <pre id="uask-aw-check-report" style="white-space:pre-wrap;margin:6px 0 0;padding:8px;background:#fff;border:1px solid #fde68a;border-radius:6px;font-family:inherit;font-size:12px;line-height:1.45;"></pre>
              </div>
            </div>
          </div>

          <!-- STICKY BOTTOM ACTION BAR -->
          <div style="position:sticky;bottom:14px;z-index:30;margin-top:16px;background:#0f172a;color:#f8fafc;padding:12px 18px;border-radius:12px;box-shadow:0 12px 28px rgba(15,23,42,0.28);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
            <div>
              <div id="uask-aw-sticky-msg" style="font-size:12.5px;color:#cbd5e1;">Ready &mdash; add 3+ Owner Facts &amp; an Article Title, then click Write Draft.</div>
              <div id="uask-aw-pub-lock-msg" style="font-size:11.5px;color:#fbbf24;font-weight:600;margin-top:2px;"></div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button type="button" class="button button-primary" id="uask-aw-generate-btn">&#9997;&#65039; Write Editorial Draft</button>
              <button type="button" class="button" id="uask-aw-resume-btn" style="display:none;background:#d97706;color:#fff;border-color:#b45309;">&#9654;&#65039; Resume Remaining Chunks</button>
              <button type="button" class="button" id="uask-aw-copy-btn">&#128203; Copy HTML</button>
              <button type="button" class="button button-secondary" id="uask-aw-draft-btn">&#128190; Save Draft</button>
              <button type="button" class="button" style="background:#0284c7;color:#fff;border-color:#0369a1;" id="uask-aw-scan-btn">&#128269; Save Draft &amp; Open in AI Scanner</button>
              <button type="button" class="button" style="background:#16a34a;color:#fff;border-color:#15803d;" id="uask-aw-publish-btn">&#128640; Publish Post</button>
            </div>
          </div>
        </div>
        <?php
    }
}
