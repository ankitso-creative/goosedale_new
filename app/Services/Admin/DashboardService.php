<?php

namespace App\Services\Admin;

use App\Repositories\Admin\DashboardRepository;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardService
{
    public function __construct(private DashboardRepository $dashboard, private FinancialReportExporter $exporter) {}

    public function totals(): array
    {
        return $this->dashboard->totals();
    }

    public function financialReport(int $year): BinaryFileResponse
    {
        $start = Carbon::create($year, 1, 1, 0, 0, 0, config('legacy.timezone'));
        $data = $this->dashboard->reportData($start->timestamp, $start->copy()->addYear()->timestamp);
        $path = $this->exporter->generate($data['bookings'], $data['menus'], $data['drinks'], $year);

        return response()->download($path, 'Goosedale_Financial_Report_'.$year.'_With_NYE.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store'])->deleteFileAfterSend(true);
    }
}
