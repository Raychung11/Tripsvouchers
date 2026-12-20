<?php /** @var array $rows */ ?>
<style>
  .loc-thumb {
    width: 64px; height: 40px; border-radius: 8px;
    background-size: cover; background-position: center;
    background-color: #e2e8f0; display: inline-block;
  }
  .loc-thumb.fallback {
    background-image:
      radial-gradient(circle at 30% 30%, rgba(102,187,106,.6), transparent 60%),
      linear-gradient(135deg, var(--c-primary, #0D47A1), var(--c-primary-dk, #093479));
  }
</style>
<div class="flex-between">
  <h1 class="mt-0"><?= e(__('admin.locations')) ?></h1>
  <?php if (admin_can_write()): ?>
    <a href="<?= e(url('/admin/locations/create')) ?>" class="btn btn-primary">+ <?= e(__('admin.create')) ?></a>
  <?php endif; ?>
</div>
<div class="card">
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr><th></th><th><?= e(__('adm.col.state')) ?></th><th><?= e(__('adm.col.city')) ?></th><th><?= e(__('adm.col.area')) ?></th><th>Slug</th><th><?= e(__('adm.col.status')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $l): ?>
        <tr>
          <td class="adm-thumb-cell">
            <?php if (!empty($l['banner_image'])): ?>
              <span class="loc-thumb" style="background-image: url('<?= e(asset_or_upload($l['banner_image'])) ?>');"></span>
            <?php else: ?>
              <span class="loc-thumb fallback"></span>
            <?php endif; ?>
          </td>
          <td data-label="<?= e(__('adm.col.state')) ?>"><?= e($l['state']) ?></td>
          <td data-label="<?= e(__('adm.col.city')) ?>"><?= e($l['city'] ?? '—') ?></td>
          <td data-label="<?= e(__('adm.col.area')) ?>"><?= e($l['area_name']) ?></td>
          <td data-label="Slug" class="font-mono"><?= e($l['slug']) ?></td>
          <td data-label="<?= e(__('adm.col.status')) ?>"><?= status_pill($l['status']) ?></td>
          <td class="adm-actions"><?php if (admin_can_write()): ?><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/locations/' . $l['id'] . '/edit')) ?>"><?= e(__('admin.edit')) ?></a><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
