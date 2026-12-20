<?php /** @var array $rows */ /** @var ?string $temp_password */ /** @var ?string $temp_email */ ?>
<h1 class="mt-0"><?= e(__('adm.staff')) ?></h1>

<?php if (!empty($temp_password)): ?>
  <div class="alert alert-warning">
    <?= e(__('adm.staff_created', ['email' => (string) $temp_email])) ?>
    <div class="font-mono" style="font-size:1.2rem; margin:8px 0; user-select:all;"><?= e($temp_password) ?></div>
    <?= e(__('adm.temp_password_note')) ?>
  </div>
<?php endif; ?>

<div class="card">
  <div class="table-wrap"><table class="table adm-stack">
    <thead><tr><th><?= e(__('adm.col.name')) ?></th><th><?= e(__('adm.col.email')) ?></th><th><?= e(__('adm.col.role')) ?></th><th><?= e(__('adm.col.status')) ?></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $u): ?>
        <tr>
          <td data-label="<?= e(__('adm.col.name')) ?>"><?= e($u['name']) ?></td>
          <td data-label="<?= e(__('adm.col.email')) ?>" class="adm-wrap"><?= e($u['email']) ?></td>
          <td data-label="<?= e(__('adm.col.role')) ?>"><?= e(__('adm.role.' . $u['role'])) ?></td>
          <td data-label="<?= e(__('adm.col.status')) ?>"><?= status_pill($u['status']) ?></td>
          <td class="adm-actions">
            <?php if ((int) $u['id'] !== (int) \App\Core\Auth::id()): ?>
              <form method="post" action="<?= e(url('/admin/staff/' . $u['id'] . '/status')) ?>" data-confirm="<?= e(__('adm.confirm_staff_toggle')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline" type="submit"><?= e($u['status'] === 'active' ? __('admin.suspend') : __('adm.reactivate')) ?></button>
              </form>
            <?php else: ?>
              <span class="text-muted"><?= e(__('adm.you')) ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

<form class="card" method="post" action="<?= e(url('/admin/staff')) ?>" style="max-width:640px;">
  <h3 class="mt-0"><?= e(__('adm.add_staff')) ?></h3>
  <?= csrf_field() ?>
  <div class="grid grid-2">
    <div class="field"><label><?= e(__('adm.col.name')) ?></label><input class="input" name="name" required value="<?= e((string) old('name')) ?>"></div>
    <div class="field"><label><?= e(__('adm.col.email')) ?></label><input class="input" type="email" name="email" required value="<?= e((string) old('email')) ?>"></div>
  </div>
  <div class="field">
    <label><?= e(__('adm.col.role')) ?></label>
    <select class="input" name="role">
      <option value="gov"><?= e(__('adm.role.gov')) ?></option>
      <option value="admin"><?= e(__('adm.role.admin')) ?></option>
    </select>
    <p class="help"><?= e(__('adm.role_help')) ?></p>
  </div>
  <button class="btn btn-primary" type="submit"><?= e(__('adm.add_staff')) ?></button>
</form>
