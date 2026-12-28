<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmailLogs\FilterRequest;
use App\Services\Admin\EmailLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public function __construct(private EmailLogService $logs) {}

    public function index(FilterRequest $request): View
    {
        return view('admin.modules.email-logs.index', ['administrator' => $request->user('admin'), 'records' => $this->logs->paginate($request->validated())]);
    }

    public function show(FilterRequest $request, int $record): View
    {
        return view('admin.modules.email-logs.show', ['administrator' => $request->user('admin'), 'record' => $this->logs->find($record)]);
    }

    public function destroy(FilterRequest $request, int $record): RedirectResponse
    {
        $this->logs->delete($record);

        return to_route('admin.email-logs.index')->with('status', 'Email log deleted.');
    }

    public function resend(FilterRequest $request, int $record): RedirectResponse
    {
        $this->logs->resend($record);

        return to_route('admin.email-logs.index')->with('status', 'Email queued for resending.');
    }
}
