<?php /** @var array $campaign */ /** @var array $merchants */ /** @var bool $claimable */ /** @var bool $coming_soon */
use App\Models\Campaign;
use App\Models\Merchant; ?>
<?php
$bannerImg  = $campaign['banner_image'] ?? null;
$bannerCss  = 'linear-gradient(135deg, #0B3FB0 0%, #2E3FD6 45%, #6A4CFF 100%)';
if ($bannerImg) {
    $bannerCss = 'linear-gradient(135deg, rgba(13,71,161,.82), rgba(9,52,121,.88)), url(\'' . e(asset_or_upload($bannerImg)) . '\') center / cover no-repeat';
}
?>
<article class="card" style="overflow:hidden; padding:0;">
  <div style="background: <?= $bannerCss ?>; color:#fff; padding:32px 24px;">
    <div class="pill" style="background:rgba(255,255,255,.18); color:#fff;"><?= e(__('campaign.types.' . $campaign['voucher_type'])) ?></div>
    <h1 style="margin:.4em 0 .2em;"><?= e($campaign['campaign_name']) ?></h1>
    <p style="margin:0; opacity:.9;">📍 <?= e($campaign['location_name'] ?? '') ?> · <?= e($campaign['location_state'] ?? '') ?></p>
    <p class="font-bold" style="font-size:1.6rem; margin: 16px 0 0;"><?= e(rm($campaign['voucher_value'])) ?></p>
    <?php $left = Campaign::remaining($campaign); $soonEnd = Campaign::endingSoon($campaign); ?>
    <?php if (empty($coming_soon) && ($soonEnd || $left !== null)): ?>
      <p class="camp-badges" style="margin-top:10px;">
        <?php if ($soonEnd): ?><span class="vg-badge hot">⏳ <?= e(__('ux.ending_soon')) ?></span><?php endif; ?>
        <?php if ($left !== null): ?><span class="vg-badge on-dark"><?= e(__('ux.left', ['n' => $left, 'total' => (int) $campaign['claim_limit']])) ?></span><?php endif; ?>
      </p>
    <?php endif; ?>
  </div>
  <div style="padding:20px;">
    <p><?= nl2br(e($campaign['description'] ?? '')) ?></p>
    <div class="grid grid-2 mt-2">
      <div><strong><?= e(__('campaign.starts')) ?>:</strong> <?= e($campaign['start_date'] ?: '—') ?></div>
      <div><strong><?= e(__('campaign.ends')) ?>:</strong> <?= e($campaign['end_date'] ?: '—') ?></div>
    </div>
    <p class="text-muted mt-2">
      <?= (int) $campaign['claim_limit'] > 0
            ? e(__('campaign.limit', ['n' => (int) $campaign['claim_limit']]))
            : e(__('campaign.unlimited')) ?>
    </p>
    <?php if ($claimable): ?>
      <a href="<?= e(url('/claim/' . $campaign['id'])) ?>" class="btn btn-accent btn-lg btn-block mt-2"><?= e(__('campaign.claim_now')) ?></a>
    <?php elseif (!empty($coming_soon)): ?>
      <div class="alert alert-info"><strong><?= e(__('campaign.coming_soon')) ?></strong><br><?= e(__('campaign.coming_soon_note')) ?></div>
    <?php else: ?>
      <div class="alert alert-warning"><?= e(__('claim.closed')) ?></div>
    <?php endif; ?>
    <?php
      $shareUrl  = url('/campaigns/' . $campaign['id']);
      $shareText = __('ux.share_text') . ' ' . $campaign['campaign_name'] . ' (' . rm($campaign['voucher_value']) . ')';
    ?>
    <div class="vg-share">
      <span class="vg-share-label"><?= e(__('ux.share')) ?></span>
      <a class="shop-dir-btn wa" href="<?= e('https://wa.me/?text=' . rawurlencode($shareText . ' ' . $shareUrl . '?src=wa')) ?>" target="_blank" rel="noopener">💬 WhatsApp</a>
      <a class="shop-dir-btn" href="<?= e('https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($shareUrl . '?src=fb')) ?>" target="_blank" rel="noopener">Facebook</a>
      <button type="button" class="shop-dir-btn ghost" data-share="<?= e($shareUrl . '?src=copy') ?>" data-share-title="<?= e($campaign['campaign_name']) ?>" data-share-done="<?= e(__('ux.copied')) ?>" data-share-mode="copy">🔗 <?= e(__('ux.copy_link')) ?></button>
    </div>
  </div>
</article>

<?php if (!empty($campaign['terms'])): ?>
  <div class="card">
    <h3 class="mt-0"><?= e(__('campaign.terms')) ?></h3>
    <p class="text-muted" style="white-space:pre-line;"><?= e($campaign['terms']) ?></p>
  </div>
<?php endif; ?>

<div class="card">
  <h3 class="mt-0"><?= e(__('campaign.merchants')) ?></h3>
  <?php if (empty($merchants)): ?>
    <p class="text-muted"><?= e(__('campaign.no_shops')) ?></p>
  <?php else: ?>
    <ul class="shop-list">
      <?php foreach ($merchants as $m):
        $maps = Merchant::mapsUrl($m);
        $waze = Merchant::wazeUrl($m); ?>
        <li>
          <a class="shop-list-name" href="<?= e(Merchant::pageUrl($m)) ?>"><?= e($m['business_name']) ?></a>
          <div class="text-muted shop-list-meta">
            <?= e(__('merchant.category_options.' . $m['category'])) ?>
            <?php if (!empty($m['address'])): ?> · <?= e($m['address']) ?><?php endif; ?>
          </div>
          <?php if ($maps || $waze): ?>
            <div class="shop-dir">
              <?php if ($maps): ?><a class="shop-dir-btn" href="<?= e($maps) ?>" target="_blank" rel="noopener">📍 Google Maps</a><?php endif; ?>
              <?php if ($waze): ?><a class="shop-dir-btn" href="<?= e($waze) ?>" target="_blank" rel="noopener">🚗 Waze</a><?php endif; ?>
              <a class="shop-dir-btn ghost" href="<?= e(Merchant::pageUrl($m)) ?>"><?= e(__('campaign.view_shop')) ?> ›</a>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
