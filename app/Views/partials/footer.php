<?php
/**
 * Standalone full-document footer.
 *
 * Closes the <main><div class="container"> opened in partials/header.php,
 * renders the visible footer block, flushes any pushed scripts, loads the
 * shared app.js bundle and closes </body></html>.
 *
 * See partials/header.php for usage examples.
 */
?>
  </div>
</main>
<?= (new \App\Core\View())->partial('footer_block') ?>
<?= (new \App\Core\View())->partial('mobile_nav') ?>
<?= \App\Core\View::popScripts() ?>
<script src="<?= e(asset('js/app.js')) ?>?v=<?= (int) @filemtime(SLV_ROOT . '/public/assets/js/app.js') ?>"></script>
<script>window.SLV_PWA_TEXT = <?= json_encode([
    'title'   => __('pwa.install_title'),
    'sub'     => __('pwa.install_sub'),
    'btn'     => __('pwa.install_btn'),
    'ios'     => __('pwa.install_ios'),
    'dismiss' => __('pwa.dismiss'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= e(asset('js/pwa.js')) ?>?v=<?= (int) @filemtime(SLV_ROOT . '/public/assets/js/pwa.js') ?>" defer></script>
</body>
</html>
