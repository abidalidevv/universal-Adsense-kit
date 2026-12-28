<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles 1-click installation and activation of the bundled AdVantage Press parent & optional child theme.
 */
class UASK_Theme_Installer {
    const THEME_SLUG = 'advantage-press';
    const CHILD_SLUG = 'advantage-press-child';

    /**
     * Register admin actions, AJAX handlers, and notices.
     */
    public static function init() {
        add_action( 'admin_post_uask_install_theme', array( __CLASS__, 'handle_install_theme' ) );
        add_action( 'wp_ajax_uask_install_theme_ajax', array( __CLASS__, 'ajax_install_theme' ) );
        add_action( 'wp_ajax_uask_create_child_theme', array( __CLASS__, 'ajax_create_child_theme' ) );
        add_action( 'admin_notices', array( __CLASS__, 'maybe_show_theme_notice' ) );
    }

    /**
     * Check whether bundled parent theme is installed.
     *
     * @return bool
     */
    public static function is_theme_installed() {
        return wp_get_theme( self::THEME_SLUG )->exists();
    }

    /**
     * Check whether bundled theme (parent OR child inheriting from it) is currently active.
     *
     * @return bool
     */
    public static function is_theme_active() {
        return self::THEME_SLUG === get_stylesheet() || self::THEME_SLUG === get_template();
    }

    /**
     * Check whether AdVantage Press Child theme exists.
     *
     * @return bool
     */
    public static function is_child_theme_installed() {
        return wp_get_theme( self::CHILD_SLUG )->exists();
    }

    /**
     * Check whether AdVantage Press Child theme is active.
     *
     * @return bool
     */
    public static function is_child_theme_active() {
        return self::CHILD_SLUG === get_stylesheet() && self::THEME_SLUG === get_template();
    }

    /**
     * Path to bundled theme zip inside plugin.
     *
     * @return string
     */
    public static function bundled_zip_path() {
        return UASK_PATH . 'bundled/advantage-press.zip';
    }

    /**
     * Show gentle prompt if theme is not active yet.
     */
    public static function maybe_show_theme_notice() {
        if ( ! current_user_can( 'switch_themes' ) || self::is_theme_active() ) {
            return;
        }
        $screen = get_current_screen();
        if ( $screen && false !== strpos( $screen->id, 'universal-adsense-kit' ) ) {
            return;
        }
        if ( ! file_exists( self::bundled_zip_path() ) && ! self::is_theme_installed() ) {
            return;
        }

        $action_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=uask_install_theme' ),
            'uask_install_theme'
        );
        ?>
        <div class="notice notice-info is-dismissible">
          <p>
            <strong><?php esc_html_e( 'Universal AdSense Kit:', 'universal-adsense-kit' ); ?></strong>
            <?php esc_html_e( 'Install and activate the lightweight bundled AdVantage Press theme for Core Web Vitals optimization and 200+ design variations.', 'universal-adsense-kit' ); ?>
            <a class="button button-primary" style="margin-left:8px;" href="<?php echo esc_url( $action_url ); ?>">
              <?php echo self::is_theme_installed() ? esc_html__( 'Activate AdVantage Press', 'universal-adsense-kit' ) : esc_html__( '1-Click Install & Activate Theme', 'universal-adsense-kit' ); ?>
            </a>
          </p>
        </div>
        <?php
    }

    /**
     * Non-JS / Admin fallback theme install handler.
     */
    public static function handle_install_theme() {
        if ( ! current_user_can( 'install_themes' ) && ! current_user_can( 'switch_themes' ) ) {
            wp_die( esc_html__( 'You do not have permission to manage themes.', 'universal-adsense-kit' ) );
        }
        check_admin_referer( 'uask_install_theme' );

        $result = self::install_and_activate( ! empty( $_REQUEST['force_reinstall'] ) );
        $back   = admin_url( 'admin.php?page=universal-adsense-kit' );

        if ( is_wp_error( $result ) ) {
            $url = add_query_arg( 'uask_theme_err', rawurlencode( $result->get_error_message() ), $back );
        } else {
            $url = add_query_arg( 'uask_theme_ok', '1', $back );
        }
        wp_safe_redirect( $url );
        exit;
    }

    /**
     * AJAX: Install/Refresh & activate bundled parent theme cleanly inside Onboarding Studio.
     */
    public static function ajax_install_theme() {
        if ( ! current_user_can( 'install_themes' ) && ! current_user_can( 'switch_themes' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions to install or switch themes.', 'universal-adsense-kit' ) ) );
        }
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );

        ob_start();
        $res = self::install_and_activate( ! empty( $_POST['force_reinstall'] ) );
        ob_end_clean();

        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }

        wp_send_json_success( array(
            'message'      => __( 'AdVantage Press theme installed and activated cleanly!', 'universal-adsense-kit' ),
            'child_active' => self::is_child_theme_active(),
        ) );
    }

    /**
     * AJAX: Create & activate AdVantage Press Child theme (optional Merlin-style step).
     */
    public static function ajax_create_child_theme() {
        if ( ! current_user_can( 'install_themes' ) && ! current_user_can( 'switch_themes' ) ) {
            wp_send_json_error( array( 'message' => __( 'Insufficient permissions to create a child theme.', 'universal-adsense-kit' ) ) );
        }
        check_ajax_referer( 'uask_wizard_ajax', 'nonce' );

        ob_start();
        $res = self::install_child_theme();
        ob_end_clean();

        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }

        wp_send_json_success( array(
            'message' => __( 'AdVantage Press Child theme created & activated cleanly!', 'universal-adsense-kit' ),
        ) );
    }

    /**
     * Programmatically install bundled theme ZIP via WP Theme_Upgrader and activate it.
     *
     * @param bool $overwrite Whether to overwrite existing folder.
     * @return true|WP_Error
     */
    public static function install_and_activate( $overwrite = false ) {
        if ( ! current_user_can( 'switch_themes' ) ) {
            return new WP_Error( 'uask_switch_denied', 'You cannot activate themes.' );
        }
        if ( self::is_theme_installed() && ! $overwrite ) {
            if ( ! self::is_child_theme_active() ) {
                switch_theme( self::THEME_SLUG );
            }
            return true;
        }

        if ( ! current_user_can( 'install_themes' ) || ! wp_is_file_mod_allowed( 'uask_install_theme' )
            || ( $overwrite && self::is_theme_installed() && ! current_user_can( 'update_themes' ) ) ) {
            return new WP_Error( 'uask_install_denied', 'You cannot install or replace themes.' );
        }
        $zip_path = self::bundled_zip_path();
        if ( ! file_exists( $zip_path ) ) {
            return new WP_Error( 'uask_missing_zip', __( 'Bundled theme archive was not found inside the plugin.', 'universal-adsense-kit' ) );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/theme.php';

        WP_Filesystem();
        $skin     = new Automatic_Upgrader_Skin();
        $upgrader = new Theme_Upgrader( $skin );

        $installed = $upgrader->install(
            $zip_path,
            array(
                'overwrite_package' => (bool) $overwrite,
            )
        );

        if ( is_wp_error( $installed ) ) {
            return $installed;
        }
        if ( ! $installed && ! self::is_theme_installed() ) {
            $errs = $skin->get_errors();
            if ( is_wp_error( $errs ) && $errs->has_errors() ) {
                return $errs;
            }
            return new WP_Error( 'uask_install_failed', __( 'Could not install bundled theme. Check wp-content/themes write permissions.', 'universal-adsense-kit' ) );
        }

        if ( ! self::is_child_theme_active() ) {
            switch_theme( self::THEME_SLUG );
        }
        return true;
    }

    /**
     * Create clean AdVantage Press Child Theme folder and activate it.
     *
     * @return true|WP_Error
     */
    public static function install_child_theme() {
        if ( ! current_user_can( 'switch_themes' ) ) {
            return new WP_Error( 'uask_switch_denied', 'You cannot activate themes.' );
        }
        if ( ! self::is_child_theme_installed() && ( ! current_user_can( 'install_themes' ) || ! wp_is_file_mod_allowed( 'uask_install_child' ) ) ) {
            return new WP_Error( 'uask_child_denied', 'You cannot create a child theme.' );
        }
        if ( ! self::is_theme_installed() ) {
            $parent_res = self::install_and_activate( false );
            if ( is_wp_error( $parent_res ) ) {
                return $parent_res;
            }
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
        global $wp_filesystem;

        $theme_root = trailingslashit( get_theme_root() );
        $child_dir  = $theme_root . self::CHILD_SLUG;
        if ( is_link( $child_dir ) || is_link( $child_dir . '/style.css' ) || is_link( $child_dir . '/functions.php' ) ) {
            return new WP_Error( 'uask_child_path', 'Child theme directory contains symbolic links.' );
        }
        if ( ! current_user_can( 'install_themes' ) || ! wp_is_file_mod_allowed( 'uask_install_child' ) ) {
            switch_theme( self::CHILD_SLUG );
            return true;
        }
        if ( ! file_exists( $child_dir ) && ! wp_mkdir_p( $child_dir ) ) {
            return new WP_Error( 'uask_child_dir', __( 'Unable to create advantage-press-child folder in wp-content/themes.', 'universal-adsense-kit' ) );
        }

        $style_css = "/*\n"
            . "Theme Name: AdVantage Press Child\n"
            . "Description: Lightweight child theme for safe custom styling on top of AdVantage Press.\n"
            . "Template: " . self::THEME_SLUG . "\n"
            . "Version: " . UASK_VERSION . "\n"
            . "Text Domain: advantage-press-child\n"
            . "*/\n";

        $functions_php = "<?php\n"
            . "if ( ! defined( 'ABSPATH' ) ) {\n"
            . "    exit;\n"
            . "}\n\n"
            . "add_action( 'wp_enqueue_scripts', function () {\n"
            . "    wp_enqueue_style( 'ap-child-style', get_stylesheet_uri(), array( 'ap-style' ), '2.1.0' );\n"
            . "}, 20 );\n";

        $style_file = trailingslashit( $child_dir ) . 'style.css';
        $func_file  = trailingslashit( $child_dir ) . 'functions.php';

        $ok1 = file_exists( $style_file ) ? true : ( is_object( $wp_filesystem ) ? $wp_filesystem->put_contents( $style_file, $style_css, FS_CHMOD_FILE ) : (bool) @file_put_contents( $style_file, $style_css ) );
        $ok2 = file_exists( $func_file ) ? true : ( is_object( $wp_filesystem ) ? $wp_filesystem->put_contents( $func_file, $functions_php, FS_CHMOD_FILE ) : (bool) @file_put_contents( $func_file, $functions_php ) );

        if ( ! $ok1 || ! $ok2 ) {
            return new WP_Error( 'uask_child_write', __( 'Could not write child theme files. Check folder permissions.', 'universal-adsense-kit' ) );
        }

        $parent_mods = get_option( 'theme_mods_' . self::THEME_SLUG, array() );
        switch_theme( self::CHILD_SLUG );
        if ( is_array( $parent_mods ) && ! empty( $parent_mods ) ) {
            $child_mods = get_option( 'theme_mods_' . self::CHILD_SLUG, array() );
            if ( ! is_array( $child_mods ) ) {
                $child_mods = array();
            }
            update_option( 'theme_mods_' . self::CHILD_SLUG, array_merge( $parent_mods, $child_mods ) );
        }
        return true;
    }
}
