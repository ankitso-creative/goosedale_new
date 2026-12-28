# Scheduler and database queues

All schedules are defined centrally in `routes/console.php`, following [Laravel 13 scheduling](https://laravel.com/docs/13.x/scheduling). No destructive database/file cleanup is scheduled.

## Local development

Use the installed project PHP, not XAMPP's older global PHP:

```powershell
.\scripts\dev.ps1 schedule
# Equivalent after selecting PHP 8.5.14 on PATH:
php artisan schedule:work
```

Keep that terminal open while developing; stop with Ctrl+C. To run a single cycle:

```powershell
.\scripts\dev.ps1 artisan schedule:list
.\scripts\dev.ps1 artisan schedule:run
.\scripts\dev.ps1 artisan ops:scheduler-health
```

`ops:scheduler-tick` runs every minute, verifies the database and stores a one-day cache heartbeat. It is harmless to repeat, uses an overlap lock, logs completion and has a failure hook. `ops:scheduler-health` is read-only, returns a failing exit code if missing/stale beyond `SCHEDULER_STALE_MINUTES` (default five), and never repairs its own heartbeat. A manual tick proves the command works; only an externally observed heartbeat proves cron continues running. Clearing cache resets the heartbeat until the next scheduler cycle.

## Identify hosting PHP

Selecting web PHP in cPanel does not establish the CLI path. Ask the host for the PHP 8.5 CLI executable, or use Terminal `command -v php` / `which php`, followed by `/CANDIDATE/PHP -v`, `/CANDIDATE/PHP --ini` and `/CANDIDATE/PHP -m`. Confirm **8.5.14** and the extensions in DEPLOYMENT.md. cPanel/CloudLinux paths vary: never copy an assumed `/usr/bin/php` or vendor path without checking. Without Terminal, request these exact details from hosting support and use cron email to inspect `/CANDIDATE/PHP -v` output.

## One permanent production entry

```cron
* * * * * cd /home/CPANEL_USERNAME/laravel-app && /PATH/TO/PHP artisan schedule:run
```

For the split public_html layout the working directory is still the private `laravel-app`. PHP path and username are placeholders. Configure cPanel cron email during setup so errors remain visible. Do not suppress all stderr with `/dev/null`; application failures are also logged privately in `storage/logs`. At production LOG_LEVEL=warning, successful heartbeat messages are intentionally omitted from daily logs; use the health command for liveness.

Manual cPanel steps:

1. Sign in to the correct hosting account; open **Advanced → Cron Jobs** (label may vary).
2. Confirm the provider permits a one-minute interval and set **Cron Email** to a monitored address.
3. Choose **Once Per Minute** or set minute/hour/day/month/weekday to `*`.
4. Paste only `cd /home/CPANEL_USERNAME/laravel-app && /PATH/TO/PHP artisan schedule:run` into **Command**, with your verified values, then **Add New Cron Job**.
5. Confirm there is exactly one permanent scheduler entry. Wait for at least two minutes and check `ops:scheduler-health`, cron email and private logs.
6. If tasks stop after a release, inspect cron, maintenance mode, cached config, permissions and the PHP path before clearing locks. Never clear a live worker's lock blindly.

No hosting account, authorized cPanel API connection or provider details were supplied, so automatic registration support cannot yet be verified. Nothing was registered. Providers may expose cPanel UAPI Cron operations, but availability and token scope must be confirmed with that provider and explicitly authorized before registration. Credentials should never be committed. There is no public cron execution URL and no traffic-triggered execution.

## Queues without a permanent worker

`QUEUE_CONNECTION=database` is configured. Migrations create `jobs`, `job_batches` and `failed_jobs`. New business jobs should be idempotent, dispatch after transactions commit, set finite I/O connection/request timeouts and avoid serializing credentials into payloads. Queue execution is at-least-once: database uniqueness or external idempotency keys must protect important side effects.

The base application has no asynchronous business work, so `QUEUE_SCHEDULE_ENABLED=false` by default. For future jobs, first confirm CLI `proc_open`/child processes, memory and runtime limits. Set it to `true`, rebuild config cache, and inspect `schedule:list`. The optional schedule executes `ops:queue-run` every minute with a scheduler overlap lock and a second shared database-cache lock for direct/manual invocations.

The runner launches:

```sh
PHP artisan queue:work database --stop-when-empty --max-time=40 --max-jobs=20 --tries=3 --backoff=15 --timeout=30 --sleep=1 --memory=128
```

The parent process imposes a **50-second hard cap** and releases its lock afterward; the lock expires after 180 seconds if the parent dies. No detached worker is started. Database `retry_after=120` exceeds the 30-second job timeout and parent cap. Windows lacks PCNTL, so per-job alarm timeouts are unavailable locally; the parent cap still bounds the worker. On Linux enable PCNTL when allowed. A hard stop can interrupt a job, which is why idempotency is essential. Confirm the host can support these limits before enabling; do not silently increase them. Long video processing is unsuitable for this shared-hosting worker.

Test the actual database queue:

```sh
PHP artisan ops:queue-probe
# Copy the returned UUID:
PHP artisan ops:queue-run
PHP artisan ops:queue-probe --check=RETURNED_UUID
PHP artisan queue:failed
```

The probe updates only its own temporary result and is safe to retry. It is not scheduled automatically. Failed jobs remain available for inspection; after correcting the cause, retry a specific reviewed identifier with `PHP artisan queue:retry JOB_UUID`. Monitor `queue:failed` and logs; never blindly retry non-idempotent side effects. No automatic failed-job deletion/pruning is configured.

If the host forbids process creation or cron, ask for a permitted CLI facility or an appropriate hosting plan before enabling asynchronous work. Never add an unprotected HTTP worker as a workaround. See [Laravel 13 queues](https://laravel.com/docs/13.x/queues).
