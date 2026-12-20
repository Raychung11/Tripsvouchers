<?php /** @var array $merchants */
use App\Models\Merchant; ?>
<h1 class="mt-0 mb-2"><?= e(__('nav.merchants')) ?></h1>

<?php if (empty($merchants)): ?>
  <div class="card text-center text-muted">—</div>
<?php else: ?>
  <div class="grid grid-2">
    <?php foreach ($merchants as $m):
      $page = Merchant::pageUrl($m);
      $maps = Merchant::mapsUrl($m);
      $waze = Merchant::wazeUrl($m); ?>
      <article class="card shop-card">
        <div class="shop-card-head">
          <?php if (!empty($m['logo'])): ?>
            <img class="shop-logo sm" src="<?= e(asset_or_upload($m['logo'])) ?>" alt="" loading="lazy">
          <?php endif; ?>
          <h3 class="mt-0"><a href="<?= e($page) ?>"><?= e($m['business_name']) ?></a></h3>
        </div>
        <div class="pill pill-info"><?= e(__('merchant.category_options.' . $m['category'])) ?></div>
        <?php if (!empty($m['address'])): ?>
          <p class="text-muted" style="margin:8px 0 0; font-size:.9rem;">📍 <?= e($m['address']) ?></p>
        <?php else: ?>
          <p class="text-muted" style="margin:8px 0 0;">📍 <?= e($m['location_name'] ?? '') ?>, <?= e($m['location_state'] ?? '') ?></p>
        <?php endif; ?>
        <?php if (!empty($m['operating_hours'])): ?>
          <p class="text-muted" style="margin:4px 0 0; font-size:.9rem;">⏰ <?= e($m['operating_hours']) ?></p>
        <?php endif; ?>
        <div class="shop-dir">
          <?php if ($maps): ?><a class="shop-dir-btn" href="<?= e($maps) ?>" target="_blank" rel="noopener">📍 Google Maps</a><?php endif; ?>
          <?php if ($waze): ?><a class="shop-dir-btn" href="<?= e($waze) ?>" target="_blank" rel="noopener">🚗 Waze</a><?php endif; ?>
          <a class="shop-dir-btn ghost" href="<?= e($page) ?>"><?= e(__('campaign.view_shop')) ?> ›</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
