<?php
/** @var array $campaigns */
require_once SLV_ROOT . '/app/Views/partials/ui_icons.php';
$ftypes = [];
$fareas = [];
foreach ($campaigns as $c) {
    $ftypes[$c['voucher_type']] = true;
    if (!empty($c['location_name'])) {
        $fareas[(string) ($c['location_slug'] ?? $c['location_name'])] = $c['location_name'];
    }
}
?>
<style>
  /* Campaigns grid — 2-up on mobile, 2-up on tablet, 3-up on large desktop */
  .camps-grid {
    display: grid; gap: 12px;
    grid-template-columns: 1fr 1fr;
  }
  @media (min-width: 720px) {
    .camps-grid { gap: 18px; }
  }
  @media (min-width: 1100px) {
    .camps-grid { grid-template-columns: repeat(3, 1fr); gap: 20px; }
  }

  .camp-card {
    display: flex; flex-direction: column;
    background: #fff; border: 1px solid var(--c-border, #E2E8F0);
    border-radius: 16px; overflow: hidden;
    text-decoration: none; color: inherit;
    box-shadow: 0 2px 8px rgba(15,23,42,.04);
    transition: transform .15s ease, box-shadow .25s ease, border-color .15s ease;
  }
  .camp-card:hover {
    text-decoration: none; transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(15,23,42,.10);
    border-color: var(--c-primary, #0D47A1);
  }

  .camp-thumb {
    width: 100%; aspect-ratio: 16/9;
    background-size: cover; background-position: center;
    background-color: #e2e8f0; position: relative;
  }
  .camp-thumb.fallback {
    background-image:
      radial-gradient(circle at 30% 30%, rgba(102,187,106,.7), transparent 60%),
      linear-gradient(135deg, var(--c-primary, #0D47A1), var(--c-primary-dk, #093479));
  }

  .camp-body { padding: 12px 14px; display: flex; flex-direction: column; flex: 1; }
  .camp-row1 { display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 6px; }
  .camp-row1 .pill { padding: 2px 8px; font-size: .65rem; }
  .camp-value {
    color: var(--c-primary-dk, #093479); font-weight: 800; font-size: .95rem;
    white-space: nowrap;
  }
  .camp-card h3 {
    margin: 0 0 6px; font-size: .92rem; line-height: 1.3;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .camp-meta {
    color: var(--c-muted, #64748B); font-size: .76rem;
    margin: 0 0 8px; line-height: 1.3;
  }
  .camp-desc {
    font-size: .82rem; color: var(--c-text, #0F172A);
    line-height: 1.4; margin: 0 0 10px;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .camp-dates {
    color: var(--c-muted, #64748B); font-size: .72rem;
    margin: 0 0 10px;
  }
  .camp-cta {
    margin-top: auto;
    background: var(--c-primary, #0D47A1); color: #fff;
    padding: 9px 12px; border-radius: 10px; text-align: center;
    font-size: .82rem; font-weight: 600;
    box-shadow: 0 3px 8px rgba(13,71,161,.20);
  }

  .camp-badges { display: flex; flex-wrap: wrap; gap: 4px; margin: 0 0 8px; }
  .camp-card.is-soon .camp-thumb { filter: grayscale(.6); opacity: .75; }
  .camp-cta.soon {
    background: #EEF2F7; color: var(--c-muted, #64748B); box-shadow: none;
  }

  @media (max-width: 480px) {
    .camp-body { padding: 10px 11px; }
    .camp-card h3 { font-size: .85rem; }
    .camp-desc { display: none; }  /* hide description on very narrow screens */
    .camp-dates { display: none; }
    .camp-cta { padding: 8px 10px; font-size: .78rem; }
  }
  @media (min-width: 720px) {
    .camp-body { padding: 16px 18px; }
    .camp-card h3 { font-size: 1.05rem; }
    .camp-desc { font-size: .9rem; }
  }
</style>

<h1 class="mt-0 mb-2 w-page-title"><?= e(__('campaign.list_title')) ?></h1>

<?php if (!empty($campaigns)): ?>
  <div class="w-filter" data-filter>
    <form class="w-search" action="" method="get" role="search" onsubmit="return false;">
      <?= ui_icon('search') ?>
      <input type="search" name="q" data-q placeholder="<?= e(__('ui.search_placeholder')) ?>"
             aria-label="<?= e(__('ui.search_placeholder')) ?>" autocomplete="off">
    </form>
    <div class="w-chips" role="toolbar">
      <button type="button" class="on" data-chip="" data-kind="all"><?= e(__('ui.all')) ?></button>
      <?php foreach (array_keys($ftypes) as $t): ?>
        <button type="button" data-chip="<?= e($t) ?>" data-kind="type"><?= ui_icon(ui_type_icon((string) $t)) ?><?= e(__('campaign.types.' . $t)) ?></button>
      <?php endforeach; ?>
      <?php foreach ($fareas as $slug => $name): ?>
        <button type="button" data-chip="<?= e($slug) ?>" data-kind="area"><?= ui_icon('pin') ?><?= e($name) ?></button>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php if (empty($campaigns)): ?>
  <div class="card text-center text-muted"><?= e(__('campaign.no_campaigns')) ?></div>
<?php else: ?>
  <div class="camps-grid">
    <?php
    // Vouchers a visitor can use come first; ones with no shop yet go last.
    usort($campaigns, fn ($a, $b) => ((int) (($a['shop_count'] ?? 1) == 0)) <=> ((int) (($b['shop_count'] ?? 1) == 0)));
    foreach ($campaigns as $c):
      $soon = isset($c['shop_count']) && (int) $c['shop_count'] === 0; ?>
      <a class="camp-card<?= $soon ? ' is-soon' : '' ?>" href="<?= e(url('/campaigns/' . $c['id'])) ?>"
         data-type="<?= e($c['voucher_type']) ?>"
         data-area="<?= e((string) ($c['location_slug'] ?? $c['location_name'] ?? '')) ?>"
         data-text="<?= e(mb_strtolower(($c['campaign_name'] ?? '') . ' ' . ($c['location_name'] ?? '') . ' ' . ($c['description'] ?? '') . ' ' . __('campaign.types.' . $c['voucher_type']))) ?>">
        <?php if (!empty($c['banner_image'])): ?>
          <div class="camp-thumb" style="background-image: url('<?= e(asset_or_upload($c['banner_image'])) ?>');"></div>
        <?php else: ?>
          <div class="camp-thumb fallback"><?= ui_icon(ui_type_icon((string) $c['voucher_type'])) ?></div>
        <?php endif; ?>
        <div class="camp-body">
          <div class="camp-row1">
            <span class="pill pill-success"><?= e(__('campaign.types.' . $c['voucher_type'])) ?></span>
            <span class="camp-value"><?= e(rm($c['voucher_value'])) ?></span>
          </div>
          <h3><?= e($c['campaign_name']) ?></h3>
          <p class="camp-meta">
            📍 <?= e($c['location_name'] ?? '') ?><?php if (!empty($c['location_state'])): ?> · <?= e($c['location_state']) ?><?php endif; ?>
          </p>
          <p class="camp-desc"><?= e($c['description'] ?? '') ?></p>
          <p class="camp-dates">
            <?= e(__('campaign.ends')) ?>: <?= e($c['end_date'] ?: '—') ?>
          </p>
          <?php $left = \App\Models\Campaign::remaining($c); $soonEnd = \App\Models\Campaign::endingSoon($c); ?>
          <?php if (!$soon && ($soonEnd || $left !== null)): ?>
            <p class="camp-badges">
              <?php if ($soonEnd): ?><span class="vg-badge hot">⏳ <?= e(__('ux.ending_soon')) ?></span><?php endif; ?>
              <?php if ($left !== null): ?><span class="vg-badge"><?= e(__('ux.left', ['n' => $left, 'total' => (int) $c['claim_limit']])) ?></span><?php endif; ?>
            </p>
          <?php endif; ?>
          <?php if ($soon): ?>
            <span class="camp-cta soon"><?= e(__('campaign.coming_soon')) ?></span>
          <?php else: ?>
            <span class="camp-cta"><?= e(__('campaign.claim_now')) ?> →</span>
          <?php endif; ?>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<div class="w-empty" data-empty><?= e(__('ui.no_match')) ?></div>

<script>
(function () {
  var box = document.querySelector('[data-filter]');
  if (!box) return;
  var input = box.querySelector('[data-q]');
  var chips = box.querySelectorAll('[data-chip]');
  var cards = document.querySelectorAll('.camp-card');
  var empty = document.querySelector('[data-empty]');
  var state = { kind: 'all', val: '' };
  var params = new URLSearchParams(location.search);
  if (params.get('q')) input.value = params.get('q');
  if (params.get('type')) state = { kind: 'type', val: params.get('type') };
  if (params.get('area')) state = { kind: 'area', val: params.get('area') };

  function apply() {
    var q = (input.value || '').trim().toLowerCase();
    var shown = 0;
    cards.forEach(function (c) {
      var ok = (!q || c.getAttribute('data-text').indexOf(q) !== -1) &&
               (state.kind === 'all' || c.getAttribute('data-' + state.kind) === state.val);
      c.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    chips.forEach(function (b) {
      var on = b.getAttribute('data-kind') === state.kind &&
               (state.kind === 'all' || b.getAttribute('data-chip') === state.val);
      b.classList.toggle('on', on);
      if (on && state.kind !== 'all') b.scrollIntoView({ block: 'nearest', inline: 'center' });
    });
    if (empty) empty.classList.toggle('show', shown === 0);
  }
  chips.forEach(function (b) {
    b.addEventListener('click', function () {
      var kind = b.getAttribute('data-kind'), val = b.getAttribute('data-chip');
      state = (kind === 'all' || (state.kind === kind && state.val === val)) ? { kind: 'all', val: '' } : { kind: kind, val: val };
      apply();
    });
  });
  input.addEventListener('input', apply);
  apply();
})();
</script>
