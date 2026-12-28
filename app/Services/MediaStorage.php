<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MediaStorage
{
    private const TYPES = [
        'image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'],
        'image/webp' => ['webp'], 'application/pdf' => ['pdf'],
        'video/mp4' => ['mp4'], 'video/webm' => ['webm'],
    ];

    public function store(UploadedFile $file, User $owner, string $visibility): Media
    {
        $mime = $file->getMimeType();
        $extensions = self::TYPES[$mime] ?? [];
        if (! $file->isValid() || ! in_array(strtolower($file->getClientOriginalExtension()), $extensions, true)
            || preg_match('/\.(php\d*|phtml|phar|cgi|pl|sh|exe|bat|cmd)(\.|$)/i', $file->getClientOriginalName())
            || $file->getSize() > config('media.max_kb') * 1024
            || ! in_array($visibility, ['private', 'public'], true)) {
            throw ValidationException::withMessages(['file' => 'Unsupported file type or size.']);
        }

        $disk = $visibility === 'private' ? config('media.private_disk') : config('media.public_disk');
        $filename = Str::uuid().'.'.$extensions[0];
        $directory = $visibility === 'private' ? '' : 'media';
        $path = Storage::disk($disk)->putFileAs($directory, $file, $filename, $visibility);

        try {
            $media = new Media;
            $media->user_id = $owner->id;
            $media->disk = $disk;
            $media->path = $path;
            $media->visibility = $visibility;
            $media->mime_type = $mime;
            $media->size = $file->getSize();
            $media->saveOrFail();

            return $media;
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }
    }

    public function download(Media $media): StreamedResponse
    {
        // Defense in depth: metadata never becomes an arbitrary disk/path selector.
        $private = $media->visibility === 'private';
        $expectedDisk = config($private ? 'media.private_disk' : 'media.public_disk');
        $pattern = $private
            ? '/\A[0-9a-f-]{36}\.(jpg|png|webp|pdf|mp4|webm)\z/D'
            : '/\Amedia\/[0-9a-f-]{36}\.(jpg|png|webp|pdf|mp4|webm)\z/D';
        abort_unless(in_array($media->visibility, ['private', 'public'], true)
            && $media->disk === $expectedDisk && preg_match($pattern, $media->path), 404);
        $disk = Storage::disk($expectedDisk);
        abort_unless($disk->exists($media->path), 404);

        return $disk->download($media->path, basename($media->path), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
