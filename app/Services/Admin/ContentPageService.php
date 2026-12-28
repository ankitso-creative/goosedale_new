<?php

namespace App\Services\Admin;

use App\Models\ContentPage;
use App\Repositories\Admin\ContentPageRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContentPageService
{
    public function __construct(private ContentPageRepository $records) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->records->paginate($filters);
    }

    public function find(int $id): ContentPage
    {
        return $this->records->find($id);
    }

    public function create(array $data): ContentPage
    {
        $attributes = array_intersect_key($data, array_flip(['title', 'description']));
        $attributes['slug'] = preg_replace('/-+/', '_', preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', strtolower($data['title']))));

        return $this->records->create($attributes + ['created_on' => time()]);
    }

    public function update(int $id, array $data): ContentPage
    {
        return $this->records->update($id, array_intersect_key($data, array_flip(['description'])));
    }

    public function delete(int $id): void
    {
        $this->records->delete($id);
    }
}
