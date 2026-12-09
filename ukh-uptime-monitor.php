<?php
/**
 * Plugin Name: UKH Uptime Monitor
 * Plugin URI:  https://www.ukhtechnologies.my.id/ukh-uptime-monitor
 * Description: Know the moment your WordPress site goes down — free uptime monitoring with instant email and Telegram alerts, response-time tracking and a public status page.
 * Version: 1.2.0
 * Author: UKH Technologies
 * Author URI: https://www.ukhtechnologies.my.id
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ukh-uptime-monitor
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('UKHUG_VERSION', '1.2.0');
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
        add_action('wp_ajax_ukhug_activate_license', [$this, 'ajax_activate_license']);
        add_action('wp_ajax_ukhug_deactivate_license', [$this, 'ajax_deactivate_license']);
        add_action('wp_ajax_ukhug_php2shell_check', [$this, 'ajax_php2shell_check']);
        add_action('update_option_ukhug_check_interval', [$this, 'reschedule_ping'], 10, 2);

        add_action('ukhug_ping_event', [$this, 'ping_site']);

        add_shortcode('ukhug_status', [$this, 'status_shortcode']);

        add_action('wp_dashboard_setup', [$this, 'dashboard_widget']);

        add_action('admin_init', [$this, 'register_settings']);
    }

    public function load_textdomain() {
        // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- The bundled languages/*.mo (e.g. id_ID, translated by us) is the only Indonesian translation; translate.wordpress.org has none yet, so this call stays until GlotPress is populated.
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
            wp_schedule_event(time(), $this->ping_schedule_name(), 'ukhug_ping_event');
        }

        if (false === get_option('ukhug_check_interval')) {
            update_option('ukhug_check_interval', '300');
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

    /**
     * Cron schedule name for the ping event, from the check-interval option.
     * 60 seconds is a Pro feature; anything else falls back to 5 minutes.
     */
    private function ping_schedule_name() {
        if ($this->is_pro() && get_option('ukhug_check_interval', '300') === '60') {
            return 'ukhug_one_minute';
        }
        return 'ukhug_five_minutes';
    }

    /**
     * Re-schedule the ping event when the check interval changes.
     */
    public function reschedule_ping($old_value, $new_value) {
        wp_clear_scheduled_hook('ukhug_ping_event');
        wp_schedule_event(time(), $this->ping_schedule_name(), 'ukhug_ping_event');
    }

    public function register_settings() {
        register_setting('ukhug_settings', 'ukhug_alert_email', 'sanitize_email');
        register_setting('ukhug_settings', 'ukhug_site_url', 'esc_url_raw');
        register_setting('ukhug_settings', 'ukhug_show_credit', 'absint');
        register_setting('ukhug_settings', 'ukhug_check_interval', [$this, 'sanitize_check_interval']);
        register_setting('ukhug_settings', 'ukhug_telegram_enabled', 'absint');
        register_setting('ukhug_settings', 'ukhug_telegram_token', 'sanitize_text_field');
        register_setting('ukhug_settings', 'ukhug_telegram_chat_id', 'sanitize_text_field');
    }

    /**
     * Only '300' (free) or '60' (Pro) are accepted. A 1-minute interval
     * without an active Pro license silently falls back to 5 minutes.
     */
    public function sanitize_check_interval($value) {
        if ($value === '60' && $this->is_pro()) {
            return '60';
        }
        return '300';
    }

    // ---- Pro license -------------------------------------------------

    /**
     * Pro is active when a well-formed license key is stored, its status
     * is 'active', and it has not expired. Keys are verified against the
     * license server on activation (and re-checked weekly); if the server
     * cannot be reached at activation time, a well-formed key is accepted
     * provisionally and verified automatically later.
     */
    public function is_pro() {
        $key = trim((string) get_option('ukhug_pro_license_key', ''));
        if ($key === '' || !$this->is_valid_license_format($key)
            || get_option('ukhug_pro_license_status', '') !== 'active') {
            return false;
        }
        $expires = get_option('ukhug_pro_license_expires', '');
        if ($expires !== '' && $expires < current_time('Y-m-d')) {
            return false;
        }
        return true;
    }

    /**
     * Key format: UKH-PRO-XXXX-XXXX-XXXX (4 groups of 4 A-Z / 0-9).
     */
    public function is_valid_license_format($key) {
        return (bool) preg_match('/^UKH-PRO-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', strtoupper(trim($key)));
    }

    public function ajax_activate_license() {
        check_ajax_referer('ukhug_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_die();

        $key = isset($_POST['license_key']) ? strtoupper(sanitize_text_field(wp_unslash($_POST['license_key']))) : '';
        if (!$this->is_valid_license_format($key)) {
            wp_send_json([
                'success' => false,
                'message' => __('Invalid license key format. A Pro key looks like UKH-PRO-XXXX-XXXX-XXXX.', 'ukh-uptime-monitor'),
            ]);
        }
        $verify = $this->remote_verify_license($key);
        if ($verify['status'] === 'invalid') {
            wp_send_json([
                'success' => false,
                'message' => __('This license key is not valid. Check the key or contact support.', 'ukh-uptime-monitor'),
            ]);
        }
        update_option('ukhug_pro_license_key', $key);
        update_option('ukhug_pro_license_status', 'active');
        if ($verify['status'] === 'valid' && !empty($verify['expires'])) {
            update_option('ukhug_pro_license_expires', $verify['expires']);
            update_option('ukhug_pro_last_verify', current_time('mysql'));
            $message = __('Pro activated. 1-minute checks and the PHP2Shell check are now unlocked.', 'ukh-uptime-monitor');
        } else {
            // License server unreachable: accept the well-formed key now,
            // re-verify automatically on the next admin page load.
            delete_option('ukhug_pro_license_expires');
            set_transient('ukhug_pro_reverify', 1, DAY_IN_SECONDS);
            $message = __('Pro activated, but the license server could not be reached. The key will be verified automatically.', 'ukh-uptime-monitor');
        }
        wp_send_json([
            'success' => true,
            'message' => $message,
        ]);
    }

    /**
     * Verify a license key against the license server
     * (https://www.ukhtechnologies.my.id/api/license-verify).
     * Returns ['status' => 'valid'|'invalid'|'unknown', 'expires' => 'YYYY-MM-DD'|null].
     * 'unknown' means the server could not be reached — never throws.
     */
    public function remote_verify_license($key) {
        $response = wp_remote_post('https://www.ukhtechnologies.my.id/api/license-verify/', [
            'timeout'   => 10,
            'sslverify' => true,
            'body'      => ['license_key' => $key],
        ]);
        if (is_wp_error($response)) return ['status' => 'unknown', 'expires' => null];
        if ((int) wp_remote_retrieve_response_code($response) !== 200) return ['status' => 'unknown', 'expires' => null];
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($data) || !isset($data['valid'])) return ['status' => 'unknown', 'expires' => null];
        if (empty($data['valid'])) return ['status' => 'invalid', 'expires' => null];
        return ['status' => 'valid', 'expires' => isset($data['expires']) ? sanitize_text_field($data['expires']) : null];
    }

    /**
     * Re-verify the stored key when a previous activation could not reach
     * the license server, or when the last check is over 7 days old.
     * A key the server calls invalid is deactivated silently.
     */
    public function maybe_reverify_license() {
        $key = trim((string) get_option('ukhug_pro_license_key', ''));
        if ($key === '' || get_option('ukhug_pro_license_status', '') !== 'active') return;
        $needs_check = (bool) get_transient('ukhug_pro_reverify');
        $last = get_option('ukhug_pro_last_verify', '');
        if (!$needs_check && $last !== '' && (time() - strtotime($last)) < 7 * DAY_IN_SECONDS) return;
        $verify = $this->remote_verify_license($key);
        if ($verify['status'] === 'invalid') {
            delete_option('ukhug_pro_license_key');
            delete_option('ukhug_pro_license_status');
            delete_option('ukhug_pro_license_expires');
            delete_option('ukhug_pro_last_verify');
            delete_transient('ukhug_pro_reverify');
            return;
        }
        if ($verify['status'] === 'valid') {
            if (!empty($verify['expires'])) update_option('ukhug_pro_license_expires', $verify['expires']);
            update_option('ukhug_pro_last_verify', current_time('mysql'));
            delete_transient('ukhug_pro_reverify');
        }
        // 'unknown': leave everything as-is; the retry stays scheduled.
    }

    public function ajax_deactivate_license() {
        check_ajax_referer('ukhug_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_die();

        delete_option('ukhug_pro_license_key');
        delete_option('ukhug_pro_license_status');
        delete_option('ukhug_pro_license_expires');
        delete_option('ukhug_pro_last_verify');
        delete_transient('ukhug_pro_reverify');
        // Back to the free 5-minute interval.
        if (get_option('ukhug_check_interval', '300') === '60') {
            update_option('ukhug_check_interval', '300');
        }
        wp_send_json([
            'success' => true,
            'message' => __('Pro deactivated. The site is back on the free 5-minute checks.', 'ukh-uptime-monitor'),
        ]);
    }

    public function admin_menu() {
        add_menu_page(
            'UKH Uptime Monitor',
            'UKH Uptime Monitor',
            'manage_options',
            'ukh-uptime-monitor',
            [$this, 'admin_page'],
            'dashicons-shield-alt',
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
                'license_activating' => __('Activating...', 'ukh-uptime-monitor'),
                'license_deactivating' => __('Deactivating...', 'ukh-uptime-monitor'),
                'activate'       => __('Activate', 'ukh-uptime-monitor'),
                'deactivate'     => __('Deactivate', 'ukh-uptime-monitor'),
                'php2shell_scanning' => __('Scanning...', 'ukh-uptime-monitor'),
                'php2shell_run'  => __('Run PHP2Shell Check', 'ukh-uptime-monitor'),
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

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- $wpdb->insert() is the proper API for our custom table; no higher-level WP API exists for it.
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
            /* translators: %s: site name. */
            $subject = sprintf(__('[DOWN] %s is offline!', 'ukh-uptime-monitor'), $blog_name);
            $body = "⚠️ " . sprintf(
                /* translators: 1: site name. 2: monitored site URL. 3: detection date and time. 4: error message. 5: response time in milliseconds. 6: plugin dashboard URL. */
                __('Uptime Alert: %1$s is DOWN

Site: %2$s
Detected at: %3$s
Error: %4$s
Response time: %5$sms

Please check your site immediately.
Dashboard: %6$s', 'ukh-uptime-monitor'),
                $blog_name,
                $site_url,
                current_time('mysql'),
                $error_msg ?: __('No response', 'ukh-uptime-monitor'),
                $response_time,
                admin_url('admin.php?page=ukh-uptime-monitor')
            );
        } else {
            $duration = $down_since ? $this->calc_duration($down_since) : __('unknown', 'ukh-uptime-monitor');
            /* translators: %s: site name. */
            $subject = sprintf(__('[UP] %s is back online', 'ukh-uptime-monitor'), $blog_name);
            $body = "✅ " . sprintf(
                /* translators: 1: site name. 2: monitored site URL. 3: restoration date and time. 4: downtime duration. 5: response time in milliseconds. 6: plugin dashboard URL. */
                __('Uptime Alert: %1$s is back ONLINE

Site: %2$s
Restored at: %3$s
Downtime duration: %4$s
Response time: %5$sms

Dashboard: %6$s', 'ukh-uptime-monitor'),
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
                /* translators: 1: site name. 2: monitored site URL. 3: detection date and time. 4: error message. */
                __('Uptime Alert: %1$s is DOWN
Site: %2$s
Detected at: %3$s
Error: %4$s', 'ukh-uptime-monitor'),
                $blog_name,
                $site_url,
                current_time('mysql'),
                $error_msg ?: __('No response', 'ukh-uptime-monitor')
            );
        } else {
            $tg = "✅ " . sprintf(
                /* translators: 1: site name. 2: monitored site URL. 3: restoration date and time. 4: downtime duration. */
                __('Uptime Alert: %1$s is back ONLINE
Site: %2$s
Restored at: %3$s
Downtime duration: %4$s', 'ukh-uptime-monitor'),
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

    // ---- PHP2Shell check (Pro) -----------------------------------------

    /**
     * First fixed release per PHP branch for PHP2Shell
     * (CVE-2026-109618 and CVE-2026-109619 — critical PHP multipart
     * parser bugs, CVSS 9.2, disclosed 2026-10-21). Branches 8.1 and
     * older are end-of-life: vulnerable with no official fix.
     */
    private function php2shell_fixed_versions() {
        return [
            '8.2' => '8.2.35',
            '8.3' => '8.3.36',
            '8.4' => '8.4.27',
            '8.5' => '8.5.12',
            // PHP 8.6.0 (GA 2026-11-19) ships with the fix — RC4 already
            // carried it. Without this row, 8.6.x would report UNKNOWN.
            '8.6' => '8.6.0',
        ];
    }

    /**
     * Version-based PHP2Shell verdict for this site's PHP runtime.
     * Deliberately detection-only: it compares the running PHP version
     * against the fixed releases. It never sends exploit probes (the
     * published behavioral probes can crash PHP workers) and it cannot
     * tell whether an attack already happened — only whether this PHP
     * build is in a vulnerable range.
     */
    public function get_php2shell_status() {
        $version = PHP_VERSION;
        $parts = explode('.', $version);
        $branch = $parts[0] . '.' . (isset($parts[1]) ? $parts[1] : '0');
        $fixed = $this->php2shell_fixed_versions();

        $result = [
            'php_version' => $version,
            'branch'      => $branch,
            'sapi'        => php_sapi_name(),
            'expose_php'  => ini_get('expose_php') ? '1' : '0',
            'verdict'     => 'unknown',
            'fixed_in'    => '',
            'eol'         => false,
            'checked_at'  => current_time('mysql'),
        ];

        if (isset($fixed[$branch])) {
            $result['fixed_in'] = $fixed[$branch];
            $result['verdict'] = version_compare($version, $fixed[$branch], '>=') ? 'patched' : 'vulnerable';
        } elseif (version_compare($branch, '8.2', '<')) {
            // PHP 8.1 and older: end-of-life, no official fix exists.
            $result['verdict'] = 'vulnerable';
            $result['eol'] = true;
        }
        // Newer branch than we know fixed releases for: verdict stays unknown.
        return $result;
    }

    public function php2shell_recommendation($status) {
        if ($status['verdict'] === 'patched') {
            return __('Your PHP version includes the fix for PHP2Shell. Keep PHP updated — new security releases come out regularly.', 'ukh-uptime-monitor');
        }
        if ($status['verdict'] === 'vulnerable' && $status['eol']) {
            return __('Your PHP branch is end-of-life and has no official fix. Upgrade to a supported PHP branch (8.2 or newer) and update to its fixed release as soon as possible.', 'ukh-uptime-monitor');
        }
        if ($status['verdict'] === 'vulnerable') {
            return sprintf(
                // translators: %s: first fixed PHP version on this branch.
                __('Update PHP to %s or newer on this branch. Ask your host to upgrade PHP, or pick a newer PHP version in your hosting panel.', 'ukh-uptime-monitor'),
                $status['fixed_in']
            );
        }
        return __('No fixed release is known yet for this PHP branch. Check php.net for the latest security release for your branch.', 'ukh-uptime-monitor');
    }

    public function ajax_php2shell_check() {
        check_ajax_referer('ukhug_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_die();

        if (!$this->is_pro()) {
            wp_send_json([
                'success' => false,
                'message' => __('The PHP2Shell check is a Pro feature. Activate a Pro license to unlock it.', 'ukh-uptime-monitor'),
            ]);
        }

        $status = $this->get_php2shell_status();
        update_option('ukhug_php2shell_last', $status);

        $verdict_label = [
            'vulnerable' => __('VULNERABLE', 'ukh-uptime-monitor'),
            'patched'    => __('PATCHED', 'ukh-uptime-monitor'),
            'unknown'    => __('UNKNOWN', 'ukh-uptime-monitor'),
        ];
        $status['verdict_label'] = $verdict_label[$status['verdict']];
        $status['recommendation'] = $this->php2shell_recommendation($status);

        wp_send_json([
            'success' => true,
            'message' => sprintf(
                // translators: 1: verdict label, 2: PHP version.
                __('PHP2Shell check complete: %1$s (PHP %2$s).', 'ukh-uptime-monitor'),
                $status['verdict_label'],
                $status['php_version']
            ),
            'status' => $status,
        ]);
    }

    private function calc_duration($down_since) {
        $then = strtotime($down_since);
        $now = time();
        $diff = $now - $then;

        if ($diff < 60) {
            /* translators: %d: number of seconds. */
            return sprintf(_n('%d second', '%d seconds', $diff, 'ukh-uptime-monitor'), $diff);
        }
        if ($diff < 3600) {
            $m = floor($diff / 60);
            /* translators: %d: number of minutes. */
            return sprintf(_n('%d minute', '%d minutes', $m, 'ukh-uptime-monitor'), $m);
        }
        if ($diff < 86400) {
            $h = floor($diff / 3600);
            $m = floor(($diff % 3600) / 60);
            /* translators: %d: number of hours. */
            $hours = sprintf(_n('%d hour', '%d hours', $h, 'ukh-uptime-monitor'), $h);
            /* translators: %d: number of minutes. */
            $mins = sprintf(_n('%d minute', '%d minutes', $m, 'ukh-uptime-monitor'), $m);
            return $hours . ' ' . $mins;
        }
        $d = floor($diff / 86400);
        $h = floor(($diff % 86400) / 3600);
        /* translators: %d: number of days. */
        $days = sprintf(_n('%d day', '%d days', $d, 'ukh-uptime-monitor'), $d);
        /* translators: %d: number of hours. */
        $hours = sprintf(_n('%d hour', '%d hours', $h, 'ukh-uptime-monitor'), $h);
        return $days . ' ' . $hours;
    }

    public function admin_page() {
        global $wpdb;
        $table = $wpdb->prefix . UKHUG_TABLE;

        $is_down = get_option('ukhug_is_down', 0);
        $down_since = get_option('ukhug_down_since', '');
        $site_url = get_option('ukhug_site_url', home_url());

        $stats = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is $wpdb->prefix . UKHUG_TABLE (trusted internal value); day intervals are hardcoded literals.
        $total_24h = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 1 DAY)");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is $wpdb->prefix . UKHUG_TABLE (trusted internal value); day intervals are hardcoded literals.
        $up_24h = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 1 DAY) AND is_up = 1");
        $stats['24h'] = $total_24h > 0 ? round(($up_24h / $total_24h) * 100, 2) : 100;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is $wpdb->prefix . UKHUG_TABLE (trusted internal value); day intervals are hardcoded literals.
        $total_7d = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is $wpdb->prefix . UKHUG_TABLE (trusted internal value); day intervals are hardcoded literals.
        $up_7d = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND is_up = 1");
        $stats['7d'] = $total_7d > 0 ? round(($up_7d / $total_7d) * 100, 2) : 100;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is $wpdb->prefix . UKHUG_TABLE (trusted internal value); day intervals are hardcoded literals.
        $total_30d = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table` WHERE check_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is $wpdb->prefix . UKHUG_TABLE (trusted internal value); day intervals are hardcoded literals.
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

        $this->maybe_reverify_license();
        $is_pro = $this->is_pro();
        $php2shell_last = get_option('ukhug_php2shell_last', false);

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

// Custom cron intervals — prefixed to avoid collisions.
add_filter('cron_schedules', function($schedules) {
    if (!isset($schedules['ukhug_five_minutes'])) {
        $schedules['ukhug_five_minutes'] = [
            'interval' => 300,
            'display'  => __('Every 5 Minutes', 'ukh-uptime-monitor'),
        ];
    }
    if (!isset($schedules['ukhug_one_minute'])) {
        $schedules['ukhug_one_minute'] = [
            'interval' => 60,
            'display'  => __('Every Minute', 'ukh-uptime-monitor'),
        ];
    }
    return $schedules;
});

UKHUG_Monitor::instance();
