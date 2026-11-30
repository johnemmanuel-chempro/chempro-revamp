$(document).ready(function() {
	$(document).on('click', '[role="delete-button"]', function(e) {
		if (confirm($(this).data('confirm'))) {
			// Tab advanced - Spell check item remove
			if ($(this).attr('data-remove')) {
				$(this).closest($(this).attr('data-remove')).remove();
			}
		} else {
			e.stopPropagation();
			e.preventDefault();
		}
	});
});

(function($) {
	$.fn.dropdownSelect = function() {
		return this.each(function(index, element) {
			var name = $(element).attr('data-name');

			var inputExists = function() {
				return $(element).find('input[name="' + name + '"]').length > 0;
			};

			var appendInput = function() {
				$(element).find('.dropdown-menu').after('<input type="hidden" name="' + name + '" value="" />');
			};

			var valueSelected = function() {
				return $(element).find('.dropdown-menu li.active').length > 0;
			};

			var selectFirstValue = function() {
				$(element).find('.dropdown-menu li').first().addClass('active');
			};

			var applyActive = function() {
				$(element).find('input[name="' + name + '"]').val(
					$(element).find('.dropdown-menu li.active a').attr('data-value')
				);

				$(element).find('*[data-bs-toggle="dropdown"]').html(
					$(element).find('.dropdown-menu li.active a').html() + '&nbsp;&nbsp;&nbsp;<i class="fa fa-caret-down"></i>'
				);
			};

			if (!inputExists()) {
				appendInput();
			}

			if (!valueSelected()) {
				selectFirstValue();
			}

			applyActive();

			$(element).find('.dropdown-menu li').click(function() {
				$(element).find('.dropdown-menu li').removeClass('active');
				$(this).addClass('active');

				applyActive();
			});

			return element;
		});
	};

	$(document).ready(function() {
		$('[role="dropdown-select"]').dropdownSelect();
	});

	$(document).on('DOMNodeInserted', function(e) {
		if ($(e.target).find('[role="dropdown-select"]').length > 0) {
			$(e.target).find('[role="dropdown-select"]').dropdownSelect();
		}
	});
}(jQuery));

(function($) {
	$.fn.dimensionContainer = function() {
		return this.each(function(index, element) {
			$(element).find('select').change(function() {
				if ($(this).val() == $(this).attr('data-dimension-hidden')) {
					$(element).find('[role="dimension-value"]').show();
					$(element).find('[role="dimension-select"]').removeClass('col-sm-12').addClass('col-sm-6');
				} else {
					$(element).find('[role="dimension-value"]').hide();
					$(element).find('[role="dimension-select"]').removeClass('col-sm-6').addClass('col-sm-12');
				}
			}).trigger('change');

			return element;
		});
	};

	$(document).ready(function() {
		$('[role="dimension-container"]').dimensionContainer();
	});
}(jQuery));

(function($) {
	var
		attribute = "data-cache-sensitive-selector",
		text = "data-cache-sensitive-text",
		cacheSensitiveSelector = ".cache-sensitive",
		cacheSensitiveClass = "cache-sensitive-label",
		cacheSensitiveSpan = '<span class="cache-sensitive"></span>';

	$.fn.cacheSensitive = function() {
		return this.each(function(index, element) {
			var
				selector = $(element).attr(attribute),
				fetchValues = function() {
					return $.map($(selector), function(formElement) {
						if ($(formElement).is('input[type=radio]:checked, input[type=checkbox]:checked, select')) {
							return $(formElement).attr('name') + ':' + $(formElement).val();
						}

						return null;
					});
				},
				currentValues = fetchValues();

			$(selector).change(function() {
				$(element).find(cacheSensitiveSelector).remove();
				$(element).removeClass(cacheSensitiveClass);

				if (JSON.stringify(currentValues) != JSON.stringify(fetchValues()) && !$(element).closest('.row').is('.has-error')) {
					var span = $(cacheSensitiveSpan);
					$(span).attr("data-bs-toggle", "tooltip");
					$(span).attr("data-bs-original-title", $(element).attr(text));
					$(span).appendTo(element).tooltip({container: 'body', html: true});

					$(element).addClass(cacheSensitiveClass);
				}
			});

			return element;
		});
	};

	$(document).ready(function() {
		$('[role="cache-sensitive"]').cacheSensitive();
	});
}(jQuery));
