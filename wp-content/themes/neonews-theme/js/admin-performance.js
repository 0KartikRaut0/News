/**
 * NewsPulse Performance Score dashboard JS.
 */
(function($) {
    'use strict';

    if (typeof nnPerf === 'undefined') {
        return;
    }

    $(function() {
        $(document).on('click', '.nn-perf-fix-btn', function(e) {
            var $btn = $(this);
            var fixId = $btn.data('fix-id');
            var isAi = $btn.text().indexOf('AI') !== -1;

            if ($btn.prop('disabled')) return;

            $btn.prop('disabled', true);
            $btn.data('original-text', $btn.text());
            $btn.text(isAi ? nnPerf.i18n.selfFixing : nnPerf.i18n.fixing);

            $.post(nnPerf.ajaxUrl, {
                action: 'neonews_performance_fix',
                nonce: nnPerf.nonce,
                fix_id: fixId
            }, function(response) {
                if (response.success) {
                    $btn.text(nnPerf.i18n.success);
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                } else {
                    alert(response.data.message || nnPerf.i18n.error);
                    $btn.prop('disabled', false);
                    $btn.text($btn.data('original-text'));
                }
            }).fail(function() {
                alert(nnPerf.i18n.error);
                $btn.prop('disabled', false);
                $btn.text($btn.data('original-text'));
            });
        });
    });

})(jQuery);
