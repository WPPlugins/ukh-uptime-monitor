<?php if (!defined('ABSPATH')) exit; ?>
<div class="ukhug-widget">
    <?php if ($is_down): ?>
        <p style="color:#dc3545;font-weight:bold;">⚠️ <?php esc_html_e('Site is DOWN', 'ukh-uptime-monitor'); ?></p>
    <?php else: ?>
        <p style="color:#28a745;font-weight:bold;">✅ <?php esc_html_e('Site is UP', 'ukh-uptime-monitor'); ?></p>
    <?php endif; ?>

    <p><strong><?php esc_html_e('24h Uptime:', 'ukh-uptime-monitor'); ?></strong> <?php echo esc_html($uptime_24h); ?>%</p>

    <?php if ($last): ?>
        <p><strong><?php esc_html_e('Last check:', 'ukh-uptime-monitor'); ?></strong> <?php echo esc_html($last->check_time); ?></p>
        <p><strong><?php esc_html_e('Response:', 'ukh-uptime-monitor'); ?></strong> <?php echo esc_html($last->response_time); ?>ms</p>
    <?php endif; ?>

    <?php if ($avg): ?>
        <p><strong><?php esc_html_e('Avg response (24h):', 'ukh-uptime-monitor'); ?></strong> <?php echo esc_html(round($avg, 2)); ?>ms</p>
    <?php endif; ?>

    <p><a href="<?php echo esc_url(admin_url('admin.php?page=ukh-uptime-monitor')); ?>"><?php esc_html_e('View Dashboard →', 'ukh-uptime-monitor'); ?></a></p>
</div>
