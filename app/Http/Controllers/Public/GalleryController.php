<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicGalleryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __construct(
        private readonly PublicGalleryService $galleryService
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
     * Halaman Detail Album Publik (GET /galeri/{slug}) dengan grid foto & Lightbox interaktif (FR-03).
     */
    public function show(string $slug): View
    {
        return view('public.gallery.show', $this->galleryService->getAlbumDetailData($slug));
    }
}
