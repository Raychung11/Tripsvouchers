<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Lang;

/**
 * Finds vouchers near a place a visitor asks the AI Tour Guide about.
 *
 * Everything shown comes from the database: a voucher (campaign) is offered
 * only while it is active, within its dates, under its claim limit, and has
 * at least one merchant in it that is approved with a running subscription,
 * so the visitor can actually redeem it. Where a voucher is, comes from the
 * addresses of those merchants, matched against config/places.php.
 */
class NearbyVoucher
{
    private const KIND_RANK = ['spot' => 3, 'island' => 2, 'town' => 1];

    /** @return array<string, array> */
    public static function places(): array
    {
        return (array) config('places.places', []);
    }

    public static function maxKm(): float
    {
        return (float) config('places.max_km', 40);
    }

    /**
     * The most specific place named in a piece of text, or null.
     * Returns the place array with its 'key' added.
     */
    public static function findPlace(string $text): ?array
    {
        $hay = mb_strtolower($text);
        if (trim($hay) === '') {
            return null;
        }
        $best = null;
        $bestScore = [-1, -1];
        foreach (self::places() as $key => $place) {
            foreach ((array) ($place['aliases'] ?? []) as $alias) {
                $alias = mb_strtolower((string) $alias);
                if ($alias === '' || !self::contains($hay, $alias)) {
                    continue;
                }
                $score = [self::KIND_RANK[$place['kind'] ?? 'town'] ?? 0, mb_strlen($alias)];
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $place + ['key' => $key];
                }
            }
        }
        return $best;
    }

    /** Whole-word match for Latin aliases; anywhere for Chinese ones. */
    private static function contains(string $hay, string $alias): bool
    {
        if (preg_match('/\p{Han}/u', $alias)) {
            return mb_strpos($hay, $alias) !== false;
        }
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($alias, '/') . '(?![\p{L}\p{N}])/u';
        return (bool) preg_match($pattern, $hay);
    }

    public static function placeName(array $place, ?string $lang = null): string
    {
        $lang = $lang ?? Lang::current();
        $names = (array) ($place['name'] ?? []);
        return (string) ($names[$lang] ?? $names['en'] ?? ($place['key'] ?? ''));
    }

    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a)));
    }

    /**
     * Vouchers a visitor can claim and redeem today, each with the approved
     * merchants that take it and their map points (where an address matched).
     *
     * @return array<int, array>
     */
    public static function eligible(): array
    {
        Merchant::expireLapsedSubscriptions();
        $out = [];
        foreach (Campaign::active() as $c) {
            if (!Campaign::claimable($c)) {
                continue;
            }
            $merchants = Database::all(
                "SELECT m.id, m.business_name, m.address, l.area_name, l.city
                 FROM campaign_merchants cm
                 JOIN merchants m ON m.id = cm.merchant_id
                 LEFT JOIN locations l ON l.id = m.location_id
                 WHERE cm.campaign_id = ? AND cm.status = 'active'
                   AND m.status = 'active' AND m.subscription_status = 'active'
                 ORDER BY m.business_name",
                [(int) $c['id']]
            );
            if (!$merchants) {
                continue; // nowhere to redeem it
            }
            foreach ($merchants as &$m) {
                // The address is the most reliable clue; the merchant's area is a fallback.
                $m['place'] = self::findPlace((string) $m['address'])
                    ?? self::findPlace(trim(($m['area_name'] ?? '') . ' ' . ($m['city'] ?? '')));
            }
            unset($m);
            $c['merchants'] = $merchants;
            $c['area_place'] = self::findPlace(trim(($c['location_name'] ?? '') . ' ' . ($c['city'] ?? '')));
            $out[] = $c;
        }
        return $out;
    }

    /**
     * Vouchers near a place, nearest first.
     *
     * @return array{within: array<int, array>, closest: array<int, array>}
     *   within  = vouchers inside max_km (at most $limit)
     *   closest = when none are inside max_km, the nearest $fallback anyway
     */
    public static function near(array $place, int $limit = 3, int $fallback = 2): array
    {
        $lat = (float) $place['lat'];
        $lng = (float) $place['lng'];
        $ranked = [];
        foreach (self::eligible() as $c) {
            $best = null;
            $bestMerchant = null;
            foreach ($c['merchants'] as $m) {
                if (!$m['place']) {
                    continue;
                }
                $d = self::distanceKm($lat, $lng, (float) $m['place']['lat'], (float) $m['place']['lng']);
                if ($best === null || $d < $best) {
                    $best = $d;
                    $bestMerchant = $m;
                }
            }
            if ($best === null && $c['area_place']) {
                $best = self::distanceKm($lat, $lng, (float) $c['area_place']['lat'], (float) $c['area_place']['lng']);
                $bestMerchant = $c['merchants'][0];
                $bestMerchant['place'] = $c['area_place'];
            }
            if ($best === null) {
                continue; // can't tell where it is
            }
            $ranked[] = ['campaign' => $c, 'km' => $best, 'merchant' => $bestMerchant];
        }
        usort($ranked, static fn ($a, $b) => $a['km'] <=> $b['km']);

        $max = self::maxKm();
        $within = array_values(array_filter($ranked, static fn ($r) => $r['km'] <= $max));
        $farMax = (float) config('places.closest_max_km', 80);
        $closest = $within ? [] : array_values(array_filter($ranked, static fn ($r) => $r['km'] <= $farMax));
        return [
            'within'  => array_map([self::class, 'card'], array_slice($within, 0, $limit)),
            'closest' => array_map([self::class, 'card'], array_slice($closest, 0, $fallback)),
        ];
    }

    private static function merchantLabel(string $name, int $total): string
    {
        return $total > 1 ? $name . ' ' . __('chat.and_more', ['n' => (string) ($total - 1)]) : $name;
    }

    /** A voucher card for the chat, from a campaign row (with optional distance). */
    public static function card(array $row): array
    {
        $c = $row['campaign'] ?? $row;
        $m = $row['merchant'] ?? ($c['merchants'][0] ?? null);
        $card = [
            'id'          => (int) $c['id'],
            'name'        => (string) $c['campaign_name'],
            'location'    => (string) ($c['location_name'] ?? ''),
            'value'       => 'RM ' . number_format((float) $c['voucher_value'], 2),
            'description' => (string) ($c['description'] ?? ''),
            'claim_url'   => url('/claim/' . $c['id']) . '?src=guide',
            'merchant'    => $m ? self::merchantLabel((string) $m['business_name'], count($c['merchants'] ?? [])) : '',
            'where'       => ($m && !empty($m['place'])) ? self::placeName($m['place']) : '',
            'valid_until' => (string) ($c['end_date'] ?? ''),
        ];
        if (isset($row['km'])) {
            $km = (float) $row['km'];
            $card['km'] = round($km, 1);
            $card['distance'] = $km < 1
                ? __('chat.under_1km')
                : __($km > self::maxKm() ? 'chat.about_km_line' : 'chat.about_km', ['km' => (string) (int) round($km)]);
        }
        return $card;
    }
}
