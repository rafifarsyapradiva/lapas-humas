<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicVideoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VideoPageController extends Controller
{
    public function __construct(
        private readonly PublicVideoService $videoService
    ) {}

    /**
     * Halaman dedikasi Galeri Video Karya Publik (GET /video) dengan Video Unggulan, filter kategori & Facade Player (FR-05).
     */
    public function index(Request $request): View
    {
        $page = max(1, (int) $request->query('page', 1));

        $data = $this->videoService->getIndexData([
            'kategori' => $request->query('kategori'),
            'q' => $request->query('q'),
            'urut' => $request->query('urut'),
        ], $page);

        return view('public.video.index', $data);
    }
}
