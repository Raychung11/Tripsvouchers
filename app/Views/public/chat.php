<?php
/** @var array $campaigns */
$company   = config('config.company', []);
$waNumber  = preg_replace('/\D+/', '', (string) ($company['whatsapp'] ?? ''));
$waLink    = $waNumber !== '' ? 'https://wa.me/' . $waNumber : '';
?>
<div class="container-sm" style="max-width:680px; margin:0 auto;">
  <div class="flex-between mb-1">
    <h1 class="mt-0 mb-0"><?= e(__('chat.title')) ?> 🤖</h1>
    <?php if ($waLink): ?>
      <a href="<?= e($waLink) ?>" target="_blank" rel="noopener"
         class="btn btn-whatsapp"
         aria-label="<?= e(__('chat.whatsapp_cta')) ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <path d="M20.5 3.5A10.9 10.9 0 0 0 12 .5 11 11 0 0 0 1 11.5c0 1.9.5 3.8 1.5 5.5L1 23l6.2-1.6a11 11 0 0 0 4.8 1.1h.1A11 11 0 0 0 23 11.6a10.9 10.9 0 0 0-2.5-8.1Zm-8.5 17h-.1a9.1 9.1 0 0 1-4.6-1.3l-.3-.2-3.7 1 1-3.6-.2-.3a9.1 9.1 0 1 1 16.9-4.5 9.1 9.1 0 0 1-9 8.9Zm5-6.8c-.3-.1-1.6-.8-1.9-.9s-.4-.1-.6.2-.7.9-.9 1.1-.3.2-.6 0a7.5 7.5 0 0 1-2.2-1.4 8.3 8.3 0 0 1-1.5-1.9c-.2-.3 0-.5.1-.6l.4-.5a2 2 0 0 0 .3-.4.4.4 0 0 0 0-.4c0-.1-.6-1.4-.8-2s-.5-.5-.6-.5h-.6a1.1 1.1 0 0 0-.8.4 3.3 3.3 0 0 0-1 2.5c0 1.5 1 2.9 1.2 3.1a11 11 0 0 0 4.3 3.8c.6.3 1.1.4 1.5.6a3.6 3.6 0 0 0 1.7.1 2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.6-.3Z"/>
        </svg>
        <span class="hide-sm" style="margin-left:6px;"><?= e(__('chat.whatsapp_cta')) ?></span>
      </a>
    <?php endif; ?>
  </div>
  <div class="chat-shell">
    <div class="chat-msgs" id="chat-msgs">
      <div class="chat-msg bot"><?= e(__('chat.welcome')) ?></div>
      <?php if (!empty($campaigns)): ?>
        <div class="chat-msg bot">
          🎁 <?= e(__('campaign.list_title')) ?>:
          <ul style="margin:6px 0 0; padding-left:1.2em;">
            <?php foreach (array_slice($campaigns, 0, 3) as $c): ?>
              <li><strong><?= e($c['campaign_name']) ?></strong> — <?= e(rm($c['voucher_value'])) ?>
                · <a href="<?= e(url('/claim/' . $c['id']) . '?src=guide') ?>"><?= e(__('chat.voucher_cta')) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <div class="chat-msg bot">📍 <?= e(__('chat.try_place')) ?></div>
    </div>
    <form class="chat-input" id="chat-form">
      <?= csrf_field() ?>
      <input type="text" class="input" name="message" id="chat-input" placeholder="<?= e(__('chat.placeholder')) ?>" autocomplete="off" required>
      <button class="btn btn-primary"><?= e(__('chat.send')) ?></button>
    </form>
    <?php if ($waLink): ?>
      <div class="chat-escalate">
        <span class="text-muted"><?= e(__('chat.escalate_prompt')) ?></span>
        <a href="<?= e($waLink) ?>" target="_blank" rel="noopener" class="chat-escalate-link">
          <?= e(__('chat.whatsapp_cta')) ?> →
        </a>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
$endpoint = url('/chat/message');
$voucher = __('chat.voucher_cta');
$loading = __('common.loading');
$redeemAt = __('chat.redeem_at');
\App\Core\View::pushScript('<script>
(function(){
  const form = document.getElementById("chat-form");
  const input = document.getElementById("chat-input");
  const list = document.getElementById("chat-msgs");
  const csrf = form.querySelector(\'[name=_csrf]\').value;
  function add(text, who) {
    const d = document.createElement("div");
    d.className = "chat-msg chat-text " + who;
    d.textContent = text;
    list.appendChild(d);
    list.scrollTop = list.scrollHeight;
    return d;
  }
  function addDirections(dir) {
    if (!dir || !dir.url || dir.url.indexOf("https://www.google.com/maps/") !== 0) return;
    const d = document.createElement("div");
    d.className = "chat-msg bot";
    const a = document.createElement("a");
    a.className = "chat-directions";
    a.href = dir.url; a.target = "_blank"; a.rel = "noopener";
    a.textContent = "🧭 " + dir.label;
    d.appendChild(a);
    list.appendChild(d);
    list.scrollTop = list.scrollHeight;
  }
  function addCampaigns(cards, nearby) {
    if (!cards || !cards.length) return;
    const d = document.createElement("div");
    d.className = "chat-msg bot chat-vouchers";
    if (nearby && nearby.title) {
      const h = document.createElement("div");
      h.className = "chat-vouchers-title";
      h.textContent = "📍 " + nearby.title;
      d.appendChild(h);
    }
    cards.slice(0,3).forEach(c => {
      const card = document.createElement("a");
      card.className = "chat-voucher";
      card.href = c.claim_url;
      card.innerHTML = "<span class=\"cv-top\"><strong></strong><span class=\"cv-value\"></span></span>"
        + "<span class=\"cv-meta\"></span><span class=\"cv-cta\"></span>";
      card.querySelector("strong").textContent = "🎁 " + c.name;
      card.querySelector(".cv-value").textContent = c.value;
      const meta = [];
      if (c.merchant) meta.push("' . addslashes($redeemAt) . ' " + c.merchant + (c.where ? ", " + c.where : ""));
      if (c.distance) meta.push(c.distance);
      const m = card.querySelector(".cv-meta");
      if (meta.length) m.textContent = meta.join(" · "); else m.remove();
      card.querySelector(".cv-cta").textContent = "' . addslashes($voucher) . ' →";
      d.appendChild(card);
    });
    list.appendChild(d);
    list.scrollTop = list.scrollHeight;
  }
  form.addEventListener("submit", async function(e){
    e.preventDefault();
    const msg = input.value.trim();
    if (!msg) return;
    add(msg, "user");
    input.value = "";
    const loading = add("' . addslashes($loading) . '", "bot");
    try {
      const fd = new FormData();
      fd.append("_csrf", csrf);
      fd.append("message", msg);
      const res = await fetch("' . $endpoint . '", { method: "POST", body: fd });
      const data = await res.json();
      loading.remove();
      add(data.reply || "...", "bot");
      addDirections(data.directions);
      addCampaigns(data.campaigns, data.nearby);
    } catch (err) {
      loading.textContent = "Sorry, something went wrong.";
    }
  });
})();
</script>');
?>
