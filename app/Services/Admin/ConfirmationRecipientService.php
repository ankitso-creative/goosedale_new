<?php

namespace App\Services\Admin;

use App\Models\ConfirmationRecipient;
use App\Repositories\Admin\ConfirmationRecipientRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConfirmationRecipientService
{
    public function __construct(private ConfirmationRecipientRepository $records) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->records->paginate($filters);
    }

    public function find(int $id): ConfirmationRecipient
    {
        return $this->records->find($id);
    }

    public function create(array $data): ConfirmationRecipient
    {
        $attributes = array_intersect_key($data, array_flip(['email']));

        return $this->records->create($attributes + ['created_on' => time(), 'updated_on' => time(), 'status' => 1]);
    }

    public function update(int $id, array $data): ConfirmationRecipient
    {
        return $this->records->update($id, array_intersect_key($data, array_flip(['email'])) + ['updated_on' => time()]);
    }

    public function delete(int $id): void
    {
        $this->records->delete($id);
    }

    public function status(int $id, int $status): ConfirmationRecipient
    {
        return $this->records->update($id, ['status' => $status, 'updated_on' => time()]);
    }

    public function export(array $filters): StreamedResponse
    {
        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['S no.', 'Name', 'Email', 'Phone', 'Submitted On'], ',', '"', '');
            $count = 0;
            foreach ($this->records->cursor($filters) as $record) {
                $email = preg_match('/^[=+@\-\t\r]/', $record->email) ? "'".$record->email : $record->email;
                fputcsv($out, [++$count, '', $email, '', gmdate('d-m-Y', $record->created_on)], ',', '"', '');
            } fclose($out);
        }, 'confirmation-recipients.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
