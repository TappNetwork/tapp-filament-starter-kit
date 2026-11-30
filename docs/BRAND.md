# Swap a client's brand

New apps start with the Tapp look. The colors, type, spacing, and radius come from `resources/brand/brand.json`. That file is a copy of Tapp's default brand tokens (`tapp-default.brand.json` in the `client-app-mechanics` skill).

Both the app panel and the admin panel read this one file. Filament colors (primary, danger, success, warning, info, and gray) come from it. Dark mode, radius, and the control size come from CSS variables the same file produces.

## Replace the file

1. Get the client's `brand.json`. It uses the same shape as the file already in `resources/brand/brand.json`.
2. Replace `resources/brand/brand.json` with the client's file. Do not edit the default file by hand. Replace the whole file.
3. Rebuild the CSS so the self-hosted font files stay in the build:

```bash
bun run build
```

Reload the app panel (`/app`) and the admin panel (`/admin`). Check light mode and dark mode.

The theme reads these parts of the file:

| What you see | Where it lives in the file |
|---|---|
| Primary buttons | `channels.app.brand.fill` and `fillDark` |
| Page, card, text, links, borders | `channels.app.color.light` and `color.dark` |
| Status colors | `channels.app.status` |
| Body font | `typography.fonts.body` (Montserrat in the Tapp file) |
| Headings | `typography.fonts.heading` (IBM Plex Sans) |
| Numbers | `typography.fonts.mono` (IBM Plex Mono) |
| Control radius (10px) | `channels.app.radius.md` |
| Card radius (12px) | `channels.app.radius.lg` |
| Spacing step | `channels.app.spacing.1` (4px). This is the Tailwind spacing unit |
| Smallest text, UI text, input text | `channels.app.typography.scale` tokens `--ds-text-xs`, `--ds-text-sm`, `--ds-text-md` |
| Tap target | `channels.app.accessibility.minTargetPx` (at least 44) |

`text.disabled` and `background.scrim` are still `TBD` in the Tapp file. The theme does not use them. The accent color in `color.palette` stays out of the panels. One brand color is used for things people click.

A value the theme reads must be set. `TBD`, a missing key, a tap target under 44px, or text under 12px stops the app with an error instead of guessing.

## Fonts

IBM Plex Sans, IBM Plex Mono, and Montserrat ship in `resources/fonts/` under the SIL Open Font License (`resources/fonts/OFL.txt`). The panel loads them with Filament's local font API. If a client uses a different family, put the licensed web font files in `resources/fonts/`, add matching `@font-face` rules in `resources/css/filament/theme.css`, and set the family name in `brand.json`. Do not commit a font whose license does not allow it.
