<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DashboardRequest;
use App\Services\Admin\DashboardService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function __invoke(DashboardRequest $request): View
    {
        return view('admin.dashboard', ['administrator' => $request->user('admin'), 'totals' => $this->dashboard->totals()]);
    }

    public function financialReport(DashboardRequest $request): BinaryFileResponse
    {
        return $this->dashboard->financialReport((int) ($request->validated('year') ?? now(config('legacy.timezone'))->year));
    }
}
