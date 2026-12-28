<?php

namespace App\Repositories\Admin;

use App\Models\GalleryImage;
use App\Models\Media;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GalleryImageRepository
{
    public function __construct(private SettingsRepository $settings) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = GalleryImage::query();
        if (! empty($filters['q'])) {
            $query->where('title', 'like', '%'.$filters['q'].'%');
        }

        return $query->orderBy('id', 'desc')->paginate($this->settings->perPage(isset($filters['per_page']) ? (int) $filters['per_page'] : null))->withQueryString();
    }

    public function find(int $id): GalleryImage
    {
        return GalleryImage::findOrFail($id);
    }

    public function create(array $data): GalleryImage
    {
        return GalleryImage::create($data);
    }

    public function update(int $id, array $data): GalleryImage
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

    public function media(string $path): Media
    {
        return Media::where('disk', config('media.public_disk'))->where('visibility', 'public')->where('path', $path)->firstOrFail();
    }
}
