<?php

return [
    'public_path' => env('APP_PUBLIC_PATH'),
    'queue_schedule_enabled' => (bool) env('QUEUE_SCHEDULE_ENABLED', false),
    'scheduler_stale_minutes' => (int) env('SCHEDULER_STALE_MINUTES', 5),
    'hsts' => (bool) env('SECURITY_HSTS', false),
];
