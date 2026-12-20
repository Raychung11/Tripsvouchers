<?php
/** @var array $merchant */ /** @var array $campaigns */
use App\Models\Campaign;
use App\Models\Merchant;

$m      = $merchant;
$maps   = Merchant::mapsUrl($m);
$waze   = Merchant::wazeUrl($m);
$wa     = Merchant::whatsappUrl($m);
$photos = Merchant::photos($m);
?>
<div class="container-sm" style="max-width:720px; margin:0 auto;">
  <a href="<?= e(url('/merchants')) ?>" class="text-muted">← <?= e(__('campaign.all_shops')) ?></a>

  <article class="card mt-2 shop-page">
    <div class="shop-page-head">
      <?php if (!empty($m['logo'])): ?>
        <img class="shop-logo" src="<?= e(asset_or_upload($m['logo'])) ?>" alt="">
      <?php else: ?>
        <span class="shop-logo shop-logo-blank" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $m['business_name'], 0, 1))) ?></span>
      <?php endif; ?>
      <div>
        <h1 class="mt-0" style="margin-bottom:6px;"><?= e($m['business_name']) ?></h1>
        <span class="pill pill-info"><?= e(__('merchant.category_options.' . $m['category'])) ?></span>
      </div>
    </div>

    <?php if ($photos): ?>
      <div class="shop-photos">
        <?php foreach ($photos as $p): ?>
          <img src="<?= e(asset_or_upload($p)) ?>" alt="" loading="lazy">
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <dl class="shop-facts">
      <?php if (!empty($m['address'])): ?>
        <dt><?= e(__('campaign.address')) ?></dt>
        <dd><?= e($m['address']) ?></dd>
      <?php endif; ?>
      <?php if (!empty($m['operating_hours'])): ?>
        <dt><?= e(__('campaign.hours')) ?></dt>
        <dd><?= e($m['operating_hours']) ?></dd>
      <?php endif; ?>
    </dl>

    <?php if ($maps || $waze || $wa): ?>
      <h2 class="shop-sub"><?= e(__('campaign.get_directions')) ?></h2>
      <div class="shop-dir big">
        <?php if ($maps): ?><a class="shop-dir-btn" href="<?= e($maps) ?>" target="_blank" rel="noopener">📍 Google Maps</a><?php endif; ?>
        <?php if ($waze): ?><a class="shop-dir-btn" href="<?= e($waze) ?>" target="_blank" rel="noopener">🚗 Waze</a><?php endif; ?>
        <?php if ($wa): ?><a class="shop-dir-btn wa" href="<?= e($wa) ?>" target="_blank" rel="noopener">💬 WhatsApp</a><?php endif; ?>
      </div>
    <?php endif; ?>
  </article>

  <div class="card">
    <h2 class="mt-0 shop-sub"><?= e(__('campaign.shop_vouchers')) ?></h2>
    <?php if (empty($campaigns)): ?>
      <p class="text-muted"><?= e(__('campaign.shop_no_vouchers')) ?></p>
    <?php else: ?>
      <ul class="shop-vouchers">
        <?php foreach ($campaigns as $c): $ok = Campaign::claimable($c); ?>
          <li>
            <a href="<?= e(url('/campaigns/' . $c['id'])) ?>">
              <span>
                <strong><?= e($c['campaign_name']) ?></strong>
                <small class="text-muted"><?= e(__('campaign.types.' . $c['voucher_type'])) ?><?php if (!empty($c['end_date'])): ?> · <?= e(__('campaign.ends')) ?> <?= e($c['end_date']) ?><?php endif; ?></small>
              </span>
              <span class="shop-v-value"><?= e(rm($c['voucher_value'])) ?></span>
            </a>
            <?php if ($ok): ?>
              <a class="btn btn-accent btn-sm" href="<?= e(url('/claim/' . $c['id'])) ?>"><?= e(__('campaign.claim_now')) ?></a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
