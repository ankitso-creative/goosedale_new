<?php

namespace App\Services\Admin;

use App\Models\MenuChoice;
use App\Repositories\Admin\MenuChoiceRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MenuChoiceService
{
    public function __construct(private MenuChoiceRepository $choices) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->choices->paginate($filters);
    }

    public function find(int $id): MenuChoice
    {
        return $this->choices->find($id);
    }

    public function create(array $data): MenuChoice
    {
        return $this->choices->create($this->attributes($data) + ['status' => 1, 'created_on' => time(), 'updated_on' => time()]);
    }

    public function update(int $id, array $data): MenuChoice
    {
        return $this->choices->update($id, $this->attributes($data) + ['updated_on' => time()]);
    }

    public function status(int $id, int $status): MenuChoice
    {
        return $this->choices->update($id, ['status' => $status, 'updated_on' => time()]);
    }

    public function delete(int $id): void
    {
        $this->choices->delete($id);
    }

    private function attributes(array $data): array
    {
        return ['menu_name' => $data['menu_name'], 'category' => $data['category'], 'event_type' => $data['event_type']];
    }
}
