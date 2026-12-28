<?php

namespace App\Repositories\Admin;

use App\Models\ContentPage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ContentPageRepository
{
    public function __construct(private SettingsRepository $settings) {}

    private function query(array $filters): Builder
    {
        $query = ContentPage::query();
        if (! empty($filters['q'])) {
            $query->where('title', 'like', '%'.$filters['q'].'%');
        }

        return $query->orderByDesc('id');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): ContentPage
    {
        return ContentPage::findOrFail($id);
    }

    public function create(array $data): ContentPage
    {
        return ContentPage::create($data);
    }

    public function update(int $id, array $data): ContentPage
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
