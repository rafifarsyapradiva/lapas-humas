<?php

use App\Services\PublicResponsiveImageService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('public:warm-media', function (PublicResponsiveImageService $service) {
    $result = $service->warmAllVariants();
    $this->info("Varian WebP responsif siap: {$result['processed']} berkas dipindai, {$result['variants_created']} varian aktif.");
})->purpose('Pra-bangun varian WebP responsif & manifest srcset untuk tampilan publik');
