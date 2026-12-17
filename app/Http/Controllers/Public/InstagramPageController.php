<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicInstagramService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstagramPageController extends Controller
{
    public function __construct(
        private readonly PublicInstagramService $instagramService
    ) {}

    /**
     * Halaman dedikasi Highlight Instagram Publik (GET /instagram) dengan filter tipe, pencarian & modal pratinjau (FR-04, FR-08).
     */
    public function index(Request $request): View
    {
        $data = $this->instagramService->getIndexData([
            'tipe' => $request->query('tipe'),
            'q' => $request->query('q'),
            'urut' => $request->query('urut'),
        ]);

        return view('public.instagram.index', $data);
    }
}
