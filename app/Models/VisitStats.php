<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;

/**
 * Visitor funnel counters: campaign page views → claim form opens → claims,
 * per campaign, per day, per traffic source.
 *
 * Only counts are stored (table campaign_daily_stats). No phone number,
 * name, IP address or cookie goes into it. Bots and signed-in staff or
 * merchants are not counted, and one visitor opening the same page again on
 * the same day counts once. If the table does not exist yet (database update
 * not run), nothing is recorded and nothing breaks.
 */
class VisitStats
{
    public const SOURCES = ['guide', 'poster', 'share', 'search', 'social', 'pwa', 'direct', 'site', 'other'];
    private const FIELDS = ['views', 'form_views', 'claims'];

    public static function record(int $campaignId, string $field): void
    {
        if ($campaignId <= 0 || !in_array($field, self::FIELDS, true) || self::skip()) {
            return;
        }
        $day = date('Y-m-d');
        $src = self::source($campaignId, $field === 'views');

        if ($field !== 'claims') {
            $key = $campaignId . ':' . $field . ':' . $day;
            if (!empty($_SESSION['vg_seen'][$key])) {
                return;
            }
            $_SESSION['vg_seen'][$key] = 1;
            if (count($_SESSION['vg_seen']) > 200) {
                $_SESSION['vg_seen'] = array_slice($_SESSION['vg_seen'], -100, null, true);
            }
        }
        try {
            Database::run(
                "INSERT INTO campaign_daily_stats (campaign_id, day, source, $field) VALUES (?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE $field = $field + 1",
                [$campaignId, $day, $src]
            );
        } catch (\Throwable) {
            // Table not created yet, or a hiccup: counting must never break the page.
        }
    }

    /** Bots, link-preview fetchers and signed-in staff/merchants are not visitors. */
    private static function skip(): bool
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|curl|wget|python|headless|lighthouse/i', $ua)) {
            return true;
        }
        $u = Auth::user();
        return $u !== null && in_array($u['role'] ?? '', ['admin', 'gov', 'merchant'], true);
    }

    /**
     * Where the visitor came from. Decided on the campaign page and remembered
     * for that campaign in the session, so the claim form and the claim count
     * under the same source.
     */
    private static function source(int $campaignId, bool $isLanding): string
    {
        $remembered = $_SESSION['vg_src'][$campaignId] ?? null;
        if ($remembered && !$isLanding) {
            return (string) $remembered;
        }
        $src = self::detect();
        if ($remembered && $src === 'site') {
            // Moving around inside the site keeps the source they arrived with.
            return (string) $remembered;
        }
        // Remember it, so a poster QR that opens the claim form straight away
        // still counts the claim under "poster".
        $_SESSION['vg_src'][$campaignId] = $src;
        if (count($_SESSION['vg_src']) > 100) {
            $_SESSION['vg_src'] = array_slice($_SESSION['vg_src'], -50, null, true);
        }
        return $src;
    }

    private static function detect(): string
    {
        $tag = strtolower((string) ($_GET['src'] ?? $_GET['utm_source'] ?? ''));
        if ($tag !== '') {
            if (str_starts_with($tag, 'pwa')) return 'pwa';
            if (in_array($tag, ['guide', 'poster', 'share', 'wa', 'fb', 'copy'], true)) {
                return in_array($tag, ['wa', 'fb', 'copy'], true) ? 'share' : $tag;
            }
        }
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref === '') {
            return 'direct';
        }
        $host = strtolower((string) parse_url($ref, PHP_URL_HOST));
        $own  = strtolower((string) parse_url((string) config('config.url', ''), PHP_URL_HOST));
        if ($host === '' ) return 'direct';
        if ($own !== '' && $host === $own) return 'site';
        if (preg_match('/(^|\.)(google|bing|yahoo|duckduckgo|baidu)\./', $host)) return 'search';
        if (preg_match('/(^|\.)(facebook|fb|instagram|tiktok|t|x|twitter|threads|xiaohongshu)\.(com|co|net)$/', $host)) return 'social';
        if (preg_match('/whatsapp|telegram|wechat/', $host)) return 'share';
        return 'other';
    }

    /**
     * Funnel per campaign for a date range, plus totals by source.
     * Redeemed comes from the redemptions table (vouchers used in the range).
     * Returns null when the stats table does not exist yet.
     */
    public static function summary(string $since, string $until): ?array
    {
        try {
            $rows = Database::all(
                'SELECT s.campaign_id, c.campaign_name,
                        SUM(s.views) AS views, SUM(s.form_views) AS form_views, SUM(s.claims) AS claims
                 FROM campaign_daily_stats s JOIN campaigns c ON c.id = s.campaign_id
                 WHERE s.day BETWEEN ? AND ?
                 GROUP BY s.campaign_id, c.campaign_name
                 ORDER BY views DESC',
                [$since, $until]
            );
            $bySource = Database::all(
                'SELECT source, SUM(views) AS views, SUM(form_views) AS form_views, SUM(claims) AS claims
                 FROM campaign_daily_stats WHERE day BETWEEN ? AND ?
                 GROUP BY source ORDER BY views DESC',
                [$since, $until]
            );
        } catch (\Throwable) {
            return null;
        }
        $redeemed = [];
        foreach (Database::all(
            'SELECT campaign_id, COUNT(*) AS n FROM redemptions WHERE redeemed_at BETWEEN ? AND ? GROUP BY campaign_id',
            [$since . ' 00:00:00', $until . ' 23:59:59']
        ) as $r) {
            $redeemed[(int) $r['campaign_id']] = (int) $r['n'];
        }
        foreach ($rows as &$r) {
            $r['redeemed'] = $redeemed[(int) $r['campaign_id']] ?? 0;
        }
        unset($r);
        return ['campaigns' => $rows, 'sources' => $bySource];
    }
}
