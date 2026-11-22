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

        return response($response->body(), 200, [
            'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
            'Content-Disposition' => $response->header('Content-Disposition') ?: 'attachment',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
