;(function ($) {
	'use strict';

	function openImagePicker(onSelect) {
		var frame = wp.media({
			title: svsAdmin.selectImageTitle,
			multiple: false,
			library: { type: 'image' }
		});

		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			onSelect(attachment);
		});

		frame.open();
	}

	$(function () {
		if ($.fn.wpColorPicker) {
			$('.svs-color-picker').wpColorPicker();
		}

		// Term edit/add screen: image picker.
		$(document).on('click', '.svs-upload-image', function (e) {
			e.preventDefault();
			var $wrapper = $(this).closest('.svs-image-picker');

			openImagePicker(function (attachment) {
				var thumb = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				$wrapper.find('.svs-term-image-input').val(attachment.id);
				$wrapper.find('.svs-image-preview').html('<img src="' + thumb + '" width="60" height="60" />');
				$wrapper.find('.svs-remove-image').removeClass('hidden');
			});
		});

		$(document).on('click', '.svs-remove-image', function (e) {
			e.preventDefault();
			var $wrapper = $(this).closest('.svs-image-picker');
			$wrapper.find('.svs-term-image-input').val('');
			$wrapper.find('.svs-image-preview').empty();
			$(this).addClass('hidden');
		});

		// "Select all" / "Select none" reuse WooCommerce's own native
		// .select_all_attributes / .select_no_attributes button behavior.

		// "Add new term" modal.
		var $modal = $('#svs-add-term-modal');
		var $activeButton = null;

		$(document).on('click', '.svs-add-new-term', function (e) {
			e.preventDefault();
			$activeButton = $(this);

			var type = $(this).data('type');
			var taxonomy = $(this).data('taxonomy');

			$modal.find('.svs-modal-taxonomy').val(taxonomy);
			$modal.find('.svs-modal-type').val(type);
			$modal.find('.svs-modal-name').val('');
			$modal.find('.svs-modal-value').val('');
			$modal.find('.svs-modal-message').text('');
			$modal.find('[class*="svs-modal-value-"]').hide();
			$modal.find('.svs-modal-value-' + type).show();
			$modal.find('.svs-modal-image-preview').empty();
			$modal.removeClass('hidden');
		});

		$(document).on('click', '.svs-modal-close', function () {
			$modal.addClass('hidden');
		});

		$(document).on('click', '.svs-modal-upload-image', function (e) {
			e.preventDefault();

			openImagePicker(function (attachment) {
				var thumb = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				$modal.find('.svs-modal-value-image .svs-modal-value').val(attachment.id);
				$modal.find('.svs-modal-image-preview').html('<img src="' + thumb + '" width="60" height="60" />');
			});
		});

		$(document).on('click', '.svs-modal-submit', function () {
			var type = $modal.find('.svs-modal-type').val();
			var name = $modal.find('.svs-modal-name').val();
			var value = $modal.find('.svs-modal-value-' + type + ' .svs-modal-value').val();
			var taxonomy = $modal.find('.svs-modal-taxonomy').val();
			var nonce = $modal.find('#svsw_add_new_term_nonce').val();
			var $spinner = $modal.find('.spinner');

			if (!name) {
				$modal.find('.svs-modal-message').text(svsAdmin.i18nMissingName);
				return;
			}

			$spinner.addClass('is-active');

			$.post(svsAdmin.ajaxUrl, {
				action: 'svsw_add_new_term',
				nonce: nonce,
				taxonomy: taxonomy,
				type: type,
				name: name,
				value: value
			}).done(function (response) {
				$spinner.removeClass('is-active');

				if (!response.success) {
					$modal.find('.svs-modal-message').text(response.data);
					return;
				}

				if ($activeButton) {
					var $select = $activeButton.siblings('select.attribute_values');
					var option = new Option(response.data.name, response.data.slug, true, true);
					$select.append(option).trigger('change');
				}

				$modal.addClass('hidden');
			}).fail(function () {
				$spinner.removeClass('is-active');
				$modal.find('.svs-modal-message').text(svsAdmin.i18nRequestFailed);
			});
		});
	});

})(jQuery);
