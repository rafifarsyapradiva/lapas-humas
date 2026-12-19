<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicLandingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly PublicLandingService $landingService
    ) {}

    /**
     * Render halaman publik utama (Landing Page 100% dinamis, 8 section sesuai PRD Bagian 4).
     */
    public function index(): View
    {
        return view('public.home', $this->landingService->getLandingData());
    }

    /**
     * Endpoint JSON ringan untuk filter kategori album di landing page (FR-02).
     * Hanya mengembalikan album berstatus published DAN is_cleared_for_public = true.
     */
    public function albums(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'kategori' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9-]+$/'],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ], [
            'kategori.regex' => 'Format kategori kegiatan tidak valid.',
            'page.integer' => 'Nomor halaman harus berupa angka bulat.',
            'page.min' => 'Nomor halaman minimal 1.',
            'page.max' => 'Nomor halaman melebihi batas yang diizinkan.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parameter permintaan tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $categorySlug = is_string($validated['kategori'] ?? null) ? $validated['kategori'] : null;
        $page = isset($validated['page']) ? (int) $validated['page'] : 1;

        $payload = $this->landingService->getAlbumsForCategory(
            $categorySlug,
            PublicLandingService::INITIAL_ALBUMS_LIMIT,
            $page
        );

        return response()
            ->json($payload)
            ->header('Cache-Control', 'public, max-age=60');
    }
}
