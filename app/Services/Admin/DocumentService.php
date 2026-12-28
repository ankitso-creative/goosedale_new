<?php

namespace App\Services\Admin;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentService
{
    public function render(string $view, array $data, array|string $paper = 'A4', string $orientation = 'portrait'): string
    {
        $cache = storage_path('framework/cache/pdf');
        File::ensureDirectoryExists($cache, 0700);
        $options = new Options;
        foreach (['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'chroot' => [$cache, resource_path('fonts/admin')], 'tempDir' => $cache, 'fontDir' => $cache, 'fontCache' => $cache, 'defaultFont' => 'Montserrat'] as $key => $value) {
            $options->set($key, $value);
        }
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->setPaper($paper, $orientation);
        $pdf->render();

        return $pdf->output();
    }

    public function store(string $content, string $extension = 'pdf'): string
    {
        if (! in_array($extension, ['pdf', 'svg'], true)) {
            throw new \InvalidArgumentException('Unsupported document type.');
        }
        $key = 'documents/'.Str::uuid().'.'.$extension;
        Storage::disk('private_media')->put($key, $content);

        return $key;
    }

    public function download(string $key, string $filename): StreamedResponse
    {
        abort_unless(preg_match('~^documents/[a-f0-9-]{36}[.]pdf$~D', $key) === 1, 404);
        abort_unless(Storage::disk('private_media')->exists($key), 404);

        return Storage::disk('private_media')->download($key, $filename, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
