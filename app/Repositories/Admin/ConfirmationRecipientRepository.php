<?php

namespace App\Repositories\Admin;

use App\Models\ConfirmationRecipient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

class ConfirmationRecipientRepository
{
    public function __construct(private SettingsRepository $settings) {}

    private function query(array $filters): Builder
    {
        $query = ConfirmationRecipient::query();
        if (! empty($filters['q'])) {
            $query->where('email', 'like', '%'.$filters['q'].'%');
        } if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('id');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): ConfirmationRecipient
    {
        return ConfirmationRecipient::findOrFail($id);
    }

    public function create(array $data): ConfirmationRecipient
    {
        return ConfirmationRecipient::create($data);
    }

    public function update(int $id, array $data): ConfirmationRecipient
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

    public function cursor(array $filters): LazyCollection
    {
        return $this->query($filters)->cursor();
    }
}
