<?php /** @var array $rows */ ?>
<style>
  .cmp-thumb {
    width: 64px; height: 40px; border-radius: 8px;
    background-size: cover; background-position: center;
    background-color: #e2e8f0; display: inline-block;
  }
  .cmp-thumb.fallback {
    background-image:
      radial-gradient(circle at 30% 30%, rgba(102,187,106,.6), transparent 60%),
      linear-gradient(135deg, var(--c-primary, #0D47A1), var(--c-primary-dk, #093479));
  }
</style>
<div class="flex-between">
  <h1 class="mt-0"><?= e(__('admin.campaigns')) ?></h1>
  <?php if (admin_can_write()): ?>
    <div class="flex gap-1" style="flex-wrap:wrap;">
      <?php if (\App\Models\CampaignText::available()): ?>
        <form method="post" action="<?= e(url('/admin/campaigns/translate-all')) ?>" style="margin:0;">
          <?= csrf_field() ?>
          <button class="btn btn-outline" type="submit" title="<?= e(__('ux.tr_ai_note')) ?>"><?= e(__('ux.tr_all_btn')) ?></button>
        </form>
      <?php endif; ?>
      <a href="<?= e(url('/admin/campaigns/create')) ?>" class="btn btn-primary">+ <?= e(__('admin.create')) ?></a>
    </div>
  <?php endif; ?>
</div>
<div class="card">
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr><th></th><th><?= e(__('adm.col.name')) ?></th><th><?= e(__('adm.col.location')) ?></th><th><?= e(__('adm.col.type')) ?></th><th><?= e(__('adm.col.value')) ?></th><th><?= e(__('adm.col.period')) ?></th><th><?= e(__('adm.col.status')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td class="adm-thumb-cell">
            <?php if (!empty($c['banner_image'])): ?>
              <span class="cmp-thumb" style="background-image: url('<?= e(asset_or_upload($c['banner_image'])) ?>');"></span>
            <?php else: ?>
              <span class="cmp-thumb fallback"></span>
            <?php endif; ?>
          </td>
          <td data-label="<?= e(__('adm.col.name')) ?>"><strong><?= e($c['campaign_name']) ?></strong>
            <div class="text-muted font-mono" style="font-size:.75rem;"><?= e($c['slug']) ?></div></td>
          <td data-label="<?= e(__('adm.col.location')) ?>"><?= e($c['location_name'] ?? '—') ?></td>
          <td data-label="<?= e(__('adm.col.type')) ?>"><?= e(__('campaign.types.' . $c['voucher_type'])) ?></td>
          <td data-label="<?= e(__('adm.col.value')) ?>"><?= e(rm($c['voucher_value'])) ?></td>
          <td data-label="<?= e(__('adm.col.period')) ?>"><?= e($c['start_date'] ?: '—') ?> → <?= e($c['end_date'] ?: '—') ?></td>
          <td data-label="<?= e(__('adm.col.status')) ?>"><?= status_pill($c['status']) ?></td>
          <td class="adm-actions">
            <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/campaigns/' . $c['id'])) ?>"><?= e(__('adm.view')) ?></a>
            <?php if (admin_can_write()): ?>
              <a class="btn btn-sm" href="<?= e(url('/admin/campaigns/' . $c['id'] . '/edit')) ?>"><?= e(__('admin.edit')) ?></a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
