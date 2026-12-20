<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;

class AnalyticsController extends Controller
{
    public function index(array $params): void
    {
        [$since, $until] = VoucherController::range();
        $until = $until ?: date('Y-m-d');
        $since = $since ?: date('Y-m-d', strtotime('-29 days', strtotime($until)));
        if ($since > $until) {
            [$since, $until] = [$until, $since];
        }
        $from = $since . ' 00:00:00';
        $to   = $until . ' 23:59:59';

        $daily = Database::all(
            'SELECT DATE(claimed_at) AS d,
              COUNT(*) AS claimed,
              SUM(CASE WHEN status="redeemed" THEN 1 ELSE 0 END) AS redeemed
             FROM vouchers
             WHERE claimed_at BETWEEN ? AND ?
             GROUP BY DATE(claimed_at) ORDER BY d ASC',
            [$from, $to]
        );
        $byLocation = Database::all(
            'SELECT l.area_name, l.state, COUNT(v.id) AS claimed
             FROM vouchers v
             JOIN campaigns c ON c.id = v.campaign_id
             LEFT JOIN locations l ON l.id = c.location_id
             WHERE v.claimed_at BETWEEN ? AND ?
             GROUP BY l.id, l.area_name, l.state ORDER BY claimed DESC LIMIT 10',
            [$from, $to]
        );
        $byCategory = Database::all(
            'SELECT m.category, COUNT(r.id) AS redemptions
             FROM redemptions r JOIN merchants m ON m.id = r.merchant_id
             WHERE r.redeemed_at BETWEEN ? AND ?
             GROUP BY m.category ORDER BY redemptions DESC',
            [$from, $to]
        );
        $this->render('admin/analytics/index', [
            'title'       => __('admin.analytics'),
            'daily'       => $daily,
            'by_location' => $byLocation,
            'by_category' => $byCategory,
            'since'       => $since,
            'until'       => $until,
            'funnel'      => \App\Models\VisitStats::summary($since, $until),
        ]);
    }

    public function export(array $params): void
    {
        $type = (string) $params['type'];
        [$since, $until] = VoucherController::range();
        $from = $since !== '' ? $since . ' 00:00:00' : '1970-01-01 00:00:00';
        $to   = $until !== '' ? $until . ' 23:59:59' : '2999-12-31 23:59:59';
        $rows = match ($type) {
            'redemptions' => Database::all(
                'SELECT r.id, r.redeemed_at, v.voucher_code, v.customer_name, v.customer_phone,
                  c.campaign_name, m.business_name, r.redemption_fee
                 FROM redemptions r
                 JOIN vouchers v ON v.id = r.voucher_id
                 JOIN campaigns c ON c.id = r.campaign_id
                 JOIN merchants m ON m.id = r.merchant_id
                 WHERE r.redeemed_at BETWEEN ? AND ?
                 ORDER BY r.redeemed_at DESC',
                [$from, $to]
            ),
            'vouchers' => Database::all(
                'SELECT v.id, v.voucher_code, v.customer_name, v.customer_phone, v.status,
                  v.claimed_at, v.redeemed_at, c.campaign_name
                 FROM vouchers v JOIN campaigns c ON c.id = v.campaign_id
                 WHERE v.claimed_at BETWEEN ? AND ?
                 ORDER BY v.claimed_at DESC',
                [$from, $to]
            ),
            'merchants' => Database::all(
                'SELECT id, business_name, owner_name, email, phone, category,
                  wallet_balance, subscription_status, status, created_at FROM merchants ORDER BY id'
            ),
            default => null,
        };
        if (!is_array($rows)) {
            http_response_code(400);
            echo 'Unsupported export type.';
            return;
        }
        \App\Core\Audit::log('export.' . $type, 'export', null, array_filter(['since' => $since, 'until' => $until, 'rows' => count($rows)]));
        $filename = $type . '-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $row) {
                // Stop visitor-typed text like "=HYPERLINK(...)" running as a
                // formula when the CSV is opened in Excel or Google Sheets.
                $safe = array_map(static function ($v) {
                    $v = (string) $v;
                    return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false && !is_numeric($v)) ? "'" . $v : $v;
                }, array_values($row));
                fputcsv($out, $safe);
            }
        }
        fclose($out);
        exit;
    }
}
