<?php
/** @var ?array $location */
$action = $location ? url('/admin/locations/' . $location['id']) : url('/admin/locations');
$g = fn (string $k, $d = '') => e((string) old($k, $location[$k] ?? $d));
?>
<a href="<?= e(url('/admin/locations')) ?>" class="text-muted">← <?= e(__('common.back')) ?></a>
<h1 class="mt-1"><?= e($location ? __('admin.edit') : __('admin.create')) ?> · <?= e(__('admin.locations')) ?></h1>

<form class="card" method="post" action="<?= e($action) ?>" enctype="multipart/form-data" style="max-width:680px;">
  <?= csrf_field() ?>
  <div class="grid grid-2">
    <div class="field"><label><?= e(__('adm.col.state')) ?> *</label><input class="input" name="state" required value="<?= $g('state') ?>"></div>
    <div class="field"><label><?= e(__('adm.col.city')) ?></label><input class="input" name="city" value="<?= $g('city') ?>"></div>
  </div>
  <div class="field"><label><?= e(__('adm.f.area')) ?> *</label><input class="input" name="area_name" required value="<?= $g('area_name') ?>"></div>
  <div class="field"><label><?= e(__('adm.f.description')) ?></label><textarea class="input" name="description"><?= $g('description') ?></textarea></div>
  <?php $currentBanner = $location['banner_image'] ?? ''; ?>
  <div class="field">
    <label><?= e(__('common.upload.banner')) ?></label>
    <?php if ($currentBanner): ?>
      <div class="upload-preview mb-1">
        <img src="<?= e(asset_or_upload($currentBanner)) ?>" alt="">
        <label class="upload-remove">
          <input type="checkbox" name="banner_remove" value="1">
          <?= e(__('common.upload.remove')) ?>
        </label>
      </div>
    <?php endif; ?>
    <input class="input" type="file" name="banner_file" accept="image/*">
    <p class="help">
      <?= e(__('common.upload.help', ['max' => 4])) ?>
      · <?= e(__('common.upload.url_alt')) ?>
    </p>
    <input class="input" name="banner_image" value="<?= $g('banner_image') ?>" placeholder="https://…">
  </div>
  <div class="field"><label><?= e(__('adm.f.map_link')) ?></label><input class="input" name="map_link" value="<?= $g('map_link') ?>"></div>
  <div class="field">
    <label><?= e(__('adm.col.status')) ?></label>
    <select class="input" name="status">
      <option value="active"   <?= old('status', $location['status'] ?? 'active') === 'active' ? 'selected' : '' ?>><?= e(__('adm.st.active')) ?></option>
      <option value="inactive" <?= old('status', $location['status'] ?? '') === 'inactive' ? 'selected' : '' ?>><?= e(__('adm.st.inactive')) ?></option>
    </select>
  </div>
  <button class="btn btn-primary btn-lg"><?= e(__('adm.save')) ?></button>
</form>
