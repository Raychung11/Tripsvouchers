<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Pager;

class VoucherController extends Controller
{
    private const VOUCHER_STATUSES = ['claimed', 'redeemed', 'expired', 'void'];

    public function index(array $params): void
    {
        $q        = trim((string) ($_GET['q'] ?? ''));
        $status   = (string) ($_GET['status'] ?? '');
        $campaign = (int) ($_GET['campaign'] ?? 0);
        $where = [];
        $args  = [];
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(v.voucher_code LIKE ? OR v.customer_name LIKE ? OR v.customer_phone LIKE ?)';
            array_push($args, $like, $like, $like);
        }
        if (in_array($status, self::VOUCHER_STATUSES, true)) {
            $where[] = 'v.status = ?';
            $args[] = $status;
        }
        if ($campaign > 0) {
            $where[] = 'v.campaign_id = ?';
            $args[] = $campaign;
        }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $pager = Pager::run(
            'SELECT COUNT(*) FROM vouchers v' . $sqlWhere,
            'SELECT v.*, c.campaign_name, c.banner_image AS campaign_banner, m.business_name
             FROM vouchers v
             JOIN campaigns c ON c.id = v.campaign_id
             LEFT JOIN merchants m ON m.id = v.merchant_id' . $sqlWhere . '
             ORDER BY v.claimed_at DESC, v.id DESC',
            $args
        );
        $this->render('admin/vouchers/index', [
            'title'     => __('admin.vouchers'),
            'rows'      => $pager['rows'],
            'pager'     => $pager,
            'q'         => $q,
            'status'    => $status,
            'campaign'  => $campaign,
            'campaigns' => Database::all('SELECT id, campaign_name FROM campaigns ORDER BY campaign_name'),
        ]);
    }

    /** Cancel a claimed voucher so it can no longer be redeemed. */
    public function void(array $params): void
    {
        $id = (int) $params['id'];
        $reason = trim((string) $this->input('reason', ''));
        $v = Database::fetch('SELECT id, voucher_code, status FROM vouchers WHERE id = ?', [$id]);
        if (!$v) {
            flash('error', __('redemption.invalid'));
            redirect('/admin/vouchers');
        }
        $n = Database::run('UPDATE vouchers SET status = "void" WHERE id = ? AND status = "claimed"', [$id])->rowCount();
        if ($n === 1) {
            Audit::log('voucher.void', 'voucher', $id, array_filter(['code' => $v['voucher_code'], 'reason' => $reason]));
            flash('success', __('adm.voucher_voided', ['code' => $v['voucher_code']]));
        } else {
            flash('error', __('adm.voucher_not_voidable'));
        }
        $back = (string) $this->input('back', '');
        redirect(str_starts_with($back, '/admin/vouchers') ? $back : '/admin/vouchers');
    }

    public function redemptions(array $params): void
    {
        $q        = trim((string) ($_GET['q'] ?? ''));
        $merchant = (int) ($_GET['merchant'] ?? 0);
        [$since, $until] = self::range();
        $where = [];
        $args  = [];
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(v.voucher_code LIKE ? OR v.customer_name LIKE ? OR v.customer_phone LIKE ?)';
            array_push($args, $like, $like, $like);
        }
        if ($merchant > 0) {
            $where[] = 'r.merchant_id = ?';
            $args[] = $merchant;
        }
        if ($since) { $where[] = 'r.redeemed_at >= ?'; $args[] = $since . ' 00:00:00'; }
        if ($until) { $where[] = 'r.redeemed_at <= ?'; $args[] = $until . ' 23:59:59'; }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $from = ' FROM redemptions r
             JOIN vouchers v ON v.id = r.voucher_id
             JOIN campaigns c ON c.id = r.campaign_id
             JOIN merchants m ON m.id = r.merchant_id';

        $pager = Pager::run(
            'SELECT COUNT(*)' . $from . $sqlWhere,
            'SELECT r.*, v.voucher_code, v.customer_name, v.customer_phone, c.campaign_name, m.business_name'
                . $from . $sqlWhere . ' ORDER BY r.redeemed_at DESC, r.id DESC',
            $args
        );
        $fees = (float) Database::value('SELECT COALESCE(SUM(r.redemption_fee),0)' . $from . $sqlWhere, $args);
        $this->render('admin/redemptions/index', [
            'title'     => __('admin.redemptions'),
            'rows'      => $pager['rows'],
            'pager'     => $pager,
            'fees'      => $fees,
            'q'         => $q,
            'merchant'  => $merchant,
            'since'     => $since,
            'until'     => $until,
            'merchants' => Database::all('SELECT id, business_name FROM merchants ORDER BY business_name'),
        ]);
    }

    public function wallet(array $params): void
    {
        $rows = Database::all(
            'SELECT m.id, m.business_name, m.wallet_balance, m.subscription_status, m.status,
              (SELECT COALESCE(SUM(amount),0) FROM wallet_topups WHERE merchant_id = m.id AND payment_status = "paid") AS total_topup,
              (SELECT COALESCE(SUM(redemption_fee),0) FROM redemptions WHERE merchant_id = m.id) AS total_fees,
              (SELECT COALESCE(SUM(annual_fee),0) FROM merchant_subscriptions WHERE merchant_id = m.id AND payment_status = "paid") AS total_subs
             FROM merchants m ORDER BY m.business_name'
        );
        $totals = [
            'wallet'  => (float) Database::value('SELECT COALESCE(SUM(wallet_balance),0) FROM merchants'),
            'topups'  => (float) Database::value('SELECT COALESCE(SUM(amount),0) FROM wallet_topups WHERE payment_status = "paid"'),
            'fees'    => (float) Database::value('SELECT COALESCE(SUM(redemption_fee),0) FROM redemptions'),
            'subs'    => (float) Database::value('SELECT COALESCE(SUM(annual_fee),0) FROM merchant_subscriptions WHERE payment_status = "paid"'),
        ];
        $totals['revenue'] = $totals['fees'] + $totals['subs'];
        $this->render('admin/wallet/index', [
            'title'  => __('admin.wallet'),
            'rows'   => $rows,
            'totals' => $totals,
        ]);
    }

    /** Read ?since=&until= as Y-m-d dates; blank or malformed values are ignored. */
    public static function range(): array
    {
        $out = [];
        foreach (['since', 'until'] as $k) {
            $v = (string) ($_GET[$k] ?? '');
            $out[] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : '';
        }
        return $out;
    }
}
