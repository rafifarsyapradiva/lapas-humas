<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SocialLink;
use App\Models\User;
use Database\Seeders\SocialLinkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminSocialLinkCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_all_social_link_routes(): void
    {
        $this->seed(SocialLinkSeeder::class);
        $socialLink = SocialLink::query()->firstOrFail();

        $this->get(route('admin.social-links.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.social-links.create'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.social-links.store'), [])->assertRedirect(route('admin.login'));
        $this->get(route('admin.social-links.edit', $socialLink))->assertRedirect(route('admin.login'));
        $this->put(route('admin.social-links.update', $socialLink), [])->assertRedirect(route('admin.login'));
        $this->patch(route('admin.social-links.toggle', $socialLink))->assertRedirect(route('admin.login'));
        $this->delete(route('admin.social-links.destroy', $socialLink))->assertRedirect(route('admin.login'));
    }

    public function test_seeder_is_idempotent_and_threads_starts_inactive_hidden_from_public(): void
    {
        $this->seed(SocialLinkSeeder::class);
        $this->seed(SocialLinkSeeder::class);

        $this->assertSame(5, SocialLink::query()->count());
        $this->assertDatabaseHas('social_links', [
            'platform' => 'threads',
            'url' => null,
            'is_active' => false,
            'sort_order' => 3,
        ]);

        $publicResponse = $this->get(route('home'));
        $publicResponse->assertOk();
        $publicResponse->assertSee('https://www.instagram.com/lapasperempuansemarang/', false);
        $publicResponse->assertSee('https://www.tiktok.com/@lppsemarang', false);
        $publicResponse->assertSee('https://twitter.com/LPP_Semarang', false);
        $publicResponse->assertSee('https://www.youtube.com/channel/UCelFb0lzKkQhuFRzvQooCdA', false);
        $publicResponse->assertDontSee('Threads', false);
    }

    public function test_admin_crud_workflow_and_cache_invalidation(): void
    {
        $admin = User::factory()->create();
        $this->seed(SocialLinkSeeder::class);

        // Warm cache
        $this->get(route('home'))->assertOk();
        $this->assertTrue(Cache::has(SocialLink::CACHE_KEY));

        // Index menampilkan seluruh 5 item termasuk catatan Threads belum diverifikasi
        $indexResponse = $this->actingAs($admin)->get(route('admin.social-links.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('URL Threads belum diverifikasi admin', false);

        // Create platform uji
        $createResponse = $this->actingAs($admin)->post(route('admin.social-links.store'), [
            'platform' => 'facebook',
            'label' => 'Facebook Resmi Uji',
            'handle' => 'Lapas Perempuan Semarang',
            'url' => 'https://www.facebook.com/lapasperempuansemarang',
            'is_active' => '1',
            'sort_order' => 6,
        ]);

        $createResponse->assertRedirect(route('admin.social-links.index'));
        $createResponse->assertSessionHas('success');

        $created = SocialLink::query()->where('platform', 'facebook')->firstOrFail();

        // Cache harus ter-refresh & tampil di publik
        $afterCreate = $this->get(route('home'));
        $afterCreate->assertOk();
        $afterCreate->assertSee('https://www.facebook.com/lapasperempuansemarang', false);
        $afterCreate->assertSee('Facebook Resmi Uji', false);

        // Update URL & label
        $updateResponse = $this->actingAs($admin)->put(route('admin.social-links.update', $created), [
            'platform' => 'facebook',
            'label' => 'Facebook LPP Semarang',
            'handle' => 'LPP Semarang Official',
            'url' => 'https://www.facebook.com/lppsemarangofficial',
            'is_active' => '1',
            'sort_order' => 2,
        ]);

        $updateResponse->assertRedirect(route('admin.social-links.index'));
        $afterUpdate = $this->get(route('home'));
        $afterUpdate->assertOk();
        $afterUpdate->assertSee('https://www.facebook.com/lppsemarangofficial', false);
        $afterUpdate->assertDontSee('https://www.facebook.com/lapasperempuansemarang', false);

        // Toggle nonaktif -> hilang dari publik
        $toggleResponse = $this->actingAs($admin)->patch(route('admin.social-links.toggle', $created));
        $toggleResponse->assertRedirect(route('admin.social-links.index'));

        $afterToggleOff = $this->get(route('home'));
        $afterToggleOff->assertOk();
        $afterToggleOff->assertDontSee('https://www.facebook.com/lppsemarangofficial', false);

        // Delete data uji -> hilang permanen
        $deleteResponse = $this->actingAs($admin)->delete(route('admin.social-links.destroy', $created));
        $deleteResponse->assertRedirect(route('admin.social-links.index'));
        $this->assertDatabaseMissing('social_links', ['id' => $created->id]);
    }

    public function test_validation_rejects_javascript_xss_and_activating_with_empty_url(): void
    {
        $admin = User::factory()->create();
        $this->seed(SocialLinkSeeder::class);

        $xssAttempt = $this->actingAs($admin)
            ->from(route('admin.social-links.create'))
            ->post(route('admin.social-links.store'), [
                'platform' => 'website',
                'label' => 'Uji XSS',
                'handle' => '@uji',
                'url' => 'javascript:alert(1)',
                'is_active' => '1',
                'sort_order' => 10,
            ]);

        $xssAttempt->assertRedirect(route('admin.social-links.create'));
        $xssAttempt->assertSessionHasErrors('url');

        $emptyActiveUrlAttempt = $this->actingAs($admin)
            ->from(route('admin.social-links.create'))
            ->post(route('admin.social-links.store'), [
                'platform' => 'threads',
                'label' => 'Threads Aktif Tanpa URL',
                'handle' => '@lpp',
                'url' => '',
                'is_active' => '1',
                'sort_order' => 10,
            ]);

        $emptyActiveUrlAttempt->assertRedirect(route('admin.social-links.create'));
        $emptyActiveUrlAttempt->assertSessionHasErrors('url');

        // Toggle langsung pada Threads yang URL-nya null harus ditolak dan diarahkan ke form edit
        $threads = SocialLink::query()->where('platform', 'threads')->firstOrFail();
        $toggleThreads = $this->actingAs($admin)->patch(route('admin.social-links.toggle', $threads));
        $toggleThreads->assertRedirect(route('admin.social-links.edit', $threads));
        $toggleThreads->assertSessionHas('warning');
        $this->assertFalse($threads->fresh()->is_active);
    }

    public function test_public_pages_do_not_throw_500_when_social_links_table_is_missing(): void
    {
        SocialLink::clearPublicCache();
        Schema::dropIfExists('social_links');

        $response = $this->get(route('home'));
        $response->assertOk();
    }
}
