<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Curated high-contrast AA-compliant color palettes (16 total; original 6 IDs preserved).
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
        'botanical-sage' => array(
            'label'       => 'Botanical Sage (Garden & Earth)',
            'accent'      => '#3f6212',
            'accent_hover'=> '#365314',
            'accent_soft' => '#f7fee7',
            'surface'     => '#fafaf5',
            'ink'         => '#1a2e05',
            'footer_bg'   => '#1a2e05',
        ),
        'terracotta-kitchen' => array(
            'label'       => 'Terracotta Kitchen (Warm Recipe)',
            'accent'      => '#9a3412',
            'accent_hover'=> '#7c2d12',
            'accent_soft' => '#fff7ed',
            'surface'     => '#fdfaf7',
            'ink'         => '#1c1917',
            'footer_bg'   => '#292524',
        ),
        'slate-devtools' => array(
            'label'       => 'Slate DevTools (Technical Guide)',
            'accent'      => '#334155',
            'accent_hover'=> '#1e293b',
            'accent_soft' => '#f1f5f9',
            'surface'     => '#f8fafc',
            'ink'         => '#0f172a',
            'footer_bg'   => '#0f172a',
        ),
        'espresso-journal' => array(
            'label'       => 'Espresso Journal (Warm Print)',
            'accent'      => '#78350f',
            'accent_hover'=> '#5c280b',
            'accent_soft' => '#fefce8',
            'surface'     => '#fcfbf7',
            'ink'         => '#271e18',
            'footer_bg'   => '#271e18',
        ),
        'nordic-cobalt' => array(
            'label'       => 'Nordic Cobalt (Crisp Newsroom)',
            'accent'      => '#1e40af',
            'accent_hover'=> '#1e3a8a',
            'accent_soft' => '#eff6ff',
            'surface'     => '#f9fafb',
            'ink'         => '#111827',
            'footer_bg'   => '#111827',
        ),
        'olive-garden' => array(
            'label'       => 'Olive Canopy (Natural Outdoors)',
            'accent'      => '#4d7c0f',
            'accent_hover'=> '#3f6212',
            'accent_soft' => '#f4fce3',
            'surface'     => '#fafcf7',
            'ink'         => '#1e2918',
            'footer_bg'   => '#1f2d16',
        ),
        'plum-editorial' => array(
            'label'       => 'Plum Editorial (Culture & Study)',
            'accent'      => '#6b21a8',
            'accent_hover'=> '#581c87',
            'accent_soft' => '#faf5ff',
            'surface'     => '#fbfafd',
            'ink'         => '#1f162a',
            'footer_bg'   => '#2e1065',
        ),
        'crimson-review' => array(
            'label'       => 'Crimson Review (Consumer Tests)',
            'accent'      => '#b91c1c',
            'accent_hover'=> '#991b1b',
            'accent_soft' => '#fef2f2',
            'surface'     => '#fafafa',
            'ink'         => '#18181b',
            'footer_bg'   => '#18181b',
        ),
        'pacific-travel' => array(
            'label'       => 'Pacific Travel (Coastal Atlas)',
            'accent'      => '#0369a1',
            'accent_hover'=> '#075985',
            'accent_soft' => '#f0f9ff',
            'surface'     => '#f8fbfe',
            'ink'         => '#0c2233',
            'footer_bg'   => '#0c4a6e',
        ),
        'charcoal-finance' => array(
            'label'       => 'Charcoal Finance (Quiet Ledger)',
            'accent'      => '#166534',
            'accent_hover'=> '#14532d',
            'accent_soft' => '#f0fdf4',
            'surface'     => '#f8fafc',
            'ink'         => '#111827',
            'footer_bg'   => '#0f172a',
        ),
    );
}

/**
 * 9 Zero-request system font stacks for 0ms font load, 0 CLS, and distinct reading voices.
 * No external font CDNs are loaded by default.
 */
function ap_get_font_presets() {
    return array(
        'modern-sans' => array(
            'label'       => 'Modern System Sans (Fastest UI)',
            'head'        => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif',
            'body'        => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif',
            'line_height' => '1.70',
        ),
        'editorial-serif' => array(
            'label'       => 'Editorial Serif Headings + Sans Body',
            'head'        => 'Georgia, "Times New Roman", Times, serif',
            'body'        => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif',
            'line_height' => '1.72',
        ),
        'clean-humanist' => array(
            'label'       => 'Clean Humanist Publishing Stack',
            'head'        => '"Trebuchet MS", "Segoe UI", system-ui, -apple-system, sans-serif',
            'body'        => '"Segoe UI", system-ui, -apple-system, Roboto, sans-serif',
            'line_height' => '1.74',
        ),
        'classic-book' => array(
            'label'       => 'Classic Book Serif (Longform Reading)',
            'head'        => 'Georgia, "Times New Roman", serif',
            'body'        => 'Georgia, "Palatino Linotype", "Book Antiqua", serif',
            'line_height' => '1.80',
        ),
        'literary-garamond' => array(
            'label'       => 'Literary Palatino (Warm Print Journal)',
            'head'        => '"Palatino Linotype", "Book Antiqua", Palatino, Georgia, serif',
            'body'        => '"Palatino Linotype", "Book Antiqua", Palatino, Georgia, serif',
            'line_height' => '1.82',
        ),
        'tech-mono-head' => array(
            'label'       => 'Tech Console Head + Crisp Sans Body',
            'head'        => 'ui-monospace, "Cascadia Code", "SFMono-Regular", Menlo, Consolas, monospace',
            'body'        => '"Segoe UI", system-ui, -apple-system, Roboto, sans-serif',
            'line_height' => '1.68',
        ),
        'newsroom-condensed' => array(
            'label'       => 'Newsroom Bold Head + Verdana Legible Body',
            'head'        => '"Arial Narrow", "Helvetica Neue", Arial, sans-serif',
            'body'        => 'Verdana, Geneva, "Segoe UI", sans-serif',
            'line_height' => '1.72',
        ),
        'calm-reading' => array(
            'label'       => 'Calm Accessible Reading (Wide Spacing)',
            'head'        => 'Verdana, "Segoe UI", Tahoma, sans-serif',
            'body'        => 'Tahoma, Verdana, "Segoe UI", sans-serif',
            'line_height' => '1.78',
        ),
        'rtl-naskh-editorial' => array(
            'label'       => 'Urdu / Arabic Script-First (System Naskh)',
            'head'        => '"Noto Naskh Arabic", "Geeza Pro", "Segoe UI", Tahoma, Arial, sans-serif',
            'body'        => '"Noto Naskh Arabic", "Geeza Pro", "Segoe UI", Tahoma, Arial, sans-serif',
            'line_height' => '1.98',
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
 * Single-article structural layout presets.
 */
function ap_get_article_layouts() {
    return array(
        'standard'         => 'Centered Editorial Column (Default)',
        'wide-hero'        => 'Wide Header & Lead Image + Narrow Body',
        'sidebar-right'    => 'Article + Right Editorial Sidebar',
        'sidebar-left'     => 'Left Editorial Sidebar + Article',
        'editorial-narrow' => 'Focused Longform Book Column',
        'split-header'     => 'Split Title / Lead Image Header',
    );
}

/**
 * Archive & Category layout presets.
 */
function ap_get_archive_layouts() {
    return array(
        'auto'     => 'Match Homepage Layout (Default)',
        'grid-2'   => '2-Column Grid',
        'grid-3'   => '3-Column Grid (Full Width)',
        'list'     => 'Horizontal Reading List',
        'magazine' => 'Lead Card + 2-Column Grid',
    );
}

/**
 * Reading-width presets (~60–75ch range for English prose).
 */
function ap_get_reading_widths() {
    return array(
        'narrow'      => array( 'label' => 'Narrow (~640px · ~60ch)',      'max' => '640px' ),
        'standard'    => array( 'label' => 'Standard (~760px · Default)',  'max' => '760px' ),
        'comfortable' => array( 'label' => 'Comfortable (~840px · Guides)','max' => '840px' ),
        'wide'        => array( 'label' => 'Wide (~940px · Tables/Code)',  'max' => '940px' ),
    );
}

/**
 * Flexible typography scale presets (mobile / desktop body sizes).
 */
function ap_get_type_scales() {
    return array(
        'compact'         => array( 'label' => 'Compact (16px / 17px)',         'mobile' => '16px', 'desktop' => '17px' ),
        'balanced'        => array( 'label' => 'Balanced (17px / 18px)',        'mobile' => '17px', 'desktop' => '18px' ),
        'generous'        => array( 'label' => 'Generous (17px / 19px)',        'mobile' => '17px', 'desktop' => '19px' ),
        'large-editorial' => array( 'label' => 'Large Editorial (18px / 20px)', 'mobile' => '18px', 'desktop' => '20px' ),
    );
}

/**
 * Card geometry presets.
 */
function ap_get_card_shapes() {
    return array(
        'rounded'    => array( 'label' => 'Rounded (14px Default)', 'radius' => '14px' ),
        'crisp'      => array( 'label' => 'Crisp Subtle (4px)',     'radius' => '4px' ),
        'sharp'      => array( 'label' => 'Sharp Print (0px)',      'radius' => '0px' ),
        'pill-media' => array( 'label' => 'Soft Pill (20px)',       'radius' => '20px' ),
    );
}

/**
 * Author box presentation styles.
 */
function ap_get_author_box_styles() {
    return array(
        'card'    => 'Bordered Card (Default)',
        'banner'  => 'Soft Accent Banner',
        'minimal' => 'Top Hairline Minimal',
        'split'   => 'Two-Column Editorial Bio',
    );
}

/**
 * Table of contents presentation styles.
 */
function ap_get_toc_styles() {
    return array(
        'box'     => 'Subtle Box (Default)',
        'rail'    => 'Left Accent Rail',
        'pills'   => 'Compact Jump Links',
        'minimal' => 'Borderless Hairline List',
    );
}

/**
 * Related posts presentation styles.
 */
function ap_get_related_styles() {
    return array(
        'grid-3'  => '3-Column Cards (Default)',
        'grid-2'  => '2-Column Cards',
        'list'    => 'Horizontal Reading List',
        'compact' => 'Compact Text Strip',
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
 * Coherent niche-aware design profile families (3 curated options per niche group).
 * Always keeps show_hero=0, cookie_notice=0, use_google_cmp=1.
 */
function ap_get_niche_design_profiles() {
    $common = array(
        'gardening' => array(
            array(
                'design_skin' => 'soft-minimal', 'home_layout' => 'magazine', 'article_layout' => 'sidebar-right',
                'archive_layout' => 'grid-2', 'header_style' => 'light-date', 'footer_style' => 'maktub-light',
                'palette' => 'botanical-sage', 'font_preset' => 'editorial-serif', 'card_style' => 'bordered',
                'card_shape' => 'rounded', 'reading_width' => 'comfortable', 'type_scale' => 'balanced',
                'author_box_style' => 'banner', 'toc_style' => 'rail', 'related_style' => 'grid-3', 'aspect_ratio' => '4 / 3',
            ),
            array(
                'design_skin' => 'clean-editorial', 'home_layout' => 'hub', 'article_layout' => 'editorial-narrow',
                'archive_layout' => 'list', 'header_style' => 'coney-circle', 'footer_style' => 'warm-card',
                'palette' => 'olive-garden', 'font_preset' => 'classic-book', 'card_style' => 'minimal',
                'card_shape' => 'crisp', 'reading_width' => 'standard', 'type_scale' => 'generous',
                'author_box_style' => 'split', 'toc_style' => 'minimal', 'related_style' => 'grid-2', 'aspect_ratio' => '3 / 2',
            ),
            array(
                'design_skin' => 'broadsheet-print', 'home_layout' => 'list', 'article_layout' => 'wide-hero',
                'archive_layout' => 'magazine', 'header_style' => 'broadsheet-masthead', 'footer_style' => 'editorial-white',
                'palette' => 'emerald-trust', 'font_preset' => 'literary-garamond', 'card_style' => 'bordered',
                'card_shape' => 'sharp', 'reading_width' => 'narrow', 'type_scale' => 'large-editorial',
                'author_box_style' => 'minimal', 'toc_style' => 'box', 'related_style' => 'list', 'aspect_ratio' => '4 / 3',
            ),
        ),
        'technology' => array(
            array(
                'design_skin' => 'modern-portal', 'home_layout' => 'grid', 'article_layout' => 'sidebar-left',
                'archive_layout' => 'grid-3', 'header_style' => 'search-bar-split', 'footer_style' => 'navy-corporate',
                'palette' => 'slate-devtools', 'font_preset' => 'tech-mono-head', 'card_style' => 'bordered',
                'card_shape' => 'crisp', 'reading_width' => 'wide', 'type_scale' => 'compact',
                'author_box_style' => 'card', 'toc_style' => 'rail', 'related_style' => 'grid-2', 'aspect_ratio' => '16 / 9',
            ),
            array(
                'design_skin' => 'dark-newsroom', 'home_layout' => 'magazine', 'article_layout' => 'split-header',
                'archive_layout' => 'list', 'header_style' => 'dark-nav', 'footer_style' => 'central-mega',
                'palette' => 'indigo-tech', 'font_preset' => 'modern-sans', 'card_style' => 'elevated',
                'card_shape' => 'crisp', 'reading_width' => 'comfortable', 'type_scale' => 'balanced',
                'author_box_style' => 'split', 'toc_style' => 'pills', 'related_style' => 'compact', 'aspect_ratio' => '16 / 9',
            ),
            array(
                'design_skin' => 'compact-digest', 'home_layout' => 'list', 'article_layout' => 'sidebar-right',
                'archive_layout' => 'grid-2', 'header_style' => 'saas-cta', 'footer_style' => 'kicker-dark',
                'palette' => 'nordic-cobalt', 'font_preset' => 'clean-humanist', 'card_style' => 'minimal',
                'card_shape' => 'rounded', 'reading_width' => 'comfortable', 'type_scale' => 'balanced',
                'author_box_style' => 'minimal', 'toc_style' => 'rail', 'related_style' => 'list', 'aspect_ratio' => '16 / 9',
            ),
        ),
        'food-cooking' => array(
            array(
                'design_skin' => 'soft-minimal', 'home_layout' => 'grid', 'article_layout' => 'split-header',
                'archive_layout' => 'grid-3', 'header_style' => 'floating-pill', 'footer_style' => 'warm-card',
                'palette' => 'terracotta-kitchen', 'font_preset' => 'editorial-serif', 'card_style' => 'elevated',
                'card_shape' => 'pill-media', 'reading_width' => 'standard', 'type_scale' => 'generous',
                'author_box_style' => 'banner', 'toc_style' => 'pills', 'related_style' => 'grid-3', 'aspect_ratio' => '4 / 3',
            ),
            array(
                'design_skin' => 'clean-editorial', 'home_layout' => 'hub', 'article_layout' => 'wide-hero',
                'archive_layout' => 'magazine', 'header_style' => 'broadsheet-masthead', 'footer_style' => 'veen-dot-light',
                'palette' => 'amber-warm', 'font_preset' => 'classic-book', 'card_style' => 'bordered',
                'card_shape' => 'rounded', 'reading_width' => 'narrow', 'type_scale' => 'generous',
                'author_box_style' => 'card', 'toc_style' => 'box', 'related_style' => 'grid-2', 'aspect_ratio' => '3 / 2',
            ),
            array(
                'design_skin' => 'broadsheet-print', 'home_layout' => 'magazine', 'article_layout' => 'editorial-narrow',
                'archive_layout' => 'grid-2', 'header_style' => 'coney-circle', 'footer_style' => 'maktub-light',
                'palette' => 'espresso-journal', 'font_preset' => 'literary-garamond', 'card_style' => 'minimal',
                'card_shape' => 'crisp', 'reading_width' => 'standard', 'type_scale' => 'large-editorial',
                'author_box_style' => 'split', 'toc_style' => 'minimal', 'related_style' => 'grid-3', 'aspect_ratio' => '4 / 3',
            ),
        ),
        'travel' => array(
            array(
                'design_skin' => 'soft-minimal', 'home_layout' => 'hub', 'article_layout' => 'wide-hero',
                'archive_layout' => 'grid-3', 'header_style' => 'colored-band', 'footer_style' => 'soledad-5col',
                'palette' => 'pacific-travel', 'font_preset' => 'clean-humanist', 'card_style' => 'elevated',
                'card_shape' => 'pill-media', 'reading_width' => 'comfortable', 'type_scale' => 'generous',
                'author_box_style' => 'banner', 'toc_style' => 'pills', 'related_style' => 'grid-3', 'aspect_ratio' => '3 / 2',
            ),
            array(
                'design_skin' => 'clean-editorial', 'home_layout' => 'magazine', 'article_layout' => 'split-header',
                'archive_layout' => 'magazine', 'header_style' => 'insider-split', 'footer_style' => 'charcoal-editorial',
                'palette' => 'teal-modern', 'font_preset' => 'editorial-serif', 'card_style' => 'bordered',
                'card_shape' => 'rounded', 'reading_width' => 'standard', 'type_scale' => 'balanced',
                'author_box_style' => 'split', 'toc_style' => 'rail', 'related_style' => 'grid-2', 'aspect_ratio' => '16 / 9',
            ),
            array(
                'design_skin' => 'broadsheet-print', 'home_layout' => 'list', 'article_layout' => 'editorial-narrow',
                'archive_layout' => 'list', 'header_style' => 'newsfy-slim', 'footer_style' => 'veen-dot-light',
                'palette' => 'espresso-journal', 'font_preset' => 'classic-book', 'card_style' => 'minimal',
                'card_shape' => 'crisp', 'reading_width' => 'narrow', 'type_scale' => 'large-editorial',
                'author_box_style' => 'minimal', 'toc_style' => 'minimal', 'related_style' => 'list', 'aspect_ratio' => '3 / 2',
            ),
        ),
        'finance' => array(
            array(
                'design_skin' => 'broadsheet-print', 'home_layout' => 'list', 'article_layout' => 'sidebar-right',
                'archive_layout' => 'list', 'header_style' => 'insider-split', 'footer_style' => 'navy-corporate',
                'palette' => 'charcoal-finance', 'font_preset' => 'newsroom-condensed', 'card_style' => 'bordered',
                'card_shape' => 'sharp', 'reading_width' => 'comfortable', 'type_scale' => 'balanced',
                'author_box_style' => 'card', 'toc_style' => 'rail', 'related_style' => 'compact', 'aspect_ratio' => '16 / 9',
            ),
            array(
                'design_skin' => 'dark-newsroom', 'home_layout' => 'magazine', 'article_layout' => 'sidebar-left',
                'archive_layout' => 'grid-2', 'header_style' => 'dark-masthead-bar', 'footer_style' => 'newsroom-3col',
                'palette' => 'nordic-cobalt', 'font_preset' => 'editorial-serif', 'card_style' => 'minimal',
                'card_shape' => 'crisp', 'reading_width' => 'standard', 'type_scale' => 'balanced',
                'author_box_style' => 'split', 'toc_style' => 'box', 'related_style' => 'list', 'aspect_ratio' => '16 / 9',
            ),
            array(
                'design_skin' => 'compact-digest', 'home_layout' => 'grid', 'article_layout' => 'editorial-narrow',
                'archive_layout' => 'grid-3', 'header_style' => 'newsfy-slim', 'footer_style' => 'split-contrast',
                'palette' => 'slate-devtools', 'font_preset' => 'calm-reading', 'card_style' => 'bordered',
                'card_shape' => 'crisp', 'reading_width' => 'standard', 'type_scale' => 'generous',
                'author_box_style' => 'minimal', 'toc_style' => 'rail', 'related_style' => 'grid-2', 'aspect_ratio' => '4 / 3',
            ),
        ),
        'default' => array(
            array(
                'design_skin' => 'clean-editorial', 'home_layout' => 'magazine', 'article_layout' => 'standard',
                'archive_layout' => 'grid-2', 'header_style' => 'newsfy-topbar', 'footer_style' => 'kicker-dark',
                'palette' => 'ocean-editorial', 'font_preset' => 'editorial-serif', 'card_style' => 'elevated',
                'card_shape' => 'rounded', 'reading_width' => 'standard', 'type_scale' => 'balanced',
                'author_box_style' => 'card', 'toc_style' => 'box', 'related_style' => 'grid-3', 'aspect_ratio' => '16 / 9',
            ),
            array(
                'design_skin' => 'soft-minimal', 'home_layout' => 'grid', 'article_layout' => 'split-header',
                'archive_layout' => 'grid-3', 'header_style' => 'saas-cta', 'footer_style' => 'editorial-white',
                'palette' => 'plum-editorial', 'font_preset' => 'clean-humanist', 'card_style' => 'bordered',
                'card_shape' => 'pill-media', 'reading_width' => 'comfortable', 'type_scale' => 'generous',
                'author_box_style' => 'banner', 'toc_style' => 'pills', 'related_style' => 'grid-2', 'aspect_ratio' => '3 / 2',
            ),
            array(
                'design_skin' => 'broadsheet-print', 'home_layout' => 'list', 'article_layout' => 'sidebar-right',
                'archive_layout' => 'list', 'header_style' => 'broadsheet-masthead', 'footer_style' => 'split-contrast',
                'palette' => 'crimson-review', 'font_preset' => 'classic-book', 'card_style' => 'minimal',
                'card_shape' => 'sharp', 'reading_width' => 'narrow', 'type_scale' => 'large-editorial',
                'author_box_style' => 'split', 'toc_style' => 'rail', 'related_style' => 'list', 'aspect_ratio' => '4 / 3',
            ),
        ),
    );
    $common['food']             = $common['food-cooking'];
    $common['recipes']          = $common['food-cooking'];
    $common['tech']             = $common['technology'];
    $common['home-improvement'] = $common['gardening'];
    $common['home']             = $common['gardening'];
    $common['pets']             = $common['gardening'];
    $common['business']         = $common['finance'];
    $common['education']        = $common['default'];
    $common['health']           = $common['default'];
    $common['health-wellness']  = $common['default'];
    $common['product-reviews']  = $common['technology'];
    return $common;
}

/**
 * Deterministically recommend a coherent design profile for a domain + niche + language.
 * Different domains get varied palettes, font stacks, layouts, widths, and card shapes;
 * the same domain + variant always returns the same deterministic profile.
 *
 * @param string $niche   Niche key.
 * @param string $seed    Domain or site name seed.
 * @param string $lang    Language code (e.g. en, ur, ar, de).
 * @param int    $variant Option index (0, 1, 2).
 * @return array
 */
function ap_recommend_design_for_niche( $niche = 'default', $seed = '', $lang = 'en', $variant = -1 ) {
    $profiles = ap_get_niche_design_profiles();
    $nkey     = sanitize_key( (string) $niche );
    $set      = $profiles[ $nkey ] ?? $profiles['default'];
    $seed_str = strtolower( trim( (string) $seed ) );
    $hash     = '' !== $seed_str ? (int) sprintf( '%u', crc32( $seed_str . '|' . $nkey ) ) : 0;
    $idx      = ( $variant >= 0 ) ? ( (int) $variant % count( $set ) ) : ( $hash % count( $set ) );
    $pick     = $set[ $idx ];

    // Rotate compatible palette/font/header/footer deterministically across distinct domains so 100 sites differ cleanly.
    if ( '' !== $seed_str && $variant < 0 ) {
        $all_pals = array_keys( ap_get_palettes() );
        $all_hdrs = array_keys( ap_get_header_presets() );
        $all_ftrs = array_keys( ap_get_footer_presets() );
        $all_arts = array_keys( ap_get_article_layouts() );
        $all_wdth = array_keys( ap_get_reading_widths() );
        $all_fnts = array_values( array_diff( array_keys( ap_get_font_presets() ), array( 'rtl-naskh-editorial' ) ) );
        if ( ( $hash % 3 ) !== 0 ) {
            $pick['palette']        = $all_pals[ ( $hash >> 3 ) % count( $all_pals ) ];
            $pick['header_style']   = $all_hdrs[ ( $hash >> 5 ) % count( $all_hdrs ) ];
            $pick['footer_style']   = $all_ftrs[ ( $hash >> 7 ) % count( $all_ftrs ) ];
            $pick['article_layout'] = $all_arts[ ( $hash >> 9 ) % count( $all_arts ) ];
            $pick['reading_width']  = $all_wdth[ ( $hash >> 11 ) % count( $all_wdth ) ];
            $pick['font_preset']    = $all_fnts[ ( $hash >> 13 ) % count( $all_fnts ) ];
        }
    }

    $lcode = strtolower( substr( (string) $lang, 0, 2 ) );
    if ( in_array( $lcode, array( 'ur', 'ar', 'fa' ), true ) ) {
        $pick['font_preset'] = 'rtl-naskh-editorial';
    }
    $pick['show_hero']      = 0;
    $pick['cookie_notice']  = 0;
    $pick['use_google_cmp'] = 1;
    return $pick;
}

/**
 * Retrieve active design configuration merged with defaults.
 */
function ap_get_design_settings() {
    $defaults = array(
        'design_skin'          => 'clean-editorial',
        'home_layout'          => 'magazine',
        'article_layout'       => 'standard',
        'archive_layout'       => 'auto',
        'reading_width'        => 'standard',
        'type_scale'           => 'balanced',
        'card_shape'           => 'rounded',
        'author_box_style'     => 'card',
        'toc_style'            => 'box',
        'related_style'        => 'grid-3',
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
        'article_layout'      => get_theme_mod( 'ap_article_layout', '' ),
        'archive_layout'      => get_theme_mod( 'ap_archive_layout', '' ),
        'reading_width'       => get_theme_mod( 'ap_reading_width', '' ),
        'type_scale'          => get_theme_mod( 'ap_type_scale', '' ),
        'card_shape'          => get_theme_mod( 'ap_card_shape', '' ),
        'author_box_style'    => get_theme_mod( 'ap_author_box_style', '' ),
        'toc_style'           => get_theme_mod( 'ap_toc_style', '' ),
        'related_style'       => get_theme_mod( 'ap_related_style', '' ),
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

    $merged['header_style']     = ap_normalize_header_style( $merged['header_style'] );
    $merged['footer_style']     = ap_normalize_footer_style( $merged['footer_style'] );
    $merged['article_layout']   = isset( ap_get_article_layouts()[ $merged['article_layout'] ] ) ? $merged['article_layout'] : 'standard';
    $merged['archive_layout']   = isset( ap_get_archive_layouts()[ $merged['archive_layout'] ] ) ? $merged['archive_layout'] : 'auto';
    $merged['reading_width']    = isset( ap_get_reading_widths()[ $merged['reading_width'] ] ) ? $merged['reading_width'] : 'standard';
    $merged['type_scale']       = isset( ap_get_type_scales()[ $merged['type_scale'] ] ) ? $merged['type_scale'] : 'balanced';
    $merged['card_shape']       = isset( ap_get_card_shapes()[ $merged['card_shape'] ] ) ? $merged['card_shape'] : 'rounded';
    $merged['author_box_style'] = isset( ap_get_author_box_styles()[ $merged['author_box_style'] ] ) ? $merged['author_box_style'] : 'card';
    $merged['toc_style']        = isset( ap_get_toc_styles()[ $merged['toc_style'] ] ) ? $merged['toc_style'] : 'box';
    $merged['related_style']    = isset( ap_get_related_styles()[ $merged['related_style'] ] ) ? $merged['related_style'] : 'grid-3';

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
 * Generate tiny inline CSS variables based on selected design fingerprint (0 external requests).
 */
function ap_build_dynamic_css() {
    $d        = ap_get_design_settings();
    $palettes = ap_get_palettes();
    $fonts    = ap_get_font_presets();
    $widths   = ap_get_reading_widths();
    $scales   = ap_get_type_scales();
    $shapes   = ap_get_card_shapes();

    $palette_key = isset( $palettes[ $d['palette'] ] ) ? $d['palette'] : 'ocean-editorial';
    $p           = $palettes[ $palette_key ];

    $custom_hex = ! empty( $d['custom_accent'] ) ? sanitize_hex_color( $d['custom_accent'] ) : '';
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
    if ( function_exists( 'is_rtl' ) && is_rtl() && 'rtl-naskh-editorial' !== $font_key ) {
        $f = array(
            'head'        => '"Noto Naskh Arabic", "Geeza Pro", "Segoe UI", Tahoma, Arial, sans-serif',
            'body'        => '"Noto Naskh Arabic", "Geeza Pro", ' . $f['body'],
            'line_height' => '1.96',
        );
    }

    $w  = $widths[ $d['reading_width'] ] ?? $widths['standard'];
    $sc = $scales[ $d['type_scale'] ] ?? $scales['balanced'];
    $sh = $shapes[ $d['card_shape'] ] ?? $shapes['rounded'];

    $allowed_ratios = array( '16 / 9', '4 / 3', '3 / 2' );
    $ratio          = in_array( $d['aspect_ratio'], $allowed_ratios, true ) ? $d['aspect_ratio'] : '16 / 9';

    return sprintf(
        ':root{--ap-accent:%s;--ap-accent-hover:%s;--ap-accent-soft:%s;--ap-surface:%s;--ap-ink:%s;--ap-footer-bg:%s;--ap-font-head:%s;--ap-font-body:%s;--ap-ratio:%s;--ap-radius:%s;--ap-article-max:%s;--ap-body-size:%s;--ap-body-size-m:%s;--ap-line-height:%s;}',
        esc_attr( $accent ),
        esc_attr( $accent_hover ),
        esc_attr( $accent_soft ),
        esc_attr( $p['surface'] ),
        esc_attr( $p['ink'] ),
        esc_attr( $p['footer_bg'] ),
        $f['head'],
        $f['body'],
        esc_attr( $ratio ),
        esc_attr( $sh['radius'] ),
        esc_attr( $w['max'] ),
        esc_attr( $sc['desktop'] ),
        esc_attr( $sc['mobile'] ),
        esc_attr( $f['line_height'] ?? '1.72' )
    );
}

/**
 * Attach active Visual Skin & P6 structural layout classes to <body>.
 */
function ap_body_skin_class( $classes ) {
    $d     = ap_get_design_settings();
    $skins = ap_get_visual_skins();
    $skin  = isset( $skins[ $d['design_skin'] ] ) ? $d['design_skin'] : 'clean-editorial';
    $classes[] = 'ap-skin-' . $skin;
    $classes[] = 'ap-hdr-body-' . $d['header_style'];
    $classes[] = 'ap-art-' . $d['article_layout'];
    $classes[] = 'ap-arch-' . $d['archive_layout'];
    $classes[] = 'ap-shape-' . $d['card_shape'];
    $classes[] = 'ap-type-' . $d['type_scale'];
    $classes[] = 'ap-author-st-' . $d['author_box_style'];
    $classes[] = 'ap-toc-st-' . $d['toc_style'];
    $classes[] = 'ap-rel-st-' . $d['related_style'];
    return $classes;
}
add_filter( 'body_class', 'ap_body_skin_class' );
