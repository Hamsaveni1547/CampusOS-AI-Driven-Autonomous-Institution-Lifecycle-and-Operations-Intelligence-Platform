<?php

namespace App\Http\Controllers;

use App\Api\CampusApi;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams a stored file from the API to the browser. The API checks access when it hands out a short-lived signed
 * link (`files/{id}/download-url`); the file is then fetched from that link.
 */
class FileDownloadController extends Controller
{
    public function __invoke(string $file, CampusApi $api): Response
    {
        $url = (string) $api->get('files/'.$file.'/download-url')->data('url');
        $response = Http::timeout((int) config('campusos.api.timeout'))->accept('*/*')->get($url);

        abort_unless($response->successful(), $response->status() === 404 ? 404 : 403);

        $type = $response->header('Content-Type') ?: 'application/octet-stream';
        $disposition = $response->header('Content-Disposition') ?: 'attachment';

        // PDFs, images and text open in the browser tab; other files (Word, Excel…) download.
        if (preg_match('#^(application/pdf|image/(png|jpe?g|gif|webp)|text/plain)#i', $type) === 1) {
            $disposition = preg_replace('/^attachment/i', 'inline', $disposition) ?? 'inline';
        }

        return response($response->body(), 200, [
            'Content-Type' => $type,
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
