<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Models\Media;
use App\Services\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        return view('media.index', ['files' => Media::where('user_id', $request->user()->id)
            ->latest()->paginate(15)]);
    }

    public function store(StoreMediaRequest $request, MediaStorage $storage): RedirectResponse
    {
        $storage->store($request->file('file'), $request->user(), $request->validated('visibility'));

        return to_route('media.index')->with('status', 'File uploaded.');
    }

    public function download(Media $media, MediaStorage $storage): StreamedResponse
    {
        Gate::authorize('view', $media);

        return $storage->download($media);
    }

    public function publicDownload(Media $media, MediaStorage $storage): StreamedResponse
    {
        abort_unless($media->visibility === 'public', 404);

        return $storage->download($media);
    }
}
