<?php

namespace App\Repositories\Admin;

use App\Models\EmailTemplate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EmailTemplateRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function bySlug(string $slug): ?EmailTemplate
    {
        return EmailTemplate::where('slug', $slug)->first();
    }

    private function query(array $filters): Builder
    {
        $query = EmailTemplate::query();
        if (! empty($filters['q'])) {
            $query->where('title', 'like', '%'.$filters['q'].'%');
        }

        return $query->orderByDesc('id');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): EmailTemplate
    {
        return EmailTemplate::findOrFail($id);
    }

    public function create(array $data): EmailTemplate
    {
        return EmailTemplate::create($data);
    }

    public function update(int $id, array $data): EmailTemplate
    {
        $record = $this->find($id);
        $record->fill($data);
        $record->saveOrFail();

        return $record;
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
    }
}
