<?php if (!defined('ABSPATH')) exit; ?>
<div class="ukhug-status-page" style="max-width:600px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;">
    <div style="text-align:center;padding:30px 0;">
        <h2 style="margin:0 0 10px;">🛡️ System Status</h2>
        <?php if ($is_down): ?>
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:15px;color:#721c24;">
                <strong>⚠️ Current Status: DOWN</strong>
                <p style="margin:5px 0 0;font-size:14px;">We're working on restoring service.</p>
            </div>
        <?php else: ?>
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:15px;color:#155724;">
                <strong>✅ All Systems Operational</strong>
            </div>
        <?php endif; ?>
    </div>

    <table style="width:100%;border-collapse:collapse;">
        <tr style="border-bottom:1px solid #eee;">
            <td style="padding:12px;font-weight:600;">Uptime (30 days)</td>
            <td style="padding:12px;text-align:right;">
                <span style="color:<?php echo $uptime >= 99 ? '#28a745' : ($uptime >= 95 ? '#ffc107' : '#dc3545'); ?>;font-weight:700;">
                    <?php echo esc_html($uptime); ?>%
                </span>
            </td>
        </tr>
        <tr style="border-bottom:1px solid #eee;">
            <td style="padding:12px;font-weight:600;">Response Time (24h avg)</td>
            <td style="padding:12px;text-align:right;font-weight:600;">
                <?php echo esc_html($avg); ?>ms
            </td>
        </tr>
        <tr>
            <td style="padding:12px;font-weight:600;">Last Check</td>
            <td style="padding:12px;text-align:right;">
                <?php echo $last ? esc_html($last->check_time) . ' — ' . esc_html($last->response_time) . 'ms' : 'N/A'; ?>
            </td>
        </tr>
    </table>

    <p style="text-align:center;color:#999;font-size:12px;margin-top:20px;">
        <?php if (get_option('ukhug_show_credit', 0)): ?>
        Powered by <a href="https://www.ukhtechnologies.my.id">UKH Uptime Monitor</a>
        <?php endif; ?>
    </p>
</div>
