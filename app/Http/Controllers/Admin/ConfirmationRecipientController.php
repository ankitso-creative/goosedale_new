<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmationRecipients\FilterRequest;
use App\Http\Requests\Admin\ConfirmationRecipients\StatusRequest;
use App\Http\Requests\Admin\ConfirmationRecipients\StoreRequest;
use App\Http\Requests\Admin\ConfirmationRecipients\UpdateRequest;
use App\Services\Admin\ConfirmationRecipientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConfirmationRecipientController extends Controller
{
    public function __construct(private ConfirmationRecipientService $records) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.confirmation-recipients.index', ['administrator' => $request->user('admin'), 'records' => $this->records->paginate($request->validated())]);
    }

    public function create(FilterRequest $request): View
    {
        return view('admin.modules.confirmation-recipients.form', ['administrator' => $request->user('admin'), 'record' => null]);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->records->create($request->validated());

        return to_route('admin.confirmation-recipients.index')->with('status', 'Record created.');
    }

    public function show(FilterRequest $request, int $record): View
    {
        return view('admin.modules.confirmation-recipients.show', ['administrator' => $request->user('admin'), 'record' => $this->records->find($record)]);
    }

    public function edit(FilterRequest $request, int $record): View
    {
        return view('admin.modules.confirmation-recipients.form', ['administrator' => $request->user('admin'), 'record' => $this->records->find($record)]);
    }

    public function update(UpdateRequest $request, int $record): RedirectResponse
    {
        $this->records->update($record, $request->validated());

        return to_route('admin.confirmation-recipients.index')->with('status', 'Record updated.');
    }

    public function destroy(FilterRequest $request, int $record): RedirectResponse|JsonResponse
    {
        $this->records->delete($record);

        return $request->expectsJson() ? response()->json(['status' => 'success', 'message' => 'Record deleted.']) : to_route('admin.confirmation-recipients.index')->with('status', 'Record deleted.');
    }

    public function status(StatusRequest $request, int $record): RedirectResponse|JsonResponse
    {
        $result = $this->records->status($record, (int) $request->validated('status'));

        return $request->expectsJson() ? response()->json(['status' => 'success', 'data' => ['status' => $result->status]]) : to_route('admin.confirmation-recipients.index')->with('status', 'Status updated.');
    }

    public function export(FilterRequest $request): StreamedResponse
    {
        return $this->records->export($request->validated());
    }
}
