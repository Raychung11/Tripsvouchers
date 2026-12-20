// SLV Voucher Goodie — small client-side helpers.
(function () {
  // Confirm-on-click for forms with data-confirm
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form && form.dataset && form.dataset.confirm) {
      if (!window.confirm(form.dataset.confirm)) {
        e.preventDefault();
      }
    }
  });

  // Auto-dismiss flash alerts after 5 seconds.
  document.querySelectorAll('.alert.auto-dismiss').forEach(function (el) {
    setTimeout(function () { el.style.display = 'none'; }, 5000);
  });

  // Render QR codes for elements with data-qr
  function renderQRCodes() {
    if (typeof QRCode === 'undefined') return;
    document.querySelectorAll('[data-qr]').forEach(function (node) {
      if (node.dataset.qrRendered) return;
      const url = node.dataset.qr;
      const size = parseInt(node.dataset.qrSize || '240', 10);
      new QRCode(node, {
        text: url,
        width: size,
        height: size,
        colorDark: '#0f172a',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M,
      });
      node.dataset.qrRendered = '1';
    });
  }
  renderQRCodes();
  window.SLV = window.SLV || {};
  window.SLV.renderQRCodes = renderQRCodes;

  // Close any open <details data-lang-dropdown> when clicking outside,
  // and when one opens, close the others.
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details[data-lang-dropdown]').forEach(function (d) {
      if (d.open && !d.contains(e.target)) {
        d.open = false;
      }
    });
  });
  document.querySelectorAll('details[data-lang-dropdown]').forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (!d.open) return;
      document.querySelectorAll('details[data-lang-dropdown]').forEach(function (other) {
        if (other !== d) other.open = false;
      });
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('details[data-lang-dropdown][open]').forEach(function (d) {
        d.open = false;
      });
    }
  });


  // ── Vouchers remembered on this phone (browser storage only) ──────────
  var STORE = 'vg_vouchers';
  function readVouchers() {
    try { var a = JSON.parse(localStorage.getItem(STORE) || '[]'); return Array.isArray(a) ? a : []; }
    catch (e) { return []; }
  }
  function writeVouchers(list) {
    try { localStorage.setItem(STORE, JSON.stringify(list.slice(0, 20))); } catch (e) {}
  }
  var rv = document.querySelector('[data-remember-voucher]');
  if (rv && rv.dataset.code) {
    var item = {
      code: rv.dataset.code, title: rv.dataset.title || '', value: rv.dataset.value || '',
      expires: rv.dataset.expires || '', status: rv.dataset.status || '', at: Date.now()
    };
    writeVouchers([item].concat(readVouchers().filter(function (v) { return v && v.code !== item.code; })));
  }
  var box = document.querySelector('[data-phone-vouchers]');
  if (box) {
    var renderList = function () {
      var list = readVouchers();
      var ul = box.querySelector('ul');
      ul.textContent = '';
      box.hidden = list.length === 0;
      list.forEach(function (v) {
        if (!v || !/^[A-Za-z0-9-]+$/.test(String(v.code || ''))) return;
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.className = 'vg-pv';
        a.href = box.dataset.base + encodeURIComponent(v.code);
        var left = document.createElement('span');
        var strong = document.createElement('strong');
        strong.textContent = v.title || v.code;
        var small = document.createElement('small');
        small.textContent = v.code + (v.expires ? ' · ' + box.dataset.expires + ' ' + v.expires : '');
        left.appendChild(strong); left.appendChild(small);
        var val = document.createElement('span');
        val.className = 'shop-v-value';
        val.textContent = v.value || '';
        a.appendChild(left); a.appendChild(val);
        var btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'vg-forget';
        btn.textContent = box.dataset.forget || 'Remove';
        btn.addEventListener('click', function () {
          writeVouchers(readVouchers().filter(function (x) { return x && x.code !== v.code; }));
          renderList();
        });
        li.appendChild(a); li.appendChild(btn);
        ul.appendChild(li);
      });
    };
    renderList();
  }

  // ── Claim form: fill name + phone from the last claim on this phone ────
  var pf = document.querySelector('form[data-remember-profile]');
  if (pf) {
    try {
      var prof = JSON.parse(localStorage.getItem('vg_profile') || '{}') || {};
      var n = pf.querySelector('[name=name]'), ph = pf.querySelector('[name=phone]');
      if (n && !n.value && prof.name) n.value = prof.name;
      if (ph && !ph.value && prof.phone) ph.value = prof.phone;
    } catch (e) {}
    pf.addEventListener('submit', function () {
      try {
        localStorage.setItem('vg_profile', JSON.stringify({
          name: (pf.querySelector('[name=name]') || {}).value || '',
          phone: (pf.querySelector('[name=phone]') || {}).value || ''
        }));
      } catch (e) {}
    });
  }

  // Share button (Web Share API fallback to copy)
  document.querySelectorAll('[data-share]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const url = btn.dataset.share;
      const title = btn.dataset.shareTitle || document.title;
      const done = btn.dataset.shareDone || 'Copied!';
      const copyOnly = btn.dataset.shareMode === 'copy';
      if (!copyOnly && navigator.share) {
        navigator.share({ url: url, title: title }).catch(function () {});
      } else if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () {
          btn.textContent = '✓ ' + done;
        }).catch(function () { window.prompt(title, url); });
      } else {
        window.prompt(title, url);
      }
    });
  });
})();
