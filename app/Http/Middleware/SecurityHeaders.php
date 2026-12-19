<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Terapkan HTTP Security Headers & Content-Security-Policy berbasis nonce per-request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('security.headers_enabled', true)) {
            return $next($request);
        }

        $cspEnabled = (bool) config('security.csp.enabled', true);
        $nonce = $cspEnabled
            ? Vite::useCspNonce(rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '='))
            : null;

        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            false
        );

        // Hanya kirim HSTS pada koneksi HTTPS agar pengembangan lokal HTTP (XAMPP) tidak terkunci.
        if ((bool) config('security.hsts.enabled', true) && $request->isSecure()) {
            $maxAge = max(0, (int) config('security.hsts.max_age', 31536000));
            $hstsValue = "max-age={$maxAge}";
            if ((bool) config('security.hsts.include_subdomains', true)) {
                $hstsValue .= '; includeSubDomains';
            }
            $headers->set('Strict-Transport-Security', $hstsValue, false);
        }

        if ($cspEnabled && is_string($nonce)) {
            // Jangan memblokir halaman debug Laravel pada respons 5xx saat APP_DEBUG=true.
            $isDebugErrorResponse = $response->getStatusCode() >= 500 && (bool) config('app.debug', false);
            if (! $isDebugErrorResponse && ! $headers->has('Content-Security-Policy')) {
                $headers->set('Content-Security-Policy', $this->buildCspHeader($nonce));
            }
        }

        return $response;
    }

    private function buildCspHeader(string $nonce): string
    {
        $hotOrigins = $this->resolveViteHotOrigins();

        // Build standar Alpine.js v3 memerlukan 'unsafe-eval' untuk evaluasi ekspresi direktif,
        // sedangkan 'unsafe-inline' pada script-src ditiadakan penuh menggunakan nonce kriptografis.
        $configuredScriptSrc = array_values(array_filter(
            $this->normalizeSources(config('security.csp.script_src', ['https://www.instagram.com'])),
            static fn (string $source): bool => strtolower($source) !== "'unsafe-inline'"
        ));

        $scriptSrc = array_merge([
            "'self'",
            "'nonce-{$nonce}'",
            "'unsafe-eval'",
        ], $configuredScriptSrc);

        $styleSrc = $this->normalizeSources(config('security.csp.style_src', [
            "'self'",
            "'unsafe-inline'",
            'https://fonts.googleapis.com',
        ]));

        $fontSrc = $this->normalizeSources(config('security.csp.font_src', [
            "'self'",
            'data:',
            'https://fonts.gstatic.com',
        ]));

        $imgSrc = $this->normalizeSources(config('security.csp.img_src', [
            "'self'",
            'data:',
            'blob:',
            'https://i.ytimg.com',
            'https://i.vimeocdn.com',
        ]));

        $frameSrc = $this->normalizeSources(config('security.csp.frame_src', [
            "'self'",
            'https://www.youtube-nocookie.com',
            'https://www.youtube.com',
            'https://player.vimeo.com',
            'https://www.instagram.com',
        ]));

        $connectSrc = $this->normalizeSources(config('security.csp.connect_src', [
            "'self'",
        ]));

        $mediaSrc = $this->normalizeSources(config('security.csp.media_src', [
            "'self'",
        ]));

        $workerSrc = $this->normalizeSources(config('security.csp.worker_src', [
            "'self'",
            'blob:',
        ]));

        if ($hotOrigins !== null) {
            $scriptSrc[] = $hotOrigins['http'];
            $styleSrc[] = $hotOrigins['http'];
            $connectSrc[] = $hotOrigins['http'];
            $connectSrc[] = $hotOrigins['ws'];
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            'script-src '.implode(' ', array_unique($scriptSrc)),
            'style-src '.implode(' ', array_unique($styleSrc)),
            'font-src '.implode(' ', array_unique($fontSrc)),
            'img-src '.implode(' ', array_unique($imgSrc)),
            'frame-src '.implode(' ', array_unique($frameSrc)),
            'connect-src '.implode(' ', array_unique($connectSrc)),
            'media-src '.implode(' ', array_unique($mediaSrc)),
            'worker-src '.implode(' ', array_unique($workerSrc)),
        ];

        return implode('; ', $directives);
    }

    /**
     * @return list<string>
     */
    private function normalizeSources(mixed $sources): array
    {
        if (! is_array($sources)) {
            return ["'self'"];
        }

        $normalized = [];
        foreach ($sources as $source) {
            if (is_string($source) && trim($source) !== '') {
                $normalized[] = trim($source);
            }
        }

        return $normalized !== [] ? $normalized : ["'self'"];
    }

    /**
     * Izinkan origin Vite HMR hanya ketika server pengembangan lokal aktif (public/hot ada).
     *
     * @return array{http: string, ws: string}|null
     */
    private function resolveViteHotOrigins(): ?array
    {
        if (! Vite::isRunningHot()) {
            return null;
        }

        $hotFile = Vite::hotFile();
        if (! is_file($hotFile)) {
            return null;
        }

        $raw = trim((string) @file_get_contents($hotFile));
        if ($raw === '') {
            return null;
        }

        $parts = parse_url($raw);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $wsScheme = $scheme === 'https' ? 'wss' : 'ws';

        return [
            'http' => "{$scheme}://{$host}{$port}",
            'ws' => "{$wsScheme}://{$host}{$port}",
        ];
    }
}
