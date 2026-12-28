<?php

namespace Tests\Feature\Admin;

use App\Models\BookingOrder;
use App\Models\BookingPlace;
use App\Models\DrinksOrder;
use App\Models\User;
use App\Repositories\Admin\DashboardRepository;
use App\Services\Admin\FinancialReportExporter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_uses_real_legacy_totals_and_original_cutoff(): void
    {
        DB::table('tbl_users')->insert(['id' => 20, 'first_name' => 'A', 'last_name' => 'B', 'name' => 'A B', 'email' => 'booker@example.test', 'password' => 'unused', 'phone' => '1', 'address_one' => 'X', 'post_code' => 'X', 'city' => 'X', 'country' => 'UK', 'status' => 1, 'created_on' => 0, 'updated_on' => 0]);
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/dashboard')->assertOk()->assertViewHas('totals', fn ($totals) => $totals['users'] === 1 && $totals['orders'] === 0);
    }

    public function test_financial_report_is_a_valid_private_workbook(): void
    {
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/dashboard/financial-report?year=2030')->assertOk()->assertDownload('Goosedale_Financial_Report_2030_With_NYE.xlsx');
        $path = $this->app->make(FinancialReportExporter::class)->generate([], [], [], 2030);
        try {
            $archive = new \PharData($path);
            $this->assertTrue(isset($archive['xl/worksheets/sheet1.xml']));
            $this->assertTrue(isset($archive['xl/worksheets/sheet4.xml']));
            $this->assertStringContainsString('2030', $archive['xl/worksheets/sheet1.xml']->getContent());
        } finally {
            unlink($path);
        }
    }

    public function test_report_rejects_invalid_year_and_anonymous_requests(): void
    {
        $this->get('/admin/dashboard/financial-report')->assertRedirect('/admin');
        $this->actingAs(User::factory()->administrator()->create(), 'admin')->get('/admin/dashboard/financial-report?year=99999')->assertSessionHasErrors('year');
    }

    public function test_financial_workbook_reconciles_booking_and_drinks_payments(): void
    {
        $order = BookingOrder::factory()->create();
        BookingPlace::factory()->create(['table_booking_date' => $order->table_booking_date, 'category' => 1, 'price' => '100.00']);
        DrinksOrder::factory()->create(['user_id' => $order->user_id, 'drinks_amount_paid' => '20.00']);
        $data = app(DashboardRepository::class)->reportData(Carbon::parse('2030-01-01', config('legacy.timezone'))->timestamp, Carbon::parse('2031-01-01', config('legacy.timezone'))->timestamp);
        $path = app(FinancialReportExporter::class)->generate($data['bookings'], $data['menus'], $data['drinks'], 2030);
        try {
            $archive = new \PharData($path);
            $xml = new \DOMDocument;
            $xml->loadXML($archive['xl/worksheets/sheet1.xml']->getContent());
            $xpath = new \DOMXPath($xml);
            $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            foreach (['C5' => '2', 'D5' => '100', 'E5' => '200', 'F5' => '63', 'G5' => '263', 'H5' => '60', 'I5' => '203'] as $cell => $expected) {
                $this->assertSame($expected, $xpath->evaluate('string(//s:c[@r="'.$cell.'"]/s:v)'));
            }
        } finally {
            unlink($path);
        }
    }
}
