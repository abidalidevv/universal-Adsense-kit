<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register Customizer controls directly synced to uask_design_settings so Wizard & Customizer never conflict
 * and switching to Child Theme keeps all design settings intact.
 */
function ap_customize_register( $wp_customize ) {
    $wp_customize->add_section( 'ap_design_section', array(
        'title'    => __( 'AdVantage Design & Layout', 'advantage-press' ),
        'priority' => 30,
    ) );

    $controls = array(
        'uask_design_settings[design_skin]'  => array(
            'label'   => __( 'Visual Design Preset Skin', 'advantage-press' ),
            'default' => 'clean-editorial',
            'type'    => 'select',
            'choices' => ap_get_visual_skins(),
        ),
        'uask_design_settings[home_layout]'  => array(
            'label'   => __( 'Homepage Layout', 'advantage-press' ),
            'default' => 'magazine',
            'type'    => 'select',
            'choices' => array(
                'magazine' => 'Editorial Magazine + Sidebar',
                'grid'     => 'Clean 3-Column Grid (Full Width)',
                'list'     => 'Classic List + Sidebar',
                'hub'      => 'Topic Hub Showcase',
            ),
        ),
        'uask_design_settings[header_style]' => array(
            'label'   => __( 'Header Architecture (15 Presets)', 'advantage-press' ),
            'default' => 'newsfy-topbar',
            'type'    => 'select',
            'choices' => ap_get_header_presets(),
        ),
        'uask_design_settings[sticky_header]' => array(
            'label'   => __( 'Sticky Header Bar', 'advantage-press' ),
            'default' => 0,
            'type'    => 'checkbox',
            'choices' => array(),
        ),
        'uask_design_settings[show_header_tagline]' => array(
            'label'   => __( 'Show Short Slogan Under Brand Name', 'advantage-press' ),
            'default' => 0,
            'type'    => 'checkbox',
            'choices' => array(),
        ),
        'uask_design_settings[show_hero]' => array(
            'label'   => __( 'Show Homepage Hero Intro Box (Below Header)', 'advantage-press' ),
            'default' => 0,
            'type'    => 'checkbox',
            'choices' => array(),
        ),
        'uask_design_settings[palette]'      => array(
            'label'   => __( 'Color Palette', 'advantage-press' ),
            'default' => 'ocean-editorial',
            'type'    => 'select',
            'choices' => array_combine(
                array_keys( ap_get_palettes() ),
                wp_list_pluck( ap_get_palettes(), 'label' )
            ),
        ),
        'uask_design_settings[font_preset]'  => array(
            'label'   => __( 'Typography Stack (Zero CLS)', 'advantage-press' ),
            'default' => 'modern-sans',
            'type'    => 'select',
            'choices' => array_combine(
                array_keys( ap_get_font_presets() ),
                wp_list_pluck( ap_get_font_presets(), 'label' )
            ),
        ),
        'uask_design_settings[card_style]'   => array(
            'label'   => __( 'Card Style', 'advantage-press' ),
            'default' => 'elevated',
            'type'    => 'select',
            'choices' => array(
                'elevated' => 'Soft Shadow Card',
                'bordered' => 'Crisp Bordered Card',
                'minimal'  => 'Minimal Editorial Divider',
            ),
        ),
        'uask_design_settings[footer_style]' => array(
            'label'   => __( 'Footer Architecture (12 Presets)', 'advantage-press' ),
            'default' => 'kicker-dark',
            'type'    => 'select',
            'choices' => ap_get_footer_presets(),
        ),
    );

    foreach ( $controls as $id => $cfg ) {
        $is_check = ( 'checkbox' === $cfg['type'] );
        $wp_customize->add_setting( $id, array(
            'type'              => 'option',
            'default'           => $cfg['default'],
            'sanitize_callback' => $is_check ? 'absint' : 'sanitize_key',
        ) );
        $ctrl_args = array(
            'label'   => $cfg['label'],
            'section' => 'ap_design_section',
            'type'    => $cfg['type'],
        );
        if ( ! empty( $cfg['choices'] ) ) {
            $ctrl_args['choices'] = $cfg['choices'];
        }
        $wp_customize->add_control( $id, $ctrl_args );
    }
}
add_action( 'customize_register', 'ap_customize_register' );
