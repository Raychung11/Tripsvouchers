<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Campaign;
use App\Models\Merchant;
use App\Models\Location;
use App\Models\CampaignText;
use App\Models\VisitStats;

class HomeController extends Controller
{
    /** Merchant pitch landing page (for sales demos / partner outreach). */
    public function forMerchants(array $params): void
    {
        $stats = [
            'merchants'   => (int) Database::value("SELECT COUNT(*) FROM merchants WHERE status = 'active' AND subscription_status = 'active'"),
            'campaigns'   => (int) Database::value("SELECT COUNT(*) FROM campaigns WHERE status = 'active'"),
            'locations'   => (int) Database::value("SELECT COUNT(*) FROM locations WHERE status = 'active'"),
            'claimed'     => (int) Database::value('SELECT COUNT(*) FROM vouchers'),
            'redeemed'    => (int) Database::value('SELECT COUNT(*) FROM redemptions'),
            'visitors'    => (int) Database::value('SELECT COUNT(DISTINCT customer_phone) FROM vouchers'),
            'this_month'  => (int) Database::value("SELECT COUNT(*) FROM redemptions WHERE redeemed_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"),
            'avg_value'   => (float) Database::value("SELECT COALESCE(AVG(voucher_value),0) FROM campaigns WHERE status = 'active'"),
            'total_value' => (float) Database::value(
                'SELECT COALESCE(SUM(c.voucher_value),0) FROM redemptions r JOIN campaigns c ON c.id = r.campaign_id'
            ),
        ];

        $featured = Database::all(
            "SELECT m.business_name, m.category, l.area_name, l.state,
                COALESCE((SELECT COUNT(*) FROM redemptions r WHERE r.merchant_id = m.id), 0) AS redemptions
             FROM merchants m
             LEFT JOIN locations l ON l.id = m.location_id
             WHERE m.status = 'active' AND m.subscription_status = 'active'
             ORDER BY redemptions DESC, m.business_name ASC LIMIT 6"
        );

        $this->render('public/for_merchants', [
            'title'    => __('for_merchants.meta_title'),
            'stats'    => $stats,
            'featured' => $featured,
            'pricing'  => [
                'subscription' => (float) config('config.pricing.subscription_fee', 250),
                'redemption'   => (float) config('config.pricing.redemption_fee', 2.00),
                'wallet_min'   => (float) config('config.pricing.wallet_min', 100),
            ],
        ]);
    }

    /** Lightweight health probe for uptime monitors / load balancers. */
    public function health(array $params): void
    {
        $db = false;
        try {
            $db = (int) Database::value('SELECT 1') === 1;
        } catch (\Throwable) {
            $db = false;
        }
        $this->json([
            'ok'   => $db,
            'db'   => $db,
            'time' => date('c'),
        ], $db ? 200 : 503);
    }

    public function index(array $params): void
    {
        Merchant::expireLapsedSubscriptions();
        // Home only shows vouchers a visitor can use today; ones with no shop
        // yet stay on /campaigns marked "Coming soon".
        $campaigns = array_values(array_filter(
            Campaign::active(),
            fn (array $c) => (int) ($c['shop_count'] ?? 0) > 0
        ));
        $campaigns = CampaignText::localizeAll($campaigns);
        $this->render('public/home', [
            'title'     => __('app.tagline'),
            'campaigns' => $campaigns,
            'json_ld'   => [
                '@context'        => 'https://schema.org',
                '@type'           => 'WebSite',
                'name'            => 'Voucher Goodie',
                'url'             => url('/'),
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => url('/campaigns') . '?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ]);
    }

    public function campaigns(array $params): void
    {
        Merchant::expireLapsedSubscriptions();
        $this->render('public/campaigns', [
            'title'       => __('campaign.list_title'),
            'description' => __('ux.campaigns_desc'),
            'campaigns' => CampaignText::localizeAll(Campaign::active()),
            'locations' => Location::active(),
        ]);
    }

    public function campaign(array $params): void
    {
        $id = (int) $params['id'];
        $campaign = Campaign::find($id);
        if (!$campaign) {
            // try slug
            $campaign = Campaign::findBySlug((string) $params['id']);
        }
        if (!$campaign) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Not found']);
            return;
        }
        Merchant::expireLapsedSubscriptions();
        VisitStats::record((int) $campaign['id'], 'views');
        $campaign = CampaignText::localize($campaign);
        $this->render('public/campaign', [
            'title'       => $campaign['campaign_name'],
            'description' => rm($campaign['voucher_value']) . ' · ' . ($campaign['description'] ?? ''),
            'og_image'    => $campaign['banner_image'] ?: null,
            'json_ld'     => self::offerLd($campaign),
            'campaign'    => $campaign,
            'merchants'   => Campaign::publicMerchants((int) $campaign['id']),
            'claimable'   => Campaign::claimable($campaign),
            'coming_soon' => Campaign::comingSoon($campaign),
        ]);
    }

    public function merchants(array $params): void
    {
        $this->render('public/merchants', [
            'title'       => __('nav.merchants'),
            'description' => __('ux.merchants_desc'),
            'merchants' => Merchant::publicListing(),
        ]);
    }

    /** Public shop page: /merchants/12 or /merchants/12-shop-name */
    public function merchant(array $params): void
    {
        $id = (int) (preg_match('/^(\d+)/', (string) ($params['id'] ?? ''), $mm) ? $mm[1] : 0);
        $merchant = $id > 0 ? Merchant::publicFind($id) : null;
        if (!$merchant) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'Not found']);
            return;
        }
        $this->render('public/merchant_show', [
            'title'       => $merchant['business_name'],
            'description' => __('merchant.category_options.' . $merchant['category']) . ' · ' . ($merchant['address'] ?? ''),
            'og_image'    => $merchant['logo'] ?: null,
            'json_ld'     => self::shopLd($merchant),
            'merchant'  => $merchant,
            'campaigns' => Merchant::publicCampaigns($id),
        ]);
    }

    /** /sitemap.xml — public pages, running campaigns and shop pages. */
    public function sitemap(array $params): void
    {
        Merchant::expireLapsedSubscriptions();
        $urls = [];
        foreach (['/', '/campaigns', '/merchants', '/chat', '/about', '/for-merchants', '/contact', '/privacy', '/terms'] as $p) {
            $urls[] = ['loc' => url($p), 'lastmod' => null];
        }
        foreach (Campaign::active() as $c) {
            $urls[] = ['loc' => url('/campaigns/' . $c['id']), 'lastmod' => $c['updated_at'] ?? null];
        }
        foreach (Merchant::publicListing() as $m) {
            $urls[] = ['loc' => Merchant::pageUrl($m), 'lastmod' => $m['updated_at'] ?? null];
        }
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($urls as $u) {
            echo "  <url>\n    <loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
            if (!empty($u['lastmod']) && ($t = strtotime((string) $u['lastmod']))) {
                echo '    <lastmod>' . date('Y-m-d', $t) . "</lastmod>\n";
            }
            foreach (['ms', 'en', 'zh'] as $l) {
                echo '    <xhtml:link rel="alternate" hreflang="' . $l . '" href="'
                    . htmlspecialchars($u['loc'] . '?lang=' . $l, ENT_XML1) . "\"/>\n";
            }
            echo "  </url>\n";
        }
        echo "</urlset>\n";
    }

    /** /robots.txt — keep personal and signed-in pages out of search. */
    public function robots(array $params): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        foreach (['/admin', '/merchant/', '/claim/', '/voucher/', '/redeem', '/my', '/billplz/', '/lang/', '/chat/message'] as $p) {
            echo 'Disallow: ' . $p . "\n";
        }
        echo "\nSitemap: " . url('/sitemap.xml') . "\n";
    }

    private static function offerLd(array $c): array
    {
        $ld = [
            '@context'      => 'https://schema.org',
            '@type'         => 'Offer',
            'name'          => $c['campaign_name'],
            'description'   => (string) ($c['description'] ?? ''),
            'url'           => url('/campaigns/' . $c['id']),
            'price'         => '0',
            'priceCurrency' => 'MYR',
            'category'      => __('campaign.types.' . $c['voucher_type']),
            'areaServed'    => trim(($c['location_name'] ?? '') . ', ' . ($c['location_state'] ?? 'Terengganu'), ', '),
            'seller'        => ['@type' => 'Organization', 'name' => 'Voucher Goodie'],
        ];
        if (!empty($c['start_date'])) $ld['validFrom'] = $c['start_date'];
        if (!empty($c['end_date']))   $ld['validThrough'] = $c['end_date'];
        if (!empty($c['banner_image'])) $ld['image'] = asset_or_upload($c['banner_image']);
        return $ld;
    }

    private static function shopLd(array $m): array
    {
        $ld = [
            '@context' => 'https://schema.org',
            '@type'    => 'LocalBusiness',
            'name'     => $m['business_name'],
            'url'      => Merchant::pageUrl($m),
        ];
        if (!empty($m['address'])) {
            $ld['address'] = [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $m['address'],
                'addressRegion'   => $m['location_state'] ?: 'Terengganu',
                'addressCountry'  => 'MY',
            ];
        }
        if ($maps = Merchant::mapsUrl($m)) $ld['hasMap'] = $maps;
        if (!empty($m['logo'])) $ld['image'] = asset_or_upload($m['logo']);
        return $ld;
    }

    public function about(array $params): void
    {
        $this->render('public/about', ['title' => __('nav.about')]);
    }

    public function privacy(array $params): void
    {
        $this->render('public/legal/privacy', [
            'title'   => __('legal.privacy_title'),
            'company' => config('config.company', []),
        ]);
    }

    public function terms(array $params): void
    {
        $this->render('public/legal/terms', [
            'title'   => __('legal.terms_title'),
            'company' => config('config.company', []),
            'pricing' => config('config.pricing', []),
        ]);
    }

    public function contact(array $params): void
    {
        $this->render('public/legal/contact', [
            'title'   => __('legal.contact_title'),
            'company' => config('config.company', []),
        ]);
    }

    public function offline(array $params): void
    {
        $this->render('public/offline', ['title' => 'Offline']);
    }

    public function switchLang(array $params): void
    {
        $code = (string) ($params['code'] ?? 'en');
        $available = (array) config('config.lang.available', ['en']);
        if (in_array($code, $available, true)) {
            $_SESSION['lang'] = $code;
        }
        $back = $_GET['back'] ?? '/';
        // Avoid open redirect: only same-origin paths.
        if (!preg_match('#^/[^\s]*$#', (string) $back)) {
            $back = '/';
        }
        redirect($back);
    }
}
