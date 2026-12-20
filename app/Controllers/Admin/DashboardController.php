<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Meta;
use App\Models\MetaMetric;

class DashboardController extends Controller
{
    public function index(array $params): void
    {
        $totals = [
            'merchants'    => (int) Database::value('SELECT COUNT(*) FROM merchants WHERE status != "suspended"'),
            'campaigns'    => (int) Database::value('SELECT COUNT(*) FROM campaigns'),
            'claimed'      => (int) Database::value('SELECT COUNT(*) FROM vouchers'),
            'redeemed'     => (int) Database::value('SELECT COUNT(*) FROM redemptions'),
            'visitors'     => self::visitorCount(),
            'fees'         => (float) Database::value('SELECT COALESCE(SUM(redemption_fee),0) FROM redemptions'),
            'subs'         => (float) Database::value('SELECT COALESCE(SUM(annual_fee),0) FROM merchant_subscriptions WHERE payment_status = "paid"'),
            'wallet_total' => (float) Database::value('SELECT COALESCE(SUM(wallet_balance),0) FROM merchants'),
            'pending'      => (int) Database::value('SELECT COUNT(*) FROM merchants WHERE status = "pending"'),
            'pending_paid' => (int) Database::value(
                'SELECT COUNT(*) FROM merchants m WHERE m.status = "pending"
                   AND EXISTS (SELECT 1 FROM merchant_subscriptions s WHERE s.merchant_id = m.id AND s.payment_status = "paid")'
            ),
        ];
        $totals['revenue'] = $totals['fees'] + $totals['subs'];

        $daily = Database::all(
            'SELECT DATE(redeemed_at) AS d, COUNT(*) AS c
             FROM redemptions
             WHERE redeemed_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
             GROUP BY DATE(redeemed_at) ORDER BY d ASC'
        );

        $topMerchants = Database::all(
            'SELECT m.business_name, COUNT(r.id) AS redemptions, COALESCE(SUM(r.redemption_fee),0) AS fees
             FROM redemptions r JOIN merchants m ON m.id = r.merchant_id
             GROUP BY m.id ORDER BY redemptions DESC LIMIT 5'
        );

        $topCampaigns = Database::all(
            'SELECT c.campaign_name, COUNT(v.id) AS claimed,
              SUM(CASE WHEN v.status="redeemed" THEN 1 ELSE 0 END) AS redeemed
             FROM vouchers v JOIN campaigns c ON c.id = v.campaign_id
             GROUP BY c.id ORDER BY claimed DESC LIMIT 5'
        );

        // Last-30d Meta WhatsApp metrics (zero if not yet synced)
        $metaSince = date('Y-m-d', strtotime('-29 days'));
        $metaUntil = date('Y-m-d');
        // Only real Meta figures go on the dashboard; demo data stays on the Meta page.
        $meta = Meta::enabled() ? MetaMetric::totals($metaSince, $metaUntil) : null;

        $this->render('admin/dashboard', [
            'title'         => __('admin.dashboard'),
            'totals'        => $totals,
            'daily'         => $daily,
            'top_merchants' => $topMerchants,
            'top_campaigns' => $topCampaigns,
            'meta'          => $meta,
        ]);
    }

    /** Count people, not phone spellings: 012-345 6789 and +6012 3456789 are one visitor. */
    private static function visitorCount(): int
    {
        try {
            return (int) Database::value(
                "SELECT COUNT(DISTINCT RIGHT(REGEXP_REPLACE(customer_phone, '[^0-9]', ''), 9)) FROM vouchers"
            );
        } catch (\Throwable $e) {
            // Older MySQL without REGEXP_REPLACE: fall back to the raw count.
            return (int) Database::value('SELECT COUNT(DISTINCT customer_phone) FROM vouchers');
        }
    }
}
