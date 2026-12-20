<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Lang;

/**
 * Campaign description + terms in BM / EN / CN.
 *
 * Rows live in campaign_translations (added by the 2026-12-20 database
 * update). Until that update has run, every method here quietly falls back
 * to the original text, so the site keeps working either way.
 *
 * A row made by the AI remembers a hash of the original text it came from;
 * when an admin later edits the original, that AI row stops showing until it
 * is translated again. Rows an admin typed always show.
 */
class CampaignText
{
    public const LANGS = ['ms', 'en', 'zh'];

    /** @var array<int, array<string, array>> */
    private static array $cache = [];
    private static ?bool $tableOk = null;

    public static function hash(array $c): string
    {
        return sha1(trim((string) ($c['description'] ?? '')) . "\n--\n" . trim((string) ($c['terms'] ?? '')));
    }

    public static function available(): bool
    {
        if (self::$tableOk === null) {
            try {
                Database::value('SELECT 1 FROM campaign_translations LIMIT 1');
                self::$tableOk = true;
            } catch (\Throwable) {
                self::$tableOk = false;
            }
        }
        return self::$tableOk;
    }

    /** @return array<string, array> lang => row */
    public static function forCampaign(int $id): array
    {
        self::preload([$id]);
        return self::$cache[$id] ?? [];
    }

    /** Load translations for many campaigns in one query. */
    public static function preload(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($i) => !isset(self::$cache[$i]) && $i > 0)));
        if (!$ids || !self::available()) {
            return;
        }
        foreach ($ids as $i) {
            self::$cache[$i] = [];
        }
        $rows = Database::all(
            'SELECT * FROM campaign_translations WHERE campaign_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            $ids
        );
        foreach ($rows as $r) {
            self::$cache[(int) $r['campaign_id']][(string) $r['lang']] = $r;
        }
    }

    /** True when this row should be shown for the campaign as it is now. */
    public static function usable(array $row, array $campaign): bool
    {
        if (($row['source'] ?? '') === 'admin') {
            return true;
        }
        return ($row['source_hash'] ?? '') === self::hash($campaign);
    }

    /** The campaign with description/terms in the visitor's language, when there is one. */
    public static function localize(array $c, ?string $lang = null): array
    {
        $lang = $lang ?? Lang::current();
        $row = self::forCampaign((int) ($c['id'] ?? 0))[$lang] ?? null;
        if ($row && self::usable($row, $c)) {
            if (trim((string) $row['description']) !== '') $c['description'] = $row['description'];
            if (trim((string) $row['terms']) !== '')       $c['terms'] = $row['terms'];
        }
        return $c;
    }

    /** @param array<int, array> $list */
    public static function localizeAll(array $list, ?string $lang = null): array
    {
        self::preload(array_column($list, 'id'));
        return array_map(fn (array $c) => self::localize($c, $lang), $list);
    }

    public static function save(int $campaignId, string $lang, string $description, string $terms, string $source, string $hash): void
    {
        Database::run(
            'INSERT INTO campaign_translations (campaign_id, lang, description, terms, source, source_hash)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE description = VALUES(description), terms = VALUES(terms),
               source = VALUES(source), source_hash = VALUES(source_hash)',
            [$campaignId, $lang, $description, $terms, $source, $hash]
        );
        unset(self::$cache[$campaignId]);
    }

    public static function remove(int $campaignId, string $lang): void
    {
        Database::run('DELETE FROM campaign_translations WHERE campaign_id = ? AND lang = ?', [$campaignId, $lang]);
        unset(self::$cache[$campaignId]);
    }

    /**
     * Ask the AI to translate this campaign into every language that has no
     * usable translation yet. Never overwrites a translation an admin typed.
     * Returns how many languages were filled.
     */
    public static function fillMissing(array $c): int
    {
        if (!self::available()) {
            throw new \RuntimeException(__('ux.tr_need_update'));
        }
        $hash = self::hash($c);
        if (trim((string) ($c['description'] ?? '')) === '' && trim((string) ($c['terms'] ?? '')) === '') {
            return 0;
        }
        $existing = self::forCampaign((int) $c['id']);
        $todo = [];
        foreach (self::LANGS as $l) {
            $row = $existing[$l] ?? null;
            if ($row && ($row['source'] === 'admin' || $row['source_hash'] === $hash)) {
                continue;
            }
            $todo[] = $l;
        }
        if (!$todo) {
            return 0;
        }
        $out = self::callAi((string) ($c['description'] ?? ''), (string) ($c['terms'] ?? ''), $todo);
        $n = 0;
        foreach ($todo as $l) {
            if (!isset($out[$l]) || !is_array($out[$l])) {
                continue;
            }
            $d = trim((string) ($out[$l]['description'] ?? ''));
            $t = trim((string) ($out[$l]['terms'] ?? ''));
            if ($d === '' && $t === '') {
                continue;
            }
            self::save((int) $c['id'], $l, $d, $t, 'ai', $hash);
            $n++;
        }
        return $n;
    }

    /** @return array<string, array{description?:string, terms?:string}> */
    private static function callAi(string $description, string $terms, array $langs): array
    {
        $apiKey = (string) config('config.openai.api_key', '');
        if ($apiKey === '') {
            throw new \RuntimeException(__('ux.tr_no_key'));
        }
        $names = ['ms' => 'Bahasa Melayu (Malaysia)', 'en' => 'English', 'zh' => 'Simplified Chinese'];
        $want = implode(', ', array_map(fn ($l) => $l . ' = ' . $names[$l], $langs));
        $system = 'You translate short tourism voucher texts for a Terengganu, Malaysia voucher site. '
            . 'Keep place names, business names, prices (RM), times and numbers exactly as written. '
            . 'Keep line breaks. If the text is already in the target language, return it unchanged. '
            . 'Reply with JSON only, no other text, shaped like {"ms":{"description":"...","terms":"..."}}, '
            . 'with one key per language asked for. Use an empty string for a part that was empty.';
        $user = 'Languages: ' . $want . "\n\nDESCRIPTION:\n" . $description . "\n\nTERMS:\n" . $terms;

        $base = rtrim((string) config('config.openai.base_url', 'https://api.openai.com/v1'), '/');
        $payload = [
            'model'    => (string) config('config.openai.model', 'gpt-6-luna'),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature'           => 0.2,
            'max_completion_tokens' => 2000,
            'reasoning_effort'      => 'none',
            'response_format'       => ['type' => 'json_object'],
        ];
        [$code, $body] = self::post($base . '/chat/completions', $apiKey, $payload);
        if ($code === 400) {
            // Some models refuse the JSON reply setting; ask once more without it.
            unset($payload['response_format']);
            [$code, $body] = self::post($base . '/chat/completions', $apiKey, $payload);
        }
        if ($code < 200 || $code >= 300 || !$body) {
            logger('Translate failed: OpenAI HTTP ' . $code);
            throw new \RuntimeException(__('ux.tr_failed'));
        }
        $data = json_decode((string) $body, true);
        $text = trim((string) ($data['choices'][0]['message']['content'] ?? ''));
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $text) ?? $text;
        $out = json_decode($text, true);
        if (!is_array($out)) {
            throw new \RuntimeException(__('ux.tr_failed'));
        }
        return $out;
    }

    /** @return array{0:int, 1:string|false} */
    private static function post(string $url, string $apiKey, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 45,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$code, $body];
    }
}
