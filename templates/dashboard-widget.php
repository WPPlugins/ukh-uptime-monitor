<?php if (!defined('ABSPATH')) exit; ?>
<div class="ukhug-widget">
    <?php if ($is_down): ?>
        <p style="color:#dc3545;font-weight:bold;">⚠️ Site is DOWN</p>
    <?php else: ?>
        <p style="color:#28a745;font-weight:bold;">✅ Site is UP</p>
    <?php endif; ?>

    <p><strong>24h Uptime:</strong> <?php echo esc_html($uptime_24h); ?>%</p>

    <?php if ($last): ?>
        <p><strong>Last check:</strong> <?php echo esc_html($last->check_time); ?></p>
        <p><strong>Response:</strong> <?php echo esc_html($last->response_time); ?>ms</p>
    <?php endif; ?>

    <?php if ($avg): ?>
        <p><strong>Avg response (24h):</strong> <?php echo esc_html(round($avg, 2)); ?>ms</p>
    <?php endif; ?>

    <p><a href="<?php echo esc_url(admin_url('admin.php?page=ukh-uptime-monitor')); ?>">View Dashboard →</a></p>
</div>
