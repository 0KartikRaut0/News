/**
 * NeoNews Rebrand — media picker for theme screenshot.
 */
(function($) {
	'use strict';

	var frame;

	function setPreview(url) {
		var $box = $('#nn-rebrand-screenshot-preview');
		if (url) {
			$box.html('<img src="' + url + '" alt="" />');
			$('#nn-rebrand-screenshot-remove').prop('disabled', false);
		} else {
			var placeholder = (window.nnRebrandAdmin && nnRebrandAdmin.placeholder) ? nnRebrandAdmin.placeholder : 'No thumbnail selected';
			$box.html('<span class="nn-rebrand-screenshot-placeholder">' + placeholder + '</span>');
			$('#nn-rebrand-screenshot-remove').prop('disabled', true);
		}
	}

	$(function() {
		$('#nn-rebrand-screenshot-select').on('click', function(e) {
			e.preventDefault();
			var cfg = window.nnRebrandAdmin || {};

			if (frame) {
				frame.open();
				return;
			}

			frame = wp.media({
				title: cfg.title || 'Select theme thumbnail',
				button: { text: cfg.button || 'Use this image' },
				library: { type: 'image' },
				multiple: false
			});

			frame.on('select', function() {
				var attachment = frame.state().get('selection').first().toJSON();
				$('#nn-rebrand-screenshot-id').val(attachment.id);
				var url = attachment.sizes && attachment.sizes.large ? attachment.sizes.large.url : attachment.url;
				setPreview(url);
			});

			frame.open();
		});

		$('#nn-rebrand-screenshot-remove').on('click', function(e) {
			e.preventDefault();
			$('#nn-rebrand-screenshot-id').val('');
			setPreview('');
		});
	});
})(jQuery);