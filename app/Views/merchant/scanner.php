<?php /** @var array $merchant */ /** @var bool $can_redeem */ /** @var string $reason */ ?>
<h1 class="mt-0"><?= e(__('merchant.scan_title')) ?></h1>
<p class="text-muted"><?= e(__('merchant.scan_hint')) ?></p>

<?php if (!$can_redeem): ?>
  <div class="alert alert-error">⚠️ <?= e($reason) ?></div>
<?php endif; ?>

<div class="card">
  <div id="qr-result" class="alert alert-info hidden"></div>
  <div id="qr-confirm" class="vg-confirm" hidden>
    <h3><?= e(__('ux.confirm_title')) ?></h3>
    <dl>
      <dt><?= e(__('ux.campaign')) ?></dt><dd data-f="campaign"></dd>
      <dt><?= e(__('ux.value')) ?></dt><dd data-f="value"></dd>
      <dt><?= e(__('ux.customer')) ?></dt><dd data-f="customer"></dd>
      <dt><?= e(__('voucher.code')) ?></dt><dd data-f="voucher_code" class="font-mono"></dd>
      <dt><?= e(__('ux.expires')) ?></dt><dd data-f="expires"></dd>
    </dl>
    <p class="text-muted" style="font-size:.85rem; margin:0 0 10px;" data-f="fee_note"></p>
    <div class="vg-confirm-actions">
      <button type="button" class="btn btn-outline" data-act="cancel"><?= e(__('ux.cancel')) ?></button>
      <button type="button" class="btn btn-primary" data-act="confirm"><?= e(__('ux.confirm_btn')) ?></button>
    </div>
  </div>
  <div class="scanner-frame">
    <div id="qr-reader"></div>
  </div>
  <p class="text-muted text-center mt-1" style="font-size:.85rem;"><?= e(__('ux.camera_needed')) ?></p>

  <hr>
  <h3 class="mt-0"><?= e(__('merchant.manual_entry')) ?></h3>
  <form method="post" action="<?= e(url('/merchant/scanner/redeem')) ?>" id="manual-form">
    <?= csrf_field() ?>
    <div class="field">
      <label><?= e(__('merchant.voucher_code')) ?></label>
      <input class="input" name="code" placeholder="SLV-XXX-2026-XXXXXX" required <?= $can_redeem ? '' : 'disabled' ?>>
    </div>
    <button class="btn btn-primary btn-lg btn-block" <?= $can_redeem ? '' : 'disabled' ?>><?= e(__('merchant.redeem')) ?></button>
  </form>
</div>

<?php
$endpoint = url('/merchant/scanner/redeem');
$checkUrl = url('/merchant/scanner/check');
$canRedeemJs = $can_redeem ? 'true' : 'false';
$T = json_encode([
    'checking'      => __('ux.checking'),
    'no_camera'     => __('ux.no_camera'),
    'camera_error'  => __('ux.camera_error'),
    'network_error' => __('ux.network_error'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
\App\Core\View::pushScript('<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.10/html5-qrcode.min.js"></script>');
\App\Core\View::pushScript('<script>
(function(){
  if (!' . $canRedeemJs . ') return;
  const T = ' . $T . ';
  const csrf = document.querySelector(\'#manual-form [name=_csrf]\').value;
  const result = document.getElementById("qr-result");
  const box = document.getElementById("qr-confirm");
  let busy = false, pending = null, reader = null, camId = null;
  function show(text, cls){
    result.className = "alert alert-" + cls;
    result.textContent = text;
    result.classList.remove("hidden");
  }
  function hideMsg(){ result.classList.add("hidden"); }
  async function post(url, payload){
    const fd = new FormData();
    fd.append("_csrf", csrf);
    Object.keys(payload).forEach(k => fd.append(k, payload[k]));
    const res = await fetch(url, { method: "POST", body: fd, headers: { "X-Requested-With": "XMLHttpRequest" } });
    return res.json();
  }
  function beep(){
    try { if (navigator.vibrate) navigator.vibrate(120); } catch (e) {}
    try {
      const C = window.AudioContext || window.webkitAudioContext; if (!C) return;
      const ctx = new C(), o = ctx.createOscillator(), g = ctx.createGain();
      o.frequency.value = 880; g.gain.value = 0.15; o.connect(g); g.connect(ctx.destination);
      o.start(); setTimeout(() => { o.stop(); ctx.close(); }, 180);
    } catch (e) {}
  }
  async function check(payload){
    if (busy) return; busy = true;
    show(T.checking, "info");
    try {
      const data = await post("' . $checkUrl . '", payload);
      if (data.ok) {
        hideMsg();
        pending = data.voucher_code;
        box.querySelectorAll("[data-f]").forEach(el => { el.textContent = data[el.dataset.f] || "—"; });
        box.hidden = false;
        box.scrollIntoView({ behavior: "smooth", block: "center" });
      } else {
        show("❌ " + (data.message || "Error"), "error");
        busy = false; restart();
      }
    } catch (e) { show(T.network_error, "error"); busy = false; restart(); }
  }
  async function confirmRedeem(){
    if (!pending) return;
    const btn = box.querySelector("[data-act=confirm]"); btn.disabled = true;
    try {
      const data = await post("' . $endpoint . '", { code: pending });
      box.hidden = true;
      if (data.ok) {
        beep();
        show("✅ " + data.message + " · " + data.voucher_code, "success");
        setTimeout(() => location.href = "' . url('/merchant/redemptions') . '", 1800);
      } else {
        show("❌ " + (data.message || "Error"), "error");
        btn.disabled = false; pending = null; busy = false; restart();
      }
    } catch (e) { show(T.network_error, "error"); btn.disabled = false; }
  }
  box.querySelector("[data-act=confirm]").addEventListener("click", confirmRedeem);
  box.querySelector("[data-act=cancel]").addEventListener("click", function(){
    box.hidden = true; pending = null; busy = false; hideMsg(); restart();
  });
  function restart(){
    if (!reader || !camId) return;
    reader.start(camId, { fps: 10, qrbox: { width: 240, height: 240 } }, onScan, () => {}).catch(() => {});
  }
  function onScan(decoded){
    if (busy) return;
    reader.stop().catch(() => {});
    check({ token: decoded });
  }
  if (window.Html5Qrcode) {
    reader = new Html5Qrcode("qr-reader");
    Html5Qrcode.getCameras().then(cams => {
      if (!cams || !cams.length) { show(T.no_camera, "warning"); return; }
      camId = cams[cams.length - 1].id;
      reader.start(camId, { fps: 10, qrbox: { width: 240, height: 240 } }, onScan, () => {})
        .catch(err => show(T.camera_error + " " + err, "error"));
    }).catch(() => show(T.no_camera, "warning"));
  } else {
    show(T.no_camera, "warning");
  }

  const manual = document.getElementById("manual-form");
  manual.addEventListener("submit", function(e){
    e.preventDefault();
    const code = manual.querySelector("[name=code]").value.trim();
    if (code) { if (reader) reader.stop().catch(() => {}); busy = false; check({ code }); }
  });
})();
</script>');
?>
