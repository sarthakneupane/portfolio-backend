<?php

return [

    // Public Next.js site, used for "Preview on site" links.
    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/'),

    // Shared secret for POST {frontend_url}/api/revalidate. Blank disables cache pinging (local dev).
    'revalidate' => [
        'secret' => env('REVALIDATE_SECRET'),
        'timeout' => 3,
    ],

    'media' => [
        'disk' => env('MEDIA_DISK', 'public'),
        'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 20480),
        'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'pdf'],
        // Ascending widths; a variant is skipped once the original is no wider than the previous one.
        'variants' => ['thumb' => 400, 'md' => 1024, 'lg' => 1920],
        'webp_quality' => 82,
        // Originals wider or taller than this are scaled down on upload.
        'max_edge' => (int) env('MEDIA_MAX_EDGE', 2560),
    ],

];
