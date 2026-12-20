<?php /** @var array $rows */ /** @var array $totals */ ?>
<div class="flex-between">
  <h1 class="mt-0"><?= e(__('admin.wallet')) ?></h1>
  <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/payments')) ?>"><?= e(__('adm.payments')) ?> →</a>
</div>

<div class="grid grid-4">
  <div class="stat success">
    <div class="stat-label"><?= e(__('adm.revenue_total')) ?></div>
    <div class="stat-value"><?= e(rm($totals['revenue'])) ?></div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= e(__('adm.revenue_subs')) ?></div>
    <div class="stat-value"><?= e(rm($totals['subs'])) ?></div>
  </div>
  <div class="stat">
    <div class="stat-label"><?= e(__('adm.revenue_fees')) ?></div>
    <div class="stat-value"><?= e(rm($totals['fees'])) ?></div>
  </div>
  <div class="stat info">
    <div class="stat-label"><?= e(__('admin.totals.wallet_total')) ?></div>
    <div class="stat-value"><?= e(rm($totals['wallet'])) ?></div>
  </div>
</div>
<p class="text-muted"><?= e(__('adm.topups_note', ['amount' => rm($totals['topups'])])) ?></p>

<div class="card">
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr>
      <th><?= e(__('adm.col.merchant')) ?></th><th><?= e(__('adm.col.wallet')) ?></th><th><?= e(__('adm.col.subscription')) ?></th><th><?= e(__('adm.col.status')) ?></th>
      <th><?= e(__('adm.col.topups')) ?></th><th><?= e(__('adm.col.fees')) ?></th><th><?= e(__('adm.col.subs_paid')) ?></th>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $m): ?>
        <tr>
          <td data-label="<?= e(__('adm.col.merchant')) ?>"><a href="<?= e(url('/admin/merchants/' . $m['id'])) ?>"><?= e($m['business_name']) ?></a></td>
          <td data-label="<?= e(__('adm.col.wallet')) ?>"><?= e(rm($m['wallet_balance'])) ?></td>
          <td data-label="<?= e(__('adm.col.subscription')) ?>"><?= status_pill($m['subscription_status']) ?></td>
          <td data-label="<?= e(__('adm.col.status')) ?>"><?= status_pill($m['status']) ?></td>
          <td data-label="<?= e(__('adm.col.topups')) ?>"><?= e(rm($m['total_topup'])) ?></td>
          <td data-label="<?= e(__('adm.col.fees')) ?>"><?= e(rm($m['total_fees'])) ?></td>
          <td data-label="<?= e(__('adm.col.subs_paid')) ?>"><?= e(rm($m['total_subs'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
