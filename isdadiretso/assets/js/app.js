/* =====================================================================
   File: assets/js/app.js
   Shared front-end behaviour. All data changes go through the JSON API
   (fetch) with the CSRF token from <meta name="csrf-token">.

   Declarative helpers used by the views:
     <form data-api="POST v1/cart/items" data-reload data-redirect="...">
     <button data-api="PATCH v1/orders/5/status" data-body='{"status":"preparing"}'
             data-confirm="Are you sure?" data-prompt="Reason" data-reload>
     <button data-modal-open="modal-id">   <button data-modal-close>
   ===================================================================== */
(function () {
  'use strict';

  const API_BASE = document.querySelector('meta[name="api-base"]')?.content || 'api/index.php/';
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

  // ------------------------------------------------------------ API client
  async function api(method, path, body) {
    const opts = { method, headers: { 'X-CSRF-Token': csrf(), 'Accept': 'application/json' }, credentials: 'same-origin' };
    if (body instanceof FormData) {
      opts.body = body;
    } else if (body !== undefined && method !== 'GET') {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    let res, json;
    try {
      res = await fetch(API_BASE + path.replace(/^\//, ''), opts);
      json = await res.json();
    } catch (e) {
      throw { message: 'Network error. Please check your connection and try again.', errors: {} };
    }
    if (!res.ok || !json.success) {
      throw { status: res.status, message: json?.message || 'Request failed.', errors: json?.errors || {} };
    }
    if (json.data && json.data.csrf_token) {
      document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', json.data.csrf_token);
    }
    return json;
  }

  // ------------------------------------------------------------ Toasts
  function toast(message, type = 'info', ms = 4200) {
    let stack = document.querySelector('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      stack.setAttribute('role', 'status');
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }
    const t = document.createElement('div');
    t.className = 'toast ' + type;
    t.textContent = message;
    stack.appendChild(t);
    setTimeout(() => t.remove(), ms);
  }

  // Keep messages across a redirect/reload
  function flashNext(message, type) {
    try { sessionStorage.setItem('flash', JSON.stringify({ message, type })); } catch (e) { /* storage may be blocked */ }
  }
  try {
    const f = JSON.parse(sessionStorage.getItem('flash') || 'null');
    if (f) { sessionStorage.removeItem('flash'); setTimeout(() => toast(f.message, f.type), 150); }
  } catch (e) { /* ignore */ }

  // ------------------------------------------------------------ Field errors
  function clearErrors(form) {
    form.querySelectorAll('.field-error').forEach(el => el.remove());
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelector('.form-alert')?.remove();
  }
  function showErrors(form, err) {
    clearErrors(form);
    let firstField = null;
    Object.entries(err.errors || {}).forEach(([name, msg]) => {
      const input = form.querySelector(`[name="${CSS.escape(name)}"]`);
      if (input && input.type !== 'hidden') {
        input.classList.add('is-invalid');
        const p = document.createElement('div');
        p.className = 'field-error';
        p.textContent = msg;
        const host = input.closest('.field') || input.parentElement;
        host.appendChild(p);
        firstField = firstField || input;
      } else {
        addFormAlert(form, msg);
      }
    });
    if (!Object.keys(err.errors || {}).length || !firstField) {
      addFormAlert(form, err.message);
    }
    firstField?.focus();
  }
  function addFormAlert(form, msg) {
    let a = form.querySelector('.form-alert');
    if (!a) {
      a = document.createElement('div');
      a.className = 'alert alert-error form-alert';
      form.prepend(a);
    }
    a.textContent = msg;
  }

  // ------------------------------------------------------------ Form serialisation
  function serialize(form) {
    const hasFile = [...form.querySelectorAll('input[type=file]')].some(i => i.files.length);
    if (hasFile || form.enctype === 'multipart/form-data') {
      const fd = new FormData(form);
      form.querySelectorAll('input[type=checkbox]').forEach(cb => { if (!cb.checked) fd.set(cb.name, '0'); else fd.set(cb.name, '1'); });
      return fd;
    }
    const data = {};
    new FormData(form).forEach((v, k) => { if (!(v instanceof File)) data[k] = v; });
    form.querySelectorAll('input[type=checkbox]').forEach(cb => { if (cb.name) data[cb.name] = cb.checked; });
    delete data._csrf;
    return data;
  }

  function setLoading(btn, on) {
    if (!btn) return;
    btn.disabled = on;
    btn.classList.toggle('is-loading', on);
  }

  function afterSuccess(el, json) {
    const msg = json.message && json.message !== 'OK' ? json.message : null;
    const redirect = el.dataset.redirect || json.data?.redirect;
    if (el.dataset.reload !== undefined || redirect) {
      if (msg) flashNext(msg, 'success');
      if (redirect && el.dataset.reload === undefined) window.location.href = redirect;
      else window.location.reload();
      return;
    }
    if (msg) toast(msg, 'success');
    el.dispatchEvent(new CustomEvent('api:success', { detail: json, bubbles: true }));
  }

  // ------------------------------------------------------------ data-api forms
  document.addEventListener('submit', async (ev) => {
    const form = ev.target.closest('form[data-api]');
    if (!form) return;
    ev.preventDefault();
    if (form.dataset.confirm && !(await confirmBox(form.dataset.confirm))) return;
    const [method, path] = form.dataset.api.split(' ');
    const btn = ev.submitter || form.querySelector('[type=submit]');
    setLoading(btn, true);
    clearErrors(form);
    try {
      const json = await api(method, path, serialize(form));
      if (form.dataset.reset !== undefined) form.reset();
      afterSuccess(form, json);
    } catch (err) {
      showErrors(form, err);
      toast(err.message, 'error');
    } finally {
      setLoading(btn, false);
    }
  });

  // ------------------------------------------------------------ data-api buttons
  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('button[data-api], a[data-api]');
    if (!btn || btn.closest('form[data-api]') && btn.type === 'submit') return;
    ev.preventDefault();
    let body = {};
    try { body = btn.dataset.body ? JSON.parse(btn.dataset.body) : {}; } catch (e) { body = {}; }
    if (btn.dataset.confirm && !(await confirmBox(btn.dataset.confirm))) return;
    if (btn.dataset.prompt) {
      const note = await promptBox(btn.dataset.prompt, btn.dataset.promptRequired !== undefined);
      if (note === null) return;
      body[btn.dataset.promptField || 'note'] = note;
    }
    const [method, path] = btn.dataset.api.split(' ');
    setLoading(btn, true);
    try {
      const json = await api(method, path, method === 'GET' ? undefined : body);
      afterSuccess(btn, json);
    } catch (err) {
      toast(err.message + (err.errors ? ' ' + Object.values(err.errors).join(' ') : ''), 'error', 6000);
    } finally {
      setLoading(btn, false);
    }
  });

  // ------------------------------------------------------------ Modals
  function openModal(id) {
    const m = document.getElementById(id);
    if (!m) return;
    m.classList.add('open');
    m.querySelector('input:not([type=hidden]), select, textarea')?.focus();
  }
  function closeModal(m) { m?.classList.remove('open'); }
  document.addEventListener('click', (ev) => {
    const opener = ev.target.closest('[data-modal-open]');
    if (opener) { ev.preventDefault(); openModal(opener.dataset.modalOpen); opener.dispatchEvent(new CustomEvent('modal:open', { bubbles: true })); }
    if (ev.target.closest('[data-modal-close]')) closeModal(ev.target.closest('.modal'));
    if (ev.target.classList?.contains('modal')) closeModal(ev.target);
  });
  document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') document.querySelectorAll('.modal.open').forEach(closeModal); });

  // Small confirm / prompt dialogs (no blocking browser dialogs)
  function dialog({ title, input, required }) {
    return new Promise((resolve) => {
      const wrap = document.createElement('div');
      wrap.className = 'modal open';
      wrap.innerHTML = `<div class="modal-dialog" role="dialog" aria-modal="true"><div class="modal-body">
        <h3 class="mb-2"></h3>${input ? '<textarea class="input" rows="3" placeholder="Type here..."></textarea>' : ''}
        </div><div class="modal-foot"><button class="btn btn-ghost" data-x>Cancel</button><button class="btn btn-primary" data-ok>Confirm</button></div></div>`;
      wrap.querySelector('h3').textContent = title;
      document.body.appendChild(wrap);
      const ta = wrap.querySelector('textarea');
      (ta || wrap.querySelector('[data-ok]')).focus();
      const done = (v) => { wrap.remove(); resolve(v); };
      wrap.querySelector('[data-x]').onclick = () => done(input ? null : false);
      wrap.querySelector('[data-ok]').onclick = () => {
        if (ta && required && !ta.value.trim()) { ta.classList.add('is-invalid'); ta.focus(); return; }
        done(input ? ta.value.trim() : true);
      };
      wrap.addEventListener('click', (e) => { if (e.target === wrap) done(input ? null : false); });
    });
  }
  const confirmBox = (title) => dialog({ title });
  const promptBox = (title, required) => dialog({ title, input: true, required });

  // Contact dialog: works on desktop too (tel:/sms: links are unreliable there),
  // so the number is shown with Call / Message / Copy actions.
  function contactDialog(name, phone) {
    const digits = String(phone || '').replace(/[^\d+]/g, '');
    if (!digits) { toast('No contact number is available for this account.', 'error'); return; }
    const wrap = document.createElement('div');
    wrap.className = 'modal open';
    wrap.innerHTML = `<div class="modal-dialog" role="dialog" aria-modal="true"><div class="modal-body">
      <h3 class="mb-1"></h3><p class="tiny muted mb-2"></p>
      <p class="mb-2" style="font:700 1.15rem var(--font);letter-spacing:.02em"></p>
      </div><div class="modal-foot"></div></div>`;
    wrap.querySelector('h3').textContent = 'Contact ' + name;
    wrap.querySelector('.tiny').textContent = 'Reach them about this pre-order:';
    wrap.querySelector('.mb-2[style]').textContent = phone;
    const foot = wrap.querySelector('.modal-foot');
    const call = document.createElement('a');
    call.className = 'btn btn-primary'; call.href = 'tel:' + digits; call.textContent = 'Call';
    const sms = document.createElement('a');
    sms.className = 'btn btn-outline'; sms.href = 'sms:' + digits; sms.textContent = 'Message';
    const copy = document.createElement('button');
    copy.type = 'button'; copy.className = 'btn btn-ghost'; copy.textContent = 'Copy number';
    copy.onclick = async () => {
      try { await navigator.clipboard.writeText(phone); toast('Number copied.', 'success', 2000); }
      catch (e) { toast('Copy failed — the number is ' + phone, 'error', 5000); }
    };
    const close = document.createElement('button');
    close.type = 'button'; close.className = 'btn btn-ghost'; close.textContent = 'Close';
    const done = () => wrap.remove();
    close.onclick = done;
    wrap.addEventListener('click', (e) => { if (e.target === wrap) done(); });
    foot.append(call, sms, copy, close);
    document.body.appendChild(wrap);
    call.focus();
  }
  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-contact]');
    if (!btn) return;
    ev.preventDefault();
    contactDialog(btn.dataset.contact || 'this account', btn.dataset.phone || '');
  });

  // ------------------------------------------------------------ Menus & navigation
  document.addEventListener('click', (ev) => {
    const t = ev.target.closest('[data-toggle]');
    if (t) {
      ev.preventDefault();
      document.querySelector(t.dataset.toggle)?.classList.toggle('open');
      return;
    }
    document.querySelectorAll('.dropdown.open').forEach(d => { if (!d.parentElement.contains(ev.target)) d.classList.remove('open'); });
  });

  // ------------------------------------------------------------ Quantity controls
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('.qty-control button');
    if (!b) return;
    const input = b.parentElement.querySelector('input');
    const step = parseFloat(input.step) || 1;
    const min = parseFloat(input.min) || step;
    const max = parseFloat(input.max) || 9999;
    let v = (parseFloat(input.value) || 0) + (b.dataset.dir === 'up' ? step : -step);
    v = Math.min(max, Math.max(min, Math.round(v * 100) / 100));
    input.value = v;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  // ------------------------------------------------------------ Gallery
  document.addEventListener('click', (ev) => {
    const th = ev.target.closest('.gallery-thumbs button');
    if (!th) return;
    document.querySelector('.gallery-main img').src = th.dataset.src;
    th.parentElement.querySelectorAll('button').forEach(b => b.classList.toggle('active', b === th));
  });

  // ------------------------------------------------------------ Maps (Leaflet + OpenStreetMap, optional)
  // Needs internet for map tiles. Without it the page shows a text fallback and
  // addresses are still located by the server-side maps adapter.
  function initMaps() {
    document.querySelectorAll('[data-map]').forEach((el) => {
      if (el.dataset.ready) return;
      if (!window.L) { if (!el.children.length) el.innerHTML = '<span class="map-fallback">Map preview needs an internet connection. The typed address is still used.</span>'; return; }
      el.dataset.ready = '1';
      el.innerHTML = '';
      const lat = parseFloat(el.dataset.lat) || 6.9551;
      const lng = parseFloat(el.dataset.lng) || 126.2166;
      const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], el.dataset.lat ? 14 : 12);
      const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
      let tileWarned = false;
      tiles.on('tileerror', () => {
        if (tileWarned) return;
        tileWarned = true;
        if (el.querySelector('.map-offline-note')) return;
        const note = document.createElement('div');
        note.className = 'map-offline-note';
        note.textContent = 'Map tiles are offline right now — your typed address is still used for the delivery fee.';
        el.appendChild(note);
      });
      el._map = map;
      let marker = el.dataset.lat ? L.marker([lat, lng]).addTo(map) : null;
      if (marker && el.dataset.destLabel) marker.bindTooltip(el.dataset.destLabel);
      if (el.dataset.lat2) { L.circleMarker([parseFloat(el.dataset.lat2), parseFloat(el.dataset.lng2)], { color: '#ff6b4a' }).addTo(map).bindTooltip('Seller pickup'); }
      if (el.dataset.pick) {
        const latIn = document.querySelector(el.dataset.pick + '-lat');
        const lngIn = document.querySelector(el.dataset.pick + '-lng');
        map.on('click', (e) => {
          if (!latIn || !lngIn) return;
          if (marker) marker.setLatLng(e.latlng); else marker = L.marker(e.latlng).addTo(map);
          latIn.value = e.latlng.lat.toFixed(7); lngIn.value = e.latlng.lng.toFixed(7);
          latIn.dispatchEvent(new Event('change', { bubbles: true }));
          toast('Location pinned on the map.', 'success', 2000);
        });
        el._setPoint = (la, ln) => { map.setView([la, ln], 14); if (marker) marker.setLatLng([la, ln]); else marker = L.marker([la, ln]).addTo(map); };
      }
      setTimeout(() => map.invalidateSize(), 200);
    });
  }
  window.addEventListener('load', () => { initMaps(); initLive(); });
  document.addEventListener('modal:open', () => setTimeout(initMaps, 50));

  // ------------------------------------------------------------ Live rider tracking
  // Rider page: GPS (navigator.geolocation) -> shown on the rider's map and, when the rider ticks
  //   "share", posted to POST v1/deliveries/{id}/location every few seconds.
  // Customer order page: polls GET v1/orders/{id}/tracking and moves the rider marker.
  // Browsers only allow GPS on https:// pages or on localhost.
  const SVG = {
    truck: '<svg viewBox="0 0 24 24"><path d="M1 4h13v11H1zM14 8h4l4 4v3h-8z"/><circle cx="5.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/></svg>',
    me: '<svg viewBox="0 0 24 24"><path d="M12 2l7 19-7-4-7 4z"/></svg>',
  };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const livePin = (kind) => L.divIcon({ className: 'live-pin ' + kind, html: '<span>' + (kind === 'me' ? SVG.me : SVG.truck) + '</span>', iconSize: [34, 34], iconAnchor: [17, 17] });
  const kmText = (km) => km < 1 ? Math.max(10, Math.round(km * 100) * 10) + ' m' : km.toFixed(1) + ' km';
  const etaText = (km) => { const m = Math.max(1, Math.round(km / 25 * 60)); return m < 60 ? m + ' min' : Math.floor(m / 60) + ' h ' + (m % 60) + ' min'; };
  const agoText = (s) => s < 10 ? 'just now' : s < 60 ? s + ' s ago' : Math.round(s / 60) + ' min ago';

  function initLive() {
    if (!window.L) return;
    document.querySelectorAll('[data-rider-delivery]').forEach(initRiderMap);
    document.querySelectorAll('[data-track-order]').forEach(initCustomerMap);
  }

  function initCustomerMap(el) {
    const map = el._map;
    if (!map || el.dataset.liveReady) return;
    el.dataset.liveReady = '1';
    const dest = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
    const statusEl = document.getElementById('live-status'), dot = document.getElementById('live-dot'),
          chip = document.getElementById('live-chip-text'), recenter = document.getElementById('live-recenter');
    let rider = null, line = null, fitted = false, lastStatus = el.dataset.status, timer = null;
    const say = (html, live) => { statusEl.innerHTML = html; dot.classList.toggle('off', !live); chip.textContent = live ? 'Live' : 'Not live'; };
    const fit = () => { if (rider) map.fitBounds(L.latLngBounds([rider.getLatLng(), dest]), { padding: [50, 50], maxZoom: 16 }); };
    recenter.addEventListener('click', fit);

    function render(t) {
      if (t.delivery_status !== lastStatus) {   // picked up / delivered / failed: reload the page once so the timeline updates too
        lastStatus = t.delivery_status;
        toast('Delivery update: ' + t.delivery_status.replace(/_/g, ' ') + '.', 'success', 1800);
        setTimeout(() => location.reload(), 1500);
        return;
      }
      const r = t.rider;
      if (t.tracking_active && r && r.fresh) {
        const ll = [r.lat, r.lng];
        if (!rider) rider = L.marker(ll, { icon: livePin('rider'), zIndexOffset: 1000 }).addTo(map).bindTooltip('Rider: ' + r.name);
        else rider.setLatLng(ll);
        if (line) line.setLatLngs([ll, dest]); else line = L.polyline([ll, dest], { color: '#1f5f9f', weight: 4, opacity: .75, dashArray: '8 8' }).addTo(map);
        if (!fitted) { fitted = true; fit(); }
        recenter.hidden = false;
        say('<b>' + esc(r.name) + '</b> is on the way · <b>' + kmText(t.distance_km) + '</b> away · about <b>' + etaText(t.distance_km) + '</b> <span class="muted">(updated ' + agoText(r.age_seconds) + ')</span>', true);
      } else if (t.tracking_active) {
        if (rider) { map.removeLayer(rider); rider = null; }
        if (line) { map.removeLayer(line); line = null; }
        recenter.hidden = true;
        say('Your order has been picked up' + (r ? ' by <b>' + esc(r.name) + '</b>' : '') + '. Waiting for the rider’s live location…', false);
      } else if (t.delivery_status === 'delivered') {
        say('Delivered. Thank you for supporting local fisherfolk!', false); stop();
      } else if (t.delivery_status === 'failed') {
        say('The delivery attempt failed. The team will contact you about a new schedule.', false); stop();
      } else {
        say(r ? '<b>' + esc(r.name) + '</b> is assigned to this order. Live tracking starts once it is picked up.' : 'A rider will be assigned soon.', false);
      }
    }
    async function poll() {
      if (document.hidden) return;
      try { render((await api('GET', 'v1/orders/' + el.dataset.trackOrder + '/tracking')).data); }
      catch (e) { say('Reconnecting to live tracking…', false); }
    }
    function stop() { clearInterval(timer); timer = null; }
    poll();
    timer = setInterval(poll, 5000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
  }

  function initRiderMap(el) {
    const map = el._map;
    const panel = document.getElementById('rider-live');
    if (!map || !panel || el.dataset.liveReady) return;
    el.dataset.liveReady = '1';
    const id = el.dataset.riderDelivery;
    const dest = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
    const statusEl = document.getElementById('rl-status'), dot = document.getElementById('rl-dot'),
          startBtn = document.getElementById('rl-start'), shareBox = document.getElementById('rl-share'),
          demoBtn = document.getElementById('rl-demo'), demoLabel = demoBtn.querySelector('span');
    const canShare = panel.dataset.canShare === '1';
    const key = 'isda_share_' + id;
    let me = null, line = null, watchId = null, fitted = false, lastPost = 0, demoTimer = null, here = null;
    const say = (html, live) => { statusEl.innerHTML = html; dot.classList.toggle('off', !live); };
    const store = { get: () => { try { return localStorage.getItem(key) === '1'; } catch (e) { return false; } },
                    set: (v) => { try { localStorage.setItem(key, v ? '1' : '0'); } catch (e) { /* private mode */ } } };

    function setMe(lat, lng, acc) {
      here = [lat, lng];
      if (!me) me = L.marker(here, { icon: livePin('me'), zIndexOffset: 1000 }).addTo(map).bindTooltip('You');
      else me.setLatLng(here);
      if (line) line.setLatLngs([here, dest]); else line = L.polyline([here, dest], { color: '#15803d', weight: 4, opacity: .8, dashArray: '8 8' }).addTo(map);
      if (!fitted) { fitted = true; map.fitBounds(L.latLngBounds([here, dest]), { padding: [50, 50], maxZoom: 16 }); }
      const km = map.distance(here, dest) / 1000;
      const shared = shareBox.checked && canShare;
      say('<b>' + kmText(km) + '</b> to the customer · about <b>' + etaText(km) + '</b>' + (shared ? ' · <span style="color:var(--green-700)">sharing live location ✓</span>' : ''), true);
      if (shared) post(lat, lng, acc);
    }

    async function post(lat, lng, acc) {
      const now = Date.now();
      if (now - lastPost < 4500) return;
      lastPost = now;
      try { await api('POST', 'v1/deliveries/' + id + '/location', { latitude: lat, longitude: lng, accuracy: acc }); }
      catch (e) {
        if (e.status === 409 || e.status === 403) { shareBox.checked = false; store.set(false); toast(e.message, 'error', 5000); }
      }
    }

    function startWatch() {
      if (watchId !== null) return;
      if (!('geolocation' in navigator)) { say('This device cannot provide a GPS location.', false); return; }
      if (!window.isSecureContext) { say('Live location only works on <b>https://</b> or <b>localhost</b>. Open the site over HTTPS on this phone.', false); return; }
      say('Finding your location…', false);
      watchId = navigator.geolocation.watchPosition(
        (p) => setMe(p.coords.latitude, p.coords.longitude, p.coords.accuracy),
        (err) => { watchId = null; say(err.code === 1 ? 'Location permission was denied. Allow location for this site in the browser, then try again.' : 'Could not get your location. Move to an open area and try again.', false); },
        { enableHighAccuracy: true, maximumAge: 3000, timeout: 20000 });
      startBtn.hidden = true;
    }
    function stopWatch() { if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; } }

    startBtn.addEventListener('click', startWatch);
    shareBox.checked = canShare && store.get();
    shareBox.addEventListener('change', () => {
      store.set(shareBox.checked);
      if (shareBox.checked) {
        startWatch();
        if (here) { lastPost = 0; post(here[0], here[1], null); }
        toast('The customer can now see where you are.', 'success', 2500);
      } else toast('Live location sharing stopped.', 'success', 2000);
      if (here) setMe(here[0], here[1], null);
    });
    if (shareBox.checked) startWatch();

    // Demo: walk a test rider from the seller (or ~1.5 km away) to the customer so tracking can be shown without GPS.
    demoBtn.addEventListener('click', () => {
      if (demoTimer) { clearInterval(demoTimer); demoTimer = null; demoLabel.textContent = 'Demo ride (no GPS)'; return; }
      if (!canShare) { toast('Mark the order as picked up first, then start the demo ride.', 'error', 4000); return; }
      stopWatch();
      shareBox.checked = true; store.set(true);
      const start = el.dataset.lat2 ? [parseFloat(el.dataset.lat2), parseFloat(el.dataset.lng2)] : [dest[0] + 0.012, dest[1] - 0.012];
      const steps = 60; let i = 0;
      demoLabel.textContent = 'Stop demo ride';
      demoTimer = setInterval(() => {
        i = Math.min(steps, i + 1);
        lastPost = 0;
        setMe(start[0] + (dest[0] - start[0]) * i / steps, start[1] + (dest[1] - start[1]) * i / steps, 5);
        if (i >= steps) { clearInterval(demoTimer); demoTimer = null; demoLabel.textContent = 'Demo ride (no GPS)'; toast('Demo ride arrived. Mark the order delivered when ready.', 'success', 4000); }
      }, 3000);
    });
  }

  // Update the cart badge after "Add to cart"
  document.addEventListener('api:success', (ev) => {
    const count = ev.detail?.data?.count;
    if (count === undefined || !ev.target.closest('[data-cart-add], form[data-cart-form]')) return;
    let dot = document.querySelector('[data-cart-count]');
    if (!dot) {
      const link = document.querySelector('a.icon-link[href*="page=cart"]');
      if (!link) return;
      dot = document.createElement('span'); dot.className = 'count-dot'; dot.setAttribute('data-cart-count', ''); link.appendChild(dot);
    }
    dot.textContent = count;
  });

  // Expose helpers for page scripts
  // ------------------------------------------------------------ Strong-password checklist
  // <input data-pw-meter>            -> live checklist + strength bar + show/hide
  // <input data-pw-match="#other">   -> "Passwords should match" message
  // The server enforces the same rules (core/Validator.php, rule "password").
  const PW_RULES = [
    ['len', 'At least 8 characters', (v) => v.length >= 8],
    ['upper', 'At least 1 uppercase letter (A-Z)', (v) => /[A-Z]/.test(v)],
    ['lower', 'At least 1 lowercase letter (a-z)', (v) => /[a-z]/.test(v)],
    ['num', 'At least 1 number (0-9)', (v) => /\d/.test(v)],
    ['sym', 'At least 1 special character (e.g. ! @ # $ %)', (v) => /[^A-Za-z0-9]/.test(v)],
  ];
  const pwOk = (v) => PW_RULES.every((r) => r[2](v));

  function pwWrap(input) {
    if (input.parentElement.classList.contains('pw-wrap')) return;
    const wrap = document.createElement('div');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    if (input.type !== 'password') return;           // e.g. the admin's "temporary password" is shown in plain text on purpose
    const EYE = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    const EYE_OFF = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.9 17.9A10.9 10.9 0 0 1 12 19C5 19 1 12 1 12a18.5 18.5 0 0 1 5.1-5.9M9.9 4.2A10.7 10.7 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.2 3.2M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="M1 1l22 22"/></svg>';
    const btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'pw-eye'; btn.innerHTML = EYE;
    btn.setAttribute('aria-label', 'Show password'); btn.title = 'Show password';
    btn.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.innerHTML = show ? EYE_OFF : EYE;
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password'); btn.title = btn.getAttribute('aria-label');
    });
    wrap.appendChild(btn);
  }

  function initPasswordMeters() {
    document.querySelectorAll('input[data-pw-meter]').forEach((input) => {
      if (input.dataset.pwReady) return;
      input.dataset.pwReady = '1';
      pwWrap(input);
      const field = input.closest('.field');
      field.querySelectorAll('.hint').forEach((h) => h.remove());
      const box = document.createElement('div');
      box.className = 'pw-box';
      box.innerHTML = '<div class="pw-bar"><i></i></div><div class="pw-label">Password strength: <b>—</b></div><ul class="pw-rules">'
        + PW_RULES.map((r) => '<li data-r="' + r[0] + '"><span class="pw-mark">✓</span>' + r[1] + '</li>').join('') + '</ul>';
      // In a two-column form (password | confirm) let the checklist use the full width under both boxes.
      const parent = field.parentElement, cs = getComputedStyle(parent);
      if (cs.display === 'grid' && cs.gridTemplateColumns.trim().split(/\s+/).length > 1) {
        box.classList.add('pw-full');
        const conf = parent.querySelector('input[data-pw-match]');
        const after = conf && conf.closest('.field') && conf.closest('.field').parentElement === parent ? conf.closest('.field') : field;
        after.after(box);
      } else field.appendChild(box);
      const bar = box.querySelector('.pw-bar i'), label = box.querySelector('.pw-label b');
      const update = () => {
        const v = input.value;
        let met = 0;
        PW_RULES.forEach((r) => { const ok = r[2](v); if (ok) met++; box.querySelector('[data-r="' + r[0] + '"]').classList.toggle('ok', ok); });
        const level = !v ? 0 : met < 3 ? 1 : met < 5 ? 2 : v.length >= 12 ? 4 : 3;
        box.dataset.level = level;
        bar.style.width = ['0%', '25%', '50%', '80%', '100%'][level];
        label.textContent = ['—', 'Weak', 'Fair', 'Strong', 'Very strong'][level];
        input.setAttribute('aria-invalid', v && met < 5 ? 'true' : 'false');
      };
      input.addEventListener('input', update);
      update();
    });

    document.querySelectorAll('input[data-pw-match]').forEach((input) => {
      if (input.dataset.pwReady) return;
      input.dataset.pwReady = '1';
      const other = document.querySelector(input.dataset.pwMatch);
      if (!other) return;
      pwWrap(input);
      const msg = document.createElement('div');
      msg.className = 'pw-match';
      input.closest('.field').appendChild(msg);
      const update = () => {
        if (!input.value) { msg.textContent = ''; msg.className = 'pw-match'; return; }
        const same = input.value === other.value;
        msg.textContent = same ? '\u2713 Passwords match.' : 'Passwords should match.';
        msg.className = 'pw-match ' + (same ? 'ok' : 'bad');
        input.classList.toggle('is-invalid', !same);
      };
      input.addEventListener('input', update);
      other.addEventListener('input', update);
    });
  }
  // Stop a weak or mismatched password before it is sent (the server checks again).
  document.addEventListener('submit', (ev) => {
    const form = ev.target;
    const pw = form.querySelector && form.querySelector('input[data-pw-meter]');
    if (!pw) return;
    const confirm = form.querySelector('input[data-pw-match]');
    let problem = '';
    if (!pwOk(pw.value)) problem = 'Your password must meet all the requirements listed under the password box.';
    else if (confirm && confirm.value !== pw.value) problem = 'The two passwords do not match.';
    if (problem) {
      ev.preventDefault(); ev.stopImmediatePropagation();
      toast(problem, 'error', 5000);
      (!pwOk(pw.value) ? pw : confirm).focus();
    }
  }, true);
  initPasswordMeters();

  window.Isda = { api, toast, flashNext, confirmBox, promptBox, openModal, initMaps };
})();
