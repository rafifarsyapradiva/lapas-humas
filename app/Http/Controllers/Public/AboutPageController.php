<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicAboutService;
use Illuminate\View\View;

class AboutPageController extends Controller
{
    public function __construct(
        private readonly PublicAboutService $aboutService
    ) {}

    /**
     * Halaman dedikasi Tentang Website, Etika Publikasi, Statistik & Kanal Resmi (GET /tentang).
     */
    public function index(): View
    {
        return view('public.about.index', $this->aboutService->getAboutData());
    }
}
