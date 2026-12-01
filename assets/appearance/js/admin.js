;(function ($) {
	'use strict';

	$(function () {
		var previewEl = document.getElementById('sapp-preview');

		// Debe coincidir con el número de elementos de $sample_colors en
		// templates/admin-page.php - se usa para calcular cuántas filas
		// hacen falta en modo vertical (ver SAPP_Plugin::generate_css()).
		var SAMPLE_COUNT = 20;

		// OJO: este bloque tiene que generar el mismo formato de variables
		// que SAPP_Plugin::generate_css() en PHP (mismos nombres, mismas
		// unidades) - si se añade un ajuste nuevo, hay que actualizar los
		// dos sitios a la vez, o la vista previa dejaría de coincidir con
		// lo que de verdad se guarda.
		function updatePreview() {
			var font = $('[data-sapp-control="font"]').val();
			var scale = parseInt($('[data-sapp-control="scale"]').val(), 10) || 100;
			var radius = parseInt($('[data-sapp-control="radius"]').val(), 10) || 0;
			var gap = parseInt($('[data-sapp-control="gap"]').val(), 10) || 0;
			var shadow = parseInt($('[data-sapp-control="shadow"]').val(), 10) || 0;
			var columns = parseInt($('[data-sapp-control="columns"]:checked').val(), 10) || 1;
			var direction = $('[data-sapp-control="direction"]:checked').val() || 'vertical';
			var buttonStyle = $('[data-sapp-control="button_style"]:checked').val() || 'classic';

			// La clase sapp-btn-{estilo} es la que activa las reglas de
			// bulk-variations.css para cada variante de botón +/- - se
			// sustituye entera en vez de add/removeClass para no tener que
			// enumerar aparte las 4 claves posibles aquí.
			$('#sapp-preview').attr('class', 'sapp-btn-' + buttonStyle);

			$('#sapp-scale-output').text(scale + '%');
			$('#sapp-radius-output').text(radius + 'px');
			$('#sapp-gap-output').text(gap + 'px');
			$('#sapp-shadow-output').text(shadow === 0 ? 'Sin sombra' : shadow);

			var isVertical = direction === 'vertical';
			var shadowValue = shadow > 0 ? ('1px 1px ' + shadow + 'px gray') : 'none';
			// Mismo cálculo que $shadow_reach en generate_css(): offset fijo
			// de 1px + desenfoque + 1px de margen.
			var shadowReach = shadow > 0 ? (shadow + 2) : 0;
			var autoFlow = isVertical ? 'column' : 'row';
			var gridRows = isVertical ? ('repeat(' + Math.ceil(SAMPLE_COUNT / columns) + ', auto)') : 'none';

			// Las variables se escriben como estilo inline del propio
			// #sapp-preview (no en una hoja <style> aparte): el CSS inicial
			// llega por wp_add_inline_style() desde PHP, y una hoja nueva
			// tendría que crearse/reemplazarse a mano en cada cambio.
			if (!previewEl) {
				return;
			}

			previewEl.style.setProperty('--sapp-font-family', font);
			previewEl.style.setProperty('--sapp-scale', scale / 100);
			previewEl.style.setProperty('--sapp-border-radius', radius + 'px');
			previewEl.style.setProperty('--sapp-gap', gap + 'px');
			previewEl.style.setProperty('--sapp-shadow', shadowValue);
			previewEl.style.setProperty('--sapp-shadow-reach', shadowReach + 'px');
			previewEl.style.setProperty('--sapp-columns', columns);
			previewEl.style.setProperty('--sapp-auto-flow', autoFlow);
			previewEl.style.setProperty('--sapp-grid-rows', gridRows);
		}

		/**
		 * Mismo ajuste automático de columnas que en la tienda real (ver
		 * sbbvFitColumns() en assets/bulk-variations/js/bulk-variations.js):
		 * si un nombre de muestra no cabe entero en su columna, se reduce el
		 * número de columnas de una en una hasta que quepa, para que la vista
		 * previa no mienta sobre lo que va a pasar de verdad en la tienda.
		 * Se ejecuta DESPUÉS de updatePreview() (que fija el número de
		 * columnas elegido como tope) y sobreescribe --sapp-columns/
		 * --sapp-grid-rows directamente en el .variation-row si hace falta
		 * reducir por debajo de ese tope.
		 *
		 * IMPORTANTE: el tope de partida se lee del propio control del
		 * formulario ("Columnas de la rejilla"), NUNCA de
		 * getComputedStyle(row) sobre --sapp-columns - esa variable es la
		 * MISMA que esta función sobreescribe más abajo, así que leerla de
		 * vuelta crearía un "trinquete": cada reducción se convertiría en el
		 * techo del siguiente cálculo y el filtro de columnas dejaría de
		 * tener efecto (bug real, encontrado al probar - por eso este
		 * aviso).
		 */
		function fitPreviewColumns() {
			var $row = $('#sapp-preview .variation-row');
			var row  = $row.get(0);

			if (!row) {
				return;
			}

			var maxColumns = parseInt($('[data-sapp-control="columns"]:checked').val(), 10) || 1;
			var autoFlow   = 'vertical' === $('[data-sapp-control="direction"]:checked').val() ? 'column' : 'row';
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

		function refreshPreview() {
			updatePreview();
			fitPreviewColumns();
		}

		$(document).on('input change', '[data-sapp-control]', refreshPreview);

		var sappResizeTimer;
		$(window).on('resize', function () {
			clearTimeout(sappResizeTimer);
			sappResizeTimer = setTimeout(fitPreviewColumns, 150);
		});

		// Primer pintado: los valores ya vienen del PHP en el <style> inicial,
		// pero conviene comprobar de entrada si ya hace falta reducir columnas.
		fitPreviewColumns();
	});
})(jQuery);
