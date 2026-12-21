<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompressPublicResponse
{
    private const MIN_BYTES_TO_COMPRESS = 1024;

    /**
     * Kompresi Gzip ringan untuk respons publik (HTML/JSON/XML) ketika server web belum mengompresi
     * (mis. XAMPP / PHP built-in server / shared hosting tanpa mod_deflate).
     * Tidak menyentuh rute /admin/* maupun respons biner/stream.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (
            app()->runningUnitTests()
            || ! $request->isMethod('GET')
            || $request->is('admin', 'admin/*')
            || $response instanceof BinaryFileResponse
            || $response instanceof StreamedResponse
            || $response->headers->has('Content-Encoding')
            || ! function_exists('gzencode')
        ) {
            return $response;
        }

        $acceptEncoding = strtolower((string) $request->header('Accept-Encoding', ''));
        if (! str_contains($acceptEncoding, 'gzip')) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        $isCompressibleType = str_contains($contentType, 'text/html')
            || str_contains($contentType, 'application/json')
            || str_contains($contentType, 'application/xml')
            || str_contains($contentType, 'text/xml');

        if (! $isCompressibleType) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || strlen($content) < self::MIN_BYTES_TO_COMPRESS) {
            return $response;
        }

        $compressed = @gzencode($content, 6);
        if (! is_string($compressed) || strlen($compressed) >= strlen($content)) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));

        $existingVary = (string) $response->headers->get('Vary', '');
        if (! str_contains(strtolower($existingVary), 'accept-encoding')) {
            $response->headers->set('Vary', $existingVary !== '' ? $existingVary.', Accept-Encoding' : 'Accept-Encoding');
        }

        return $response;
    }
}
