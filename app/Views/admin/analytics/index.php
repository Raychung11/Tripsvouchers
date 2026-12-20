<?php /** @var array $daily */ /** @var array $by_location */ /** @var array $by_category */ /** @var string $since */ /** @var string $until */ /** @var ?array $funnel */
$rangeQ = '?' . http_build_query(['since' => $since, 'until' => $until]);
?>
<h1 class="mt-0"><?= e(__('admin.analytics')) ?></h1>

<form method="get" action="<?= e(url('/admin/analytics')) ?>" class="card adm-filters">
  <label class="adm-date"><?= e(__('adm.from')) ?> <input class="input" type="date" name="since" value="<?= e($since) ?>"></label>
  <label class="adm-date"><?= e(__('adm.to')) ?> <input class="input" type="date" name="until" value="<?= e($until) ?>"></label>
  <button class="btn btn-primary btn-sm" type="submit"><?= e(__('adm.filter')) ?></button>
</form>

<div class="card">
  <h3 class="mt-0"><?= e(__('adm.claims_vs_redemptions', ['since' => $since, 'until' => $until])) ?></h3>
  <?php if (empty($daily)): ?>
    <p class="text-muted">—</p>
  <?php else: ?>
    <?php $maxClaim = max(array_map(fn($d) => (int) $d['claimed'], $daily)) ?: 1; ?>
    <div style="display:flex; align-items:flex-end; gap:4px; height:160px;">
      <?php foreach ($daily as $d):
        $hC = max(2, (int) round(((int) $d['claimed'] / $maxClaim) * 150));
        $hR = max(0, (int) round(((int) $d['redeemed'] / $maxClaim) * 150));
      ?>
        <div title="<?= e($d['d']) ?> · <?= e(__('adm.col.claimed')) ?> <?= e($d['claimed']) ?> / <?= e(__('adm.st.redeemed')) ?> <?= e($d['redeemed']) ?>"
             style="flex:1; display:flex; flex-direction:column-reverse; gap:1px;">
          <div style="background: var(--c-primary); height: <?= $hC ?>px; border-radius:3px 3px 0 0;"></div>
          <div style="background: var(--c-accent); height: <?= $hR ?>px;"></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-muted mt-1" style="font-size:.85rem;">
      <span style="display:inline-block; width:10px; height:10px; background:var(--c-primary);"></span> <?= e(__('adm.col.claimed')) ?> ·
      <span style="display:inline-block; width:10px; height:10px; background:var(--c-accent);"></span> <?= e(__('adm.st.redeemed')) ?>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <h3 class="mt-0"><?= e(__('ux.fn_title')) ?></h3>
  <?php if ($funnel === null): ?>
    <p class="text-muted"><?= e(__('ux.fn_need_update')) ?></p>
  <?php elseif (empty($funnel['campaigns'])): ?>
    <p class="text-muted"><?= e(__('ux.fn_empty')) ?></p>
  <?php else:
    $pct = fn ($a, $b) => (int) $b > 0 ? round(((int) $a / (int) $b) * 100) . '%' : '—';
  ?>
    <p class="help mt-0"><?= e(__('ux.fn_help')) ?></p>
    <div class="table-wrap"><table class="table adm-stack">
      <thead><tr>
        <th><?= e(__('adm.col.name')) ?></th>
        <th><?= e(__('ux.fn_views')) ?></th>
        <th><?= e(__('ux.fn_forms')) ?></th>
        <th><?= e(__('ux.fn_claims')) ?></th>
        <th><?= e(__('adm.st.redeemed')) ?></th>
        <th><?= e(__('ux.fn_rate')) ?></th>
      </tr></thead>
      <tbody>
        <?php foreach ($funnel['campaigns'] as $f): ?>
          <tr>
            <td data-label="<?= e(__('adm.col.name')) ?>"><?= e($f['campaign_name']) ?></td>
            <td data-label="<?= e(__('ux.fn_views')) ?>"><?= e((int) $f['views']) ?></td>
            <td data-label="<?= e(__('ux.fn_forms')) ?>"><?= e((int) $f['form_views']) ?></td>
            <td data-label="<?= e(__('ux.fn_claims')) ?>"><?= e((int) $f['claims']) ?></td>
            <td data-label="<?= e(__('adm.st.redeemed')) ?>"><?= e((int) $f['redeemed']) ?></td>
            <td data-label="<?= e(__('ux.fn_rate')) ?>"><?= e($pct($f['claims'], $f['views'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <h4><?= e(__('ux.fn_sources')) ?></h4>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= e(__('ux.fn_source')) ?></th><th><?= e(__('ux.fn_views')) ?></th><th><?= e(__('ux.fn_forms')) ?></th><th><?= e(__('ux.fn_claims')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($funnel['sources'] as $s): ?>
          <tr>
            <td><?= e(__('ux.src.' . $s['source'])) ?></td>
            <td><?= e((int) $s['views']) ?></td>
            <td><?= e((int) $s['form_views']) ?></td>
            <td><?= e((int) $s['claims']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>

<div class="grid grid-2">
  <div class="card">
    <h3 class="mt-0"><?= e(__('adm.top_locations')) ?></h3>
    <?php if (empty($by_location)): ?>
      <p class="text-muted">—</p>
    <?php else: ?>
      <table class="table">
        <thead><tr><th><?= e(__('adm.col.area')) ?></th><th><?= e(__('adm.col.state')) ?></th><th><?= e(__('adm.col.claimed')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($by_location as $l): ?>
            <tr><td><?= e($l['area_name'] ?? '—') ?></td><td><?= e($l['state'] ?? '—') ?></td><td><?= e($l['claimed']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3 class="mt-0"><?= e(__('adm.by_category')) ?></h3>
    <?php if (empty($by_category)): ?>
      <p class="text-muted">—</p>
    <?php else: ?>
      <table class="table">
        <thead><tr><th><?= e(__('adm.col.category')) ?></th><th><?= e(__('admin.redemptions')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($by_category as $c): ?>
            <tr><td><?= e(__('merchant.category_options.' . $c['category'])) ?></td><td><?= e($c['redemptions']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php if (admin_can_write()): ?>
<div class="card">
  <h3 class="mt-0"><?= e(__('admin.export')) ?></h3>
  <p class="text-muted mt-0"><?= e(__('adm.export_range_note', ['since' => $since, 'until' => $until])) ?></p>
  <div class="flex gap-1" style="flex-wrap:wrap;">
    <a class="btn btn-outline" href="<?= e(url('/admin/export/redemptions') . $rangeQ) ?>"><?= e(__('adm.export_redemptions')) ?></a>
    <a class="btn btn-outline" href="<?= e(url('/admin/export/vouchers') . $rangeQ) ?>"><?= e(__('adm.export_vouchers')) ?></a>
    <a class="btn btn-outline" href="<?= e(url('/admin/export/merchants')) ?>"><?= e(__('adm.export_merchants')) ?></a>
  </div>
</div>
<?php endif; ?>
