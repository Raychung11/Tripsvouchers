<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Pager;

/** Admin: every subscription and wallet top-up payment, with its Billplz status. */
class PaymentController extends Controller
{
    public function index(array $params): void
    {
        $kind   = ($_GET['kind'] ?? '') === 'topup' ? 'topup' : (($_GET['kind'] ?? '') === 'subscription' ? 'subscription' : '');
        $status = (string) ($_GET['status'] ?? '');
        if (!in_array($status, ['pending', 'paid', 'failed', 'expired'], true)) {
            $status = '';
        }

        // One list for both kinds of payment, newest first.
        $union = '(SELECT "subscription" AS kind, s.id, s.merchant_id, s.annual_fee AS amount, s.payment_status,
                          s.billplz_bill_id, s.created_at, s.start_date, s.expiry_date, NULL AS paid_at
                     FROM merchant_subscriptions s
                   UNION ALL
                   SELECT "topup" AS kind, t.id, t.merchant_id, t.amount, t.payment_status,
                          t.billplz_bill_id, t.created_at, NULL, NULL, t.paid_at
                     FROM wallet_topups t) p';
        $where = [];
        $args  = [];
        if ($kind !== '')   { $where[] = 'p.kind = ?';           $args[] = $kind; }
        if ($status !== '') { $where[] = 'p.payment_status = ?'; $args[] = $status; }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $pager = Pager::run(
            'SELECT COUNT(*) FROM ' . $union . $sqlWhere,
            'SELECT p.*, m.business_name FROM ' . $union . ' JOIN merchants m ON m.id = p.merchant_id'
                . $sqlWhere . ' ORDER BY p.created_at DESC, p.id DESC',
            $args
        );

        $expiring = Database::all(
            'SELECT m.id, m.business_name, MAX(s.expiry_date) AS expiry_date
             FROM merchant_subscriptions s JOIN merchants m ON m.id = s.merchant_id
             WHERE s.payment_status = "paid"
             GROUP BY m.id, m.business_name
             HAVING MAX(s.expiry_date) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
             ORDER BY expiry_date ASC'
        );
        $pendingCount = (int) Database::value(
            'SELECT (SELECT COUNT(*) FROM merchant_subscriptions WHERE payment_status = "pending")
                  + (SELECT COUNT(*) FROM wallet_topups WHERE payment_status = "pending")'
        );

        $this->render('admin/payments/index', [
            'title'    => __('adm.payments'),
            'rows'     => $pager['rows'],
            'pager'    => $pager,
            'kind'     => $kind,
            'status'   => $status,
            'expiring' => $expiring,
            'pending_count' => $pendingCount,
            'billplz_ready' => (string) config('config.billplz.api_key', '') !== '',
        ]);
    }
}
