# Educare Results Emailer - mPDF Addon Deployment Instructions

## Issue Fixed
This plugin was experiencing the following error:
```
PHP Fatal error: Trait "Mpdf\FpdiTrait" not found in /home/hypevjuq/bos.hyperiontechhub.com/vendor/mpdf/mpdf/src/Mpdf.php on line 28
```

## Solution Implemented
The plugin has been modified to use the WordPress root Composer autoloader instead of maintaining its own vendor directory. This ensures that mPDF and FPDI are loaded from the correct location.

## Deployment Steps

### 1. WordPress Root Dependencies
Ensure the following packages are installed in your WordPress root directory (`/bos.hyperiontechhub.com`):

```bash
cd /bos.hyperiontechhub.com
composer require mpdf/mpdf
composer require setasign/fpdi
```

### 2. Plugin Files
Upload the updated plugin files to your server:
- `educare-results-emailer-mpdf-addon.php` (modified)
- `composer.json` (updated)
- Do NOT upload the `vendor/` directory from the plugin (it should be removed)

### 3. Verify Installation
The plugin will now:
1. Look for the WordPress root autoloader at `/bos.hyperiontechhub.com/vendor/autoload.php`
2. Check that both `Mpdf\Mpdf` class and `Mpdf\FpdiTrait` are available
3. Log detailed error messages if dependencies are missing

### 4. Check Logs
Monitor your error logs for messages starting with "mPDF Addon:" to verify the plugin is loading correctly.

## Changes Made

### Modified Files:
- `educare-results-emailer-mpdf-addon.php`:
  - Updated `load_composer_autoloader()` method to prioritize WordPress root autoloader
  - Added FPDI trait verification
  - Simplified autoloader loading logic
  - Removed plugin-specific vendor directory handling

- `composer.json`:
  - Removed `mpdf/mpdf` and `setasign/fpdi` from plugin requirements
  - Updated description to clarify dependency requirements
  - Dependencies now managed at WordPress root level

### Removed:
- Plugin's `vendor/` directory (to avoid conflicts)

## Verification
After deployment, the error log should show:
```
[DATE] mPDF Addon: WordPress root Composer autoloader loaded from: /path/to/wordpress/vendor/autoload.php
[DATE] mPDF Addon: mPDF and FPDI successfully loaded via WordPress root autoloader
```

Instead of:
```
[DATE] PHP Fatal error: Trait "Mpdf\FpdiTrait" not found
```
