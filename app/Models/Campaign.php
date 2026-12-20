<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Campaign
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT c.*, l.area_name AS location_name, l.slug AS location_slug, l.state AS location_state
             FROM campaigns c LEFT JOIN locations l ON l.id = c.location_id
             WHERE c.id = ?',
            [$id]
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT c.*, l.area_name AS location_name, l.slug AS location_slug, l.state AS location_state
             FROM campaigns c LEFT JOIN locations l ON l.id = c.location_id
             WHERE c.slug = ?',
            [$slug]
        );
    }

    public static function active(): array
    {
        return Database::all(
            "SELECT c.*, l.area_name AS location_name, l.slug AS location_slug, l.state AS location_state,
                (SELECT COUNT(*) FROM campaign_merchants cm
                 JOIN merchants m ON m.id = cm.merchant_id
                 WHERE cm.campaign_id = c.id AND cm.status = 'active'
                   AND m.status = 'active' AND m.subscription_status = 'active') AS shop_count,
                (SELECT COUNT(*) FROM vouchers v WHERE v.campaign_id = c.id) AS claimed_count
             FROM campaigns c LEFT JOIN locations l ON l.id = c.location_id
             WHERE c.status = 'active'
               AND (c.start_date IS NULL OR c.start_date <= CURDATE())
               AND (c.end_date IS NULL OR c.end_date >= CURDATE())
             ORDER BY c.created_at DESC"
        );
    }

    public static function all(): array
    {
        return Database::all(
            'SELECT c.*, l.area_name AS location_name FROM campaigns c
             LEFT JOIN locations l ON l.id = c.location_id ORDER BY c.created_at DESC'
        );
    }

    public static function merchants(int $campaignId): array
    {
        return Database::all(
            'SELECT m.*, cm.status AS link_status, l.area_name AS location_name
             FROM campaign_merchants cm
             JOIN merchants m ON m.id = cm.merchant_id
             LEFT JOIN locations l ON l.id = m.location_id
             WHERE cm.campaign_id = ? AND cm.status = "active"
             ORDER BY m.business_name',
            [$campaignId]
        );
    }

    /**
     * Shops that can actually accept this campaign's vouchers right now:
     * linked to the campaign, approved, and with a paid-up subscription.
     */
    public static function shopCount(int $campaignId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM campaign_merchants cm
             JOIN merchants m ON m.id = cm.merchant_id
             WHERE cm.campaign_id = ? AND cm.status = 'active'
               AND m.status = 'active' AND m.subscription_status = 'active'",
            [$campaignId]
        );
    }

    /** Running, in date, but no shop accepts it yet. Shown as "Coming soon". */
    public static function comingSoon(array $campaign): bool
    {
        if ($campaign['status'] !== 'active') {
            return false;
        }
        $today = date('Y-m-d');
        if ($campaign['start_date'] && $campaign['start_date'] > $today) return false;
        if ($campaign['end_date']   && $campaign['end_date']   < $today) return false;
        $shops = array_key_exists('shop_count', $campaign)
            ? (int) $campaign['shop_count']
            : self::shopCount((int) $campaign['id']);
        return $shops === 0;
    }

    /** Shops shown to visitors on a campaign page (only ones that can redeem). */
    public static function publicMerchants(int $campaignId): array
    {
        return Database::all(
            "SELECT m.id, m.business_name, m.category, m.address, m.map_link, m.whatsapp,
                    m.operating_hours, l.area_name AS location_name
             FROM campaign_merchants cm
             JOIN merchants m ON m.id = cm.merchant_id
             LEFT JOIN locations l ON l.id = m.location_id
             WHERE cm.campaign_id = ? AND cm.status = 'active'
               AND m.status = 'active' AND m.subscription_status = 'active'
             ORDER BY m.business_name",
            [$campaignId]
        );
    }

    /** True when the campaign ends within the next $days days (today counts). */
    public static function endingSoon(array $campaign, int $days = 7): bool
    {
        if (empty($campaign['end_date'])) {
            return false;
        }
        $end = strtotime((string) $campaign['end_date'] . ' 23:59:59');
        $now = time();
        return $end >= $now && $end <= $now + $days * 86400;
    }

    /** Vouchers still available, or null when the campaign has no claim limit. */
    public static function remaining(array $campaign): ?int
    {
        $limit = (int) ($campaign['claim_limit'] ?? 0);
        if ($limit <= 0) {
            return null;
        }
        $claimed = array_key_exists('claimed_count', $campaign)
            ? (int) $campaign['claimed_count']
            : Voucher::countForCampaign((int) $campaign['id']);
        return max(0, $limit - $claimed);
    }

    public static function claimable(array $campaign): bool
    {
        if ($campaign['status'] !== 'active') {
            return false;
        }
        // A voucher no shop can scan is a dead end for the visitor.
        if (self::comingSoon($campaign)) {
            return false;
        }
        $today = date('Y-m-d');
        if ($campaign['start_date'] && $campaign['start_date'] > $today) return false;
        if ($campaign['end_date']   && $campaign['end_date']   < $today) return false;
        if ((int) $campaign['claim_limit'] > 0) {
            $count = Voucher::countForCampaign((int) $campaign['id']);
            if ($count >= (int) $campaign['claim_limit']) {
                return false;
            }
        }
        return true;
    }

    public static function isMerchantInCampaign(int $campaignId, int $merchantId): bool
    {
        $row = Database::fetch(
            'SELECT id FROM campaign_merchants WHERE campaign_id = ? AND merchant_id = ? AND status = "active"',
            [$campaignId, $merchantId]
        );
        return $row !== null;
    }

    public static function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value);
        $value = trim((string) $value, '-');
        return $value !== '' ? $value : 'campaign-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
}
