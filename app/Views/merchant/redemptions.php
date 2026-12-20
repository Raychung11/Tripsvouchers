<?php /** @var array $rows */ ?>
<div class="flex" style="justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
  <h1 class="mt-0"><?= e(__('merchant.redemptions')) ?></h1>
  <?php if (!empty($rows)): ?>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/merchant/redemptions/export')) ?>">⬇ <?= e(__('ux.download_csv')) ?></a>
  <?php endif; ?>
</div>
<div class="card">
  <?php if (empty($rows)): ?>
    <p class="text-muted"><?= e(__('merchant.no_redemptions')) ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr>
          <th><?= e(__('common.date')) ?></th>
          <th><?= e(__('voucher.code')) ?></th>
          <th><?= e(__('ux.campaign')) ?></th>
          <th><?= e(__('common.name')) ?></th>
          <th><?= e(__('common.phone')) ?></th>
          <th><?= e(__('ux.fee')) ?></th>
          <th><?= e(__('ux.wallet_after')) ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['redeemed_at']) ?></td>
            <td class="font-mono"><?= e($r['voucher_code']) ?></td>
            <td><?= e($r['campaign_name']) ?></td>
            <td><?= e($r['customer_name']) ?></td>
            <td><?= e($r['customer_phone']) ?></td>
            <td><?= e(rm($r['redemption_fee'])) ?></td>
            <td><?= e(rm($r['wallet_balance_after'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
