# Customisations Directory

This folder is reserved for safe, version-controlled customisation assets for the WERP OJS platform.

## Purpose & Repository Structure

When code-level or asset-level customisations are created, store them in clearly organised subdirectories inside `customisations/` rather than editing OJS core files directly:

```text
customisations/
├── README.md
├── themes/          # Child themes (e.g., plugins/themes/werp-child-theme/)
├── css/             # Journal-specific stylesheets uploaded via OJS Appearance settings
├── templates/       # Smarty template overrides contained inside a child theme
└── plugins/         # Any custom or third-party OJS plugins maintained in-repo
```

## Current Verified Status

An inspection of the local OJS `3.5.0.6` installation (`C:\laragon\www\ojs`) confirmed:

- **No custom CSS files** are currently uploaded in `public/site/` or `public/journals/1/` and `public/journals/2/`.
- **No custom child theme or third-party theme** is installed in `plugins/themes/` (only the bundled `default` theme v1.0.0.0 is present).
- **No core OJS files have been modified** (all core files preserve their distribution timestamps, with only `config.inc.php` updated during installation).
- **Implemented customisations are database-stored theme and journal settings** configured through the OJS Admin/Manager UI (specifically for Journal 1 `werp-jsdai`: `baseColour = #168C8C` and `typography = notoSerif_notoSans`, plus journal metadata, navigation defaults, and enabled bundled plugins).


