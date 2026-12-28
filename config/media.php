<?php

return [
    'private_disk' => env('MEDIA_PRIVATE_DISK', 'private_media'),
    'public_disk' => env('MEDIA_PUBLIC_DISK', 'public'),
    'max_kb' => (int) env('MEDIA_MAX_KB', 20480),
];
