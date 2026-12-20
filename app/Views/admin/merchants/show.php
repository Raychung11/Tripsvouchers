<?php /** @var array $merchant */ /** @var ?array $sub */ /** @var int $paid_subs */ /** @var array $transactions */ /** @var array $redemptions */ /** @var ?string $temp_password */
$canWrite = admin_can_write();
$mid = (int) $merchant['id'];
?>
<a href="<?= e(url('/admin/merchants')) ?>" class="text-muted">← <?= e(__('common.back')) ?></a>
<div class="flex-between mt-1">
  <h1 class="mt-0"><?= e($merchant['business_name']) ?></h1>
  <?php if ($canWrite): ?>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/merchants/' . $mid . '/edit')) ?>"><?= e(__('admin.edit')) ?></a>
  <?php endif; ?>
</div>

<?php if (!empty($temp_password)): ?>
  <div class="alert alert-warning">
    <?= e(__('adm.temp_password_intro')) ?>
    <div class="font-mono" style="font-size:1.2rem; margin:8px 0; user-select:all;"><?= e($temp_password) ?></div>
    <?= e(__('adm.temp_password_note')) ?>
  </div>
<?php endif; ?>

<?php if ($merchant['status'] === 'pending'): ?>
  <div class="alert alert-info">
    <?= e($paid_subs > 0 ? __('adm.pending_paid_note') : __('adm.pending_unpaid_note')) ?>
  </div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <h3 class="mt-0"><?= e(__('adm.profile')) ?></h3>
    <p class="text-muted"><?= e(__('adm.col.owner')) ?>: <?= e($merchant['owner_name']) ?></p>
    <p class="text-muted adm-wrap"><?= e($merchant['email']) ?> · <?= e($merchant['phone']) ?></p>
    <p><?= e(__('adm.col.category')) ?>: <?= e(__('merchant.category_options.' . $merchant['category'])) ?></p>
    <p><?= e(__('adm.address')) ?>: <?= e($merchant['address'] ?: '—') ?></p>
    <p><?= e(__('adm.col.status')) ?>: <?= status_pill($merchant['status']) ?></p>

    <?php if ($canWrite): ?>
    <div class="flex gap-1 mt-2" style="flex-wrap:wrap;">
      <?php if ($merchant['status'] !== 'active'): ?>
        <form method="post" action="<?= e(url('/admin/merchants/' . $mid . '/approve')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-success btn-sm"><?= e($merchant['status'] === 'suspended' ? __('adm.reactivate') : __('admin.approve')) ?></button>
        </form>
      <?php endif; ?>
      <?php if ($merchant['status'] !== 'suspended'): ?>
        <form method="post" action="<?= e(url('/admin/merchants/' . $mid . '/suspend')) ?>" data-confirm="<?= e(__('adm.confirm_suspend')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-danger btn-sm"><?= e(__('admin.suspend')) ?></button>
        </form>
      <?php endif; ?>
      <form method="post" action="<?= e(url('/admin/merchants/' . $mid . '/password')) ?>" data-confirm="<?= e(__('adm.confirm_reset_password')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-outline btn-sm"><?= e(__('adm.reset_password')) ?></button>
      </form>
    </div>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3 class="mt-0"><?= e(__('adm.wallet_and_sub')) ?></h3>
    <div class="stat info">
      <div class="stat-label"><?= e(__('merchant.wallet_balance')) ?></div>
      <div class="stat-value"><?= e(rm($merchant['wallet_balance'])) ?></div>
    </div>
    <p class="mt-2"><?= e(__('adm.col.subscription')) ?>: <?= status_pill($merchant['subscription_status']) ?></p>
    <?php if ($sub): ?>
      <p class="text-muted"><?= e(__('adm.expires')) ?>: <?= e($sub['expiry_date']) ?></p>
    <?php endif; ?>

    <?php if ($canWrite): ?>
    <details class="mt-2 adm-details">
      <summary><?= e(__('adm.adjust_wallet')) ?></summary>
      <form method="post" action="<?= e(url('/admin/merchants/' . $mid . '/wallet')) ?>" class="mt-1" data-confirm="<?= e(__('adm.confirm_wallet')) ?>">
        <?= csrf_field() ?>
        <div class="grid grid-2">
          <div class="field">
            <label><?= e(__('adm.wallet_direction')) ?></label>
            <select class="input" name="direction">
              <option value="credit"><?= e(__('adm.wallet_credit')) ?></option>
              <option value="debit"><?= e(__('adm.wallet_debit')) ?></option>
            </select>
          </div>
          <div class="field">
            <label><?= e(__('adm.amount_rm')) ?></label>
            <input class="input" type="number" name="amount" step="0.01" min="0.01" max="10000" required>
          </div>
        </div>
        <div class="field">
          <label><?= e(__('adm.wallet_type')) ?></label>
          <select class="input" name="type">
            <option value="adjustment"><?= e(__('adm.wallet_type_adjustment')) ?></option>
            <option value="refund"><?= e(__('adm.wallet_type_refund')) ?></option>
          </select>
        </div>
        <div class="field">
          <label><?= e(__('adm.reason')) ?></label>
          <input class="input" name="reason" maxlength="200" required placeholder="<?= e(__('adm.reason_hint')) ?>">
        </div>
        <button class="btn btn-primary btn-sm" type="submit"><?= e(__('adm.save')) ?></button>
      </form>
    </details>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <h3 class="mt-0"><?= e(__('adm.wallet_tx')) ?></h3>
  <?php if (empty($transactions)): ?>
    <p class="text-muted">—</p>
  <?php else: ?>
    <div class="table-wrap"><table class="table adm-stack">
      <thead><tr><th><?= e(__('adm.col.date')) ?></th><th><?= e(__('adm.col.type')) ?></th><th><?= e(__('adm.col.amount')) ?></th><th><?= e(__('adm.col.after')) ?></th><th><?= e(__('adm.col.description')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($transactions as $tx): ?>
        <tr>
          <td data-label="<?= e(__('adm.col.date')) ?>"><?= e($tx['created_at']) ?></td>
          <td data-label="<?= e(__('adm.col.type')) ?>"><span class="pill <?= $tx['amount'] >= 0 ? 'pill-success' : 'pill-danger' ?>"><?= e(__('adm.tx.' . $tx['type'])) ?></span></td>
          <td data-label="<?= e(__('adm.col.amount')) ?>"><?= e(rm($tx['amount'])) ?></td>
          <td data-label="<?= e(__('adm.col.after')) ?>"><?= e(rm($tx['balance_after'])) ?></td>
          <td data-label="<?= e(__('adm.col.description')) ?>"><?= e($tx['description'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>

<div class="card">
  <h3 class="mt-0"><?= e(__('admin.redemptions')) ?></h3>
  <?php if (empty($redemptions)): ?>
    <p class="text-muted">—</p>
  <?php else: ?>
    <div class="table-wrap"><table class="table adm-stack">
      <thead><tr><th><?= e(__('adm.col.date')) ?></th><th><?= e(__('adm.col.voucher')) ?></th><th><?= e(__('adm.col.campaign')) ?></th><th><?= e(__('adm.col.fee')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($redemptions as $r): ?>
        <tr>
          <td data-label="<?= e(__('adm.col.date')) ?>"><?= e($r['redeemed_at']) ?></td>
          <td data-label="<?= e(__('adm.col.voucher')) ?>" class="font-mono"><?= e($r['voucher_code']) ?></td>
          <td data-label="<?= e(__('adm.col.campaign')) ?>"><?= e($r['campaign_name']) ?></td>
          <td data-label="<?= e(__('adm.col.fee')) ?>"><?= e(rm($r['redemption_fee'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
