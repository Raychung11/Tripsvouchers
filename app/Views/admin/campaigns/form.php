<?php
/** @var ?array $campaign */ /** @var array $locations */
$action = $campaign ? url('/admin/campaigns/' . $campaign['id']) : url('/admin/campaigns');
$g = fn (string $k, $d = '') => e((string) old($k, $campaign[$k] ?? $d));
$selLoc    = (int) old('location_id', $campaign['location_id'] ?? 0);
$selType   = (string) old('voucher_type', $campaign['voucher_type'] ?? 'cash');
$selStatus = (string) old('status', $campaign['status'] ?? 'draft');
?>
<a href="<?= e(url('/admin/campaigns')) ?>" class="text-muted">← <?= e(__('common.back')) ?></a>
<h1 class="mt-1"><?= e($campaign ? __('admin.edit') : __('admin.create')) ?> · <?= e(__('admin.campaigns')) ?></h1>

<form class="card" method="post" action="<?= e($action) ?>" enctype="multipart/form-data" style="max-width:760px;">
  <?= csrf_field() ?>
  <div class="field"><label><?= e(__('adm.f.campaign_name')) ?> *</label><input class="input" name="campaign_name" required value="<?= $g('campaign_name') ?>"></div>
  <div class="field"><label><?= e(__('adm.f.description')) ?></label><textarea class="input" name="description"><?= $g('description') ?></textarea></div>
  <div class="grid grid-2">
    <div class="field">
      <label><?= e(__('adm.col.location')) ?></label>
      <select class="input" name="location_id">
        <option value="">—</option>
        <?php foreach ($locations as $loc): ?>
          <option value="<?= e($loc['id']) ?>" <?= $selLoc === (int) $loc['id'] ? 'selected' : '' ?>>
            <?= e($loc['area_name']) ?> · <?= e($loc['state']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label><?= e(__('adm.f.voucher_type')) ?></label>
      <select class="input" name="voucher_type">
        <?php foreach (['cash','discount','free_gift','b1f1','experience','tourism','festival'] as $vt): ?>
          <option value="<?= e($vt) ?>" <?= $selType === $vt ? 'selected' : '' ?>>
            <?= e(__('campaign.types.' . $vt)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="grid grid-3">
    <div class="field"><label><?= e(__('adm.f.voucher_value')) ?> *</label><input class="input" type="number" step="0.01" min="0" name="voucher_value" required value="<?= $g('voucher_value', '10') ?>"></div>
    <div class="field"><label><?= e(__('adm.f.claim_limit')) ?></label><input class="input" type="number" min="0" name="claim_limit" value="<?= $g('claim_limit', '0') ?>"></div>
    <div class="field">
      <label><?= e(__('adm.col.status')) ?></label>
      <select class="input" name="status">
        <?php foreach (['draft','active','paused','ended'] as $s): ?>
          <option value="<?= e($s) ?>" <?= $selStatus === $s ? 'selected' : '' ?>><?= e(__('adm.st.' . $s)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="grid grid-2">
    <div class="field"><label><?= e(__('adm.f.start_date')) ?></label><input class="input" type="date" name="start_date" value="<?= $g('start_date') ?>"></div>
    <div class="field"><label><?= e(__('adm.f.end_date')) ?></label><input class="input" type="date" name="end_date" value="<?= $g('end_date') ?>"></div>
  </div>
  <?php $currentBanner = $campaign['banner_image'] ?? ''; ?>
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
  <div class="field"><label><?= e(__('adm.f.terms')) ?></label><textarea class="input" name="terms"><?= $g('terms') ?></textarea></div>
  <?php if ($campaign && !empty($tr_available)):
    $trNames = ['ms' => 'Bahasa Melayu', 'en' => 'English', 'zh' => '中文'];
    $curHash = \App\Models\CampaignText::hash($campaign);
  ?>
    <h3 class="mb-0" id="translations"><?= e(__('ux.tr_title')) ?></h3>
    <p class="help mt-0"><?= e(__('ux.tr_help')) ?></p>
    <?php foreach ($trNames as $l => $lname):
      $row = $translations[$l] ?? null;
      $stale = $row && ($row['source'] ?? '') === 'ai' && ($row['source_hash'] ?? '') !== $curHash;
    ?>
      <details class="card" style="padding:.6rem .8rem; margin-bottom:.5rem;">
        <summary style="cursor:pointer; font-weight:600;">
          <?= e($lname) ?>
          <span class="text-muted" style="font-weight:400; font-size:.85rem;">
            · <?php if (!$row): ?><?= e(__('ux.tr_none')) ?>
            <?php elseif ($stale): ?><?= e(__('ux.tr_stale')) ?>
            <?php elseif (($row['source'] ?? '') === 'ai'): ?><?= e(__('ux.tr_by_ai')) ?>
            <?php else: ?><?= e(__('ux.tr_by_admin')) ?><?php endif; ?>
          </span>
        </summary>
        <div class="field mt-1"><label><?= e(__('adm.f.description')) ?></label>
          <textarea class="input" name="tr[<?= e($l) ?>][description]"><?= e((string) ($row['description'] ?? '')) ?></textarea></div>
        <div class="field"><label><?= e(__('adm.f.terms')) ?></label>
          <textarea class="input" name="tr[<?= e($l) ?>][terms]"><?= e((string) ($row['terms'] ?? '')) ?></textarea></div>
      </details>
    <?php endforeach; ?>
  <?php endif; ?>
  <button class="btn btn-primary btn-lg"><?= e(__('adm.save')) ?></button>
</form>
<?php if ($campaign && !empty($tr_available)): ?>
  <form class="card" method="post" action="<?= e(url('/admin/campaigns/' . $campaign['id'] . '/translate')) ?>" style="max-width:760px;">
    <?= csrf_field() ?>
    <p class="mt-0"><?= e(__('ux.tr_ai_note')) ?></p>
    <button class="btn btn-outline" type="submit"><?= e(__('ux.tr_ai_btn')) ?></button>
  </form>
<?php elseif ($campaign): ?>
  <p class="text-muted" style="max-width:760px;"><?= e(__('ux.tr_need_update')) ?></p>
<?php endif; ?>
