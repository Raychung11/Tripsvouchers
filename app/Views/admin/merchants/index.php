<?php /** @var array $rows */ /** @var array $pager */ /** @var string $q */ /** @var string $status */ ?>
<h1 class="mt-0"><?= e(__('admin.merchants')) ?></h1>

<form method="get" action="<?= e(url('/admin/merchants')) ?>" class="card adm-filters">
  <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('adm.search_merchants')) ?>">
  <select class="input" name="status">
    <option value=""><?= e(__('adm.all_statuses')) ?></option>
    <?php foreach (['pending', 'active', 'suspended'] as $s): ?>
      <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(__('adm.st.' . $s)) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary btn-sm" type="submit"><?= e(__('adm.filter')) ?></button>
  <?php if ($q !== '' || $status !== ''): ?>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/merchants')) ?>"><?= e(__('adm.clear')) ?></a>
  <?php endif; ?>
</form>

<div class="card">
  <?php if (empty($rows)): ?>
    <p class="text-muted"><?= e(__('adm.nothing_found')) ?></p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table adm-stack">
      <thead><tr>
        <th><?= e(__('adm.col.business')) ?></th><th><?= e(__('adm.col.owner')) ?></th><th><?= e(__('adm.col.email')) ?></th>
        <th><?= e(__('adm.col.category')) ?></th><th><?= e(__('adm.col.wallet')) ?></th>
        <th><?= e(__('adm.col.subscription')) ?></th><th><?= e(__('adm.col.status')) ?></th><th></th>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $m): ?>
        <tr>
          <td data-label="<?= e(__('adm.col.business')) ?>"><strong><?= e($m['business_name']) ?></strong>
            <div class="text-muted" style="font-size:.8rem;"><?= e($m['location_name'] ?? '') ?></div>
          </td>
          <td data-label="<?= e(__('adm.col.owner')) ?>"><?= e($m['owner_name']) ?></td>
          <td data-label="<?= e(__('adm.col.email')) ?>" class="adm-wrap"><?= e($m['email']) ?></td>
          <td data-label="<?= e(__('adm.col.category')) ?>"><?= e(__('merchant.category_options.' . $m['category'])) ?></td>
          <td data-label="<?= e(__('adm.col.wallet')) ?>"><?= e(rm($m['wallet_balance'])) ?></td>
          <td data-label="<?= e(__('adm.col.subscription')) ?>"><?= status_pill($m['subscription_status']) ?></td>
          <td data-label="<?= e(__('adm.col.status')) ?>">
            <?= status_pill($m['status']) ?>
            <?php if ($m['status'] === 'pending' && (int) $m['paid_subs'] > 0): ?>
              <div class="text-muted" style="font-size:.75rem; margin-top:4px;"><?= e(__('adm.paid_waiting')) ?></div>
            <?php endif; ?>
          </td>
          <td class="adm-actions"><a class="btn btn-sm btn-outline" href="<?= e(url('/admin/merchants/' . $m['id'])) ?>"><?= e(__('adm.view')) ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?= (new \App\Core\View())->partial('admin_pager', ['pager' => $pager]) ?>
</div>
