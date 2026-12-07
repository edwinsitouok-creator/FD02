(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const fmt = new Intl.NumberFormat('fr-FR');
  const state = { places: [], map: null, layer: null };

  /* ---------- helpers ---------- */
  function setMsg(el, text) { el.textContent = text || ''; el.hidden = !text; }
  function setLoading(btn, on) {
    btn.disabled = on;
    btn.querySelector('.spinner').hidden = !on;
  }

  // Calls the API with fetch() (no page reload) and turns every failure into a readable Error.
  async function api(path, options = {}) {
    let res;
    try {
      res = await fetch(`api/${path}`, {
        ...options,
        headers: { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json' } : {}) },
      });
    } catch (e) {
      throw new Error('Cannot reach the server. Check your connection and try again.');
    }
    let data = null;
    try { data = await res.json(); } catch (e) { /* not JSON */ }
    if (!res.ok) throw new Error((data && data.error) || `Server error (${res.status}).`);
    if (data === null) throw new Error('Unexpected response from the server.');
    return data;
  }

  function selection() {
    return {
      from: $('origin').value,
      to: $('destination').value,
      type: document.querySelector('input[name="type"]:checked').value,
      period: document.querySelector('input[name="period"]:checked').value,
    };
  }

  function checkRoute(sel) {
    if (!sel.from || !sel.to) return 'Please choose an origin and a destination.';
    if (sel.from === sel.to) return 'Origin and destination must be different.';
    return '';
  }

  function placeById(id) { return state.places.find((p) => String(p.id) === String(id)); }

  /* ---------- places ---------- */
  function fillSelects() {
    for (const id of ['origin', 'destination']) {
      const select = $(id);
      select.innerHTML = '<option value="">Choose a place…</option>';
      for (const p of state.places) {
        const opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = p.name;
        select.appendChild(opt);
      }
    }
  }

  async function loadPlaces() {
    setMsg($('form-error'), '');
    try {
      state.places = (await api('places')).places;
      fillSelects();
    } catch (err) {
      $('origin').innerHTML = '<option value="">Unavailable</option>';
      $('destination').innerHTML = '<option value="">Unavailable</option>';
      setMsg($('form-error'), `Could not load places. ${err.message}`);
    }
  }

  /* ---------- map ---------- */
  function initMap() {
    if (typeof L === 'undefined') return;
    state.map = L.map('map', { scrollWheelZoom: false }).setView([3.8667, 11.5167], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(state.map);
    state.layer = L.layerGroup().addTo(state.map);
  }

  function updateMap() {
    if (!state.map) return;
    state.layer.clearLayers();
    const o = placeById($('origin').value);
    const d = placeById($('destination').value);
    const points = [];
    if (o) {
      points.push([o.latitude, o.longitude]);
      L.circleMarker(points[0], { radius: 9, color: '#17803d', fillColor: '#17803d', fillOpacity: .9 })
        .bindTooltip(`From: ${o.name}`).addTo(state.layer);
    }
    if (d) {
      const p = [d.latitude, d.longitude];
      points.push(p);
      L.circleMarker(p, { radius: 9, color: '#b42318', fillColor: '#b42318', fillOpacity: .9 })
        .bindTooltip(`To: ${d.name}`).addTo(state.layer);
    }
    if (points.length === 2) L.polyline(points, { color: '#1e2a44', weight: 3, dashArray: '6 8' }).addTo(state.layer);
    if (points.length) state.map.fitBounds(points, { padding: [40, 40], maxZoom: 14 });
  }

  /* ---------- estimate ---------- */
  function countUp(el, target) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { el.textContent = fmt.format(target); return; }
    const start = performance.now();
    const duration = 600;
    const step = (now) => {
      const t = Math.min(1, (now - start) / duration);
      el.textContent = fmt.format(Math.round(target * (1 - Math.pow(1 - t, 3))));
      if (t < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }

  function renderResult(d) {
    const community = d.source === 'community';
    $('route').textContent = `${d.origin.name} → ${d.destination.name} · ${d.ride_type === 'place' ? 'shared seat' : 'private ride'} · ${d.period}`;
    countUp($('price'), d.recommended_price);
    $('range').textContent = `${fmt.format(d.range.min)} – ${fmt.format(d.range.max)} FCFA`;
    $('count').textContent = String(d.report_count);
    const badge = $('badge');
    badge.textContent = community ? 'Community price' : 'Estimation';
    badge.className = `badge ${community ? 'community' : 'estimate'}`;
    $('distance').textContent = `${d.distance_km} km straight line`;
    $('note').textContent = d.message;
    $('result-card').hidden = false;
  }

  async function runEstimate() {
    const sel = selection();
    const problem = checkRoute(sel);
    if (problem) { setMsg($('form-error'), problem); return; }
    setMsg($('form-error'), '');
    setLoading($('btn-get'), true);
    try {
      const qs = new URLSearchParams({ from: sel.from, to: sel.to, type: sel.type, period: sel.period });
      renderResult(await api(`estimate?${qs}`));
    } catch (err) {
      $('result-card').hidden = true;
      setMsg($('form-error'), err.message);
    } finally {
      setLoading($('btn-get'), false);
    }
  }

  /* ---------- report ---------- */
  async function submitReport(event) {
    event.preventDefault();
    setMsg($('report-error'), '');
    setMsg($('report-ok'), '');
    const sel = selection();
    const problem = checkRoute(sel);
    if (problem) { setMsg($('report-error'), problem); return; }

    const raw = $('paid').value.trim();
    if (!/^\d+$/.test(raw)) { setMsg($('report-error'), 'Enter the price as a whole number of FCFA.'); return; }
    const price = Number(raw);
    if (price < 100 || price > 10000) { setMsg($('report-error'), 'The price must be between 100 and 10,000 FCFA.'); return; }

    setLoading($('btn-report'), true);
    try {
      const res = await api('reports', {
        method: 'POST',
        body: JSON.stringify({
          origin_id: Number(sel.from), destination_id: Number(sel.to),
          price, ride_type: sel.type, period: sel.period,
        }),
      });
      setMsg($('report-ok'), res.message || 'Thank you!');
      $('paid').value = '';
      await runEstimate(); // refresh the recommendation automatically
    } catch (err) {
      setMsg($('report-error'), err.message);
    } finally {
      setLoading($('btn-report'), false);
    }
  }

  /* ---------- init ---------- */
  function onSelectionChange() {
    $('result-card').hidden = true; // the displayed price no longer matches the selection
    setMsg($('form-error'), '');
    setMsg($('report-error'), '');
    setMsg($('report-ok'), '');
    updateMap();
  }

  function init() {
    const h = new Date().getHours();
    if (h >= 20 || h < 5) $('period-night').checked = true; // default from the clock, user can change it

    $('estimate-form').addEventListener('submit', (e) => { e.preventDefault(); runEstimate(); });
    $('report-form').addEventListener('submit', submitReport);
    for (const id of ['origin', 'destination']) $(id).addEventListener('change', onSelectionChange);
    for (const r of document.querySelectorAll('input[name="type"], input[name="period"]')) r.addEventListener('change', onSelectionChange);
    $('swap').addEventListener('click', () => {
      const a = $('origin').value;
      $('origin').value = $('destination').value;
      $('destination').value = a;
      onSelectionChange();
    });

    initMap();
    loadPlaces();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
