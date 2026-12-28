<?php

namespace Tests\Feature;

use App\Jobs\QueueProbe;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\FailingJob;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_database_connection_charset_and_foreign_key_are_present(): void
    {
        $this->assertSame('goosedale_event_testing', DB::connection()->getDatabaseName());
        $this->assertSame('utf8mb4', DB::selectOne('SELECT @@character_set_connection AS charset')->charset);
        $this->assertNotEmpty(DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'media' AND REFERENCED_TABLE_NAME = 'users'"));
    }

    public function test_heartbeat_health_is_read_only_and_detects_staleness(): void
    {
        $this->artisan('ops:scheduler-health')->assertFailed();
        $this->artisan('ops:scheduler-tick')->assertSuccessful();
        $last = Cache::get('ops:scheduler:last-run');
        $this->artisan('ops:scheduler-health')->assertSuccessful();
        $this->assertSame($last, Cache::get('ops:scheduler:last-run'));
        $this->travel(6)->minutes();
        $this->artisan('ops:scheduler-health')->assertFailed();
    }

    public function test_schedule_uses_overlap_protection_without_cleanup_tasks(): void
    {
        $events = app(Schedule::class)->events();
        $heartbeat = collect($events)->first(fn ($event) => str_contains($event->command ?? '', 'ops:scheduler-tick'));
        $this->assertNotNull($heartbeat);
        $this->assertTrue($heartbeat->withoutOverlapping);
        $this->assertCount(1, $events);
    }

    public function test_database_queue_executes_an_idempotent_probe(): void
    {
        $id = (string) Str::uuid();
        QueueProbe::dispatch($id)->onConnection('database')->beforeCommit();
        $this->assertSame(1, DB::table('jobs')->count());
        $this->artisan('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--tries' => 3])->assertSuccessful();
        $this->assertTrue(Cache::get('ops:queue-probe:'.$id));
        $this->assertSame(0, DB::table('jobs')->count());
        (new QueueProbe($id))->handle();
        $this->assertTrue(Cache::get('ops:queue-probe:'.$id));
    }

    public function test_queue_worker_refuses_duplicate_execution(): void
    {
        $lock = Cache::lock('ops:queue-worker', 180);
        $this->assertTrue($lock->get());
        try {
            $this->artisan('ops:queue-run')->expectsOutput('A queue worker already holds the lock.')->assertSuccessful();
        } finally {
            $lock->release();
        }
    }

    public function test_failed_jobs_are_recorded_and_can_be_retried(): void
    {
        FailingJob::dispatch()->onConnection('database')->beforeCommit();
        $this->artisan('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--tries' => 1])->assertSuccessful();
        $failed = DB::table('failed_jobs')->sole();
        $this->assertStringContainsString('Expected test failure', $failed->exception);
        $this->artisan('queue:retry', ['id' => [$failed->uuid]])->assertSuccessful();
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->assertSame(1, DB::table('jobs')->count());
    }
}
