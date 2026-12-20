<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\RateLimit;
use App\Models\Location;
use App\Models\NearbyVoucher;
use App\Models\TravelHelp;

class ChatController extends Controller
{
    public function index(array $params): void
    {
        $this->render('public/chat', [
            'title'     => __('chat.title'),
            'locations' => Location::active(),
            'campaigns' => NearbyVoucher::eligible(),
        ]);
    }

    public function send(array $params): void
    {
        $message = trim((string) $this->input('message', ''));
        if ($message === '') {
            $this->json(['reply' => __('chat.welcome')]);
        }

        // Keep OpenAI costs in check: 20 messages per 10 minutes per IP.
        if (RateLimit::hit('chat', RateLimit::ip(), 600) > 20) {
            $this->json(['reply' => __('auth.too_many')], 429);
        }
        $message = mb_substr($message, 0, 1000);

        $reply = $this->generateReply($message);
        $this->json($reply);
    }

    private function generateReply(string $message): array
    {
        $apiKey = (string) config('config.openai.api_key', '');

        // Work out the place and whether this is a "how do I get there"
        // question before anything else, so travel questions get a travel
        // answer first. Vouchers only ever come from the database.
        $place = NearbyVoucher::findPlace($message);
        $travel = TravelHelp::isTravelQuestion($message) ? TravelHelp::answer($place, $message) : null;
        $outside = ($place && !TravelHelp::inTerengganu($place)) ? NearbyVoucher::placeName($place) : null;
        $nearby = null;

        if ($outside !== null) {
            $cards = []; // our vouchers are all in Terengganu
        } elseif ($place) {
            $near = NearbyVoucher::near($place);
            // For directions, only vouchers really near the destination.
            $cards = $travel ? $near['within'] : ($near['within'] ?: $near['closest']);
            if ($cards) {
                $nearby = [
                    'place'  => NearbyVoucher::placeName($place),
                    'found'  => (bool) $near['within'],
                    'max_km' => (int) NearbyVoucher::maxKm(),
                ];
            } elseif (!$travel) {
                $nearby = ['place' => NearbyVoucher::placeName($place), 'found' => false, 'max_km' => (int) NearbyVoucher::maxKm()];
            }
        } else {
            $cards = $travel ? [] : array_map([NearbyVoucher::class, 'card'], NearbyVoucher::eligible());
        }

        if ($apiKey === '') {
            return $this->fallbackReply($message, $cards, $nearby, $travel, $outside);
        }

        try {
            $reply = $this->callOpenAI($apiKey, $message, $cards, $nearby, $travel, $outside);
            if (trim($reply) === '') {
                return $this->fallbackReply($message, $cards, $nearby, $travel, $outside);
            }
            $show = ($nearby || $travel || $outside !== null) ? $cards : $this->keywordHits($message, $cards);
            return $this->withDirections($this->withNearby(['reply' => $reply, 'campaigns' => $show], $nearby), $travel);
        } catch (\Throwable $e) {
            logger('OpenAI failed: ' . $e->getMessage());
            return $this->fallbackReply($message, $cards, $nearby, $travel, $outside);
        }
    }

    private function withDirections(array $out, ?array $travel): array
    {
        if ($travel && $travel['map_url'] !== '') {
            $out['directions'] = ['url' => $travel['map_url'], 'label' => __('chat.open_maps')];
        }
        return $out;
    }

    private function withNearby(array $out, ?array $nearby): array
    {
        if ($nearby && !empty($out['campaigns'])) {
            $out['nearby'] = [
                'title' => $nearby['found']
                    ? __('chat.nearby_title', ['place' => $nearby['place']])
                    : __('chat.closest_title', ['place' => $nearby['place']]),
            ];
        }
        return $out;
    }

    /** Vouchers whose name, area or description share a word with the question. */
    private function keywordHits(string $message, array $cards, bool $orFirstTwo = true): array
    {
        $lower = mb_strtolower($message);
        $hits = [];
        foreach ($cards as $c) {
            $hay = mb_strtolower($c['name'] . ' ' . $c['location'] . ' ' . $c['merchant'] . ' ' . $c['description']);
            foreach (preg_split('/\s+/u', $lower) as $w) {
                if (mb_strlen($w) >= 3 && mb_strpos($hay, $w) !== false) {
                    $hits[] = $c;
                    break;
                }
            }
        }
        return ($hits || !$orFirstTwo) ? $hits : array_slice($cards, 0, 2);
    }

    private function fallbackReply(string $message, array $cards, ?array $nearby = null, ?array $travel = null, ?string $outside = null): array
    {
        if ($travel) {
            $text = $travel['text'];
            if ($cards && $nearby) {
                $text .= "\n\n" . __('chat.nearby_intro', ['place' => $nearby['place']]);
            }
            return $this->withDirections($this->withNearby(['reply' => $text, 'campaigns' => $cards], $nearby), $travel);
        }

        if ($outside !== null) {
            return ['reply' => __('chat.outside_terengganu', ['place' => $outside]), 'campaigns' => []];
        }

        if ($nearby) {
            if ($nearby['found']) {
                $text = __('chat.nearby_intro', ['place' => $nearby['place']]);
            } elseif ($cards) {
                $text = __('chat.none_nearby', ['place' => $nearby['place'], 'km' => $nearby['max_km']]);
            } else {
                return ['reply' => __('chat.none_near_place', ['place' => $nearby['place']]), 'campaigns' => []];
            }
            return $this->withNearby(['reply' => $text, 'campaigns' => $cards], $nearby);
        }

        if (!$cards) {
            return ['reply' => __('chat.no_vouchers'), 'campaigns' => []];
        }
        $hits = $this->keywordHits($message, $cards, false);
        $intro = 'chat.suggest_intro';
        if (!$hits) {
            // Nothing in the question matched; say so rather than pretend.
            $hits = array_slice($cards, 0, 2);
            $intro = 'chat.no_place_intro';
        }
        $lines = [__($intro)];
        foreach ($hits as $c) {
            $lines[] = sprintf("• %s (%s) — %s", $c['name'], $c['where'] ?: $c['location'], $c['value']);
        }
        return [
            'reply'     => implode("\n", $lines),
            'campaigns' => $hits,
        ];
    }

    private function callOpenAI(string $apiKey, string $userMessage, array $cards, ?array $nearby = null, ?array $travel = null, ?string $outside = null): string
    {
        $model = (string) config('config.openai.model', 'gpt-6-luna');
        $system = "You are SLV's AI Tour Guide for Terengganu tourism. Help visitors get around and recommend attractions, food and experiences across Kuala Terengganu, Pulau Redang, Perhentian, Marang, Rantau Abang, Tasik Kenyir, Pulau Duyong, and the Terengganu craft trail. "
                . "When relevant, mention vouchers from the list you are given and tell the user they can claim them with the buttons below your reply. "
                . "Be friendly, concise, and reply in the user's language. Write plain text only: no Markdown, no asterisks, no headings.";
        // Keep the list small and factual: the AI may only talk about these.
        $list = array_map(static fn ($c) => array_filter([
            'name'        => $c['name'],
            'value'       => $c['value'],
            'merchant'    => $c['merchant'],
            'where'       => $c['where'] ?: $c['location'],
            'distance'    => $c['distance'] ?? null,
            'valid_until' => $c['valid_until'],
            'description' => mb_substr($c['description'], 0, 200),
        ], static fn ($v) => $v !== null && $v !== ''), $cards);
        $rules = 'Only mention vouchers from this list, using their exact names and values. '
               . 'Never invent vouchers, discounts, prices, merchants or claim links. '
               . 'The voucher cards with claim buttons are shown under your reply, so do not write links.';
        $travelNote = '';
        if ($travel) {
            $travelNote = 'The visitor is asking how to get somewhere. Answer that FIRST, before any vouchers: '
                . 'say where the place is, roughly how far it is from Kuala Terengganu, and the practical ways to get there '
                . '(car, bus, boat, flight as fits). A Google Maps button labelled "' . __('chat.open_maps') . '" is shown under your reply. '
                . 'Mention it instead of writing links: use that exact label if you are replying in the same language as the label, '
                . 'otherwise call it "the Google Maps button below" in the language of your reply. Do not invent another name for it. '
                . 'Facts you can rely on: ' . json_encode($travel['facts'], JSON_UNESCAPED_UNICODE) . '. '
                . 'Distances are straight-line; say the road trip is longer. Do not invent bus times, fares or ferry schedules. ';
        }
        if ($outside !== null) {
            $vouchersNote = $travelNote . $outside . ' is outside Terengganu and we have no vouchers there; do not suggest any vouchers.';
        } elseif ($travel && !$list) {
            $vouchersNote = $travelNote . 'There are no vouchers near that place; do not suggest any.';
        } elseif ($travel) {
            $vouchersNote = $travelNote . 'After the travel answer, briefly suggest these vouchers near the destination, nearest first: '
                . json_encode($list, JSON_UNESCAPED_UNICODE) . '. ' . $rules;
        } elseif ($nearby && $nearby['found']) {
            $vouchersNote = 'The visitor asked about ' . $nearby['place'] . '. Vouchers near there, nearest first: '
                . json_encode($list, JSON_UNESCAPED_UNICODE) . '. Answer their question, then suggest these nearby vouchers. ' . $rules;
        } elseif ($nearby && $list) {
            $vouchersNote = 'The visitor asked about ' . $nearby['place'] . '. There are no vouchers within '
                . $nearby['max_km'] . ' km of it. Say so briefly. The closest vouchers are: '
                . json_encode($list, JSON_UNESCAPED_UNICODE) . '. ' . $rules;
        } elseif ($nearby) {
            $vouchersNote = 'The visitor asked about ' . $nearby['place'] . '. There are no vouchers near there right now; say so briefly and do not suggest any.';
        } else {
            $vouchersNote = 'Vouchers available now: ' . json_encode($list, JSON_UNESCAPED_UNICODE) . '. ' . $rules;
        }
        $payload = [
            'model'    => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'system', 'content' => $vouchersNote],
                ['role' => 'user',   'content' => $userMessage],
            ],
            'temperature' => 0.7,
            'max_completion_tokens' => 400,
            'reasoning_effort'      => 'none',
        ];
        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT    => 20,
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 300 || !$body) {
            throw new \RuntimeException("OpenAI HTTP $code");
        }
        $data = json_decode((string) $body, true);
        $text = (string) ($data['choices'][0]['message']['content'] ?? '');
        // The chat shows plain text, so drop Markdown bold/italics and headings.
        $text = preg_replace('/(\*\*|__)(.+?)\1/su', '$2', $text) ?? $text;
        $text = preg_replace('/^#{1,6}\s+/mu', '', $text) ?? $text;
        return trim($text);
    }
}
