<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Pager;

/** Admin: staff accounts (admin + gov), own password, and the activity log. */
class StaffController extends Controller
{
    private const MIN_PASSWORD = 10;

    public function index(array $params): void
    {
        $this->render('admin/staff/index', [
            'title'         => __('adm.staff'),
            'rows'          => Database::all('SELECT id, name, email, role, status, created_at FROM users WHERE role IN ("admin","gov") ORDER BY role, name'),
            'temp_password' => flash('temp_password'),
            'temp_email'    => flash('temp_email'),
        ]);
    }

    public function store(array $params): void
    {
        $data = [
            'name'  => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'role'  => (string) $this->input('role', 'gov'),
        ];
        $errors = $this->validate(['name' => 'required', 'email' => 'required|email'], $data);
        if (!in_array($data['role'], ['admin', 'gov'], true)) {
            $errors['role'][] = __('adm.invalid_choice');
        }
        if (!$errors && (int) Database::value('SELECT COUNT(*) FROM users WHERE email = ?', [$data['email']]) > 0) {
            $errors['email'][] = __('adm.email_taken');
        }
        if ($errors) {
            flash('errors', $errors);
            flash_input($data);
            redirect('/admin/staff');
        }
        $temp = MerchantController::tempPassword();
        $id = Database::insert(
            'INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, "active")',
            [$data['name'], $data['email'], password_hash($temp, PASSWORD_DEFAULT), $data['role']]
        );
        Audit::log('staff.create', 'user', (int) $id, ['email' => $data['email'], 'role' => $data['role']]);
        flash('temp_password', $temp);
        flash('temp_email', $data['email']);
        redirect('/admin/staff');
    }

    /** Suspend or reactivate a staff login. You can't lock yourself out. */
    public function toggle(array $params): void
    {
        $id = (int) $params['id'];
        $user = Database::fetch('SELECT id, email, role, status FROM users WHERE id = ? AND role IN ("admin","gov")', [$id]);
        if (!$user || $id === Auth::id()) {
            flash('error', __('adm.cannot_change_self'));
            redirect('/admin/staff');
        }
        $new = $user['status'] === 'active' ? 'suspended' : 'active';
        if ($new === 'suspended' && $user['role'] === 'admin'
            && (int) Database::value('SELECT COUNT(*) FROM users WHERE role = "admin" AND status = "active"') <= 1) {
            flash('error', __('adm.last_admin'));
            redirect('/admin/staff');
        }
        Database::run('UPDATE users SET status = ? WHERE id = ?', [$new, $id]);
        Audit::log('staff.' . ($new === 'active' ? 'reactivate' : 'suspend'), 'user', $id, ['email' => $user['email']]);
        flash('success', __('adm.saved'));
        redirect('/admin/staff');
    }

    public function account(array $params): void
    {
        $this->render('admin/staff/account', [
            'title' => __('adm.my_account'),
            'me'    => Database::fetch('SELECT id, name, email, role FROM users WHERE id = ?', [Auth::id()]),
        ]);
    }

    public function changePassword(array $params): void
    {
        $current = (string) $this->input('current_password', '');
        $new     = (string) $this->input('new_password', '');
        $confirm = (string) $this->input('confirm_password', '');
        $row = Database::fetch('SELECT id, password FROM users WHERE id = ?', [Auth::id()]);
        if (!$row || !password_verify($current, $row['password'])) {
            flash('error', __('adm.wrong_current_password'));
            redirect('/admin/account');
        }
        if (mb_strlen($new) < self::MIN_PASSWORD) {
            flash('error', __('adm.password_too_short', ['min' => (string) self::MIN_PASSWORD]));
            redirect('/admin/account');
        }
        if ($new !== $confirm) {
            flash('error', __('adm.password_mismatch'));
            redirect('/admin/account');
        }
        if (password_verify($new, $row['password'])) {
            flash('error', __('adm.password_same'));
            redirect('/admin/account');
        }
        Database::run('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $row['id']]);
        session_regenerate_id(true);
        Audit::log('staff.password_change', 'user', (int) $row['id']);
        flash('success', __('adm.password_changed'));
        redirect('/admin/account');
    }

    public function activity(array $params): void
    {
        $pager = Pager::run(
            'SELECT COUNT(*) FROM audit_logs',
            'SELECT a.*, u.name AS user_name, u.email AS user_email
             FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC',
            [],
            100
        );
        $this->render('admin/staff/activity', [
            'title' => __('adm.activity'),
            'rows'  => $pager['rows'],
            'pager' => $pager,
        ]);
    }
}
