<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Services\BrandTokens;
use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

trait AppliesBrandTheme
{
    private function applyBrandTheme(Panel $panel): Panel
    {
        $tokens = resolve(BrandTokens::class);

        return $panel
            ->viteTheme('resources/css/filament/theme.css')
            ->font($tokens->bodyFont(), provider: LocalFontProvider::class)
            ->monoFont($tokens->monoFont(), provider: LocalFontProvider::class)
            ->colors($tokens->filamentColors())
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString('<style>'.$tokens->css().'</style>'),
            );
    }
}
