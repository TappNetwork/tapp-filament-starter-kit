<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\BrandTokens;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BrandTokens::class, fn (): BrandTokens => new BrandTokens(
            resource_path('brand/brand.json'),
        ));
    }
}
