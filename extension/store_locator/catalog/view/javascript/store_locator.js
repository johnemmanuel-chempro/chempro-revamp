(function () {
  var dataEl = document.getElementById('store-locator-data');
  var listEl = document.getElementById('sl-list');
  var mapEl = document.getElementById('sl-map');
  var form = document.getElementById('sl-search');
  var input = document.getElementById('sl-query');
  var statusEl = document.getElementById('sl-status');
  var introEl = document.getElementById('sl-intro');
  var filtersEl = document.getElementById('sl-filters');
  var filtersBtn = document.getElementById('sl-filters-toggle');
  var chipsEl = document.getElementById('sl-chips');

  if (!dataEl || !listEl || !mapEl || !form || !input || !statusEl) {
    return;
  }

  var config = JSON.parse(dataEl.textContent || '{}');
  var stores = config.stores || [];
  var labels = config.labels || {};
  var radius = config.radius || 50;
  var map = null;
  var group = null;
  var road = null;
  var satellite = null;
  var markers = new Map();
  var current = [];
  var selected = 0;
  var origin = null;

  function fmt(template, values) {
    var i = 0;
    return String(template || '').replace(/%s/g, function () {
      var value = values[i];
      i += 1;
      return value == null ? '' : value;
    });
  }

  function countLabel(total) {
    return total === 1 ? labels.store : fmt(labels.stores, [total]);
  }

  function setStatus(text) {
    statusEl.textContent = text || '';
    statusEl.hidden = !text;
  }

  function kmBetween(a, b) {
    var earth = 6371;
    var dLat = (b.lat - a.lat) * Math.PI / 180;
    var dLng = (b.lng - a.lng) * Math.PI / 180;
    var sinLat = Math.sin(dLat / 2);
    var sinLng = Math.sin(dLng / 2);
    var h = sinLat * sinLat + Math.cos(a.lat * Math.PI / 180) * Math.cos(b.lat * Math.PI / 180) * sinLng * sinLng;
    return 2 * earth * Math.asin(Math.min(1, Math.sqrt(h)));
  }

  function kmText(km) {
    return (km < 10 ? km.toFixed(1) : String(Math.round(km))) + ' KM';
  }

  function matches(store, query) {
    var hay = [store.name, store.address, store.suburb, store.state, store.postcode].join(' ').toLowerCase();
    return query.toLowerCase().split(/\s+/).filter(Boolean).every(function (word) {
      return hay.indexOf(word) !== -1;
    });
  }

  function renderChips() {
    if (!chipsEl || !filtersEl) {
      return;
    }

    chipsEl.textContent = '';
    var removeLabel = chipsEl.getAttribute('data-remove') || 'Remove';

    filtersEl.querySelectorAll('input:checked').forEach(function (input) {
      var name = input.parentElement.querySelector('span');
      var chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'sl-active-chip';
      chip.textContent = name ? name.textContent : input.value;
      chip.setAttribute('aria-label', removeLabel + ' ' + chip.textContent);

      var mark = document.createElement('span');
      mark.setAttribute('aria-hidden', 'true');
      mark.textContent = '×';
      chip.appendChild(mark);
      chip.addEventListener('click', function () {
        input.checked = false;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
      chipsEl.appendChild(chip);
    });
  }

  function chosenServices() {
    if (!filtersEl) {
      return [];
    }
    return Array.prototype.map.call(filtersEl.querySelectorAll('input:checked'), function (input) {
      return input.value;
    });
  }

  function allows(store) {
    var wanted = chosenServices();
    if (!wanted.length) {
      return true;
    }
    var have = (store.services || []).map(String);
    return wanted.some(function (code) {
      return have.indexOf(String(code)) !== -1;
    });
  }

  function located(store) {
    return isFinite(store.lat) && isFinite(store.lng) && !(store.lat === 0 && store.lng === 0);
  }

  function numberIcon(number, active) {
    return L.divIcon({
      className: 'sl-num-pin' + (active ? ' is-active' : ''),
      html: '<span><b>' + number + '</b></span>',
      iconSize: [32, 32],
      iconAnchor: [16, 32],
      popupAnchor: [0, -42]
    });
  }

  function balloon(store) {
    var wrap = document.createElement('div');
    wrap.className = 'sl-balloon';
    var name = document.createElement('strong');
    name.textContent = store.name || '';
    wrap.appendChild(name);
    if (store.href) {
      var view = document.createElement('a');
      view.className = 'sl-view';
      view.href = store.href;
      view.textContent = labels.view || 'View store';
      wrap.appendChild(view);
    }
    return wrap;
  }

  function renderList(list) {
    listEl.textContent = '';
    list.forEach(function (store, index) {
      var item = document.createElement('article');
      item.className = 'sl-card' + (store.id === selected ? ' is-active' : '');
      item.setAttribute('role', 'listitem');

      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'sl-card-main';

      var num = document.createElement('span');
      num.className = 'sl-badge';
      num.textContent = String(index + 1);

      var name = document.createElement('span');
      name.className = 'sl-card-name';
      name.textContent = store.name;

      var distance = document.createElement('span');
      distance.className = 'sl-card-km';
      distance.textContent = store.kmText || '';

      button.appendChild(num);
      button.appendChild(name);
      button.appendChild(distance);
      button.addEventListener('click', function () {
        select(store.id, true);
      });
      item.appendChild(button);

      if (store.id === selected) {
        var more = document.createElement('div');
        more.className = 'sl-card-more';

        var address = document.createElement('p');
        address.textContent = store.address || '';
        more.appendChild(address);

        if (store.phone) {
          var phone = document.createElement('a');
          phone.href = 'tel:' + String(store.phone).replace(/[^\d+]/g, '');
          phone.textContent = store.phone;
          more.appendChild(phone);
        }

        if (store.href) {
          var view = document.createElement('a');
          view.className = 'sl-view';
          view.href = store.href;
          view.textContent = labels.view || 'View store';
          more.appendChild(view);
        }

        item.appendChild(more);
      }

      listEl.appendChild(item);
    });
  }

  function paintMarkers() {
    current.forEach(function (store, index) {
      var marker = markers.get(store.id);
      if (marker) {
        marker.setIcon(numberIcon(index + 1, store.id === selected));
      }
    });
  }

  function drawMarkers(list, fit) {
    if (!group) {
      return;
    }

    group.clearLayers();
    markers.clear();

    list.forEach(function (store, index) {
      if (!located(store)) {
        return;
      }
      var marker = L.marker([store.lat, store.lng], {
        icon: numberIcon(index + 1, store.id === selected),
        title: store.name,
        zIndexOffset: store.id === selected ? 500 : 0
      });
      marker.bindPopup(balloon(store), {
        className: 'sl-balloon-popup',
        closeButton: false,
        minWidth: 220,
        maxWidth: 280,
        autoPanPaddingTopLeft: window.innerWidth < 768 ? [16, 16] : [420, 16],
        autoPanPaddingBottomRight: [16, 24]
      });
      marker.on('click', function () {
        select(store.id, false);
        marker.openPopup();
      });
      markers.set(store.id, marker);
      group.addLayer(marker);
    });

    if (!fit || !markers.size) {
      return;
    }

    var narrow = window.innerWidth < 768;
    if (markers.size === 1) {
      var only = group.getLayers()[0].getLatLng();
      map.setView(only, 14);
      nudge(only);
    } else {
      map.fitBounds(group.getBounds(), {
        paddingTopLeft: narrow ? [24, 280] : [440, 48],
        paddingBottomRight: narrow ? [24, 48] : [48, 48],
        maxZoom: 13
      });
    }
  }

  function nudge(latlng) {
    if (window.innerWidth < 768) {
      return;
    }
    var point = map.project(latlng);
    point.x -= 160;
    map.panTo(map.unproject(point), { animate: false });
  }

  function show(list, message, fit) {
    current = list.filter(allows);
    if (introEl) {
      introEl.hidden = true;
    }
    if (!current.length) {
      selected = 0;
      renderList([]);
      drawMarkers([], false);
      setStatus(labels.empty);
      return;
    }
    if (!current.some(function (store) { return store.id === selected; })) {
      selected = current[0].id;
    }
    renderList(current);
    setStatus(message);
    drawMarkers(current, fit);
  }

  function reset() {
    origin = null;
    selected = 0;
    current = [];
    if (introEl) {
      introEl.hidden = false;
    }
    listEl.textContent = '';
    setStatus('');
    renderChips();
    if (!map) {
      return;
    }
    var pins = stores.filter(located);
    drawMarkers(pins, true);
    if (!pins.length) {
      map.setView([-27.7, 153.2], 9);
    }
  }

  function select(id, fromList) {
    selected = id;
    renderList(current);
    paintMarkers();
    var marker = markers.get(id);
    if (marker) {
      marker.setZIndexOffset(500);
      if (map.getZoom() < 12) {
        map.setView(marker.getLatLng(), 13, { animate: false });
      }
      nudge(marker.getLatLng());
    }
    if (!fromList) {
      var card = listEl.querySelector('.sl-card.is-active');
      if (card) {
        card.scrollIntoView({ block: 'nearest' });
      }
    }
  }

  function rank(point) {
    return stores.filter(allows).map(function (store) {
      var copy = Object.assign({}, store);
      if (located(store)) {
        copy.km = kmBetween(point, store);
        copy.kmText = kmText(copy.km);
      } else {
        copy.km = Infinity;
        copy.kmText = '';
      }
      return copy;
    }).sort(function (a, b) {
      return a.km - b.km;
    });
  }

  function showByDistance(point) {
    origin = point;
    var ranked = rank(point).filter(allows);
    var within = ranked.filter(function (store) {
      return store.km <= radius;
    });
    var list = within.length ? within : ranked.slice(0, 5);
    var message = within.length ? fmt(labels.around, [countLabel(list.length)]) : labels.closest;
    show(list, message, true);
  }

  function showMatches(query) {
    origin = null;
    var matched = stores.filter(function (store) {
      return allows(store) && matches(store, query);
    }).map(function (store) {
      var copy = Object.assign({}, store);
      copy.kmText = '';
      return copy;
    });
    show(matched, matched.length ? fmt(labels.match, [countLabel(matched.length), query]) : labels.empty, true);
  }

  function geocode(query) {
    setStatus(labels.searching);
    fetch(config.geocode + (config.geocode.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(query), { credentials: 'same-origin' })
      .then(function (response) { return response.json(); })
      .then(function (json) {
        if (!json || !json.lat) {
          showMatches(query);
          return;
        }
        showByDistance({ lat: json.lat, lng: json.lng });
      })
      .catch(function () {
        showMatches(query);
      });
  }

  function applyFilters() {
    renderChips();
    var query = input.value.trim();
    if (origin) {
      showByDistance(origin);
      return;
    }
    if (query) {
      showMatches(query);
      return;
    }
    if (chosenServices().length) {
      show(stores.filter(allows).map(function (store) {
        var copy = Object.assign({}, store);
        copy.kmText = '';
        return copy;
      }), countLabel(stores.filter(allows).length), true);
      return;
    }
    reset();
  }

  if (filtersBtn && filtersEl) {
    filtersBtn.addEventListener('click', function () {
      var open = filtersEl.hidden;
      filtersEl.hidden = !open;
      filtersBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      filtersBtn.classList.toggle('is-open', open);
    });
    filtersEl.addEventListener('change', applyFilters);
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var query = input.value.trim();
    if (!query) {
      if (chosenServices().length) {
        applyFilters();
      } else {
        reset();
      }
      return;
    }
    geocode(query);
  });

  input.addEventListener('input', function () {
    if (input.value.trim()) {
      return;
    }
    if (chosenServices().length) {
      applyFilters();
    } else {
      reset();
    }
  });

  if (!window.L) {
    mapEl.textContent = 'The map could not be loaded.';
    return;
  }

  map = L.map(mapEl, { scrollWheelZoom: true, zoomControl: false });
  L.control.zoom({ position: 'bottomleft' }).addTo(map);
  road = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19
  });
  satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    attribution: 'Tiles &copy; Esri',
    maxZoom: 19
  });
  road.addTo(map);
  if (map.attributionControl) {
    map.attributionControl.setPosition('bottomleft');
  }
  group = L.featureGroup().addTo(map);
  reset();

  document.querySelectorAll('.sl-basemap button').forEach(function (button) {
    button.addEventListener('click', function () {
      var useSatellite = button.getAttribute('data-layer') === 'satellite';
      if (useSatellite) {
        map.removeLayer(road);
        satellite.addTo(map);
      } else {
        map.removeLayer(satellite);
        road.addTo(map);
      }
      document.querySelectorAll('.sl-basemap button').forEach(function (other) {
        other.classList.toggle('is-active', other === button);
      });
    });
  });

  var params = new URLSearchParams(window.location.search);
  var service = params.get('service');
  if (service && /^\d+$/.test(service) && filtersEl) {
    var box = filtersEl.querySelector('input[value="' + service + '"]');
    if (box) {
      box.checked = true;
      renderChips();
    }
  }
  var preset = params.get('q');
  if (preset) {
    input.value = preset;
    geocode(preset);
  } else if (chosenServices().length) {
    applyFilters();
  }

  requestAnimationFrame(function () {
    map.invalidateSize();
  });
  window.addEventListener('resize', function () {
    map.invalidateSize();
  });
})();
