<?php

declare(strict_types=1);

use App\Services\BrandTokens;
use Filament\Support\Colors\Color;

/**
 * @return array<string, mixed>
 */
function brandData(): array
{
    $data = json_decode((string) file_get_contents(resource_path('brand/brand.json')), true, 512, JSON_THROW_ON_ERROR);

    throw_unless(is_array($data), RuntimeException::class, 'Default brand file is invalid.');

    /** @var array<string, mixed> $data */
    return $data;
}

/**
 * @param  array<string, mixed>  $data
 */
function breakBrandFile(array &$data, string $case): string
{
    if ($case === 'tbd text') {
        $data['channels']['app']['color']['light']['text.primary'] = 'TBD';

        return 'light.text.primary must be a hex color';
    }

    if ($case === 'bad surface hex') {
        $data['channels']['app']['color']['dark']['background.base'] = '#12';

        return 'dark.background.base must be a hex color';
    }

    if ($case === 'missing color object') {
        $data['channels']['app']['color']['light'] = 'blue';

        return 'must be an object';
    }

    if ($case === 'heading font is not text') {
        $data['typography']['fonts']['heading']['family'] = 12;

        return 'must be a set value';
    }

    if ($case === 'unsafe heading font') {
        $data['typography']['fonts']['heading']['family'] = 'Plex; color: red';

        return 'unsafe family name';
    }

    if ($case === 'unsafe font fallback') {
        $data['typography']['fonts']['body']['fallback'] = 'system-ui;';

        return 'unsafe fallback';
    }

    if ($case === 'radius is not a whole number') {
        $data['channels']['app']['radius']['md'] = 10.5;

        return 'must be a whole number';
    }

    if ($case === 'negative radius') {
        $data['channels']['app']['radius']['md'] = -1;

        return 'radius md must be zero or greater';
    }

    if ($case === 'negative spacing') {
        $data['channels']['app']['spacing']['1'] = -4;

        return 'spacing 1 must be zero or greater';
    }

    if ($case === 'small tap target') {
        $data['channels']['app']['accessibility']['minTargetPx'] = 24;

        return 'at least 44px';
    }

    if ($case === 'type below the floor') {
        foreach ($data['channels']['app']['typography']['scale'] as $index => $step) {
            if ($step['token'] === '--ds-text-xs') {
                $data['channels']['app']['typography']['scale'][$index]['px'] = 10;
            }
        }

        return 'below the 12px floor';
    }

    if ($case === 'type size is not a number') {
        foreach ($data['channels']['app']['typography']['scale'] as $index => $step) {
            if ($step['token'] === '--ds-text-sm') {
                $data['channels']['app']['typography']['scale'][$index]['px'] = '14px';
            }
        }

        return 'must be a number of pixels';
    }

    if ($case === 'type scale entry is not an object') {
        array_unshift($data['channels']['app']['typography']['scale'], 'caption');

        return 'entries must be objects';
    }

    if ($case === 'missing body size') {
        $data['channels']['app']['typography']['scale'] = array_values(array_filter(
            $data['channels']['app']['typography']['scale'],
            fn (array $step): bool => $step['token'] !== '--ds-text-md',
        ));

        return 'missing --ds-text-md';
    }

    if ($case === 'unsafe shadow') {
        $data['channels']['app']['shadows']['light']['elev-1'] = '0 0 0 red; background: url(https://example.test)';

        return 'not a safe CSS value';
    }

    if ($case === 'unsafe shadow name') {
        $data['channels']['app']['shadows']['dark']['elev 1'] = '0 1px 3px #000000';

        return 'shadow name in dark is unsafe';
    }

    if ($case === 'missing section') {
        unset($data['channels']);

        return 'missing channels';
    }

    throw new RuntimeException("Unknown brand case [{$case}].");
}

/**
 * @param  array<string, mixed>  $data
 */
function writeBrandFile(array $data): string
{
    $path = tempnam(sys_get_temp_dir(), 'brand');

    file_put_contents((string) $path, json_encode($data, JSON_THROW_ON_ERROR));

    return (string) $path;
}

test('the default brand file sets Tapp colors, type, and spacing', function (): void {
    $tokens = new BrandTokens(resource_path('brand/brand.json'));
    $colors = $tokens->filamentColors();
    $css = $tokens->css();
    [$light, $dark] = explode('html.dark', $css, 2);

    expect($tokens->bodyFont())->toBe('Montserrat')
        ->and($tokens->monoFont())->toBe('IBM Plex Mono')
        ->and($colors['primary'][500])->toBe('#2766DD')
        ->and($colors['primary'][600])->toBe('#2766DD')
        ->and($colors['danger'][500])->toBe('#C10010')
        ->and($colors['danger'][600])->toBe('#C10010')
        ->and($colors['success'][600])->toBe('#00741A')
        ->and($colors['warning'][600])->toBe('#8A4E00')
        ->and($colors['info'][600])->toBe('#006E8A')
        ->and($colors['gray'][50])->toBe(Color::convertToOklch('#F9FBFE'))
        ->and($colors['gray'][950])->toBe(Color::convertToOklch('#05070D'))
        ->and($colors['primary'][400])->toStartWith('oklch(');

    $lightness = [];

    foreach ($colors['gray'] as $oklch) {
        preg_match('/oklch\(([0-9.]+)/', $oklch, $matches);
        $lightness[] = (float) $matches[1];
    }

    $previous = null;

    foreach ($lightness as $value) {
        if ($previous !== null) {
            expect($value)->toBeLessThan($previous);
        }

        $previous = $value;
    }

    expect($light)->toContain('#F9FBFE')
        ->and($light)->toContain('#2766DD')
        ->and($light)->toContain('"IBM Plex Sans"')
        ->and($light)->toContain('--tapp-radius-control: 10px;')
        ->and($light)->toContain('--tapp-radius-card: 12px;')
        ->and($light)->toContain('--tapp-text-floor: 12px;')
        ->and($light)->toContain('--tapp-text-ui: 14px;')
        ->and($light)->toContain('--tapp-text-body: 16px;')
        ->and($light)->toContain('--tapp-tap-target: 44px;')
        ->and($light)->toContain('--tapp-space-0: 0px;')
        ->and($light)->toContain('--tapp-space-24: 96px;')
        ->and($light)->not->toContain('#131F25')
        ->and($dark)->toContain('#131F25')
        ->and($dark)->toContain('#1F2B31')
        ->and($dark)->toContain(Color::convertToOklch('#346FE4'))
        ->and($dark)->toContain(Color::convertToOklch('#D63B44'));
});

test('a replacement brand file changes the primary color and the page background', function (): void {
    $data = brandData();
    $data['channels']['app']['brand']['fill'] = '#112233';
    $data['channels']['app']['color']['light']['background.base'] = '#ABCDEF';
    $data['channels']['app']['color']['dark']['background.base'] = '#101010';

    $tokens = new BrandTokens(writeBrandFile($data));
    $css = $tokens->css();
    [$light, $dark] = explode('html.dark', $css, 2);

    expect($tokens->filamentColors()['primary'][600])->toBe('#112233')
        ->and($light)->toContain('#ABCDEF')
        ->and($dark)->toContain('#101010');
});

test('a missing brand file is rejected', function (): void {
    expect(fn (): BrandTokens => new BrandTokens(sys_get_temp_dir().'/missing-brand.json'))
        ->toThrow(InvalidArgumentException::class, 'could not be read');
});

test('an empty brand file is rejected', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'brand');
    file_put_contents((string) $path, '');

    expect(fn (): BrandTokens => new BrandTokens((string) $path))
        ->toThrow(InvalidArgumentException::class, 'could not be read');
});

test('brand json that is not an object is rejected', function (string $json, string $message): void {
    $path = tempnam(sys_get_temp_dir(), 'brand');
    file_put_contents((string) $path, $json);

    expect(fn (): BrandTokens => new BrandTokens((string) $path))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'broken json' => ['{', 'not valid JSON'],
    'a string' => ['"hello"', 'must be a JSON object'],
    'a list' => ['[]', 'must be a JSON object'],
]);

test('brand values that are missing or unsafe are rejected', function (string $case): void {
    $data = brandData();
    $message = breakBrandFile($data, $case);
    $tokens = new BrandTokens(writeBrandFile($data));

    expect(fn (): string => $tokens->css())
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'tbd text',
    'bad surface hex',
    'missing color object',
    'heading font is not text',
    'unsafe heading font',
    'unsafe font fallback',
    'radius is not a whole number',
    'negative radius',
    'negative spacing',
    'small tap target',
    'type below the floor',
    'type size is not a number',
    'type scale entry is not an object',
    'missing body size',
    'unsafe shadow',
    'unsafe shadow name',
    'missing section',
]);

test('a brand fill that is not hex is rejected', function (): void {
    $data = brandData();
    $data['channels']['app']['brand']['fill'] = 'blue';

    $tokens = new BrandTokens(writeBrandFile($data));

    expect(fn (): array => $tokens->filamentColors())
        ->toThrow(InvalidArgumentException::class, 'must be a hex color');
});

test('a status color that is still TBD is rejected', function (): void {
    $data = brandData();
    $data['channels']['app']['status']['danger']['light'] = 'TBD';

    $tokens = new BrandTokens(writeBrandFile($data));

    expect(fn (): array => $tokens->filamentColors())
        ->toThrow(InvalidArgumentException::class, 'danger.light must be a hex color');
});
