/* stepSlider(root, options)
   root.step-slider[data-interval][data-label]
   .step-prev, .step-view > .step-track, .step-next, then .step-dots
   options.breakpoints is { minWidth: count }. Missing widths stay 1 / 3 / 5.
   options.dots defaults to true. Pass false to hide the dots. */
(function () {
  if (window.stepSlider) return;

  window.stepSlider = function (root, options) {
    if (!root) return;

    var view = root.querySelector('.step-view');
    var track = root.querySelector('.step-track');
    var prev = root.querySelector('.step-prev');
    var next = root.querySelector('.step-next');
    options = options || {};
    var showDots = options.dots !== false;
    var dotsWrap = root.nextElementSibling;
    if (!view || !track || !prev || !next || (showDots && !dotsWrap)) return;
    if (!showDots && dotsWrap && dotsWrap.classList.contains('step-dots')) {
      dotsWrap.classList.add('is-off');
    }
    var count = track.children.length;
    var index = 0;
    var timer = 0;
    var interval = parseInt(root.getAttribute('data-interval'), 10) || 5000;
    var label = root.getAttribute('data-label') || 'items';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var breakpoints = { 0: 1, 576: 3, 992: 5 };
    if (options.breakpoints) {
      Object.keys(options.breakpoints).forEach(function (key) {
        var value = parseInt(options.breakpoints[key], 10);
        if (value > 0) breakpoints[key] = value;
      });
    }

    function perView() {
      var width = view.clientWidth;
      if (typeof options.perView === 'function') return options.perView(width);
      var shown = 1;
      var best = -1;
      Object.keys(breakpoints).forEach(function (key) {
        var min = parseInt(key, 10);
        if (width >= min && min >= best) {
          best = min;
          shown = breakpoints[key];
        }
      });
      return shown;
    }

    function pages() {
      return Math.max(1, count - perView() + 1);
    }

    function size() {
      var shown = perView();
      var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      var card = (view.clientWidth - gap * (shown - 1)) / shown;
      track.style.setProperty('--card', card + 'px');
      return card + gap;
    }

    function go(nextIndex) {
      var total = pages();
      index = ((nextIndex % total) + total) % total;
      track.style.transform = 'translateX(' + (-index * size()) + 'px)';
      if (!showDots || !dotsWrap) return;
      var dots = dotsWrap.children;
      for (var i = 0; i < dots.length; i++) dots[i].classList.toggle('is-active', i === index);
    }

    function build() {
      var total = pages();
      root.classList.toggle('is-still', total < 2);
      if (!showDots || !dotsWrap) {
        if (index > total - 1) index = 0;
        go(index);
        return;
      }
      dotsWrap.textContent = '';
      for (var i = 0; i < total; i++) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'step-dot';
        button.setAttribute('aria-label', 'Show ' + label + ' ' + (i + 1));
        button.addEventListener('click', (function (dotIndex) {
          return function () {
            go(dotIndex);
            start();
          };
        })(i));
        dotsWrap.appendChild(button);
      }
      if (index > total - 1) index = 0;
      go(index);
    }

    function start() {
      clearInterval(timer);
      if (!reduce && interval > 0 && pages() > 1) timer = setInterval(function () { go(index + 1); }, interval);
    }

    prev.addEventListener('click', function () { go(index - 1); start(); });
    next.addEventListener('click', function () { go(index + 1); start(); });
    root.addEventListener('mouseenter', function () { clearInterval(timer); });
    root.addEventListener('mouseleave', function () { if (!drag) start(); });

    var drag = null;

    view.addEventListener('dragstart', function (e) { e.preventDefault(); });
    view.addEventListener('pointerdown', function (e) {
      if (drag || e.button !== 0 || pages() < 2) return;
      if (e.target.closest('button, input, textarea, select')) return;
      drag = { id: e.pointerId, x: e.clientX, base: -index * size(), moved: false };
      clearInterval(timer);
      document.addEventListener('pointermove', onDrag);
      document.addEventListener('pointerup', endDrag);
      document.addEventListener('pointercancel', endDrag);
    });
    view.addEventListener('click', function (e) {
      if (!view.dataset.dragged) return;
      e.preventDefault();
      e.stopPropagation();
      delete view.dataset.dragged;
    }, true);

    function onDrag(e) {
      if (!drag || e.pointerId !== drag.id) return;
      var dx = e.clientX - drag.x;
      if (!drag.moved) {
        if (Math.abs(dx) < 8) return;
        drag.moved = true;
        track.classList.add('is-dragging');
      }
      track.style.transform = 'translateX(' + (drag.base + dx) + 'px)';
    }

    function endDrag(e) {
      if (!drag || e.pointerId !== drag.id) return;
      var dx = e.clientX - drag.x;
      var moved = drag.moved;
      drag = null;
      document.removeEventListener('pointermove', onDrag);
      document.removeEventListener('pointerup', endDrag);
      document.removeEventListener('pointercancel', endDrag);
      track.classList.remove('is-dragging');
      if (!moved) {
        start();
        return;
      }
      view.dataset.dragged = '1';
      var total = pages();
      go(Math.max(0, Math.min(total - 1, index + Math.round(-dx / size()))));
      start();
    }

    window.addEventListener('resize', build);
    build();
    start();
  };
})();
