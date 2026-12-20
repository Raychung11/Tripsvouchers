<?php /** @var array $rows */ /** @var array $pager */ ?>
<h1 class="mt-0"><?= e(__('adm.activity')) ?></h1>
<div class="card">
  <?php if (empty($rows)): ?>
    <p class="text-muted"><?= e(__('adm.activity_empty')) ?></p>
  <?php else: ?>
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr><th><?= e(__('adm.col.date')) ?></th><th><?= e(__('adm.col.who')) ?></th><th><?= e(__('adm.col.action')) ?></th><th><?= e(__('adm.col.details')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $a):
        $label = __('adm.act.' . str_replace('.', '_', $a['action']));
        if (str_starts_with($label, 'adm.act.')) { $label = $a['action']; }
        $link = match ($a['entity']) {
            'merchant' => '/admin/merchants/' . $a['entity_id'],
            'campaign' => '/admin/campaigns/' . $a['entity_id'],
            default    => null,
        };
        $meta = $a['meta'] ? json_decode((string) $a['meta'], true) : null;
        $details = [];
        if (is_array($meta)) {
            foreach ($meta as $k => $v) {
                $details[] = $k . ': ' . (is_array($v) ? implode(', ', array_map(fn ($kk, $vv) => is_int($kk) ? (string) $vv : $kk . '=' . (is_scalar($vv) ? (string) $vv : json_encode($vv)), array_keys($v), $v)) : (string) $v);
            }
        }
      ?>
        <tr>
          <td data-label="<?= e(__('adm.col.date')) ?>"><?= e($a['created_at']) ?></td>
          <td data-label="<?= e(__('adm.col.who')) ?>" class="adm-wrap"><?= e($a['user_name'] ?? ('#' . $a['user_id'])) ?></td>
          <td data-label="<?= e(__('adm.col.action')) ?>">
            <?= e($label) ?>
            <?php if ($link): ?> · <a href="<?= e(url($link)) ?>">#<?= e((string) $a['entity_id']) ?></a><?php endif; ?>
          </td>
          <td data-label="<?= e(__('adm.col.details')) ?>" class="adm-wrap" style="font-size:.85rem;"><?= e(implode(' · ', $details)) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <?= (new \App\Core\View())->partial('admin_pager', ['pager' => $pager]) ?>
</div>
