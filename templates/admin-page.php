<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap ukhug-wrap">
    <h1>🛡️ UKH Uptime Monitor</h1>

    <?php if ($is_down): ?>
    <div class="ukhug-alert ukhug-alert-down">
        <strong>⚠️ <?php esc_html_e('Your site is currently DOWN!', 'ukh-uptime-monitor'); ?></strong>
        <?php if ($down_since): ?>
            <?php /* translators: %s: date and time the site went down. */ ?>
            <span><?php printf(esc_html__('Since: %s', 'ukh-uptime-monitor'), esc_html($down_since)); ?></span>
        <?php endif; ?>
        <button id="ukhug-dismiss" class="button"><?php esc_html_e('Mark as Resolved', 'ukh-uptime-monitor'); ?></button>
    </div>
    <?php else: ?>
    <div class="ukhug-alert ukhug-alert-up">
        <strong>✅ <?php esc_html_e('Your site is UP and running.', 'ukh-uptime-monitor'); ?></strong>
        <?php if ($last): ?>
            <?php /* translators: 1: date and time of the last check. 2: response time in milliseconds. */ ?>
            <span><?php printf(esc_html__('Last check: %1$s — %2$sms', 'ukh-uptime-monitor'), esc_html($last->check_time), esc_html($last->response_time)); ?></span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="ukhug-stats">
        <div class="ukhug-stat-box">
            <h3><?php esc_html_e('24 Hours', 'ukh-uptime-monitor'); ?></h3>
            <span class="ukhug-stat-number <?php echo $stats['24h'] >= 99 ? 'ukhug-green' : ($stats['24h'] >= 95 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($stats['24h']); ?>%
            </span>
            <p><?php esc_html_e('Uptime', 'ukh-uptime-monitor'); ?></p>
        </div>
        <div class="ukhug-stat-box">
            <h3><?php esc_html_e('7 Days', 'ukh-uptime-monitor'); ?></h3>
            <span class="ukhug-stat-number <?php echo $stats['7d'] >= 99 ? 'ukhug-green' : ($stats['7d'] >= 95 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($stats['7d']); ?>%
            </span>
            <p><?php esc_html_e('Uptime', 'ukh-uptime-monitor'); ?></p>
        </div>
        <div class="ukhug-stat-box">
            <h3><?php esc_html_e('30 Days', 'ukh-uptime-monitor'); ?></h3>
            <span class="ukhug-stat-number <?php echo $stats['30d'] >= 99 ? 'ukhug-green' : ($stats['30d'] >= 95 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($stats['30d']); ?>%
            </span>
            <p><?php esc_html_e('Uptime', 'ukh-uptime-monitor'); ?></p>
        </div>
        <div class="ukhug-stat-box">
            <h3><?php esc_html_e('Avg Response', 'ukh-uptime-monitor'); ?></h3>
            <span class="ukhug-stat-number <?php echo $avg_response < 500 ? 'ukhug-green' : ($avg_response < 1000 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($avg_response); ?>ms
            </span>
            <p><?php esc_html_e('Last 24h', 'ukh-uptime-monitor'); ?></p>
        </div>
    </div>

    <div class="ukhug-actions">
        <button id="ukhug-check-now" class="button button-primary">🔄 <?php esc_html_e('Check Now', 'ukh-uptime-monitor'); ?></button>
        <span id="ukhug-status"></span>
    </div>

    <h2><?php esc_html_e('Settings', 'ukh-uptime-monitor'); ?></h2>
    <form method="post" action="options.php" class="ukhug-settings">
        <?php
        settings_fields('ukhug_settings');
        do_settings_sections('ukhug_settings');
        ?>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="ukhug_site_url"><?php esc_html_e('Site URL', 'ukh-uptime-monitor'); ?></label></th>
                <td>
                    <input type="url" id="ukhug_site_url" name="ukhug_site_url" value="<?php echo esc_attr(get_option('ukhug_site_url', home_url())); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e('URL to monitor. Default: your site URL.', 'ukh-uptime-monitor'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ukhug_alert_email"><?php esc_html_e('Alert Email', 'ukh-uptime-monitor'); ?></label></th>
                <td>
                    <input type="email" id="ukhug_alert_email" name="ukhug_alert_email" value="<?php echo esc_attr(get_option('ukhug_alert_email', get_option('admin_email'))); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e('Email to receive alerts when site goes down.', 'ukh-uptime-monitor'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ukhug_check_interval"><?php esc_html_e('Check Interval', 'ukh-uptime-monitor'); ?></label></th>
                <td>
                    <select id="ukhug_check_interval" name="ukhug_check_interval">
                        <option value="300" <?php selected(get_option('ukhug_check_interval', '300'), '300'); ?>><?php esc_html_e('Every 5 minutes (free)', 'ukh-uptime-monitor'); ?></option>
                        <option value="60" <?php selected(get_option('ukhug_check_interval', '300'), '60'); ?> <?php disabled(!$is_pro); ?>><?php esc_html_e('Every 1 minute (Pro)', 'ukh-uptime-monitor'); ?></option>
                    </select>
                    <p class="description"><?php esc_html_e('How often the site is checked. 1-minute checks need an active Pro license — and a real server cron for true 1-minute timing, since WP-Cron only runs when the site gets visits.', 'ukh-uptime-monitor'); ?></p>
                </td>
            </tr>
        <tr>
                <th scope="row"><label for="ukhug_show_credit"><?php esc_html_e('Show Credit', 'ukh-uptime-monitor'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" id="ukhug_show_credit" name="ukhug_show_credit" value="1" <?php checked(get_option('ukhug_show_credit', 0), 1); ?> />
                        <?php esc_html_e('Display "Powered by UKH Uptime Monitor" on the public status page.', 'ukh-uptime-monitor'); ?>
                    </label>
                    <p class="description"><?php esc_html_e('Optional. Off by default.', 'ukh-uptime-monitor'); ?></p>
                </td>
            </tr>
        </table>

    <h2><?php esc_html_e('Telegram Alerts', 'ukh-uptime-monitor'); ?></h2>
    <p><?php esc_html_e('Get instant alerts in Telegram when your site goes down. Create a bot with @BotFather, then paste the bot token and your chat ID below.', 'ukh-uptime-monitor'); ?></p>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="ukhug_telegram_enabled"><?php esc_html_e('Enable Telegram alerts', 'ukh-uptime-monitor'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" id="ukhug_telegram_enabled" name="ukhug_telegram_enabled" value="1" <?php checked(get_option('ukhug_telegram_enabled', 0), 1); ?> />
                        <?php esc_html_e('Send down and recovery alerts to Telegram as well as email.', 'ukh-uptime-monitor'); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ukhug_telegram_token"><?php esc_html_e('Bot Token', 'ukh-uptime-monitor'); ?></label></th>
                <td>
                    <input type="password" id="ukhug_telegram_token" name="ukhug_telegram_token" value="<?php echo esc_attr(get_option('ukhug_telegram_token', '')); ?>" class="regular-text" autocomplete="off" />
                    <p class="description"><?php esc_html_e('Token from @BotFather. Keep it secret — anyone with this token can control your bot.', 'ukh-uptime-monitor'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ukhug_telegram_chat_id"><?php esc_html_e('Chat ID', 'ukh-uptime-monitor'); ?></label></th>
                <td>
                    <input type="text" id="ukhug_telegram_chat_id" name="ukhug_telegram_chat_id" value="<?php echo esc_attr(get_option('ukhug_telegram_chat_id', '')); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e('Your Telegram chat ID. Message @userinfobot to find yours.', 'ukh-uptime-monitor'); ?></p>
                </td>
            </tr>
        </table>
        <?php submit_button(__('Save Settings', 'ukh-uptime-monitor')); ?>
    </form>
    <div class="ukhug-actions">
        <button type="button" id="ukhug-test-telegram" class="button"><?php esc_html_e('Send Test Message', 'ukh-uptime-monitor'); ?></button>
        <span id="ukhug-telegram-status"></span>
    </div>

    <h2><?php esc_html_e('UKH Uptime Monitor Pro', 'ukh-uptime-monitor'); ?></h2>
    <?php if ($is_pro): ?>
    <p><?php esc_html_e('Pro is active. 1-minute checks and the PHP2Shell check are unlocked.', 'ukh-uptime-monitor'); ?></p>
    <?php else: ?>
    <p><?php esc_html_e('Pro unlocks 1-minute checks, the PHP2Shell security check, and multi-site monitoring (coming soon).', 'ukh-uptime-monitor'); ?> <a href="https://www.ukhtechnologies.my.id/ukh-uptime-monitor" target="_blank"><?php esc_html_e('Get Pro — $19/year', 'ukh-uptime-monitor'); ?></a></p>
    <?php endif; ?>
    <table class="form-table">
        <tr>
            <th scope="row"><label for="ukhug_pro_license_key"><?php esc_html_e('License Key', 'ukh-uptime-monitor'); ?></label></th>
            <td>
                <input type="text" id="ukhug_pro_license_key" value="<?php echo esc_attr(get_option('ukhug_pro_license_key', '')); ?>" class="regular-text" placeholder="UKH-PRO-XXXX-XXXX-XXXX" autocomplete="off" />
                <?php if ($is_pro): ?>
                <button type="button" id="ukhug-deactivate-license" class="button"><?php esc_html_e('Deactivate', 'ukh-uptime-monitor'); ?></button>
                <?php else: ?>
                <button type="button" id="ukhug-activate-license" class="button button-primary"><?php esc_html_e('Activate', 'ukh-uptime-monitor'); ?></button>
                <?php endif; ?>
                <span id="ukhug-license-status"></span>
                <p class="description"><?php esc_html_e('Enter the license key you received after buying Pro, then click Activate.', 'ukh-uptime-monitor'); ?></p>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('PHP2Shell Check (Pro)', 'ukh-uptime-monitor'); ?></h2>
    <p><?php esc_html_e('PHP2Shell (CVE-2026-109618 and CVE-2026-109619) are critical bugs in PHP that let an attacker take over a website with a single web request. This check compares your PHP version against the fixed releases.', 'ukh-uptime-monitor'); ?></p>
    <?php if (!$is_pro): ?>
    <div class="ukhug-alert ukhug-alert-pro">
        <strong>🔒 <?php esc_html_e('The PHP2Shell check is a Pro feature.', 'ukh-uptime-monitor'); ?></strong>
        <span><?php esc_html_e('Activate a Pro license above to unlock it.', 'ukh-uptime-monitor'); ?></span>
    </div>
    <?php else: ?>
    <div class="ukhug-actions">
        <button type="button" id="ukhug-php2shell-run" class="button button-primary"><?php esc_html_e('Run PHP2Shell Check', 'ukh-uptime-monitor'); ?></button>
        <span id="ukhug-php2shell-status"></span>
    </div>
    <?php if (!empty($php2shell_last)): ?>
    <?php
        $ukhug_verdict_labels = [
            'vulnerable' => __('VULNERABLE', 'ukh-uptime-monitor'),
            'patched'    => __('PATCHED', 'ukh-uptime-monitor'),
            'unknown'    => __('UNKNOWN', 'ukh-uptime-monitor'),
        ];
        $ukhug_verdict = $php2shell_last['verdict'];
        if ($ukhug_verdict === 'patched') {
            $ukhug_rec = __('Your PHP version includes the fix for PHP2Shell. Keep PHP updated — new security releases come out regularly.', 'ukh-uptime-monitor');
        } elseif ($ukhug_verdict === 'vulnerable' && !empty($php2shell_last['eol'])) {
            $ukhug_rec = __('Your PHP branch is end-of-life and has no official fix. Upgrade to a supported PHP branch (8.2 or newer) and update to its fixed release as soon as possible.', 'ukh-uptime-monitor');
        } elseif ($ukhug_verdict === 'vulnerable') {
            $ukhug_rec = sprintf(
                // translators: %s: first fixed PHP version on this branch.
                __('Update PHP to %s or newer on this branch. Ask your host to upgrade PHP, or pick a newer PHP version in your hosting panel.', 'ukh-uptime-monitor'),
                $php2shell_last['fixed_in']
            );
        } else {
            $ukhug_rec = __('No fixed release is known yet for this PHP branch. Check php.net for the latest security release for your branch.', 'ukh-uptime-monitor');
        }
    ?>
    <table class="wp-list-table widefat fixed striped">
        <tbody>
            <tr><th><?php esc_html_e('PHP Version', 'ukh-uptime-monitor'); ?></th><td><?php echo esc_html($php2shell_last['php_version']); ?> (<?php echo esc_html($php2shell_last['sapi']); ?>)</td></tr>
            <tr><th><?php esc_html_e('Verdict', 'ukh-uptime-monitor'); ?></th><td><span class="ukhug-badge ukhug-badge-<?php echo esc_attr($ukhug_verdict); ?>"><?php echo esc_html($ukhug_verdict_labels[$ukhug_verdict]); ?></span></td></tr>
            <?php if (!empty($php2shell_last['fixed_in'])): ?>
            <tr><th><?php esc_html_e('Fixed in', 'ukh-uptime-monitor'); ?></th><td><?php echo esc_html($php2shell_last['fixed_in']); ?></td></tr>
            <?php endif; ?>
            <tr><th><?php esc_html_e('Checked at', 'ukh-uptime-monitor'); ?></th><td><?php echo esc_html($php2shell_last['checked_at']); ?></td></tr>
            <tr><th><?php esc_html_e('Recommendation', 'ukh-uptime-monitor'); ?></th><td><?php echo esc_html($ukhug_rec); ?></td></tr>
        </tbody>
    </table>
    <?php endif; ?>
    <p class="description"><?php esc_html_e('Version-based check only: it tells you whether this PHP build is in a vulnerable range. It never sends exploit probes, and it cannot tell whether an attack already happened — check your server access logs if you suspect one.', 'ukh-uptime-monitor'); ?></p>
    <?php endif; ?>

    <h2><?php esc_html_e('Recent Checks', 'ukh-uptime-monitor'); ?></h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php esc_html_e('Time', 'ukh-uptime-monitor'); ?></th>
                <th><?php esc_html_e('Status', 'ukh-uptime-monitor'); ?></th>
                <th><?php esc_html_e('Response', 'ukh-uptime-monitor'); ?></th>
                <th><?php esc_html_e('Error', 'ukh-uptime-monitor'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($recent)): ?>
                <tr><td colspan="4"><?php esc_html_e('No checks recorded yet. Click "Check Now" to start.', 'ukh-uptime-monitor'); ?></td></tr>
            <?php else: foreach ($recent as $ukhug_r): ?>
                <tr>
                    <td><?php echo esc_html($ukhug_r->check_time); ?></td>
                    <td>
                        <?php if ($ukhug_r->is_up): ?>
                            <span class="ukhug-badge ukhug-badge-up">UP</span>
                        <?php else: ?>
                            <span class="ukhug-badge ukhug-badge-down">DOWN</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html($ukhug_r->response_time); ?>ms</td>
                    <td><?php echo esc_html($ukhug_r->error_message ?: '-'); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <p class="ukhug-footer">
        UKH Uptime Monitor v<?php echo esc_html(UKHUG_VERSION); ?> |
        <?php /* translators: %s: total number of checks recorded. */ ?>
        <?php printf(esc_html__('Total checks: %s', 'ukh-uptime-monitor'), esc_html($total_checks)); ?>
    </p>
</div>
