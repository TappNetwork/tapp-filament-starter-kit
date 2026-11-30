<?php

declare(strict_types=1);

namespace App\Services;

use Filament\Support\Colors\Color;
use InvalidArgumentException;
use JsonException;

/**
 * Reads a client brand.json file and turns it into Filament colors and CSS variables.
 */
final readonly class BrandTokens
{
    private const array SHADES = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

    private const array SPACING_KEYS = ['0', '1', '2', '3', '4', '5', '6', '8', '10', '12', '16', '20', '24'];

    /** @var array<string, mixed> */
    private array $data;

    public function __construct(private string $path)
    {
        $this->data = $this->load($this->path);
    }

    public function bodyFont(): string
    {
        return $this->fontFamily('body');
    }

    public function monoFont(): string
    {
        return $this->fontFamily('mono');
    }

    /**
     * Palettes for Filament's primary, danger, success, warning, info, and gray colors.
     * Shades 500 and 600 are the token color, which is the pair Filament uses for solid buttons.
     *
     * @return array{
     *     primary: array<int, string>,
     *     danger: array<int, string>,
     *     success: array<int, string>,
     *     warning: array<int, string>,
     *     info: array<int, string>,
     *     gray: array<int, string>,
     * }
     */
    public function filamentColors(): array
    {
        return [
            'primary' => $this->palette($this->hex(['channels', 'app', 'brand', 'fill'])),
            'danger' => $this->palette($this->status('danger', 'light')),
            'success' => $this->palette($this->status('success', 'light')),
            'warning' => $this->palette($this->status('warning', 'light')),
            'info' => $this->palette($this->status('info', 'light')),
            'gray' => $this->grayRamp(dark: false),
        ];
    }

    /**
     * CSS custom properties for light mode (:root) and dark mode (html.dark).
     */
    public function css(): string
    {
        return ":root {\n".$this->declarations($this->customProperties(dark: false))."}\n\nhtml.dark {\n".$this->declarations($this->customProperties(dark: true))."}\n";
    }

    /**
     * @return array<string, mixed>
     */
    private function load(string $path): array
    {
        throw_unless(is_file($path), InvalidArgumentException::class, "Brand file [{$path}] could not be read.");

        $contents = file_get_contents($path);

        throw_if($contents === false || $contents === '', InvalidArgumentException::class, "Brand file [{$path}] could not be read.");

        try {
            $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new InvalidArgumentException('Brand file is not valid JSON.', $jsonException->getCode(), previous: $jsonException);
        }

        throw_if(! is_array($decoded) || array_is_list($decoded), InvalidArgumentException::class, 'Brand file must be a JSON object.');

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * @param  list<string>  $segments
     */
    private function stringAt(array $segments): string
    {
        $value = $this->valueAt($segments);

        if (! is_string($value) || $value === '' || $value === 'TBD') {
            throw new InvalidArgumentException('Brand file '.implode('.', $segments).' must be a set value.');
        }

        return $value;
    }

    /**
     * @param  list<string>  $segments
     */
    private function intAt(array $segments): int
    {
        $value = $this->valueAt($segments);

        if (! is_int($value)) {
            throw new InvalidArgumentException('Brand file '.implode('.', $segments).' must be a whole number.');
        }

        return $value;
    }

    /**
     * @param  list<string>  $segments
     * @return array<mixed>
     */
    private function arrayAt(array $segments): array
    {
        $value = $this->valueAt($segments);

        if (! is_array($value)) {
            throw new InvalidArgumentException('Brand file '.implode('.', $segments).' must be an object.');
        }

        return $value;
    }

    /**
     * @param  list<string>  $segments
     */
    private function valueAt(array $segments): mixed
    {
        $value = $this->data;
        $path = [];

        foreach ($segments as $segment) {
            $path[] = $segment;

            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                throw new InvalidArgumentException('Brand file is missing '.implode('.', $path).'.');
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * @param  list<string>  $segments
     */
    private function hex(array $segments): string
    {
        $value = $this->stringAt($segments);

        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $value) !== 1) {
            throw new InvalidArgumentException('Brand file '.implode('.', $segments).' must be a hex color.');
        }

        return $value;
    }

    private function role(string $mode, string $name): string
    {
        $colors = $this->arrayAt(['channels', 'app', 'color', $mode]);
        $value = $colors[$name] ?? null;

        throw_if(! is_string($value) || preg_match('/^#[0-9A-Fa-f]{6}$/', $value) !== 1, InvalidArgumentException::class, "Brand color {$mode}.{$name} must be a hex color.");

        return $value;
    }

    private function status(string $name, string $key): string
    {
        $status = $this->arrayAt(['channels', 'app', 'status', $name]);
        $value = $status[$key] ?? null;

        throw_if(! is_string($value) || preg_match('/^#[0-9A-Fa-f]{6}$/', $value) !== 1, InvalidArgumentException::class, "Brand status {$name}.{$key} must be a hex color.");

        return $value;
    }

    private function fontFamily(string $role): string
    {
        $value = $this->stringAt(['typography', 'fonts', $role, 'family']);

        throw_if(preg_match('/^[\p{L}\p{N} ._-]+$/u', $value) !== 1, InvalidArgumentException::class, "Brand font {$role} has an unsafe family name.");

        return $value;
    }

    private function fontFallback(string $role): string
    {
        $value = $this->stringAt(['typography', 'fonts', $role, 'fallback']);

        throw_if(preg_match('/^[\p{L}\p{N} ._,-]+$/u', $value) !== 1, InvalidArgumentException::class, "Brand font {$role} has an unsafe fallback.");

        return $value;
    }

    private function radius(string $name): int
    {
        $value = $this->intAt(['channels', 'app', 'radius', $name]);

        throw_if($value < 0, InvalidArgumentException::class, "Brand radius {$name} must be zero or greater.");

        return $value;
    }

    /**
     * Numeric JSON keys are stored as integers.
     *
     * @return array<int, int>
     */
    private function spacingScale(): array
    {
        $scale = [];

        foreach (self::SPACING_KEYS as $key) {
            $value = $this->intAt(['channels', 'app', 'spacing', $key]);

            throw_if($value < 0, InvalidArgumentException::class, "Brand spacing {$key} must be zero or greater.");

            $scale[$key] = $value;
        }

        return $scale;
    }

    private function tapTarget(): int
    {
        $value = $this->intAt(['channels', 'app', 'accessibility', 'minTargetPx']);

        throw_if($value < 44, InvalidArgumentException::class, 'Brand tap target must be at least 44px.');

        return $value;
    }

    private function typePx(string $token): int
    {
        $scale = $this->arrayAt(['channels', 'app', 'typography', 'scale']);

        foreach ($scale as $step) {
            throw_unless(is_array($step), InvalidArgumentException::class, 'Brand type scale entries must be objects.');

            if (($step['token'] ?? null) !== $token) {
                continue;
            }

            $px = $step['px'] ?? null;

            throw_if(! is_int($px) && ! is_float($px), InvalidArgumentException::class, "Brand type {$token} must be a number of pixels.");

            throw_if($px < 12, InvalidArgumentException::class, "Brand type {$token} is below the 12px floor.");

            return (int) round($px);
        }

        throw new InvalidArgumentException("Brand type scale is missing {$token}.");
    }

    /**
     * @return array<string, string>
     */
    private function shadows(string $mode): array
    {
        $shadows = $this->arrayAt(['channels', 'app', 'shadows', $mode]);
        $safe = [];

        foreach ($shadows as $name => $value) {
            $shadowName = (string) $name;

            throw_if(preg_match('/^[a-z0-9-]+$/', $shadowName) !== 1, InvalidArgumentException::class, "Brand shadow name in {$mode} is unsafe.");

            throw_if(! is_string($value) || preg_match('/url\s*\(|expression\s*\(|[;{}<>\\\\\'"]/i', $value) === 1 || preg_match('/^[0-9a-zA-Z #%(),.\\/-]+$/', $value) !== 1, InvalidArgumentException::class, "Brand shadow {$mode}.{$shadowName} is not a safe CSS value.");

            $safe[$shadowName] = $value;
        }

        return $safe;
    }

    /**
     * @return array<int, string>
     */
    /**
     * Filament pairs shade 600 with shade 500 for a solid button.
     * Both shades use the token color so the button stays that color
     * when the generated hover shade is too light for white text.
     *
     * @return array<int, string>
     */
    private function palette(string $hex): array
    {
        $palette = Color::hex($hex);
        $palette[500] = $hex;
        $palette[600] = $hex;

        return $palette;
    }

    /**
     * @return array<int, string>
     */
    private function grayRamp(bool $dark): array
    {
        $anchors = $dark
            ? [
                50 => $this->role('dark', 'text.primary'),
                400 => $this->role('dark', 'text.secondary'),
                500 => $this->role('dark', 'border.control'),
                600 => $this->role('dark', 'border.subtle'),
                800 => $this->role('dark', 'background.subtle'),
                900 => $this->role('dark', 'background.raised'),
                950 => $this->role('dark', 'background.base'),
            ]
            : [
                50 => $this->role('light', 'background.base'),
                100 => $this->role('light', 'background.subtle'),
                200 => $this->role('light', 'border.subtle'),
                500 => $this->role('light', 'border.control'),
                600 => $this->role('light', 'text.secondary'),
                950 => $this->role('light', 'text.primary'),
            ];

        $parsed = [];

        foreach ($anchors as $shade => $hex) {
            $parsed[$shade] = $this->oklchParts(Color::convertToOklch($hex));
        }

        ksort($parsed);

        /** @var list<int> $keys */
        $keys = array_keys($parsed);
        $colors = [];

        foreach (self::SHADES as $shade) {
            if (isset($anchors[$shade])) {
                $colors[$shade] = Color::convertToOklch($anchors[$shade]);

                continue;
            }

            $lower = 50;
            $upper = 950;

            foreach ($keys as $key) {
                if ($key < $shade) {
                    $lower = $key;
                }

                if ($key > $shade) {
                    $upper = $key;

                    break;
                }
            }

            $t = ($shade - $lower) / ($upper - $lower);
            $from = $parsed[$lower];
            $to = $parsed[$upper];

            $colors[$shade] = sprintf(
                'oklch(%s %s %s)',
                $this->formatNumber($from[0] + (($to[0] - $from[0]) * $t)),
                $this->formatNumber($from[1] + (($to[1] - $from[1]) * $t)),
                $this->formatNumber($from[2] + (($to[2] - $from[2]) * $t)),
            );
        }

        return $colors;
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function oklchParts(string $oklch): array
    {
        $matched = sscanf($oklch, 'oklch(%f %f %f)');

        return [
            (float) ($matched[0] ?? 0),
            (float) ($matched[1] ?? 0),
            (float) ($matched[2] ?? 0),
        ];
    }

    private function formatNumber(float $number): string
    {
        return mb_rtrim(mb_rtrim(number_format(round($number, 3), 3, '.', ''), '0'), '.');
    }

    /**
     * @return array<string, string>
     */
    private function customProperties(bool $dark): array
    {
        $mode = $dark ? 'dark' : 'light';

        $properties = [
            'tapp-bg-base' => $this->role($mode, 'background.base'),
            'tapp-bg-raised' => $this->role($mode, 'background.raised'),
            'tapp-bg-subtle' => $this->role($mode, 'background.subtle'),
            'tapp-text-primary' => $this->role($mode, 'text.primary'),
            'tapp-text-secondary' => $this->role($mode, 'text.secondary'),
            'tapp-text-link' => $this->role($mode, 'text.link'),
            'tapp-text-on-brand' => $this->role($mode, 'text.onBrand'),
            'tapp-border-control' => $this->role($mode, 'border.control'),
            'tapp-border-subtle' => $this->role($mode, 'border.subtle'),
            'tapp-border-focus' => $this->role($mode, 'border.focus'),
            'tapp-fill-brand' => $this->role($mode, 'fill.brand'),
        ];

        foreach ($this->grayRamp($dark) as $shade => $color) {
            $properties['gray-'.$shade] = $color;
        }

        foreach ($this->shadows($mode) as $name => $value) {
            $properties['tapp-shadow-'.$name] = $value;
        }

        if ($dark) {
            $properties['primary-500'] = Color::convertToOklch($this->role('dark', 'border.focus'));
            $properties['primary-600'] = Color::convertToOklch($this->hex(['channels', 'app', 'brand', 'fillDark']));

            foreach (['danger', 'success', 'warning', 'info'] as $name) {
                $properties[$name.'-400'] = Color::convertToOklch($this->status($name, 'dark'));
                $properties[$name.'-600'] = Color::convertToOklch($this->status($name, 'solidDark'));
            }

            return $properties;
        }

        $properties['tapp-font-heading'] = '"'.$this->fontFamily('heading').'"';
        $properties['tapp-font-heading-fallback'] = $this->fontFallback('heading');
        $properties['tapp-font-body-fallback'] = $this->fontFallback('body');
        $properties['tapp-font-mono-fallback'] = $this->fontFallback('mono');
        $properties['tapp-radius-sm'] = $this->radius('sm').'px';
        $properties['tapp-radius-control'] = $this->radius('md').'px';
        $properties['tapp-radius-card'] = $this->radius('lg').'px';
        $properties['tapp-radius-pill'] = $this->radius('pill').'px';
        $properties['tapp-text-floor'] = $this->typePx('--ds-text-xs').'px';
        $properties['tapp-text-ui'] = $this->typePx('--ds-text-sm').'px';
        $properties['tapp-text-body'] = $this->typePx('--ds-text-md').'px';
        $properties['tapp-tap-target'] = $this->tapTarget().'px';

        foreach ($this->spacingScale() as $key => $pixels) {
            $properties['tapp-space-'.$key] = $pixels.'px';
        }

        return $properties;
    }

    /**
     * @param  array<string, string>  $properties
     */
    private function declarations(array $properties): string
    {
        $lines = [];

        foreach ($properties as $name => $value) {
            $lines[] = '    --'.$name.': '.$value.';';
        }

        return implode("\n", $lines)."\n";
    }
}
