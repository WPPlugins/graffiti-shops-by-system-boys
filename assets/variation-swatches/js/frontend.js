;(function ($) {
	'use strict';

	/**
	 * Is there at least one in-stock, purchasable variation that matches the
	 * given attribute value combined with the attributes already chosen?
	 *
	 * Drives stock-aware swatch greying independently of the WooCommerce
	 * "Hide out of stock items" setting. An attribute value in a variation is
	 * treated as a wildcard when it is empty (the "any" value).
	 *
	 * @param {string} attrName   e.g. "attribute_pa_color"
	 * @param {string} value      term slug for this swatch
	 * @param {Object} chosen     map of attribute_name -> selected slug
	 * @param {Array}  variations variation data (is_in_stock/is_purchasable per item)
	 * @returns {boolean} true when no data is available, so existing behavior stands
	 */
	function matchingVariationInStock(attrName, value, chosen, variations) {
		if (!Array.isArray(variations)) {
			return true;
		}

		return variations.some(function (variation) {
			if (!(variation.is_in_stock && variation.is_purchasable)) {
				return false;
			}

			var attrs = variation.attributes || {};
			var ownValue = attrs[attrName];

			if (typeof ownValue !== 'undefined' && ownValue !== '' && ownValue !== value) {
				return false;
			}

			for (var key in chosen) {
				if (key === attrName || !chosen.hasOwnProperty(key)) {
					continue;
				}
				var otherValue = attrs[key];
				if (typeof otherValue !== 'undefined' && otherValue !== '' && otherValue !== chosen[key]) {
					return false;
				}
			}

			return true;
		});
	}

	$.fn.svs_variation_swatches_form = function () {
		return this.each(function () {
			var $form = $(this);

			if (typeof $form.find('.svs-available-product-variation').data('product_variations') !== 'undefined') {
				$form.data('product_variations', $form.find('.svs-available-product-variation').data('product_variations'))
					.trigger('reload_product_variations')
					.trigger('update_variation_values');
			}

			$form
				.addClass('swatches-support')
				.on('found_variation', function (event, variation) {
					$form.svs_change_variation_image(variation);
				})
				.on('reset_image', function () {
					$form.svs_change_variation_image(false);
				})
				.on('click', '.swatch', function (e) {
					e.preventDefault();
					e.stopImmediatePropagation();

					var $el = $(this);

					// Quick debounce to avoid a double-tap toggling straight back off.
					if ($el.data('clicking')) {
						return;
					}
					$el.data('clicking', true);
					setTimeout(function () {
						$el.removeData('clicking');
					}, 50);

					if ($el.hasClass('disabled')) {
						return;
					}

					var $select = $el.closest('.value').find('select');
					var value = $el.attr('data-value');

					$el.parents('.svs-swatches').find('.swatch.selected').not($el).removeClass('selected');

					if (!$select.find('option[value="' + value + '"]').length) {
						$el.siblings('.swatch').removeClass('selected');
						$select.val('').change();
						$form.trigger('svs_no_matching_variations', [$el]);
						return;
					}

					if ($el.hasClass('selected')) {
						$select.val('');
						$el.removeClass('selected');
					} else {
						$el.addClass('selected').siblings('.selected').removeClass('selected');
						$select.val(value);
					}

					$select.change();
				})
				.on('click', '.reset_variations', function () {
					$form.find('.swatch.selected').removeClass('selected');
					$form.find('.swatch.disabled').removeClass('disabled');
				})
				.on('woocommerce_update_variation_values', function () {
					var variations = $form.data('product_variations');
					var chosen = {};

					$form.find('.variation-selector select').each(function () {
						var name = $(this).data('attribute_name') || $(this).attr('name'),
							val = $(this).val();
						if (name && val) {
							chosen[name] = val;
						}
					});

					$form.find('.variation-selector').each(function () {
						var $selector = $(this),
							$select = $selector.find('select'),
							$options = $select.find('option'),
							$selected = $options.filter(':selected'),
							attrName = $select.data('attribute_name') || $select.attr('name'),
							values = [];

						$options.each(function (index, option) {
							if (option.value !== '') {
								values.push(option.value);
							}
						});

						$selector.closest('.value').find('.swatch').each(function () {
							var $swatch = $(this),
								value = $swatch.attr('data-value');

							if (values.indexOf(value) === -1 || !matchingVariationInStock(attrName, value, chosen, variations)) {
								$swatch.addClass('disabled');

								if ($selected.length && value === $selected.val()) {
									$swatch.removeClass('selected');
								}
							} else {
								$swatch.removeClass('disabled');
							}
						});
					});
				})
				.on('svs_no_matching_variations', function () {
					if (typeof wc_add_to_cart_variation_params !== 'undefined') {
						window.alert(wc_add_to_cart_variation_params.i18n_no_matching_variations_text);
					}
				});
		});
	};

	$.fn.svs_change_variation_image = function (variation) {
		var $product = $(this).closest('.product'),
			$img = $product.find('.woocommerce-LoopProduct-link img');

		if ($img.length !== 1) {
			return;
		}

		if (variation && variation.image && variation.image.src && variation.image.src.length > 1) {
			$img.wc_set_variation_attr('src', variation.image.src);
			$img.wc_set_variation_attr('height', variation.image.src_h);
			$img.wc_set_variation_attr('width', variation.image.src_w);
			$img.wc_set_variation_attr('srcset', variation.image.srcset);
			$img.wc_set_variation_attr('sizes', variation.image.sizes);
			$img.wc_set_variation_attr('title', variation.image.title);
			$img.wc_set_variation_attr('data-caption', variation.image.caption);
			$img.wc_set_variation_attr('alt', variation.image.alt);
			$img.wc_set_variation_attr('data-src', variation.image.full_src);
			$img.wc_set_variation_attr('data-large_image', variation.image.full_src);
			$img.wc_set_variation_attr('data-large_image_width', variation.image.full_src_w);
			$img.wc_set_variation_attr('data-large_image_height', variation.image.full_src_h);
		} else {
			$img.wc_reset_variation_attr('src');
			$img.wc_reset_variation_attr('width');
			$img.wc_reset_variation_attr('height');
			$img.wc_reset_variation_attr('srcset');
			$img.wc_reset_variation_attr('sizes');
			$img.wc_reset_variation_attr('title');
			$img.wc_reset_variation_attr('data-caption');
			$img.wc_reset_variation_attr('alt');
			$img.wc_reset_variation_attr('data-src');
			$img.wc_reset_variation_attr('data-large_image');
			$img.wc_reset_variation_attr('data-large_image_width');
			$img.wc_reset_variation_attr('data-large_image_height');
		}
	};

	function initializeSwatches() {
		$('.variations_form').svs_variation_swatches_form().trigger('woocommerce_update_variation_values');
	}

	var reinitTimeout;
	function throttledReinit() {
		clearTimeout(reinitTimeout);
		reinitTimeout = setTimeout(function () {
			var $forms = $('.variations_form:not(.swatches-support)');
			if ($forms.length) {
				$forms.each(function () {
					$(this).wc_variation_form();
				});
				$forms.svs_variation_swatches_form();
			}
		}, 50);
	}

	$(function () {
		initializeSwatches();
	});

	$(document).ajaxComplete(function () {
		throttledReinit();
	});

	$(document).on('updated_wc_div wc_fragments_refreshed', function () {
		throttledReinit();
	});

})(jQuery);
