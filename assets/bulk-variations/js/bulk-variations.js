(function($) {
	$.extend({
		keys: function(obj) {
			var a = [];
			$.each(obj, function(k) {
				a.push(k)
			});
			return a;
		}
	});

	function sbbvFormatPrice(amount) {
		var settings      = window.sbbvSettings || {};
		var decimals      = typeof settings.decimals !== 'undefined' ? parseInt(settings.decimals, 10) : 2;
		var decimalSep    = settings.decimalSeparator || '.';
		var thousandSep   = settings.thousandSeparator || ',';
		var symbol        = settings.currencySymbol || '';
		var position      = settings.currencyPosition || 'left';

		var parts   = amount.toFixed(decimals).split('.');
		var intPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandSep);
		var number  = decimals > 0 ? intPart + decimalSep + parts[1] : intPart;

		switch (position) {
			case 'right':
				return number + symbol;
			case 'left_space':
				return symbol + ' ' + number;
			case 'right_space':
				return number + ' ' + symbol;
			default:
				return symbol + number;
		}
	}

	/**
	 * Precio fijo opcional de Pack Ahorro (data-pack-fixed-price en
	 * #matrix_form, ver SPACK_Plugin::get_pack_price()): si está puesto, el
	 * cliente paga siempre esa cifra por todo el pack, así que el "Total" en
	 * vivo tiene que mostrar siempre ese valor en vez de la suma de
	 * precio × cantidad de cada fila - lo que de verdad se cobra en el
	 * carrito ya lo ajusta SPACK_Plugin::set_pack_price() en el backend,
	 * esto es solo para que la vista previa no muestre una cifra distinta a
	 * la que se va a cobrar de verdad.
	 */
	function sbbvUpdateTotal() {
		var fixedPrice = parseFloat($('#matrix_form').data('pack-fixed-price'));

		if (!isNaN(fixedPrice)) {
			$('#sbbv-cart-total-amount').text(sbbvFormatPrice(fixedPrice));
			return;
		}

		var total = 0;

		$('.qty_input').each(function() {
			var price = parseFloat($(this).data('price'));
			var qty   = parseInt($(this).val(), 10);

			if (!isNaN(price) && !isNaN(qty)) {
				total += price * qty;
			}
		});

		$('#sbbv-cart-total-amount').text(sbbvFormatPrice(total));
	}

	/**
	 * "N unidades seleccionadas", o "N cajas / N unidades seleccionadas"
	 * si el producto vende por caja (data-box-units > 1 en #matrix_form).
	 * Con caja, cada .qty_input ya cuenta CAJAS directamente (ver
	 * bulk-variations-grid.php y el +/- más abajo), así que aquí solo hace
	 * falta multiplicar por las unidades por caja para sacar el total en
	 * unidades reales - ya no hay que dividir nada. No existe
	 * #sbbv-items-counter en productos Pack Ahorro (la plantilla lo omite
	 * ahí a propósito, ya tienen su propio contador), así que no hace falta
	 * comprobarlo aquí aparte.
	 */
	function sbbvUpdateItemsCounter() {
		var $counter = $('#sbbv-items-counter');

		if (!$counter.length) {
			return;
		}

		var boxUnits = parseInt($('#matrix_form').data('box-units'), 10) || 1;
		var boxesTotal = 0;

		$('.qty_input').each(function() {
			var qty = parseInt($(this).val(), 10);

			if (!isNaN(qty)) {
				boxesTotal += qty;
			}
		});

		if (boxUnits > 1) {
			$counter.text(boxesTotal + ' cajas / ' + (boxesTotal * boxUnits) + ' unidades seleccionadas');
		} else {
			$counter.text(boxesTotal + ' unidades seleccionadas');
		}
	}


	/**
	 * Ajuste de columnas: si el nombre de una variación no cabe entero en su
	 * columna (se corta con puntos suspensivos - ver .variation-line-label
	 * en bulk-variations.css), se reduce el número de columnas de una en una
	 * hasta que quepa, o hasta llegar a 1 (que siempre cabe, salvo pantallas
	 * absurdamente estrechas - eso ya lo cubre aparte el @media de móvil).
	 * Se aplica sobreescribiendo las variables --sapp-* directamente en el
	 * elemento (un estilo en línea siempre gana al <style> que imprime
	 * SAPP_Plugin::generate_css(), sin tener que tocar ninguna hoja de
	 * estilo) - el número de columnas de ese <style> sigue siendo el TOPE
	 * (el que eligió el admin en GraffShops → Estilos), este ajuste solo
	 * reduce por debajo de ese tope cuando hace falta.
	 *
	 * IMPORTANTE: el tope de partida se lee de data-sapp-max-columns/
	 * data-sapp-direction (atributos fijos que imprime bulk-variations-grid.php,
	 * ver SAPP_Plugin::get_max_columns()/get_direction()), NUNCA de
	 * getComputedStyle(row) sobre --sapp-columns - esa variable es la MISMA
	 * que esta función sobreescribe más abajo, así que leerla de vuelta
	 * crearía un "trinquete": cada reducción se convertiría en el techo del
	 * siguiente cálculo, y ya no podría recuperar columnas nunca más al
	 * ensanchar la ventana (bug real, encontrado al probar - por eso este
	 * aviso).
	 *
	 * OJO: --sapp-grid-rows depende del número de columnas final (ver
	 * SAPP_Plugin::generate_css() en PHP) - si se cambia esa fórmula allí,
	 * cambiarla también aquí.
	 */
	function sbbvFitColumns($row) {
		var row = $row.get(0);

		if (!row) {
			return;
		}

		var maxColumns = parseInt($row.data('sapp-max-columns'), 10) || 1;
		var autoFlow   = 'vertical' === $row.data('sapp-direction') ? 'column' : 'row';
		var itemCount  = $row.find('.variation-line').length;
		var $labels    = $row.find('.variation-line-label');

		function apply(columns) {
			row.style.setProperty('--sapp-columns', columns);
			row.style.setProperty(
				'--sapp-grid-rows',
				'column' === autoFlow ? 'repeat(' + Math.ceil(itemCount / columns) + ', auto)' : 'none'
			);
		}

		function anyLabelTruncated() {
			var truncated = false;

			$labels.each(function() {
				// +1 de margen por redondeos de subpíxel entre navegadores.
				if (this.scrollWidth > this.clientWidth + 1) {
					truncated = true;
					return false;
				}
			});

			return truncated;
		}

		for (var columns = maxColumns; columns >= 1; columns--) {
			apply(columns);

			if (1 === columns || !anyLabelTruncated()) {
				break;
			}
		}
	}

	function sbbvFitAllColumns() {
		$('.variation-row').each(function() {
			sbbvFitColumns($(this));
		});
	}

	$(window).on('load', sbbvFitAllColumns);

	var sbbvFitColumnsTimer;
	$(window).on('resize', function() {
		clearTimeout(sbbvFitColumnsTimer);
		sbbvFitColumnsTimer = setTimeout(sbbvFitAllColumns, 150);
	});

	jQuery(document).on('wc_variation_form', function(e) {

		if ( $('div#matrix_form').length ) {
			var form = e.target;

			$(form).addClass('is_bulk');

			if (!$(form).data('bound')) {

				var info_row;
				var info_box;
				var info_row_index;
				var width = 0;

				$('.btn-single').click(function() {
					$('form.variations_form').slideDown();
				});

				$('.btn-back-to-single').click(function() {
					$('#matrix_form').slideUp('200', function() {
						$('div.product').slideDown('400', function() {
							$('.variations_form').slideDown();
						});
					});
				});

				$('.btn-bulk').click(function() {
					$('div.product').slideUp('200', function() {
						$('.variations_form').hide();
						$('#matrix_form').slideDown('400', function() {
							$('#qty_input_0').focus();
							// Mientras estaba oculta medía anchos a 0 (display:none) -
							// al mostrarla de nuevo hay que recalcular columnas por si
							// la ventana cambió de tamaño entretanto.
							sbbvFitAllColumns();
						});
					});

				});

				$('.qty_input').focus(function() {

					var $tr = $(this).closest('tr');
					$('td', '#matrix_form_table').removeClass('active');
					$(this).closest('td').addClass('active');
					var cols = $(this).closest('tr').find('td').length;

					if (!info_row) {
						info_row = $('<tr class="info-row"><td id="info_cell" colspan="' + cols + '"></td></tr>').insertBefore($tr);
					} else {
						if (info_row_index != $tr.data('index')) {
							info_row_index = $tr.data('index');
							info_row.insertBefore($tr);
						}
					}
					var info_box_id = '#' + $(this).attr('id') + '_info';

					if (info_box) {
						//move it back into storage
						info_box.appendTo('#matrix_form_info_holder');
					}

					info_box = $(info_box_id);
					info_box.appendTo($('#info_cell'));
				});



				$('.qty_input').each(function(index, element) {

					var manage_stock = $(element).data('manage-stock') == 'yes';
					var stock_max = $(element).data('max');
					var in_stock = $(element).data('instock');
					var backorders = $(element).data('backorders');
					var vmsg = $(element).data('vmsg');

					if (manage_stock && !backorders) {
						//$(element).rules('add', {
						//	max: stock_max,
						//	messages: {
						//		max: vmsg
						//	}
						//});
					}

					/**
					 * quantity plus. Cuando el producto vende por caja (Box, o
					 * Pack Ahorro con "Pack de cajas"), este campo ya cuenta
					 * CAJAS directamente (data-max/data-price vienen ajustados
					 * desde PHP, ver bulk-variations-grid.php) - por eso el
					 * paso es siempre 1, tanto si son cajas como si son
					 * unidades sueltas; la conversión a unidades reales para
					 * el carrito/stock se hace en servidor al enviar el
					 * formulario.
					 */
					$(element).parent('.variation-input-group').find('input.plus').click(function(e){
						e.preventDefault();
						var currentMax = parseInt($(element).data('max'));
						var currentField = $(element);
						var currentVal = parseInt($(element).val());

						if (isNaN(currentVal)) {
							currentVal = 0;
						}

						var nextVal = currentVal + 1;

						if (isNaN(currentMax) || nextVal <= currentMax) {
							// trigger('change'): .val() por sí solo no dispara el
							// evento nativo, y otros módulos (ej. Pack Ahorro)
							// necesitan enterarse de cualquier cambio de cantidad
							// venga de donde venga.
							currentField.val(nextVal).trigger('change');
						}

						sbbvUpdateTotal();
					});

					/**
					 * quantity minus (mismo criterio que el plus: paso de 1
					 * siempre, sea caja o unidad suelta).
					 */
					$(element).parent('.variation-input-group').find('input.minus').click(function(e){
						e.preventDefault();

						var currentField = $(element);
						var currentVal = parseInt($(element).val());

						if (!isNaN(currentVal) && currentVal > 0) {
							// decrement
							currentField.val(Math.max(0, currentVal - 1)).trigger('change');
						} else {
							// put a 0 there
							currentField.val(0).trigger('change');
						}

						sbbvUpdateTotal();
					});
				});

				$('.qty_input').on('input change', sbbvUpdateTotal);
				$('.qty_input').on('input change', sbbvUpdateItemsCounter);

				sbbvUpdateTotal();
				sbbvUpdateItemsCounter();
			}
		}
	});


})(jQuery);

jQuery(document).ready(function($) {



});