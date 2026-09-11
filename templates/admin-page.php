<?php if (!defined('ABSPATH')) exit; ?>
<div class="wrap ukhug-wrap">
    <h1>🛡️ UKH Uptime Monitor</h1>

    <?php if ($is_down): ?>
    <div class="ukhug-alert ukhug-alert-down">
        <strong>⚠️ Your site is currently DOWN!</strong>
        <?php if ($down_since): ?>
            <span>Since: <?php echo esc_html($down_since); ?></span>
        <?php endif; ?>
        <button id="ukhug-dismiss" class="button">Mark as Resolved</button>
    </div>
    <?php else: ?>
    <div class="ukhug-alert ukhug-alert-up">
        <strong>✅ Your site is UP and running.</strong>
        <?php if ($last): ?>
            <span>Last check: <?php echo esc_html($last->check_time); ?> — <?php echo esc_html($last->response_time); ?>ms</span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="ukhug-stats">
        <div class="ukhug-stat-box">
            <h3>24 Hours</h3>
            <span class="ukhug-stat-number <?php echo $stats['24h'] >= 99 ? 'ukhug-green' : ($stats['24h'] >= 95 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($stats['24h']); ?>%
            </span>
            <p>Uptime</p>
        </div>
        <div class="ukhug-stat-box">
            <h3>7 Days</h3>
            <span class="ukhug-stat-number <?php echo $stats['7d'] >= 99 ? 'ukhug-green' : ($stats['7d'] >= 95 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($stats['7d']); ?>%
            </span>
            <p>Uptime</p>
        </div>
        <div class="ukhug-stat-box">
            <h3>30 Days</h3>
            <span class="ukhug-stat-number <?php echo $stats['30d'] >= 99 ? 'ukhug-green' : ($stats['30d'] >= 95 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($stats['30d']); ?>%
            </span>
            <p>Uptime</p>
        </div>
        <div class="ukhug-stat-box">
            <h3>Avg Response</h3>
            <span class="ukhug-stat-number <?php echo $avg_response < 500 ? 'ukhug-green' : ($avg_response < 1000 ? 'ukhug-yellow' : 'ukhug-red'); ?>">
                <?php echo esc_html($avg_response); ?>ms
            </span>
            <p>Last 24h</p>
        </div>
    </div>

    <div class="ukhug-actions">
        <button id="ukhug-check-now" class="button button-primary">🔄 Check Now</button>
        <span id="ukhug-status"></span>
    </div>

    <h2>Settings</h2>
    <form method="post" action="options.php" class="ukhug-settings">
        <?php
        settings_fields('ukhug_settings');
        do_settings_sections('ukhug_settings');
        ?>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="ukhug_site_url">Site URL</label></th>
                <td>
                    <input type="url" id="ukhug_site_url" name="ukhug_site_url" value="<?php echo esc_attr(get_option('ukhug_site_url', home_url())); ?>" class="regular-text" />
                    <p class="description">URL to monitor. Default: your site URL.</p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ukhug_alert_email">Alert Email</label></th>
                <td>
                    <input type="email" id="ukhug_alert_email" name="ukhug_alert_email" value="<?php echo esc_attr(get_option('ukhug_alert_email', get_option('admin_email'))); ?>" class="regular-text" />
                    <p class="description">Email to receive alerts when site goes down.</p>
                </td>
            </tr>
        <tr>
                <th scope="row"><label for="ukhug_show_credit">Show Credit</label></th>
                <td>
                    <label>
                        <input type="checkbox" id="ukhug_show_credit" name="ukhug_show_credit" value="1" <?php checked(get_option('ukhug_show_credit', 0), 1); ?> />
                        Display "Powered by UKH Uptime Monitor" on the public status page.
                    </label>
                    <p class="description">Optional. Off by default.</p>
                </td>
            </tr>
        </table>
        <?php submit_button('Save Settings'); ?>
    </form>

    <h2>Recent Checks</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Time</th>
                <th>Status</th>
                <th>Response</th>
                <th>Error</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($recent)): ?>
                <tr><td colspan="4">No checks recorded yet. Click "Check Now" to start.</td></tr>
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
        Total checks: <?php echo esc_html($total_checks); ?>
    </p>
</div>
