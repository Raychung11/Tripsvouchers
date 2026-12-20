<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Lang;

/**
 * Answers "how do I get to …?" questions for the AI Tour Guide, without the
 * AI: where the place is, how far it is from Kuala Terengganu, a tip on
 * getting there, and a Google Maps directions link. Uses config/places.php.
 */
class TravelHelp
{
    /** English, Malay and Chinese ways of asking how to get somewhere. */
    private const PATTERNS = [
        '/\b(how (do|can|should|to|would) (i |we |you )?(get|go|reach|travel)|how (do|can) (i|we) (get|go) (to|there)|directions?|route to|way to|getting to|travel to|drive to|transport to|bus to|ferry to|boat to)\b/u',
        '/\b((macam ?mana|bagaimana|camne|cmne|cara) (nak |hendak |mahu |untuk |boleh )?(pergi|ke|sampai|pi|gi)|jalan ke|arah ke|nak (pergi|pi|gi)|pergi ke|naik apa)\b/u',
        '/(怎么去|怎样去|如何去|怎么走|怎么到|如何到|怎样到|路线|交通|坐什么)/u',
    ];

    /** Words before the destination, to pull out an unknown place name. */
    private const LEAD_IN = '/(?:\b(?:go|get|reach|travel|drive|directions|route|way)(?:\s+(?:to|there))?|\bke|\bpergi|\bsampai|去|到)\s*(.+)$/u';

    public static function isTravelQuestion(string $message): bool
    {
        $lower = mb_strtolower($message);
        foreach (self::PATTERNS as $re) {
            if (preg_match($re, $lower)) {
                return true;
            }
        }
        return false;
    }

    public static function origin(): ?array
    {
        $key = (string) config('places.origin', 'kuala-terengganu');
        $place = NearbyVoucher::places()[$key] ?? null;
        return $place ? $place + ['key' => $key] : null;
    }

    public static function inTerengganu(array $place): bool
    {
        return empty($place['state']);
    }

    /** The place's name with its state, for a maps search. */
    public static function mapsQuery(array $place): string
    {
        return ($place['name']['en'] ?? '') . ', ' . ($place['state'] ?? 'Terengganu') . ', Malaysia';
    }

    public static function mapsUrl(string $destination): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destination);
    }

    /** Destination words after "go to / ke / 去", for a place we don't know. */
    public static function guessDestination(string $message): string
    {
        $text = trim(preg_replace('/[?？!！。.,，]+$/u', '', trim($message)) ?? '');
        if (!preg_match(self::LEAD_IN, mb_strtolower($text), $m)) {
            return '';
        }
        $dest = trim(preg_replace('/^(to|ke|the)\s+/u', '', trim($m[1])) ?? '');
        $dest = trim(preg_replace('/\s+(from here|dari sini|dari kuala terengganu)$/u', '', $dest) ?? '');
        $vague = ['there', 'here', 'sana', 'situ', 'sini', 'tempat tu', 'that place', '那里', '那边', '这里'];
        if ($dest === '' || mb_strlen($dest) > 60 || in_array($dest, $vague, true)) {
            return '';
        }
        // Give the visitor's own capitals back where we can.
        $pos = mb_stripos($text, $dest);
        return $pos === false ? $dest : mb_substr($text, $pos, mb_strlen($dest));
    }

    private static function stateName(string $state, string $lang): string
    {
        $zh = ['Kelantan' => '吉兰丹', 'Pahang' => '彭亨', 'Kuala Lumpur' => '吉隆坡', 'Terengganu' => '登嘉楼'];
        return $lang === 'zh' ? ($zh[$state] ?? $state) : $state;
    }

    /** 8-point compass direction from one point to another, as a lang key. */
    private static function compass(float $lat1, float $lng1, float $lat2, float $lng2): string
    {
        $y = sin(deg2rad($lng2 - $lng1)) * cos(deg2rad($lat2));
        $x = cos(deg2rad($lat1)) * sin(deg2rad($lat2))
           - sin(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($lng2 - $lng1));
        $bearing = fmod(rad2deg(atan2($y, $x)) + 360, 360);
        $dirs = ['n', 'ne', 'e', 'se', 's', 'sw', 'w', 'nw'];
        return 'chat.dir_' . $dirs[(int) round($bearing / 45) % 8];
    }

    /**
     * The travel answer: text lines plus a directions link.
     *
     * @return array{text: string, facts: array, map_url: string}
     */
    public static function answer(?array $place, string $message): array
    {
        $lang = Lang::current();
        if (!$place) {
            $dest = self::guessDestination($message);
            if ($dest === '') {
                return ['text' => __('chat.travel_ask_place'), 'facts' => [], 'map_url' => ''];
            }
            return [
                'text'    => __('chat.travel_unknown', ['place' => $dest]),
                'facts'   => ['destination' => $dest, 'known' => false],
                'map_url' => self::mapsUrl($dest),
            ];
        }

        $name = NearbyVoucher::placeName($place, $lang);
        $lines = [];
        $inCity = false;
        $facts = ['destination' => $place['name']['en'] ?? $name, 'state' => $place['state'] ?? 'Terengganu'];
        $origin = self::origin();
        if ($origin && ($place['key'] ?? '') !== $origin['key']) {
            $km = NearbyVoucher::distanceKm((float) $origin['lat'], (float) $origin['lng'], (float) $place['lat'], (float) $place['lng']);
            $facts['km_from_kuala_terengganu_straight_line'] = (int) round($km);
            if ($km < 4) {
                $lines[] = __('chat.travel_in_city', ['place' => $name]);
                $inCity = true;
            } else {
                $dir = __(self::compass((float) $origin['lat'], (float) $origin['lng'], (float) $place['lat'], (float) $place['lng']));
                $key = !self::inTerengganu($place) ? 'chat.travel_where_state'
                    : (($place['kind'] ?? '') === 'island' ? 'chat.travel_where_island' : 'chat.travel_where');
                $lines[] = __($key, [
                    'place' => $name,
                    'state' => self::stateName((string) ($place['state'] ?? ''), $lang),
                    'km'    => (string) (int) (round($km / 5) * 5 ?: round($km)),
                    'dir'   => $dir,
                ]);
            }
        }
        $how = (string) ($place['how'][$lang] ?? $place['how']['en'] ?? '');
        $lines[] = $how !== '' ? $how : __($inCity ? 'chat.travel_how_city' : 'chat.travel_how_default');
        $facts['how'] = (string) ($place['how']['en'] ?? 'By car, taxi or e-hailing; express buses run between towns.');
        $lines[] = __('chat.travel_maps');

        return ['text' => implode("\n", $lines), 'facts' => $facts, 'map_url' => self::mapsUrl(self::mapsQuery($place))];
    }
}
