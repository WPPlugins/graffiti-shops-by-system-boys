;(function ($) {
	'use strict';

	$(function () {
		var $checkbox = $('#sbbv-enabled');
		var $columnsRow = $('#sbbv-columns-row');
		var $rowsRow = $('#sbbv-rows-row');

		$checkbox.on('change', function () {
			$columnsRow.toggle(this.checked);
			$rowsRow.toggle(this.checked);
		});
	});
})(jQuery);
