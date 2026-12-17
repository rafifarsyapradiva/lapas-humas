<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Services\PublicAnalyticsService;
use App\Services\PublicGalleryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __construct(
        private readonly PublicGalleryService $galleryService,
        private readonly PublicAnalyticsService $analyticsService
    ) {}

    /**
     * Halaman Arsip Galeri Foto Publik (GET /galeri) dengan pencarian, filter kategori, urutan & pagination (FR-02, FR-07).
     */
    public function index(Request $request): View
    {
        $data = $this->galleryService->getArchiveData([
            'kategori' => $request->query('kategori'),
            'q' => $request->query('q'),
            'urut' => $request->query('urut'),
        ]);

        return view('public.gallery.index', $data);
    }

    /**
     * Halaman Detail Album Publik (GET /galeri/{slug}) dengan grid foto, Lightbox & pencatatan views_count (FR-03, Fase 2).
     */
    public function show(Request $request, string $slug): View
    {
        $data = $this->galleryService->getAlbumDetailData($slug);

        if (($data['album'] ?? null) instanceof Album) {
            $this->analyticsService->recordAlbumView($data['album'], $request);
        }

        return view('public.gallery.show', $data);
    }
}
