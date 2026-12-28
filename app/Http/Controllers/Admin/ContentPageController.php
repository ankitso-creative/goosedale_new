<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Pages\FilterRequest;
use App\Http\Requests\Admin\Pages\StoreRequest;
use App\Http\Requests\Admin\Pages\UpdateRequest;
use App\Services\Admin\ContentPageService;
use App\Services\Admin\ContentPreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContentPageController extends Controller
{
    public function __construct(private ContentPageService $records) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.pages.index', ['administrator' => $request->user('admin'), 'records' => $this->records->paginate($request->validated())]);
    }

    public function create(FilterRequest $request): View
    {
        return view('admin.modules.pages.form', ['administrator' => $request->user('admin'), 'record' => null]);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->records->create($request->validated());

        return to_route('admin.pages.index')->with('status', 'Record created.');
    }

    public function show(FilterRequest $request, int $record, ContentPreviewService $preview): View
    {
        $page = $this->records->find($record);

        return view('admin.modules.pages.show', ['administrator' => $request->user('admin'), 'record' => $page, 'preview' => $preview->document($page->description)]);
    }

    public function edit(FilterRequest $request, int $record): View
    {
        return view('admin.modules.pages.form', ['administrator' => $request->user('admin'), 'record' => $this->records->find($record)]);
    }

    public function update(UpdateRequest $request, int $record): RedirectResponse
    {
        $this->records->update($record, $request->validated());

        return to_route('admin.pages.index')->with('status', 'Record updated.');
    }

    public function destroy(FilterRequest $request, int $record): RedirectResponse|JsonResponse
    {
        $this->records->delete($record);

        return $request->expectsJson() ? response()->json(['status' => 'success', 'message' => 'Record deleted.']) : to_route('admin.pages.index')->with('status', 'Record deleted.');
    }
}
