<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Repositories\Admin\SettingsRepository;
use App\Services\MediaStorage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    private const FIELDS = ['website_title', 'result_per_page', 'website_logo', 'phone', 'footer_text', 'meta_title', 'meta_description', 'befor_date', 'befor_discount', 'days_discount'];

    public function __construct(private SettingsRepository $settings, private MediaStorage $media) {}

    public function values(): array
    {
        $values = $this->settings->values(self::FIELDS);
        $days = isset($values['days_discount']) ? @unserialize($values['days_discount'], ['allowed_classes' => false]) : [];
        $values['days'] = is_array($days) ? array_intersect_key($days, array_flip(['wed', 'thr', 'sun'])) : [];

        return $values;
    }

    public function update(array $data, User $owner): void
    {
        DB::transaction(function () use ($data, $owner): void {
            $values = array_intersect_key($data, array_flip(['website_title', 'result_per_page', 'phone', 'footer_text', 'meta_title', 'meta_description', 'befor_discount']));
            $values['befor_date'] = empty($data['befor_date']) ? '' : Carbon::createFromFormat('!Y-m-d', $data['befor_date'], config('legacy.timezone'))->timestamp;
            $values['days_discount'] = serialize($data['days'] ?? []);
            if (isset($data['website_logo'])) {
                $values['website_logo'] = $this->media->store($data['website_logo'], $owner, 'public')->path;
            }
            $this->settings->save($values);
        });
    }
}
