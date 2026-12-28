<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Phase 8 (v2.9.0): Evidence records, safe media validation, optional reversible
 * domain watermarking (never destroys originals), and accessible zero-JS charts.
 *
 * Stage 2 isolated (zero MU runtime footprint; charts survive Stage 3 as plain HTML/CSS).
 */
class UASK_Media_Tools {

    const WM_OPT               = 'uask_watermark_settings';
    const ALLOWED_PROVIDERS    = array( 'owner', 'public-domain', 'cc-by', 'pexels-free', 'unsplash', 'editorial-licensed', 'restricted' );
    const RESTRICTED_PROVIDERS = array( 'unsplash', 'restricted', 'editorial-licensed' );

    /**
     * Register P8 Media Library submenu, Post Editor metabox & AJAX handlers.
     * Stage 2 isolated: zero MU runtime footprint, zero paid API dependency.
     */
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_submenu' ), 30 );
        add_action( 'add_meta_boxes', array( __CLASS__, 'register_metabox' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_media_assets' ) );
        add_action( 'delete_attachment', array( __CLASS__, 'cleanup_unreferenced_on_delete' ) );
        add_action( 'wp_ajax_uask_media_get_meta', array( __CLASS__, 'ajax_get_meta' ) );
        add_action( 'wp_ajax_uask_media_watermark', array( __CLASS__, 'ajax_watermark' ) );
        add_action( 'wp_ajax_uask_media_save_meta', array( __CLASS__, 'ajax_save_meta' ) );
        add_action( 'wp_ajax_uask_media_build_chart', array( __CLASS__, 'ajax_build_chart' ) );
        add_action( 'wp_ajax_uask_media_suggest', array( __CLASS__, 'ajax_suggest' ) );
    }

    public static function register_submenu() {
        add_submenu_page(
            'upload.php',
            __( 'Media Tools, Watermark & Charts', 'universal-adsense-kit' ),
            __( 'Media Tools & Watermark', 'universal-adsense-kit' ),
            'upload_files',
            'uask-media-tools',
            array( __CLASS__, 'render_media_page' )
        );
    }

    public static function register_metabox() {
        add_meta_box(
            'uask_media_tools_box',
            __( 'Media Suggestions, Attribution & Accessible Charts', 'universal-adsense-kit' ),
            array( __CLASS__, 'render_editor_metabox' ),
            'post',
            'normal',
            'low'
        );
    }

    public static function enqueue_media_assets( $hook ) {
        $is_page   = ( false !== strpos( (string) $hook, 'uask-media-tools' ) );
        $is_editor = in_array( (string) $hook, array( 'post.php', 'post-new.php' ), true );
        if ( ( $is_page || $is_editor ) && function_exists( 'wp_enqueue_media' ) ) {
            wp_enqueue_media();
        }
    }

    /** Compare two filesystem paths reliably across Windows slashes, casing & symlinks. */
    private static function same_path( $a, $b ) {
        $a = (string) $a;
        $b = (string) $b;
        if ( '' === $a || '' === $b ) {
            return false;
        }
        $na = wp_normalize_path( (string) ( realpath( $a ) ?: $a ) );
        $nb = wp_normalize_path( (string) ( realpath( $b ) ?: $b ) );
        return ( '\\' === DIRECTORY_SEPARATOR ) ? ( 0 === strcasecmp( $na, $nb ) ) : ( $na === $nb );
    }

    /** Convert an uploads-directory path cleanly to its public URL (handles Windows slashes/casing & realpath). */
    private static function path_to_upload_url( $abs_path ) {
        $up       = wp_get_upload_dir();
        $base_raw = (string) ( $up['basedir'] ?? '' );
        $dir      = untrailingslashit( wp_normalize_path( (string) ( realpath( $base_raw ) ?: $base_raw ) ) );
        $url      = rtrim( (string) ( $up['baseurl'] ?? '' ), '/' );
        $p_raw    = (string) $abs_path;
        $p        = wp_normalize_path( (string) ( realpath( $p_raw ) ?: $p_raw ) );
        $match    = ( '\\' === DIRECTORY_SEPARATOR ) ? ( 0 === stripos( $p, $dir . '/' ) ) : ( 0 === strpos( $p, $dir . '/' ) );
        if ( '' !== $dir && $match ) {
            return $url . substr( $p, strlen( $dir ) );
        }
        return '';
    }

    /** Verify a derivative path sits inside wp_upload_dir and carries the -wm-<hex8> suffix. */
    private static function is_safe_derivative_path( $path ) {
        $up       = wp_get_upload_dir();
        $base_raw = (string) ( $up['basedir'] ?? '' );
        $dir      = untrailingslashit( wp_normalize_path( (string) ( realpath( $base_raw ) ?: $base_raw ) ) );
        $p_raw    = (string) $path;
        $p        = wp_normalize_path( (string) ( realpath( $p_raw ) ?: $p_raw ) );
        $match    = ( '\\' === DIRECTORY_SEPARATOR ) ? ( 0 === stripos( $p, $dir . '/' ) ) : ( 0 === strpos( $p, $dir . '/' ) );
        if ( '' === $dir || ! $match ) {
            return false;
        }
        return (bool) preg_match( '/-wm-[a-f0-9]{8}\.(?:jpe?g|png|webp)$/i', $p );
    }

    /**
     * Find any published post, draft, pending, scheduled, private page, or reusable block referencing a derivative filename.
     *
     * @param string $abs_path Absolute derivative path.
     * @return array List of ['id' => int, 'title' => string, 'status' => string, 'type' => string].
     */
    public static function find_derivative_references( $abs_path ) {
        global $wpdb;
        $base = basename( (string) $abs_path );
        if ( '' === $base || ! preg_match( '/-wm-[a-f0-9]{8}\.(?:jpe?g|png|webp)$/i', $base ) || ! isset( $wpdb ) ) {
            return array();
        }
        $like = '%' . $wpdb->esc_like( $base ) . '%';
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID, post_title, post_status, post_type FROM {$wpdb->posts}
                 WHERE post_status IN ('publish','draft','pending','future','private')
                 AND post_type IN ('post','page','wp_block','wp_template','wp_template_part')
                 AND (post_content LIKE %s OR post_excerpt LIKE %s)
                 ORDER BY ID ASC LIMIT 50",
                $like,
                $like
            )
        );
        $refs = array();
        foreach ( (array) $rows as $r ) {
            $refs[] = array(
                'id'     => (int) $r->ID,
                'title'  => '' !== trim( (string) $r->post_title ) ? (string) $r->post_title : ( '#' . (int) $r->ID ),
                'status' => (string) $r->post_status,
                'type'   => (string) $r->post_type,
            );
        }
        return $refs;
    }

    /** Safely remove an attachment's unreferenced watermark derivative/preview files on attachment delete. */
    public static function cleanup_unreferenced_on_delete( $att_id ) {
        $att_id = (int) $att_id;
        foreach ( array( '_uask_wm_derivative', '_uask_wm_preview' ) as $mk ) {
            $p = (string) get_post_meta( $att_id, $mk, true );
            if ( '' !== $p && self::is_safe_derivative_path( $p ) && is_file( $p ) && empty( self::find_derivative_references( $p ) ) ) {
                @unlink( $p );
            }
        }
    }

    /** Verify attachment ID points to an actual image attachment editable by the current operator. */
    private static function require_editable_image( $att_id ) {
        if ( $att_id <= 0 || 'attachment' !== get_post_type( $att_id ) || ! wp_attachment_is_image( $att_id ) ) {
            return new WP_Error( 'uask_not_image', 'Select a valid image attachment ID (non-image and non-attachment IDs are rejected).' );
        }
        if ( ! current_user_can( 'edit_post', $att_id ) ) {
            return new WP_Error( 'uask_forbidden', 'You do not have permission to edit this image attachment.' );
        }
        return true;
    }

    /** AJAX: Load saved metadata cleanly whenever the operator switches attachments. */
    public static function ajax_get_meta() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $att_id = absint( $_POST['attachment_id'] ?? 0 );
        $req_id = sanitize_text_field( (string) wp_unslash( $_POST['request_id'] ?? '' ) );
        $ok     = self::require_editable_image( $att_id );
        if ( is_wp_error( $ok ) ) {
            wp_send_json_error( array( 'message' => $ok->get_error_message(), 'request_id' => $req_id ), 400 );
        }
        $saved_prov = (string) get_post_meta( $att_id, '_uask_media_provider', true );
        if ( ! in_array( $saved_prov, self::ALLOWED_PROVIDERS, true ) ) {
            $saved_prov = 'owner';
        }
        $src_rec = get_post_meta( $att_id, '_uask_source_record', true );
        if ( ! is_array( $src_rec ) ) {
            $src_rec = array();
        }
        $deriv = (string) get_post_meta( $att_id, '_uask_wm_derivative', true );
        $deriv_url = ( '' !== $deriv && is_file( $deriv ) ) ? self::path_to_upload_url( $deriv ) : '';
        $refs = ( '' !== $deriv && is_file( $deriv ) ) ? self::find_derivative_references( $deriv ) : array();
        $post = get_post( $att_id );
        wp_send_json_success( array(
            'request_id'     => $req_id,
            'attachment_id'  => $att_id,
            'filename'       => basename( (string) get_attached_file( $att_id ) ),
            'alt_text'       => (string) get_post_meta( $att_id, '_wp_attachment_image_alt', true ),
            'caption'        => $post ? (string) $post->post_excerpt : '',
            'provider'       => $saved_prov,
            'provider_locked'=> in_array( $saved_prov, self::RESTRICTED_PROVIDERS, true ),
            'source_record'  => $src_rec,
            'original_url'   => (string) wp_get_attachment_url( $att_id ),
            'derivative_url' => $deriv_url,
            'has_applied_wm' => '' !== $deriv_url,
            'references'     => $refs,
        ) );
    }

    /** AJAX: Reversible watermark preview / apply / regenerate / undo (pristine original NEVER modified; live URLs protected). */
    public static function ajax_watermark() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $att_id = absint( $_POST['attachment_id'] ?? 0 );
        $op     = sanitize_key( (string) wp_unslash( $_POST['op'] ?? 'preview' ) );
        $req_id = sanitize_text_field( (string) wp_unslash( $_POST['request_id'] ?? '' ) );
        $chk    = self::require_editable_image( $att_id );
        if ( is_wp_error( $chk ) ) {
            wp_send_json_error( array( 'message' => $chk->get_error_message(), 'request_id' => $req_id ), 400 );
        }
        $src = get_attached_file( $att_id );
        if ( ! $src || ! is_file( $src ) ) {
            wp_send_json_error( array( 'message' => 'Attachment source file not found on disk.', 'request_id' => $req_id ), 404 );
        }
        $has_lease = class_exists( 'UASK_AdSense_SEO' ) && method_exists( 'UASK_AdSense_SEO', 'claim_lease' );
        $lease_key = 'uask_wm_lease_' . $att_id;
        $lease     = $has_lease ? UASK_AdSense_SEO::claim_lease( $lease_key, 30 ) : true;
        if ( ! $lease ) {
            wp_send_json_error( array( 'message' => 'Another watermark action is already running on this image. Please wait and retry.', 'request_id' => $req_id ), 409 );
        }
        // wp_send_json_* calls exit()/wp_die(), which skips finally{}; shutdown hook guarantees lease release!
        if ( $has_lease && false !== $lease ) {
            register_shutdown_function( array( 'UASK_AdSense_SEO', 'release_lease' ), $lease_key, $lease );
        }
        try {
            $old_deriv = (string) get_post_meta( $att_id, '_uask_wm_derivative', true );
            $old_prev  = (string) get_post_meta( $att_id, '_uask_wm_preview', true );

            if ( 'undo' === $op ) {
                if ( '' !== $old_deriv && is_file( $old_deriv ) ) {
                    $refs = self::find_derivative_references( $old_deriv );
                    if ( ! empty( $refs ) ) {
                        $names = array_map( static function ( $r ) { return '#' . $r['id'] . ' ' . $r['title'] . ' (' . $r['status'] . ')'; }, array_slice( $refs, 0, 5 ) );
                        wp_send_json_error( array(
                            'message'    => 'Cannot delete watermark derivative because it is still referenced in: ' . implode( ', ', $names ) . '. Replace it with the original URL first.',
                            'code'       => 'uask_wm_in_use',
                            'references' => $refs,
                            'request_id' => $req_id,
                        ), 409 );
                    }
                    if ( self::is_safe_derivative_path( $old_deriv ) ) {
                        @unlink( $old_deriv );
                    }
                }
                if ( '' !== $old_prev && ! self::same_path( $old_prev, $old_deriv ) && self::is_safe_derivative_path( $old_prev ) && is_file( $old_prev ) && empty( self::find_derivative_references( $old_prev ) ) ) {
                    @unlink( $old_prev );
                }
                delete_post_meta( $att_id, '_uask_wm_derivative' );
                delete_post_meta( $att_id, '_uask_wm_preview' );
                delete_post_meta( $att_id, '_uask_wm_params' );
                wp_send_json_success( array(
                    'op'             => 'undo',
                    'request_id'     => $req_id,
                    'is_preview'     => false,
                    'insertable'     => true,
                    'has_applied_wm' => false,
                    'original_url'   => (string) wp_get_attachment_url( $att_id ),
                    'derivative_url' => '',
                    'message'        => 'Watermark derivative removed. Pristine original image is untouched.',
                ) );
            }

            if ( ! in_array( $op, array( 'preview', 'apply', 'regenerate' ), true ) ) {
                wp_send_json_error( array( 'message' => 'Invalid watermark action.', 'request_id' => $req_id ), 400 );
            }

            // Enforce saved provider restriction server-side — submitted value CANNOT downgrade/override restriction!
            $saved_provider = (string) get_post_meta( $att_id, '_uask_media_provider', true );
            $sub_provider   = sanitize_key( (string) wp_unslash( $_POST['source_provider'] ?? '' ) );
            if ( in_array( $saved_provider, self::RESTRICTED_PROVIDERS, true ) ) {
                $provider = $saved_provider;
            } elseif ( '' !== $sub_provider ) {
                if ( ! in_array( $sub_provider, self::ALLOWED_PROVIDERS, true ) ) {
                    wp_send_json_error( array( 'message' => 'Unsupported provider/license value.', 'request_id' => $req_id ), 400 );
                }
                $provider = $sub_provider;
            } else {
                $provider = in_array( $saved_provider, self::ALLOWED_PROVIDERS, true ) ? $saved_provider : 'owner';
            }

            $eligible = ! empty( $_POST['eligible'] ) ? 1 : 0;
            $corner   = sanitize_key( (string) wp_unslash( $_POST['corner'] ?? 'bottom-right' ) );
            $opacity  = max( 15, min( 90, (int) ( $_POST['opacity'] ?? 62 ) ) );
            $pad      = max( 6, min( 60, (int) ( $_POST['padding_px'] ?? 14 ) ) );
            $inc_www  = ! empty( $_POST['include_www'] ) ? 1 : 0;
            $dom_raw  = sanitize_text_field( (string) wp_unslash( $_POST['domain'] ?? home_url( '/' ) ) );

            $orig_hash = (string) @hash_file( 'sha256', $src );
            $res       = self::apply_domain_watermark( $src, $dom_raw, array(
                'corner'          => $corner,
                'opacity'         => $opacity,
                'padding_px'      => $pad,
                'include_www'     => $inc_www,
                'eligible'        => $eligible,
                'source_provider' => $provider,
            ) );
            if ( is_wp_error( $res ) ) {
                wp_send_json_error( array( 'message' => $res->get_error_message(), 'code' => $res->get_error_code(), 'request_id' => $req_id ), 400 );
            }
            $deriv_norm = wp_normalize_path( (string) ( realpath( $res['derivative'] ) ?: $res['derivative'] ) );
            $deriv_url  = self::path_to_upload_url( $deriv_norm );

            if ( 'preview' === $op ) {
                if ( '' !== $old_prev && ! self::same_path( $old_prev, $old_deriv ) && ! self::same_path( $old_prev, $deriv_norm ) && self::is_safe_derivative_path( $old_prev ) && is_file( $old_prev ) && empty( self::find_derivative_references( $old_prev ) ) ) {
                    @unlink( $old_prev );
                }
                if ( ! self::same_path( $deriv_norm, $old_deriv ) ) {
                    update_post_meta( $att_id, '_uask_wm_preview', wp_slash( $deriv_norm ) );
                }
                wp_send_json_success( array(
                    'op'             => 'preview',
                    'request_id'     => $req_id,
                    'is_preview'     => true,
                    'insertable'     => false,
                    'has_applied_wm' => '' !== $old_deriv && is_file( $old_deriv ),
                    'original_url'   => (string) wp_get_attachment_url( $att_id ),
                    'derivative_url' => $deriv_url,
                    'domain'         => $res['domain'],
                    'params'         => $res['params'],
                    'original_hash'  => $orig_hash,
                    'message'        => 'Preview only — cannot insert temporary preview into articles. Click Apply Watermark to save.',
                ) );
            }

            $retained_refs = array();
            if ( 'regenerate' === $op && '' !== $old_deriv && ! self::same_path( $old_deriv, $deriv_norm ) && self::is_safe_derivative_path( $old_deriv ) && is_file( $old_deriv ) ) {
                $retained_refs = self::find_derivative_references( $old_deriv );
                if ( empty( $retained_refs ) ) {
                    @unlink( $old_deriv );
                }
            }
            if ( '' !== $old_prev && ! self::same_path( $old_prev, $old_deriv ) && ! self::same_path( $old_prev, $deriv_norm ) && self::is_safe_derivative_path( $old_prev ) && is_file( $old_prev ) && empty( self::find_derivative_references( $old_prev ) ) ) {
                @unlink( $old_prev );
            }
            delete_post_meta( $att_id, '_uask_wm_preview' );
            update_post_meta( $att_id, '_uask_wm_derivative', wp_slash( $deriv_norm ) );
            update_post_meta( $att_id, '_uask_wm_params', $res['params'] + array( 'domain' => $res['domain'], 'source_provider' => $provider ) );
            update_post_meta( $att_id, '_uask_wm_original_hash', $orig_hash );
            update_post_meta( $att_id, '_uask_media_provider', $provider );

            $msg = 'Watermark derivative saved. Pristine original remains byte-identical.';
            if ( ! empty( $retained_refs ) ) {
                $msg .= ' Previous derivative kept on disk because ' . count( $retained_refs ) . ' post/page(s) still link to it.';
            }
            wp_send_json_success( array(
                'op'             => $op,
                'request_id'     => $req_id,
                'is_preview'     => false,
                'insertable'     => true,
                'has_applied_wm' => true,
                'original_url'   => (string) wp_get_attachment_url( $att_id ),
                'derivative_url' => $deriv_url,
                'domain'         => $res['domain'],
                'params'         => $res['params'],
                'original_hash'  => $orig_hash,
                'retained_refs'  => $retained_refs,
                'message'        => $msg,
            ) );
        } finally {
            if ( $has_lease && false !== $lease ) {
                UASK_AdSense_SEO::release_lease( $lease_key, $lease );
            }
        }
    }

    /**
     * Validate and atomically save attachment ALT, caption, provider license & source attribution.
     * Performs ALL validation BEFORE ANY write; rolls back previous state on partial write error.
     *
     * @param int   $att_id Attachment ID.
     * @param array $in     Input fields: alt_text, caption, source_provider, source_url, source_publisher, source_author, source_claim, clear_source.
     * @return array|WP_Error
     */
    public static function save_attachment_metadata_atomic( $att_id, $in ) {
        $att_id = (int) $att_id;
        $chk    = self::require_editable_image( $att_id );
        if ( is_wp_error( $chk ) ) {
            return $chk;
        }
        $in       = is_array( $in ) ? $in : array();
        $alt      = sanitize_text_field( (string) ( $in['alt_text'] ?? '' ) );
        $caption  = sanitize_textarea_field( (string) ( $in['caption'] ?? '' ) );
        $sub_prov = sanitize_key( (string) ( $in['source_provider'] ?? '' ) );
        if ( '' === $sub_prov || ! in_array( $sub_prov, self::ALLOWED_PROVIDERS, true ) ) {
            return new WP_Error( 'uask_invalid_provider', 'Unsupported provider/license value.' );
        }
        // Server-side restriction guard: once marked restricted/unsplash/editorial-licensed, keep restricted unless explicitly overridden by manage_options.
        $saved_prov = (string) get_post_meta( $att_id, '_uask_media_provider', true );
        if ( in_array( $saved_prov, self::RESTRICTED_PROVIDERS, true ) && ! in_array( $sub_prov, self::RESTRICTED_PROVIDERS, true ) && ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'uask_provider_locked', 'Restricted provider license cannot be changed to a watermarkable license by non-administrators.' );
        }

        // Validate source URL / attribution BEFORE ANY write!
        $src_url      = trim( (string) ( $in['source_url'] ?? '' ) );
        $clear_source = ! empty( $in['clear_source'] );
        $existing_src = get_post_meta( $att_id, '_uask_source_record', true );
        $source_rec   = is_array( $existing_src ) ? $existing_src : null;
        if ( '' !== $src_url ) {
            $source_rec = self::sanitize_source_record( array(
                'url'       => $src_url,
                'publisher' => $in['source_publisher'] ?? '',
                'author'    => $in['source_author'] ?? '',
                'claim'     => $in['source_claim'] ?? '',
            ) );
            if ( is_wp_error( $source_rec ) ) {
                return $source_rec;
            }
        } elseif ( $clear_source ) {
            $source_rec = null;
        }

        // Snapshot prior values so partial write failures roll back cleanly.
        $post_obj = get_post( $att_id );
        $prev     = array(
            'alt'     => get_post_meta( $att_id, '_wp_attachment_image_alt', true ),
            'prov'    => get_post_meta( $att_id, '_uask_media_provider', true ),
            'src'     => $existing_src,
            'caption' => $post_obj ? (string) $post_obj->post_excerpt : '',
        );

        $up_res = wp_update_post( wp_slash( array( 'ID' => $att_id, 'post_excerpt' => $caption ) ), true );
        if ( is_wp_error( $up_res ) || ! $up_res ) {
            return is_wp_error( $up_res ) ? $up_res : new WP_Error( 'uask_caption_write', 'Could not update attachment caption.' );
        }
        $alt_ok  = update_post_meta( $att_id, '_wp_attachment_image_alt', wp_slash( $alt ) );
        $prov_ok = update_post_meta( $att_id, '_uask_media_provider', wp_slash( $sub_prov ) );
        $src_ok  = true;
        if ( null !== $source_rec ) {
            $src_ok = false !== update_post_meta( $att_id, '_uask_source_record', wp_slash( $source_rec ) ) || get_post_meta( $att_id, '_uask_source_record', true ) === $source_rec;
        }
        if ( ( false === $alt_ok && get_post_meta( $att_id, '_wp_attachment_image_alt', true ) !== $alt ) ||
             ( false === $prov_ok && get_post_meta( $att_id, '_uask_media_provider', true ) !== $sub_prov ) ||
             ! $src_ok ) {
            wp_update_post( wp_slash( array( 'ID' => $att_id, 'post_excerpt' => $prev['caption'] ) ) );
            update_post_meta( $att_id, '_wp_attachment_image_alt', wp_slash( $prev['alt'] ) );
            update_post_meta( $att_id, '_uask_media_provider', wp_slash( $prev['prov'] ) );
            if ( is_array( $prev['src'] ) ) {
                update_post_meta( $att_id, '_uask_source_record', wp_slash( $prev['src'] ) );
            }
            return new WP_Error( 'uask_meta_write', 'Metadata save failed and previous values were restored.' );
        }
        if ( null === $source_rec && $clear_source ) {
            delete_post_meta( $att_id, '_uask_source_record' );
        }

        $deriv = (string) get_post_meta( $att_id, '_uask_wm_derivative', true );
        return array(
            'attachment_id'  => $att_id,
            'alt_text'       => $alt,
            'caption'        => $caption,
            'provider'       => $sub_prov,
            'source_record'  => $source_rec,
            'original_url'   => (string) wp_get_attachment_url( $att_id ),
            'derivative_url' => ( '' !== $deriv && is_file( $deriv ) ) ? self::path_to_upload_url( $deriv ) : '',
            'has_applied_wm' => '' !== $deriv && is_file( $deriv ),
            'insertable'     => true,
            'message'        => 'ALT, caption, provider rights, and attribution saved.',
        );
    }

    /** AJAX: Save localized ALT text, caption, provider licensing tag & validated source attribution. */
    public static function ajax_save_meta() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $att_id = absint( $_POST['attachment_id'] ?? 0 );
        $req_id = sanitize_text_field( (string) wp_unslash( $_POST['request_id'] ?? '' ) );
        $res    = self::save_attachment_metadata_atomic( $att_id, array(
            'alt_text'         => wp_unslash( $_POST['alt_text'] ?? '' ),
            'caption'          => wp_unslash( $_POST['caption'] ?? '' ),
            'source_provider'  => wp_unslash( $_POST['source_provider'] ?? '' ),
            'source_url'       => wp_unslash( $_POST['source_url'] ?? '' ),
            'source_publisher' => wp_unslash( $_POST['source_publisher'] ?? '' ),
            'source_author'    => wp_unslash( $_POST['source_author'] ?? '' ),
            'source_claim'     => wp_unslash( $_POST['source_claim'] ?? '' ),
            'clear_source'     => ! empty( $_POST['clear_source'] ),
        ) );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message(), 'code' => $res->get_error_code(), 'request_id' => $req_id ), 400 );
        }
        $res['request_id'] = $req_id;
        wp_send_json_success( $res );
    }

    /**
     * Parse chart input lines safely, preserving thousands separators (e.g. "Big, 1,400"),
     * localized digits (Arabic/Persian), tab/pipe/colon/comma separators, and flagging malformed lines.
     *
     * @param string $rows_raw Raw textarea lines.
     * @return array|WP_Error List of ['label' => string, 'value' => string]
     */
    public static function parse_chart_rows_text( $rows_raw ) {
        $rows = array();
        $line_no = 0;
        foreach ( preg_split( '/\r?\n/', (string) $rows_raw ) as $line ) {
            ++$line_no;
            $t = trim( (string) $line );
            if ( '' === $t ) {
                continue;
            }
            if ( false !== strpos( $t, "\t" ) ) {
                $parts = explode( "\t", $t, 2 );
                $label = trim( $parts[0] );
                $val   = trim( $parts[1] );
            } elseif ( false !== strpos( $t, '|' ) ) {
                $parts = explode( '|', $t, 2 );
                $label = trim( $parts[0] );
                $val   = trim( $parts[1] );
            } elseif ( preg_match( '/^(.+?)\s*,\s*([−+\-]?[\d٠-٩۰-۹][,\.\s٬٫\d٠-٩۰-۹]*)$/u', $t, $m ) ) {
                $label = trim( $m[1], " \t\"'" );
                $val   = trim( $m[2] );
            } elseif ( false !== strpos( $t, ',' ) ) {
                $parts = explode( ',', $t, 2 );
                $label = trim( $parts[0], " \t\"'" );
                $val   = trim( $parts[1] );
            } else {
                return new WP_Error( 'uask_chart_row_format', "Row {$line_no} (\"{$t}\") must use 'Label, value' format." );
            }
            if ( '' === $label ) {
                return new WP_Error( 'uask_chart_row_label', "Row {$line_no} is missing a label." );
            }
            $rows[] = array( 'label' => $label, 'value' => $val );
        }
        return $rows;
    }

    /** AJAX: Build accessible zero-JS HTML/CSS chart with fallback data table. */
    public static function ajax_build_chart() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $parsed = self::parse_chart_rows_text( (string) wp_unslash( $_POST['rows_text'] ?? '' ) );
        if ( is_wp_error( $parsed ) ) {
            wp_send_json_error( array( 'message' => $parsed->get_error_message(), 'code' => $parsed->get_error_code() ), 400 );
        }
        $chart = self::build_chart_html( array(
            'title'             => wp_unslash( $_POST['title'] ?? '' ),
            'unit'              => wp_unslash( $_POST['unit'] ?? '' ),
            'source'            => wp_unslash( $_POST['source'] ?? '' ),
            'owner_calculation' => ! empty( $_POST['owner_calculation'] ),
            'date'              => wp_unslash( $_POST['date'] ?? '' ),
            'region'            => wp_unslash( $_POST['region'] ?? '' ),
            'takeaway'          => wp_unslash( $_POST['takeaway'] ?? '' ),
            'rows'              => $parsed,
            'require_source'    => true,
        ) );
        if ( is_wp_error( $chart ) ) {
            wp_send_json_error( array( 'message' => $chart->get_error_message(), 'code' => $chart->get_error_code() ), 400 );
        }
        wp_send_json_success( $chart );
    }

    /** AJAX: Suggest contextual media placement per article heading. */
    public static function ajax_suggest() {
        check_ajax_referer( 'uask_media_tools', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ), 403 );
        }
        $html     = (string) wp_unslash( $_POST['content'] ?? '' );
        $has_ev   = ! empty( $_POST['has_owner_evidence'] );
        $headings = array();
        if ( preg_match_all( '/<h[23]\b[^>]*>(.*?)<\/h[23]>/is', $html, $m ) ) {
            foreach ( array_slice( $m[1], 0, 20 ) as $h ) {
                $clean = trim( wp_strip_all_tags( $h ) );
                if ( '' !== $clean ) {
                    $headings[] = array(
                        'heading'    => $clean,
                        'suggestion' => self::suggest_section_media( $clean, $has_ev ),
                    );
                }
            }
        }
        wp_send_json_success( array( 'items' => $headings ) );
    }

    /** Shared mobile/RTL-safe operator widget used by Media submenu and Post Editor metabox. */
    private static function render_workflow_ui( $context = 'media' ) {
        $nonce   = wp_create_nonce( 'uask_media_tools' );
        $domain  = self::normalize_watermark_domain( home_url( '/' ), false );
        $is_ed   = ( 'editor' === $context );
        ?>
        <div class="uask-media-tools-ui" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-context="<?php echo esc_attr( $context ); ?>" style="display:grid;gap:14px;overflow-wrap:anywhere;">
          <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#f8fafc;">
            <h3 style="margin:0 0 6px;">1. Media Library, Licensing, Localized ALT &amp; Reversible Watermark</h3>
            <p class="description" style="margin:0 0 8px;">Zero-cost local workflow (no remote scraping or paid stock API). Original uploads are <strong>never modified or deleted</strong> — watermarks create separate reversible derivatives. Restricted/attribution-only providers (<code>unsplash</code>, <code>editorial-licensed</code>, <code>restricted</code>) are blocked from watermarking.</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
              <button type="button" class="button uask-mt-pick">Choose Image from Media Library</button>
              <input type="number" class="uask-mt-att-id" min="1" placeholder="Attachment ID" style="width:120px;">
              <span class="uask-mt-chosen-label" style="font-size:12px;color:#475569;"></span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;">
              <label>Localized ALT Text<br><input type="text" class="widefat uask-mt-alt" placeholder="Describe the image honestly (leave blank if decorative)"></label>
              <label>Caption / Attribution<br><input type="text" class="widefat uask-mt-cap" placeholder="e.g. Own test setup or illustrative photo"></label>
              <label>Provider / License<br>
                <select class="widefat uask-mt-provider">
                  <?php foreach ( self::ALLOWED_PROVIDERS as $pv ) : ?>
                    <option value="<?php echo esc_attr( $pv ); ?>"><?php echo esc_html( $pv ); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Source URL (optional, public http/https)<br><input type="url" class="widefat uask-mt-src-url" placeholder="https://example.org/source"></label>
              <label>Publisher / Credit<br><input type="text" class="widefat uask-mt-src-pub" placeholder="Source publisher"></label>
              <label>Author / Photographer<br><input type="text" class="widefat uask-mt-src-author" placeholder="Creator name"></label>
            </div>
            <p style="margin:8px 0 4px;">
              <button type="button" class="button uask-mt-save-meta">Save ALT, Caption &amp; Rights</button>
            </p>
            <hr style="margin:10px 0;">
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
              <label>Domain <input type="text" class="uask-mt-domain" value="<?php echo esc_attr( $domain ); ?>" style="width:160px;"></label>
              <label>Corner <select class="uask-mt-corner"><option value="bottom-right">bottom-right</option><option value="bottom-left">bottom-left</option><option value="top-right">top-right</option><option value="top-left">top-left</option></select></label>
              <label>Opacity <input type="number" class="uask-mt-opacity" value="62" min="15" max="90" style="width:64px;"></label>
              <label>Padding <input type="number" class="uask-mt-pad" value="14" min="6" max="60" style="width:64px;"></label>
              <label><input type="checkbox" class="uask-mt-www"> Keep www.</label>
              <label><input type="checkbox" class="uask-mt-eligible" checked> Rights allow watermarking</label>
            </div>
            <p style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="button uask-mt-wm" data-op="preview">Preview Watermark</button>
              <button type="button" class="button button-primary uask-mt-wm" data-op="apply">Apply Watermark</button>
              <button type="button" class="button uask-mt-wm" data-op="regenerate">Regenerate</button>
              <button type="button" class="button uask-mt-wm" data-op="undo">Undo Watermark</button>
              <?php if ( $is_ed ) : ?>
                <button type="button" class="button uask-mt-insert-img" disabled>Insert Approved Image into Editor</button>
              <?php endif; ?>
            </p>
            <div class="uask-mt-wm-status" role="status" style="margin-top:6px;font-size:12.5px;"></div>
            <div class="uask-mt-preview" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px;"></div>
          </div>

          <?php if ( $is_ed ) : ?>
          <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#f8fafc;">
            <h3 style="margin:0 0 6px;">2. Contextual Heading Image Suggestions</h3>
            <p style="margin:0 0 6px;">
              <label style="margin-right:10px;"><input type="checkbox" class="uask-mt-has-ev"> Owner firsthand photos available</label>
              <button type="button" class="button uask-mt-suggest">Analyze Article Headings</button>
            </p>
            <ul class="uask-mt-suggestions" style="margin:6px 0 0 18px;list-style:disc;font-size:12.5px;"></ul>
          </div>
          <?php endif; ?>

          <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#f8fafc;">
            <h3 style="margin:0 0 6px;"><?php echo $is_ed ? '3.' : '2.'; ?> Accessible Zero-JS Chart Builder (Survives Stage 3 Cleanup)</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;margin-bottom:8px;">
              <label>Chart Title<br><input type="text" class="widefat uask-ch-title" placeholder="e.g. Raised Bed Soil Mix"></label>
              <label>Unit<br><input type="text" class="widefat uask-ch-unit" placeholder="e.g. litres"></label>
              <label>Source<br><input type="text" class="widefat uask-ch-source" placeholder="e.g. Verified measurement"></label>
              <label>Date<br><input type="text" class="widefat uask-ch-date" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>"></label>
              <label>Region<br><input type="text" class="widefat uask-ch-region" placeholder="Optional region"></label>
              <label>Takeaway<br><input type="text" class="widefat uask-ch-takeaway" placeholder="One-line finding"></label>
            </div>
            <label>Rows (one <code>Label, value</code> per line — preserves decimals like <code>0.004</code>, thousands like <code>1,400</code>, and localized digits)<br>
              <textarea class="large-text uask-ch-rows" rows="3" placeholder="Compost, 60&#10;Loam Soil, 1,400"></textarea>
            </label>
            <p style="margin:6px 0 0;"><label><input type="checkbox" class="uask-ch-owner-calc"> Explicitly label as Owner calculation (if no external Source URL/citation)</label></p>
            <p style="margin:8px 0 0;display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="button button-primary uask-ch-preview">Build &amp; Preview Chart</button>
              <?php if ( $is_ed ) : ?>
                <button type="button" class="button uask-ch-insert" disabled>Insert Chart into Editor</button>
              <?php endif; ?>
            </p>
            <div class="uask-ch-status" role="status" style="margin-top:6px;font-size:12.5px;"></div>
            <div class="uask-ch-output" style="margin-top:8px;"></div>
            <textarea class="large-text code uask-ch-html" rows="3" readonly hidden style="margin-top:6px;"></textarea>
          </div>
        </div>
        <script>
        (function(){
          document.querySelectorAll('.uask-media-tools-ui').forEach(function(root){
            if (root.dataset.bound) return; root.dataset.bound = '1';
            var nonce = root.dataset.nonce;
            var ajaxUrl = window.ajaxurl || '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
            var lastImgUrl = '', lastIsPreview = false, lastChartHtml = '', reqSeq = 0, activeAttId = '';
            var pickBtn = root.querySelector('.uask-mt-pick');
            var idEl = root.querySelector('.uask-mt-att-id');
            var lblEl = root.querySelector('.uask-mt-chosen-label');
            var altEl = root.querySelector('.uask-mt-alt');
            var capEl = root.querySelector('.uask-mt-cap');
            var provEl = root.querySelector('.uask-mt-provider');
            var srcUrlEl = root.querySelector('.uask-mt-src-url');
            var srcPubEl = root.querySelector('.uask-mt-src-pub');
            var srcAuthEl = root.querySelector('.uask-mt-src-author');
            var wmStatus = root.querySelector('.uask-mt-wm-status');
            var previewEl = root.querySelector('.uask-mt-preview');
            var insImgBtn = root.querySelector('.uask-mt-insert-img');

            function nextReq(){ reqSeq += 1; return String(reqSeq); }
            function isSafePublicUrl(u){
              if (!u) return true;
              try {
                var parsed = new URL(u);
                if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') return false;
                var h = parsed.hostname.toLowerCase();
                if (h === 'localhost' || h === '::1' || h === '0.0.0.0' || /^(127\.|10\.|169\.254\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/.test(h)) return false;
                return true;
              } catch(e){ return false; }
            }
            function resetMetaForm(){
              altEl.value = '';
              capEl.value = '';
              provEl.value = 'owner';
              srcUrlEl.value = '';
              srcPubEl.value = '';
              srcAuthEl.value = '';
              lblEl.textContent = '';
              previewEl.innerHTML = '';
              lastImgUrl = '';
              lastIsPreview = false;
              if (insImgBtn) insImgBtn.disabled = true;
            }
            function postForm(data){
              var fd = new FormData();
              fd.append('nonce', nonce);
              Object.keys(data).forEach(function(k){ fd.append(k, data[k]); });
              return fetch(ajaxUrl, { method:'POST', credentials:'same-origin', body:fd }).then(function(r){ return r.json(); });
            }
            function escHtml(s){
              return String(s||'').replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; });
            }
            function getEditorHtml(){
              try {
                if (window.wp && wp.data && wp.data.select('core/editor')) {
                  return wp.data.select('core/editor').getEditedPostContent() || '';
                }
              } catch(e){}
              var ta = document.getElementById('content');
              return ta ? ta.value : '';
            }
            function insertHtml(html){
              try {
                if (window.wp && wp.data && wp.data.dispatch('core/block-editor') && wp.blocks && wp.blocks.rawHandler) {
                  var blocks = wp.blocks.rawHandler({ HTML: html });
                  if (blocks && blocks.length) {
                    wp.data.dispatch('core/block-editor').insertBlocks(blocks);
                    return true;
                  }
                }
              } catch(e){}
              if (typeof window.send_to_editor === 'function') { window.send_to_editor(html); return true; }
              var ta = document.getElementById('content');
              if (ta) { ta.value += '\n\n' + html; return true; }
              return false;
            }
            function showPreview(origUrl, derivUrl, isPreview){
              var h = '';
              if (origUrl) h += '<figure style="margin:0;"><figcaption style="font-size:11px;font-weight:600;">Original</figcaption><img src="'+escHtml(origUrl)+'" alt="" style="max-width:220px;max-height:160px;border:1px solid #cbd5e1;border-radius:4px;"></figure>';
              if (derivUrl) h += '<figure style="margin:0;"><figcaption style="font-size:11px;font-weight:600;color:'+(isPreview?'#b45309':'#1d4ed8')+';">'+(isPreview?'Temporary Preview (Not Insertable)':'Saved Watermark Derivative')+'</figcaption><img src="'+escHtml(derivUrl)+'?t='+Date.now()+'" alt="" style="max-width:220px;max-height:160px;border:2px solid '+(isPreview?'#d97706':'#2563eb')+';border-radius:4px;"></figure>';
              previewEl.innerHTML = h;
              lastIsPreview = !!isPreview;
              lastImgUrl = isPreview ? '' : (derivUrl || origUrl || '');
              if (insImgBtn) insImgBtn.disabled = (!lastImgUrl || lastIsPreview);
            }
            function loadAttachment(attId){
              resetMetaForm();
              activeAttId = String(attId || '');
              if (!activeAttId) return;
              var rid = nextReq();
              wmStatus.textContent = 'Loading attachment #' + activeAttId + '...';
              postForm({ action:'uask_media_get_meta', attachment_id:activeAttId, request_id:rid }).then(function(j){
                if (j && j.data && j.data.request_id && j.data.request_id !== String(reqSeq)) return;
                if (activeAttId !== String(attId)) return;
                if (!j || !j.success || !j.data) {
                  wmStatus.textContent = (j && j.data && j.data.message) || 'Could not load image metadata.';
                  return;
                }
                var d = j.data;
                lblEl.textContent = d.filename || ('ID #' + d.attachment_id);
                altEl.value = d.alt_text || '';
                capEl.value = d.caption || '';
                provEl.value = d.provider || 'owner';
                if (d.source_record) {
                  srcUrlEl.value = d.source_record.url || '';
                  srcPubEl.value = d.source_record.publisher || '';
                  srcAuthEl.value = d.source_record.author || '';
                }
                showPreview(d.original_url, d.derivative_url, false);
                wmStatus.textContent = d.references && d.references.length
                  ? 'Loaded #' + d.attachment_id + ' (derivative referenced in ' + d.references.length + ' post/page(s)).'
                  : 'Loaded #' + d.attachment_id + '.';
              }).catch(function(){ wmStatus.textContent = 'Failed to load attachment metadata.'; });
            }

            idEl.addEventListener('change', function(){ loadAttachment(idEl.value.trim()); });
            if (pickBtn) {
              pickBtn.addEventListener('click', function(){
                if (!window.wp || !wp.media) { wmStatus.textContent = 'Media Library frame unavailable. Enter Attachment ID manually.'; return; }
                var frame = wp.media({ title:'Select Image', library:{ type:'image' }, multiple:false });
                frame.on('select', function(){
                  var att = frame.state().get('selection').first().toJSON();
                  idEl.value = att.id;
                  loadAttachment(att.id);
                });
                frame.open();
              });
            }

            root.querySelector('.uask-mt-save-meta').addEventListener('click', function(){
              var rid = nextReq();
              var curId = idEl.value.trim();
              wmStatus.textContent = 'Saving metadata...';
              postForm({
                action:'uask_media_save_meta',
                request_id:rid,
                attachment_id:curId,
                alt_text:altEl.value,
                caption:capEl.value,
                source_provider:provEl.value,
                source_url:srcUrlEl.value,
                source_publisher:srcPubEl.value,
                source_author:srcAuthEl.value
              }).then(function(j){
                if (j && j.data && j.data.request_id && j.data.request_id !== String(reqSeq)) return;
                if (idEl.value.trim() !== curId) return;
                wmStatus.textContent = (j && j.data && j.data.message) || 'Error saving metadata.';
                if (j && j.success && j.data) showPreview(j.data.original_url, j.data.derivative_url, false);
              }).catch(function(){ wmStatus.textContent = 'Network error.'; });
            });

            root.querySelectorAll('.uask-mt-wm').forEach(function(btn){
              btn.addEventListener('click', function(){
                var op = btn.dataset.op;
                var rid = nextReq();
                var curId = idEl.value.trim();
                wmStatus.textContent = 'Running ' + op + '...';
                postForm({
                  action:'uask_media_watermark',
                  request_id:rid,
                  op:op,
                  attachment_id:curId,
                  source_provider:provEl.value,
                  domain:root.querySelector('.uask-mt-domain').value,
                  corner:root.querySelector('.uask-mt-corner').value,
                  opacity:root.querySelector('.uask-mt-opacity').value,
                  padding_px:root.querySelector('.uask-mt-pad').value,
                  include_www:root.querySelector('.uask-mt-www').checked ? 1 : 0,
                  eligible:root.querySelector('.uask-mt-eligible').checked ? 1 : 0
                }).then(function(j){
                  if (j && j.data && j.data.request_id && j.data.request_id !== String(reqSeq)) return;
                  if (idEl.value.trim() !== curId) return;
                  wmStatus.textContent = (j && j.data && j.data.message) || 'Watermark failed.';
                  if (j && j.success && j.data) showPreview(j.data.original_url, j.data.derivative_url, !!j.data.is_preview);
                }).catch(function(){ wmStatus.textContent = 'Network error.'; });
              });
            });

            if (insImgBtn) {
              insImgBtn.addEventListener('click', function(){
                if (!lastImgUrl || lastIsPreview) { wmStatus.textContent = 'Preview images cannot be inserted. Click Apply Watermark first.'; return; }
                var cap = capEl.value.trim();
                var pub = srcPubEl.value.trim();
                var srcUrl = srcUrlEl.value.trim();
                if (srcUrl && !isSafePublicUrl(srcUrl)) {
                  wmStatus.textContent = 'Source URL blocked: only public http:// or https:// URLs are allowed.';
                  return;
                }
                var credit = srcUrl ? (' Source: <a href="'+escHtml(srcUrl)+'" rel="noopener noreferrer">'+escHtml(pub || srcUrl)+'</a>') : (pub ? ' Source: ' + escHtml(pub) : '');
                var fig = '<figure><img src="'+escHtml(lastImgUrl)+'" alt="'+escHtml(altEl.value)+'" loading="lazy">' + ((cap || credit) ? '<figcaption>'+escHtml(cap)+credit+'</figcaption>' : '') + '</figure>';
                wmStatus.textContent = insertHtml(fig) ? 'Inserted approved image figure into editor.' : 'Copy HTML manually.';
              });
            }

            var sugBtn = root.querySelector('.uask-mt-suggest');
            if (sugBtn) {
              sugBtn.addEventListener('click', function(){
                var list = root.querySelector('.uask-mt-suggestions');
                list.innerHTML = '<li>Analyzing headings...</li>';
                postForm({
                  action:'uask_media_suggest',
                  content:getEditorHtml(),
                  has_owner_evidence:root.querySelector('.uask-mt-has-ev').checked ? 1 : 0
                }).then(function(j){
                  list.innerHTML = '';
                  if (!j || !j.success || !j.data.items.length) {
                    list.innerHTML = '<li>No H2/H3 headings found yet. Add section headings and re-analyze.</li>';
                    return;
                  }
                  j.data.items.forEach(function(it){
                    var li = document.createElement('li');
                    li.textContent = it.heading + ' → [' + it.suggestion.type + '] ' + it.suggestion.reason;
                    list.appendChild(li);
                  });
                }).catch(function(){ list.innerHTML = '<li>Error analyzing headings.</li>'; });
              });
            }

            var chBtn = root.querySelector('.uask-ch-preview');
            var chIns = root.querySelector('.uask-ch-insert');
            var chStatus = root.querySelector('.uask-ch-status');
            var chOut = root.querySelector('.uask-ch-output');
            var chTa = root.querySelector('.uask-ch-html');
            chBtn.addEventListener('click', function(){
              chStatus.textContent = 'Building accessible chart...';
              postForm({
                action:'uask_media_build_chart',
                title:root.querySelector('.uask-ch-title').value,
                unit:root.querySelector('.uask-ch-unit').value,
                source:root.querySelector('.uask-ch-source').value,
                date:root.querySelector('.uask-ch-date').value,
                region:root.querySelector('.uask-ch-region').value,
                takeaway:root.querySelector('.uask-ch-takeaway').value,
                owner_calculation:root.querySelector('.uask-ch-owner-calc').checked ? 1 : 0,
                rows_text:root.querySelector('.uask-ch-rows').value
              }).then(function(j){
                if (!j || !j.success || !j.data) {
                  chStatus.textContent = (j && j.data && j.data.message) || 'Chart build failed.';
                  return;
                }
                lastChartHtml = j.data.html;
                chOut.innerHTML = lastChartHtml;
                chTa.value = lastChartHtml;
                chTa.hidden = false;
                if (chIns) chIns.disabled = false;
                chStatus.textContent = 'Chart ready (' + j.data.row_count + ' rows, total ' + j.data.total + '). Zero JS — survives Stage 3 cleanup.';
              }).catch(function(){ chStatus.textContent = 'Network error.'; });
            });
            if (chIns) {
              chIns.addEventListener('click', function(){
                if (!lastChartHtml) return;
                chStatus.textContent = insertHtml(lastChartHtml) ? 'Inserted accessible chart into editor.' : 'Copy HTML from the box below.';
              });
            }
          });
        })();
        </script>
        <?php
    }

    public static function render_media_page() {
        if ( ! current_user_can( 'upload_files' ) ) {
            return;
        }
        echo '<div class="wrap"><h1>' . esc_html__( 'Media Tools, Reversible Watermark & Accessible Charts', 'universal-adsense-kit' ) . '</h1>';
        self::render_workflow_ui( 'media' );
        echo '</div>';
    }

    public static function render_editor_metabox( $post ) {
        if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
            return;
        }
        self::render_workflow_ui( 'editor' );
    }

    /**
     * Default watermark settings — strictly OFF by default.
     *
     * @return array
     */
    public static function watermark_defaults() {
        return array(
            'enabled'         => 0,
            'apply_featured'  => 0,
            'apply_body'      => 0,
            'include_www'     => 0,
            'corner'          => 'bottom-right',
            'opacity'         => 62,
            'contrast'        => 'auto',
            'padding_px'      => 14,
            'font_size_pct'   => 3.0,
        );
    }

    /**
     * Normalize a public domain name for safe watermark text.
     * Strips scheme, credentials, path, query, fragment, and port.
     *
     * @param string $raw         Raw site URL or domain.
     * @param bool   $include_www Whether to keep leading www.
     * @return string
     */
    public static function normalize_watermark_domain( $raw, $include_www = false ) {
        $s = trim( (string) $raw );
        if ( '' === $s ) {
            return '';
        }
        if ( false === strpos( $s, '://' ) ) {
            $s = 'https://' . ltrim( $s, '/' );
        }
        $host = wp_parse_url( $s, PHP_URL_HOST );
        if ( ! is_string( $host ) || '' === trim( $host ) ) {
            return '';
        }
        $host = strtolower( trim( $host, ". \t\r\n" ) );
        $host = (string) preg_replace( '/[\x00-\x1F\x7F]+/', '', $host );
        if ( ! $include_www && 0 === strpos( $host, 'www.' ) ) {
            $host = substr( $host, 4 );
        }
        return substr( $host, 0, 120 );
    }

    /**
     * Validate and sanitize an external citation/source record (never fetches remote hosts).
     *
     * @param array $in Raw record input.
     * @return array|WP_Error
     */
    public static function sanitize_source_record( $in ) {
        $in  = is_array( $in ) ? $in : array();
        $url = trim( (string) ( $in['url'] ?? '' ) );
        if ( '' === $url ) {
            return new WP_Error( 'uask_source_url', 'Source URL is required.' );
        }
        $parts  = wp_parse_url( $url );
        $scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
        $host   = strtolower( (string) ( $parts['host'] ?? '' ) );
        if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host ) {
            return new WP_Error( 'uask_source_scheme', 'Only public http/https source URLs are allowed.' );
        }
        $bare_host = trim( $host, '[]' );
        if ( in_array( $bare_host, array( 'localhost', '::1', '0.0.0.0' ), true ) || preg_match( '/^(?:127\.|10\.|169\.254\.|192\.168\.|172\.(?:1[6-9]|2\d|3[01])\.)/', $bare_host ) ) {
            return new WP_Error( 'uask_source_private', 'Local or private-network source URLs are blocked.' );
        }
        $status = sanitize_key( (string) ( $in['status'] ?? 'unverified' ) );
        if ( ! in_array( $status, array( 'unverified', 'reachable', 'reviewed' ), true ) ) {
            $status = 'unverified';
        }
        return array(
            'url'        => esc_url_raw( $url ),
            'publisher'  => sanitize_text_field( (string) ( $in['publisher'] ?? $host ) ),
            'author'     => sanitize_text_field( (string) ( $in['author'] ?? '' ) ),
            'access_date'=> preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $in['access_date'] ?? '' ) ) ? (string) $in['access_date'] : gmdate( 'Y-m-d' ),
            'claim'      => sanitize_textarea_field( (string) ( $in['claim'] ?? '' ) ),
            'context'    => sanitize_text_field( (string) ( $in['context'] ?? '' ) ),
            'status'     => $status,
        );
    }

    /**
     * Suggest media placement for a section (supports explicit "none" — never claims stock proves firsthand tests).
     *
     * @param string $heading      Section heading.
     * @param bool   $has_owner_ev Whether owner supplied firsthand evidence photo.
     * @return array
     */
    public static function suggest_section_media( $heading, $has_owner_ev = false ) {
        $h = strtolower( trim( (string) $heading ) );
        if ( $has_owner_ev ) {
            return array( 'type' => 'owner-evidence', 'reason' => 'Prefer owner-supplied firsthand photo over stock imagery.' );
        }
        if ( preg_match( '/\b(faq|frequently asked|disclaimer|summary|conclusion|notes?|sources?|references?)\b/', $h ) ) {
            return array( 'type' => 'none', 'reason' => 'Text-first section; adding decorative stock adds no reader value.' );
        }
        if ( preg_match( '/\b(compare|comparison|vs\.?|chart|cost|budget|volume|dimensions?|timeline)\b/', $h ) ) {
            return array( 'type' => 'chart-or-table', 'reason' => 'Structured numbers fit a semantic table or accessible zero-JS chart when real data exists.' );
        }
        return array( 'type' => 'optional-library', 'reason' => 'Search existing media library first; clearly caption any illustrative stock photo (cannot prove firsthand testing).' );
    }

    /**
     * Validate an image metadata candidate against MIME, byte cap, and decoded pixel limits.
     *
     * @param array $meta Keys: mime, bytes, width, height.
     * @return true|WP_Error
     */
    public static function validate_image_meta( $meta ) {
        $allowed = array( 'image/jpeg', 'image/png', 'image/webp' );
        $mime    = strtolower( (string) ( $meta['mime'] ?? '' ) );
        $bytes   = (int) ( $meta['bytes'] ?? 0 );
        $w       = (int) ( $meta['width'] ?? 0 );
        $h       = (int) ( $meta['height'] ?? 0 );
        if ( ! in_array( $mime, $allowed, true ) ) {
            return new WP_Error( 'uask_img_mime', 'Unsupported image MIME type. Only JPEG, PNG, and WebP are accepted.' );
        }
        if ( $bytes <= 0 || $bytes > 5 * 1024 * 1024 ) {
            return new WP_Error( 'uask_img_size', 'Image byte size must be between 1 byte and 5 MB.' );
        }
        if ( $w < 16 || $h < 16 || $w > 4096 || $h > 4096 ) {
            return new WP_Error( 'uask_img_dims', 'Decoded image dimensions must be between 16px and 4096px.' );
        }
        return true;
    }

    /**
     * Create a reversible watermark derivative from a pristine source image.
     * NEVER overwrites the original file and refuses restricted or double-stamped paths.
     *
     * @param string $source_path Absolute path to pristine image.
     * @param string $domain_raw  Site domain text.
     * @param array  $opts        Optional settings (corner, opacity, include_www, eligible, source_provider).
     * @return array|WP_Error Keys: derivative, original, domain, params.
     */
    public static function apply_domain_watermark( $source_path, $domain_raw, $opts = array() ) {
        if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'getimagesize' ) ) {
            return new WP_Error( 'uask_gd_missing', 'PHP GD extension is required for local domain watermarking.' );
        }
        $opts = wp_parse_args( is_array( $opts ) ? $opts : array(), self::watermark_defaults() );
        if ( isset( $opts['eligible'] ) && ! $opts['eligible'] ) {
            return new WP_Error( 'uask_wm_ineligible', 'Image is marked ineligible for watermarking (missing rights or restricted provider).' );
        }
        $prov = strtolower( (string) ( $opts['source_provider'] ?? 'owner' ) );
        if ( in_array( $prov, array( 'unsplash', 'restricted', 'editorial-licensed' ), true ) ) {
            return new WP_Error( 'uask_wm_provider', 'Restricted or attribution-only provider image cannot be watermarked.' );
        }
        $src = (string) $source_path;
        if ( ! is_file( $src ) ) {
            return new WP_Error( 'uask_wm_missing', 'Source image file not found.' );
        }
        if ( preg_match( '/-wm-[a-f0-9]{8}\.(?:jpe?g|png|webp)$/i', $src ) ) {
            return new WP_Error( 'uask_wm_double', 'Refusing to double-stamp an existing watermark derivative. Regenerate from the pristine original.' );
        }
        $domain = self::normalize_watermark_domain( $domain_raw, ! empty( $opts['include_www'] ) );
        if ( '' === $domain ) {
            return new WP_Error( 'uask_wm_domain', 'Valid public domain name is required for watermark text.' );
        }
        $info = @getimagesize( $src );
        if ( ! is_array( $info ) || empty( $info[0] ) || empty( $info[1] ) ) {
            return new WP_Error( 'uask_wm_invalid', 'Could not decode image dimensions.' );
        }
        $valid = self::validate_image_meta( array(
            'mime'   => $info['mime'] ?? '',
            'bytes'  => (int) @filesize( $src ),
            'width'  => (int) $info[0],
            'height' => (int) $info[1],
        ) );
        if ( is_wp_error( $valid ) ) {
            return $valid;
        }
        $mime = strtolower( (string) $info['mime'] );
        $w    = (int) $info[0];
        $h    = (int) $info[1];
        if ( $w < 220 || $h < 120 ) {
            return new WP_Error( 'uask_wm_tiny', 'Image is too small to watermark cleanly without obscuring content.' );
        }

        if ( 'image/jpeg' === $mime && function_exists( 'imagecreatefromjpeg' ) ) {
            $im  = @imagecreatefromjpeg( $src );
            $ext = 'jpg';
        } elseif ( 'image/png' === $mime && function_exists( 'imagecreatefrompng' ) ) {
            $im  = @imagecreatefrompng( $src );
            $ext = 'png';
        } elseif ( 'image/webp' === $mime && function_exists( 'imagecreatefromwebp' ) && function_exists( 'imagewebp' ) ) {
            $im  = @imagecreatefromwebp( $src );
            $ext = 'webp';
        } else {
            return new WP_Error( 'uask_wm_format', 'Image format handler unavailable in this PHP GD build.' );
        }
        if ( ! $im ) {
            return new WP_Error( 'uask_wm_decode', 'Failed to decode source image.' );
        }
        if ( 'png' === $ext || 'webp' === $ext ) {
            imagealphablending( $im, true );
            imagesavealpha( $im, true );
        }

        $corner  = in_array( $opts['corner'], array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' ), true ) ? $opts['corner'] : 'bottom-right';
        $opacity = max( 15, min( 90, (int) $opts['opacity'] ) );
        $pad     = max( 6, min( 60, (int) $opts['padding_px'] ) );
        $alpha   = (int) round( 127 * ( 1 - ( $opacity / 100 ) ) );

        $gd_font = ( $w >= 900 ) ? 5 : ( $w >= 500 ? 4 : 2 );
        $fw      = imagefontwidth( $gd_font );
        $fh      = imagefontheight( $gd_font );
        $label   = $domain;
        $tw      = $fw * strlen( $label );
        $box_w   = min( $w - 8, $tw + 14 );
        $box_h   = $fh + 8;

        $x = ( false !== strpos( $corner, 'right' ) ) ? max( 4, $w - $box_w - $pad ) : min( $w - $box_w - 4, $pad );
        $y = ( false !== strpos( $corner, 'bottom' ) ) ? max( 4, $h - $box_h - $pad ) : min( $h - $box_h - 4, $pad );

        $bg = imagecolorallocatealpha( $im, 15, 23, 42, min( 110, $alpha + 12 ) );
        $fg = imagecolorallocatealpha( $im, 255, 255, 255, max( 0, $alpha - 10 ) );
        imagefilledrectangle( $im, $x, $y, $x + $box_w, $y + $box_h, $bg );
        imagestring( $im, $gd_font, $x + 7, $y + 4, $label, $fg );

        $hash_key = substr( hash( 'sha256', $domain . '|' . $corner . '|' . $opacity . '|' . $pad . '|' . basename( $src ) ), 0, 8 );
        $base     = preg_replace( '/\.[^.]+$/', '', $src );
        $dest     = $base . '-wm-' . $hash_key . '.' . $ext;
        $ok       = false;
        if ( 'jpg' === $ext ) {
            $ok = @imagejpeg( $im, $dest, 88 );
        } elseif ( 'png' === $ext ) {
            $ok = @imagepng( $im, $dest, 6 );
        } elseif ( 'webp' === $ext ) {
            $ok = @imagewebp( $im, $dest, 84 );
        }
        imagedestroy( $im );

        if ( ! $ok || ! is_file( $dest ) || filesize( $dest ) <= 0 ) {
            return new WP_Error( 'uask_wm_write', 'Could not write watermark derivative file.' );
        }

        return array(
            'derivative' => $dest,
            'original'   => $src,
            'domain'     => $domain,
            'params'     => array( 'corner' => $corner, 'opacity' => $opacity, 'padding_px' => $pad, 'ext' => $ext ),
        );
    }

    /**
     * Exact volume helper verifying roadmap garden bed example (1.2m x 0.5m x 0.3m = 180 litres).
     *
     * @param float $length_m Length in meters.
     * @param float $width_m  Width in meters.
     * @param float $depth_m  Depth in meters.
     * @return float
     */
    public static function garden_bed_volume_litres( $length_m, $width_m, $depth_m ) {
        $l = max( 0.0, (float) $length_m );
        $w = max( 0.0, (float) $width_m );
        $d = max( 0.0, (float) $depth_m );
        return round( $l * $w * $d * 1000.0, 2 );
    }

    /**
     * Parse numeric chart input preserving exact decimals (0.004), thousands separators (1,400),
     * European format (1.400,50 / 0,004), and Arabic-Indic / Persian digits. Rejects malformed input.
     *
     * @param mixed $raw Numeric input.
     * @return float|WP_Error
     */
    public static function parse_chart_number( $raw ) {
        if ( is_int( $raw ) || is_float( $raw ) ) {
            if ( ! is_finite( (float) $raw ) || (float) $raw < 0 ) {
                return new WP_Error( 'uask_chart_num', 'Chart values must be finite non-negative numbers.' );
            }
            return (float) $raw;
        }
        $s = trim( (string) $raw );
        if ( '' === $s ) {
            return new WP_Error( 'uask_chart_num', 'Value is empty.' );
        }
        $s = strtr( $s, array(
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٫' => '.', '٬' => ',', '−' => '-', ' ' => '', "\xC2\xA0" => '', '_' => '',
        ) );
        if ( preg_match( '/^-/', $s ) ) {
            return new WP_Error( 'uask_chart_num', "Negative value \"{$raw}\" is not supported for bar charts." );
        }
        $has_comma = ( false !== strpos( $s, ',' ) );
        $has_dot   = ( false !== strpos( $s, '.' ) );
        if ( $has_comma && $has_dot ) {
            $lc = strrpos( $s, ',' );
            $ld = strrpos( $s, '.' );
            if ( $lc > $ld ) {
                // European: 1.400,50
                $s = str_replace( '.', '', $s );
                $s = str_replace( ',', '.', $s );
            } else {
                // US/UK: 1,400.50
                $s = str_replace( ',', '', $s );
            }
        } elseif ( $has_comma ) {
            if ( preg_match( '/^0,\d+$/', $s ) ) {
                // European decimal with leading zero: 0,500 -> 0.5
                $s = str_replace( ',', '.', $s );
            } elseif ( preg_match( '/^[1-9]\d{0,2}(?:,\d{3})+$/', $s ) ) {
                // Thousands separator: 1,400 or 12,345,678
                $s = str_replace( ',', '', $s );
            } elseif ( preg_match( '/^\d+,\d+$/', $s ) ) {
                $s = str_replace( ',', '.', $s );
            } else {
                return new WP_Error( 'uask_chart_num', "Ambiguous or malformed number \"{$raw}\"." );
            }
        }
        if ( ! preg_match( '/^\d+(?:\.\d+)?$/', $s ) ) {
            return new WP_Error( 'uask_chart_num', "Invalid numeric value \"{$raw}\"." );
        }
        $val = (float) $s;
        if ( ! is_finite( $val ) || $val < 0 ) {
            return new WP_Error( 'uask_chart_num', "Non-finite or negative value \"{$raw}\"." );
        }
        return $val;
    }

    /** Format chart value preserving exact decimal precision (never rounds 0.004 to 0). */
    public static function format_chart_number( $value, $unit = '' ) {
        $f = (float) $value;
        if ( 0.0 === $f ) {
            $num = '0';
        } elseif ( floor( $f ) === $f ) {
            $num = number_format( $f, 0, '.', ',' );
        } else {
            // Preserve up to 8 decimal places, trimming only trailing zeros.
            $dec = sprintf( '%.8f', $f );
            $dec = rtrim( rtrim( $dec, '0' ), '.' );
            $parts = explode( '.', $dec, 2 );
            $num = number_format( (float) $parts[0], 0, '.', ',' ) . ( isset( $parts[1] ) && '' !== $parts[1] ? '.' . $parts[1] : '' );
        }
        return $num . ( '' !== $unit ? ' ' . $unit : '' );
    }

    /**
     * Build an accessible, zero-JS, zero-raw-SVG HTML/CSS horizontal bar chart with data table.
     * Survives Stage 3 plugin cleanup intact. Never silently drops malformed rows or rounds 0.004 -> 0.
     *
     * @param array $spec Keys: title, unit, source, owner_calculation, require_source, date, region, takeaway, rows.
     * @return array|WP_Error Keys: html, total, max, row_count.
     */
    public static function build_chart_html( $spec ) {
        $spec       = is_array( $spec ) ? $spec : array();
        $title      = sanitize_text_field( (string) ( $spec['title'] ?? '' ) );
        $unit       = sanitize_text_field( (string) ( $spec['unit'] ?? '' ) );
        $source     = sanitize_text_field( (string) ( $spec['source'] ?? '' ) );
        $owner_calc = ! empty( $spec['owner_calculation'] );
        $req_src    = ! empty( $spec['require_source'] );
        $date       = sanitize_text_field( (string) ( $spec['date'] ?? '' ) );
        $region     = sanitize_text_field( (string) ( $spec['region'] ?? '' ) );
        $takeaway   = sanitize_text_field( (string) ( $spec['takeaway'] ?? '' ) );
        $raw_rows   = (array) ( $spec['rows'] ?? array() );

        if ( '' === $source && $owner_calc ) {
            $source = 'Owner calculation';
        }
        if ( $req_src && '' === $source ) {
            return new WP_Error( 'uask_chart_source', 'Provide a traceable data source or check "Owner calculation".' );
        }

        $rows    = array();
        $max     = 0.0;
        $total   = 0.0;
        $max_dec = 0;
        $idx     = 0;
        foreach ( $raw_rows as $r ) {
            ++$idx;
            if ( ! is_array( $r ) ) {
                return new WP_Error( 'uask_chart_row', "Row {$idx} is invalid." );
            }
            $lbl = trim( sanitize_text_field( (string) ( $r['label'] ?? '' ) ) );
            if ( '' === $lbl ) {
                return new WP_Error( 'uask_chart_row', "Row {$idx} is missing a label." );
            }
            if ( ! array_key_exists( 'value', $r ) ) {
                return new WP_Error( 'uask_chart_row', "Row {$idx} (\"{$lbl}\") is missing a value." );
            }
            $val = self::parse_chart_number( $r['value'] );
            if ( is_wp_error( $val ) ) {
                return new WP_Error( 'uask_chart_row', "Row {$idx} (\"{$lbl}\"): " . $val->get_error_message() );
            }
            $fmt_check = self::format_chart_number( $val, '' );
            if ( false !== strpos( $fmt_check, '.' ) ) {
                $max_dec = max( $max_dec, strlen( substr( $fmt_check, strpos( $fmt_check, '.' ) + 1 ) ) );
            }
            $rows[] = array( 'label' => $lbl, 'value' => $val );
            $total += $val;
            if ( $val > $max ) {
                $max = $val;
            }
        }
        if ( count( $rows ) < 2 || $max <= 0 ) {
            return new WP_Error( 'uask_chart_data', 'Provide at least 2 valid rows with at least one positive value — or use a structured table/text steps instead.' );
        }
        if ( '' === $title ) {
            $title = 'Data Comparison';
        }
        $meta_parts = array_filter( array(
            '' !== $unit ? 'Unit: ' . $unit : '',
            '' !== $region ? 'Region: ' . $region : '',
            '' !== $date ? 'Date: ' . $date : '',
            '' !== $source ? 'Source: ' . $source : '',
        ) );

        $bars  = '';
        $trows = '';
        foreach ( $rows as $row ) {
            $pct = round( ( $row['value'] / $max ) * 100, 2 );
            $fmt = self::format_chart_number( $row['value'], $unit );
            $bars .= '<div class="uask-chart-row" style="display:grid;grid-template-columns:minmax(90px,1fr) 2fr auto;gap:8px;align-items:center;margin:6px 0;">'
                . '<span class="uask-chart-label">' . esc_html( $row['label'] ) . '</span>'
                . '<span class="uask-chart-track" aria-hidden="true" style="display:block;height:14px;background:#e2e8f0;border-radius:7px;overflow:hidden;"><span class="uask-chart-fill" style="display:block;height:100%;background:#2563eb;width:' . esc_attr( (string) $pct ) . '%;"></span></span>'
                . '<span class="uask-chart-val" style="font-variant-numeric:tabular-nums;font-weight:600;">' . esc_html( $fmt ) . '</span>'
                . '</div>';
            $trows .= '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th><td>' . esc_html( $fmt ) . '</td></tr>';
        }

        $html = '<figure class="uask-chart" role="group" aria-label="' . esc_attr( $title ) . '" style="border:1px solid #cbd5e1;border-radius:8px;padding:12px;margin:16px 0;background:#fff;">'
            . '<figcaption class="uask-chart-title" style="margin-bottom:8px;"><strong>' . esc_html( $title ) . '</strong>'
            . ( '' !== $takeaway ? ' <span class="uask-chart-takeaway" style="display:block;color:#475569;font-size:0.9em;">' . esc_html( $takeaway ) . '</span>' : '' )
            . '</figcaption>'
            . '<div class="uask-chart-bars">' . $bars . '</div>'
            . '<details class="uask-chart-data" style="margin-top:8px;"><summary>View data table</summary>'
            . '<table><thead><tr><th scope="col">Item</th><th scope="col">Value</th></tr></thead><tbody>' . $trows . '</tbody></table>'
            . '</details>'
            . ( ! empty( $meta_parts ) ? '<div class="uask-chart-meta" style="margin-top:6px;font-size:0.85em;color:#64748b;">' . esc_html( implode( ' · ', $meta_parts ) ) . '</div>' : '' )
            . '</figure>';

        $prec = max( 2, min( 8, $max_dec ) );
        return array(
            'html'      => $html,
            'total'     => round( $total, $prec ),
            'max'       => round( $max, $prec ),
            'row_count' => count( $rows ),
        );
    }
}
