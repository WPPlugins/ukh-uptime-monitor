jQuery(document).ready(function($) {
    // Check Now button
    $('#ukhug-check-now').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).text(UKHUG.i18n.checking);
        $('#ukhug-status').text('');

        $.post(UKHUG.ajaxurl, {
            action: 'ukhug_check_now',
            nonce: UKHUG.nonce
        }, function(res) {
            if (res.success) {
                $('#ukhug-status').text(res.is_down ? '⚠️ ' + UKHUG.i18n.site_down : '✅ ' + UKHUG.i18n.site_up);
                setTimeout(function() { location.reload(); }, 1500);
            } else {
                $('#ukhug-status').text(UKHUG.i18n.error);
            }
            btn.prop('disabled', false).text('🔄 ' + UKHUG.i18n.check_now);
        }).fail(function() {
            $('#ukhug-status').text(UKHUG.i18n.request_failed);
            btn.prop('disabled', false).text('🔄 ' + UKHUG.i18n.check_now);
        });
    });

    // Dismiss alert
    $('#ukhug-dismiss').on('click', function() {
        $.post(UKHUG.ajaxurl, {
            action: 'ukhug_dismiss_alert',
            nonce: UKHUG.nonce
        }, function(res) {
            if (res.success) location.reload();
        });
    });

    // Test Telegram
    $('#ukhug-test-telegram').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).text(UKHUG.i18n.telegram_testing);
        $('#ukhug-telegram-status').text('');

        $.post(UKHUG.ajaxurl, {
            action: 'ukhug_test_telegram',
            nonce: UKHUG.nonce
        }, function(res) {
            $('#ukhug-telegram-status').text(res.message || (res.success ? UKHUG.i18n.telegram_sent : UKHUG.i18n.telegram_failed));
            btn.prop('disabled', false).text(UKHUG.i18n.send_test);
        }).fail(function() {
            $('#ukhug-telegram-status').text(UKHUG.i18n.telegram_failed);
            btn.prop('disabled', false).text(UKHUG.i18n.send_test);
        });
    });
});
