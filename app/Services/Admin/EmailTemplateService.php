<?php

namespace App\Services\Admin;

use App\Models\EmailTemplate;
use App\Repositories\Admin\EmailTemplateRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmailTemplateService
{
    public function __construct(private EmailTemplateRepository $records) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->records->paginate($filters);
    }

    public function find(int $id): EmailTemplate
    {
        return $this->records->find($id);
    }

    public function create(array $data): EmailTemplate
    {
        $attributes = array_intersect_key($data, array_flip(['title', 'subject', 'description', 'who_receive', 'other']));
        $attributes['slug'] = preg_replace('/-+/', '_', preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', strtolower($data['title']))));

        return $this->records->create($attributes + ['created_on' => time(), 'updated_on' => time()]);
    }

    public function update(int $id, array $data): EmailTemplate
    {
        return $this->records->update($id, array_intersect_key($data, array_flip(['title', 'subject', 'description', 'who_receive', 'other'])) + ['updated_on' => time()]);
    }

    public function delete(int $id): void
    {
        $this->records->delete($id);
    }
}
