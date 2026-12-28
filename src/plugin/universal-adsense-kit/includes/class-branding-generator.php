<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Modern SVG Brand Studio (6 gradient/duotone badge styles + 24 crisp vector icons),
 * plus HD PNG Favicon (site_icon), optional PNG Wordmark, and custom logo support.
 */
class UASK_Branding_Generator {

    /**
     * 6 modern studio badge containers.
     *
     * @return array
     */
    public static function get_styles() {
        return array(
            'gradient-squircle' => 'Gradient Squircle (Modern App)',
            'soft-duotone'      => 'Soft Duotone Circle',
            'shield-crest'      => 'Trust Shield Crest',
            'editorial-frame'   => 'Editorial Print Frame',
            'modern-split'      => 'Diagonal Split Badge',
            'minimal-outline'   => 'Crisp Outline Mark',
        );
    }

    /**
     * 24 clean geometric core vector icon glyphs (24x24 viewBox paths).
     *
     * @return array
     */
    public static function get_core_icons() {
        return array(
            'monogram'  => array( 'label' => 'Monogram Letters (Initials)', 'path' => '' ),
            'utensils'  => array( 'label' => 'Food / Fork & Knife', 'path' => 'M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7' ),
            'coffee'    => array( 'label' => 'Kitchen / Warm Cup', 'path' => 'M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z' ),
            'book'      => array( 'label' => 'Education / Open Book', 'path' => 'M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2zM22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z' ),
            'gradcap'   => array( 'label' => 'Scholarships / Grad Cap', 'path' => 'M22 10v6M2 10l10-5 10 5-10 5zM6 12v5c3 3 9 3 12 0v-5' ),
            'bolt'      => array( 'label' => 'Tech / Fast Spark', 'path' => 'M13 2 3 14h9l-1 8 10-12h-9l1-8z' ),
            'cpu'       => array( 'label' => 'Software / Tech Chip', 'path' => 'M6 6h12v12H6zM9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4' ),
            'sparkles'  => array( 'label' => 'AI / Innovation', 'path' => 'm12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z' ),
            'leaf'      => array( 'label' => 'Health / Nature Leaf', 'path' => 'M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10ZM2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12' ),
            'heart'     => array( 'label' => 'Wellness / Heart Pulse', 'path' => 'M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z' ),
            'chart'     => array( 'label' => 'Finance / Growth', 'path' => 'M3 3v18h18M7 16l4-4 4 4 6-6' ),
            'wallet'    => array( 'label' => 'Money / Wallet', 'path' => 'M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4' ),
            'briefcase' => array( 'label' => 'Business / Briefcase', 'path' => 'M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16M2 9a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2Z' ),
            'compass'   => array( 'label' => 'Travel / Compass', 'path' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm4.2 5.8-2.1 6.3-6.3 2.1 2.1-6.3z' ),
            'plane'     => array( 'label' => 'Trips / Flight', 'path' => 'M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z' ),
            'home'      => array( 'label' => 'Home / Real Estate', 'path' => 'M3 10a2 2 0 0 1 .7-1.5l7-6a2 2 0 0 1 2.6 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM9 21v-7a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v7' ),
            'globe'     => array( 'label' => 'World / News Portal', 'path' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm-9 10h18M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z' ),
            'news'      => array( 'label' => 'Journal / Magazine', 'path' => 'M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2M10 6h8M10 10h8M10 14h5' ),
            'car'       => array( 'label' => 'Auto / Vehicle', 'path' => 'M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10l-1.5-3.4A2 2 0 0 0 12.7 5H6.3a2 2 0 0 0-1.8 1.2L3 10v6c0 .6.4 1 1 1h2m1 0a2 2 0 1 0 4 0 2 2 0 1 0-4 0zm10 0a2 2 0 1 0 4 0 2 2 0 1 0-4 0z' ),
            'gamepad'   => array( 'label' => 'Gaming / Controller', 'path' => 'M6 9h12a4 4 0 0 1 3.9 4.8l-.8 3.6a2 2 0 0 1-3.5.8L15.5 16h-7l-2.1 2.2a2 2 0 0 1-3.5-.8l-.8-3.6A4 4 0 0 1 6 9zm2 2.5v3M6.5 13h3' ),
            'camera'    => array( 'label' => 'Visual / Photography', 'path' => 'M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3zM12 13m-3 0a3 3 0 1 0 6 0 3 3 0 1 0-6 0' ),
            'shield'    => array( 'label' => 'Security / Trust', 'path' => 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM9 12l2 2 4-4' ),
            'award'     => array( 'label' => 'Quality / Badge', 'path' => 'M12 15a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm-3.8 1.9L7 22l5-3 5 3-1.2-5.1' ),
            'rocket'    => array( 'label' => 'Startup / Launch', 'path' => 'M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09zM12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z' ),
        );
    }

    /**
     * Icon library: Core glyphs plus expanded Lucide collection (data-icons.php).
     *
     * @return array
     */
    public static function get_icons() {
        $base = self::get_core_icons();
        $file = defined( 'UASK_PATH' ) ? UASK_PATH . 'includes/data-icons.php' : dirname( __DIR__ ) . '/includes/data-icons.php';
        if ( file_exists( $file ) ) {
            $extra = include $file;
            if ( is_array( $extra ) ) {
                return $base + $extra;
            }
        }
        return $base;
    }

    /**
     * Map niche keys cleanly to default icon glyph.
     *
     * @param string $niche Niche key.
     * @return string
     */
    public static function default_icon_for_niche( $niche ) {
        $map = array(
            'education'   => 'gradcap',
            'technology'  => 'sparkles',
            'health'      => 'heart',
            'finance'     => 'chart',
            'business'    => 'briefcase',
            'travel'      => 'compass',
            'lifestyle'   => 'home',
            'gardening'   => 'leaf',
            'news'        => 'news',
            'food'        => 'utensils',
            'automotive'  => 'car',
            'real-estate' => 'home',
            'gaming'      => 'gamepad',
            'custom'      => 'award',
        );
        return $map[ $niche ] ?? 'sparkles';
    }

    /**
     * Build modern layered SVG icon mark (< 1 KB) with gradient depth + duotone sheen.
     *
     * @param string $site_name Brand title.
     * @param string $style     Badge shape key.
     * @param string $accent    Hex accent color.
     * @param string $ink       Hex ink color.
     * @param string $icon_key  Icon glyph key.
     * @return string
     */
    public static function build_svg_logo( $site_name, $style = 'gradient-squircle', $accent = '#1d4ed8', $ink = '#0f172a', $icon_key = 'utensils' ) {
        $initials = self::extract_initials( $site_name );
        $accent   = sanitize_hex_color( $accent ) ?: '#1d4ed8';
        $ink      = sanitize_hex_color( $ink ) ?: '#0f172a';
        $esc_init = esc_html( $initials );
        $icons    = self::get_icons();
        $glyph    = $icons[ $icon_key ]['path'] ?? '';
        static $gseq = 0;
        ++$gseq;
        $grad_id  = 'apg_' . substr( md5( $style . $accent . $ink ), 0, 6 ) . '_' . $gseq;

        $defs = '<defs><linearGradient id="' . esc_attr( $grad_id ) . '" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="' . esc_attr( $accent ) . '"/>'
            . '<stop offset="100%" stop-color="' . esc_attr( $ink ) . '"/>'
            . '</linearGradient></defs>';

        $fg_color = '#ffffff';
        switch ( $style ) {
            case 'soft-duotone':
            case 'modern-pill':
                $bg = '<circle cx="22" cy="22" r="20" fill="url(#' . esc_attr( $grad_id ) . ')"/>'
                    . '<circle cx="22" cy="22" r="16" fill="none" stroke="#ffffff" stroke-opacity="0.22" stroke-width="1.2"/>';
                break;

            case 'editorial-frame':
            case 'editorial-serif-mark':
                $bg = '<rect x="2" y="2" width="40" height="40" rx="8" fill="' . esc_attr( $ink ) . '"/>'
                    . '<rect x="5" y="5" width="34" height="34" rx="5" fill="none" stroke="' . esc_attr( $accent ) . '" stroke-width="2"/>';
                break;

            case 'modern-split':
            case 'geometric-split':
                $bg = '<rect x="2" y="2" width="40" height="40" rx="12" fill="' . esc_attr( $accent ) . '"/>'
                    . '<polygon points="2,30 42,12 42,42 2,42" fill="' . esc_attr( $ink ) . '" opacity="0.28"/>';
                break;

            case 'shield-crest':
            case 'monogram-shield':
                $bg = '<path d="M22 2L40 9v13c0 11-7.8 18.8-18 21C11.8 40.8 4 33 4 22V9L22 2z" fill="url(#' . esc_attr( $grad_id ) . ')"/>';
                break;

            case 'minimal-outline':
                $fg_color = $accent;
                $bg       = '<rect x="2.5" y="2.5" width="39" height="39" rx="11" fill="#ffffff" stroke="' . esc_attr( $accent ) . '" stroke-width="2.4"/>';
                break;

            case 'gradient-squircle':
            default:
                $bg = '<rect x="2" y="2" width="40" height="40" rx="12" fill="url(#' . esc_attr( $grad_id ) . ')"/>'
                    . '<circle cx="33" cy="11" r="6" fill="#ffffff" opacity="0.14"/>';
                break;
        }

        if ( '' !== $glyph ) {
            $fg = '<g transform="translate(10,10)" fill="none" stroke="' . esc_attr( $fg_color ) . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . esc_attr( $glyph ) . '"/></g>';
        } else {
            $font = ( 'editorial-frame' === $style || 'editorial-serif-mark' === $style ) ? 'Georgia,serif' : 'system-ui,sans-serif';
            $fg   = '<text x="22" y="27" text-anchor="middle" fill="' . esc_attr( $fg_color ) . '" font-family="' . $font . '" font-size="15" font-weight="800">' . $esc_init . '</text>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 44 44" role="img" aria-hidden="true">' . $defs . $bg . $fg . '</svg>';
    }

    /**
     * Save <1KB SVG logo, attach HD PNG favicon (site_icon), or apply uploaded custom logo.
     */
    public static function apply_brand_assets( $site_name, $style, $accent, $ink, $icon_key = 'utensils', $favicon_b64 = '', $wordmark_b64 = '', $use_png_logo = false, $custom_upload_id = 0 ) {
        $svg = self::build_svg_logo( $site_name, $style, $accent, $ink, $icon_key );
        update_option( 'uask_generated_logo_svg', $svg );

        $custom_upload_id = absint( $custom_upload_id );
        if ( $custom_upload_id > 0 && get_post( $custom_upload_id ) ) {
            set_theme_mod( 'custom_logo', $custom_upload_id );
        } elseif ( $use_png_logo && '' !== $wordmark_b64 ) {
            $old_logo = (int) get_option( 'uask_brand_logo_id', 0 );
            if ( $old_logo > 0 ) {
                wp_delete_attachment( $old_logo, true );
            }
            $logo_id = self::save_base64_png_to_media( $wordmark_b64, 'logo-' . sanitize_title( $site_name ) . '.png', $site_name . ' Logo' );
            if ( $logo_id ) {
                update_option( 'uask_brand_logo_id', $logo_id );
                set_theme_mod( 'custom_logo', $logo_id );
            }
        } elseif ( ! $use_png_logo ) {
            $cur_logo = (int) get_theme_mod( 'custom_logo', 0 );
            $gen_logo = (int) get_option( 'uask_brand_logo_id', 0 );
            if ( $cur_logo > 0 && $gen_logo > 0 && $cur_logo === $gen_logo ) {
                remove_theme_mod( 'custom_logo' );
            }
        }

        if ( '' !== $favicon_b64 ) {
            $old_fav = (int) get_option( 'uask_brand_favicon_id', 0 );
            if ( $old_fav > 0 ) {
                wp_delete_attachment( $old_fav, true );
            }
            $fav_id = self::save_base64_png_to_media( $favicon_b64, 'site-icon-' . sanitize_title( $site_name ) . '.png', $site_name . ' Site Icon' );
            if ( $fav_id ) {
                update_option( 'uask_brand_favicon_id', $fav_id );
                update_option( 'site_icon', $fav_id );
                return $fav_id;
            }
        }

        // Geometric vector-style GD fallback if browser canvas PNG was unavailable.
        if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'imagepng' ) ) {
            return false;
        }

        $size = 512;
        $img  = imagecreatetruecolor( $size, $size );
        if ( ! $img ) {
            return false;
        }

        $rgb     = self::hex_to_rgb( $accent );
        $ink_rgb = self::hex_to_rgb( $ink );
        $bg      = imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] );
        $band    = imagecolorallocate( $img, $ink_rgb[0], $ink_rgb[1], $ink_rgb[2] );
        $white   = imagecolorallocate( $img, 255, 255, 255 );

        imagefilledrectangle( $img, 0, 0, $size, $size, $bg );
        imagefilledrectangle( $img, 0, 408, $size, $size, $band );
        imagefilledrectangle( $img, 140, 120, 372, 164, $white );
        imagefilledrectangle( $img, 140, 200, 320, 244, $white );
        imagefilledrectangle( $img, 140, 280, 260, 324, $white );

        ob_start();
        imagepng( $img );
        $png_bytes = ob_get_clean();
        imagedestroy( $img );

        if ( empty( $png_bytes ) ) {
            return false;
        }

        $fav_id = self::insert_png_bytes( $png_bytes, 'site-icon-' . sanitize_title( $site_name ) . '.png', $site_name . ' Site Icon' );
        if ( $fav_id ) {
            update_option( 'uask_brand_favicon_id', $fav_id );
            update_option( 'site_icon', $fav_id );
        }
        return $fav_id;
    }

    /**
     * Validate and save a base64 PNG data URL safely to Media Library.
     */
    private static function save_base64_png_to_media( $data_uri, $filename, $title ) {
        $data_uri = trim( (string) $data_uri );
        if ( 0 !== strpos( $data_uri, 'data:image/png;base64,' ) ) {
            return false;
        }
        $raw = base64_decode( substr( $data_uri, 22 ), true );
        if ( false === $raw || strlen( $raw ) < 64 || strlen( $raw ) > 524288 ) {
            return false;
        }
        if ( function_exists( 'getimagesizefromstring' ) ) {
            $info = @getimagesizefromstring( $raw );
            if ( empty( $info['mime'] ) || 'image/png' !== $info['mime'] ) {
                return false;
            }
        }
        return self::insert_png_bytes( $raw, $filename, $title );
    }

    /**
     * Write verified PNG bytes into WordPress uploads and create attachment record.
     */
    private static function insert_png_bytes( $png_bytes, $filename, $title ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $upload = wp_upload_bits( $filename, null, $png_bytes );
        if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
            return false;
        }

        $attach_id = wp_insert_attachment(
            array(
                'post_mime_type' => 'image/png',
                'post_title'     => sanitize_text_field( $title ),
                'post_content'   => '',
                'post_status'    => 'inherit',
            ),
            $upload['file']
        );

        if ( is_wp_error( $attach_id ) || ! $attach_id ) {
            return false;
        }

        $meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
        wp_update_attachment_metadata( $attach_id, $meta );
        return (int) $attach_id;
    }

    /**
     * Extract clean 1-2 uppercase initials from site title.
     */
    public static function extract_initials( $name ) {
        $words = preg_split( '/\s+/', trim( (string) $name ) );
        $clean = '';
        if ( is_array( $words ) && count( $words ) >= 2 ) {
            $first = preg_replace( '/[^A-Za-z0-9]/', '', $words[0] );
            $sec   = preg_replace( '/[^A-Za-z0-9]/', '', $words[1] );
            $clean = substr( $first, 0, 1 ) . substr( $sec, 0, 1 );
        }
        if ( '' === $clean ) {
            $clean = substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) $name ), 0, 2 );
        }
        $clean = strtoupper( $clean );
        return '' !== $clean ? $clean : 'AP';
    }

    /**
     * Convert hex color string to RGB tuple.
     */
    private static function hex_to_rgb( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( 3 === strlen( $hex ) ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( 6 !== strlen( $hex ) ) {
            return array( 29, 78, 216 );
        }
        return array(
            hexdec( substr( $hex, 0, 2 ) ),
            hexdec( substr( $hex, 2, 2 ) ),
            hexdec( substr( $hex, 4, 2 ) ),
        );
    }
}
