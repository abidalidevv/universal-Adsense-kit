<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Curated high-contrast AA-compliant color palettes.
 */
function ap_get_palettes() {
    return array(
        'ocean-editorial' => array(
            'label'       => 'Ocean Editorial (Navy & Blue)',
            'accent'      => '#1d4ed8',
            'accent_hover'=> '#1e40af',
            'accent_soft' => '#eff6ff',
            'surface'     => '#f8fafc',
            'ink'         => '#0f172a',
            'footer_bg'   => '#0f172a',
        ),
        'emerald-trust' => array(
            'label'       => 'Emerald Trust (Forest & Slate)',
            'accent'      => '#047857',
            'accent_hover'=> '#065f46',
            'accent_soft' => '#ecfdf5',
            'surface'     => '#f8fafc',
            'ink'         => '#111827',
            'footer_bg'   => '#064e3b',
        ),
        'burgundy-classic' => array(
            'label'       => 'Classic Burgundy (Editorial Print)',
            'accent'      => '#9f1239',
            'accent_hover'=> '#881337',
            'accent_soft' => '#fff1f2',
            'surface'     => '#fafaf9',
            'ink'         => '#1c1917',
            'footer_bg'   => '#1c1917',
        ),
        'indigo-tech' => array(
            'label'       => 'Indigo Tech (Modern Digital)',
            'accent'      => '#4338ca',
            'accent_hover'=> '#3730a3',
            'accent_soft' => '#eef2ff',
            'surface'     => '#f8fafc',
            'ink'         => '#0f172a',
            'footer_bg'   => '#1e1b4b',
        ),
        'amber-warm' => array(
            'label'       => 'Warm Amber (Charcoal & Gold)',
            'accent'      => '#b45309',
            'accent_hover'=> '#92400e',
            'accent_soft' => '#fffbeb',
            'surface'     => '#fafaf9',
            'ink'         => '#18181b',
            'footer_bg'   => '#18181b',
        ),
        'teal-modern' => array(
            'label'       => 'Teal Modern (Crisp & Calm)',
            'accent'      => '#0f766e',
            'accent_hover'=> '#115e59',
            'accent_soft' => '#f0fdfa',
            'surface'     => '#f8fafc',
            'ink'         => '#0f172a',
            'footer_bg'   => '#134e4a',
        ),
    );
}

/**
 * Zero-request system font stacks for 0ms font load and 0 CLS.
 */
function ap_get_font_presets() {
    return array(
        'modern-sans' => array(
            'label' => 'Modern System Sans (Fastest UI)',
            'head'  => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif',
            'body'  => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif',
        ),
        'editorial-serif' => array(
            'label' => 'Editorial Serif Headings + Clean Sans Body',
            'head'  => 'Georgia, "Times New Roman", Times, serif',
            'body'  => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif',
        ),
        'clean-humanist' => array(
            'label' => 'Clean Humanist Publishing Stack',
            'head'  => '"Trebuchet MS", "Segoe UI", system-ui, -apple-system, sans-serif',
            'body'  => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
        ),
    );
}

/**
 * Curated Visual Skins.
 */
function ap_get_visual_skins() {
    return array(
        'clean-editorial'   => 'Clean Editorial (Default Balanced)',
        'dark-newsroom'     => 'Dark Header Newsroom (Sharp & Authoritative)',
        'soft-minimal'      => 'Soft Minimal Blog (Floating Cards & Pill UI)',
        'broadsheet-print'  => 'Broadsheet Print (Classic Editorial Dividers)',
        'modern-portal'     => 'Modern Tech Portal (Top Accent & Glow)',
        'compact-digest'    => 'Compact Digest (Left Sidebar Flip)',
    );
}

/**
 * 15 Modern Editorial, Newsroom & SaaS Header Presets (zero icon-font bloat, off-canvas drawer ready).
 */
function ap_get_header_presets() {
    return array(
        'newsfy-topbar'       => 'Newsfy Accent Topbar + Pill CTA',
        'newsfy-slim'         => 'Newsfy Slim 4px Accent + Drawer',
        'saas-cta'            => 'Modern SaaS Centered + CTA Button',
        'coney-circle'        => 'Coney Editorial + Circle Search',
        'broadsheet-masthead' => 'Classic Centered Masthead + Inline Search',
        'floating-pill'       => 'Floating Rounded Accent Nav Pill',
        'accent-strip'        => 'Vibrant Gradient Full-Width Nav Bar',
        'dark-nav'            => 'Dark Newsroom Nav Bar + Dividers',
        'light-date'          => 'Light Date Utility Bar + Clean Nav',
        'modern-ticker'       => 'Dark Navy Bar + Top Posts Ticker',
        'vivid-full'          => 'Solid Accent Full Bar + Active Box',
        'dark-masthead-bar'   => 'Dark Top Masthead + Accent Nav + Ticker',
        'colored-band'        => 'Colored Centered Header + White CTA Nav',
        'insider-split'       => 'Business Split Masthead + Sub-Date Row',
        'search-bar-split'    => 'Always-On Header Search + Dual Split Nav',
    );
}

/**
 * Normalize legacy header keys cleanly.
 */
function ap_normalize_header_style( $raw ) {
    $legacy = array(
        'left-inline' => 'newsfy-topbar',
        'centered'    => 'broadsheet-masthead',
        'minimal'     => 'newsfy-slim',
    );
    if ( isset( $legacy[ $raw ] ) ) {
        return $legacy[ $raw ];
    }
    $presets = ap_get_header_presets();
    return isset( $presets[ $raw ] ) ? $raw : 'newsfy-topbar';
}

/**
 * 12 Modern Light, Dark, Split & Multi-Column Footer Presets.
 */
function ap_get_footer_presets() {
    return array(
        'kicker-dark'        => 'Kicker Matte Black Editorial',
        'soledad-5col'       => 'Magazine Multi-Col + Mini Thumb Grid',
        'split-contrast'     => 'Split White-Black-White 3-Panel',
        'editorial-white'    => 'White 4-Col Pinstripe Rules',
        'warm-card'          => 'Warm Boxed Card + Latest Strip',
        'dark-overlay'       => 'Dark Portal + Search Bar & Pill Headings',
        'newsroom-3col'      => 'Charcoal 3-Col Picks & Category Counts',
        'central-mega'       => 'BBC/Central Matte Black Mega Grid',
        'navy-corporate'     => 'Navy 4-Col Corporate Portal',
        'maktub-light'       => 'Maktub Light Accent-Line + Author Card',
        'charcoal-editorial' => 'Charcoal Author Wrap + Spotlight',
        'veen-dot-light'     => 'Veen Minimal White Accent-Dot',
    );
}

/**
 * Normalize legacy footer keys cleanly.
 */
function ap_normalize_footer_style( $raw ) {
    $legacy = array(
        'three-col' => 'kicker-dark',
        'two-col'   => 'editorial-white',
        'centered'  => 'veen-dot-light',
    );
    if ( isset( $legacy[ $raw ] ) ) {
        return $legacy[ $raw ];
    }
    $presets = ap_get_footer_presets();
    return isset( $presets[ $raw ] ) ? $raw : 'kicker-dark';
}

/**
 * Retrieve active design configuration merged with defaults.
 */
function ap_get_design_settings() {
    $defaults = array(
        'design_skin'          => 'clean-editorial',
        'home_layout'          => 'magazine',
        'header_style'         => 'newsfy-topbar',
        'sticky_header'        => 0,
        'show_header_tagline'  => 0,
        'palette'              => 'ocean-editorial',
        'custom_accent'        => '',
        'font_preset'          => 'modern-sans',
        'card_style'           => 'elevated',
        'aspect_ratio'         => '16 / 9',
        'footer_style'         => 'kicker-dark',
        'show_hero'            => 0,
        'hero_eyebrow'         => 'Independent Guides & Insights',
        'hero_heading'         => '',
        'hero_subtext'         => '',
        'auto_hide_empty_cats' => 1,
        'thin_cat_threshold'   => 3,
        'show_breadcrumbs'     => 1,
        'show_toc'             => 1,
        'show_author_box'      => 1,
        'show_related_posts'   => 1,
        'show_share_links'     => 1,
        'cookie_notice'        => 0,
        'use_google_cmp'       => 1,
    );

    $stored = get_option( 'uask_design_settings', array() );
    if ( ! is_array( $stored ) ) {
        $stored = array();
    }

    $mods = array(
        'design_skin'         => get_theme_mod( 'ap_design_skin', '' ),
        'home_layout'         => get_theme_mod( 'ap_home_layout', '' ),
        'header_style'        => get_theme_mod( 'ap_header_style', '' ),
        'palette'             => get_theme_mod( 'ap_palette', '' ),
        'font_preset'         => get_theme_mod( 'ap_font_preset', '' ),
        'card_style'          => get_theme_mod( 'ap_card_style', '' ),
        'footer_style'        => get_theme_mod( 'ap_footer_style', '' ),
        'sticky_header'       => get_theme_mod( 'ap_sticky_header', '' ),
        'show_header_tagline' => get_theme_mod( 'ap_show_header_tagline', '' ),
    );

    $merged = wp_parse_args( $stored, $defaults );
    foreach ( $mods as $k => $v ) {
        if ( '' !== $v && null !== $v && ! array_key_exists( $k, $stored ) ) {
            $merged[ $k ] = $v;
        }
    }

    $merged['header_style']  = ap_normalize_header_style( $merged['header_style'] );
    $merged['footer_style']  = ap_normalize_footer_style( $merged['footer_style'] );
    // Legacy v2.0 upgrades may still have cookie_notice => 1 in uask_design_settings; always defer to Official Google AdSense CMP.
    $merged['cookie_notice']       = 0;
    $merged['use_google_cmp']      = 1;
    $merged['thin_cat_threshold']  = max( 2, min( 6, (int) ( $merged['thin_cat_threshold'] ?? 3 ) ) );

    return $merged;
}

/**
 * Convert a hex color (#rrggbb) into [R, G, B] integers cleanly.
 *
 * @param string $hex Hex color string.
 * @return array
 */
function ap_hex_to_rgb( $hex ) {
    $hex = ltrim( (string) sanitize_hex_color( $hex ), '#' );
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

/**
 * Format [R, G, B] values as lowercase #rrggbb hex string.
 */
function ap_rgb_to_hex( $r, $g, $b ) {
    return sprintf(
        '#%02x%02x%02x',
        max( 0, min( 255, (int) round( $r ) ) ),
        max( 0, min( 255, (int) round( $g ) ) ),
        max( 0, min( 255, (int) round( $b ) ) )
    );
}

/**
 * Compute WCAG 2.1 contrast ratio against crisp #ffffff foreground text.
 */
function ap_contrast_ratio_white( $hex ) {
    $rgb  = ap_hex_to_rgb( $hex );
    $chan = array();
    foreach ( $rgb as $v ) {
        $c      = $v / 255;
        $chan[] = ( $c <= 0.03928 ) ? ( $c / 12.92 ) : pow( ( $c + 0.055 ) / 1.055, 2.4 );
    }
    $lum = 0.2126 * $chan[0] + 0.7152 * $chan[1] + 0.0722 * $chan[2];
    return 1.05 / ( $lum + 0.05 );
}

/**
 * Automatically darken an accent color until white foreground text achieves >= 4.5:1 AA contrast.
 */
function ap_ensure_aa_accent( $hex ) {
    $hex = sanitize_hex_color( $hex ) ?: '#1d4ed8';
    $rgb = ap_hex_to_rgb( $hex );
    for ( $i = 0; $i < 32; $i++ ) {
        $cand = ap_rgb_to_hex( $rgb[0], $rgb[1], $rgb[2] );
        if ( ap_contrast_ratio_white( $cand ) >= 4.5 ) {
            return $cand;
        }
        $rgb[0] *= 0.90;
        $rgb[1] *= 0.90;
        $rgb[2] *= 0.90;
    }
    return '#1e293b';
}

/**
 * Darken a hex color by a relative ratio for hover states.
 */
function ap_darken_hex( $hex, $ratio = 0.18 ) {
    $rgb  = ap_hex_to_rgb( $hex );
    $mult = max( 0.1, min( 1.0, 1 - (float) $ratio ) );
    return ap_rgb_to_hex( $rgb[0] * $mult, $rgb[1] * $mult, $rgb[2] * $mult );
}

/**
 * Mix a hex color toward white for soft subtle badge/surface backgrounds.
 */
function ap_tint_hex( $hex, $white_mix = 0.90 ) {
    $rgb = ap_hex_to_rgb( $hex );
    $m   = max( 0.0, min( 0.98, (float) $white_mix ) );
    return ap_rgb_to_hex(
        $rgb[0] + ( 255 - $rgb[0] ) * $m,
        $rgb[1] + ( 255 - $rgb[1] ) * $m,
        $rgb[2] + ( 255 - $rgb[2] ) * $m
    );
}

/**
 * Generate tiny inline CSS variables based on selected design fingerprint.
 */
function ap_build_dynamic_css() {
    $d        = ap_get_design_settings();
    $palettes = ap_get_palettes();
    $fonts    = ap_get_font_presets();

    $palette_key = isset( $palettes[ $d['palette'] ] ) ? $d['palette'] : 'ocean-editorial';
    $p           = $palettes[ $palette_key ];

    $custom_hex   = ! empty( $d['custom_accent'] ) ? sanitize_hex_color( $d['custom_accent'] ) : '';
    if ( $custom_hex ) {
        $accent       = ap_ensure_aa_accent( $custom_hex );
        $accent_hover = ap_darken_hex( $accent, 0.18 );
        $accent_soft  = ap_tint_hex( $accent, 0.90 );
    } else {
        $accent       = $p['accent'];
        $accent_hover = $p['accent_hover'];
        $accent_soft  = $p['accent_soft'];
    }

    $font_key = isset( $fonts[ $d['font_preset'] ] ) ? $d['font_preset'] : 'modern-sans';
    $f        = $fonts[ $font_key ];

    $allowed_ratios = array( '16 / 9', '4 / 3', '3 / 2' );
    $ratio          = in_array( $d['aspect_ratio'], $allowed_ratios, true ) ? $d['aspect_ratio'] : '16 / 9';

    return sprintf(
        ':root{--ap-accent:%s;--ap-accent-hover:%s;--ap-accent-soft:%s;--ap-surface:%s;--ap-ink:%s;--ap-footer-bg:%s;--ap-font-head:%s;--ap-font-body:%s;--ap-ratio:%s;}',
        esc_attr( $accent ),
        esc_attr( $accent_hover ),
        esc_attr( $accent_soft ),
        esc_attr( $p['surface'] ),
        esc_attr( $p['ink'] ),
        esc_attr( $p['footer_bg'] ),
        $f['head'],
        $f['body'],
        esc_attr( $ratio )
    );
}

/**
 * Attach active Visual Skin class to <body>.
 */
function ap_body_skin_class( $classes ) {
    $d     = ap_get_design_settings();
    $skins = ap_get_visual_skins();
    $skin  = isset( $skins[ $d['design_skin'] ] ) ? $d['design_skin'] : 'clean-editorial';
    $classes[] = 'ap-skin-' . $skin;
    $classes[] = 'ap-hdr-body-' . $d['header_style'];
    return $classes;
}
add_filter( 'body_class', 'ap_body_skin_class' );
