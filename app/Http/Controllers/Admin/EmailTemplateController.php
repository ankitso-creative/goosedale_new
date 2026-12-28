<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmailTemplates\FilterRequest;
use App\Http\Requests\Admin\EmailTemplates\StoreRequest;
use App\Http\Requests\Admin\EmailTemplates\UpdateRequest;
use App\Services\Admin\ContentPreviewService;
use App\Services\Admin\EmailTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmailTemplateController extends Controller
{
    public function __construct(private EmailTemplateService $records) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.email-templates.index', ['administrator' => $request->user('admin'), 'records' => $this->records->paginate($request->validated())]);
    }

    public function create(FilterRequest $request): View
    {
        return view('admin.modules.email-templates.form', ['administrator' => $request->user('admin'), 'record' => null]);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->records->create($request->validated());

        return to_route('admin.email-templates.index')->with('status', 'Record created.');
    }

    public function show(FilterRequest $request, int $record, ContentPreviewService $preview): View
    {
        $template = $this->records->find($record);

        return view('admin.modules.email-templates.show', ['administrator' => $request->user('admin'), 'record' => $template, 'preview' => $preview->document($template->description)]);
    }

    public function edit(FilterRequest $request, int $record): View
    {
        return view('admin.modules.email-templates.form', ['administrator' => $request->user('admin'), 'record' => $this->records->find($record)]);
    }

    public function update(UpdateRequest $request, int $record): RedirectResponse
    {
        $this->records->update($record, $request->validated());

        return to_route('admin.email-templates.index')->with('status', 'Record updated.');
    }

    public function destroy(FilterRequest $request, int $record): RedirectResponse|JsonResponse
    {
        $this->records->delete($record);

        return $request->expectsJson() ? response()->json(['status' => 'success', 'message' => 'Record deleted.']) : to_route('admin.email-templates.index')->with('status', 'Record deleted.');
    }
}
