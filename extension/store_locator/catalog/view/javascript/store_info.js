(function () {
  var root = document.getElementById('store-info');
  var form = document.getElementById('form-store');

  if (!root || !form) {
    return;
  }

  var first = document.getElementById('store-first');
  var last = document.getElementById('store-last');
  var name = document.getElementById('input-name');
  var enquiry = document.getElementById('input-enquiry');

  function syncName() {
    name.value = (first.value.trim() + ' ' + last.value.trim()).trim();
  }

  first.addEventListener('input', syncName);
  last.addEventListener('input', syncName);

  form.addEventListener('submit', function () {
    syncName();
    var prefix = 'Store: ' + (form.getAttribute('data-store') || '') + '\n';

    if (enquiry.value.indexOf(prefix) !== 0) {
      enquiry.value = prefix + enquiry.value;
    }
  }, true);

  root.querySelectorAll('[data-service]').forEach(function (button) {
    button.addEventListener('click', function () {
      enquiry.value = 'I would like to book: ' + (button.getAttribute('data-service') || '');
      form.scrollIntoView({ behavior: 'smooth', block: 'center' });
      enquiry.focus();
    });
  });
})();
