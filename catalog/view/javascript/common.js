/**
 * Lazy-load vendor chunks (SweetAlert2, Swiper) only when needed.
 */
window.pdVendorLoad = (function () {
    var loading = {};
    var queues = {};

    function load(key, url, ready) {
        if (key === 'swal' && window._pdSwalReal) {
            ready();
            return;
        }

        if (key === 'swiper' && typeof Swiper !== 'undefined') {
            ready();
            return;
        }

        if (!queues[key]) {
            queues[key] = [];
        }

        queues[key].push(ready);

        if (loading[key]) {
            return;
        }

        loading[key] = true;

        var script = document.createElement('script');
        script.src = url;
        script.async = true;

        script.onload = function () {
            var pending = queues[key] || [];
            queues[key] = [];
            pending.forEach(function (callback) {
                callback();
            });
        };

        document.head.appendChild(script);
    }

    return load;
})();

window.pdEnsureSwal = function (ready) {
    if (window._pdSwalReal) {
        ready();
        return;
    }

    var url = (window.pdVendorUrls && window.pdVendorUrls.swal) || 'catalog/view/asset/vendor-swal.min.js?v=4';

    window.pdVendorLoad('swal', url, function () {
        if (typeof window._pdFlushSwalQueue === 'function' && typeof Swal !== 'undefined') {
            window._pdFlushSwalQueue(Swal);
        }

        ready();
    });
};

window.pdEnsureSwiper = function (ready) {
    var url = (window.pdVendorUrls && window.pdVendorUrls.swiper) || 'catalog/view/asset/vendor-swiper.min.js?v=4';
    window.pdVendorLoad('swiper', url, ready);
};

window.pdHttp = {
    maxAttempts: 3,
    retryStatuses: { 429: true, 502: true, 503: true },
    shouldRetry: function (xhr, attempt) {
        if (attempt >= this.maxAttempts - 1) {
            return false;
        }

        var status = (xhr && xhr.status) ? xhr.status : 0;

        return !!this.retryStatuses[status];
    },
    retryDelayMs: function (xhr, attempt) {
        var retryAfter = 0;

        if (xhr && typeof xhr.getResponseHeader === 'function') {
            var header = xhr.getResponseHeader('Retry-After');
            var seconds = parseInt(header, 10);

            if (!isNaN(seconds) && seconds >= 0) {
                retryAfter = seconds * 1000;
            }
        }

        return Math.max(retryAfter, Math.min(1000 * Math.pow(2, attempt), 8000));
    },
    message: function (xhr) {
        var status = (xhr && xhr.status) ? xhr.status : 0;

        if (status === 429) {
            return 'Too many requests. Please wait a moment and try again.';
        }

        return 'Something went wrong. Please try again.';
    },
    notify: function (xhr, thrownError) {
        if (window.console) {
            console.log((thrownError || '') + '\r\n' + ((xhr && xhr.statusText) || '') + '\r\n' + ((xhr && xhr.responseText) || ''));
        }

        var message = this.message(xhr);

        if (typeof pdEnsureSwal === 'function') {
            pdEnsureSwal(function () {
                Swal.fire({
                    html: message,
                    confirmButtonColor: '#229ac8',
                    icon: 'warning'
                });
            });
        }
    },
    ajax: function (options) {
        var self = this;
        var attempt = 0;
        var userComplete = options.complete;
        var userError = options.error;
        var settings = $.extend({}, options);

        settings.complete = function (xhr, textStatus) {
            if (self.shouldRetry(xhr, attempt) && (textStatus === 'error' || textStatus === 'timeout' || textStatus === 'parsererror')) {
                return;
            }

            if (typeof userComplete === 'function') {
                userComplete.apply(this, arguments);
            }
        };

        settings.error = function (xhr, ajaxOptions, thrownError) {
            if (self.shouldRetry(xhr, attempt)) {
                var delay = self.retryDelayMs(xhr, attempt);

                attempt += 1;
                setTimeout(function () {
                    $.ajax(settings);
                }, delay);
                return;
            }

            self.notify(xhr, thrownError);

            if (typeof userError === 'function') {
                userError.apply(this, arguments);
            }
        };

        return $.ajax(settings);
    }
};

/**
 * Initialise Swiper when the element enters (or is near) the viewport.
 * Falls back to immediate init when IntersectionObserver is unavailable.
 */
window.pdLazySwiper = function (target, options, onReady) {
    var elements;

    if (typeof target === 'string') {
        elements = document.querySelectorAll(target);
    } else if (target && target.nodeType === 1) {
        elements = [target];
    } else {
        return;
    }

    if (!elements.length) {
        return;
    }

    pdEnsureSwiper(function () {
        if (typeof Swiper === 'undefined') {
            return;
        }

        pdLazySwiperInit(elements, options, onReady);
    });
};

(function () {
    var queue = window._pdLazySwiperQueue;

    if (!queue || !queue.length) {
        return;
    }

    window._pdLazySwiperQueue = [];

    queue.forEach(function (item) {
        window.pdLazySwiper(item.target, item.options, item.onReady);
    });
})();

function pdResolveSwiperSelector(el, selector) {
    if (!selector || typeof selector !== 'string') {
        return selector;
    }

    var found = el.querySelector(selector);

    if (found) {
        return found;
    }

    var parts = selector.trim().split(/\s+/);

    if (parts.length > 1) {
        found = el.querySelector(parts[parts.length - 1]);

        if (found) {
            return found;
        }
    }

    return document.querySelector(selector);
}

function pdScopeSwiperOptions(el, options) {
    if (!options || typeof options !== 'object') {
        return options;
    }

    options = Object.assign({}, options);

    if (options.navigation && typeof options.navigation === 'object') {
        options.navigation = Object.assign({}, options.navigation);

        if (options.navigation.nextEl) {
            options.navigation.nextEl = pdResolveSwiperSelector(el, options.navigation.nextEl);
        }

        if (options.navigation.prevEl) {
            options.navigation.prevEl = pdResolveSwiperSelector(el, options.navigation.prevEl);
        }
    }

    if (options.pagination && typeof options.pagination === 'object' && options.pagination.el) {
        options.pagination = Object.assign({}, options.pagination);
        options.pagination.el = pdResolveSwiperSelector(el, options.pagination.el);
    }

    return options;
}

function pdLazySwiperInit(elements, options, onReady) {

    var runInit = function (el) {
        if (el.swiper) {
            if (onReady) {
                onReady(el.swiper, el);
            }

            return el.swiper;
        }

        var instance = new Swiper(el, pdScopeSwiperOptions(el, options));

        if (onReady) {
            onReady(instance, el);
        }

        return instance;
    };

    var scheduleInit = function (el) {
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                runInit(el);
            });
        });
    };

    for (var i = 0; i < elements.length; i++) {
        (function (el, isFirst) {
            if (el.swiper) {
                if (isFirst && onReady) {
                    onReady(el.swiper, el);
                }

                return;
            }

            if (!('IntersectionObserver' in window)) {
                scheduleInit(el);
                return;
            }

            var observer = new IntersectionObserver(function (entries) {
                for (var j = 0; j < entries.length; j++) {
                    if (entries[j].isIntersecting) {
                        observer.disconnect();
                        scheduleInit(el);
                        break;
                    }
                }
            }, { root: null, rootMargin: '100px 0px', threshold: 0 });

            observer.observe(el);
        })(elements[i], i === 0);
    }
}

function getURLVar(key) {
    var value = [];

    var query = String(document.location).split('?');

    if (query[1]) {
        var part = query[1].split('&');

        for (i = 0; i < part.length; i++) {
            var data = part[i].split('=');

            if (data[0] && data[1]) {
                value[data[0]] = data[1];
            }
        }

        if (value[key]) {
            return value[key];
        } else {
            return '';
        }
    }
}

// Observe
+function($) {
    $.fn.observe = function(callback) {
        observer = new MutationObserver(callback);

        observer.observe($(this)[0], {
            characterData: false,
            childList: true,
            attributes: false
        });
    };
}(jQuery);

$(document).ready(function() {
    if (typeof window.initHeaderMenu === 'function') {
        window.initHeaderMenu();
    }

    $('#mobileNav').sidr({
        onOpen: function(){
            var $mount = $('#sidr-menu-mount');
            if (typeof window.pdOpenMobileMenu === 'function') {
                window.pdOpenMobileMenu($mount);
            } else {
                if (!$mount.children().length && $('#header-area').length) {
                    $('#header-area').clone(true).attr('id', 'header-area-mobile').appendTo($mount);
                }
                if (typeof window.pdResetMobileMenuState === 'function') {
                    window.pdResetMobileMenuState();
                }
                if (typeof window.pdPrepareMobileMenuContainer === 'function') {
                    window.pdPrepareMobileMenuContainer($mount.find('.menu-sidebar-container')[0]);
                }
            }
            left = $('#sidr').width();
            $('.fixed-header').css('left', left);
            $('body').addClass('sidr-custom-open');
        },
        onClose: function(){
            if (typeof window.pdResetMobileMenuState === 'function') {
                window.pdResetMobileMenuState();
            }
            if (typeof window.pdResetDesktopMenuState === 'function') {
                window.pdResetDesktopMenuState();
            }
            $('.fixed-header').css('left', 0);
            $('body').addClass('closing');
        },
        onCloseEnd: function(){
            $('body').removeClass('closing');
            $('body').removeClass('sidr-custom-open');
        }
    });

    // Tooltip
    var oc_tooltip = function() {
        // Get tooltip instance
        tooltip = bootstrap.Tooltip.getInstance(this);

        if (!tooltip) {
            // Apply to current element
            tooltip = bootstrap.Tooltip.getOrCreateInstance(this);
            tooltip.show();
        }
    }

    $(document).on('mouseenter', '[data-bs-toggle=\'tooltip\']', oc_tooltip);

    $(document).on('click', 'button', function() {
        $('.tooltip').remove();
    });

    $('#alert').observe(function() {
        window.setTimeout(function() {
            $('#alert .alert-dismissible').fadeTo(3000, 0, function() {
                $(this).remove();
            });
        }, 3000);
    });
});
$(document).ready(function() {
    // Header spacer is a static CSS --site-header-offset (do not rewrite it; that causes CLS).
    var $header = $('.fixed-header');
    var navbarHeight = $header.length ? $header.outerHeight() : 0;
    var docHeight = 0;
    var didScroll;
    var lastScrollTop = 0;
    var delta = 5;

    function updateSiteLayoutMetrics() {
        if ($header.length) {
            navbarHeight = $header.outerHeight();
        }

        var $footer = $('#footer-area');
        var footerOffset = $footer.length ? $footer.outerHeight(true) : 0;

        document.documentElement.style.setProperty('--site-footer-offset', footerOffset + 'px');
        docHeight = document.documentElement.scrollHeight;
    }

    updateSiteLayoutMetrics();

    if (typeof ResizeObserver !== 'undefined') {
        var layoutObserver = new ResizeObserver(function () {
            updateSiteLayoutMetrics();
        });

        var footerEl = document.getElementById('footer-area');

        if (footerEl) {
            layoutObserver.observe(footerEl);
        }
    }

    $(window).on('resize.pdLayout', function () {
        if (typeof ResizeObserver === 'undefined') {
            updateSiteLayoutMetrics();
        } else {
            docHeight = document.documentElement.scrollHeight;
        }
    });

    $(window).scroll(function() {
        didScroll = true;
    });

    setInterval(function() {
        if (didScroll) {
            hasScrolled();
            didScroll = false;
        }
    }, 250);

    function hasScrolled() {
        var st = window.pageYOffset || document.documentElement.scrollTop;

        if (Math.abs(lastScrollTop - st) <= delta) {
            return;
        }

        if (st > lastScrollTop && st > navbarHeight) {
            $('.fixed-header').addClass('hide-header');
            $('.filters-wrap').addClass('hide-filter');
        } else if (st + window.innerHeight < docHeight) {
            $('.fixed-header').removeClass('hide-header');
            $('.filters-wrap').removeClass('hide-filter');
        }

        lastScrollTop = st;
    }
});
// Button
$(document).ready(function() {
    +function($) {
        $.fn.button = function(state) {
            return this.each(function() {
                var element = this;

                if (state == 'loading') {
                    this.html = $(element).html();
                    this.state = $(element).prop('disabled');

                    $(element).prop('disabled', true).width($(element).width()).html('<i class="fa-solid fa-circle-notch fa-spin text-light"></i>');
                }

                if (state == 'reset') {
                    $(element).prop('disabled', this.state).width('').html(this.html);
                }
            });
        };
    }(jQuery);
});

window.pdCartAdded = function (button) {
    var $btn = $(button);

    if (!$btn.length) {
        return;
    }

    if ($btn.data('cartLabel') == null) {
        $btn.data('cartLabel', $btn.html());
        $btn[0].style.setProperty('--cart-bg', $btn.css('background-color'));
    }

    clearTimeout($btn.data('cartTimer'));
    clearTimeout($btn.data('cartOut'));
    $btn.removeClass('is-added is-added-out');
    $btn[0].offsetWidth;
    $btn.addClass('is-added').html('<span><i class="fa-solid fa-check"></i> Added</span>');
    $btn.data('cartTimer', setTimeout(function () {
        $btn.html('<span>' + $btn.data('cartLabel') + '</span>').removeClass('is-added');
        $btn[0].offsetWidth;
        $btn.addClass('is-added-out');
        $btn.data('cartOut', setTimeout(function () {
            $btn.removeClass('is-added-out').html($btn.data('cartLabel'));
        }, 800));
    }, 1000));
};

window.pdCartRedirecting = function (button) {
    var $btn = $(button);

    if (!$btn.length) {
        return;
    }

    clearTimeout($btn.data('cartTimer'));
    clearTimeout($btn.data('cartOut'));
    $btn.removeClass('is-added is-added-out').html('<span><i class="fa-solid fa-circle-notch fa-spin"></i> Redirecting...</span>');
};

// Forms
$(document).on('submit', 'form', function (e) {
    var element = this;
    var button = (e.originalEvent !== undefined && e.originalEvent.submitter !== undefined) ? e.originalEvent.submitter : '';

    if ($(element).attr('data-oc-toggle') == 'ajax' || $(button).attr('data-oc-toggle') == 'ajax') {
        e.preventDefault();

        var form = e.target;
        var action = $(button).attr('formaction') || $(form).attr('action');
        var method = $(button).attr('formmethod') || $(form).attr('method') || 'post';
        var enctype = $(button).attr('formenctype') || $(form).attr('enctype') || 'application/x-www-form-urlencoded';
        var isAddToCart = (action || '').indexOf('checkout/cart.add') !== -1;

        console.log(e);
        console.log(element);
        console.log('action ' + action);
        console.log('button ' + button);
        console.log('method ' + method);
        console.log('enctype ' + enctype);
        console.log($(element).serialize());

        // https://github.com/opencart/opencart/issues/9690
        if (typeof CKEDITOR != 'undefined') {
            for (instance in CKEDITOR.instances) {
                CKEDITOR.instances[instance].updateElement();
            }
        }

        window.pdHttp.ajax({
            url: action.replaceAll('&amp;', '&'),
            type: method,
            data: $(form).serialize(),
            dataType: 'json',
            contentType: enctype,
            beforeSend: function () {
                if (!isAddToCart) {
                    $(button).button('loading');
                }
            },
            complete: function () {
                if (!isAddToCart) {
                    $(button).button('reset');
                }
            },
            success: function (json, textStatus) {
                console.log(json);
                console.log(textStatus);

                $('.alert-dismissible').remove();
                $(element).find('.is-invalid').removeClass('is-invalid');
                $(element).find('.invalid-feedback').removeClass('d-block');

                if (json['redirect']) {
                    if (isAddToCart && button) {
                        window.pdCartRedirecting(button);
                        setTimeout(function () {
                            location = json['redirect'];
                        }, 400);
                        return;
                    }

                    location = json['redirect'];
                }

                if (typeof json['error'] == 'string') {
                    pdEnsureSwal(function () {
                        Swal.fire({
                        html: json['error'],
                        confirmButtonColor: "#229ac8",
                        icon: "warning"
                        });
                    });
                }

                if (typeof json['error'] == 'object') {
                    if (json['error']['warning']) {
                        pdEnsureSwal(function () {
                            Swal.fire({
                            html: json['error']['warning'],
                            confirmButtonColor: "#229ac8",
                            icon: "warning"
                            });
                        });
                    }

                    for (key in json['error']) {
                        $('#input-' + key.replaceAll('_', '-')).addClass('is-invalid').find('.form-control, .form-select, .form-check-input, .form-check-label').addClass('is-invalid');
                        $('#error-' + key.replaceAll('_', '-')).html(json['error'][key]).addClass('d-block');
                    }
                }

                if (json['success']) {
                    var gtmPayload = $(form).attr('data-gtm-add-to-cart');
                    var gtmRemovePayload = $(form).attr('data-gtm-remove-from-cart');
                    if (gtmRemovePayload) {
                        try {
                            var payload = JSON.parse(gtmRemovePayload.replace(/&quot;/g, '"'));
                            window.dataLayer = window.dataLayer || [];
                            window.dataLayer.push(payload);
                        } catch (e) {}
                    }
                    if (gtmPayload) {
                        try {
                            var payload = JSON.parse(gtmPayload.replace(/&quot;/g, '"'));
                            var qty = parseInt($(form).find('input[name="quantity"]').val(), 10) || 1;
                            if (qty > 1 && payload.ecommerce && payload.ecommerce.items && payload.ecommerce.items[0]) {
                                payload.ecommerce.items[0].quantity = qty;
                                payload.ecommerce.value = (parseFloat(payload.ecommerce.items[0].price) * qty).toFixed(2);
                            }
                            window.dataLayer = window.dataLayer || [];
                            window.dataLayer.push(payload);
                        } catch (e) {}
                    }
                    if (isAddToCart) {
                        window.pdCartAdded(button);
                    } else {
                        pdEnsureSwal(function () {
                            Swal.fire({
                                html: json['success'],
                                confirmButtonColor: "#229ac8",
                                icon: "success",
                            });
                        });
                    }
                    // Refresh
                    var url = $(form).attr('data-oc-load');
                    var target = $(form).attr('data-oc-target');

                    if (url !== undefined && target !== undefined) {
                        $(target).load(url);
                    }
                }

                // Replace any form values that correspond to form names.
                for (key in json) {
                    $(element).find('[name=\'' + key + '\']').val(json[key]);
                }
            }
        });
    }
});

// Upload
$(document).on('click', 'button[data-oc-toggle=\'upload\']', function() {
    var element = this;

    if (!$(element).prop('disabled')) {
        $('#form-upload').remove();

        $('body').prepend('<form enctype="multipart/form-data" id="form-upload" style="display: none;"><input type="file" name="file" value=""/></form>');

        $('#form-upload input[name=\'file\']').trigger('click');

        $('#form-upload input[name=\'file\']').on('change', function(e) {
            if ((this.files[0].size / 1024) > $(element).attr('data-oc-size-max')) {
                alert($(element).attr('data-oc-size-error'));

                $(this).val('');
            }
        });

        if (typeof timer !== 'undefined') {
            clearInterval(timer);
        }

        var timer = setInterval(function() {
            if ($('#form-upload input[name=\'file\']').val() != '') {
                clearInterval(timer);

                $.ajax({
                    url: $(element).attr('data-oc-url'),
                    type: 'post',
                    data: new FormData($('#form-upload')[0]),
                    dataType: 'json',
                    cache: false,
                    contentType: false,
                    processData: false,
                    beforeSend: function() {
                        $(element).button('loading');
                    },
                    complete: function() {
                        $(element).button('reset');
                    },
                    success: function(json) {
                        console.log(json);

                        if (json['error']) {
                            alert(json['error']);
                        }

                        if (json['success']) {
                            alert(json['success']);
                        }

                        if (json['code']) {
                            $($(element).attr('data-oc-target')).attr('value', json['code']);
                        }
                    },
                    error: function(xhr, ajaxOptions, thrownError) {
                        console.log(thrownError + "\r\n" + xhr.statusText + "\r\n" + xhr.responseText);
                    }
                });
            }
        }, 500);
    }
});

// Chain ajax calls.
class Chain {
    constructor() {
        this.start = false;
        this.data = [];
    }

    attach(call) {
        this.data.push(call);

        if (!this.start) {
            this.execute();
        }
    }

    execute() {
        if (this.data.length) {
            this.start = true;

            var call = this.data.shift();

            var jqxhr = call();

            jqxhr.done(function() {
                chain.execute();
            });
        } else {
            this.start = false;
        }
    }
}

var chain = new Chain();

// Autocomplete
+function($) {
    $.fn.autocomplete = function(option) {
        return this.each(function() {
            var element = this;
            var $dropdown = $('#' + $(element).attr('data-oc-target'));

            this.timer = null;
            this.items = [];

            $.extend(this, option);

            // Focus in
            $(element).on('focusin', function() {
                element.request();
            });

            // Focus out
            $(element).on('focusout', function(e) {
                if (!e.relatedTarget || !$(e.relatedTarget).hasClass('dropdown-item')) {
                    $dropdown.removeClass('show');
                }
            });

            // Input
            $(element).on('input', function(e) {
                element.request();
            });

            // Click
            $dropdown.on('click', 'a', function(e) {
                e.preventDefault();

                var value = $(this).attr('href');

                if (element.items[value] !== undefined) {
                    element.select(element.items[value]);

                    $dropdown.removeClass('show');
                }
            });

            // Request
            this.request = function() {
                clearTimeout(this.timer);

                $('#autocomplete-loading').remove();

                $dropdown.prepend('<li id="autocomplete-loading"><span class="dropdown-item text-center disabled"><i class="fa-solid fa-circle-notch fa-spin"></i></span></li>');
                $dropdown.addClass('show');

                this.timer = setTimeout(function(object) {
                    object.source($(object).val(), $.proxy(object.response, object));
                }, 150, this);
            }

            // Response
            this.response = function(json) {
                var html = '';
                var category = {};
                var name;
                var i = 0, j = 0;

                if (json.length) {
                    for (i = 0; i < json.length; i++) {
                        // update element items
                        this.items[json[i]['value']] = json[i];

                        if (!json[i]['category']) {
                            // ungrouped items
                            html += '<li><a href="' + json[i]['value'] + '" class="dropdown-item">' + json[i]['label'] + '</a></li>';
                        } else {
                            // grouped items
                            name = json[i]['category'];

                            if (!category[name]) {
                                category[name] = [];
                            }

                            category[name].push(json[i]);
                        }
                    }

                    for (name in category) {
                        html += '<li><h6 class="dropdown-header">' + name + '</h6></li>';

                        for (j = 0; j < category[name].length; j++) {
                            html += '<li><a href="' + category[name][j]['value'] + '" class="dropdown-item">' + category[name][j]['label'] + '</a></li>';
                        }
                    }
                }

                $dropdown.html(html);
            }
        });
    }
}(jQuery);

$(document).ready(function() {
    // Currency
    $('#form-currency .dropdown-item').on('click', function(e) {
        e.preventDefault();

        $('#form-currency input[name=\'code\']').val($(this).attr('href'));

        $('#form-currency').submit();
    });

    // Language
    $('#form-language .dropdown-item').on('click', function(e) {
        e.preventDefault();

        $('#form-language input[name=\'code\']').val($(this).attr('href'));

        $('#form-language').submit();
    });

    // Product List
    $('#button-list').on('click', function() {
        var element = this;

        $('#product-list').attr('class', 'row row-cols-1 product-list');

        $('#button-grid').removeClass('active');
        $('#button-list').addClass('active');

        localStorage.setItem('display', 'list');
    });

    // Product Grid
    $('#button-grid').on('click', function() {
        var element = this;

        // What a shame bootstrap does not take into account dynamically loaded columns
        $('#product-list').attr('class', 'row row-cols-2 row-cols-sm-2 row-cols-md-2 row-cols-lg-5');

        $('#button-list').removeClass('active');
        $('#button-grid').addClass('active');

        localStorage.setItem('display', 'grid');
    });

    // Local Storage
    if (localStorage.getItem('display') == 'list') {
        $('#product-list').attr('class', 'row row-cols-1 product-list');
        $('#button-list').addClass('active');
    } else {
        $('#product-list').attr('class', 'row row-cols-2 row-cols-sm-2 row-cols-md-3 row-cols-lg-5 mt-2');
        $('#button-grid').addClass('active');
    }

    /* Agree to Terms */
    $('body').on('click', '.modal-link', function(e) {
        e.preventDefault();

        var element = this;

        $('#modal-information').remove();

        $.ajax({
            url: $(element).attr('href'),
            dataType: 'html',
            success: function(html) {
                $('body').append(html);

                $('#modal-information').modal('show');
            }
        });
    });

    // GTM select_item - push to dataLayer when product link is clicked
    $(document).on('click', 'a.gtm-product-link', function() {
        var $thumb = $(this).closest('.gtm-product-thumb');
        if ($thumb.length && $thumb.attr('data-gtm-select-item')) {
            try {
                var payload = JSON.parse($thumb.attr('data-gtm-select-item').replace(/&quot;/g, '"'));
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push(payload);
            } catch (e) {}
        }
    });

    // Cookie Policy
    $('#cookie button').on('click', function() {
        var element = this;

        $.ajax({
            url: $(this).val(),
            type: 'get',
            dataType: 'json',
            beforeSend: function() {
                $(element).button('loading');
            },
            complete: function() {
                $(element).button('reset');
            },
            success: function(json) {
                if (json['success']) {
                    $('#cookie').fadeOut(400, function() {
                        $('#cookie').remove();
                    });
                }
            },
            error: function(xhr, ajaxOptions, thrownError) {
                console.log(thrownError + "\r\n" + xhr.statusText + "\r\n" + xhr.responseText);
            }
        });
    });
});

$(document).ready(function () {
    if (document.querySelector('.swiper')) {
        pdEnsureSwiper(function () {});
    }

    if (window._pdSwalNeedsLoad || (window.swalWarningPopupsQueue && window.swalWarningPopupsQueue.length)) {
        pdEnsureSwal(async function () {
            if (!window.swalWarningPopupsQueue || !window.swalWarningPopupsQueue.length) {
                return;
            }

            for (var i = 0; i < window.swalWarningPopupsQueue.length; i++) {
                var ok = await window.swalWarningPopupsQueue[i]();

                if (ok === false) {
                    break;
                }
            }
        });
    }
});
