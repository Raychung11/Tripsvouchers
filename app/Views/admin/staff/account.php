<?php /** @var array $me */ ?>
<h1 class="mt-0"><?= e(__('adm.my_account')) ?></h1>
<div class="card" style="max-width:640px;">
  <p class="mt-0"><strong><?= e($me['name'] ?? '') ?></strong> · <?= e($me['email'] ?? '') ?> · <?= e(__('adm.role.' . ($me['role'] ?? 'admin'))) ?></p>
  <h3><?= e(__('adm.change_password')) ?></h3>
  <form method="post" action="<?= e(url('/admin/account/password')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label><?= e(__('adm.current_password')) ?></label><input class="input" type="password" name="current_password" required autocomplete="current-password"></div>
    <div class="field"><label><?= e(__('adm.new_password')) ?></label><input class="input" type="password" name="new_password" required minlength="10" autocomplete="new-password"></div>
    <div class="field"><label><?= e(__('adm.confirm_password')) ?></label><input class="input" type="password" name="confirm_password" required minlength="10" autocomplete="new-password"></div>
    <button class="btn btn-primary" type="submit"><?= e(__('adm.change_password')) ?></button>
  </form>
</div>
