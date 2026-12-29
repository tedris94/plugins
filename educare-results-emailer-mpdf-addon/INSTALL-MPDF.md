# mPDF installation (Educare Results Emailer mPDF Addon)

This plugin loads Composer dependencies from **`vendor/` inside this plugin folder first**, then falls back to **`{WordPress root}/vendor/autoload.php`**.

## Recommended: install inside the addon

```powershell
cd C:\wamp64\www\hmis.com\wp-content\plugins\educare-results-emailer-mpdf-addon
composer install --no-dev --prefer-dist
```

If you see **`curl error 28`** or Composer switches to **git clone** and hangs, the GitHub ZIP is large and your line is dropping bytes. Use one of the options below.

## Option A — Resumable download (best on slow / unstable internet)

From the **addon folder** (same directory as `composer.json`):

```powershell
powershell -ExecutionPolicy Bypass -File .\install-mpdf-resume.ps1
```

This script:

1. Runs `composer install --no-dev` so smaller packages are in `vendor/`.
2. Downloads **mPDF v8.2.6** with **`curl -C -`** (resume if interrupted).
3. Extracts into **`vendor/mpdf/mpdf`**.
4. Runs **`composer dump-autoload -o --no-dev`**.

You can stop and re-run the script; the ZIP download continues where it left off.

## Option B — Manual ZIP (browser download)

1. Download: [mPDF v8.2.6 source (zip)](https://github.com/mpdf/mpdf/archive/refs/tags/v8.2.6.zip)
2. Extract the folder **`mpdf-8.2.6`** and rename/move it to:

   `wp-content/plugins/educare-results-emailer-mpdf-addon/vendor/mpdf/mpdf`

   (So you have `vendor/mpdf/mpdf/src/Mpdf.php`.)

3. In the addon folder run:

   ```powershell
   composer dump-autoload -o --no-dev
   ```

## Composer “could not detect the root package version”

The addon’s `composer.json` includes **`"version": "1.0.7"`** so Composer should stop defaulting to `1.0.0`. If the message persists, run `composer self-update`.

## Requirements

- PHP **mbstring** and **gd** extensions (mPDF needs them).

## Alternative: WordPress root

```bash
cd /path/to/wordpress
composer require mpdf/mpdf setasign/fpdi
```

Then ensure `vendor/autoload.php` exists at the site root.

## Verify

Reload **Educare → mPDF Settings**. **mPDF Library** should show as available, and **Test mPDF Configuration** should work.
