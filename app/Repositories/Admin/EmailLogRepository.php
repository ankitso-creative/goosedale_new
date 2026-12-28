<?php

namespace App\Repositories\Admin;

use App\Models\EmailLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmailLogRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function record(array $data): EmailLog
    {
        $log = new EmailLog;
        $log->forceFill($data)->save();

        return $log;
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = EmailLog::query();
        foreach (['email_to', 'subject', 'action', 'role'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, 'like', '%'.$filters[$field].'%');
            }
        }

        return $query->orderByDesc('id')->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): EmailLog
    {
        return EmailLog::findOrFail($id);
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
    }
}
