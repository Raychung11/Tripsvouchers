<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$active = fn (string $p) => str_starts_with($path, $p) ? 'active' : '';
?>
<!doctype html>
<html lang="<?= e($_lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0D47A1">
  <title><?= e(($title ?? __('admin.dashboard')) . ' · Admin · ' . __('app.name')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>?v=<?= (int) @filemtime(SLV_ROOT . '/public/assets/css/app.css') ?>">
  <link rel="stylesheet" href="<?= e(asset('css/ui.css')) ?>?v=<?= (int) @filemtime(SLV_ROOT . '/public/assets/css/ui.css') ?>">
</head>
<body class="ui-w">
  <?= (new \App\Core\View())->partial('topbar') ?>
  <div class="app-shell">
    <aside class="app-side">
      <h3><?= e(__('nav.admin')) ?><?php if (!admin_can_write()): ?> · <?= e(__('adm.read_only_badge')) ?><?php endif; ?></h3>
      <a href="<?= e(url('/admin/dashboard')) ?>" class="<?= $active('/admin/dashboard') ?>"><?= e(__('admin.dashboard')) ?></a>
      <a href="<?= e(url('/admin/merchants')) ?>" class="<?= $active('/admin/merchants') ?>"><?= e(__('admin.merchants')) ?></a>
      <a href="<?= e(url('/admin/campaigns')) ?>" class="<?= $active('/admin/campaigns') ?>"><?= e(__('admin.campaigns')) ?></a>
      <a href="<?= e(url('/admin/locations')) ?>" class="<?= $active('/admin/locations') ?>"><?= e(__('admin.locations')) ?></a>
      <a href="<?= e(url('/admin/vouchers')) ?>" class="<?= $active('/admin/vouchers') ?>"><?= e(__('admin.vouchers')) ?></a>
      <a href="<?= e(url('/admin/redemptions')) ?>" class="<?= $active('/admin/redemptions') ?>"><?= e(__('admin.redemptions')) ?></a>
      <a href="<?= e(url('/admin/payments')) ?>" class="<?= $active('/admin/payments') ?>"><?= e(__('adm.payments')) ?></a>
      <a href="<?= e(url('/admin/wallet')) ?>" class="<?= $active('/admin/wallet') ?>"><?= e(__('admin.wallet')) ?></a>
      <a href="<?= e(url('/admin/analytics')) ?>" class="<?= $active('/admin/analytics') ?>"><?= e(__('admin.analytics')) ?></a>
      <a href="<?= e(url('/admin/meta')) ?>" class="<?= $active('/admin/meta') ?>"><?= e(__('admin.meta.nav')) ?></a>
      <?php if (admin_can_write()): ?>
        <a href="<?= e(url('/admin/site')) ?>" class="<?= $active('/admin/site') ?>"><?= e(__('admin.site_settings')) ?></a>
        <a href="<?= e(url('/admin/staff')) ?>" class="<?= $active('/admin/staff') ?>"><?= e(__('adm.staff')) ?></a>
        <a href="<?= e(url('/admin/activity')) ?>" class="<?= $active('/admin/activity') ?>"><?= e(__('adm.activity')) ?></a>
      <?php endif; ?>
      <a href="<?= e(url('/admin/account')) ?>" class="<?= $active('/admin/account') ?>"><?= e(__('adm.my_account')) ?></a>
      <hr>
      <form method="post" action="<?= e(url('/admin/logout')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-outline btn-block btn-sm" type="submit"><?= e(__('nav.logout')) ?></button>
      </form>
    </aside>
    <main class="app-main">
      <?= (new \App\Core\View())->partial('flash', ['_flash' => $_flash, '_errors' => $_errors]) ?>
      <?= $content ?>
    </main>
  </div>
  <?= (new \App\Core\View())->partial('mobile_nav') ?>
  <?= \App\Core\View::popScripts() ?>
  <script src="<?= e(asset('js/app.js')) ?>?v=<?= (int) @filemtime(SLV_ROOT . '/public/assets/js/app.js') ?>"></script>
</body>
</html>
