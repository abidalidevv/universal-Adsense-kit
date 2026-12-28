<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Zero-bloat built-in contact form + WP Admin Inbox (no jQuery, loads CSS only on Contact page).
 */
class UASK_Contact_Form {

    /**
     * Register shortcode, submission handler, and admin inbox actions.
     */
    public static function init() {
        add_shortcode( 'uask_contact_form', array( __CLASS__, 'render_shortcode' ) );
        add_action( 'init', array( __CLASS__, 'handle_frontend_submission' ) );
        add_action( 'admin_post_uask_inbox_action', array( __CLASS__, 'handle_inbox_action' ) );
    }

    /**
     * Table name helper.
     *
     * @return string
     */
    public static function table_name() {
        global $wpdb;
        return $wpdb->prefix . 'uask_messages';
    }

    /**
     * Create inquiry storage table safely.
     */
    public static function create_table() {
        global $wpdb;
        $table   = self::table_name();
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            sender_name varchar(120) NOT NULL,
            sender_email varchar(160) NOT NULL,
            subject varchar(200) NOT NULL,
            message longtext NOT NULL,
            ip_hash varchar(64) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'unread',
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY status_idx (status)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Ensure table exists even if plugin files were updated without re-activating.
     */
    private static function ensure_table() {
        global $wpdb;
        $table = self::table_name();
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            self::create_table();
        }
    }

    /**
     * Count unread inquiries for admin badge (transient-cached to avoid SQL queries on every admin screen).
     *
     * @return int
     */
    public static function count_unread() {
        $cached = get_transient( 'uask_unread_count' );
        if ( false !== $cached ) {
            return (int) $cached;
        }

        global $wpdb;
        $table = self::table_name();
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            set_transient( 'uask_unread_count', 0, HOUR_IN_SECONDS );
            return 0;
        }
        $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'unread'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        set_transient( 'uask_unread_count', $count, HOUR_IN_SECONDS );
        return $count;
    }

    /**
     * Render zero-JS lightweight contact form (only loads tiny scoped CSS on pages containing shortcode).
     *
     * @return string
     */
    public static function render_shortcode() {
        $seo = get_option( 'uask_seo_settings', array() );
        $cf7 = trim( (string) ( $seo['cf7_shortcode'] ?? '' ) );
        if ( ! empty( $seo['use_cf7_instead'] ) && '' !== $cf7 && shortcode_exists( 'contact-form-7' ) && preg_match( '~^\[contact-form-7\b[^\]]*\]$~i', $cf7 ) ) {
            return do_shortcode( $cf7 );
        }

        $status = sanitize_key( $_GET['uask_cf'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $notice = '';
        if ( 'sent' === $status ) {
            $notice = '<div class="uask-cf-alert uask-cf-ok" role="status">' . esc_html( apply_filters( 'uask_translate_ui', __( 'Thank you! Your message has been received. Our editorial team will review it shortly.', 'universal-adsense-kit' ), 'cf_sent' ) ) . '</div>';
        } elseif ( 'error' === $status ) {
            $notice = '<div class="uask-cf-alert uask-cf-err" role="alert">' . esc_html( apply_filters( 'uask_translate_ui', __( 'Please complete all required fields with a valid email address and try again.', 'universal-adsense-kit' ), 'cf_error' ) ) . '</div>';
        } elseif ( 'rate' === $status ) {
            $notice = '<div class="uask-cf-alert uask-cf-err" role="alert">' . esc_html( apply_filters( 'uask_translate_ui', __( 'Too many submissions detected. Please wait a minute before sending another message.', 'universal-adsense-kit' ), 'cf_rate' ) ) . '</div>';
        }

        $css = '<style>'
            . '.uask-cf{max-width:640px;margin:20px 0;padding:24px;border:1px solid var(--ap-border,#e2e8f0);border-radius:14px;background:var(--ap-surface,#f8fafc)}'
            . '.uask-cf-row{margin-bottom:14px}.uask-cf label{display:block;font-weight:600;font-size:.92rem;margin-bottom:5px}'
            . '.uask-cf input[type="text"],.uask-cf input[type="email"],.uask-cf textarea{width:100%;padding:11px 13px;border:1px solid var(--ap-border,#cbd5e1);border-radius:10px;font:inherit;background:#fff;color:#0f172a}'
            . '.uask-cf-hp{position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden}'
            . '.uask-cf-alert{padding:12px 14px;border-radius:10px;margin-bottom:16px;font-weight:600;font-size:.94rem}'
            . '.uask-cf-ok{background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46}'
            . '.uask-cf-err{background:#fef2f2;border:1px solid #fca5a5;color:#991b1b}'
            . '</style>';

        $ts = time();
        $action_url = esc_url( get_permalink() ?: home_url( '/' ) );

        ob_start();
        echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        ?>
        <div class="uask-cf" id="uask-contact-form">
          <?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          <form method="post" action="<?php echo $action_url; ?>">
            <?php wp_nonce_field( 'uask_contact_submit', 'uask_cf_nonce' ); ?>
            <input type="hidden" name="uask_cf_submit" value="1">
            <input type="hidden" name="uask_cf_ts" value="<?php echo esc_attr( (string) $ts ); ?>">
            <div class="uask-cf-hp" aria-hidden="true">
              <label for="uask_website_hp"><?php echo esc_html( apply_filters( 'uask_translate_ui', 'Website', 'website' ) ); ?></label>
              <input id="uask_website_hp" type="text" name="uask_website_hp" tabindex="-1" autocomplete="off">
            </div>
            <div class="uask-cf-row">
              <label for="uask_cf_name"><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Your Name', 'universal-adsense-kit' ), 'cf_name' ) ); ?> *</label>
              <input dir="auto" id="uask_cf_name" type="text" name="uask_cf_name" required maxlength="100">
            </div>
            <div class="uask-cf-row">
              <label for="uask_cf_email"><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Email Address', 'universal-adsense-kit' ), 'cf_email' ) ); ?> *</label>
              <input dir="ltr" id="uask_cf_email" type="email" name="uask_cf_email" required maxlength="140">
            </div>
            <div class="uask-cf-row">
              <label for="uask_cf_subject"><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Subject', 'universal-adsense-kit' ), 'cf_subject' ) ); ?> *</label>
              <input dir="auto" id="uask_cf_subject" type="text" name="uask_cf_subject" required maxlength="160">
            </div>
            <div class="uask-cf-row">
              <label for="uask_cf_message"><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Message', 'universal-adsense-kit' ), 'cf_message' ) ); ?> *</label>
              <textarea dir="auto" id="uask_cf_message" name="uask_cf_message" rows="5" required maxlength="3000"></textarea>
            </div>
            <button type="submit" class="ap-btn"><?php echo esc_html( apply_filters( 'uask_translate_ui', __( 'Send Message', 'universal-adsense-kit' ), 'cf_send' ) ); ?></button>
          </form>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Process contact submission safely, store in DB inbox, and send notification email.
     */
    public static function handle_frontend_submission() {
        if ( empty( $_POST['uask_cf_submit'] ) ) {
            return;
        }

        $redirect_base = wp_get_referer() ?: home_url( '/contact-us/' );

        if ( ! isset( $_POST['uask_cf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['uask_cf_nonce'] ) ), 'uask_contact_submit' ) ) {
            wp_safe_redirect( add_query_arg( 'uask_cf', 'error', $redirect_base ) );
            exit;
        }

        // Silent honeypot + minimum human interaction timing check (2 seconds).
        $hp = trim( (string) wp_unslash( $_POST['uask_website_hp'] ?? '' ) );
        $ts = (int) ( $_POST['uask_cf_ts'] ?? 0 );
        if ( '' !== $hp || ( $ts > 0 && ( time() - $ts ) < 2 ) ) {
            wp_safe_redirect( add_query_arg( 'uask_cf', 'sent', $redirect_base ) );
            exit;
        }

        $ip_raw  = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
        $ip_hash = hash( 'sha256', $ip_raw . wp_salt( 'nonce' ) );
        $rate_k  = 'uask_cf_rate_' . substr( $ip_hash, 0, 16 );
        if ( get_transient( $rate_k ) ) {
            wp_safe_redirect( add_query_arg( 'uask_cf', 'rate', $redirect_base ) );
            exit;
        }

        $name    = sanitize_text_field( wp_unslash( $_POST['uask_cf_name'] ?? '' ) );
        $email   = sanitize_email( wp_unslash( $_POST['uask_cf_email'] ?? '' ) );
        $subject = sanitize_text_field( wp_unslash( $_POST['uask_cf_subject'] ?? '' ) );
        $message = sanitize_textarea_field( wp_unslash( $_POST['uask_cf_message'] ?? '' ) );
        $cut     = static function ( $s, $max ) {
            return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max, 'UTF-8' ) : substr( $s, 0, $max );
        };
        $name    = $cut( $name, 120 );
        $email   = $cut( $email, 160 );
        $subject = $cut( $subject, 200 );
        $message = $cut( $message, 5000 );

        if ( '' === $name || ! is_email( $email ) || '' === $subject || '' === $message ) {
            wp_safe_redirect( add_query_arg( 'uask_cf', 'error', $redirect_base ) );
            exit;
        }

        self::ensure_table();
        global $wpdb;
        $stored = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            self::table_name(),
            array(
                'sender_name'  => $name,
                'sender_email' => $email,
                'subject'      => $subject,
                'message'      => $message,
                'ip_hash'      => $ip_hash,
                'status'       => 'unread',
                'created_at'   => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $stored ) {
            set_transient( $rate_k, 1, 60 );
            delete_transient( 'uask_unread_count' );
        }

        $seo           = class_exists( 'UASK_AdSense_SEO' ) ? UASK_AdSense_SEO::get_settings() : get_option( 'uask_seo_settings', array() );
        $forward_email = sanitize_email( (string) ( $seo['forward_email'] ?? '' ) );
        $target_email  = is_email( $forward_email ) ? $forward_email : get_option( 'admin_email' );
        $site_name     = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
        $site_host     = wp_parse_url( home_url(), PHP_URL_HOST );
        $mail_body     = "New contact inquiry on {$site_name} ({$site_host}):\n\n"
            . "Name: {$name}\n"
            . "Email: {$email}\n"
            . "Subject: {$subject}\n\n"
            . "Message:\n{$message}\n";

        $safe_name = trim( (string) preg_replace( '/[,;<>"\r\n]+/', ' ', $name ) );
        $mailed = wp_mail(
            $target_email,
            "[{$site_name}] Contact: {$subject}",
            $mail_body,
            array( 'Reply-To: ' . ( '' !== $safe_name ? $safe_name . ' <' . $email . '>' : $email ) )
        );

        wp_safe_redirect( add_query_arg( 'uask_cf', ( $stored || $mailed ) ? 'sent' : 'error', $redirect_base ) . '#uask-contact-form' );
        exit;
    }

    /**
     * Handle mark-read / delete actions inside Admin Inbox.
     */
    public static function handle_inbox_action() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
            wp_die( 'Invalid request method.', 'Forbidden', array( 'response' => 405 ) );
        }
        check_admin_referer( 'uask_inbox_action' );

        $op = sanitize_key( wp_unslash( $_POST['op'] ?? '' ) );
        $id = absint( $_POST['id'] ?? 0 );

        if ( $id > 0 ) {
            self::ensure_table();
            global $wpdb;
            $table = self::table_name();
            if ( 'read' === $op ) {
                if ( false !== $wpdb->update( $table, array( 'status' => 'read' ), array( 'id' => $id ), array( '%s' ), array( '%d' ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                    delete_transient( 'uask_unread_count' );
                }
            } elseif ( 'delete' === $op ) {
                if ( false !== $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
                    delete_transient( 'uask_unread_count' );
                }
            }
        }

        wp_safe_redirect( admin_url( 'admin.php?page=uask-inbox' ) );
        exit;
    }

    /**
     * Render Admin Inbox screen.
     */
    public static function render_inbox_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        self::ensure_table();
        global $wpdb;
        $table = self::table_name();
        $rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 100" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        ?>
        <div class="wrap uask-wrap uask-inbox-page">
          <h1><?php esc_html_e( 'Contact Form Inbox', 'universal-adsense-kit' ); ?></h1>
          <p class="description">
            <?php esc_html_e( 'Every message submitted via [uask_contact_form] is saved safely here (even if PHP mail() is unconfigured on your hosting) and forwarded to your admin email.', 'universal-adsense-kit' ); ?>
          </p>

          <?php if ( empty( $rows ) ) : ?>
            <div class="uask-card">
              <p><?php esc_html_e( 'No contact inquiries yet. Your Contact Us page form is active and ready.', 'universal-adsense-kit' ); ?></p>
            </div>
          <?php else : ?>
            <div class="uask-inbox-table-wrap">
            <table class="widefat striped" style="margin-top:16px;">
              <thead>
                <tr>
                  <th>Status</th>
                  <th>From</th>
                  <th>Subject &amp; Message</th>
                  <th>Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ( $rows as $row ) : ?>
                  <tr>
                    <td>
                      <span class="uask-pill <?php echo ( 'unread' === $row->status ) ? 'uask-pill-warn' : 'uask-pill-ok'; ?>">
                        <?php echo esc_html( ucfirst( $row->status ) ); ?>
                      </span>
                    </td>
                    <td>
                      <strong><?php echo esc_html( $row->sender_name ); ?></strong><br>
                      <a href="mailto:<?php echo esc_attr( $row->sender_email ); ?>"><?php echo esc_html( $row->sender_email ); ?></a>
                    </td>
                    <td>
                      <strong><?php echo esc_html( $row->subject ); ?></strong>
                      <p style="margin:6px 0 0;white-space:pre-line;"><?php echo esc_html( $row->message ); ?></p>
                    </td>
                    <td><?php echo esc_html( $row->created_at ); ?></td>
                    <td>
                      <?php if ( 'unread' === $row->status ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                          <?php wp_nonce_field( 'uask_inbox_action' ); ?>
                          <input type="hidden" name="action" value="uask_inbox_action">
                          <input type="hidden" name="op" value="read">
                          <input type="hidden" name="id" value="<?php echo esc_attr( (string) (int) $row->id ); ?>">
                          <button type="submit" class="button button-small">Mark Read</button>
                        </form>
                      <?php endif; ?>
                      <a class="button button-small" href="mailto:<?php echo esc_attr( $row->sender_email ); ?>?subject=<?php echo rawurlencode( 'Re: ' . $row->subject ); ?>">Reply</a>
                      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" onsubmit="return confirm('Delete this message?');">
                        <?php wp_nonce_field( 'uask_inbox_action' ); ?>
                        <input type="hidden" name="action" value="uask_inbox_action">
                        <input type="hidden" name="op" value="delete">
                        <input type="hidden" name="id" value="<?php echo esc_attr( (string) (int) $row->id ); ?>">
                        <button type="submit" class="button button-small" style="color:#b91c1c;">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            </div>
          <?php endif; ?>
        </div>
        <?php
    }
}
