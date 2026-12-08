/* ==========================================================================
   NILAIQ — interaksi & animasi (vanilla JS, tanpa build step)
   ========================================================================== */
(function () {
  'use strict';

  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var root = document.documentElement;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var csrf = ($('meta[name="csrf-token"]') || {}).content;
  var nf1 = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
  var nf2 = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

  function fmt(v, d) { return (d === 2 ? nf2 : nf1).format(v); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function parseJSON(s, fallback) { try { return JSON.parse(s); } catch (e) { return fallback; } }

  /* ------------------------------------------------------------ Icons (untuk toast) */
  var ICONS = {
    success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    celebrate: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>',
    error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5M12 16.5h.01"/><circle cx="12" cy="12" r="9"/></svg>',
    info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5h.01"/></svg>',
    close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>'
  };
  var TITLES = { success: 'Berhasil', celebrate: 'Luar biasa!', error: 'Terjadi kesalahan', info: 'Informasi' };

  /* ------------------------------------------------------------ Toast */
  function toast(type, message, title) {
    var wrap = $('.toasts');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toasts'; document.body.appendChild(wrap); }
    var el = document.createElement('div');
    el.className = 'toast ' + type;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.innerHTML = '<div class="t-icon">' + (ICONS[type] || ICONS.info) + '</div>' +
      '<div class="grow"><strong>' + esc(title || TITLES[type] || 'Info') + '</strong><p>' + esc(message) + '</p></div>' +
      '<button type="button" class="t-close" aria-label="Tutup">' + ICONS.close + '</button><span class="t-bar"></span>';
    wrap.appendChild(el);
    var close = function () { el.classList.add('hide'); setTimeout(function () { el.remove(); }, 350); };
    el.querySelector('.t-close').addEventListener('click', close);
    setTimeout(close, 5000);
    if (type === 'celebrate') confetti();
  }
  window.NQ = window.NQ || {};
  window.NQ.toast = toast;

  /* ------------------------------------------------------------ Confetti (animasi keberhasilan) */
  function confetti() {
    if (reduceMotion) return;
    var canvas = document.createElement('canvas');
    canvas.id = 'confetti';
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    var W = canvas.width = window.innerWidth, H = canvas.height = window.innerHeight;
    var dark = root.getAttribute('data-theme') === 'dark';
    var colors = dark ? ['#38bdf8', '#22d3ee', '#818cf8', '#fbbf24', '#34d399', '#ffffff'] : ['#f5508e', '#ff8fb6', '#a78bfa', '#fbbf24', '#34d399', '#fb7185'];
    var parts = [];
    for (var i = 0; i < 150; i++) {
      parts.push({
        x: W / 2 + (Math.random() - .5) * 160, y: H * .35,
        vx: (Math.random() - .5) * 16, vy: -Math.random() * 15 - 4,
        s: Math.random() * 7 + 4, r: Math.random() * Math.PI, vr: (Math.random() - .5) * .3,
        c: colors[(Math.random() * colors.length) | 0], shape: Math.random() > .5 ? 'rect' : 'circle'
      });
    }
    var start = performance.now();
    (function frame(t) {
      var elapsed = t - start;
      ctx.clearRect(0, 0, W, H);
      parts.forEach(function (p) {
        p.vy += .42; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.r += p.vr;
        ctx.save(); ctx.globalAlpha = Math.max(0, 1 - elapsed / 2600); ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.fillStyle = p.c;
        if (p.shape === 'rect') ctx.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); else { ctx.beginPath(); ctx.arc(0, 0, p.s / 2.4, 0, 6.3); ctx.fill(); }
        ctx.restore();
      });
      if (elapsed < 2600) requestAnimationFrame(frame); else canvas.remove();
    })(start);
  }
  window.NQ.confetti = confetti;

  /* ------------------------------------------------------------ Loader */
  var loader = $('.nq-loader'), loaderTimer = null;
  function showLoader() {
    if (!loader) return;
    clearTimeout(loaderTimer);
    loaderTimer = setTimeout(function () { loader.classList.add('show'); }, 280);
    setTimeout(hideLoader, 9000); // pengaman
  }
  function hideLoader() { clearTimeout(loaderTimer); if (loader) loader.classList.remove('show'); }
  window.addEventListener('pageshow', function () { hideLoader(); document.body.classList.remove('is-leaving'); });

  /* ------------------------------------------------------------ Theme */
  function applyTheme(t) {
    root.setAttribute('data-theme', t);
    try { localStorage.setItem('nilaiq-theme', t); } catch (e) {}
    var meta = $('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', t === 'dark' ? '#0d1d57' : '#ffd3e8');
  }
  function toggleTheme(ev) {
    var btn = ev.currentTarget;
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    var r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
    var end = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    btn.classList.add('spin'); setTimeout(function () { btn.classList.remove('spin'); }, 650);

    if (document.startViewTransition && !reduceMotion) {
      var vt = document.startViewTransition(function () { applyTheme(next); });
      vt.ready.then(function () {
        root.animate({ clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + end + 'px at ' + x + 'px ' + y + 'px)'] },
          { duration: 700, easing: 'cubic-bezier(.4,0,.2,1)', pseudoElement: '::view-transition-new(root)' });
      }).catch(function () {});
    } else {
      root.classList.add('theme-anim'); applyTheme(next);
      setTimeout(function () { root.classList.remove('theme-anim'); }, 650);
    }

    var url = document.body.getAttribute('data-theme-url');
    if (url && csrf) {
      fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ theme: next }), credentials: 'same-origin' })
        .catch(function () {});
    }
  }
  $$('[data-theme-toggle]').forEach(function (b) { b.addEventListener('click', toggleTheme); });

  /* ------------------------------------------------------------ Sidebar */
  var isMobile = function () { return window.innerWidth <= 1024; };
  try { if (localStorage.getItem('nilaiq-sidebar') === 'collapsed' && !isMobile()) document.body.classList.add('sidebar-collapsed'); } catch (e) {}
  $$('[data-toggle-sidebar]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (isMobile()) { document.body.classList.toggle('sidebar-open'); return; }
      var c = document.body.classList.toggle('sidebar-collapsed');
      try { localStorage.setItem('nilaiq-sidebar', c ? 'collapsed' : 'open'); } catch (e) {}
      setTimeout(renderCharts, 380);
    });
  });
  $$('.sidebar-backdrop').forEach(function (b) { b.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); }); });

  /* ------------------------------------------------------------ Dropdown */
  $$('[data-dropdown]').forEach(function (dd) {
    var toggle = $('[data-dropdown-toggle]', dd);
    if (!toggle) return;
    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      $$('[data-dropdown].open').forEach(function (o) { if (o !== dd) o.classList.remove('open'); });
      dd.classList.toggle('open');
      toggle.setAttribute('aria-expanded', dd.classList.contains('open'));
    });
  });
  document.addEventListener('click', function (e) {
    $$('[data-dropdown].open').forEach(function (dd) { if (!dd.contains(e.target)) dd.classList.remove('open'); });
  });

  /* ------------------------------------------------------------ Modal */
  function openModal(id, trigger) {
    var modal = document.getElementById(id);
    if (!modal) return;
    if (trigger) {
      var form = $('form[data-modal-form]', modal) || $('form', modal);
      if (form && trigger.hasAttribute('data-reset')) form.reset();
      if (form && trigger.getAttribute('data-action')) form.setAttribute('action', trigger.getAttribute('data-action'));
      var title = trigger.getAttribute('data-title');
      if (title && $('[data-modal-title]', modal)) $('[data-modal-title]', modal).textContent = title;
      var methodInput = form ? $('input[name="_method"]', form) : null;
      if (methodInput && trigger.hasAttribute('data-method')) methodInput.value = trigger.getAttribute('data-method');
      var fill = parseJSON(trigger.getAttribute('data-fill') || 'null', null);
      if (form && fill) {
        Object.keys(fill).forEach(function (k) {
          $$('[name="' + k + '"]', form).forEach(function (f) {
            if (f.type === 'checkbox') f.checked = !!fill[k];
            else if (f.type === 'radio') f.checked = String(f.value) === String(fill[k]);
            else if (f.type !== 'file') f.value = fill[k] === null ? '' : fill[k];
          });
        });
      }
      $$('[data-show-when-edit]', modal).forEach(function (n) { n.classList.toggle('hidden', !trigger.hasAttribute('data-fill')); });
      $$('[data-show-when-create]', modal).forEach(function (n) { n.classList.toggle('hidden', trigger.hasAttribute('data-fill')); });
    }
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    var first = $('input:not([type=hidden]):not([type=file]), select, textarea', modal);
    if (first) setTimeout(function () { first.focus(); }, 120);
  }
  function closeModal(modal) {
    modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true');
    var pf = $('[data-preview-frame]', modal);
    if (pf) setTimeout(function () { pf.src = 'about:blank'; }, 260);
  }

  /* ------------------------------------------------------------ Pratinjau berkas/PDF */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-preview]');
    if (!a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var modal = document.getElementById('preview-modal');
    if (!modal) return;
    e.preventDefault(); e.stopImmediatePropagation();
    var href = a.getAttribute('href');
    var sep = href.indexOf('?') > -1 ? '&' : '?';
    var frame = $('[data-preview-frame]', modal);
    modal.classList.add('is-loading');
    frame.onload = function () { if (frame.src !== 'about:blank') modal.classList.remove('is-loading'); };
    frame.src = href + sep + 'preview=1';
    $('[data-preview-title]', modal).textContent = a.getAttribute('data-preview') || 'Pratinjau';
    $('[data-preview-newtab]', modal).setAttribute('href', href + sep + 'preview=1');
    $('[data-preview-download]', modal).setAttribute('href', a.getAttribute('data-download') || href + sep + 'download=1');
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
  }, true);
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) { e.preventDefault(); openModal(opener.getAttribute('data-modal-open'), opener); return; }
    var closer = e.target.closest('[data-modal-close]');
    if (closer) { closeModal(closer.closest('.modal')); return; }
    if (e.target.classList && e.target.classList.contains('modal')) closeModal(e.target);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      $$('.modal.open').forEach(closeModal);
      $$('[data-dropdown].open').forEach(function (d) { d.classList.remove('open'); });
      document.body.classList.remove('sidebar-open');
    }
  });
  $$('.modal[data-open-on-load]').forEach(function (m) { openModal(m.id); });

  /* ------------------------------------------------------------ Confirm dialog */
  var pendingForm = null;
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.hasAttribute('data-confirm') && form.getAttribute('data-confirmed') !== '1') {
      e.preventDefault();
      pendingForm = form;
      var modal = document.getElementById('confirm-modal');
      if (!modal) { if (window.confirm(form.getAttribute('data-confirm'))) { form.setAttribute('data-confirmed', '1'); form.submit(); } return; }
      $('[data-confirm-text]', modal).textContent = form.getAttribute('data-confirm');
      $('[data-confirm-title]', modal).textContent = form.getAttribute('data-confirm-title') || 'Yakin?';
      $('[data-confirm-ok]', modal).textContent = form.getAttribute('data-confirm-ok') || 'Ya, hapus';
      openModal('confirm-modal');
      return;
    }
    if (!form.hasAttribute('data-no-loader') && form.target !== '_blank') {
      var btn = form.querySelector('[type=submit]');
      if (btn && form.method.toLowerCase() === 'post') { btn.classList.add('disabled'); setTimeout(function () { btn.classList.remove('disabled'); }, 6000); }
      showLoader();
    }
  });
  var okBtn = $('[data-confirm-ok]');
  if (okBtn) okBtn.addEventListener('click', function () {
    if (!pendingForm) return;
    pendingForm.setAttribute('data-confirmed', '1');
    closeModal(document.getElementById('confirm-modal'));
    showLoader();
    pendingForm.submit();
  });

  /* ------------------------------------------------------------ Page transitions */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#' || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-transition')) return;
    if (/\/pdf(\?|$)|download=1|\/berkas\//.test(href)) return;
    var url;
    try { url = new URL(a.href, location.href); } catch (err) { return; }
    if (url.origin !== location.origin) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
    if (reduceMotion) { showLoader(); return; }
    e.preventDefault();
    document.body.classList.add('is-leaving');
    showLoader();
    setTimeout(function () { location.href = a.href; }, 170);
  });

  /* ------------------------------------------------------------ Ripple */
  document.addEventListener('pointerdown', function (e) {
    var btn = e.target.closest('.btn');
    if (!btn || reduceMotion) return;
    var r = btn.getBoundingClientRect(), d = Math.max(r.width, r.height);
    var s = document.createElement('span');
    s.className = 'ripple';
    s.style.width = s.style.height = d + 'px';
    s.style.left = (e.clientX - r.left - d / 2) + 'px';
    s.style.top = (e.clientY - r.top - d / 2) + 'px';
    btn.appendChild(s);
    setTimeout(function () { s.remove(); }, 650);
  });

  /* ------------------------------------------------------------ Counters */
  function animateCount(el) {
    if (el.getAttribute('data-counted')) return;
    el.setAttribute('data-counted', '1');
    var target = parseFloat(el.getAttribute('data-count'));
    if (isNaN(target)) return;
    var dec = parseInt(el.getAttribute('data-decimals') || '0', 10);
    var suffix = el.getAttribute('data-suffix') || '';
    var format = function (v) { return (dec ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: dec, minimumFractionDigits: 0 }).format(v) : Math.round(v).toLocaleString('id-ID')) + suffix; };
    if (reduceMotion) { el.textContent = format(target); return; }
    var dur = 1400, start = performance.now();
    (function step(t) {
      var p = Math.min(1, (t - start) / dur), eased = 1 - Math.pow(1 - p, 3);
      el.textContent = format(target * eased);
      if (p < 1) requestAnimationFrame(step); else el.textContent = format(target);
    })(start);
  }

  /* ------------------------------------------------------------ Charts (SVG) */
  var uid = 0;
  function svgEl(w, h) { return '<svg viewBox="0 0 ' + w + ' ' + h + '" width="' + w + '" height="' + h + '" preserveAspectRatio="none" role="img">'; }

  function lineChart(el, cfg) {
    var W = Math.max(el.clientWidth, 240), H = cfg.height || 220;
    var values = cfg.values || [], labels = cfg.labels || [];
    if (!values.length) { el.innerHTML = '<div class="empty"><strong>Belum ada data</strong>Grafik tampil setelah nilai diinput.</div>'; return; }
    var pad = { l: 38, r: 22, t: cfg.bubble ? 44 : 18, b: 30 };
    var minV = Math.min.apply(null, values), maxV = Math.max.apply(null, values);
    var yMin = cfg.min != null ? cfg.min : Math.max(0, Math.floor((minV - 6) / 5) * 5);
    var yMax = cfg.max != null ? cfg.max : Math.min(100, Math.ceil((maxV + 4) / 5) * 5);
    if (yMax <= yMin) yMax = yMin + 10;
    var step = cfg.step || ((yMax - yMin) > 40 ? 10 : 5);
    var iw = W - pad.l - pad.r, ih = H - pad.t - pad.b;
    var xs = function (i) { return pad.l + (values.length === 1 ? iw / 2 : (iw * i) / (values.length - 1)); };
    var ys = function (v) { return pad.t + ih - ((v - yMin) / (yMax - yMin)) * ih; };
    var id = 'g' + (++uid);
    var s = svgEl(W, H) + '<defs><linearGradient id="' + id + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--chart-fill-top)"/><stop offset="1" style="stop-color:var(--chart-fill-bottom)"/></linearGradient></defs>';
    s += '<g class="grid axis-y">';
    for (var v = yMin; v <= yMax + .001; v += step) {
      var y = ys(v);
      s += '<line x1="' + pad.l + '" x2="' + (W - pad.r) + '" y1="' + y + '" y2="' + y + '"/><text x="' + (pad.l - 10) + '" y="' + (y + 4) + '" text-anchor="end">' + fmt(v) + '</text>';
    }
    s += '</g>';
    var pts = values.map(function (val, i) { return [xs(i), ys(Math.max(yMin, Math.min(yMax, val)))]; });
    var d = pts.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join(' ');
    var area = d + ' L' + pts[pts.length - 1][0].toFixed(1) + ' ' + (pad.t + ih) + ' L' + pts[0][0].toFixed(1) + ' ' + (pad.t + ih) + ' Z';
    s += '<path class="c-area" d="' + area + '" fill="url(#' + id + ')"/>';
    s += '<path class="c-line" d="' + d + '"/>';
    pts.forEach(function (p, i) {
      s += '<circle class="c-pt" cx="' + p[0] + '" cy="' + p[1] + '" r="5.5" data-tip="' + esc((labels[i] || '') + ': ' + fmt(values[i]) + (cfg.suffix || '')) + '" style="transition-delay:' + (0.25 + i * 0.12) + 's"/>';
    });
    labels.forEach(function (lb, i) { s += '<text x="' + xs(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(lb) + '</text>'; });
    if (cfg.bubble) {
      var last = pts[pts.length - 1], txt = fmt(cfg.bubbleValue != null ? cfg.bubbleValue : values[values.length - 1]);
      var bw = Math.max(52, txt.length * 9 + 22), bx = Math.min(Math.max(last[0] - bw / 2, pad.l), W - bw - 2), by = last[1] - 44;
      s += '<g class="c-bubble"><rect x="' + bx + '" y="' + by + '" width="' + bw + '" height="30" rx="9"/><path d="M' + (last[0] - 7) + ' ' + (by + 29) + ' L' + last[0] + ' ' + (by + 37) + ' L' + (last[0] + 7) + ' ' + (by + 29) + ' Z"/><text x="' + (bx + bw / 2) + '" y="' + (by + 20) + '" text-anchor="middle">' + txt + '</text></g>';
    }
    s += '</svg>';
    el.innerHTML = s + '<div class="chart-tip"></div>';
    var line = el.querySelector('.c-line');
    if (line && line.getTotalLength && !reduceMotion) {
      var len = line.getTotalLength();
      line.style.strokeDasharray = len; line.style.strokeDashoffset = len;
      line.getBoundingClientRect();
      line.style.transition = 'stroke-dashoffset 1.6s cubic-bezier(.2,.8,.2,1)';
    }
    bindTips(el);
  }

  function barChart(el, cfg) {
    var W = Math.max(el.clientWidth, 240), H = cfg.height || 230;
    var labels = cfg.labels || [], series = cfg.series || [{ values: cfg.values || [], name: cfg.name || '' }];
    if (!labels.length) { el.innerHTML = '<div class="empty"><strong>Belum ada data</strong></div>'; return; }
    var all = []; series.forEach(function (sr) { all = all.concat(sr.values); });
    var yMax = cfg.max != null ? cfg.max : Math.max(1, Math.ceil(Math.max.apply(null, all.concat([1])) / (cfg.integer ? 1 : 10)) * (cfg.integer ? 1 : 10));
    if (cfg.integer) yMax = Math.max(yMax, 4);
    var pad = { l: 34, r: 10, t: 22, b: cfg.rotate ? 52 : 30 }, iw = W - pad.l - pad.r, ih = H - pad.t - pad.b;
    var group = iw / labels.length, bw = Math.min(42, (group * 0.62) / series.length);
    var ids = ['a', 'b'].map(function () { return 'b' + (++uid); });
    var s = svgEl(W, H) + '<defs>' +
      '<linearGradient id="' + ids[0] + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--chart-bar-a)"/><stop offset="1" style="stop-color:var(--chart-bar-b)"/></linearGradient>' +
      '<linearGradient id="' + ids[1] + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--chart-alt-a)"/><stop offset="1" style="stop-color:var(--chart-alt-b)"/></linearGradient></defs>';
    var ticks = 4;
    s += '<g class="grid axis-y">';
    for (var i = 0; i <= ticks; i++) {
      var val = (yMax / ticks) * i, y = pad.t + ih - (val / yMax) * ih;
      s += '<line x1="' + pad.l + '" x2="' + (W - pad.r) + '" y1="' + y + '" y2="' + y + '"/><text x="' + (pad.l - 8) + '" y="' + (y + 4) + '" text-anchor="end">' + fmt(val) + '</text>';
    }
    s += '</g>';
    labels.forEach(function (lb, i) {
      var gx = pad.l + group * i + (group - bw * series.length) / 2;
      series.forEach(function (sr, k) {
        var v = sr.values[i] || 0, h = (v / yMax) * ih, x = gx + k * bw, y = pad.t + ih - h;
        s += '<rect class="c-bar" x="' + (x + 2) + '" y="' + y + '" width="' + Math.max(bw - 4, 4) + '" height="' + Math.max(h, 0) + '" rx="7" fill="url(#' + ids[k % 2] + ')" style="transition-delay:' + (i * 0.07) + 's" data-tip="' + esc((cfg.names ? cfg.names[i] : lb) + (sr.name ? ' · ' + sr.name : '') + ': ' + fmt(v) + (cfg.suffix || '')) + '"/>';
        if (cfg.showValues !== false && h > 0) s += '<text class="c-val" x="' + (x + bw / 2) + '" y="' + (y - 6) + '" text-anchor="middle">' + fmt(v) + '</text>';
      });
      var lx = pad.l + group * i + group / 2, ly = H - (cfg.rotate ? 34 : 8);
      s += cfg.rotate
        ? '<text x="' + lx + '" y="' + ly + '" text-anchor="end" transform="rotate(-35 ' + lx + ' ' + ly + ')">' + esc(lb) + '</text>'
        : '<text x="' + lx + '" y="' + ly + '" text-anchor="middle">' + esc(lb) + '</text>';
    });
    el.innerHTML = s + '</svg><div class="chart-tip"></div>';
    bindTips(el);
  }

  function hbarChart(el, cfg) {
    var labels = cfg.labels || [], values = cfg.values || [];
    if (!labels.length) { el.innerHTML = '<div class="empty"><strong>Belum ada data</strong></div>'; return; }
    var max = cfg.max || 100, html = '';
    labels.forEach(function (lb, i) {
      var v = values[i] || 0, tone = cfg.kkm != null && v < cfg.kkm ? 'bar-red' : (['bar-teori', 'bar-praktik', 'bar-proyek'][i % 3]);
      html += '<div class="comp" style="grid-template-columns:minmax(90px,170px) 1fr 48px"><span class="comp-label" title="' + esc(lb) + '" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(lb) + '</span>' +
        '<div class="progress"><span class="' + tone + '" data-progress="' + Math.min(100, (v / max) * 100) + '"></span></div><span class="comp-value">' + fmt(v) + '</span></div>';
    });
    el.innerHTML = html;
  }

  function donutChart(el, cfg) {
    var values = cfg.values || [], colors = cfg.colors || ['#22c55e', '#f43f5e', '#94a3b8'], labels = cfg.labels || [];
    var total = values.reduce(function (a, b) { return a + b; }, 0);
    var size = cfg.size || 170, r = size / 2 - 14, c = 2 * Math.PI * r, off = 0;
    var s = '<svg viewBox="0 0 ' + size + ' ' + size + '" width="' + size + '" height="' + size + '" style="width:' + size + 'px;height:' + size + 'px">';
    s += '<circle cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="var(--track)" stroke-width="18"/>';
    values.forEach(function (v, i) {
      if (!total || !v) return;
      var len = (v / total) * c;
      var dash = len + ' ' + (c - len);
      s += '<circle class="c-ring" cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="' + colors[i % colors.length] + '" stroke-width="18" stroke-linecap="butt" ' +
        'stroke-dasharray="' + (reduceMotion ? dash : '0 ' + c) + '" stroke-dashoffset="' + (-off) + '" data-dash="' + dash + '" transform="rotate(-90 ' + size / 2 + ' ' + size / 2 + ')" data-tip="' + esc((labels[i] || '') + ': ' + v) + '"/>';
      off += len;
    });
    var center = cfg.center != null ? cfg.center : (total ? Math.round((values[0] / total) * 100) + '%' : '-');
    s += '<text class="donut-center" x="50%" y="50%" text-anchor="middle" dominant-baseline="central">' + esc(center) + '</text>';
    if (cfg.centerLabel) s += '<text x="50%" y="' + (size / 2 + 22) + '" text-anchor="middle">' + esc(cfg.centerLabel) + '</text>';
    s += '</svg>';
    var legend = '<div class="legend" style="flex-direction:column;gap:8px">' + labels.map(function (lb, i) { return '<span><i style="background:' + colors[i % colors.length] + '"></i>' + esc(lb) + ' <b style="color:var(--heading)">' + (values[i] || 0) + '</b></span>'; }).join('') + '</div>';
    el.innerHTML = '<div class="donut-wrap">' + s + legend + '</div><div class="chart-tip"></div>';
    bindTips(el);
  }

  function bindTips(el) {
    var tip = el.querySelector('.chart-tip');
    if (!tip) return;
    $$('[data-tip]', el).forEach(function (n) {
      n.addEventListener('mouseenter', function () { tip.textContent = n.getAttribute('data-tip'); tip.classList.add('show'); });
      n.addEventListener('mousemove', function (e) { var r = el.getBoundingClientRect(); tip.style.left = (e.clientX - r.left) + 'px'; tip.style.top = (e.clientY - r.top) + 'px'; });
      n.addEventListener('mouseleave', function () { tip.classList.remove('show'); });
    });
  }

  function drawChart(el) {
    el.classList.add('drawn');
    var line = el.querySelector('.c-line');
    if (line) line.style.strokeDashoffset = 0;
    $$('.c-ring', el).forEach(function (r) { r.style.strokeDasharray = r.getAttribute('data-dash'); });
    $$('[data-progress]', el).forEach(function (p) { p.style.width = p.getAttribute('data-progress') + '%'; });
  }

  function renderChart(el) {
    var cfg = parseJSON(el.getAttribute('data-chart'), null);
    if (!cfg) return;
    if (cfg.height) el.style.height = cfg.height + 'px';
    var fn = { line: lineChart, bar: barChart, hbar: hbarChart, donut: donutChart }[cfg.type];
    if (!fn) return;
    fn(el, cfg);
    if (el.getAttribute('data-visible') === '1') requestAnimationFrame(function () { requestAnimationFrame(function () { drawChart(el); }); });
  }
  function renderCharts() { $$('[data-chart]').forEach(renderChart); }
  renderCharts();
  var lastW = window.innerWidth, rt;
  window.addEventListener('resize', function () {
    clearTimeout(rt);
    rt = setTimeout(function () { if (Math.abs(window.innerWidth - lastW) > 20) { lastW = window.innerWidth; renderCharts(); } }, 220);
  });

  /* ------------------------------------------------------------ Reveal on scroll */
  function reveal(el) {
    el.classList.add('is-in');
    if (el.hasAttribute('data-count')) animateCount(el);
    $$('[data-count]', el).forEach(animateCount);
    $$('[data-progress]', el).forEach(function (p) { p.style.width = p.getAttribute('data-progress') + '%'; });
    if (el.hasAttribute('data-chart')) { el.setAttribute('data-visible', '1'); drawChart(el); }
    $$('[data-chart]', el).forEach(function (c) { c.setAttribute('data-visible', '1'); drawChart(c); });
  }
  if (!reduceMotion && 'IntersectionObserver' in window) {
    $$('[data-count]').forEach(function (el) { var suf = el.getAttribute('data-suffix') || ''; el.textContent = '0' + suf; });
  }
  var watched = $$('.reveal, [data-chart], [data-count], [data-progress]');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { reveal(en.target); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    watched.forEach(function (el) {
      if (el.hasAttribute('data-progress') && el.closest('.reveal')) return;
      io.observe(el);
    });
  } else {
    watched.forEach(reveal);
  }
  // Stagger otomatis untuk elemen .reveal di dalam konten
  $$('.nq-content .reveal, .public-shell .reveal').forEach(function (el, i) { if (!el.style.getPropertyValue('--d')) el.style.setProperty('--d', Math.min(i * 0.06, 0.5) + 's'); });

  /* ------------------------------------------------------------ Forms: file, preview, password, autosubmit */
  $$('.file-drop').forEach(function (drop) {
    var input = $('input[type=file]', drop), name = $('.fd-name', drop), hint = $('.fd-hint', drop);
    if (!input) return;
    ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove('drag'); }); });
    input.addEventListener('change', function () {
      var f = input.files && input.files[0];
      if (!f) return;
      if (name) name.textContent = f.name;
      if (hint) hint.textContent = (f.size / 1024 / 1024).toFixed(2).replace('.', ',') + ' MB · siap diunggah';
      var max = parseInt(input.getAttribute('data-max-kb') || '0', 10);
      if (max && f.size / 1024 > max) { toast('error', 'Ukuran berkas melebihi ' + Math.round(max / 1024) + ' MB.'); input.value = ''; if (name) name.textContent = 'Pilih berkas lain'; }
    });
  });
  $$('input[type=file][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var target = document.querySelector(input.getAttribute('data-preview'));
      var f = input.files && input.files[0];
      if (!target || !f || !/^image\//.test(f.type)) return;
      var reader = new FileReader();
      reader.onload = function (e) {
        target.innerHTML = '<img alt="Pratinjau foto" src="' + e.target.result + '">';
        target.animate && target.animate([{ transform: 'scale(.85)', opacity: .4 }, { transform: 'scale(1)', opacity: 1 }], { duration: 380, easing: 'cubic-bezier(.3,1.5,.5,1)' });
      };
      reader.readAsDataURL(f);
    });
  });
  $$('[data-toggle-password]').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = document.getElementById(b.getAttribute('data-toggle-password'));
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      b.classList.toggle('active');
    });
  });
  // Tampilkan / sembunyikan bagian form mengikuti checkbox (data-reveal="#id")
  $$('[data-reveal]').forEach(function (cb) {
    var target = document.querySelector(cb.getAttribute('data-reveal'));
    if (!target) return;
    var sync = function () {
      target.hidden = !cb.checked;
      $$('select, input', target).forEach(function (f) { f.disabled = !cb.checked; });
    };
    cb.addEventListener('change', sync);
    sync();
  });
  // Tampilkan bagian form bila radio tertentu dipilih (data-reveal-radio="#id")
  $$('[data-reveal-radio]').forEach(function (radio) {
    var target = document.querySelector(radio.getAttribute('data-reveal-radio'));
    if (!target) return;
    var group = $$('input[type=radio][name="' + radio.name + '"]', radio.form || document);
    var sync = function () {
      target.hidden = !radio.checked;
      $$('select, input', target).forEach(function (f) { f.disabled = !radio.checked; });
    };
    group.forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  });
  // Pilih/batal semua checkbox dalam satu kelompok (data-check-all="name")
  $$('[data-check-all]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var scope = btn.closest('form') || document;
      var boxes = $$('input[type=checkbox][name="' + btn.getAttribute('data-check-all') + '"]:not(:disabled)', scope);
      var allOn = boxes.every(function (b) { return b.checked; });
      boxes.forEach(function (b) { b.checked = !allOn; });
    });
  });
  $$('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.form) { showLoader(); el.form.submit(); } });
  });
  $$('[data-filter-rows]').forEach(function (input) {
    var table = document.querySelector(input.getAttribute('data-filter-rows'));
    if (!table) return;
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      $$('tbody tr', table).forEach(function (tr) { tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none'; });
    });
  });
  $$('[data-fill-login]').forEach(function (b) {
    b.addEventListener('click', function () {
      var l = document.getElementById('login'), p = document.getElementById('password');
      if (l) l.value = b.getAttribute('data-fill-login');
      if (p) { p.value = ''; p.focus(); }
      toast('info', 'Username demo terisi. Masukkan kata sandi demo dari file README.', 'Akun demo');
    });
  });

  /* ------------------------------------------------------------ Grade input (perhitungan otomatis) */
  $$('table[data-grade-table]').forEach(function (table) {
    var weights = parseJSON(table.getAttribute('data-weights'), {});
    var kkm = parseFloat(table.getAttribute('data-kkm') || '75');
    var interval = (100 - kkm) / 3;
    var bar = document.querySelector('[data-grade-savebar]');
    var submit = bar ? $('[type=submit]', bar) : null;
    var counter = bar ? $('[data-changed-count]', bar) : null;

    function predicate(v) { if (v < kkm) return 'D'; if (v < kkm + interval) return 'C'; if (v < kkm + 2 * interval) return 'B'; return 'A'; }

    function calcRow(tr) {
      var inputs = $$('.grade-input', tr), sum = 0, complete = true, invalid = false;
      inputs.forEach(function (inp) {
        var raw = inp.value.trim().replace(',', '.');
        var v = parseFloat(raw);
        var bad = raw !== '' && (isNaN(v) || v < 0 || v > 100);
        inp.classList.toggle('invalid', bad);
        inp.classList.toggle('changed', raw !== (inp.getAttribute('data-original') || ''));
        if (bad) invalid = true;
        if (raw === '' || isNaN(v)) complete = false; else sum += v * (weights[inp.getAttribute('data-comp')] || 0);
      });
      var finalCell = $('.final-cell', tr), predCell = $('.pred-cell', tr), statusCell = $('.status-cell', tr);
      if (complete && !invalid) {
        var fin = Math.round(sum) / 100;
        var eff = parseFloat(tr.getAttribute('data-remedial') || 'NaN');
        var shown = !isNaN(eff) ? Math.max(fin, Math.min(eff, kkm)) : fin;
        var p = predicate(shown);
        finalCell.textContent = fmt(shown, 2);
        predCell.innerHTML = '<span class="pred pred-' + p + '">' + p + '</span>';
        statusCell.innerHTML = shown >= kkm ? '<span class="chip chip-success">Tuntas</span>' : '<span class="chip chip-danger">Remedial</span>';
      } else {
        finalCell.textContent = '–';
        predCell.innerHTML = '<span class="pred pred-none">–</span>';
        statusCell.innerHTML = '<span class="chip">Belum lengkap</span>';
      }
      return invalid;
    }

    function refresh() {
      var anyInvalid = false;
      $$('tbody tr', table).forEach(function (tr) { if (calcRow(tr)) anyInvalid = true; });
      var changed = $$('.grade-input.changed', table).length;
      if (counter) counter.textContent = changed;
      if (submit) submit.disabled = anyInvalid;
      // Rata-rata per komponen (tfoot)
      $$('tfoot [data-avg-comp]', table).forEach(function (cell) {
        var id = cell.getAttribute('data-avg-comp'), vals = [];
        $$('.grade-input[data-comp="' + id + '"]', table).forEach(function (i) { var v = parseFloat(i.value.replace(',', '.')); if (!isNaN(v)) vals.push(v); });
        cell.textContent = vals.length ? fmt(vals.reduce(function (a, b) { return a + b; }, 0) / vals.length) : '–';
      });
    }

    table.addEventListener('input', function (e) { if (e.target.classList.contains('grade-input')) refresh(); });
    table.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || !e.target.classList.contains('grade-input')) return;
      e.preventDefault();
      var comp = e.target.getAttribute('data-comp');
      var col = $$('.grade-input[data-comp="' + comp + '"]', table);
      var idx = col.indexOf(e.target);
      if (col[idx + 1]) { col[idx + 1].focus(); col[idx + 1].select(); }
    });
    refresh();
  });

  /* ------------------------------------------------------------ Weight editor (total wajib 100%) */
  $$('[data-weight-editor]').forEach(function (editor) {
    var body = $('[data-rows]', editor), tpl = document.getElementById(editor.getAttribute('data-template'));
    var totalEl = $('[data-weight-total]', editor), submit = $('[data-weight-submit]', editor);
    var counter = $$('tr', body).length + 100;

    function refresh() {
      var total = 0;
      $$('input[data-weight]', body).forEach(function (i) { var v = parseFloat(i.value.replace(',', '.')); if (!isNaN(v)) total += v; });
      total = Math.round(total * 100) / 100;
      if (totalEl) {
        totalEl.textContent = fmt(total, 2) + '%';
        totalEl.className = 'chip ' + (Math.abs(total - 100) < 0.01 ? 'chip-success' : 'chip-danger');
      }
      var bar = $('[data-weight-bar]', editor);
      if (bar) { bar.style.width = Math.min(total, 100) + '%'; bar.className = Math.abs(total - 100) < 0.01 ? 'bar-green' : (total > 100 ? 'bar-red' : 'bar-teori'); }
      if (submit) submit.disabled = Math.abs(total - 100) > 0.01 || !$$('tr', body).length;
    }
    editor.addEventListener('input', refresh);
    editor.addEventListener('click', function (e) {
      if (e.target.closest('[data-add-row]') && tpl) {
        var html = tpl.innerHTML.replace(/__i__/g, String(counter++));
        body.insertAdjacentHTML('beforeend', html);
        var row = body.lastElementChild;
        if (row && row.animate) row.animate([{ opacity: 0, transform: 'translateY(-8px)' }, { opacity: 1, transform: 'none' }], { duration: 300 });
        refresh();
      }
      var rm = e.target.closest('[data-remove-row]');
      if (rm) {
        var tr = rm.closest('tr');
        if (tr.getAttribute('data-has-grades') === '1' && !window.confirm('Komponen ini sudah memiliki nilai. Menghapusnya akan menghapus nilai tersebut setelah disimpan. Lanjutkan?')) return;
        tr.remove(); refresh();
      }
    });
    refresh();
  });

  /* ------------------------------------------------------------ Server flash → toast */
  var flash = document.getElementById('flash-data');
  if (flash) {
    parseJSON(flash.textContent, []).forEach(function (f, i) { setTimeout(function () { toast(f.type, f.message); }, 250 + i * 200); });
  }
})();
