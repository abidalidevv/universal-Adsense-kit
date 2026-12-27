<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'AP_THEME_VERSION', '3.2.7' );

require_once get_template_directory() . '/inc/design-engine.php';
require_once get_template_directory() . '/inc/performance.php';
require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';

/**
 * Set up theme defaults and WordPress supports.
 */
function ap_theme_setup() {
    load_theme_textdomain( 'advantage-press', get_template_directory() . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'align-wide' );
    add_theme_support( 'custom-logo', array(
        'height'      => 90,
        'width'       => 320,
        'flex-height' => true,
        'flex-width'  => true,
    ) );
    add_theme_support( 'html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
        'navigation-widgets',
    ) );

    add_image_size( 'ap-card', 720, 9999, false );
    add_image_size( 'ap-lead', 1200, 9999, false );

    register_nav_menus( array(
        'primary' => __( 'Primary Header Menu', 'advantage-press' ),
        'footer'  => __( 'Footer Legal & Links Menu', 'advantage-press' ),
    ) );
}
add_action( 'after_setup_theme', 'ap_theme_setup' );

/**
 * Register optional widget area for sidebar.
 */
function ap_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Editorial Sidebar', 'advantage-press' ),
        'id'            => 'sidebar-1',
        'description'   => __( 'Shown when a sidebar layout is selected.', 'advantage-press' ),
        'before_widget' => '<section id="%1$s" class="ap-widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3 class="ap-widget-title">',
        'after_title'   => '</h3>',
    ) );
}
add_action( 'widgets_init', 'ap_widgets_init' );

/**
 * Enqueue single stylesheet and tiny deferred vanilla JS.
 */
function ap_enqueue_assets() {
    $css_ver = AP_THEME_VERSION . '.' . (int) @filemtime( get_template_directory() . '/style.css' );
    $js_ver  = AP_THEME_VERSION . '.' . (int) @filemtime( get_template_directory() . '/assets/js/main.js' );
    wp_enqueue_style( 'ap-style', get_template_directory_uri() . '/style.css', array(), $css_ver );
    $inline_css = ap_build_dynamic_css();
    if ( '' !== $inline_css ) {
        wp_add_inline_style( 'ap-style', $inline_css );
    }

    wp_enqueue_script(
        'ap-main',
        get_template_directory_uri() . '/assets/js/main.js',
        array(),
        $js_ver,
        true
    );

    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'ap_enqueue_assets' );

/**
 * Trim excerpt cleanly for card consistency.
 */
function ap_excerpt_length( $length ) {
    return 24;
}
add_filter( 'excerpt_length', 'ap_excerpt_length' );

function ap_excerpt_more( $more ) {
    return '&hellip;';
}
add_filter( 'excerpt_more', 'ap_excerpt_more' );

/**
 * Prevent thin/empty categories (< 3 posts) in menus when Smart Navigation is enabled,
 * and drop empty #topics parent links when no populated categories exist yet.
 */
function ap_filter_empty_category_nav_items( $items, $args ) {
    if ( is_admin() ) {
        return $items;
    }

    $design = ap_get_design_settings();
    if ( empty( $design['auto_hide_empty_cats'] ) ) {
        return $items;
    }

    $min_posts   = max( 2, min( 6, (int) ( $design['thin_cat_threshold'] ?? 3 ) ) );
    $filtered    = array();
    $parent_kids = array();
    foreach ( $items as $item ) {
        if ( isset( $item->type, $item->object, $item->object_id ) && 'taxonomy' === $item->type && 'category' === $item->object ) {
            $term = get_term( (int) $item->object_id, 'category' );
            if ( $term && ! is_wp_error( $term ) && (int) $term->count < $min_posts ) {
                continue;
            }
        }
        if ( ! empty( $item->menu_item_parent ) ) {
            $pid = (int) $item->menu_item_parent;
            $parent_kids[ $pid ] = ( $parent_kids[ $pid ] ?? 0 ) + 1;
        }
        $filtered[] = $item;
    }

    $final = array();
    foreach ( $filtered as $item ) {
        $url = isset( $item->url ) ? trim( (string) $item->url ) : '';
        if ( ( '#' === $url || '#topics' === $url ) && empty( $parent_kids[ (int) $item->ID ] ) ) {
            continue;
        }
        $final[] = $item;
    }
    return $final;
}
add_filter( 'wp_nav_menu_objects', 'ap_filter_empty_category_nav_items', 10, 2 );

/**
 * Wrap tables inside post content with responsive overflow container (TODO-903: prevents 360px horizontal scroll).
 *
 * @param string $content Post content HTML.
 * @return string
 */
function ap_wrap_responsive_tables( $content ) {
    if ( is_admin() || ! is_singular() || false === stripos( $content, '<table' ) ) {
        return $content;
    }
    return (string) preg_replace_callback(
        '/(<(?:div|figure)\b[^>]*class=["\'][^"\']*(?:ap-table-wrap|wp-block-table)[^"\']*["\'][^>]*>\s*)?(<table\b[^>]*>.*?<\/table>)/is',
        function ( $m ) {
            if ( ! empty( $m[1] ) ) {
                return $m[0];
            }
            return '<div class="ap-table-wrap">' . $m[2] . '</div>';
        },
        $content
    );
}
add_filter( 'the_content', 'ap_wrap_responsive_tables', 14 );
