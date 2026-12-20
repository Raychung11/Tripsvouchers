<?php
/**
 * Mobile bottom-tab navigation, native-web-app style.
 *
 * - Always-visible 5-button bar fixed to the bottom of the viewport on
 *   screens < 880px wide; hidden on desktop where the topbar/sidebar
 *   already provide navigation.
 * - Tabs adapt to the current actor role (visitor / merchant / admin).
 * - 5th button is "More" — opens a slide-up bottom sheet listing the
 *   secondary destinations + language switcher + auth links.
 * - Safe-area aware (iOS notch / home indicator handled via env()).
 *
 * Styles + script are co-located inside this partial so a single file
 * upload deploys the whole mobile-nav component end-to-end.
 */

require_once SLV_ROOT . '/app/Views/partials/ui_icons.php';

$role = \App\Core\Auth::role();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$lang = \App\Core\Lang::current();
$backUrl = urlencode($_SERVER['REQUEST_URI'] ?? '/');

$isActive = function (string $url) use ($path): bool {
    if ($url === '/')         return $path === '/';
    if ($url === '/admin')    return $path === '/admin' || $path === '/admin/dashboard';
    if ($url === '/merchant') return $path === '/merchant' || $path === '/merchant/dashboard';
    if ($url === '/my')       return $path === '/my' || $path === '/my/vouchers' || str_starts_with($path, '/my/');
    return $path === $url || str_starts_with($path, $url . '/');
};

// Role-specific tabs (max 4 + "More" = 5 total)
if ($role === 'admin' || $role === 'gov') {
    $tabs = [
        ['url' => '/admin',                'icon' => 'chart', 'label' => __('admin.dashboard')],
        ['url' => '/admin/merchants',      'icon' => 'store', 'label' => __('admin.merchants')],
        ['url' => '/admin/campaigns',      'icon' => 'target', 'label' => __('admin.campaigns')],
        ['url' => '/admin/analytics',      'icon' => 'grid', 'label' => __('admin.analytics')],
    ];
    $more = [
        ['url' => '/admin/locations',   'label' => __('admin.locations')],
        ['url' => '/admin/vouchers',    'label' => __('admin.vouchers')],
        ['url' => '/admin/redemptions', 'label' => __('admin.redemptions')],
        ['url' => '/admin/payments',    'label' => __('adm.payments')],
        ['url' => '/admin/wallet',      'label' => __('admin.wallet')],
        ['url' => '/admin/meta',        'label' => __('admin.meta.nav')],
    ];
    if ($role === 'admin') {
        $more[] = ['url' => '/admin/site',     'label' => __('admin.site_settings')];
        $more[] = ['url' => '/admin/staff',    'label' => __('adm.staff')];
        $more[] = ['url' => '/admin/activity', 'label' => __('adm.activity')];
    }
    $more[] = ['url' => '/admin/account', 'label' => __('adm.my_account')];
    $logoutUrl = '/admin/logout';
} elseif ($role === 'merchant') {
    $tabs = [
        ['url' => '/merchant',             'icon' => 'chart', 'label' => __('merchant.dashboard')],
        ['url' => '/merchant/scanner',     'icon' => 'scan', 'label' => __('merchant.scanner')],
        ['url' => '/merchant/wallet',      'icon' => 'wallet', 'label' => __('merchant.wallet')],
        ['url' => '/merchant/redemptions', 'icon' => 'list', 'label' => __('merchant.redemptions')],
    ];
    $more = [
        ['url' => '/merchant/subscription', 'label' => __('merchant.subscription')],
        ['url' => '/merchant/marketing',    'label' => __('merchant.marketing')],
        ['url' => '/merchant/campaigns',    'label' => __('merchant.campaigns')],
        ['url' => '/merchant/profile',      'label' => __('merchant.profile')],
    ];
    $logoutUrl = '/merchant/logout';
} else {
    // Visitor (anonymous or signed in via /my)
    $tabs = [
        ['url' => '/',           'icon' => 'home', 'label' => __('nav.home')],
        ['url' => '/campaigns',  'icon' => 'ticket', 'label' => __('ui.tab_vouchers')],
        ['url' => '/chat',       'icon' => 'chat', 'label' => __('ui.sc_ai')],
        ['url' => '/my',         'icon' => 'user', 'label' => __('nav.my_vouchers')],
    ];
    $more = [
        ['url' => '/merchants',     'label' => __('nav.merchants')],
        ['url' => '/for-merchants', 'label' => __('for_merchants.nav')],
        ['url' => '/about',         'label' => __('nav.about')],
        ['url' => '/contact',       'label' => __('footer.col_contact')],
        ['url' => '/privacy',       'label' => __('footer.link_privacy')],
        ['url' => '/terms',         'label' => __('footer.link_terms')],
        ['url' => '/merchant/login','label' => __('merchant.login_title')],
    ];
    // Visitor "logout" — only show when /my session is active
    $logoutUrl = !empty($_SESSION['visitor_phone_last9']) ? '/my/logout' : null;
}

$languages = [
    'ms' => ['flag' => '🇲🇾', 'label' => 'Bahasa Melayu'],
    'en' => ['flag' => '🇬🇧', 'label' => 'English'],
    'zh' => ['flag' => '🇨🇳', 'label' => '中文'],
];
?>
<style>
/* ── Floating bottom tab bar (rounded, wallet-app style) ────────────── */
.mobile-nav { display: none; }
@media (max-width: 879px) {
  .mobile-nav {
    display: grid; grid-auto-flow: column; grid-auto-columns: 1fr;
    position: fixed; z-index: 90;
    left: 12px; right: 12px;
    bottom: calc(10px + env(safe-area-inset-bottom, 0));
    padding: 6px;
    background: rgba(255,255,255,.86);
    backdrop-filter: saturate(180%) blur(18px);
    -webkit-backdrop-filter: saturate(180%) blur(18px);
    border: 1px solid rgba(15,23,42,.08);
    border-radius: 999px;
    box-shadow: 0 10px 30px rgba(15,23,42,.16), 0 2px 6px rgba(15,23,42,.06);
  }
  /* Reserve space at the bottom so content isn't hidden behind the bar */
  body { padding-bottom: calc(92px + env(safe-area-inset-bottom, 0)); }
  /* Hide the topbar text links on mobile — bottom nav takes over */
  .topbar nav > a { display: none !important; }
  .topbar { box-shadow: none; }
}
.mn-tab {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 2px; padding: 7px 2px; min-height: 56px;
  text-decoration: none; color: #1f2937;
  background: transparent; border: 0; cursor: pointer;
  font-family: inherit; border-radius: 999px;
  position: relative;
  transition: background .15s ease, color .15s ease;
  -webkit-tap-highlight-color: transparent;
}
.mn-tab:hover, .mn-tab:focus-visible { color: #1f2937; text-decoration: none; outline: none; background: rgba(15,23,42,.05); }
.mn-tab.active { background: rgba(15,23,42,.08); color: #0f172a; }
.mn-tab.active .mn-label { font-weight: 700; }
.mn-icon { line-height: 1; display: grid; place-items: center; }
.mn-icon .ui-ico { width: 25px; height: 25px; stroke-width: 1.9; }
.mn-tab.active .mn-icon .ui-ico { stroke-width: 2.3; }
.mn-label { font-size: .68rem; font-weight: 600; line-height: 1.1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }

/* ── Slide-up "More" sheet ──────────────────────────────────────────── */
.mobile-sheet {
  position: fixed; inset: 0; z-index: 110;
  visibility: hidden; opacity: 0;
  transition: opacity .2s ease, visibility .2s ease;
}
.mobile-sheet.open { visibility: visible; opacity: 1; }
.ms-backdrop {
  position: absolute; inset: 0; background: rgba(15,23,42,.55);
  cursor: pointer;
}
.ms-panel {
  position: absolute; bottom: 0; left: 0; right: 0;
  background: #fff; border-radius: 18px 18px 0 0;
  padding: 12px 16px calc(20px + env(safe-area-inset-bottom, 0));
  transform: translateY(100%);
  transition: transform .25s cubic-bezier(.32,.72,.32,1);
  max-height: 88vh; overflow-y: auto;
  box-shadow: 0 -10px 40px rgba(15,23,42,.25);
}
.mobile-sheet.open .ms-panel { transform: translateY(0); }
.ms-handle {
  width: 40px; height: 4px; background: #cbd5e1;
  border-radius: 2px; margin: 4px auto 16px;
}
.ms-title { font-size: .78rem; text-transform: uppercase; letter-spacing: .08em;
  color: #64748b; margin: 14px 4px 8px; font-weight: 700; }
.ms-list { list-style: none; padding: 0; margin: 0;
  display: flex; flex-direction: column; gap: 2px; }
.ms-list a, .ms-list button {
  display: flex; align-items: center; gap: 12px;
  padding: 12px 14px; border-radius: 10px;
  color: #0f172a; text-decoration: none; font-size: .96rem;
  background: transparent; border: 0; width: 100%;
  font-family: inherit; cursor: pointer; text-align: left;
}
.ms-list a:hover, .ms-list button:hover { background: #f1f5f9; text-decoration: none; }
.ms-list a.active { background: var(--c-primary-lt, #EAF6FF); color: var(--c-primary-dk, #093479); font-weight: 600; }
.ms-list .arrow { margin-left: auto; color: #94a3b8; }
.ms-langs { display: flex; gap: 6px; flex-wrap: wrap; padding: 4px; }
.ms-langs a {
  flex: 1; min-width: 90px; text-align: center;
  padding: 10px; border-radius: 10px; background: #f1f5f9;
  font-size: .9rem; color: #0f172a; text-decoration: none;
}
.ms-langs a.active { background: var(--c-primary, #0D47A1); color: #fff; }
.ms-logout { border-top: 1px solid var(--c-border, #e5e7eb); margin-top: 12px; padding-top: 8px; }
.ms-logout button { color: #dc2626; font-weight: 600; }

/* Lock body scroll while sheet is open */
body.sheet-open { overflow: hidden; }
</style>

<nav class="mobile-nav" role="navigation" aria-label="Primary mobile navigation">
  <?php foreach ($tabs as $t):
    $active  = $isActive($t['url']);
    $primary = !empty($t['primary']);
    $cls = array_filter(['mn-tab', $active ? 'active' : '', $primary ? 'primary' : '']);
  ?>
    <a href="<?= e(url($t['url'])) ?>"
       class="<?= e(implode(' ', $cls)) ?>"
       <?= $active ? 'aria-current="page"' : '' ?>>
      <span class="mn-icon"><?= ui_icon($t['icon']) ?></span>
      <span class="mn-label"><?= e($t['label']) ?></span>
    </a>
  <?php endforeach; ?>
  <button type="button" class="mn-tab" data-mobile-more aria-haspopup="true" aria-controls="mobileSheet">
    <span class="mn-icon"><?= ui_icon('menu') ?></span>
    <span class="mn-label"><?= e(__('nav.more')) ?></span>
  </button>
</nav>

<div class="mobile-sheet" id="mobileSheet" data-mobile-sheet aria-hidden="true">
  <div class="ms-backdrop" data-mobile-close></div>
  <div class="ms-panel" role="dialog" aria-modal="true" aria-label="<?= e(__('nav.more')) ?>">
    <div class="ms-handle" data-mobile-close></div>

    <?php if (!empty($more)): ?>
      <div class="ms-title"><?= e(__('nav.more')) ?></div>
      <ul class="ms-list">
        <?php foreach ($more as $m): ?>
          <li>
            <a href="<?= e(url($m['url'])) ?>" class="<?= $isActive($m['url']) ? 'active' : '' ?>">
              <span><?= e($m['label']) ?></span>
              <span class="arrow">›</span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <div class="ms-title"><?= e(__('common.language')) ?></div>
    <div class="ms-langs">
      <?php foreach ($languages as $code => $info): ?>
        <a href="<?= e(url('/lang/' . $code)) ?>?back=<?= e($backUrl) ?>"
           class="<?= $lang === $code ? 'active' : '' ?>">
          <?= $info['flag'] ?> <?= e($info['label']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($logoutUrl): ?>
      <div class="ms-logout">
        <ul class="ms-list">
          <li>
            <form method="post" action="<?= e(url($logoutUrl)) ?>" style="margin:0;">
              <?= csrf_field() ?>
              <button type="submit">
                ↩ <?= e(__('nav.logout')) ?>
              </button>
            </form>
          </li>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  var sheet = document.querySelector('[data-mobile-sheet]');
  if (!sheet) return;
  var openBtn = document.querySelector('[data-mobile-more]');
  var closers = sheet.querySelectorAll('[data-mobile-close]');

  function open() {
    sheet.classList.add('open');
    sheet.setAttribute('aria-hidden', 'false');
    document.body.classList.add('sheet-open');
    if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
  }
  function close() {
    sheet.classList.remove('open');
    sheet.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('sheet-open');
    if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
  }
  if (openBtn) openBtn.addEventListener('click', function () {
    sheet.classList.contains('open') ? close() : open();
  });
  closers.forEach(function (el) { el.addEventListener('click', close); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sheet.classList.contains('open')) close();
  });
  // Close after clicking any link inside the sheet (back-forward UX)
  sheet.querySelectorAll('a').forEach(function (a) {
    a.addEventListener('click', function () { setTimeout(close, 50); });
  });
})();
</script>
