<?php /** @var array $rows */ /** @var array $pager */ /** @var array $expiring */ /** @var int $pending_count */ /** @var bool $billplz_ready */ ?>
<h1 class="mt-0"><?= e(__('adm.payments')) ?></h1>

<?php if (!$billplz_ready): ?>
  <div class="alert alert-warning"><?= e(__('adm.billplz_not_ready')) ?></div>
<?php endif; ?>

<?php if (!empty($expiring)): ?>
  <div class="card">
    <h3 class="mt-0"><?= e(__('adm.expiring_title')) ?></h3>
    <ul class="adm-list">
      <?php foreach ($expiring as $x): ?>
        <li class="flex-between"><a href="<?= e(url('/admin/merchants/' . $x['id'])) ?>"><?= e($x['business_name']) ?></a><span class="text-muted"><?= e($x['expiry_date']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="get" action="<?= e(url('/admin/payments')) ?>" class="card adm-filters">
  <select class="input" name="kind">
    <option value=""><?= e(__('adm.all_payments')) ?></option>
    <option value="subscription" <?= $kind === 'subscription' ? 'selected' : '' ?>><?= e(__('adm.kind.subscription')) ?></option>
    <option value="topup" <?= $kind === 'topup' ? 'selected' : '' ?>><?= e(__('adm.kind.topup')) ?></option>
  </select>
  <select class="input" name="status">
    <option value=""><?= e(__('adm.all_statuses')) ?></option>
    <?php foreach (['pending', 'paid', 'failed', 'expired'] as $s): ?>
      <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(__('adm.st.' . $s)) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary btn-sm" type="submit"><?= e(__('adm.filter')) ?></button>
  <?php if ($pending_count > 0): ?>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/payments?status=pending')) ?>"><?= e(__('adm.pending_payments', ['n' => (string) $pending_count])) ?></a>
  <?php endif; ?>
</form>

<div class="card">
  <?php if (empty($rows)): ?>
    <p class="text-muted"><?= e(__('adm.nothing_found')) ?></p>
  <?php else: ?>
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr>
      <th><?= e(__('adm.col.date')) ?></th><th><?= e(__('adm.col.merchant')) ?></th><th><?= e(__('adm.col.type')) ?></th>
      <th><?= e(__('adm.col.amount')) ?></th><th><?= e(__('adm.col.status')) ?></th><th><?= e(__('adm.col.period')) ?></th><th><?= e(__('adm.col.bill')) ?></th>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $p): ?>
        <tr>
          <td data-label="<?= e(__('adm.col.date')) ?>"><?= e($p['created_at']) ?></td>
          <td data-label="<?= e(__('adm.col.merchant')) ?>"><a href="<?= e(url('/admin/merchants/' . $p['merchant_id'])) ?>"><?= e($p['business_name']) ?></a></td>
          <td data-label="<?= e(__('adm.col.type')) ?>"><?= e(__('adm.kind.' . $p['kind'])) ?></td>
          <td data-label="<?= e(__('adm.col.amount')) ?>"><?= e(rm($p['amount'])) ?></td>
          <td data-label="<?= e(__('adm.col.status')) ?>"><?= status_pill($p['payment_status']) ?></td>
          <td data-label="<?= e(__('adm.col.period')) ?>"><?= $p['kind'] === 'subscription' && $p['start_date'] ? e($p['start_date'] . ' → ' . $p['expiry_date']) : '—' ?></td>
          <td data-label="<?= e(__('adm.col.bill')) ?>" class="font-mono adm-wrap"><?= e($p['billplz_bill_id'] ?: '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <?= (new \App\Core\View())->partial('admin_pager', ['pager' => $pager]) ?>
</div>
