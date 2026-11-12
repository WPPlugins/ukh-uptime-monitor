<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap ukhug-wrap">
    <h1>🛡️ UKH Uptime Monitor</h1>

    <?php if ($is_down): ?>
    <div class="ukhug-alert ukhug-alert-down">
        <strong>⚠️ <?php esc_html_e('Your site is currently DOWN!', 'ukh-uptime-monitor'); ?></strong>
        <?php if ($down_since): ?>
            <span><?php printf(esc_html__('Since: %s', 'ukh-uptime-monitor'), esc_html($down_since)); ?></span>
        <?php endif; ?>
        <button id="ukhug-dismiss" class="button"><?php esc_html_e('Mark as Resolved', 'ukh-uptime-monitor'); ?></button>
    </div>
    <?php else: ?>
    <div class="ukhug-alert ukhug-alert-up">
        <strong>✅ <?php esc_html_e('Your site is UP and running.', 'ukh-uptime-monitor'); ?></strong>
        <?php if ($last): ?>
            <span><?php printf(esc_html__('Last check: %s — %sms', 'ukh-uptime-monitor'), esc_html($last->check_time), esc_html($last->response_time)); ?></span>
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
        <?php printf(esc_html__('Total checks: %s', 'ukh-uptime-monitor'), esc_html($total_checks)); ?>
    </p>
</div>
