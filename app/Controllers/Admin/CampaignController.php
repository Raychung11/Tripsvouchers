<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Upload;
use App\Models\Campaign;
use App\Models\CampaignText;
use App\Models\Location;
use App\Models\Merchant;

class CampaignController extends Controller
{
    private const TYPES    = ['cash', 'discount', 'free_gift', 'b1f1', 'experience', 'tourism', 'festival'];
    private const STATUSES = ['draft', 'active', 'paused', 'ended'];

    public function index(array $params): void
    {
        $this->render('admin/campaigns/index', [
            'title' => __('admin.campaigns'),
            'rows'  => Campaign::all(),
        ]);
    }

    public function create(array $params): void
    {
        $this->render('admin/campaigns/form', [
            'title'     => __('admin.create') . ' · ' . __('admin.campaigns'),
            'campaign'  => null,
            'locations' => Location::active(),
        ]);
    }

    public function store(array $params): void
    {
        $data = $this->collect();
        $errors = $this->check($data);
        if ($errors) {
            flash('errors', $errors);
            flash_input($data);
            redirect('/admin/campaigns/create');
        }
        try {
            $uploaded = Upload::imageOrNull($_FILES['banner_file'] ?? null, 'campaigns');
            if ($uploaded) {
                $data['banner_image'] = $uploaded;
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            flash_input($data);
            redirect('/admin/campaigns/create');
        }
        $slug = Campaign::slugify($data['campaign_name']);
        $id = Database::insert(
            'INSERT INTO campaigns (location_id, campaign_name, slug, description, voucher_type, voucher_value,
                start_date, end_date, banner_image, claim_limit, terms, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$data['location_id'] ?: null, $data['campaign_name'], $slug, $data['description'] ?: null,
             $data['voucher_type'], $data['voucher_value'], $data['start_date'] ?: null, $data['end_date'] ?: null,
             $data['banner_image'] ?: null, (int) $data['claim_limit'], $data['terms'] ?: null, $data['status']]
        );
        Audit::log('campaign.create', 'campaign', (int) $id, ['name' => $data['campaign_name'], 'status' => $data['status']]);
        flash('success', __('adm.saved'));
        redirect('/admin/campaigns/' . $id);
    }

    public function show(array $params): void
    {
        $campaign = Campaign::find((int) $params['id']);
        if (!$campaign) { http_response_code(404); $this->render('errors/404', ['title' => 'Not found']); return; }
        $merchants = Campaign::merchants((int) $campaign['id']);
        $available = Database::all(
            'SELECT m.id, m.business_name FROM merchants m
             WHERE m.status = "active" AND m.id NOT IN (
                SELECT merchant_id FROM campaign_merchants WHERE campaign_id = ? AND status = "active"
             ) ORDER BY m.business_name',
            [$campaign['id']]
        );
        $stats = [
            'claimed'  => (int) Database::value('SELECT COUNT(*) FROM vouchers WHERE campaign_id = ?', [$campaign['id']]),
            'redeemed' => (int) Database::value('SELECT COUNT(*) FROM redemptions WHERE campaign_id = ?', [$campaign['id']]),
        ];
        $this->render('admin/campaigns/show', [
            'title'     => $campaign['campaign_name'],
            'campaign'  => $campaign,
            'merchants' => $merchants,
            'available' => $available,
            'stats'     => $stats,
        ]);
    }

    public function edit(array $params): void
    {
        $campaign = Campaign::find((int) $params['id']);
        if (!$campaign) { http_response_code(404); $this->render('errors/404', ['title' => 'Not found']); return; }
        $this->render('admin/campaigns/form', [
            'title'        => __('admin.edit') . ' · ' . $campaign['campaign_name'],
            'campaign'     => $campaign,
            'locations'    => Location::active(),
            'tr_available' => CampaignText::available(),
            'translations' => CampaignText::forCampaign((int) $campaign['id']),
        ]);
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $existing = Campaign::find($id);
        if (!$existing) { http_response_code(404); $this->render('errors/404', ['title' => 'Not found']); return; }
        $data = $this->collect();
        $errors = $this->check($data);
        if ($errors) {
            flash('errors', $errors);
            flash_input($data);
            redirect('/admin/campaigns/' . $id . '/edit');
        }
        try {
            $uploaded = Upload::imageOrNull($_FILES['banner_file'] ?? null, 'campaigns');
            if ($uploaded) {
                if (!empty($existing['banner_image'])) {
                    Upload::delete($existing['banner_image']);
                }
                $data['banner_image'] = $uploaded;
            } elseif ($this->input('banner_remove') === '1') {
                if (!empty($existing['banner_image'])) {
                    Upload::delete($existing['banner_image']);
                }
                $data['banner_image'] = '';
            } elseif ($data['banner_image'] === '' && !empty($existing['banner_image'])) {
                // Empty URL field but no remove flag — keep existing
                $data['banner_image'] = (string) $existing['banner_image'];
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('/admin/campaigns/' . $id . '/edit');
        }
        Database::run(
            'UPDATE campaigns SET location_id=?, campaign_name=?, description=?, voucher_type=?, voucher_value=?,
              start_date=?, end_date=?, banner_image=?, claim_limit=?, terms=?, status=? WHERE id = ?',
            [$data['location_id'] ?: null, $data['campaign_name'], $data['description'] ?: null,
             $data['voucher_type'], $data['voucher_value'], $data['start_date'] ?: null, $data['end_date'] ?: null,
             $data['banner_image'] ?: null, (int) $data['claim_limit'], $data['terms'] ?: null, $data['status'], $id]
        );
        $changed = [];
        foreach (['campaign_name', 'voucher_type', 'voucher_value', 'start_date', 'end_date', 'claim_limit', 'status', 'location_id'] as $k) {
            if ((string) ($existing[$k] ?? '') !== (string) $data[$k] && !(is_numeric($existing[$k] ?? null) && (float) $existing[$k] == (float) $data[$k])) {
                $changed[$k] = $data[$k];
            }
        }
        $trChanged = $this->saveTranslations($id, $data);
        if ($trChanged) {
            $changed['translations'] = $trChanged;
        }
        Audit::log('campaign.edit', 'campaign', $id, ['changed' => $changed]);
        flash('success', __('adm.saved'));
        redirect('/admin/campaigns/' . $id);
    }

    /**
     * Save the BM / EN / CN fields from the edit form. Text an admin changed
     * is kept as theirs (the AI never overwrites it); clearing both boxes for a
     * language removes it, so the original text shows again.
     *
     * @return string[] languages that changed
     */
    private function saveTranslations(int $id, array $data): array
    {
        $posted = $_POST['tr'] ?? null;
        if (!is_array($posted) || !CampaignText::available()) {
            return [];
        }
        $norm = fn ($v) => trim(str_replace("\r\n", "\n", (string) $v));
        $hash = CampaignText::hash($data);
        $existing = CampaignText::forCampaign($id);
        $changed = [];
        foreach (CampaignText::LANGS as $l) {
            if (!isset($posted[$l]) || !is_array($posted[$l])) {
                continue;
            }
            $d = $norm($posted[$l]['description'] ?? '');
            $t = $norm($posted[$l]['terms'] ?? '');
            $row = $existing[$l] ?? null;
            if ($d === '' && $t === '') {
                if ($row) {
                    CampaignText::remove($id, $l);
                    $changed[] = $l;
                }
                continue;
            }
            if ($row && $norm($row['description']) === $d && $norm($row['terms']) === $t) {
                continue;
            }
            CampaignText::save($id, $l, mb_substr($d, 0, 5000), mb_substr($t, 0, 5000), 'admin', $hash);
            $changed[] = $l;
        }
        return $changed;
    }

    /** Fill the missing languages of one campaign with the AI. */
    public function translate(array $params): void
    {
        $id = (int) $params['id'];
        $campaign = Campaign::find($id);
        if (!$campaign) { http_response_code(404); $this->render('errors/404', ['title' => 'Not found']); return; }
        try {
            $n = CampaignText::fillMissing($campaign);
            Audit::log('campaign.translate', 'campaign', $id, ['languages' => $n]);
            flash('success', $n > 0 ? __('ux.tr_done', ['n' => $n]) : __('ux.tr_nothing'));
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/campaigns/' . $id . '/edit');
    }

    /** Fill the missing languages of every campaign that has not ended. */
    public function translateAll(array $params): void
    {
        @set_time_limit(300);
        $done = 0;
        $error = '';
        foreach (Campaign::all() as $c) {
            if (($c['status'] ?? '') === 'ended') {
                continue;
            }
            $full = Campaign::find((int) $c['id']) ?? $c;
            try {
                if (CampaignText::fillMissing($full) > 0) {
                    $done++;
                }
            } catch (\RuntimeException $e) {
                $error = $e->getMessage();
                break;
            }
        }
        Audit::log('campaign.translate_all', 'campaign', null, ['campaigns' => $done, 'failed' => $error !== '']);
        if ($error !== '') {
            flash('error', $error);
        }
        flash('success', __('ux.tr_all_done', ['n' => $done]));
        redirect('/admin/campaigns');
    }

    public function attachMerchant(array $params): void
    {
        $campaignId = (int) $params['id'];
        $merchantId = (int) $this->input('merchant_id', 0);
        if ($merchantId > 0 && Campaign::find($campaignId) && Merchant::find($merchantId)) {
            Database::run(
                'INSERT INTO campaign_merchants (campaign_id, merchant_id, status)
                 VALUES (?, ?, "active")
                 ON DUPLICATE KEY UPDATE status = "active"',
                [$campaignId, $merchantId]
            );
            Audit::log('campaign.add_merchant', 'campaign', $campaignId, ['merchant_id' => $merchantId]);
            flash('success', __('adm.saved'));
        }
        redirect('/admin/campaigns/' . $campaignId);
    }

    /** Take a merchant out of a campaign. Vouchers already redeemed there stay on record. */
    public function removeMerchant(array $params): void
    {
        $campaignId = (int) $params['id'];
        $merchantId = (int) $params['mid'];
        $n = Database::run(
            'UPDATE campaign_merchants SET status = "removed" WHERE campaign_id = ? AND merchant_id = ? AND status <> "removed"',
            [$campaignId, $merchantId]
        )->rowCount();
        if ($n > 0) {
            Audit::log('campaign.remove_merchant', 'campaign', $campaignId, ['merchant_id' => $merchantId]);
            flash('success', __('adm.merchant_removed'));
        }
        redirect('/admin/campaigns/' . $campaignId);
    }

    private function check(array $data): array
    {
        $errors = $this->validate(['campaign_name' => 'required', 'voucher_value' => 'required|numeric|gte:0'], $data);
        if (!in_array($data['voucher_type'], self::TYPES, true) || !in_array($data['status'], self::STATUSES, true)) {
            $errors['voucher_type'][] = __('adm.invalid_choice');
        }
        foreach (['start_date', 'end_date'] as $k) {
            if ($data[$k] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data[$k])) {
                $errors[$k][] = __('adm.bad_date');
            }
        }
        if ($data['start_date'] !== '' && $data['end_date'] !== '' && $data['end_date'] < $data['start_date']) {
            $errors['end_date'][] = __('adm.end_before_start');
        }
        if ((int) $data['claim_limit'] < 0) {
            $errors['claim_limit'][] = __('adm.invalid_choice');
        }
        return $errors;
    }

    private function collect(): array
    {
        return [
            'location_id'   => (int) $this->input('location_id', 0),
            'campaign_name' => trim((string) $this->input('campaign_name', '')),
            'description'   => trim((string) $this->input('description', '')),
            'voucher_type'  => (string) $this->input('voucher_type', 'cash'),
            'voucher_value' => (float) $this->input('voucher_value', 0),
            'start_date'    => trim((string) $this->input('start_date', '')),
            'end_date'      => trim((string) $this->input('end_date', '')),
            'banner_image'  => trim((string) $this->input('banner_image', '')),
            'claim_limit'   => (int) $this->input('claim_limit', 0),
            'terms'         => trim((string) $this->input('terms', '')),
            'status'        => (string) $this->input('status', 'draft'),
        ];
    }
}
