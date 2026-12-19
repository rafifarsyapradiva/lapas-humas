<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\VideoEmbedService;
use Tests\TestCase;

class VideoEmbedServiceTest extends TestCase
{
    private VideoEmbedService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new VideoEmbedService;
    }

    public function test_it_normalizes_all_valid_youtube_url_variants_to_nocookie_embed(): void
    {
        $expected = 'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?rel=0';

        $variants = [
            'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'https://youtube.com/watch?v=aqz-KE-bpKQ&feature=share',
            'https://m.youtube.com/watch?v=aqz-KE-bpKQ',
            'https://youtu.be/aqz-KE-bpKQ',
            'https://youtu.be/aqz-KE-bpKQ?si=abcdef12345',
            'https://www.youtube.com/embed/aqz-KE-bpKQ',
            'https://youtube-nocookie.com/embed/aqz-KE-bpKQ',
            'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?rel=0',
            'https://www.youtube.com/shorts/aqz-KE-bpKQ',
            'https://www.youtube.com/live/aqz-KE-bpKQ',
        ];

        foreach ($variants as $url) {
            $normalized = $this->service->normalize($url);
            $this->assertSame($expected, $normalized, "Gagal menormalkan URL YouTube: {$url}");
            $this->assertTrue($this->service->isValid($url));
            $this->assertSame($expected, $this->service->normalize($normalized), 'Normalisasi harus idempoten.');
        }

        $inspection = $this->service->inspect('https://youtu.be/aqz-KE-bpKQ');
        $this->assertNotNull($inspection);
        $this->assertSame('youtube', $inspection['provider']);
        $this->assertSame('YouTube', $inspection['provider_label']);
        $this->assertSame('aqz-KE-bpKQ', $inspection['video_id']);
        $this->assertSame($expected, $inspection['embed_url']);
        $this->assertSame('https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg', $inspection['fallback_thumbnail_url']);
    }

    public function test_it_normalizes_all_valid_vimeo_url_variants_to_player_embed(): void
    {
        $expected = 'https://player.vimeo.com/video/76979871';

        $variants = [
            'https://vimeo.com/76979871',
            'https://www.vimeo.com/76979871',
            'https://player.vimeo.com/video/76979871',
            'https://vimeo.com/channels/staffpicks/76979871',
            'https://vimeo.com/manage/videos/76979871',
            'https://vimeo.com/76979871/abcdef1234',
        ];

        foreach ($variants as $url) {
            $normalized = $this->service->normalize($url);
            $this->assertSame($expected, $normalized, "Gagal menormalkan URL Vimeo: {$url}");
            $this->assertTrue($this->service->isValid($url));
            $this->assertSame($expected, $this->service->normalize($normalized), 'Normalisasi Vimeo harus idempoten.');
        }

        $inspection = $this->service->inspect('https://vimeo.com/76979871');
        $this->assertNotNull($inspection);
        $this->assertSame('vimeo', $inspection['provider']);
        $this->assertSame('Vimeo', $inspection['provider_label']);
        $this->assertSame('76979871', $inspection['video_id']);
        $this->assertSame('https://vimeo.com/76979871', $inspection['external_url']);
        $this->assertNull($inspection['fallback_thumbnail_url']);
    }

    public function test_it_normalizes_all_valid_instagram_url_variants_to_clean_embed(): void
    {
        $expectedReel = 'https://www.instagram.com/reel/DgcPzWSRdSU/embed/';

        $reelVariants = [
            'https://www.instagram.com/reel/DgcPzWSRdSU/',
            'https://instagram.com/reel/DgcPzWSRdSU/?igsh=MTI2abc123',
            'https://m.instagram.com/reel/DgcPzWSRdSU/',
            'https://www.instagram.com/reels/DgcPzWSRdSU/',
            'https://www.instagram.com/lapasperempuansemarang/reel/DgcPzWSRdSU/',
            'https://www.instagram.com/reel/DgcPzWSRdSU/embed/',
            'https://www.instagram.com/reel/DgcPzWSRdSU/embed/captioned/',
        ];

        foreach ($reelVariants as $url) {
            $normalized = $this->service->normalize($url);
            $this->assertSame($expectedReel, $normalized, "Gagal menormalkan URL Instagram Reel: {$url}");
            $this->assertTrue($this->service->isValid($url));
            $this->assertSame($expectedReel, $this->service->normalize($normalized), 'Normalisasi Instagram harus idempoten.');
        }

        $this->assertSame(
            'https://www.instagram.com/p/DgcPzWSRdSU/embed/',
            $this->service->normalize('https://www.instagram.com/p/DgcPzWSRdSU/')
        );

        $this->assertSame(
            'https://www.instagram.com/tv/DgcPzWSRdSU/embed/',
            $this->service->normalize('https://www.instagram.com/tv/DgcPzWSRdSU/')
        );

        $inspection = $this->service->inspect('https://www.instagram.com/reel/DgcPzWSRdSU/');
        $this->assertNotNull($inspection);
        $this->assertSame('instagram', $inspection['provider']);
        $this->assertSame('Instagram', $inspection['provider_label']);
        $this->assertSame('DgcPzWSRdSU', $inspection['video_id']);
        $this->assertSame($expectedReel, $inspection['embed_url']);
        $this->assertSame('https://www.instagram.com/reel/DgcPzWSRdSU/', $inspection['external_url']);
        $this->assertNull($inspection['fallback_thumbnail_url']);
        $this->assertSame('instagram', $this->service->detectProvider('https://www.instagram.com/reel/DgcPzWSRdSU/'));
        $this->assertNull($this->service->fallbackThumbnailUrl('https://www.instagram.com/reel/DgcPzWSRdSU/'));
    }

    public function test_it_rejects_xss_payloads_untrusted_domains_spoofed_hosts_and_invalid_ids(): void
    {
        $unsafeUrls = [
            null,
            '',
            '   ',
            'javascript:alert(1)',
            'JAVASCRIPT:alert(document.cookie)',
            'data:text/html,<script>alert(1)</script>',
            '<script>alert(1)</script>',
            'https://www.youtube.com/watch?v=aqz-KE-bpKQ"><script>alert(1)</script>',
            'https://evil.example.com/embed/aqz-KE-bpKQ',
            'https://youtube.com.evil.test/watch?v=aqz-KE-bpKQ',
            'https://fake-vimeo.com/76979871',
            'https://vimeo.com.attacker.id/76979871',
            'https://user:pass@www.youtube.com/watch?v=aqz-KE-bpKQ',
            'https://www.youtube.com:8443/watch?v=aqz-KE-bpKQ',
            'https://www.youtube.com/watch?v=short',
            'https://www.youtube.com/watch?v=too_long_youtube_id_123',
            'https://vimeo.com/not-a-number',
            'https://vimeo.com/12',
            'https://www.tiktok.com/@user/video/1234567890',
            'https://www.instagram.com/',
            'https://www.instagram.com/lapasperempuansemarang/',
            'https://www.instagram.com/stories/lapasperempuansemarang/1234567890/',
            'https://www.instagram.com/share/reel/DgcPzWSRdSU/',
            'https://instagram.com.evil.test/reel/DgcPzWSRdSU/',
            'https://user:pass@www.instagram.com/reel/DgcPzWSRdSU/',
            'https://www.instagram.com:8443/reel/DgcPzWSRdSU/',
            'https://www.instagram.com/reel/ab/',
            'https://www.instagram.com/reel/embed/',
            'https://www.instagram.com/reel/DgcPzWSRdSU/"><script>alert(1)</script>',
        ];

        foreach ($unsafeUrls as $unsafe) {
            $this->assertNull(
                $this->service->normalize($unsafe),
                'URL tidak aman seharusnya ditolak: '.var_export($unsafe, true)
            );
            $this->assertFalse($this->service->isValid($unsafe));
            $this->assertNull($this->service->inspect($unsafe));
            $this->assertNull($this->service->autoplayEmbedUrl($unsafe));
            $this->assertNull($this->service->externalUrl($unsafe));
        }
    }

    public function test_it_builds_safe_autoplay_embed_urls_for_facade_video_player(): void
    {
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?rel=0&autoplay=1',
            $this->service->autoplayEmbedUrl('https://www.youtube.com/watch?v=aqz-KE-bpKQ')
        );

        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?rel=0&autoplay=1',
            $this->service->autoplayEmbedUrl('https://youtu.be/aqz-KE-bpKQ')
        );

        $this->assertSame(
            'https://player.vimeo.com/video/76979871?autoplay=1',
            $this->service->autoplayEmbedUrl('https://vimeo.com/76979871')
        );

        $this->assertSame(
            'https://www.instagram.com/reel/DgcPzWSRdSU/embed/',
            $this->service->autoplayEmbedUrl('https://www.instagram.com/reel/DgcPzWSRdSU/')
        );

        $this->assertSame(
            'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            $this->service->externalUrl('https://youtu.be/aqz-KE-bpKQ')
        );

        $this->assertSame(
            'https://vimeo.com/76979871',
            $this->service->externalUrl('https://player.vimeo.com/video/76979871')
        );

        $this->assertSame(
            'https://www.instagram.com/reel/DgcPzWSRdSU/',
            $this->service->externalUrl('https://www.instagram.com/reel/DgcPzWSRdSU/embed/')
        );
    }
}
