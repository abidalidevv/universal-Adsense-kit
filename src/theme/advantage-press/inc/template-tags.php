<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Translatable UI string helper (yields to Setup Kit language dictionary when non-English site is selected).
 */
function ap_t( $default, $key ) {
    return (string) apply_filters( 'uask_translate_ui', $default, $key );
}

/**
 * Return card CSS class based on design settings.
 */
function ap_card_classes( $extra = '' ) {
    $d     = ap_get_design_settings();
    $style = in_array( $d['card_style'], array( 'bordered', 'elevated', 'minimal' ), true ) ? $d['card_style'] : 'elevated';
    return trim( 'ap-card ap-card--' . $style . ' ' . $extra );
}

/**
 * Render brand logo: custom WP logo, plugin-generated SVG logo, or crisp inline monogram.
 */
function ap_render_brand_logo() {
    if ( has_custom_logo() ) {
        echo '<div class="ap-brand-logo">';
        the_custom_logo();
        echo '</div>';
        return;
    }

    $svg = get_option( 'uask_generated_logo_svg', '' );
    if ( is_string( $svg ) && false !== strpos( $svg, '<svg' ) ) {
        echo '<a class="ap-brand-logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '">';
        echo wp_kses( $svg, ap_allowed_svg_tags() );
        echo '</a>';
        return;
    }

    $name     = get_bloginfo( 'name' );
    $initials = ap_text_initials( $name );
    if ( '' === $initials ) {
        $initials = 'AP';
    }
    echo '<a class="ap-brand-logo" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( $name ) . '">';
    echo '<svg width="40" height="40" viewBox="0 0 40 40" role="img" aria-hidden="true"><rect width="40" height="40" rx="10" fill="var(--ap-accent)"/><text x="20" y="25" text-anchor="middle" fill="#ffffff" font-family="system-ui,sans-serif" font-size="15" font-weight="800">' . esc_html( $initials ) . '</text></svg>';
    echo '</a>';
}

/**
 * Whitelist safe SVG elements for generated logos.
 */
function ap_allowed_svg_tags() {
    return array(
        'svg'            => array( 'width' => true, 'height' => true, 'viewbox' => true, 'role' => true, 'aria-hidden' => true, 'xmlns' => true ),
        'defs'           => array(),
        'lineargradient' => array( 'id' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
        'stop'           => array( 'offset' => true, 'stop-color' => true, 'stop-opacity' => true ),
        'g'              => array( 'transform' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'opacity' => true ),
        'rect'           => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'opacity' => true ),
        'circle'         => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'opacity' => true ),
        'polygon'        => array( 'points' => true, 'fill' => true, 'opacity' => true ),
        'line'           => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true ),
        'polyline'       => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
        'path'           => array( 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'opacity' => true ),
        'text'           => array( 'x' => true, 'y' => true, 'text-anchor' => true, 'fill' => true, 'font-family' => true, 'font-size' => true, 'font-weight' => true, 'letter-spacing' => true ),
    );
}

/**
 * Render fallback primary menu showing ONLY populated categories + core trust pages.
 */
function ap_fallback_primary_menu() {
    echo '<ul>';
    echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( ap_t( __( 'Home', 'advantage-press' ), 'home' ) ) . '</a></li>';
    $cats = get_categories( array(
        'hide_empty' => true,
        'number'     => 5,
        'orderby'    => 'count',
        'order'      => 'DESC',
    ) );
    foreach ( $cats as $cat ) {
        echo '<li><a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a></li>';
    }
    foreach ( array( 'about-us' => ap_t( __( 'About', 'advantage-press' ), 'about' ), 'contact-us' => ap_t( __( 'Contact', 'advantage-press' ), 'contact' ) ) as $slug => $label ) {
        $page = get_page_by_path( $slug );
        if ( $page && 'publish' === $page->post_status ) {
            echo '<li><a href="' . esc_url( get_permalink( $page->ID ) ) . '">' . esc_html( $label ) . '</a></li>';
        }
    }
    echo '</ul>';
}

/**
 * Render semantic breadcrumbs matching Schema BreadcrumbList.
 */
function ap_render_breadcrumbs() {
    $d = ap_get_design_settings();
    if ( empty( $d['show_breadcrumbs'] ) || is_front_page() ) {
        return;
    }

    echo '<nav class="ap-breadcrumbs" aria-label="' . esc_attr( ap_t( __( 'Breadcrumb', 'advantage-press' ), 'crumb' ) ) . '">';
    echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( ap_t( __( 'Home', 'advantage-press' ), 'home' ) ) . '</a>';

    if ( is_single() ) {
        $cats = get_the_category();
        if ( ! empty( $cats ) ) {
            $primary = $cats[0];
            echo ' <span aria-hidden="true">&rsaquo;</span> <a href="' . esc_url( get_category_link( $primary->term_id ) ) . '">' . esc_html( $primary->name ) . '</a>';
        }
        echo ' <span aria-hidden="true">&rsaquo;</span> <span>' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_category() ) {
        echo ' <span aria-hidden="true">&rsaquo;</span> <span>' . esc_html( single_cat_title( '', false ) ) . '</span>';
    } elseif ( is_author() ) {
        echo ' <span aria-hidden="true">&rsaquo;</span> <span>' . esc_html( get_queried_object()->display_name ?? get_the_author() ) . '</span>';
    } elseif ( is_tag() ) {
        echo ' <span aria-hidden="true">&rsaquo;</span> <span>#' . esc_html( single_tag_title( '', false ) ) . '</span>';
    } elseif ( is_page() ) {
        echo ' <span aria-hidden="true">&rsaquo;</span> <span>' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_search() ) {
        echo ' <span aria-hidden="true">&rsaquo;</span> <span>' . esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ) . '</span>';
    }

    echo '</nav>';
}

/**
 * Calculate estimated reading time in minutes.
 */
function ap_reading_time( $post_id = 0 ) {
    $post_id = $post_id ? (int) $post_id : get_the_ID();
    $content = get_post_field( 'post_content', $post_id );
    $plain   = wp_strip_all_tags( strip_shortcodes( (string) $content ) );
    $words   = (int) preg_match_all( '/[\p{L}\p{N}\p{M}]+/u', $plain );
    $minutes = max( 1, (int) ceil( $words / 220 ) );
    return $minutes . ' ' . ap_t( __( 'min read', 'advantage-press' ), 'min_read' );
}

/**
 * Inject Table of Contents on long articles with 3+ H2/H3 headings.
 */
function ap_inject_table_of_contents( $content ) {
    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    $d = ap_get_design_settings();
    if ( empty( $d['show_toc'] ) ) {
        return $content;
    }

    // Never render a second TOC if the article already contains an inline uask-toc or ap-toc.
    if ( false !== strpos( $content, 'uask-toc' ) || false !== strpos( $content, 'ap-toc' ) ) {
        return $content;
    }

    if ( ! preg_match_all( '/<h([23])([^>]*)>(.*?)<\/h\1>/is', $content, $matches, PREG_SET_ORDER ) ) {
        return $content;
    }

    if ( count( $matches ) < 3 ) {
        return $content;
    }

    $toc_items = array();
    $used_ids  = array();
    $offset    = 0;

    foreach ( $matches as $match ) {
        $level   = (int) $match[1];
        $attrs   = $match[2];
        $heading = trim( wp_strip_all_tags( $match[3] ) );
        if ( '' === $heading ) {
            continue;
        }

        if ( preg_match( '/id=["\']([^"\']+)["\']/', $attrs, $id_match ) ) {
            $id  = $id_match[1];
            $pos = strpos( $content, $match[0], $offset );
            if ( false !== $pos ) {
                $offset = $pos + strlen( $match[0] );
            }
        } else {
            $base_id = sanitize_title( $heading );
            if ( '' === $base_id ) {
                $base_id = 'section-' . ( count( $toc_items ) + 1 );
            }
            $id = $base_id;
            $n  = 2;
            while ( in_array( $id, $used_ids, true ) ) {
                $id = $base_id . '-' . $n;
                $n++;
            }
            $new_tag = '<h' . $level . ' id="' . esc_attr( $id ) . '"' . $attrs . '>' . $match[3] . '</h' . $level . '>';
            $pos     = strpos( $content, $match[0], $offset );
            if ( false !== $pos ) {
                $content = substr_replace( $content, $new_tag, $pos, strlen( $match[0] ) );
                $offset  = $pos + strlen( $new_tag );
            }
        }

        $used_ids[]  = $id;
        $toc_items[] = array(
            'level' => $level,
            'id'    => $id,
            'label' => $heading,
        );
    }

    if ( count( $toc_items ) < 3 ) {
        return $content;
    }

    $toc_html  = '<details class="ap-toc" open>';
    $toc_html .= '<summary>' . esc_html( ap_t( __( 'In this guide', 'advantage-press' ), 'in_this_guide' ) ) . '</summary>';
    $toc_html .= '<ol>';
    foreach ( $toc_items as $item ) {
        $cls       = ( 3 === $item['level'] ) ? ' class="ap-toc-sub"' : '';
        $toc_html .= '<li' . $cls . '><a href="#' . esc_attr( $item['id'] ) . '">' . esc_html( $item['label'] ) . '</a></li>';
    }
    $toc_html .= '</ol></details>';

    $first_h2 = stripos( $content, '<h2' );
    if ( false !== $first_h2 ) {
        return substr_replace( $content, $toc_html, $first_h2, 0 );
    }

    return $toc_html . $content;
}
add_filter( 'the_content', 'ap_inject_table_of_contents', 12 );

/**
 * Render Author E-E-A-T bio card under posts.
 */
function ap_render_author_box() {
    $d = ap_get_design_settings();
    if ( empty( $d['show_author_box'] ) ) {
        return;
    }

    $author_id = (int) get_the_author_meta( 'ID' );
    $name      = get_the_author();
    $bio       = get_the_author_meta( 'description' );
    $role      = get_user_meta( $author_id, 'uask_author_role', true );
    if ( '' === $role ) {
        $role = ap_t( __( 'Editorial Contributor', 'advantage-press' ), 'contributor' );
    }

    $initials = ap_text_initials( $name );
    if ( '' === $initials ) {
        $initials = 'ED';
    }
    ?>
    <aside class="ap-author-box" aria-label="<?php echo esc_attr( ap_t( __( 'About the author', 'advantage-press' ), 'author' ) ); ?>">
      <?php echo ap_get_author_avatar_html( $author_id, $initials, $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <div>
        <h3 class="ap-author-name"><a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>"><?php echo esc_html( $name ); ?></a></h3>
        <div class="ap-author-role"><?php echo esc_html( ap_public_role( $role ) ); ?></div>
            <?php if ( trim( (string) $bio ) ) : ?><p class="ap-author-bio"><?php echo esc_html( $bio ); ?></p><?php endif; ?>
        <?php echo ap_get_author_social_links_html( $author_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      </div>
    </aside>
    <?php
}

/**
 * Render author portrait (uploaded uask_author_photo_url / custom non-mystery avatar, else monogram).
 *
 * @param int    $author_id Author ID.
 * @param string $initials  Fallback initials.
 * @param string $name      Display name for alt text.
 * @return string
 */
function ap_get_author_avatar_html( $author_id, $initials = 'ED', $name = '' ) {
    $author_id = absint( $author_id );
    $photo     = $author_id ? trim( (string) get_user_meta( $author_id, 'uask_author_photo_url', true ) ) : '';
    if ( '' === $photo && $author_id && function_exists( 'get_avatar_url' ) && get_option( 'show_avatars' ) ) {
        $maybe = (string) get_avatar_url( $author_id, array( 'size' => 120, 'default' => 'blank' ) );
        if ( '' !== $maybe && false === stripos( $maybe, 'gravatar.com/avatar/' ) ) {
            $photo = $maybe;
        }
    }
    if ( '' !== $photo ) {
        $alt_txt = '' !== $name ? $name : ap_t( __( 'Author portrait', 'advantage-press' ), 'portrait' );
        return '<div class="ap-author-avatar"><img src="' . esc_url( $photo ) . '" alt="' . esc_attr( $alt_txt ) . '" width="60" height="60" loading="lazy" decoding="async"></div>';
    }
    return '<div class="ap-author-avatar" aria-hidden="true">' . esc_html( $initials ? $initials : 'ED' ) . '</div>';
}

/**
 * Render inline-SVG author profile links (LinkedIn, X, Website) when populated.
 *
 * @param int $author_id Author ID.
 * @return string
 */
function ap_get_author_social_links_html( $author_id ) {
    $author_id = absint( $author_id );
    if ( ! $author_id ) {
        return '';
    }
    $links = array(
        'linkedin' => array(
            'url'   => trim( (string) get_user_meta( $author_id, 'uask_author_linkedin', true ) ),
            'label' => 'LinkedIn',
            'svg'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3A2 2 0 0 1 21 5V19A2 2 0 0 1 19 21H5A2 2 0 0 1 3 19V5A2 2 0 0 1 5 3H19M8.5 17.5V10.5H6.2V17.5H8.5M7.3 9.5A1.3 1.3 0 1 0 7.3 6.9A1.3 1.3 0 0 0 7.3 9.5M18 17.5V13.4C18 11.4 16.9 10.3 15.1 10.3C13.8 10.3 13 11 12.7 11.5V10.5H10.5V17.5H12.8V13.8C12.8 12.8 13.3 12.2 14.3 12.2C15.2 12.2 15.7 12.8 15.7 13.8V17.5H18Z"/></svg>',
        ),
        'x' => array(
            'url'   => trim( (string) get_user_meta( $author_id, 'uask_author_x', true ) ),
            'label' => 'X (Twitter)',
            'svg'   => '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.24 2H21.55L14.32 10.26L22.83 22H16.17L10.95 14.95L4.98 22H1.67L9.4 13.17L1.25 2H8.08L12.8 8.43L18.24 2ZM17.08 19.99H18.91L7.08 3.9H5.11L17.08 19.99Z"/></svg>',
        ),
        'website' => array(
            'url'   => trim( (string) ( get_user_meta( $author_id, 'uask_author_website', true ) ?: get_the_author_meta( 'user_url', $author_id ) ) ),
            'label' => ap_t( __( 'Website', 'advantage-press' ), 'website' ),
            'svg'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>',
        ),
    );
    $items = array();
    foreach ( $links as $item ) {
        $u = esc_url( $item['url'] );
        if ( '' !== $u ) {
            $items[] = '<a href="' . $u . '" target="_blank" rel="noopener noreferrer me" aria-label="' . esc_attr( $item['label'] ) . '">' . $item['svg'] . '<span>' . esc_html( $item['label'] ) . '</span></a>';
        }
    }
    return empty( $items ) ? '' : '<div class="ap-author-social">' . implode( '', $items ) . '</div>';
}

/**
 * Render a post card consistently across Grid, Magazine, and List views.
 */
function ap_render_post_card( $extra_class = '', $is_lcp = false ) {
    $cats = get_the_category();
    ?>
    <article <?php post_class( ap_card_classes( $extra_class ) ); ?>>
      <?php if ( has_post_thumbnail() ) : ?>
        <a class="ap-card-media" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
          <?php
          $img_attrs = array(
              'loading'  => $is_lcp ? 'eager' : 'lazy',
              'decoding' => 'async',
          );
          if ( $is_lcp ) {
              $img_attrs['fetchpriority'] = 'high';
          }
          the_post_thumbnail( $is_lcp ? 'ap-lead' : 'ap-card', $img_attrs );
          ?>
        </a>
      <?php endif; ?>
      <div class="ap-card-body">
        <div class="ap-meta-row">
          <?php if ( ! empty( $cats ) ) : ?>
            <a class="ap-badge" href="<?php echo esc_url( get_category_link( $cats[0]->term_id ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a>
          <?php endif; ?>
          <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
          <span>&middot; <?php echo esc_html( ap_reading_time() ); ?></span>
        </div>
        <h3 class="ap-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
        <p class="ap-card-excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
      </div>
    </article>
    <?php
}

/**
 * Render Related Posts section at end of single articles.
 */
function ap_render_related_posts() {
    $d = ap_get_design_settings();
    if ( empty( $d['show_related_posts'] ) ) {
        return;
    }

    $cats    = get_the_category();
    $cat_ids = array();
    foreach ( $cats as $c ) {
        $cat_ids[] = (int) $c->term_id;
    }

    $args = array(
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'posts_per_page'         => 3,
        'post__not_in'           => array( get_the_ID() ),
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
    );
    if ( ! empty( $cat_ids ) ) {
        $args['category__in'] = $cat_ids;
    }

    $q = new WP_Query( $args );
    if ( ! $q->have_posts() ) {
        return;
    }
    ?>
    <section class="ap-related" aria-label="<?php echo esc_attr( ap_t( __( 'Related articles', 'advantage-press' ), 'related' ) ); ?>">
      <div class="ap-section-head">
        <h2><?php echo esc_html( ap_t( __( 'Keep Reading', 'advantage-press' ), 'keep_reading' ) ); ?></h2>
      </div>
      <div class="ap-grid-3">
        <?php
        while ( $q->have_posts() ) {
            $q->the_post();
            ap_render_post_card();
        }
        wp_reset_postdata();
        ?>
      </div>
    </section>
    <?php
}

/**
 * Render brand logo + title + optional compact 3-5 word slogan.
 */
function ap_render_brand_block( $show_desc = false ) {
    ?>
    <div class="ap-brand">
      <?php ap_render_brand_logo(); ?>
      <div class="ap-brand-text">
        <p class="ap-site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></p>
        <?php if ( $show_desc && get_bloginfo( 'description' ) ) : ?>
          <p class="ap-site-desc"><?php bloginfo( 'description' ); ?></p>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

/**
 * Render primary navigation list safely.
 */
function ap_render_primary_nav( $extra_cls = '' ) {
    ?>
    <nav class="ap-nav <?php echo esc_attr( $extra_cls ); ?>" aria-label="<?php echo esc_attr( ap_t( __( 'Primary navigation', 'advantage-press' ), 'nav' ) ); ?>">
      <?php
      wp_nav_menu( array(
          'theme_location' => 'primary',
          'container'      => false,
          'depth'          => 2,
          'fallback_cb'    => 'ap_fallback_primary_menu',
      ) );
      ?>
    </nav>
    <?php
}

/**
 * Render compact published utility links (About, Editorial Policy, Contact, Sitemap) without dead URLs.
 */
function ap_render_utility_links( $cls = 'ap-util-links' ) {
    $pages_map = array(
        'about-us'         => ap_t( __( 'About', 'advantage-press' ), 'about' ),
        'editorial-policy' => ap_t( __( 'Editorial Policy', 'advantage-press' ), 'editorial_policy' ),
        'contact-us'       => ap_t( __( 'Contact', 'advantage-press' ), 'contact' ),
        'html-sitemap'     => ap_t( __( 'Sitemap', 'advantage-press' ), 'sitemap' ),
    );
    echo '<ul class="' . esc_attr( $cls ) . '">';
    foreach ( $pages_map as $slug => $label ) {
        $p = get_page_by_path( $slug );
        if ( $p && 'publish' === $p->post_status ) {
            echo '<li><a href="' . esc_url( get_permalink( $p->ID ) ) . '">' . esc_html( $label ) . '</a></li>';
        }
    }
    echo '</ul>';
}

/**
 * Get public contact email without relying on or mutating WordPress admin_email.
 *
 * @return string
 */
function ap_get_public_contact_email() {
    $candidates = array(
        get_option( 'ap_public_contact_email', '' ),
    );
    $design = get_option( 'uask_design_settings', array() );
    if ( is_array( $design ) && ! empty( $design['contact_email'] ) ) {
        $candidates[] = $design['contact_email'];
    }
    $seo = get_option( 'uask_seo_settings', array() );
    if ( is_array( $seo ) && ! empty( $seo['public_contact_email'] ) ) {
        $candidates[] = $seo['public_contact_email'];
    }
    $candidates[] = get_option( 'admin_email', '' );

    foreach ( $candidates as $raw ) {
        $em = sanitize_email( (string) $raw );
        if ( is_email( $em ) && false === strpos( $em, 'example.com' ) ) {
            return $em;
        }
    }
    return '';
}

/**
 * Cached published page lookup by slug (eliminates repeated get_page_by_path queries per request).
 */
function ap_cached_page_url( $slug ) {
    static $cache = array();
    $slug = sanitize_key( (string) $slug );
    if ( '' === $slug ) {
        return '';
    }
    if ( ! array_key_exists( $slug, $cache ) ) {
        $p = get_page_by_path( $slug );
        $cache[ $slug ] = ( $p && 'publish' === $p->post_status ) ? (string) get_permalink( $p->ID ) : '';
    }
    return $cache[ $slug ];
}

/**
 * Render clean crisp inline SVG utility icon links (RSS Feed, Contact Form, Mail, Sitemap).
 */
function ap_render_svg_icons_cluster( $cls = 'ap-icon-links' ) {
    $contact_p = get_page_by_path( 'contact-us' );
    $sitemap_p = get_page_by_path( 'html-sitemap' );
    $email     = ap_get_public_contact_email();
    ?>
    <div class="<?php echo esc_attr( $cls ); ?>" aria-label="<?php echo esc_attr( ap_t( __( 'Site shortcuts', 'advantage-press' ), 'shortcuts' ) ); ?>">
      <a href="<?php echo esc_url( get_feed_link() ); ?>" title="<?php echo esc_attr( ap_t( __( 'RSS Feed', 'advantage-press' ), 'rss' ) ); ?>" aria-label="<?php echo esc_attr( ap_t( __( 'RSS Feed', 'advantage-press' ), 'rss' ) ); ?>">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/></svg>
      </a>
      <?php if ( $contact_p && 'publish' === $contact_p->post_status ) : ?>
        <a href="<?php echo esc_url( get_permalink( $contact_p->ID ) ); ?>" title="<?php echo esc_attr( ap_t( __( 'Contact Us', 'advantage-press' ), 'contact' ) ); ?>" aria-label="<?php echo esc_attr( ap_t( __( 'Contact Us', 'advantage-press' ), 'contact' ) ); ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
        </a>
      <?php elseif ( is_email( $email ) && false === strpos( $email, 'example.com' ) ) : ?>
        <a href="mailto:<?php echo esc_attr( $email ); ?>" title="<?php echo esc_attr( $email ); ?>" aria-label="<?php echo esc_attr( ap_t( __( 'Email', 'advantage-press' ), 'email' ) ); ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
        </a>
      <?php endif; ?>
      <?php if ( $sitemap_p && 'publish' === $sitemap_p->post_status ) : ?>
        <a href="<?php echo esc_url( get_permalink( $sitemap_p->ID ) ); ?>" title="<?php echo esc_attr( ap_t( __( 'Sitemap', 'advantage-press' ), 'sitemap' ) ); ?>" aria-label="<?php echo esc_attr( ap_t( __( 'Sitemap', 'advantage-press' ), 'sitemap' ) ); ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
        </a>
      <?php endif; ?>
    </div>
    <?php
}

/**
 * Render clean Contact / Explore CTA button linking to real Contact/About page.
 */
function ap_render_header_cta( $cls = 'ap-cta-pill', $label = '' ) {
    $contact = get_page_by_path( 'contact-us' );
    $about   = get_page_by_path( 'about-us' );
    $target  = ( $contact && 'publish' === $contact->post_status ) ? get_permalink( $contact->ID ) : ( ( $about && 'publish' === $about->post_status ) ? get_permalink( $about->ID ) : home_url( '/' ) );
    $text    = $label ? $label : ap_t( __( 'Contact Us', 'advantage-press' ), 'contact' );
    echo '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $target ) . '">'
        . '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>'
        . '<span>' . esc_html( $text ) . '</span></a>';
}

/**
 * Render Search icon button + Off-Canvas Drawer trigger button.
 */
function ap_render_search_btn( $cls = 'ap-icon-btn', $with_label = false ) {
    ?>
    <button type="button" class="<?php echo esc_attr( $cls ); ?>" data-ap-search-toggle aria-expanded="false" aria-controls="ap-search-bar" aria-label="<?php echo esc_attr( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?>">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <?php if ( $with_label ) : ?>
        <span><?php echo esc_html( ap_t( __( 'Search Keyword', 'advantage-press' ), 'search' ) ); ?></span>
      <?php endif; ?>
    </button>
    <?php
}

function ap_render_drawer_btn( $cls = 'ap-icon-btn ap-drawer-toggle', $dots = false ) {
    ?>
    <button type="button" class="<?php echo esc_attr( $cls ); ?>" data-ap-drawer-open aria-expanded="false" aria-controls="ap-offcanvas-drawer" aria-label="<?php echo esc_attr( ap_t( __( 'Menu', 'advantage-press' ), 'menu' ) ); ?>">
      <?php if ( $dots ) : ?>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="5" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="12" cy="19" r="1.4"/></svg>
      <?php else : ?>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      <?php endif; ?>
    </button>
    <?php
}

/**
 * Render inline header search form (used in Search-Bar-Split header and Dark-Overlay footer).
 */
function ap_render_inline_search_box( $cls = 'ap-inline-search' ) {
    ?>
    <form role="search" method="get" class="<?php echo esc_attr( $cls ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
      <label class="skip-link" for="ap-inline-s"><?php echo esc_html( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?></label>
      <input id="ap-inline-s" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php echo esc_attr( ap_t( __( 'Type and hit enter...', 'advantage-press' ), 'search_placeholder' ) ); ?>">
      <button type="submit" aria-label="<?php echo esc_attr( ap_t( __( 'Search', 'advantage-press' ), 'search' ) ); ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      </button>
    </form>
    <?php
}

/**
 * Render Top-Posts Ticker or crisp Slogan ribbon safely.
 */
function ap_render_ticker_strip( $with_date = true, $with_cta = true ) {
    $latest = get_posts( array(
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'numberposts'            => 1,
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ) );
    ?>
    <div class="ap-ticker-bar">
      <div class="ap-wrap ap-ticker-inner">
        <div class="ap-ticker-left">
          <?php if ( $with_date ) : ?>
            <span class="ap-hdr-date"><?php echo esc_html( date_i18n( get_option( 'date_format' ) ) ); ?></span>
          <?php endif; ?>
          <span class="ap-ticker-badge"><?php echo esc_html( ap_t( __( 'LATEST', 'advantage-press' ), 'latest' ) ); ?></span>
          <?php if ( ! empty( $latest ) ) : ?>
            <a class="ap-ticker-link" href="<?php echo esc_url( get_permalink( $latest[0]->ID ) ); ?>"><?php echo esc_html( $latest[0]->post_title ); ?></a>
          <?php else : ?>
            <span class="ap-ticker-text"><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : get_bloginfo( 'name' ) ); ?></span>
          <?php endif; ?>
        </div>
        <?php if ( $with_cta ) : ?>
          <div class="ap-ticker-right">
            <?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--dark' ); ?>
            <?php ap_render_header_cta( 'ap-cta-solid' ); ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

/**
 * Render compact Recent Posts list (or Core Trust Pages if 0 posts exist) for Drawer and Footers.
 */
function ap_render_compact_posts_list( $limit = 3, $with_thumbs = true ) {
    $posts = get_posts( array(
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'numberposts'            => absint( $limit ),
        'no_found_rows'          => true,
        'update_post_term_cache' => false,
    ) );

    if ( empty( $posts ) ) {
        echo '<ul class="ap-compact-fallback">';
        foreach ( array( 'about-us', 'editorial-policy', 'contact-us', 'html-sitemap' ) as $slug ) {
            $pg = get_page_by_path( $slug );
            if ( $pg && 'publish' === $pg->post_status ) {
                echo '<li><a href="' . esc_url( get_permalink( $pg->ID ) ) . '">' . esc_html( $pg->post_title ) . '</a></li>';
            }
        }
        echo '</ul>';
        return;
    }

    echo '<div class="ap-compact-list">';
    foreach ( $posts as $p ) {
        $thumb = ( $with_thumbs && has_post_thumbnail( $p->ID ) ) ? get_the_post_thumbnail_url( $p->ID, 'thumbnail' ) : '';
        echo '<a class="ap-compact-item" href="' . esc_url( get_permalink( $p->ID ) ) . '">';
        if ( $with_thumbs && '' !== (string) $thumb ) {
            echo '<img class="ap-compact-thumb" src="' . esc_url( $thumb ) . '" alt="" loading="lazy" width="56" height="56">';
        } elseif ( $with_thumbs ) {
            $init = ap_text_initials( $p->post_title );
            echo '<span class="ap-compact-thumb ap-thumb-monogram" aria-hidden="true">' . esc_html( $init ? $init : 'G' ) . '</span>';
        }
        echo '<span class="ap-compact-meta"><strong>' . esc_html( wp_trim_words( $p->post_title, 10 ) ) . '</strong><small>' . esc_html( get_the_date( '', $p->ID ) ) . '</small></span>';
        echo '</a>';
    }
    echo '</div>';
}

/**
 * Render clean Slide-In Off-Canvas Drawer (matches Newsfy Drawer screenshot).
 */
function ap_render_offcanvas_drawer() {
    ?>
    <div id="ap-drawer-backdrop" class="ap-drawer-backdrop" hidden></div>
    <aside id="ap-offcanvas-drawer" class="ap-drawer" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( ap_t( __( 'Site Navigation Drawer', 'advantage-press' ), 'menu' ) ); ?>" hidden>
      <div class="ap-drawer-head">
        <?php ap_render_brand_block( false ); ?>
        <button type="button" class="ap-icon-btn" data-ap-drawer-close aria-label="<?php echo esc_attr( ap_t( __( 'Close menu', 'advantage-press' ), 'close' ) ); ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
      <div class="ap-drawer-body">
        <nav class="ap-drawer-nav" aria-label="<?php echo esc_attr( ap_t( __( 'Mobile and drawer menu', 'advantage-press' ), 'menu' ) ); ?>">
          <?php
          wp_nav_menu( array(
              'theme_location' => 'primary',
              'container'      => false,
              'depth'          => 2,
              'fallback_cb'    => 'ap_fallback_primary_menu',
          ) );
          ?>
        </nav>
        <div class="ap-drawer-section">
          <h3 class="ap-drawer-title"><?php echo esc_html( ap_t( __( 'Latest Articles', 'advantage-press' ), 'latest_articles' ) ); ?></h3>
          <?php ap_render_compact_posts_list( 3, true ); ?>
        </div>
        <div class="ap-drawer-section">
          <h3 class="ap-drawer-title"><?php echo esc_html( ap_t( __( 'Trust & Legal', 'advantage-press' ), 'trust_legal' ) ); ?></h3>
          <?php ap_render_utility_links( 'ap-drawer-legal' ); ?>
          <div style="margin-top:14px;"><?php ap_render_svg_icons_cluster( 'ap-icon-links ap-icon-links--boxed' ); ?></div>
        </div>
      </div>
    </aside>
    <?php
}


/**
 * Render zero-tracking inline SVG share buttons on single posts (TODO-903).
 */
function ap_render_share_links() {
    $d = ap_get_design_settings();
    if ( empty( $d['show_share_links'] ) ) {
        return;
    }
    $url   = rawurlencode( (string) get_permalink() );
    $title = rawurlencode( wp_strip_all_tags( (string) get_the_title() ) );
    ?>
    <div class="ap-share-row" aria-label="<?php echo esc_attr( ap_t( __( 'Share this article', 'advantage-press' ), 'share' ) ); ?>">
      <span class="ap-share-label"><?php echo esc_html( ap_t( __( 'Share:', 'advantage-press' ), 'share' ) ); ?></span>
      <a href="https://twitter.com/intent/tweet?url=<?php echo esc_attr( $url ); ?>&amp;text=<?php echo esc_attr( $title ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( ap_t( 'Share', 'share' ) . ' · ' . 'X' ); ?>">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.24 2H21.55L14.32 10.26L22.83 22H16.17L10.95 14.95L4.98 22H1.67L9.4 13.17L1.25 2H8.08L12.8 8.43L18.24 2ZM17.08 19.99H18.91L7.08 3.9H5.11L17.08 19.99Z"/></svg>
        <span>X</span>
      </a>
      <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo esc_attr( $url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( ap_t( 'Share', 'share' ) . ' · ' . 'LinkedIn' ); ?>">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3A2 2 0 0 1 21 5V19A2 2 0 0 1 19 21H5A2 2 0 0 1 3 19V5A2 2 0 0 1 5 3H19M8.5 17.5V10.5H6.2V17.5H8.5M7.3 9.5A1.3 1.3 0 1 0 7.3 6.9A1.3 1.3 0 0 0 7.3 9.5M18 17.5V13.4C18 11.4 16.9 10.3 15.1 10.3C13.8 10.3 13 11 12.7 11.5V10.5H10.5V17.5H12.8V13.8C12.8 12.8 13.3 12.2 14.3 12.2C15.2 12.2 15.7 12.8 15.7 13.8V17.5H18Z"/></svg>
        <span>LinkedIn</span>
      </a>
      <a href="mailto:?subject=<?php echo esc_attr( $title ); ?>&amp;body=<?php echo esc_attr( $url ); ?>" aria-label="<?php echo esc_attr( ap_t( 'Share', 'share' ) . ' · ' . ap_t( 'Email', 'email' ) ); ?>">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg>
        <span><?php echo esc_html( ap_t( 'Email', 'email' ) ); ?></span>
      </a>
    </div>
    <?php
}

/** Preserve non-Latin letters and combining marks, even on hosts without mbstring. */
function ap_text_initials( $value ) {
    preg_match_all( '/[\p{L}\p{N}]\p{M}*/u', wp_strip_all_tags( $value ), $parts );
    $text = implode( '', array_slice( $parts[0], 0, 2 ) );
    return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $text, 'UTF-8' ) : strtoupper( $text );
}

function ap_public_role( $role ) {
    return 'Managing Editor' === $role ? ap_t( $role, 'editor' ) : $role;
}

/** Core may have a different language pack than the public website. */
function ap_local_title( $parts ) {
    if ( is_search() ) {
        $parts['title'] = ap_t( 'Search Results', 'search_results' ) . ' — ' . get_search_query( false );
    } elseif ( is_404() ) {
        $parts['title'] = ap_t( 'Page Not Found', 'not_found_title' );
    }
    return $parts;
}
add_filter( 'document_title_parts', 'ap_local_title' );
