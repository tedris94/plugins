<?php
/**
 * CLI: remove bundled mPDF fonts that this plugin does not register (saves ~70–120 MB).
 *
 * Run after `composer install` from the plugin root:
 *   php bin/prune-mpdf-fonts.php
 *
 * Keep set must match get_compact_font_mpdf_overrides() in educare-results-emailer-mpdf-addon.php
 *
 * @package Educare_Results_Emailer_MPDF_Addon
 */

$ttf_dir = dirname(__DIR__) . '/vendor/mpdf/mpdf/ttfonts';
if (!is_dir($ttf_dir)) {
    fwrite(STDERR, "ttfonts directory not found: {$ttf_dir}\n");
    exit(1);
}

$keep_basenames = [
    'DejaVuSansCondensed.ttf',
    'DejaVuSansCondensed-Bold.ttf',
    'DejaVuSansCondensed-Oblique.ttf',
    'DejaVuSansCondensed-BoldOblique.ttf',
    'DejaVuSans.ttf',
    'DejaVuSans-Bold.ttf',
    'DejaVuSans-Oblique.ttf',
    'DejaVuSans-BoldOblique.ttf',
    'DejaVuSerif.ttf',
    'DejaVuSerif-Bold.ttf',
    'DejaVuSerif-Italic.ttf',
    'DejaVuSerif-BoldItalic.ttf',
    'DejaVuSerifCondensed.ttf',
    'DejaVuSerifCondensed-Bold.ttf',
    'DejaVuSerifCondensed-Italic.ttf',
    'DejaVuSerifCondensed-BoldItalic.ttf',
    'DejaVuSansMono.ttf',
    'DejaVuSansMono-Bold.ttf',
    'DejaVuSansMono-Oblique.ttf',
    'DejaVuSansMono-BoldOblique.ttf',
    'FreeSans.ttf',
    'FreeSansBold.ttf',
    'FreeSansOblique.ttf',
    'FreeSansBoldOblique.ttf',
    'XB Riyaz.ttf',
    'XB RiyazBd.ttf',
    'XB RiyazIt.ttf',
    'XB RiyazBdIt.ttf',
    'ocrb10.ttf',
];

$keep = array_fill_keys($keep_basenames, true);
$removed = 0;
$freed   = 0;

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($ttf_dir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST
);

foreach ($it as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile()) {
        continue;
    }
    $bn = $file->getBasename();
    $ext = strtolower($file->getExtension());
    if (!in_array($ext, ['ttf', 'otf', 'ttc'], true)) {
        continue;
    }
    if (isset($keep[$bn])) {
        continue;
    }
    $freed += $file->getSize();
    @unlink($file->getPathname());
    ++$removed;
}

printf("Removed %d font files; approx %0.1f MB freed.\n", $removed, $freed / 1048576);
exit(0);
