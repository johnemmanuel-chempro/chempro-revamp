/* stepSlider(root)
   root.step-slider[data-interval][data-label]
   .step-prev, .step-view > .step-track, .step-next, then .step-dots */
(function () {
  if (window.stepSlider) return;

  window.stepSlider = function (root, options) {
    if (!root) return;

    var view = root.querySelector('.step-view');
    var track = root.querySelector('.step-track');
    var prev = root.querySelector('.step-prev');
    var next = root.querySelector('.step-next');
    var dotsWrap = root.nextElementSibling;
    if (!view || !track || !prev || !next || !dotsWrap) return;

    options = options || {};
    var count = track.children.length;
    var index = 0;
    var timer = 0;
    var interval = parseInt(root.getAttribute('data-interval'), 10) || 5000;
    var label = root.getAttribute('data-label') || 'items';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function perView() {
      var width = view.clientWidth;
      if (options.perView) return options.perView(width);
      if (width < 576) return 1;
      if (width < 992) return 3;
      return 5;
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
      var dots = dotsWrap.children;
      for (var i = 0; i < dots.length; i++) dots[i].classList.toggle('is-active', i === index);
    }

    function build() {
      var total = pages();
      dotsWrap.textContent = '';
      root.classList.toggle('is-still', total < 2);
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
    root.addEventListener('mouseleave', start);

    var startX = 0;
    view.addEventListener('touchstart', function (e) {
      startX = e.changedTouches[0].clientX;
      clearInterval(timer);
    }, { passive: true });
    view.addEventListener('touchend', function (e) {
      var diff = e.changedTouches[0].clientX - startX;
      if (Math.abs(diff) > 40) go(index + (diff < 0 ? 1 : -1));
      start();
    }, { passive: true });

    window.addEventListener('resize', build);
    build();
    start();
  };
})();
