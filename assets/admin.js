jQuery(document).ready(function($) {
    // Check Now button
    $('#ukhug-check-now').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true).text('Checking...');
        $('#ukhug-status').text('');

        $.post(UKHUG.ajaxurl, {
            action: 'ukhug_check_now',
            nonce: UKHUG.nonce
        }, function(res) {
            if (res.success) {
                $('#ukhug-status').text(res.is_down ? '⚠️ Site appears DOWN' : '✅ Site is UP');
                setTimeout(function() { location.reload(); }, 1500);
            } else {
                $('#ukhug-status').text('Error occurred');
            }
            btn.prop('disabled', false).text('🔄 Check Now');
        }).fail(function() {
            $('#ukhug-status').text('Request failed');
            btn.prop('disabled', false).text('🔄 Check Now');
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
});
