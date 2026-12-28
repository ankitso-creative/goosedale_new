<?php

namespace Tests\Feature;

use App\Models\BookingOrder;
use App\Services\Admin\LegacyPreflightService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegacyPreflightTest extends TestCase
{
    use DatabaseTransactions;

    public function test_preflight_reads_schema_and_never_executes_record_or_destructive_statements(): void
    {
        Storage::fake('local');
        $booking = BookingOrder::factory()->create();
        $tables = ['tbl_admin', 'tbl_booking_places', 'tbl_cheese_board_checkout', 'tbl_confirmation_mail', 'tbl_drinks_orders', 'tbl_email_logs', 'tbl_forget_password', 'tbl_mails', 'tbl_manu_choices', 'tbl_media', 'tbl_media_images', 'tbl_order', 'tbl_order_menu', 'tbl_pages', 'tbl_session_order', 'tbl_settings', 'tbl_users'];
        $sql = "-- Synthetic column-check fixture\n";
        foreach ($tables as $name) {
            $sql .= 'CREATE TABLE `'.$name."` (\n  `id` int NOT NULL\n) ENGINE=InnoDB;\n";
        }
        $sql .= "DELETE FROM tbl_order;\nDROP TABLE tbl_users;\n";
        Storage::disk('local')->put('reference.sql', $sql);
        $path = Storage::disk('local')->path('reference.sql');
        $report = app(LegacyPreflightService::class)->inspect($path);
        $this->assertTrue($report['schema_column_check_passed']);
        $this->assertCount(17, $report['tables']);
        $this->assertSame(hash('sha256', $sql), $report['source_sha256']);
        $this->assertSame(1, $report['tables']['tbl_order']['target_rows']);
        $this->assertSame($booking->id, BookingOrder::sole()->id);
        $this->assertSame($sql, file_get_contents($path));
        $this->artisan('legacy:preflight', ['--source-sql' => $path])->assertExitCode(0);
    }

    public function test_preflight_reports_missing_schema_and_columns_without_writing(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('incomplete.sql', "CREATE TABLE `tbl_order` (\n `id` int NOT NULL,\n `nonexistent_column` text\n) ENGINE=InnoDB;\n");
        $path = Storage::disk('local')->path('incomplete.sql');
        $report = app(LegacyPreflightService::class)->inspect($path);
        $this->assertFalse($report['schema_column_check_passed']);
        $this->assertSame(['nonexistent_column'], $report['tables']['tbl_order']['missing_target_columns']);
        $this->assertContains('Missing source schema definition: tbl_users', $report['issues']);
        $this->artisan('legacy:preflight', ['--source-sql' => $path])->assertExitCode(1);
        $this->artisan('legacy:preflight')->expectsOutputToContain('Provide a readable local .sql export.')->assertExitCode(1);
    }
}
