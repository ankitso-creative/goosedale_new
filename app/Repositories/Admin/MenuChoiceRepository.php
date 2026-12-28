<?php

namespace App\Repositories\Admin;

use App\Models\MenuChoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MenuChoiceRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = MenuChoice::query();
        if (! empty($filters['menu_name'])) {
            $query->where('menu_name', 'like', '%'.$filters['menu_name'].'%');
        }
        foreach (['category', 'event_type', 'status'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->orderByDesc('id')->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): MenuChoice
    {
        return MenuChoice::findOrFail($id);
    }

    public function create(array $data): MenuChoice
    {
        return MenuChoice::create($data);
    }

    public function update(int $id, array $data): MenuChoice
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
