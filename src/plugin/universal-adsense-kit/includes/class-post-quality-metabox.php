<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Adds a live AdSense Content Quality Meter + SEO Meta Description + optional JobPosting box in the Post Editor.
 */
class UASK_Post_Quality_Metabox {

    /**
     * Register metabox and save handler.
     */
    public static function init() {
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_metabox' ) );
        add_action( 'save_post', array( __CLASS__, 'save_metabox' ) );
        add_filter( 'wp_insert_post_data', array( __CLASS__, 'guard_publish_with_placeholders' ), 10, 2 );
        add_action( 'transition_post_status', array( __CLASS__, 'guard_transition_placeholders' ), 5, 3 );
        add_action( 'admin_notices', array( __CLASS__, 'render_blocked_publish_notice' ) );
    }

    /**
     * Count unresolved [VERIFY] / [ADD YOUR OWN] placeholders safely even if Stage 1 removed other files.
     *
     * @param string $content Combined title/body/excerpt string.
     * @return int
     */
    public static function count_placeholders( $content ) {
        if ( class_exists( 'UASK_Readiness_Audit' ) ) {
            return UASK_Readiness_Audit::count_editor_placeholders( $content );
        }
        $text = html_entity_decode( wp_strip_all_tags( (string) $content ), ENT_QUOTES, 'UTF-8' );
        return (int) preg_match_all( '/\[(?:VERIFY|ADD YOUR OWN)\b[^\]]*\]/i', $text );
    }

    /**
     * Prevent accidental publishing from WP Gutenberg/Classic Editor while [VERIFY] or [ADD YOUR OWN] remain.
     *
     * @param array $data    Slashed post data.
     * @param array $postarr Raw post array.
     * @return array
     */
    public static function guard_publish_with_placeholders( $data, $postarr ) {
        if ( 'post' !== ( $data['post_type'] ?? '' ) || 'publish' !== ( $data['post_status'] ?? '' ) ) {
            return $data;
        }
        $combined = wp_unslash( (string) ( $data['post_title'] ?? '' ) )
            . "\n" . wp_unslash( (string) ( $data['post_content'] ?? '' ) )
            . "\n" . wp_unslash( (string) ( $data['post_excerpt'] ?? '' ) );
        $ph = self::count_placeholders( $combined );
        if ( $ph > 0 ) {
            $data['post_status'] = 'draft';
            $uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
            if ( $uid > 0 && function_exists( 'set_transient' ) ) {
                set_transient( 'uask_pub_blocked_' . $uid, $ph, 60 );
            }
        }
        return $data;
    }

    /**
     * Transition guard catching programmatic wp_publish_post() calls (which bypass wp_insert_post_data)
     * so scheduled or API-published posts containing [VERIFY] or [ADD YOUR OWN] revert cleanly to draft.
     *
     * @param string  $new_status New status.
     * @param string  $old_status Previous status.
     * @param WP_Post $post       Post object.
     */
    public static function guard_transition_placeholders( $new_status, $old_status, $post ) {
        if ( 'publish' !== $new_status || ! $post || 'post' !== ( $post->post_type ?? '' ) ) {
            return;
        }
        $combined = (string) ( $post->post_title ?? '' ) . "\n" . (string) ( $post->post_content ?? '' ) . "\n" . (string) ( $post->post_excerpt ?? '' );
        $ph       = self::count_placeholders( $combined );
        if ( $ph > 0 ) {
            remove_action( 'transition_post_status', array( __CLASS__, 'guard_transition_placeholders' ), 5 );
            wp_update_post( array(
                'ID'          => (int) $post->ID,
                'post_status' => 'draft',
            ) );
            add_action( 'transition_post_status', array( __CLASS__, 'guard_transition_placeholders' ), 5, 3 );
            $uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
            if ( $uid > 0 && function_exists( 'set_transient' ) ) {
                set_transient( 'uask_pub_blocked_' . $uid, $ph, 60 );
            }
        }
    }

    /**
     * Display admin warning if WP Editor publish was downgraded to Draft due to unresolved placeholders.
     */
    public static function render_blocked_publish_notice() {
        $uid = get_current_user_id();
        if ( $uid <= 0 ) {
            return;
        }
        $ph = (int) get_transient( 'uask_pub_blocked_' . $uid );
        if ( $ph <= 0 ) {
            return;
        }
        delete_transient( 'uask_pub_blocked_' . $uid );
        echo '<div class="notice notice-error is-dismissible"><p><strong>'
            . esc_html( sprintf( 'Publish reverted to Draft: %d unresolved [VERIFY] / [ADD YOUR OWN] placeholder(s) still remain.', $ph ) )
            . '</strong> ' . esc_html__( 'Replace every placeholder with verified details or firsthand proof before publishing.', 'universal-adsense-kit' )
            . '</p></div>';
    }

    /**
     * Attach box to Posts and Pages.
     */
    public static function register_metabox() {
        add_meta_box(
            'uask_quality_box',
            __( 'AdSense & SEO Quality Check', 'universal-adsense-kit' ),
            array( __CLASS__, 'render_metabox' ),
            array( 'post', 'page' ),
            'side',
            'high'
        );
        if ( class_exists( 'UASK_Contribution' ) ) {
            add_meta_box( 'uask_contribution_box', 'Original Contribution Checker', array( 'UASK_Contribution', 'render' ), 'post', 'normal', 'low' );
        }
    }

    /**
     * Render editor quality sidebar box.
     *
     * @param WP_Post $post Current post.
     */
    public static function render_metabox( $post ) {
        wp_nonce_field( 'uask_save_post_meta', 'uask_post_meta_nonce' );

        $desc      = (string) get_post_meta( $post->ID, '_uask_meta_desc', true );
        $focus_kw  = (string) get_post_meta( $post->ID, '_uask_focus_keyword', true );
        $is_job    = (string) get_post_meta( $post->ID, '_uask_is_job_posting', true );
        $job_org   = (string) get_post_meta( $post->ID, '_uask_job_org', true );
        $job_valid = (string) get_post_meta( $post->ID, '_uask_job_valid_through', true );
        $job_loc   = (string) get_post_meta( $post->ID, '_uask_job_location', true );

        $words     = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) );
        $headings  = preg_match_all( '/<h[23]\b/i', (string) $post->post_content );
        $home_host = preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '/' );
        $int_links = preg_match_all( '/<a\b[^>]+href=["\'](?:\/(?!\/)|https?:\/\/(?:www\.)?' . $home_host . ')/i', (string) $post->post_content );
        $all_links = preg_match_all( '/<a\b[^>]+href=["\']https?:\/\//i', (string) $post->post_content );
        $ext_links = max( 0, (int) $all_links - (int) $int_links );
        $has_faq   = (bool) preg_match( '/<h2[^>]*>[^<]*(?:FAQ|Frequently Asked)/i', (string) $post->post_content ) && (bool) preg_match( '/<h3\b/i', (string) $post->post_content );
        $ph_src    = $post->post_title . "\n" . $post->post_content . "\n" . $post->post_excerpt;
        $ed_ph     = self::count_placeholders( $ph_src );
        $depth_tip = $words > 2500
            ? 'Long article. Check for unnecessary padding.'
            : ( $words < 400 ? 'Very short (<400w): add useful specifics if needed for standalone depth.' : '' );
        $cliche_rx = '/\b(delve into|in today\'s fast-paced digital world|game-?changer|seamless experience|double-edged sword|unlock the power of)\b/i';
        preg_match_all( $cliche_rx, wp_strip_all_tags( (string) $post->post_content ), $cl_hits );
        $cl_count  = ! empty( $cl_hits[0] ) ? count( $cl_hits[0] ) : 0;
        $thumb_id  = get_post_thumbnail_id( $post->ID );
        $img_warn  = '';
        if ( $thumb_id ) {
            $file = get_attached_file( $thumb_id );
            if ( $file && file_exists( $file ) ) {
                $kb = round( filesize( $file ) / 1024 );
                if ( $kb > 150 ) {
                    $img_warn = "Featured image is {$kb} KB (compress under 150 KB for fast LCP!)";
                }
            }
            $alt = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
            if ( '' === trim( (string) $alt ) ) {
                $img_warn = trim( $img_warn . ' Missing featured image ALT text.' );
            }
        }
        ?>
        <div id="uask-quality-meter" style="font-size:12px;line-height:1.5;">
            <p><strong>Article details</strong></p>
            <?php if ( 'post' === $post->post_type && class_exists( 'UASK_Contribution' ) ) : ?>
                <a href="#uask_contribution_box">Review original contribution</a>
            <?php endif; ?>
          <ul style="margin:0 0 10px 16px;list-style:disc;">
            <li id="uask-qm-words">Words: <strong><?php echo esc_html( (string) $words ); ?></strong></li>
            <li id="uask-qm-headings">Subheadings (H2/H3): <strong><?php echo esc_html( (string) (int) $headings ); ?></strong> (as intent fits)</li>
            <li id="uask-qm-links">Links: <strong><?php echo esc_html( (string) (int) $int_links ); ?></strong> internal &middot; <strong><?php echo esc_html( (string) $ext_links ); ?></strong> external</li>
            <li>FAQPage Schema Ready: <strong><?php echo $has_faq ? 'Yes' : 'Optional (FAQ H2 + H3)'; ?></strong></li>
            <li id="uask-qm-thumb">Featured Image: <strong><?php echo $thumb_id ? 'Set' : 'Missing'; ?></strong></li>
            <li id="uask-qm-placeholders">Unresolved Placeholders: <strong style="color:<?php echo $ed_ph > 0 ? '#b91c1c' : '#15803d'; ?>"><?php echo $ed_ph > 0 ? esc_html( $ed_ph . ' remaining' ) : '0 (Ready)'; ?></strong></li>
          </ul>
          <?php if ( '' !== $depth_tip ) : ?>
            <p style="color:#475569;background:#f1f5f9;padding:5px 8px;border-radius:6px;margin:4px 0;"><em>Advisory:</em> <?php echo esc_html( $depth_tip ); ?></p>
          <?php endif; ?>
          <?php if ( $cl_count > 0 ) : ?>
            <p style="color:#92400e;background:#fffbeb;padding:5px 8px;border-radius:6px;margin:4px 0;"><em>Style Hint:</em> <?php echo esc_html( (string) $cl_count ); ?> common AI phrasing cliché(s) spotted — tighten into concrete facts.</p>
          <?php endif; ?>
          <?php if ( $ed_ph > 0 ) : ?>
            <p style="color:#991b1b;background:#fee2e2;border-left:3px solid #dc2626;padding:7px 8px;border-radius:6px;margin:6px 0;">
              <strong><?php echo esc_html( sprintf( '%d unresolved [VERIFY] / [ADD YOUR OWN] placeholder(s)!', $ed_ph ) ); ?></strong>
              Replace all placeholders with verified details or firsthand proof before publishing.
            </p>
          <?php endif; ?>
          <?php if ( '' !== $img_warn ) : ?>
            <p style="color:#b91c1c;background:#fef2f2;padding:6px 8px;border-radius:6px;"><?php echo esc_html( $img_warn ); ?></p>
          <?php endif; ?>

          <?php
          $cat_ids      = function_exists( 'wp_get_post_categories' ) ? wp_get_post_categories( $post->ID ) : array();
          $sib_args     = array(
              'post_type'              => array( 'post', 'page' ),
              'post_status'            => 'publish',
              'posts_per_page'         => 8,
              'post__not_in'           => array( $post->ID ),
              'no_found_rows'          => true,
              'update_post_meta_cache' => false,
              'update_post_term_cache' => false,
          );
          if ( ! empty( $cat_ids ) ) {
              $sib_args['category__in'] = array_map( 'intval', $cat_ids );
          }
          $link_targets = get_posts( $sib_args );
          if ( empty( $link_targets ) && ! empty( $cat_ids ) ) {
              unset( $sib_args['category__in'] );
              $link_targets = get_posts( $sib_args );
          }
          if ( ! empty( $link_targets ) ) :
              ?>
              <details style="margin:8px 0;background:#f8fafc;border:1px solid #e2e8f0;padding:6px 8px;border-radius:6px;">
                <summary style="cursor:pointer;font-weight:700;">Same-Category Sibling &amp; Internal Links (Click to Copy)</summary>
                <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px;">
                  <?php foreach ( $link_targets as $lt ) : ?>
                    <button type="button" class="button button-small uask-copy-int-link" data-url="<?php echo esc_url( get_permalink( $lt->ID ) ); ?>" style="text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                      &#128279; <?php echo esc_html( $lt->post_title ); ?>
                    </button>
                  <?php endforeach; ?>
                </div>
              </details>
          <?php endif; ?>

          <p style="margin:10px 0 4px;"><label for="uask_focus_keyword"><strong>Focus Keyword (Schema &amp; AIO):</strong></label></p>
          <input type="text" id="uask_focus_keyword" name="uask_focus_keyword" value="<?php echo esc_attr( $focus_kw ); ?>" placeholder="Primary target keyword" style="width:100%;">
          <p style="margin:8px 0 4px;"><label for="uask_meta_desc"><strong>SEO Meta Description (135-158 chars):</strong></label></p>
          <textarea id="uask_meta_desc" name="uask_meta_desc" rows="3" style="width:100%;" maxlength="165"><?php echo esc_textarea( $desc ); ?></textarea>
          <?php do_action( 'uask_metabox_quick_patterns', $post ); ?>

          <?php if ( 'post' === $post->post_type ) : ?>
            <hr style="margin:12px 0;">
            <p style="margin:0 0 6px;">
              <label><input type="checkbox" name="uask_is_job_posting" value="1" <?php checked( '1', $is_job ); ?>> <strong>Genuine Job Posting?</strong> (Outputs JobPosting Schema)</label>
            </p>
            <p style="margin:4px 0;"><input type="text" name="uask_job_org" value="<?php echo esc_attr( $job_org ); ?>" placeholder="Hiring Organization" style="width:100%;"></p>
            <p style="margin:4px 0;"><input type="text" name="uask_job_location" value="<?php echo esc_attr( $job_loc ); ?>" placeholder="City / Remote" style="width:100%;"></p>
            <p style="margin:4px 0;"><input type="date" name="uask_job_valid_through" value="<?php echo esc_attr( $job_valid ); ?>" title="Valid Through Date" style="width:100%;"></p>
          <?php endif; ?>

          <?php if ( 'publish' === $post->post_status ) : ?>
            <?php
            $gsc = 'https://search.google.com/search-console/inspect?resource_id='
                . rawurlencode( trailingslashit( home_url( '/' ) ) )
                . '&id=' . rawurlencode( get_permalink( $post->ID ) );
            ?>
            <p style="margin:10px 0 0;"><a class="button button-small" href="<?php echo esc_url( $gsc ); ?>" target="_blank" rel="noopener noreferrer">Inspect URL in Search Console</a></p>
          <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Save post meta safely.
     *
     * @param int $post_id Post ID.
     */
    public static function save_metabox( $post_id ) {
        if ( ! isset( $_POST['uask_post_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['uask_post_meta_nonce'] ) ), 'uask_save_post_meta' ) ) {
            return;
        }
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        if ( isset( $_POST['uask_meta_desc'] ) && is_string( $_POST['uask_meta_desc'] ) ) {
            update_post_meta( $post_id, '_uask_meta_desc', sanitize_textarea_field( wp_unslash( $_POST['uask_meta_desc'] ?? '' ) ) );
        }
        if ( isset( $_POST['uask_focus_keyword'] ) && is_string( $_POST['uask_focus_keyword'] ) ) {
            update_post_meta( $post_id, '_uask_focus_keyword', sanitize_text_field( wp_unslash( $_POST['uask_focus_keyword'] ?? '' ) ) );
        }
        if ( isset( $_POST['uask_job_org'] ) && is_string( $_POST['uask_job_org'] ) ) {
            update_post_meta( $post_id, '_uask_is_job_posting', ! empty( $_POST['uask_is_job_posting'] ) ? '1' : '0' );
            update_post_meta( $post_id, '_uask_job_org', sanitize_text_field( wp_unslash( $_POST['uask_job_org'] ?? '' ) ) );
        }
        if ( isset( $_POST['uask_job_location'] ) && is_string( $_POST['uask_job_location'] ) ) {
            update_post_meta( $post_id, '_uask_job_location', sanitize_text_field( wp_unslash( $_POST['uask_job_location'] ?? '' ) ) );
        }
        if ( isset( $_POST['uask_job_valid_through'] ) && is_string( $_POST['uask_job_valid_through'] ) ) {
            update_post_meta( $post_id, '_uask_job_valid_through', sanitize_text_field( wp_unslash( $_POST['uask_job_valid_through'] ?? '' ) ) );
        }
    }
}
