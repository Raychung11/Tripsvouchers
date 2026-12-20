<?php /** @var array $merchant */ /** @var array $locations */ /** @var array $categories */
$g = fn (string $k) => e((string) old($k, $merchant[$k] ?? ''));
$selCat = (string) old('category', $merchant['category']);
$selLoc = (int) old('location_id', $merchant['location_id'] ?? 0);
?>
<a href="<?= e(url('/admin/merchants/' . $merchant['id'])) ?>" class="text-muted">← <?= e(__('common.back')) ?></a>
<h1 class="mt-1"><?= e(__('admin.edit')) ?> · <?= e($merchant['business_name']) ?></h1>

<form class="card" method="post" action="<?= e(url('/admin/merchants/' . $merchant['id'] . '/edit')) ?>" style="max-width:760px;">
  <?= csrf_field() ?>
  <div class="grid grid-2">
    <div class="field"><label><?= e(__('adm.col.business')) ?> *</label><input class="input" name="business_name" required value="<?= $g('business_name') ?>"></div>
    <div class="field"><label><?= e(__('adm.col.owner')) ?> *</label><input class="input" name="owner_name" required value="<?= $g('owner_name') ?>"></div>
  </div>
  <div class="grid grid-2">
    <div class="field">
      <label><?= e(__('adm.col.email')) ?> *</label>
      <input class="input" type="email" name="email" required value="<?= $g('email') ?>">
      <p class="help"><?= e(__('adm.email_login_note')) ?></p>
    </div>
    <div class="field"><label><?= e(__('adm.phone')) ?> *</label><input class="input" name="phone" required value="<?= $g('phone') ?>"></div>
  </div>
  <div class="grid grid-2">
    <div class="field"><label>WhatsApp</label><input class="input" name="whatsapp" value="<?= $g('whatsapp') ?>"></div>
    <div class="field"><label><?= e(__('adm.reg_no')) ?></label><input class="input" name="registration_no" value="<?= $g('registration_no') ?>"></div>
  </div>
  <div class="grid grid-2">
    <div class="field">
      <label><?= e(__('adm.col.category')) ?></label>
      <select class="input" name="category">
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c) ?>" <?= $selCat === $c ? 'selected' : '' ?>><?= e(__('merchant.category_options.' . $c)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label><?= e(__('adm.col.location')) ?></label>
      <select class="input" name="location_id">
        <option value="">—</option>
        <?php foreach ($locations as $loc): ?>
          <option value="<?= e((string) $loc['id']) ?>" <?= $selLoc === (int) $loc['id'] ? 'selected' : '' ?>><?= e($loc['area_name']) ?> · <?= e($loc['state']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="field"><label><?= e(__('adm.address')) ?></label><textarea class="input" name="address" rows="2"><?= $g('address') ?></textarea></div>
  <button class="btn btn-primary btn-lg"><?= e(__('adm.save')) ?></button>
</form>
