<?php /** @var array $rows */ /** @var array $pager */ /** @var array $campaigns */
$canWrite = admin_can_write();
$back = $_SERVER['REQUEST_URI'] ?? '/admin/vouchers';
?>
<style>
  .vch-thumb { width: 48px; height: 32px; border-radius: 6px; background-size: cover; background-position: center; background-color: #e2e8f0; display: inline-block; }
  .vch-thumb.fallback { background-image: radial-gradient(circle at 30% 30%, rgba(102,187,106,.6), transparent 60%), linear-gradient(135deg, var(--c-primary, #0D47A1), var(--c-primary-dk, #093479)); }
</style>
<div class="flex-between">
  <h1 class="mt-0"><?= e(__('admin.vouchers')) ?></h1>
  <?php if ($canWrite): ?>
    <a class="btn btn-outline" href="<?= e(url('/admin/export/vouchers')) ?>"><?= e(__('admin.export')) ?></a>
  <?php endif; ?>
</div>

<form method="get" action="<?= e(url('/admin/vouchers')) ?>" class="card adm-filters">
  <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(__('adm.search_vouchers')) ?>">
  <select class="input" name="status">
    <option value=""><?= e(__('adm.all_statuses')) ?></option>
    <?php foreach (['claimed', 'redeemed', 'expired', 'void'] as $s): ?>
      <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(__('adm.st.' . $s)) ?></option>
    <?php endforeach; ?>
  </select>
  <select class="input" name="campaign">
    <option value=""><?= e(__('adm.all_campaigns')) ?></option>
    <?php foreach ($campaigns as $c): ?>
      <option value="<?= e((string) $c['id']) ?>" <?= $campaign === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['campaign_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary btn-sm" type="submit"><?= e(__('adm.filter')) ?></button>
  <?php if ($q !== '' || $status !== '' || $campaign > 0): ?>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/vouchers')) ?>"><?= e(__('adm.clear')) ?></a>
  <?php endif; ?>
</form>

<div class="card">
  <?php if (empty($rows)): ?>
    <p class="text-muted"><?= e(__('adm.nothing_found')) ?></p>
  <?php else: ?>
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr>
      <th></th><th><?= e(__('adm.col.code')) ?></th><th><?= e(__('adm.col.campaign')) ?></th><th><?= e(__('adm.col.customer')) ?></th><th><?= e(__('adm.phone')) ?></th>
      <th><?= e(__('adm.col.status')) ?></th><th><?= e(__('adm.col.claimed')) ?></th><th><?= e(__('adm.col.redeemed_at')) ?></th><th><?= e(__('adm.col.merchant')) ?></th><?php if ($canWrite): ?><th></th><?php endif; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($rows as $v): ?>
        <tr>
          <td class="adm-thumb-cell">
            <?php if (!empty($v['campaign_banner'])): ?>
              <span class="vch-thumb" style="background-image: url('<?= e(asset_or_upload($v['campaign_banner'])) ?>');"></span>
            <?php else: ?>
              <span class="vch-thumb fallback"></span>
            <?php endif; ?>
          </td>
          <td data-label="<?= e(__('adm.col.code')) ?>" class="font-mono"><?= e($v['voucher_code']) ?></td>
          <td data-label="<?= e(__('adm.col.campaign')) ?>"><?= e($v['campaign_name']) ?></td>
          <td data-label="<?= e(__('adm.col.customer')) ?>"><?= e($v['customer_name']) ?></td>
          <td data-label="<?= e(__('adm.phone')) ?>"><?= e(mask_phone($v['customer_phone'])) ?></td>
          <td data-label="<?= e(__('adm.col.status')) ?>"><?= status_pill($v['status']) ?></td>
          <td data-label="<?= e(__('adm.col.claimed')) ?>"><?= e($v['claimed_at']) ?></td>
          <td data-label="<?= e(__('adm.col.redeemed_at')) ?>"><?= e($v['redeemed_at'] ?? '—') ?></td>
          <td data-label="<?= e(__('adm.col.merchant')) ?>"><?= e($v['business_name'] ?? '—') ?></td>
          <?php if ($canWrite): ?>
          <td class="adm-actions">
            <?php if ($v['status'] === 'claimed'): ?>
              <form method="post" action="<?= e(url('/admin/vouchers/' . $v['id'] . '/void')) ?>" data-confirm="<?= e(__('adm.confirm_void', ['code' => $v['voucher_code']])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="back" value="<?= e($back) ?>">
                <button class="btn btn-sm btn-outline" type="submit"><?= e(__('adm.void')) ?></button>
              </form>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <?= (new \App\Core\View())->partial('admin_pager', ['pager' => $pager]) ?>
</div>
