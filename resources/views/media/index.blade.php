<x-layout title="My files">
    <h1 class="mb-2 text-3xl font-semibold">My files</h1>
    <p class="mb-8 text-stone-600">Keep files private, or explicitly choose to make a file public.</p>
    <form method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data" class="mb-10 space-y-5 rounded-xl border border-stone-200 bg-white p-6">
        @csrf
        <div><label for="file" class="mb-2 block font-medium">Choose a file</label><input id="file" name="file" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf,.mp4,.webm" class="block w-full rounded border border-stone-300 p-3"><p class="mt-2 text-sm text-stone-600">JPEG, PNG, WebP, PDF, MP4 or WebM. Maximum {{ number_format(config('media.max_kb') / 1024) }} MB.</p></div>
        <div><label for="visibility" class="mb-2 block font-medium">Who can access this file?</label><select id="visibility" name="visibility" class="rounded border border-stone-300 p-3"><option value="private" @selected(old('visibility', 'private') === 'private')>Private: only me</option><option value="public" @selected(old('visibility') === 'public')>Public: anyone with the link</option></select></div>
        <button class="cursor-pointer rounded-lg bg-emerald-950 px-5 py-3 font-medium text-white">Upload file</button>
    </form>
    <ul class="divide-y divide-stone-200">
        @forelse ($files as $file)
            <li class="flex flex-wrap items-center justify-between gap-4 py-5">
                <div><p class="break-all font-medium">{{ basename($file->path) }}</p><p class="text-sm text-stone-600">{{ ucfirst($file->visibility) }} · {{ number_format($file->size / 1024) }} KB</p></div>
                <div class="flex gap-4">
                    <a class="underline underline-offset-4" href="{{ URL::temporarySignedRoute('media.download', now()->addMinutes(5), ['media' => $file->id]) }}">Download</a>
                    @if ($file->visibility === 'public')<a class="underline underline-offset-4" href="{{ route('media.public', $file) }}">Public link</a>@endif
                </div>
            </li>
        @empty
            <li class="py-6 text-stone-600">No files uploaded yet.</li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $files->links() }}</div>
</x-layout>
