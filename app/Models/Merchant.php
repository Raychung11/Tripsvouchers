<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Merchant
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM merchants WHERE id = ?', [$id]);
    }

    public static function findByUserId(int $userId): ?array
    {
        self::expireLapsedSubscriptions();
        return Database::fetch('SELECT * FROM merchants WHERE user_id = ?', [$userId]);
    }

    /**
     * Turn off subscriptions whose paid year has ended. Merchants with no
     * paid subscription rows at all (e.g. activated by hand) are left alone.
     * Runs at most once per request.
     */
    public static function expireLapsedSubscriptions(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        Database::run(
            "UPDATE merchant_subscriptions SET status = 'expired'
             WHERE status = 'active' AND expiry_date IS NOT NULL AND expiry_date < CURDATE()"
        );
        Database::run(
            "UPDATE merchants m SET m.subscription_status = 'expired'
             WHERE m.subscription_status = 'active'
               AND EXISTS (SELECT 1 FROM merchant_subscriptions s
                           WHERE s.merchant_id = m.id AND s.payment_status = 'paid')
               AND NOT EXISTS (SELECT 1 FROM merchant_subscriptions s
                               WHERE s.merchant_id = m.id AND s.payment_status = 'paid'
                                 AND (s.expiry_date IS NULL OR s.expiry_date >= CURDATE()))"
        );
    }

    public static function all(?string $status = null): array
    {
        if ($status) {
            return Database::all('SELECT * FROM merchants WHERE status = ? ORDER BY created_at DESC', [$status]);
        }
        return Database::all('SELECT * FROM merchants ORDER BY created_at DESC');
    }

    public static function publicListing(): array
    {
        self::expireLapsedSubscriptions();
        return Database::all(
            "SELECT m.*, l.area_name AS location_name, l.state AS location_state
             FROM merchants m
             LEFT JOIN locations l ON l.id = m.location_id
             WHERE m.status = 'active' AND m.subscription_status = 'active'
             ORDER BY l.area_name, m.business_name"
        );
    }

    /** One approved, paid-up shop for its public page, or null. */
    public static function publicFind(int $id): ?array
    {
        self::expireLapsedSubscriptions();
        return Database::fetch(
            "SELECT m.id, m.business_name, m.category, m.address, m.map_link, m.whatsapp,
                    m.operating_hours, m.logo, m.shop_photos,
                    l.area_name AS location_name, l.state AS location_state
             FROM merchants m
             LEFT JOIN locations l ON l.id = m.location_id
             WHERE m.id = ? AND m.status = 'active' AND m.subscription_status = 'active'",
            [$id]
        );
    }

    /** Vouchers this shop accepts that are running today. */
    public static function publicCampaigns(int $merchantId): array
    {
        return Database::all(
            "SELECT c.*, l.area_name AS location_name, l.slug AS location_slug
             FROM campaign_merchants cm
             JOIN campaigns c ON c.id = cm.campaign_id
             LEFT JOIN locations l ON l.id = c.location_id
             WHERE cm.merchant_id = ? AND cm.status = 'active' AND c.status = 'active'
               AND (c.start_date IS NULL OR c.start_date <= CURDATE())
               AND (c.end_date IS NULL OR c.end_date >= CURDATE())
             ORDER BY c.end_date IS NULL, c.end_date, c.campaign_name",
            [$merchantId]
        );
    }

    /** Public page address, e.g. /merchants/4-nasi-dagang-mak-timah */
    public static function pageUrl(array $m): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) ($m['business_name'] ?? ''))), '-');
        return url('/merchants/' . (int) $m['id'] . ($slug !== '' ? '-' . $slug : ''));
    }

    /**
     * Google Maps link: the shop's own map link when it is a real Google Maps
     * address, otherwise a Maps search for the shop name and address.
     */
    public static function mapsUrl(array $m): ?string
    {
        $link = trim((string) ($m['map_link'] ?? ''));
        if ($link !== '' && preg_match('#^https://([a-z0-9-]+\.)*(google\.[a-z.]+|goo\.gl|maps\.app\.goo\.gl)/#i', $link)) {
            return $link;
        }
        $q = trim(($m['business_name'] ?? '') . ', ' . ($m['address'] ?? ''), ', ');
        if (trim((string) ($m['address'] ?? '')) === '') {
            return null;
        }
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q);
    }

    public static function wazeUrl(array $m): ?string
    {
        $addr = trim((string) ($m['address'] ?? ''));
        if ($addr === '') {
            return null;
        }
        return 'https://waze.com/ul?q=' . rawurlencode($addr) . '&navigate=yes';
    }

    /** wa.me link from the shop's WhatsApp number (Malaysian 0-prefix becomes 60). */
    public static function whatsappUrl(array $m): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($m['whatsapp'] ?? '')) ?? '';
        if (strlen($digits) < 9) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '6' . $digits;
        }
        return 'https://wa.me/' . $digits;
    }

    /** Shop photos are stored as a JSON list or comma/newline list of paths. */
    public static function photos(array $m): array
    {
        $raw = trim((string) ($m['shop_photos'] ?? ''));
        if ($raw === '') {
            return [];
        }
        $list = json_decode($raw, true);
        if (!is_array($list)) {
            $list = preg_split('/[\r\n,]+/', $raw) ?: [];
        }
        $out = [];
        foreach ($list as $p) {
            $p = trim((string) $p);
            if ($p !== '' && !preg_match('#^(javascript|data):#i', $p)) {
                $out[] = $p;
            }
        }
        return array_slice($out, 0, 6);
    }

    public static function walletStatus(float $balance): string
    {
        if ($balance < 100) return 'disabled';
        if ($balance < 120) return 'critical';
        if ($balance < 150) return 'warning';
        return 'healthy';
    }

    public static function canRedeem(array $merchant): array
    {
        if (($merchant['status'] ?? '') !== 'active') {
            return [false, __('redemption.merchant_not_active')];
        }
        if (($merchant['subscription_status'] ?? '') !== 'active') {
            return [false, __('redemption.sub_expired')];
        }
        $min = (float) config('config.pricing.wallet_min', 100);
        if ((float) $merchant['wallet_balance'] < $min) {
            return [false, __('redemption.wallet_low', ['min' => $min])];
        }
        return [true, ''];
    }

    public static function adjustWallet(int $merchantId, float $delta, string $type, string $description, ?string $refType = null, ?int $refId = null): array
    {
        return Database::transaction(function () use ($merchantId, $delta, $type, $description, $refType, $refId) {
            $row = Database::fetch('SELECT id, wallet_balance FROM merchants WHERE id = ? FOR UPDATE', [$merchantId]);
            if (!$row) {
                throw new \RuntimeException('Merchant not found');
            }
            $before = (float) $row['wallet_balance'];
            $after  = round($before + $delta, 2);
            if ($after < 0) {
                throw new \RuntimeException('Insufficient wallet balance');
            }
            Database::run('UPDATE merchants SET wallet_balance = ? WHERE id = ?', [$after, $merchantId]);
            Database::insert(
                'INSERT INTO merchant_wallet_transactions
                  (merchant_id, type, amount, balance_before, balance_after, description, reference_type, reference_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$merchantId, $type, $delta, $before, $after, $description, $refType, $refId]
            );
            return ['before' => $before, 'after' => $after];
        });
    }

    public static function activeSubscription(int $merchantId): ?array
    {
        return Database::fetch(
            'SELECT * FROM merchant_subscriptions
             WHERE merchant_id = ? AND status = "active"
             ORDER BY expiry_date DESC LIMIT 1',
            [$merchantId]
        );
    }
}
