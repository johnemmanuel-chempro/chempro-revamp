(function($) {
	$.fn.iSearch = function(config) {
		var selector = {
			container: '*[role="isearch-container-{id}"]',
			product: '.isearch-product',
			more: '.isearch-more',
			image: '.isearch-product-image img',
			product_info: '.isearch-product-info'
		};

		var template = {
			container: 'script[type="text/template"][role="isearch-container"]',
			loading: 'script[type="text/template"][role="isearch-loading"]',
			product: 'script[type="text/template"][role="isearch-product"]',
			nothing: 'script[type="text/template"][role="isearch-nothing"]',
			more: 'script[type="text/template"][role="isearch-more"]',
			price: 'script[type="text/template"][role="isearch-price"]',
			special: 'script[type="text/template"][role="isearch-special"]',
			suggestion: 'script[type="text/template"][role="isearch-suggestion"]',
			categories: 'script[type="text/template"][role="isearch-categories"]',
			heading_suggestion: 'script[type="text/template"][role="isearch-heading-suggestion"]',
			heading_categories: 'script[type="text/template"][role="isearch-heading-categories"]',
			heading_product: 'script[type="text/template"][role="isearch-heading-product"]'
		};

		var typewatch = (function() {
			var timer = 0;

			return function(callback) {
				clearTimeout(timer);
				timer = setTimeout(callback, config.delay);
			};
		})();

		var htmlEntities = function(str) {
			return String(str)
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;');
		};

		var getTemplate = function(template, data) {
			var html = $(template).first().text();

			if (data) {
				for (var i in data) {
					var regex = new RegExp('{' + i + '}', 'g');

					html = html.replace(regex, data[i]);
				}
			}

			return html;
		};

		var iSearchCache = function(type, useLocalStorage) {
			var prefix = config.localStoragePrefix + '/' + type + '/';
			var runtimeCache = {};

			var isLocalStorageAvailable = function() {
				try {
					var storage = window['localStorage'],
						x = '__storage_test__';
					storage.setItem(x, x);
					storage.removeItem(x);

					return !!useLocalStorage;
				} catch (e) {
					return false;
				}
			};

			return {
				has: function(key) {
					if (isLocalStorageAvailable()) {
						return localStorage.getItem(prefix + key) != null;
					} else {
						return typeof runtimeCache[prefix + key] != 'undefined';
					}
				},
				get: function(key) {
					if (isLocalStorageAvailable()) {
						return JSON.parse(localStorage.getItem(prefix + key));
					} else {
						return JSON.parse(runtimeCache[prefix + key]);
					}
				},
				set: function(key, value) {
					if (typeof value == 'undefined') {
						return;
					}

					if (isLocalStorageAvailable()) {
						localStorage.setItem(prefix + key, JSON.stringify(value));
					} else {
						runtimeCache[prefix + key] = JSON.stringify(value);
					}
				}
			};
		};

		var improveKeywords = function(value) {
			// Custom Spell Check
			if (config.spell) {
				for (var i in config.spell) {
					var search = config.spell[i].search;
					var replace = config.spell[i].replace === '' ? ' ' : config.spell[i].replace;

					if (!search) continue;

					if (search.indexOf('/') === 0) {
						var modifiers = '';

						search = search.replace(/^\/(.*)\/([a-z])*$/i, function(match, p1, p2) {
							modifiers = 'g' + p2.replace('g', '');
							return p1;
						});

						search = new RegExp(search, modifiers);
					}

					value = value.replace(search, replace);
				}
			}

			// Singularize (works only when strict search is disabled)
			if (config.singularization && config.strictness != 'high') {
				var words = value.split(' ');
				var result = [];

				$(words).each(function(index, element) {
					result.push(element.replace(/(s|es)$/, ''));
				});

				value = result.join(' ');
			}

			// Remove extra spaces
			if (config.strictness != 'high') {
				value = value.replace(/\s+/, ' ').trim();
			}

			// Convert to lowercase, and resolve HTML characters
			value = htmlEntities(value.toLowerCase());

			if (config.strictness == 'high') {
				return [value];
			} else {
				return value.split(' ');
			}
		};

		var keywordCache = iSearchCache('keyword', false);

		var highlight = (function() {
			var keyword;

			var insertHighlight = function(text, bounds) {
				var result = '';

				for (var i = 0; i < text.length + 1; i++) {
					$(bounds).each(function(index, bound) {
						if (bound.start == i) {
							result += '<span style="background-color:' + config.highlightColor + '">';
						}

						if (bound.finish == i) {
							result += '</span>';
						}
					});

					if (i < text.length) {
						result += text[i];
					}
				}

				return result;
			};

			var highlightText = function(text) {
				var lowercaseText = text.toLowerCase();
				var highlightBounds = [];

				$(keyword).each(function(index, element) {
					var occurrenceStart = lowercaseText.indexOf(element);

					if (occurrenceStart >= 0) {
						highlightBounds.push({
							start: occurrenceStart,
							finish: occurrenceStart + element.length
						});
					}
				});

				if (config.highlight && highlightBounds.length) {
					return insertHighlight(text, highlightBounds);
				} else {
					return text;
				}
			};

			return {
				setKeyword: function(value) {
					keyword = htmlEntities(value.toLowerCase()).split(' ');
				},
				apply: highlightText
			};
		})();

		var ajaxSearch = (function() {
			var keyword;
			var xhr;
			var retryTimer;
			var attempt = 0;

			var retryDelayMs = function(jqXhr, currentAttempt) {
				var retryAfter = 0;

				if (jqXhr && typeof jqXhr.getResponseHeader === 'function') {
					var header = jqXhr.getResponseHeader('Retry-After');
					var seconds = parseInt(header, 10);

					if (!isNaN(seconds) && seconds >= 0) {
						retryAfter = seconds * 1000;
					}
				}

				return Math.max(retryAfter, Math.min(1000 * Math.pow(2, currentAttempt), 8000));
			};

			var doSearch = function(callback) {
				if (xhr) xhr.abort();
				if (retryTimer) clearTimeout(retryTimer);
				attempt = 0;

				var run = function() {
					xhr = $.ajax({
						url: config.ajaxURL.replace('{KEYWORD}', keyword),
						type: 'GET',
						dataType: 'json',
						success: callback,
						error: function(jqXhr, textStatus) {
							if (textStatus === 'abort') {
								return;
							}

							if (attempt < 2 && jqXhr && (jqXhr.status === 429 || jqXhr.status === 503 || jqXhr.status === 0)) {
								var delay = retryDelayMs(jqXhr, attempt);
								attempt += 1;
								retryTimer = setTimeout(run, delay);
							}
						}
					});
				};

				run();
			};

			return {
				isEnabled: function() {
					return true;
				},
				setKeyword: function(value) {
					keyword = value;
				},
				getResults: function(callback) {
					typewatch(function() {
						doSearch(callback);
					});
				}
			};
		})();

		var init = function(index, element) {
			var selectorContainer = selector.container.replace('{id}', index + '-' + config.moduleId);

			var adaptContainer = function() {
				$(selectorContainer).css({
					'position': 'absolute',
					'top': $(element).outerHeight() + 6 + 'px',
					'left': '1px',
					'min-width': config.minWidth,
					'width': config.widthType == 'fixed' ?
						config.widthValue + config.widthUnit :
						$(element).outerWidth() + 'px',
					'max-height': config.heightType == 'maximum' ?
						config.heightValue + config.heightUnit :
						'auto',
					'overflow-y': config.heightType == 'maximum' ? 'visible' : 'inherit',
					'overflow-x': config.heightType == 'maximum' ? 'hidden' : 'inherit',
					'z-index': config.zIndex
				});

				if (config.showImages && config.autoscaleImages) {
					var maxImageWidth = $(selectorContainer).find(selector.product).width() / 4;
					var currentWidth = maxImageWidth > config.imageWidth ? config.imageWidth : maxImageWidth;

					$(selectorContainer).find(selector.image).css({
						'max-width': maxImageWidth + 'px'
					});

					$(selectorContainer).find(selector.product_info).css({
						'margin-left': currentWidth + 'px'
					});
				}
			};

			var showContainer = function() {
				$(selectorContainer).show();
			};

			var hideContainer = function(callback) {
				if ($(selectorContainer).length) {
					$(selectorContainer).hide();
				}

				if (typeof callback == 'function') {
					callback();
				}
			};

			var renderContainer = function(html) {
				if ($(selectorContainer).length == 0) {
					$(element).after(getTemplate(template.container, {
						id: index + '-' + config.moduleId,
						content: html
					}));
				} else {
					var $slot = $(selectorContainer).find('.search-results');

					if ($slot.length) {
						$slot.html(html);
					} else {
						$(selectorContainer).html(html);
					}
				}

				showContainer();
				setTimeout(function() {
					adaptContainer();
				}, 10);
			};

			var renderLoading = function() {
				renderContainer(getTemplate(template.loading, {
					text: config.textLoading
				}));
			};

			var renderResults = function(results) {
				var html = '',
					category_result = '';

				if (results.categories.length) {
					category_result += getTemplate(template.heading_categories);

					$(results.categories).each(function(index, categories) {
						category_result += getTemplate(template.categories, categories);
					});
				}

				if (results.products.length == 0) {
					if (category_result) {
						html += category_result;
					} else {
						html += getTemplate(template.nothing, {
							text: config.textNothing
						});
					}
				} else {
					// Suggestions
					if (results.suggestions.length) {
						html += getTemplate(template.heading_suggestion);

						$(results.suggestions).each(function(index, suggestion) {
							html += getTemplate(template.suggestion, suggestion);
						});
					}

					if (category_result) {
						html += category_result;
					}

					// Products heading
					html += getTemplate(template.heading_product, {
						more : results.more,
						product_total : config.textTotalProducts.replace(/%s/, results.total_products)
					});

					// Products
					$(results.products).each(function(index, product) {
						if (product.special) {
							product.price = getTemplate(template.special, {
								price: product.price,
								special: product.special
							});
						} else if (product.price) {
							product.price = getTemplate(template.price, {
								price: product.price
							});
						} else {
							product.price = "";
						}

						product.alt = product.model;
						product.name = highlight.apply(product.name);
						product.model = highlight.apply(product.model);

						html += getTemplate(template.product, product);
					});

					// Show more
					html += getTemplate(template.more, {
						href: results.more,
						text: config.textMore
					});
				}

				renderContainer(html);

				return results;
			};

			var unbindAnyEvents = function() {
				$(element).off().unbind();
			};

			var performSearch = function() {
				var searchValue = $(element).val().toLowerCase().trim(' ').replace(/\s+/g, ' ');

				if (ajaxSearch.isEnabled()) {
					ajaxSearch.setKeyword(searchValue);
				}

				highlight.setKeyword($(element).val());

				if (searchValue.length < config.minKeywordLength) {
					return;
				}

				if (keywordCache.has(searchValue)) {
					renderResults(keywordCache.get(searchValue));
				} else if (ajaxSearch.isEnabled()) {
					renderLoading();

					ajaxSearch.getResults(function(results) {
						keywordCache.set(searchValue, results);
						renderResults(results);
					});
				}
			};

			var keyAction = (function() {
				var selectNext = function() {
					showContainer();

					var tabbables = $(selectorContainer).find('*[role="isearch-tab"]');
					var next = 0;

					$(tabbables).each(function(index, element) {
						if ($(element).hasClass('active')) {
							next = index+1;

							$(element).removeClass('active');
						}
					});

					if (next >= $(tabbables).length) {
						next = 0;
					}

					$(tabbables[next]).addClass('active');

					return false;
				};

				var selectPrevious = function() {
					showContainer();

					var tabbables = $(selectorContainer).find('*[role="isearch-tab"]');
					var previous = $(tabbables).length - 1;

					$(tabbables).each(function(index, element) {
						if ($(element).hasClass('active')) {
							previous = index-1;

							$(element).removeClass('active');
						}
					});

					if (previous < 0) {
						previous = $(tabbables).length - 1;
					}

					$(tabbables[previous]).addClass('active');

					return false;
				};

				var unselect = function() {
					if ($(selectorContainer).find('.active[role="isearch-tab"]').length) {
						$(selectorContainer).find('*[role="isearch-tab"]').removeClass('active');
					} else {
						hideContainer();
						$(element).blur();
					}

					return false;
				};

				var followLink = function(special) {
					var destination;

					if ($(selectorContainer).find('.active[role="isearch-tab"]').length) {
						destination = $(selectorContainer).find('.active[role="isearch-tab"]').attr('href');
					} else if ($(selectorContainer).find(selector.more).length) {
						destination = $(selectorContainer).find(selector.more).attr('href');
					} else {
						destination = config.moreURL.replace('{KEYWORD}', $(element).val()).replace('%7BKEYWORD%7D', $(element).val());
					}

					if (special) {
						window.open(destination);
					} else {
						location = destination;
					}
				};

				var trueValue = function() {
					return true;
				}

				var action = {
					// TAB:
					9: function(special) {
						return special ? selectPrevious() : selectNext();
					},
					// UP:
					38: selectPrevious,
					// LEFT:
					37: trueValue,
					// RIGHT:
					39: trueValue,
					// SHIFT:
					16: trueValue,
					// CTRL:
					17: trueValue,
					// ALT:
					18: trueValue,
					// DOWN:
					40: selectNext,
					// ESC:
					27: unselect,
					// ENTER:
					13: followLink
				}

				var hasAction = function(key) {
					return typeof action[key] == 'function';
				}

				return {
					trigger: function(key, special) {
						if (hasAction(key)) {
							return action[key](special);
						} else {
							hideContainer(performSearch);

							return true;
						}
					},
					hasAction: hasAction
				}
			})();

			var bindSearch = function() {
				$(element).keydown(function(e) {
					if (keyAction.hasAction(e.which)) {
						return keyAction.trigger(e.which, e.altKey || e.ctrlKey || e.shiftKey);
					}
				});

				$(element).keyup(function(e) {
					if (keyAction.hasAction(e.which)) {
						return false;
					} else {
						return keyAction.trigger(e.which);
					}
				});
			};

			var bindResizeEvent = function() {
				$(window).resize(adaptContainer).trigger('resize');
			};

			var bindDocumentClickEvent = function() {
				$(document).click(function(e) {
					if ($(e.target).closest(selectorContainer).length == 0 && !$(e.target).is(element)) {
						hideContainer();
					}
				});
			};

			var bindFocusEvent = function() {
				$(element).focus(function() {
					performSearch();
					// scrollMobile();
				});
			};

			var bindRightClickEvent = function() {
				$(element).on('keyup contextmenu input propertychange', function() {
					performSearch();
				 });
			};

			var isMobile = function() {
				return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
			}

			var scrollMobile = function() {
				if (isMobile) {
					$('html, body').animate({scrollTop: $(element).offset().top - config.scrollOffsetTop}, config.mobileScrollSpeed);
				}
			};

			unbindAnyEvents();
			bindSearch();
			bindResizeEvent();
			bindDocumentClickEvent();
			bindFocusEvent();
			bindRightClickEvent();

			return element;
		};

		return this.each(init);
	};
}(jQuery));
