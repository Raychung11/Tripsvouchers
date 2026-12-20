<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Pager;
use App\Models\Location;
use App\Models\Merchant;

class MerchantController extends Controller
{
    private const CATEGORIES = ['fnb', 'hotel', 'retail', 'souvenir', 'attraction', 'transport', 'experience', 'others'];
    private const STATUSES   = ['pending', 'active', 'suspended'];

    public function index(array $params): void
    {
        $q      = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $where  = [];
        $args   = [];
        if ($q !== '') {
            $where[] = '(m.business_name LIKE ? OR m.owner_name LIKE ? OR m.email LIKE ? OR m.phone LIKE ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like, $like);
        }
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'm.status = ?';
            $args[] = $status;
        }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $pager = Pager::run(
            'SELECT COUNT(*) FROM merchants m' . $sqlWhere,
            'SELECT m.*, l.area_name AS location_name,
                    (SELECT COUNT(*) FROM merchant_subscriptions s
                      WHERE s.merchant_id = m.id AND s.payment_status = "paid") AS paid_subs
             FROM merchants m
             LEFT JOIN locations l ON l.id = m.location_id' . $sqlWhere . '
             ORDER BY FIELD(m.status, "pending", "active", "suspended"), m.created_at DESC',
            $args
        );
        $this->render('admin/merchants/index', [
            'title'  => __('admin.merchants'),
            'rows'   => $pager['rows'],
            'pager'  => $pager,
            'q'      => $q,
            'status' => $status,
        ]);
    }

    public function show(array $params): void
    {
        $merchant = Merchant::find((int) $params['id']);
        if (!$merchant) { $this->notFound(); return; }
        $sub = Merchant::activeSubscription((int) $merchant['id']);
        $paidSubs = (int) Database::value(
            'SELECT COUNT(*) FROM merchant_subscriptions WHERE merchant_id = ? AND payment_status = "paid"',
            [$merchant['id']]
        );
        $tx = Database::all(
            'SELECT * FROM merchant_wallet_transactions WHERE merchant_id = ? ORDER BY created_at DESC, id DESC LIMIT 50',
            [$merchant['id']]
        );
        $redemptions = Database::all(
            'SELECT r.*, v.voucher_code, c.campaign_name FROM redemptions r
             JOIN vouchers v ON v.id = r.voucher_id
             JOIN campaigns c ON c.id = r.campaign_id
             WHERE r.merchant_id = ? ORDER BY r.redeemed_at DESC LIMIT 25',
            [$merchant['id']]
        );
        $this->render('admin/merchants/show', [
            'title'         => $merchant['business_name'],
            'merchant'      => $merchant,
            'sub'           => $sub,
            'paid_subs'     => $paidSubs,
            'transactions'  => $tx,
            'redemptions'   => $redemptions,
            'temp_password' => flash('temp_password'),
        ]);
    }

    public function edit(array $params): void
    {
        $merchant = Merchant::find((int) $params['id']);
        if (!$merchant) { $this->notFound(); return; }
        $this->render('admin/merchants/edit', [
            'title'      => __('admin.edit') . ' · ' . $merchant['business_name'],
            'merchant'   => $merchant,
            'locations'  => Location::active(),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $merchant = Merchant::find($id);
        if (!$merchant) { $this->notFound(); return; }

        $data = [
            'business_name'   => trim((string) $this->input('business_name', '')),
            'owner_name'      => trim((string) $this->input('owner_name', '')),
            'email'           => strtolower(trim((string) $this->input('email', ''))),
            'phone'           => trim((string) $this->input('phone', '')),
            'whatsapp'        => trim((string) $this->input('whatsapp', '')),
            'category'        => (string) $this->input('category', 'others'),
            'location_id'     => (int) $this->input('location_id', 0),
            'address'         => trim((string) $this->input('address', '')),
            'registration_no' => trim((string) $this->input('registration_no', '')),
        ];
        $errors = $this->validate([
            'business_name' => 'required',
            'owner_name'    => 'required',
            'email'         => 'required|email',
            'phone'         => 'required',
        ], $data);
        if (!in_array($data['category'], self::CATEGORIES, true)) {
            $errors['category'][] = __('adm.invalid_choice');
        }
        if (!$errors) {
            $taken = Database::value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$data['email'], $merchant['user_id']]);
            if ((int) $taken > 0) {
                $errors['email'][] = __('adm.email_taken');
            }
        }
        if ($errors) {
            flash('errors', $errors);
            flash_input($data);
            redirect('/admin/merchants/' . $id . '/edit');
        }

        Database::transaction(function () use ($id, $merchant, $data) {
            Database::run(
                'UPDATE merchants SET business_name = ?, owner_name = ?, email = ?, phone = ?, whatsapp = ?,
                   category = ?, location_id = ?, address = ?, registration_no = ? WHERE id = ?',
                [$data['business_name'], $data['owner_name'], $data['email'], $data['phone'], $data['whatsapp'] ?: null,
                 $data['category'], $data['location_id'] ?: null, $data['address'] ?: null, $data['registration_no'] ?: null, $id]
            );
            // The merchant signs in with the users row, so keep it in step.
            Database::run(
                'UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?',
                [$data['owner_name'], $data['email'], $data['phone'], $merchant['user_id']]
            );
        });
        $changed = [];
        foreach ($data as $k => $v) {
            $was = $merchant[$k] ?? '';
            $same = $k === 'location_id' ? (int) $was === (int) $v : (string) $was === (string) $v;
            if (!$same) {
                $changed[] = $k;
            }
        }
        Audit::log('merchant.edit', 'merchant', $id, ['fields' => $changed]);
        flash('success', __('adm.saved'));
        redirect('/admin/merchants/' . $id);
    }

    public function approve(array $params): void
    {
        $id = (int) $params['id'];
        $merchant = Merchant::find($id);
        if (!$merchant) { $this->notFound(); return; }
        Database::run('UPDATE merchants SET status = "active" WHERE id = ?', [$id]);
        Audit::log('merchant.approve', 'merchant', $id, ['from' => $merchant['status']]);
        flash('success', __('adm.approved'));
        redirect('/admin/merchants/' . $id);
    }

    public function suspend(array $params): void
    {
        $id = (int) $params['id'];
        $merchant = Merchant::find($id);
        if (!$merchant) { $this->notFound(); return; }
        Database::run('UPDATE merchants SET status = "suspended" WHERE id = ?', [$id]);
        Audit::log('merchant.suspend', 'merchant', $id, ['from' => $merchant['status']]);
        flash('success', __('adm.suspended'));
        redirect('/admin/merchants/' . $id);
    }

    /** Credit or debit a merchant wallet by hand, with a reason (refunds, corrections). */
    public function adjustWallet(array $params): void
    {
        $id = (int) $params['id'];
        $merchant = Merchant::find($id);
        if (!$merchant) { $this->notFound(); return; }

        $direction = (string) $this->input('direction', 'credit');
        $amount    = round((float) $this->input('amount', 0), 2);
        $reason    = trim((string) $this->input('reason', ''));
        $type      = (string) $this->input('type', 'adjustment');
        if (!in_array($type, ['adjustment', 'refund'], true)) {
            $type = 'adjustment';
        }
        if ($amount <= 0 || $amount > 10000 || $reason === '' || !in_array($direction, ['credit', 'debit'], true)) {
            flash('error', __('adm.wallet_invalid'));
            redirect('/admin/merchants/' . $id);
        }
        if ($direction === 'debit') {
            $type = 'adjustment'; // a refund only ever adds money back
        }
        $delta = $direction === 'debit' ? -$amount : $amount;
        try {
            $res = Merchant::adjustWallet($id, $delta, $type, mb_substr('Admin: ' . $reason, 0, 255), 'admin_adjust', \App\Core\Auth::id());
        } catch (\RuntimeException $e) {
            $msg = str_contains($e->getMessage(), 'Insufficient') ? __('adm.wallet_insufficient') : $e->getMessage();
            flash('error', __('adm.wallet_failed', ['msg' => $msg]));
            redirect('/admin/merchants/' . $id);
        }
        Audit::log('merchant.wallet_' . $direction, 'merchant', $id, [
            'amount' => $amount, 'type' => $type, 'reason' => $reason,
            'before' => $res['before'], 'after' => $res['after'],
        ]);
        flash('success', __('adm.wallet_done', ['balance' => rm($res['after'])]));
        redirect('/admin/merchants/' . $id);
    }

    /** Set a new random password for the merchant's login and show it once. */
    public function resetPassword(array $params): void
    {
        $id = (int) $params['id'];
        $merchant = Merchant::find($id);
        if (!$merchant) { $this->notFound(); return; }
        $temp = self::tempPassword();
        Database::run(
            'UPDATE users SET password = ? WHERE id = ? AND role = "merchant"',
            [password_hash($temp, PASSWORD_DEFAULT), $merchant['user_id']]
        );
        Audit::log('merchant.password_reset', 'merchant', $id);
        flash('temp_password', $temp);
        redirect('/admin/merchants/' . $id);
    }

    public static function tempPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 12; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('errors/404', ['title' => 'Not found']);
    }
}
