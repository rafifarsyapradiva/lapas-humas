<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Services\AdminSiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function __construct(
        private readonly AdminSiteSettingService $adminSiteSettingService
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', $this->adminSiteSettingService->getEditorState());
    }

    public function update(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $uploadedFiles = [];
        foreach (array_keys(AdminSiteSettingService::IMAGE_SLOTS) as $slotField) {
            $file = $request->file($slotField);
            $uploadedFiles[$slotField] = $file instanceof UploadedFile ? $file : null;
        }

        $validated = $request->validated();
        $activeTab = is_string($validated['active_tab'] ?? null) ? $validated['active_tab'] : 'hero';

        $this->adminSiteSettingService->update($validated, $uploadedFiles);

        return redirect()
            ->route('admin.settings.edit')
            ->with('active_tab', $activeTab)
            ->with('success', 'Seluruh pengaturan situs berhasil disimpan dan cache halaman publik telah diperbarui.');
    }

    public function resetDefaults(Request $request): RedirectResponse
    {
        $allowedScopes = array_merge(['all'], array_keys(AdminSiteSettingService::HOME_SECTION_SCOPES));
        $validated = $request->validate([
            'scope' => ['nullable', 'string', Rule::in($allowedScopes)],
        ]);

        $scope = is_string($validated['scope'] ?? null) ? $validated['scope'] : 'all';

        if ($scope === 'all') {
            $this->adminSiteSettingService->resetTextToDefaults();

            return redirect()
                ->route('admin.settings.edit')
                ->with('active_tab', 'hero')
                ->with('success', 'Pengaturan teks berhasil dikembalikan ke nilai default. Gambar yang telah diunggah tetap dipertahankan.');
        }

        $label = $this->adminSiteSettingService->resetHomeSectionsToDefaults($scope);

        return redirect()
            ->route('admin.settings.edit')
            ->with('active_tab', 'home_sections')
            ->with('success', "Judul dan subjudul {$label} berhasil dikembalikan ke nilai default dan cache beranda telah diperbarui.");
    }
}
