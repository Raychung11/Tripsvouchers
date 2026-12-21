<?php
/**
 * Standalone full-document header.
 *
 * Renders <!doctype>, <head>, the topbar, and opens <main><div class="container">.
 * Pair with partials/footer.php to close the document.
 *
 * Usage from a controller-rendered view (paired with footer.php):
 *
 *     <?= (new \App\Core\View())->partial('header', [
 *         'title'           => 'Page title',           // optional
 *         'description'     => '...',                  // optional, defaults to app tagline
 *         'container_class' => 'container-sm',         // optional CSS class on the container
 *         'extra_head'      => '<link rel="...">',     // optional raw HTML injected into <head>
 *     ]) ?>
 *
 *     ... your page content ...
 *
 *     <?= (new \App\Core\View())->partial('footer') ?>
 *
 * Usage from a one-off PHP page (e.g. a custom landing page or print
 * handout) outside the View system:
 *
 *     require __DIR__ . '/../app/Views/partials/header.php';
 *     echo "<h1>Hello</h1>";
 *     require __DIR__ . '/../app/Views/partials/footer.php';
 */
$lang        = \App\Core\Lang::current();
$pageTitle   = isset($title) && $title !== '' ? $title . ' · ' . __('app.name') : __('app.name');
$description = $description ?? __('app.tagline');
$description = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $description)));
if (mb_strlen($description) > 160) {
    $description = rtrim(mb_substr($description, 0, 157)) . '…';
}
$_reqPath    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$_bodyClass  = 'ui-w' . (rtrim($_reqPath, '/') === '' ? ' page-home' : '');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#2B3FD6">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($description) ?>">
<?php
// ── Search + share basics ───────────────────────────────────────────────
// Personal or signed-in pages stay out of search results.
$_noindex  = (bool) preg_match('#^/(claim|voucher|redeem|my|merchant|admin|billplz|lang|offline)(/|$)#', $_reqPath);
$_pagePath = $_reqPath === '/' ? '/' : rtrim($_reqPath, '/');
$_pageUrl  = url($_pagePath);
$_withLang = fn (string $code) => $_pageUrl . '?lang=' . $code;
// Default share picture: the Penyu turtle. A new file name (not icon-512.png)
// so WhatsApp and Facebook fetch it fresh instead of the cached old SLV icon.
$_ogDefault = empty($og_image);
$_ogImage  = !$_ogDefault ? asset_or_upload((string) $og_image) : url('/assets/img/share-turtle-600.png');
$_ogLocale = ['ms' => 'ms_MY', 'en' => 'en_MY', 'zh' => 'zh_MY'][$lang] ?? 'ms_MY';
?>
<?php if ($_noindex): ?>
  <meta name="robots" content="noindex, nofollow">
<?php else: ?>
  <link rel="canonical" href="<?= e($_withLang($lang)) ?>">
  <?php foreach (['ms', 'en', 'zh'] as $_l): ?>
  <link rel="alternate" hreflang="<?= e($_l) ?>" href="<?= e($_withLang($_l)) ?>">
  <?php endforeach; ?>
  <link rel="alternate" hreflang="x-default" href="<?= e($_pageUrl) ?>">
<?php endif; ?>
  <meta property="og:site_name" content="Voucher Goodie">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($description) ?>">
  <meta property="og:url" content="<?= e($_noindex ? $_pageUrl : $_withLang($lang)) ?>">
  <meta property="og:image" content="<?= e($_ogImage) ?>">
<?php if ($_ogDefault): ?>
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="600">
  <meta property="og:image:height" content="600">
<?php endif; ?>
  <meta property="og:image:alt" content="Voucher Goodie">
  <meta name="twitter:image" content="<?= e($_ogImage) ?>">
  <meta property="og:locale" content="<?= e($_ogLocale) ?>">
  <meta name="twitter:card" content="<?= !$_ogDefault ? 'summary_large_image' : 'summary' ?>">
<?php if (!empty($json_ld) && is_array($json_ld)): ?>
  <script type="application/ld+json"><?= json_encode($json_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>

  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/img/favicon-32.png?v=2">
  <link rel="icon" type="image/png" sizes="16x16" href="/assets/img/favicon-16.png?v=2">
  <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png?v=2">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Voucher Goodie">
  <meta name="mobile-web-app-capable" content="yes">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"></noscript>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>?v=<?= (int) @filemtime(SLV_ROOT . '/public/assets/css/app.css') ?>">
  <link rel="stylesheet" href="<?= e(asset('css/ui.css')) ?>?v=<?= (int) @filemtime(SLV_ROOT . '/public/assets/css/ui.css') ?>">
  <?php if (!empty($extra_head)) echo $extra_head; ?>
</head>
<body class="<?= e($_bodyClass) ?>">
<?= (new \App\Core\View())->partial('topbar') ?>
<main>
  <div class="container <?= e($container_class ?? '') ?>" style="padding-top:24px;">
