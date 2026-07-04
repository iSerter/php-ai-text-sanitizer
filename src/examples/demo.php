<?php
/**
 * Standalone demo for AITextSanitizer — no autoloader required.
 *
 * Run it with:  php src/examples/demo.php
 */

declare(strict_types=1);

use iSerter\AiTextSanitizer\AITextSanitizer;

// Minimal manual "autoload" so the demo runs from a bare checkout.
$dir = dirname(__DIR__);
foreach (['CharacterRegistry', 'Finding', 'DetectionResult', 'SanitizationResult', 'AITextSanitizer'] as $class) {
    require $dir . '/' . $class . '.php';
}

// A realistic AI paragraph seeded with hidden watermarks:
//   U+200B zero-width space, U+00A0 no-break space, U+202F narrow no-break
//   space, U+FEFF BOM, a tag character (U+E0041), a variation selector
//   (U+FE0F), and curly quotes + an em dash.
$dirty = "The\u{200B} model wrote this\u{00A0}sentence with a \u{201C}watermark\u{201D}"
    . "\u{202F}— hidden\u{E0041} in plain\u{FE0F} sight.\u{FEFF}";

$sanitizer = new AITextSanitizer([
    'normalize_smart_quotes' => true,
    'normalize_dashes'       => true,
]);

echo "=== Detection =====================================================\n";
$report = $sanitizer->detect($dirty);
echo $report->summary() . "\n\n";
foreach ($report->getFindings() as $finding) {
    printf(
        "  %-8s %-30s [%s] x%d at %s\n",
        $finding->notation(),
        $finding->name,
        $finding->category,
        $finding->count,
        implode(',', $finding->offsets)
    );
}

echo "\n=== Cleaning ======================================================\n";
$result = $sanitizer->clean($dirty);
printf("Modified : %s\n", $result->wasModified() ? 'yes' : 'no');
printf("Changed  : %d character(s)\n", $result->changedCount());
printf("Before   : %s\n", $dirty);
printf("After    : %s\n", $result->getText());

echo "\n=== One-liner =====================================================\n";
echo AITextSanitizer::clean_text($dirty) . "\n";
