<?php
declare(strict_types=1);

namespace App\Controllers\Merchant;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\Merchant;
use App\Models\Redemption;

class RedemptionController extends Controller
{
    public function index(array $params): void
    {
        $merchant = Merchant::findByUserId((int) Auth::id());
        $rows = Redemption::listForMerchant((int) $merchant['id']);
        $this->render('merchant/redemptions', [
            'title'    => __('merchant.redemptions'),
            'merchant' => $merchant,
            'rows'     => $rows,
        ]);
    }

    /**
     * CSV of this shop's redemptions. Customer phone numbers are left out:
     * the file is proof of visits, not a contact list.
     */
    public function export(array $params): void
    {
        $merchant = Merchant::findByUserId((int) Auth::id());
        $rows = Database::all(
            'SELECT r.redeemed_at, v.voucher_code, c.campaign_name, c.voucher_value, v.customer_name,
                    r.redemption_fee, r.wallet_balance_after
             FROM redemptions r
             JOIN vouchers  v ON v.id = r.voucher_id
             JOIN campaigns c ON c.id = r.campaign_id
             WHERE r.merchant_id = ?
             ORDER BY r.redeemed_at DESC',
            [(int) $merchant['id']]
        );
        $name = 'redemptions-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // so Excel reads BM/CN text correctly
        fputcsv($out, ['redeemed_at', 'voucher_code', 'campaign', 'voucher_value_rm', 'customer_first_name', 'fee_rm', 'wallet_after_rm']);
        foreach ($rows as $r) {
            $first = trim((string) strtok(trim((string) $r['customer_name']), ' '));
            $cells = [$r['redeemed_at'], $r['voucher_code'], $r['campaign_name'], $r['voucher_value'], $first, $r['redemption_fee'], $r['wallet_balance_after']];
            // Stop spreadsheet formulas sneaking in through text fields.
            $cells = array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $cells);
            fputcsv($out, $cells);
        }
        fclose($out);
        exit;
    }
}
