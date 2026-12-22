/**
 * Abdullahki Basit Çerez Onay – yönetim paneli betiği.
 * Yalnızca WordPress renk seçicisini başlatır.
 */
/* global jQuery */
(function ($) {
	'use strict';

	$(function () {
		if ($.fn.wpColorPicker) {
			$('.abdkco-color-field').wpColorPicker();
		}
	});
})(jQuery);
