<?php
/**
 * Home — mobile-first "wallet app" layout.
 *
 * Gradient header (language + search + offer summary), a white shortcut card,
 * info tiles, a swipeable banner carousel, icon rows, section cards and a
 * help block. Data comes only from the existing $campaigns list plus the same
 * public merchant listing the /merchants page uses.
 *
 * @var array $campaigns
 */
require_once SLV_ROOT . '/app/Views/partials/ui_icons.php';

$introHtml = \App\Core\Html::clean(\App\Models\Setting::get('intro_home_html'));
$heroImg   = \App\Models\Setting::get('hero_home_image');
$signedIn  = !empty($_SESSION['visitor_phone_last9']);
$lang      = \App\Core\Lang::current();
$backUrl   = urlencode($_SERVER['REQUEST_URI'] ?? '/');

$languages = [
    'ms' => ['flag' => '🇲🇾', 'short' => 'BM'],
    'en' => ['flag' => '🇬🇧', 'short' => 'EN'],
    'zh' => ['flag' => '🇨🇳', 'short' => '中文'],
];
$curLang = $languages[$lang] ?? $languages['ms'];

$campaigns = $campaigns ?? [];
$count     = count($campaigns);
$maxValue  = 0.0;
$types     = [];
$areas     = [];
foreach ($campaigns as $c) {
    $maxValue = max($maxValue, (float) $c['voucher_value']);
    $types[$c['voucher_type']] = ($types[$c['voucher_type']] ?? 0) + 1;
    $area = trim((string) ($c['location_name'] ?? ''));
    if ($area !== '') {
        $key = (string) ($c['location_slug'] ?? $area);
        if (!isset($areas[$key])) {
            $areas[$key] = ['name' => $area, 'n' => 0];
        }
        $areas[$key]['n']++;
    }
}
arsort($types);
uasort($areas, fn ($a, $b) => $b['n'] <=> $a['n']);

try {
    $partnerCount = count(\App\Models\Merchant::publicListing());
} catch (\Throwable) {
    $partnerCount = 0;
}

$featured = $campaigns[0] ?? null;
$banners  = array_slice($campaigns, 0, 6);
$forYou   = array_slice($campaigns, 1, 3);
$rest     = array_slice($campaigns, 0, 16);

// Banner palettes (index-based so neighbours differ)
$palettes = [
    ['#1E3FD8', '#6A4CFF'],
    ['#0E7C86', '#1FB58F'],
    ['#C2410C', '#F59E0B'],
    ['#7C2D92', '#E0457B'],
    ['#0D47A1', '#2BA3E0'],
    ['#14532D', '#4CAF50'],
];
$tints = ['tint-orange', 'tint-violet', 'tint-blue', 'tint-green', 'tint-pink', 'tint-teal'];
$areaUrl = fn (string $key) => url('/campaigns') . '?area=' . rawurlencode($key);
$typeUrl = fn (string $t) => url('/campaigns') . '?type=' . rawurlencode($t);
?>

<div class="w-home">

  <!-- ── Gradient header ─────────────────────────────────────────── -->
  <section class="w-head"<?php if ($heroImg): ?> style="background: linear-gradient(135deg, rgba(11,63,176,.90) 0%, rgba(46,63,214,.82) 45%, rgba(106,76,255,.78) 100%), url('<?= e(asset_or_upload($heroImg)) ?>') center/cover;"<?php endif; ?>>
    <div class="w-head-glow" aria-hidden="true"></div>

    <div class="w-head-slot" data-sticky-slot>
    <div class="w-head-bar" data-sticky-bar>
      <details class="w-lang" data-lang-dropdown>
        <summary aria-label="<?= e(__('common.language')) ?>">
          <span class="flag"><?= $curLang['flag'] ?></span>
          <span class="short"><?= e($curLang['short']) ?></span>
          <?= ui_icon('chevdown', 'sm') ?>
        </summary>
        <div class="lang-menu">
          <?php foreach (['ms' => 'Bahasa Melayu', 'en' => 'English', 'zh' => '中文'] as $code => $label): ?>
            <a href="<?= e(url('/lang/' . $code)) ?>?back=<?= e($backUrl) ?>"
               class="lang-option <?= $lang === $code ? 'active' : '' ?>">
              <span class="flag"><?= $languages[$code]['flag'] ?></span>
              <span class="label"><?= e($label) ?></span>
              <?php if ($lang === $code): ?><span class="check">✓</span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </details>

      <form class="w-search" action="<?= e(url('/campaigns')) ?>" method="get" role="search">
        <?= ui_icon('search') ?>
        <input type="search" name="q" placeholder="<?= e(__('ui.search_placeholder')) ?>"
               aria-label="<?= e(__('ui.search_placeholder')) ?>" autocomplete="off">
        <span class="w-hot"><?= ui_icon('flame', 'sm') ?><?= e(__('ui.hot')) ?></span>
      </form>
    </div>
    </div>

    <div class="w-summary">
      <div>
        <div class="w-sum-label"><?= e(__('ui.live_offers_label')) ?></div>
        <div class="w-sum-value"><?= e(__('ui.offers_count', ['n' => $count])) ?></div>
        <?php if ($maxValue > 0): ?>
          <div class="w-sum-sub"><?= e(__('ui.worth_up_to', ['amount' => rm($maxValue)])) ?></div>
        <?php endif; ?>
      </div>
      <a class="w-sum-btn" href="<?= e(url($signedIn ? '/my/vouchers' : '/my')) ?>">
        <?= e(__('ui.my_vouchers_btn')) ?> <?= ui_icon('chevron', 'sm') ?>
      </a>
    </div>
  </section>

  <!-- ── Shortcut card ───────────────────────────────────────────── -->
  <nav class="w-shortcuts" aria-label="<?= e(__('ui.shortcuts')) ?>">
    <a href="<?= e(url('/campaigns')) ?>" class="w-sc">
      <span class="w-sc-ico tint-orange"><?= ui_icon('gift') ?></span>
      <span class="w-sc-lbl"><?= e(__('ui.sc_claim')) ?></span>
    </a>
    <a href="<?= e(url($signedIn ? '/my/vouchers' : '/my')) ?>" class="w-sc">
      <span class="w-sc-ico tint-violet"><?= ui_icon('ticket') ?></span>
      <span class="w-sc-lbl"><?= e(__('ui.sc_my')) ?></span>
    </a>
    <a href="<?= e(url('/chat')) ?>" class="w-sc">
      <span class="w-sc-ico tint-blue"><?= ui_icon('chat') ?></span>
      <span class="w-sc-lbl"><?= e(__('ui.sc_ai')) ?></span>
    </a>
    <a href="<?= e(url('/merchants')) ?>" class="w-sc">
      <span class="w-sc-ico tint-green"><?= ui_icon('store') ?></span>
      <span class="w-sc-lbl"><?= e(__('ui.sc_merchants')) ?></span>
    </a>
  </nav>

  <!-- ── Info tiles ──────────────────────────────────────────────── -->
  <section class="w-tiles">
    <div class="w-tiles-col">
      <a class="w-tile" href="<?= e(url('/about')) ?>">
        <span class="w-tile-ico tint-orange"><?= ui_icon('compass') ?></span>
        <span>
          <strong><?= e(__('ui.how_tile_title')) ?></strong>
          <small><?= e(__('ui.how_tile_sub')) ?></small>
        </span>
      </a>
      <a class="w-tile" href="<?= e(url('/merchants')) ?>">
        <span class="w-tile-ico tint-green"><?= ui_icon('store') ?></span>
        <span>
          <strong><?= e(__('ui.partners_title')) ?></strong>
          <span class="w-chip"><?= e(__('ui.partners_count', ['n' => $partnerCount])) ?></span>
        </span>
      </a>
    </div>

    <?php if ($featured): ?>
      <a class="w-tile w-tile-feature" href="<?= e(url('/campaigns/' . $featured['id'])) ?>">
        <div class="w-feat-top">
          <span class="w-feat-badge"><?= ui_icon(ui_type_icon((string) $featured['voucher_type'])) ?></span>
          <span>
            <small class="w-eyebrow"><?= e(__('ui.featured')) ?></small>
            <strong class="w-clamp2"><?= e($featured['campaign_name']) ?></strong>
          </span>
        </div>
        <div class="w-feat-box">
          <span>
            <small><?= e(__('ui.worth')) ?></small>
            <strong><?= e(rm($featured['voucher_value'])) ?></strong>
          </span>
          <span class="w-round-btn"><?= ui_icon('arrow') ?></span>
        </div>
      </a>
    <?php else: ?>
      <a class="w-tile w-tile-feature" href="<?= e(url('/chat')) ?>">
        <div class="w-feat-top">
          <span class="w-feat-badge"><?= ui_icon('chat') ?></span>
          <span><strong><?= e(__('nav.chat')) ?></strong></span>
        </div>
        <div class="w-feat-box">
          <span><small><?= e(__('home.cta_ai')) ?></small></span>
          <span class="w-round-btn"><?= ui_icon('arrow') ?></span>
        </div>
      </a>
    <?php endif; ?>
  </section>

  <!-- ── Banner carousel ─────────────────────────────────────────── -->
  <?php if (!empty($banners)): ?>
    <section class="w-carousel" data-carousel aria-roledescription="carousel">
      <div class="w-track" data-track>
        <?php foreach ($banners as $i => $c):
          [$g1, $g2] = $palettes[$i % count($palettes)];
          $bg = 'linear-gradient(120deg,' . $g1 . ',' . $g2 . ')';
          if (!empty($c['banner_image'])) {
              $bg = 'linear-gradient(100deg,rgba(10,20,60,.82) 10%,rgba(10,20,60,.15) 75%),url(\'' . e(asset_or_upload($c['banner_image'])) . '\') center/cover';
          }
        ?>
          <a class="w-slide" href="<?= e(url('/campaigns/' . $c['id'])) ?>" style="background:<?= $bg ?>;">
            <span class="w-slide-art" aria-hidden="true"><?= ui_icon(ui_type_icon((string) $c['voucher_type'])) ?></span>
            <span class="w-slide-body">
              <span class="w-slide-type"><?= e(__('campaign.types.' . $c['voucher_type'])) ?></span>
              <span class="w-slide-title"><?= e($c['campaign_name']) ?></span>
              <?php if (!empty($c['location_name'])): ?>
                <span class="w-slide-meta"><?= ui_icon('pin', 'sm') ?><?= e($c['location_name']) ?></span>
              <?php endif; ?>
              <span class="w-slide-cta"><?= e(__('ui.promo_claim')) ?> · <?= e(rm($c['voucher_value'])) ?></span>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if (count($banners) > 1): ?>
        <div class="w-dots" data-dots>
          <?php foreach ($banners as $i => $c): ?>
            <button type="button" class="<?= $i === 0 ? 'on' : '' ?>" aria-label="<?= $i + 1 ?>" data-dot="<?= $i ?>"></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- ── Recommended (voucher types) ─────────────────────────────── -->
  <section class="w-section-plain">
    <div class="w-row-head">
      <h2><?= e(__('ui.recommended')) ?></h2>
      <a href="<?= e(url('/campaigns')) ?>" class="w-more"><?= e(__('ui.see_all')) ?> <?= ui_icon('chevron', 'sm') ?></a>
    </div>
    <div class="w-icon-row">
      <?php $n = 0; foreach ($types as $t => $cnt): if ($n++ >= 3) break; ?>
        <a href="<?= e($typeUrl((string) $t)) ?>" class="w-ir">
          <span class="w-ir-ico <?= $tints[$n % count($tints)] ?>">
            <?= ui_icon(ui_type_icon((string) $t)) ?>
            <?php if ($n === 1): ?><span class="w-badge"><?= e(__('ui.hot_short')) ?></span><?php endif; ?>
          </span>
          <span class="w-ir-lbl"><?= e(__('campaign.types.' . $t)) ?></span>
        </a>
      <?php endforeach; ?>
      <a href="<?= e(url('/chat')) ?>" class="w-ir">
        <span class="w-ir-ico tint-blue"><?= ui_icon('chat') ?></span>
        <span class="w-ir-lbl"><?= e(__('ui.sc_ai')) ?></span>
      </a>
    </div>
  </section>

  <!-- ── Explore by area ─────────────────────────────────────────── -->
  <?php if (!empty($areas)): ?>
    <section class="w-section-plain" id="areas">
      <div class="w-row-head">
        <h2><?= e(__('ui.areas')) ?></h2>
      </div>
      <div class="w-icon-row">
        <?php $n = 0; foreach ($areas as $key => $a): if ($n++ >= 3) break; ?>
          <a href="<?= e($areaUrl((string) $key)) ?>" class="w-ir">
            <span class="w-ir-ico <?= $tints[($n + 2) % count($tints)] ?>"><?= ui_icon('pin') ?></span>
            <span class="w-ir-lbl"><?= e($a['name']) ?></span>
          </a>
        <?php endforeach; ?>
        <a href="<?= e(url('/campaigns')) ?>" class="w-ir">
          <span class="w-ir-ico tint-gray"><?= ui_icon('menu') ?></span>
          <span class="w-ir-lbl"><?= e(__('ui.more')) ?></span>
        </a>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($introHtml): ?>
    <section class="w-card w-intro">
      <?= $introHtml /* admin-controlled HTML, intentionally unescaped */ ?>
    </section>
  <?php endif; ?>

  <!-- ── Vouchers for you ────────────────────────────────────────── -->
  <?php if (!empty($forYou)): ?>
    <section class="w-card">
      <div class="w-card-head">
        <span class="w-mini-ico tint-blue"><?= ui_icon('ticket', 'sm') ?></span>
        <h2><?= e(__('ui.for_you')) ?></h2>
      </div>
      <div class="w-split">
        <?php $big = $forYou[0]; ?>
        <a class="w-cell w-cell-tall bg-mint" href="<?= e(url('/campaigns/' . $big['id'])) ?>">
          <strong class="w-clamp2"><?= e($big['campaign_name']) ?></strong>
          <small><?= e($big['location_name'] ?? '') ?> · <?= e(rm($big['voucher_value'])) ?></small>
          <span class="w-pill-btn"><?= e(__('ui.claim')) ?></span>
          <span class="w-cell-art" aria-hidden="true"><?= ui_icon(ui_type_icon((string) $big['voucher_type'])) ?></span>
        </a>
        <div class="w-split-col">
          <?php foreach (array_slice($forYou, 1, 2) as $c): ?>
            <a class="w-cell" href="<?= e(url('/campaigns/' . $c['id'])) ?>">
              <strong class="w-clamp2"><?= e($c['campaign_name']) ?></strong>
              <small><?= e(rm($c['voucher_value'])) ?></small>
              <span class="w-link"><?= e(__('ui.claim')) ?> <?= ui_icon('chevron', 'sm') ?></span>
              <span class="w-cell-art sm" aria-hidden="true"><?= ui_icon(ui_type_icon((string) $c['voucher_type'])) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- ── All vouchers ────────────────────────────────────────────── -->
  <section class="w-section-plain">
    <div class="w-row-head">
      <h2><?= e(__('ui.all_vouchers')) ?></h2>
      <?php if ($count > count($rest)): ?>
        <a href="<?= e(url('/campaigns')) ?>" class="w-more"><?= e(__('ui.more')) ?> (+<?= $count - count($rest) ?>) <?= ui_icon('chevron', 'sm') ?></a>
      <?php endif; ?>
    </div>
    <?php if (empty($campaigns)): ?>
      <div class="w-card text-center text-muted"><?= e(__('campaign.no_campaigns')) ?></div>
    <?php else: ?>
      <div class="w-list">
        <?php foreach ($rest as $i => $c):
          [$g1, $g2] = $palettes[$i % count($palettes)];
          $thumb = !empty($c['banner_image'])
              ? 'background-image:url(\'' . e(asset_or_upload($c['banner_image'])) . '\');'
              : 'background:linear-gradient(135deg,' . $g1 . ',' . $g2 . ');';
        ?>
          <a href="<?= e(url('/campaigns/' . $c['id'])) ?>" class="w-li">
            <span class="w-li-thumb" style="<?= $thumb ?>">
              <?php if (empty($c['banner_image'])): ?><?= ui_icon(ui_type_icon((string) $c['voucher_type'])) ?><?php endif; ?>
            </span>
            <span class="w-li-body">
              <span class="w-li-type"><?= e(__('campaign.types.' . $c['voucher_type'])) ?></span>
              <strong class="w-clamp2"><?= e($c['campaign_name']) ?></strong>
              <small>
                <?= e($c['location_name'] ?? '—') ?>
                <?php if (!empty($c['end_date'])): ?> · <?= e(__('campaign.ends')) ?> <?= e($c['end_date']) ?><?php endif; ?>
              </small>
            </span>
            <span class="w-li-value"><?= e(rm($c['voucher_value'])) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- ── For merchants ───────────────────────────────────────────── -->
  <section class="w-card">
    <div class="w-card-head">
      <span class="w-mini-ico tint-orange"><?= ui_icon('store', 'sm') ?></span>
      <h2><?= e(__('ui.merchants_section')) ?></h2>
    </div>
    <div class="w-split">
      <a class="w-cell w-cell-tall bg-sky" href="<?= e(url('/for-merchants')) ?>">
        <strong><?= e(__('ui.grow_title')) ?></strong>
        <small><?= e(__('ui.grow_sub')) ?></small>
        <span class="w-pill-btn"><?= e(__('ui.join_now')) ?></span>
        <span class="w-cell-art" aria-hidden="true"><?= ui_icon('chart') ?></span>
      </a>
      <div class="w-split-col">
        <a class="w-cell" href="<?= e(url('/merchant/login')) ?>">
          <strong><?= e(__('ui.merchant_signin_title')) ?></strong>
          <small><?= e(__('ui.merchant_signin_sub')) ?></small>
          <span class="w-link"><?= e(__('ui.sign_in')) ?> <?= ui_icon('chevron', 'sm') ?></span>
          <span class="w-cell-art sm" aria-hidden="true"><?= ui_icon('scan') ?></span>
        </a>
        <a class="w-cell" href="<?= e(url('/merchant/register')) ?>">
          <strong><?= e(__('ui.register_title')) ?></strong>
          <small><?= e(__('ui.register_sub')) ?></small>
          <span class="w-link"><?= e(__('ui.register')) ?> <?= ui_icon('chevron', 'sm') ?></span>
          <span class="w-cell-art sm" aria-hidden="true"><?= ui_icon('plus') ?></span>
        </a>
      </div>
    </div>
  </section>

  <!-- ── Need help? ──────────────────────────────────────────────── -->
  <section class="w-section-plain">
    <div class="w-row-head"><h2><?= e(__('ui.help_title')) ?></h2></div>
    <div class="w-help">
      <a class="w-help-tile" href="<?= e(url('/about')) ?>">
        <strong><?= e(__('ui.faq')) ?></strong>
        <span class="w-help-art" aria-hidden="true"><?= ui_icon('help') ?></span>
      </a>
      <a class="w-help-tile" href="<?= e(url('/chat')) ?>">
        <strong><?= e(__('ui.chat_now')) ?></strong>
        <span class="w-help-art" aria-hidden="true"><?= ui_icon('chat') ?></span>
      </a>
    </div>
    <p class="w-fine"><?= e(__('ui.footer_note')) ?></p>
  </section>
</div>

<script>
(function () {
  // Carousel: sync dots with scroll position, tap a dot to jump, gentle autoplay.
  var root = document.querySelector('[data-carousel]');
  if (root) {
    var track = root.querySelector('[data-track]');
    var dots = root.querySelectorAll('[data-dot]');
    var slides = track.children;
    var idx = 0, timer = null;
    function go(i) {
      if (!slides[i]) return;
      track.scrollTo({ left: slides[i].offsetLeft - track.offsetLeft - 16, behavior: 'smooth' });
    }
    track.addEventListener('scroll', function () {
      var best = 0, bestD = Infinity;
      for (var i = 0; i < slides.length; i++) {
        var d = Math.abs(slides[i].offsetLeft - track.offsetLeft - 16 - track.scrollLeft);
        if (d < bestD) { bestD = d; best = i; }
      }
      idx = best;
      dots.forEach(function (d, i) { d.classList.toggle('on', i === best); });
    }, { passive: true });
    dots.forEach(function (d) {
      d.addEventListener('click', function () { stop(); go(+d.getAttribute('data-dot')); });
    });
    function start() {
      if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      timer = setInterval(function () { go((idx + 1) % slides.length); }, 5000);
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    track.addEventListener('touchstart', stop, { passive: true });
    track.addEventListener('mouseenter', stop);
    start();
  }

  // Header bar turns solid once the page scrolls (like a native app header).
  var bar = document.querySelector('[data-sticky-bar]');
  var slot = document.querySelector('[data-sticky-slot]');
  if (bar && slot) {
    var onScroll = function () {
      if (window.innerWidth >= 880) { bar.classList.remove('solid'); slot.style.minHeight = ''; return; }
      if (!bar.classList.contains('solid')) slot.style.minHeight = bar.offsetHeight + 'px';
      bar.classList.toggle('solid', window.scrollY > 70);
    };
    window.addEventListener('resize', onScroll);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
})();
</script>
