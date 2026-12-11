(function () {
  var el = document.getElementById('sl-detail-map');

  if (!el || !window.L) {
    return;
  }

  var lat = parseFloat(el.dataset.lat);
  var lng = parseFloat(el.dataset.lng);

  if (!isFinite(lat) || !isFinite(lng)) {
    return;
  }

  var map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 15);

  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19
  }).addTo(map);

  L.marker([lat, lng], {
    icon: L.divIcon({
      className: 'sl-pin-wrap',
      html: '<svg width="28" height="36" viewBox="0 0 28 36" aria-hidden="true"><path d="M14 0C6.3 0 0 6.3 0 14c0 10.5 14 22 14 22s14-11.5 14-22C28 6.3 21.7 0 14 0z" fill="#0099D8"/><circle cx="14" cy="14" r="5.5" fill="#fff"/></svg>',
      iconSize: [28, 36],
      iconAnchor: [14, 36]
    })
  }).addTo(map);

  requestAnimationFrame(function () {
    map.invalidateSize();
  });
})();
