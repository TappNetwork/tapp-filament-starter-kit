<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\seed;

test('both panels use the brand theme', function (): void {
    seed(RoleSeeder::class);

    $app = Filament::getPanel('app');
    $admin = Filament::getPanel('admin');

    expect($app->getColors()['primary'][600])->toBe('#2766DD')
        ->and($admin->getColors()['primary'][600])->toBe('#2766DD')
        ->and($app->getFontFamily())->toBe('Montserrat')
        ->and($admin->getMonoFontFamily())->toBe('IBM Plex Mono')
        ->and($app->getViteTheme())->toBe('resources/css/filament/theme.css')
        ->and($admin->getViteTheme())->toBe('resources/css/filament/theme.css');

    get('/app/login')->assertOk()->assertSeeHtml('Montserrat')->assertSeeHtml('IBM Plex Sans')->assertSeeHtml('#F9FBFE')->assertSeeHtml('#131F25');

    actingAs(User::factory()->admin()->create());

    get('/admin')->assertOk()->assertSeeHtml('Montserrat')->assertSeeHtml('--tapp-radius-control: 10px;');
});
