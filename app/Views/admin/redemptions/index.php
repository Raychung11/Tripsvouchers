<?php /** @var array $rows */ /** @var array $pager */ /** @var array $merchants */ /** @var float $fees */
$canWrite = admin_can_write();
$exportQ = http_build_query(array_filter(['since' => $since, 'until' => $until]));
?>
<div class="flex-between">
  <h1 class="mt-0"><?= e(__('admin.redemptions')) ?></h1>
  <?php if ($canWrite): ?>
    <a class="btn btn-outline" href="<?= e(url('/admin/export/redemptions') . ($exportQ ? '?' . $exportQ : '')) ?>"><?= e(__('admin.export')) ?></a>
  <?php endif; ?>
</div>

<form method="get" action="<?= e(url('/admin/redemptions')) ?>" class="card adm-filters">
  <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('adm.search_vouchers')) ?>">
  <select class="input" name="merchant">
    <option value=""><?= e(__('adm.all_merchants')) ?></option>
    <?php foreach ($merchants as $m): ?>
      <option value="<?= e((string) $m['id']) ?>" <?= $merchant === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['business_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="adm-date"><?= e(__('adm.from')) ?> <input class="input" type="date" name="since" value="<?= e($since) ?>"></label>
  <label class="adm-date"><?= e(__('adm.to')) ?> <input class="input" type="date" name="until" value="<?= e($until) ?>"></label>
  <button class="btn btn-primary btn-sm" type="submit"><?= e(__('adm.filter')) ?></button>
  <?php if ($q !== '' || $merchant > 0 || $since !== '' || $until !== ''): ?>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/redemptions')) ?>"><?= e(__('adm.clear')) ?></a>
  <?php endif; ?>
</form>

<div class="card">
  <p class="text-muted mt-0"><?= e(__('adm.fees_total', ['n' => (string) $pager['total'], 'fees' => rm($fees)])) ?></p>
  <?php if (empty($rows)): ?>
    <p class="text-muted"><?= e(__('adm.nothing_found')) ?></p>
  <?php else: ?>
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr>
      <th><?= e(__('adm.col.date')) ?></th><th><?= e(__('adm.col.voucher')) ?></th><th><?= e(__('adm.col.campaign')) ?></th><th><?= e(__('adm.col.merchant')) ?></th>
      <th><?= e(__('adm.col.customer')) ?></th><th><?= e(__('adm.phone')) ?></th><th><?= e(__('adm.col.fee')) ?></th>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td data-label="<?= e(__('adm.col.date')) ?>"><?= e($r['redeemed_at']) ?></td>
          <td data-label="<?= e(__('adm.col.voucher')) ?>" class="font-mono"><?= e($r['voucher_code']) ?></td>
          <td data-label="<?= e(__('adm.col.campaign')) ?>"><?= e($r['campaign_name']) ?></td>
          <td data-label="<?= e(__('adm.col.merchant')) ?>"><?= e($r['business_name']) ?></td>
          <td data-label="<?= e(__('adm.col.customer')) ?>"><?= e($r['customer_name']) ?></td>
          <td data-label="<?= e(__('adm.phone')) ?>"><?= e(mask_phone($r['customer_phone'])) ?></td>
          <td data-label="<?= e(__('adm.col.fee')) ?>"><?= e(rm($r['redemption_fee'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <?= (new \App\Core\View())->partial('admin_pager', ['pager' => $pager]) ?>
</div>
