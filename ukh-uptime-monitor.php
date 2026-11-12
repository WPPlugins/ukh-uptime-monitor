<?php
/**
 * Plugin Name: UKH Uptime Monitor
 * Plugin URI:  https://www.ukhtechnologies.my.id/ukh-uptime-monitor
 * Description: Know the moment your WordPress site goes down — free uptime monitoring with instant email and Telegram alerts, response-time tracking and a public status page.
 * Version: 1.1.0
 * Author: UKH Technologies
 * Author URI: https://www.ukhtechnologies.my.id
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ukh-uptime-monitor
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('UKHUG_VERSION', '1.1.0');
define('UKHUG_PATH', plugin_dir_path(__FILE__));
define('UKHUG_URL', plugin_dir_url(__FILE__));
define('UKHUG_TABLE', 'ukhug_logs');

class UKHUG_Monitor {

    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);

        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_ukhug_check_now', [$this, 'ajax_check_now']);
        add_action('wp_ajax_ukhug_dismiss_alert', [$this, 'ajax_dismiss_alert']);
        add_action('wp_ajax_ukhug_test_telegram', [$this, 'ajax_test_telegram']);

        add_action('ukhug_ping_event', [$this, 'ping_site']);

        add_shortcode('ukhug_status', [$this, 'status_shortcode']);

        add_action('wp_dashboard_setup', [$this, 'dashboard_widget']);

        add_action('admin_init', [$this, 'register_settings']);
    }

    public function load_textdomain() {
        load_plugin_textdomain('ukh-uptime-monitor', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    public function activate() {
        global $wpdb;
        $table = $wpdb->prefix . UKHUG_TABLE;

        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            check_time DATETIME NOT NULL,
            status_code INT NOT NULL DEFAULT 0,
            response_time FLOAT NOT NULL DEFAULT 0,
            is_up TINYINT(1) NOT NULL DEFAULT 1,
            error_message VARCHAR(500) DEFAULT '',
            PRIMARY KEY (id),
            KEY idx_check_time (check_time),
            KEY idx_is_up (is_up)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        if (!wp_next_scheduled('ukhug_ping_event')) {
            wp_schedule_event(time(), 'ukhug_five_minutes', 'ukhug_ping_event');
        }

        if (false === get_option('ukhug_alert_email')) {
            update_option('ukhug_alert_email', get_option('admin_email'));
        }
        if (false === get_option('ukhug_site_url')) {
            update_option('ukhug_site_url', home_url());
        }
        if (false === get_option('ukhug_is_down')) {
            update_option('ukhug_is_down', 0);
        }
        update_option('ukhug_activated_at', current_time('mysql'));
    }

    public function deactivate() {
        wp_clear_scheduled_hook('ukhug_ping_event');
    }

    public function register_settings() {
        register_setting('ukhug_settings', 'ukhug_alert_email', 'sanitize_email');
        register_setting('ukhug_settings', 'ukhug_site_url', 'esc_url_raw');
        register_setting('ukhug_settings', 'ukhug_show_credit', 'absint');
        register_setting('ukhug_settings', 'ukhug_telegram_enabled', 'absint');
        register_setting('ukhug_settings', 'ukhug_telegram_token', 'sanitize_text_field');
        register_setting('ukhug_settings', 'ukhug_telegram_chat_id', 'sanitize_text_field');
    }

    public function admin_menu() {
        add_menu_page(
            'UKH Uptime Monitor',
            'UKH Uptime Monitor',
            'manage_options',
            'ukh-uptime-monitor',
            [$this, 'admin_page'],
            'dashicons-shield-alt2',
            30
        );
    }

    public function enqueue_assets($hook) {
        if ($hook !== 'toplevel_page_ukh-uptime-monitor') return;
        wp_enqueue_style('ukhug-admin', UKHUG_URL . 'assets/admin.css', [], UKHUG_VERSION);
        wp_enqueue_script('ukhug-admin', UKHUG_URL . 'assets/admin.js', ['jquery'], UKHUG_VERSION, true);
        wp_localize_script('ukhug-admin', 'UKHUG', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('ukhug_nonce'),
            'i18n'    => [
                'checking'       => __('Checking...', 'ukh-uptime-monitor'),
                'site_down'      => __('Site appears DOWN', 'ukh-uptime-monitor'),
                'site_up'        => __('Site is UP', 'ukh-uptime-monitor'),
                'error'          => __('Error occurred', 'ukh-uptime-monitor'),
                'check_now'      => __('Check Now', 'ukh-uptime-monitor'),
                'request_failed' => __('Request failed', 'ukh-uptime-monitor'),
                'telegram_testing' => __('Testing...', 'ukh-uptime-monitor'),
                'telegram_sent'  => __('Test message sent. Check Telegram.', 'ukh-uptime-monitor'),
                'telegram_failed' => __('Test failed. Check the bot token and chat ID.', 'ukh-uptime-monitor'),
                'send_test'      => __('Send Test Message', 'ukh-uptime-monitor'),
            ],
        ]);
    }

    public function ping_site() {
        $site_url = get_option('ukhug_site_url', home_url());
        $start = microtime(true);

        $response = wp_remote_get($site_url, [
            'timeout'    => 30,
            'sslverify'  => true,
            'user-agent' => 'UKH-Uptime-Monitor/' . UKHUG_VERSION,
        ]);

        $elapsed = round((microtime(true) - $start) * 1000, 2);
        $is_up = !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
        $status_code = is_wp_error($response) ? 0 : wp_remote_retrieve_response_code($response);
        $error_msg = is_wp_error($response) ? $response->get_error_message() : '';

        $this->log_check($status_code, $elapsed, $is_up, $error_msg);

        $was_down = get_option('ukhug_is_down', 0);

        if (!$is_up && !$was_down) {
            update_option('ukhug_is_down', 1);
            update_option('ukhug_down_since', current_time('mysql'));
            $this->send_alert('down', $site_url, $error_msg, $elapsed);
        } elseif ($is_up && $was_down) {
            update_option('ukhug_is_down', 0);
            $down_since = get_option('ukhug_down_since', '');
            $this->send_alert('up', $site_url, '', $elapsed, $down_since);
            delete_option('ukhug_down_since');
        }

        global $wpdb;
        $table = $wpdb->prefix . UKHUG_TABLE;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $wpdb->query("DELETE FROM $table WHERE check_time < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    }

    private function log_check($status_code, $response_time, $is_up, $error_message) {
        global $wpdb;
        $table = $wpdb->prefix . UKHUG_TABLE;

        $wpdb->insert($table, [
            'check_time'    => current_time('mysql'),
            'status_code'   => $status_code,
            'response_time' => $response_time,
            'is_up'         => $is_up ? 1 : 0,
            'error_message' => substr($error_message, 0, 500),
        ]);
    }

    private function send_alert($type, $site_url, $error_msg = '', $response_time = 0, $down_since = '') {
        $admin_email = get_option('ukhug_alert_email', get_option('admin_email'));
        $blog_name = get_bloginfo('name');

        if ($type === 'down') {
            $subject = sprintf(__('[DOWN] %s is offline!', 'ukh-uptime-monitor'), $blog_name);
            $body = "⚠️ " . sprintf(
                __("Uptime Alert: %s is DOWN\n\nSite: %s\nDetected at: %s\nError: %s\nResponse time: %sms\n\nPlease check your site immediately.\nDashboard: %s", 'ukh-uptime-monitor'),
                $blog_name,
                $site_url,
                current_time('mysql'),
                $error_msg ?: __('No response', 'ukh-uptime-monitor'),
                $response_time,
                admin_url('admin.php?page=ukh-uptime-monitor')
            );
        } else {
            $duration = $down_since ? $this->calc_duration($down_since) : __('unknown', 'ukh-uptime-monitor');
            $subject = sprintf(__('[UP] %s is back online', 'ukh-uptime-monitor'), $blog_name);
            $body = "✅ " . sprintf(
                __("Uptime Alert: %s is back ONLINE\n\nSite: %s\nRestored at: %s\nDowntime duration: %s\nResponse time: %sms\n\nDashboard: %s", 'ukh-uptime-monitor'),
                $blog_name,
                $site_url,
                current_time('mysql'),
                $duration,
                $response_time,
                admin_url('admin.php?page=ukh-uptime-monitor')
            );
        }

        wp_mail($admin_email, $subject, $body);

        // Telegram alert (same event, shorter message). A Telegram failure
        // must never block the email alert above.
        if ($type === 'down') {
            $tg = "⚠️ " . sprintf(
                __("Uptime Alert: %s is DOWN\nSite: %s\nDetected at: %s\nError: %s", 'ukh-uptime-monitor'),
                $blog_name,
                $site_url,
                current_time('mysql'),
                $error_msg ?: __('No response', 'ukh-uptime-monitor')
            );
        } else {
            $tg = "✅ " . sprintf(
                __("Uptime Alert: %s is back ONLINE\nSite: %s\nRestored at: %s\nDowntime duration: %s", 'ukh-uptime-monitor'),
                $blog_name,
                $site_url,
                current_time('mysql'),
                $duration
            );
        }
        $this->send_telegram($tg);
    }

    /**
     * Send a plain-text message via a Telegram bot.
     * Returns true only when Telegram answers ok. Never throws.
     */
    private function send_telegram($message) {
        if (!get_option('ukhug_telegram_enabled', 0)) return false;
        $token = trim((string) get_option('ukhug_telegram_token', ''));
        $chat_id = trim((string) get_option('ukhug_telegram_chat_id', ''));
        if ($token === '' || $chat_id === '') return false;

        $response = wp_remote_post(
            'https://api.telegram.org/bot' . $token . '/sendMessage',
            [
                'timeout'   => 15,
                'sslverify' => true,
                'body'      => [
                    'chat_id' => $chat_id,
                    'text'    => $message,
                ],
            ]
        );
        if (is_wp_error($response)) return false;
        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code !== 200) return false;
        $data = json_decode(wp_remote_retrieve_body($response), true);
        return is_array($data) && !empty($data['ok']);
    }

    public function ajax_test_telegram() {
        check_ajax_referer('ukhug_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_die();

        if (!get_option('ukhug_telegram_enabled', 0) ||
            trim((string) get_option('ukhug_telegram_token', '')) === '' ||
            trim((string) get_option('ukhug_telegram_chat_id', '')) === '') {
            wp_send_json([
                'success' => false,
                'message' => __('Telegram is not configured. Enable it and fill in the bot token and chat ID first.', 'ukh-uptime-monitor'),
            ]);
        }

        $test = sprintf(
            // translators: %s: site name.
            __('UKH Uptime Monitor: test message from %s. Telegram alerts are working.', 'ukh-uptime-monitor'),
            get_bloginfo('name')
        );
        if ($this->send_telegram($test)) {
            wp_send_json([
                'success' => true,
                'message' => __('Test message sent. Check Telegram.', 'ukh-uptime-monitor'),
            ]);
        }
        wp_send_json([
            'success' => false,
            'message' => __('Test failed. Check the bot token and chat ID.', 'ukh-uptime-monitor'),
        ]);
    }

    private function calc_duration($down_since) {
        $then = strtotime($down_since);
        $now = time();
        $diff = $now - $then;

        if ($diff < 60) return sprintf(_n('%d second', '%d seconds', $diff, 'ukh-uptime-monitor'), $diff);
        if ($diff < 3600) {
            $m = floor($diff / 60);
            return sprintf(_n('%d minute', '%d minutes', $m, 'ukh-uptime-monitor'), $m);
        }
        if ($diff < 86400) {
            $h = floor($diff / 3600);
            $m = floor(($diff % 3600) / 60);
            return sprintf(_n('%d hour', '%d hours', $h, 'ukh-uptime-monitor'), $h) . ' ' .
                   sprintf(_n('%d minute', '%d minutes', $m, 'ukh-uptime-monitor'), $m);
        }
        $d = floor($diff / 86400);
        $h = floor(($diff % 86400) / 3600);
        return sprintf(_n('%d day', '%d days', $d, 'ukh-uptime-monitor'), $d) . ' ' .
               sprintf(_n('%d hour', '%d hours', $h, 'ukh-uptime-monitor'), $h);
    }

    public function admin_page() {
        global $wpdb;
        $table = $wpdb->prefix . UKHUG_TABLE;

        $is_down = get_option('ukhug_is_down', 0);
        $down_since = get_option('ukhug_down_since', '');
        $site_url = get_option('ukhug_site_url', home_url());

        $stats = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $total_24h = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 1 DAY)");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $up_24h = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 1 DAY) AND is_up = 1");
        $stats['24h'] = $total_24h > 0 ? round(($up_24h / $total_24h) * 100, 2) : 100;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $total_7d = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $up_7d = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND is_up = 1");
        $stats['7d'] = $total_7d > 0 ? round(($up_7d / $total_7d) * 100, 2) : 100;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $total_30d = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $up_30d = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND is_up = 1");
        $stats['30d'] = $total_30d > 0 ? round(($up_30d / $total_30d) * 100, 2) : 100;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $avg_response = $wpdb->get_var("SELECT AVG(response_time) FROM $table WHERE check_time >= DATE_SUB(NOW(), INTERVAL 1 DAY) AND is_up = 1");
        $avg_response = $avg_response ? round($avg_response, 2) : 0;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $recent = $wpdb->get_results("SELECT * FROM $table ORDER BY check_time DESC LIMIT 50");

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $total_checks = $wpdb->get_var("SELECT COUNT(*) FROM $table");

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $last = $wpdb->get_row("SELECT * FROM $table ORDER BY check_time DESC LIMIT 1");

        include UKHUG_PATH . 'templates/admin-page.php';
    }

    public function ajax_check_now() {
        check_ajax_referer('ukhug_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_die();

        $this->ping_site();

        wp_send_json([
            'success' => true,
            'message' => __('Check completed. Site status updated.', 'ukh-uptime-monitor'),
            'is_down' => get_option('ukhug_is_down', 0),
        ]);
    }

    public function ajax_dismiss_alert() {
        check_ajax_referer('ukhug_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_die();

        update_option('ukhug_is_down', 0);
        delete_option('ukhug_down_since');

        wp_send_json(['success' => true]);
    }

    public function status_shortcode() {
        global $wpdb;
        $table = $wpdb->prefix . UKHUG_TABLE;

        $is_down = get_option('ukhug_is_down', 0);
        $site_url = get_option('ukhug_site_url', home_url());

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE check_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $up = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE check_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND is_up = 1");
        $uptime = $total > 0 ? round(($up / $total) * 100, 2) : 100;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $avg = $wpdb->get_var("SELECT AVG(response_time) FROM $table WHERE check_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR) AND is_up = 1");
        $avg = $avg ? round($avg, 2) : 0;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $last = $wpdb->get_row("SELECT * FROM $table ORDER BY check_time DESC LIMIT 1");

        ob_start();
        include UKHUG_PATH . 'templates/status-page.php';
        return ob_get_clean();
    }

    public function dashboard_widget() {
        wp_add_dashboard_widget(
            'ukhug_dashboard_widget',
            '🛡️ UKH Uptime Monitor',
            [$this, 'render_dashboard_widget']
        );
    }

    public function render_dashboard_widget() {
        global $wpdb;
        $table = $wpdb->prefix . UKHUG_TABLE;

        $is_down = get_option('ukhug_is_down', 0);
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE check_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $up = $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE check_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR) AND is_up = 1");
        $uptime_24h = $total > 0 ? round(($up / $total) * 100, 2) : 100;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $last = $wpdb->get_row("SELECT * FROM $table ORDER BY check_time DESC LIMIT 1");
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
        $avg = $wpdb->get_var("SELECT AVG(response_time) FROM $table WHERE check_time >= DATE_SUB(NOW(), INTERVAL 24 HOUR) AND is_up = 1");
        $avg = $avg ? round($avg, 2) : 0;

        include UKHUG_PATH . 'templates/dashboard-widget.php';
    }
}

// Custom cron interval (5 minutes) — prefixed to avoid collisions.
add_filter('cron_schedules', function($schedules) {
    if (!isset($schedules['ukhug_five_minutes'])) {
        $schedules['ukhug_five_minutes'] = [
            'interval' => 300,
            'display'  => __('Every 5 Minutes', 'ukh-uptime-monitor'),
        ];
    }
    return $schedules;
});

UKHUG_Monitor::instance();
