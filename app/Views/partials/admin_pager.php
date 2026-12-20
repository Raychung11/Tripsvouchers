<?php /** @var array $pager */
if (($pager['pages'] ?? 1) <= 1) {
    if (isset($pager['total'])) {
        echo '<p class="text-muted adm-count">' . e(__('adm.showing_all', ['n' => (string) $pager['total']])) . '</p>';
    }
    return;
}
$p = (int) $pager['page']; $n = (int) $pager['pages'];
?>
<nav class="adm-pager" aria-label="<?= e(__('adm.pages')) ?>">
  <span class="text-muted"><?= e(__('adm.page_of', ['page' => (string) $p, 'pages' => (string) $n, 'total' => (string) $pager['total']])) ?></span>
  <span class="adm-pager-btns">
    <?php if ($p > 1): ?><a class="btn btn-sm btn-outline" href="<?= e(query_url(['page' => $p - 1])) ?>">← <?= e(__('adm.prev')) ?></a><?php endif; ?>
    <?php if ($p < $n): ?><a class="btn btn-sm btn-outline" href="<?= e(query_url(['page' => $p + 1])) ?>"><?= e(__('adm.next')) ?> →</a><?php endif; ?>
  </span>
</nav>
