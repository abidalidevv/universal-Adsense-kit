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

    const WM_OPT = 'uask_watermark_settings';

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
     * Build an accessible, zero-JS, zero-raw-SVG HTML/CSS horizontal bar chart with data table.
     * Survives Stage 3 plugin cleanup intact. Rejects missing or non-numeric series.
     *
     * @param array $spec Keys: title, unit, source, date, region, takeaway, rows ([['label'=>'','value'=>12],...]).
     * @return array|WP_Error Keys: html, total, max, row_count.
     */
    public static function build_chart_html( $spec ) {
        $spec     = is_array( $spec ) ? $spec : array();
        $title    = sanitize_text_field( (string) ( $spec['title'] ?? '' ) );
        $unit     = sanitize_text_field( (string) ( $spec['unit'] ?? '' ) );
        $source   = sanitize_text_field( (string) ( $spec['source'] ?? '' ) );
        $date     = sanitize_text_field( (string) ( $spec['date'] ?? '' ) );
        $region   = sanitize_text_field( (string) ( $spec['region'] ?? '' ) );
        $takeaway = sanitize_text_field( (string) ( $spec['takeaway'] ?? '' ) );
        $raw_rows = (array) ( $spec['rows'] ?? array() );

        $rows  = array();
        $max   = 0.0;
        $total = 0.0;
        foreach ( $raw_rows as $r ) {
            if ( ! is_array( $r ) || ! isset( $r['label'], $r['value'] ) || ! is_numeric( $r['value'] ) ) {
                continue;
            }
            $lbl = trim( sanitize_text_field( (string) $r['label'] ) );
            $val = (float) $r['value'];
            if ( '' === $lbl || ! is_finite( $val ) || $val < 0 ) {
                continue;
            }
            $rows[] = array( 'label' => $lbl, 'value' => $val );
            $total += $val;
            if ( $val > $max ) {
                $max = $val;
            }
        }
        if ( count( $rows ) < 2 || $max <= 0 ) {
            return new WP_Error( 'uask_chart_data', 'Not enough positive numeric data for a chart — use a structured table or text steps instead.' );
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

        $bars = '';
        $trows = '';
        foreach ( $rows as $row ) {
            $pct = round( ( $row['value'] / $max ) * 100, 1 );
            $fmt = rtrim( rtrim( number_format( $row['value'], 2, '.', ',' ), '0' ), '.' ) . ( '' !== $unit ? ' ' . $unit : '' );
            $bars .= '<div class="uask-chart-row">'
                . '<span class="uask-chart-label">' . esc_html( $row['label'] ) . '</span>'
                . '<span class="uask-chart-track" aria-hidden="true"><span class="uask-chart-fill" style="width:' . esc_attr( (string) $pct ) . '%;"></span></span>'
                . '<span class="uask-chart-val">' . esc_html( $fmt ) . '</span>'
                . '</div>';
            $trows .= '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th><td>' . esc_html( $fmt ) . '</td></tr>';
        }

        $html = '<figure class="uask-chart" role="group" aria-label="' . esc_attr( $title ) . '">'
            . '<figcaption class="uask-chart-title"><strong>' . esc_html( $title ) . '</strong>'
            . ( '' !== $takeaway ? '<span class="uask-chart-takeaway">' . esc_html( $takeaway ) . '</span>' : '' )
            . '</figcaption>'
            . '<div class="uask-chart-bars">' . $bars . '</div>'
            . '<details class="uask-chart-data"><summary>View data table</summary>'
            . '<table><thead><tr><th scope="col">Item</th><th scope="col">Value</th></tr></thead><tbody>' . $trows . '</tbody></table>'
            . '</details>'
            . ( ! empty( $meta_parts ) ? '<div class="uask-chart-meta">' . esc_html( implode( ' · ', $meta_parts ) ) . '</div>' : '' )
            . '</figure>';

        return array(
            'html'      => $html,
            'total'     => round( $total, 2 ),
            'max'       => round( $max, 2 ),
            'row_count' => count( $rows ),
        );
    }
}
