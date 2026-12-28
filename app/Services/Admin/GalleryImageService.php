<?php

namespace App\Services\Admin;

use App\Models\GalleryImage;
use App\Models\User;
use App\Repositories\Admin\GalleryImageRepository;
use App\Services\MediaStorage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GalleryImageService
{
    public function __construct(private GalleryImageRepository $records, private MediaStorage $storage) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->records->paginate($filters);
    }

    public function find(int $id): GalleryImage
    {
        return $this->records->find($id);
    }

    public function create(array $data, User $owner): GalleryImage
    {
        $attributes = $this->attributes($data, $owner);

        return $this->records->create($attributes + ['attachment' => '', 'created_on' => time(), 'updated_on' => time()]);
    }

    public function update(int $id, array $data, User $owner): GalleryImage
    {
        $this->records->find($id);

        return $this->records->update($id, $this->attributes($data, $owner) + ['updated_on' => time()]);
    }

    private function attributes(array $data, User $owner): array
    {
        $attributes = ['title' => $data['title']];
        if (isset($data['image'])) {
            $attributes['attachment'] = $this->storage->store($data['image'], $owner, 'public')->path;
        }

        return $attributes;
    }

    public function delete(int $id): void
    {
        $this->records->delete($id);
    }

    public function download(int $id): StreamedResponse
    {
        return $this->storage->download($this->records->media($this->records->find($id)->attachment));
    }
}
