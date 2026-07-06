<?php

declare(strict_types=1);

namespace iSerter\AiTextSanitizer\Tests;

use iSerter\AiTextSanitizer\AITextSanitizer;
use iSerter\AiTextSanitizer\SanitizationResult;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AITextSanitizer::class)]
final class AITextSanitizerTest extends TestCase
{
    // ------------------------------------------------------------------ //
    //  Constructor / options                                              //
    // ------------------------------------------------------------------ //

    public function test_default_options_match_defaultOptions(): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertSame(AITextSanitizer::defaultOptions(), $sanitizer->defaultOptions());
    }

    public function test_unknown_option_throws_InvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown AITextSanitizer option(s): bogus');
        new AITextSanitizer(['bogus' => true]);
    }

    public function test_multiple_unknown_options_in_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('foo, bar');
        new AITextSanitizer(['foo' => true, 'bar' => false]);
    }

    public function test_clean_text_throws_exception_on_invalid_options(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AITextSanitizer::clean_text('text', ['invalid_opt' => true]);
    }

    public function test_option_override_applied(): void
    {
        $s1 = new AITextSanitizer();
        $s2 = new AITextSanitizer(['remove_zero_width' => false]);

        $dirty = "a\u{200B}b";
        self::assertSame('ab', $s1->sanitize($dirty));
        self::assertSame($dirty, $s2->sanitize($dirty));
    }

    // ------------------------------------------------------------------ //
    //  sanitize — empty / edge cases                                      //
    // ------------------------------------------------------------------ //

    public function test_sanitize_empty_string_returns_empty(): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertSame('', $sanitizer->sanitize(''));
    }

    public function test_sanitize_clean_text_passes_through(): void
    {
        $sanitizer = new AITextSanitizer();
        $text = 'Hello, world! This is clean text.';
        self::assertSame($text, $sanitizer->sanitize($text));
    }

    // ------------------------------------------------------------------ //
    //  sanitize — invisible / watermark removal                           //
    // ------------------------------------------------------------------ //

    /** @return iterable<string, array{string, string, string}> */
    public static function removalProvider(): iterable
    {
        yield 'zero width space' => ["a\u{200B}b", 'ab', 'remove_zero_width'];
        yield 'zero width non-joiner' => ["a\u{200C}b", 'ab', 'remove_zero_width'];
        yield 'zero width joiner' => ["a\u{200D}b", 'ab', 'remove_zero_width'];
        yield 'word joiner' => ["a\u{2060}b", 'ab', 'remove_zero_width'];
        yield 'BOM' => ["a\u{FEFF}b", 'ab', 'remove_zero_width'];

        yield 'ALM' => ["a\u{061C}b", 'ab', 'remove_bidi'];
        yield 'LRM' => ["a\u{200E}b", 'ab', 'remove_bidi'];
        yield 'RLM' => ["a\u{200F}b", 'ab', 'remove_bidi'];
        yield 'LRE' => ["a\u{202A}b", 'ab', 'remove_bidi'];
        yield 'RLE' => ["a\u{202B}b", 'ab', 'remove_bidi'];
        yield 'PDF' => ["a\u{202C}b", 'ab', 'remove_bidi'];
        yield 'LRO' => ["a\u{202D}b", 'ab', 'remove_bidi'];
        yield 'RLO' => ["a\u{202E}b", 'ab', 'remove_bidi'];
        yield 'LRI' => ["a\u{2066}b", 'ab', 'remove_bidi'];
        yield 'RLI' => ["a\u{2067}b", 'ab', 'remove_bidi'];
        yield 'FSI' => ["a\u{2068}b", 'ab', 'remove_bidi'];
        yield 'PDI' => ["a\u{2069}b", 'ab', 'remove_bidi'];

        yield 'function application' => ["a\u{2061}b", 'ab', 'remove_invisible_math'];
        yield 'invisible times' => ["a\u{2062}b", 'ab', 'remove_invisible_math'];
        yield 'invisible separator' => ["a\u{2063}b", 'ab', 'remove_invisible_math'];
        yield 'invisible plus' => ["a\u{2064}b", 'ab', 'remove_invisible_math'];

        yield 'variation selector-16' => ["a\u{FE0F}b", 'ab', 'remove_variation_selectors'];

        yield 'tag A' => ["a\u{E0041}b", 'ab', 'remove_tag_chars'];
        yield 'language tag' => ["a\u{E0001}b", 'ab', 'remove_tag_chars'];

        yield 'soft hyphen' => ["a\u{00AD}b", 'ab', 'remove_format_chars'];
        yield 'CGJ' => ["a\u{034F}b", 'ab', 'remove_format_chars'];

        yield 'braille blank' => ["a\u{2800}b", 'ab', 'remove_braille_blank'];

        yield 'control NUL' => ["a\x00b", 'ab', 'strip_control'];
        yield 'control BEL' => ["a\x07b", 'ab', 'strip_control'];
        yield 'control DEL' => ["a\x7Fb", 'ab', 'strip_control'];
    }

    #[DataProvider('removalProvider')]
    public function test_sanitize_removes_invisible_characters(string $dirty, string $clean, string $option): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertSame($clean, $sanitizer->sanitize($dirty));

        // Verify disabling the option preserves the character.
        $sanitizerOff = new AITextSanitizer([$option => false]);
        self::assertSame($dirty, $sanitizerOff->sanitize($dirty));
    }

    public function test_sanitize_preserves_tab_lf_cr_when_stripping_controls(): void
    {
        $sanitizer = new AITextSanitizer();
        $text = "a\tb\nc\rd";
        self::assertSame($text, $sanitizer->sanitize($text));
    }

    // ------------------------------------------------------------------ //
    //  sanitize — space normalization                                     //
    // ------------------------------------------------------------------ //

    /** @return iterable<string, array{string, string}> */
    public static function spaceNormalizationProvider(): iterable
    {
        yield 'NBSP' => ["a\u{00A0}b", 'a b'];
        yield 'ogham' => ["a\u{1680}b", 'a b'];
        yield 'en quad' => ["a\u{2000}b", 'a b'];
        yield 'em quad' => ["a\u{2001}b", 'a b'];
        yield 'en space' => ["a\u{2002}b", 'a b'];
        yield 'em space' => ["a\u{2003}b", 'a b'];
        yield 'three-per-em' => ["a\u{2004}b", 'a b'];
        yield 'four-per-em' => ["a\u{2005}b", 'a b'];
        yield 'six-per-em' => ["a\u{2006}b", 'a b'];
        yield 'figure space' => ["a\u{2007}b", 'a b'];
        yield 'punctuation space' => ["a\u{2008}b", 'a b'];
        yield 'thin space' => ["a\u{2009}b", 'a b'];
        yield 'hair space' => ["a\u{200A}b", 'a b'];
        yield 'narrow NBSP' => ["a\u{202F}b", 'a b'];
        yield 'medium math space' => ["a\u{205F}b", 'a b'];
        yield 'ideographic space' => ["a\u{3000}b", 'a b'];
    }

    #[DataProvider('spaceNormalizationProvider')]
    public function test_sanitize_normalizes_unusual_spaces_to_regular_space(string $dirty, string $expected): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertSame($expected, $sanitizer->sanitize($dirty));
    }

    // ------------------------------------------------------------------ //
    //  sanitize — line separator normalization                            //
    // ------------------------------------------------------------------ //

    public function test_sanitize_normalizes_line_separator(): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertSame("a\nb", $sanitizer->sanitize("a\u{2028}b"));
    }

    public function test_sanitize_normalizes_paragraph_separator(): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertSame("a\n\nb", $sanitizer->sanitize("a\u{2029}b"));
    }

    // ------------------------------------------------------------------ //
    //  sanitize — typographic normalization (opt-in)                      //
    // ------------------------------------------------------------------ //

    public function test_sanitize_normalizes_smart_quotes_when_enabled(): void
    {
        $sanitizer = new AITextSanitizer(['normalize_smart_quotes' => true]);
        $text = "\u{201C}hello\u{201D} \u{2018}world\u{2019} \u{00AB}foo\u{00BB}";
        self::assertSame('"hello" \'world\' "foo"', $sanitizer->sanitize($text));
    }

    public function test_sanitize_does_not_normalize_smart_quotes_by_default(): void
    {
        $sanitizer = new AITextSanitizer();
        $text = "\u{201C}hello\u{201D}";
        self::assertSame($text, $sanitizer->sanitize($text));
    }

    public function test_sanitize_normalizes_dashes_when_enabled(): void
    {
        $sanitizer = new AITextSanitizer(['normalize_dashes' => true]);
        $text = "\u{2013}en\u{2014}em\u{2012}figure\u{2212}minus";
        self::assertSame('-en-em-figure-minus', $sanitizer->sanitize($text));
    }

    public function test_sanitize_normalizes_ellipsis_when_enabled(): void
    {
        $sanitizer = new AITextSanitizer(['normalize_ellipsis' => true]);
        self::assertSame('a...b', $sanitizer->sanitize("a\u{2026}b"));
    }

    // ------------------------------------------------------------------ //
    //  sanitize — whitespace tidy-up (opt-in)                             //
    // ------------------------------------------------------------------ //

    public function test_sanitize_collapses_whitespace(): void
    {
        $sanitizer = new AITextSanitizer(['collapse_whitespace' => true]);
        $text = "hello    world\n   \n\n\nend";
        self::assertSame("hello world\n\nend", $sanitizer->sanitize($text));
    }

    public function test_sanitize_trims_whitespace(): void
    {
        $sanitizer = new AITextSanitizer(['trim' => true]);
        self::assertSame('hello', $sanitizer->sanitize('  hello  '));
    }

    public function test_sanitize_collapse_and_trim_together(): void
    {
        $sanitizer = new AITextSanitizer([
            'collapse_whitespace' => true,
            'trim' => true,
        ]);
        $text = "  hello    world   \n  \n\n";
        self::assertSame('hello world', $sanitizer->sanitize($text));
    }

    // ------------------------------------------------------------------ //
    //  sanitize — combined / real-world scenarios                         //
    // ------------------------------------------------------------------ //

    public function test_sanitize_typical_ai_output_with_all_defaults(): void
    {
        $sanitizer = new AITextSanitizer();

        // Paragraph with ZWSP, NBSP, narrow NBSP, BOM, tag, VS16, curly quotes, em dash
        $dirty = "The\u{200B} quick brown\u{00A0}fox jumps\u{202F}over the\u{FEFF}"
            . "\u{201C}lazy\u{201D} dog\u{E0041}.\u{FE0F}";

        $result = $sanitizer->sanitize($dirty);

        // By default: invisible chars removed, spaces normalized, but quotes/dashes left alone
        self::assertStringNotContainsString("\u{200B}", $result);
        self::assertStringNotContainsString("\u{00A0}", $result);
        self::assertStringNotContainsString("\u{202F}", $result);
        self::assertStringNotContainsString("\u{FEFF}", $result);
        self::assertStringNotContainsString("\u{E0041}", $result);
        self::assertStringNotContainsString("\u{FE0F}", $result);
        // Curly quotes preserved by default
        self::assertStringContainsString("\u{201C}", $result);
        self::assertStringContainsString("\u{201D}", $result);
    }

    // ------------------------------------------------------------------ //
    //  clean / SanitizationResult                                         //
    // ------------------------------------------------------------------ //

    public function test_clean_returns_SanitizationResult(): void
    {
        $sanitizer = new AITextSanitizer();
        $result = $sanitizer->clean('hello');
        self::assertInstanceOf(SanitizationResult::class, $result);
    }

    public function test_clean_reports_modifications(): void
    {
        $sanitizer = new AITextSanitizer();
        $result = $sanitizer->clean("a\u{200B}b");
        self::assertTrue($result->wasModified());
        self::assertSame(1, $result->changedCount());
        self::assertSame('ab', $result->getText());
        self::assertSame("a\u{200B}b", $result->original);
        self::assertFalse($result->getReport()->isClean());
    }

    public function test_clean_reports_no_modifications_for_clean_text(): void
    {
        $sanitizer = new AITextSanitizer();
        $result = $sanitizer->clean('clean text');
        self::assertFalse($result->wasModified());
        self::assertSame(0, $result->changedCount());
    }

    // ------------------------------------------------------------------ //
    //  detect                                                             //
    // ------------------------------------------------------------------ //

    public function test_detect_finds_suspicious_chars(): void
    {
        $sanitizer = new AITextSanitizer();
        $report = $sanitizer->detect("a\u{200B}b\u{FEFF}c");
        self::assertFalse($report->isClean());
        self::assertTrue($report->hasWatermarks());
        self::assertSame(2, $report->totalCount());
    }

    public function test_detect_returns_clean_for_ordinary_text(): void
    {
        $sanitizer = new AITextSanitizer();
        $report = $sanitizer->detect('Just normal text.');
        self::assertTrue($report->isClean());
        self::assertSame(0, $report->totalCount());
    }

    public function test_detect_empty_text(): void
    {
        $sanitizer = new AITextSanitizer();
        $report = $sanitizer->detect('');
        self::assertTrue($report->isClean());
        self::assertSame(0, $report->scannedLength());
    }

    public function test_detect_custom_categories(): void
    {
        $sanitizer = new AITextSanitizer();
        $text = "\u{201C}hello\u{201D}"; // smart quotes
        // Default detection (suspicious categories) doesn't include smart quotes
        $default = $sanitizer->detect($text);
        self::assertTrue($default->isClean());

        // Explicitly pass smart quote category
        $explicit = $sanitizer->detect($text, [\iSerter\AiTextSanitizer\CharacterRegistry::CAT_SMART_QUOTE]);
        self::assertFalse($explicit->isClean());
        self::assertSame(2, $explicit->totalCount());
    }

    // ------------------------------------------------------------------ //
    //  isClean                                                            //
    // ------------------------------------------------------------------ //

    public function test_isClean_true_for_clean_text(): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertTrue($sanitizer->isClean('Hello, world!'));
    }

    public function test_isClean_false_for_watermarked_text(): void
    {
        $sanitizer = new AITextSanitizer();
        self::assertFalse($sanitizer->isClean("a\u{200B}b"));
    }

    public function test_isClean_with_explicit_categories(): void
    {
        $sanitizer = new AITextSanitizer();
        $text = "\u{201C}hello\u{201D}"; // smart quotes

        // Default doesn't check smart quotes
        self::assertTrue($sanitizer->isClean($text));

        // Explicit check
        self::assertFalse($sanitizer->isClean($text, [\iSerter\AiTextSanitizer\CharacterRegistry::CAT_SMART_QUOTE]));
    }

    // ------------------------------------------------------------------ //
    //  clean_text (static convenience)                                    //
    // ------------------------------------------------------------------ //

    public function test_clean_text_static_returns_cleaned_string(): void
    {
        self::assertSame('ab', AITextSanitizer::clean_text("a\u{200B}b"));
    }

    public function test_clean_text_static_with_options(): void
    {
        $dirty = "\u{201C}hello\u{201D}";
        // Default — quotes preserved
        self::assertSame($dirty, AITextSanitizer::clean_text($dirty));
        // With normalize option
        self::assertSame('"hello"', AITextSanitizer::clean_text($dirty, ['normalize_smart_quotes' => true]));
    }

    // ------------------------------------------------------------------ //
    //  AI Artifacts & Advanced Watermarks (opt-in/defaults)               //
    // ------------------------------------------------------------------ //

    public function test_sanitize_keeps_emoji_by_default(): void
    {
        $sanitizer = new AITextSanitizer();
        $text = "Family 👨‍👩‍👧‍👦 and flag 🏳️‍🌈. Also 2\u{200D}0 is watermarked!";
        // The family and flag are kept intact. The 2\u{200D}0 should have the ZWJ stripped
        // because numbers are not fully extracted as emojis without variation selectors
        $expected = "Family 👨‍👩‍👧‍👦 and flag 🏳️‍🌈. Also 20 is watermarked!";
        self::assertSame($expected, $sanitizer->sanitize($text));
    }

    public function test_sanitize_keeps_complex_emoji_sequences(): void
    {
        $sanitizer = new AITextSanitizer();
        // Technologist emoji sequence: Man (U+1F468) + ZWJ (U+200D) + Laptop (U+1F4BB)
        // Ensure the ZWJ within the emoji is preserved, while an external one is removed.
        $text = "Coder 👨‍💻.\u{200D}";
        $expected = "Coder 👨‍💻.";
        self::assertSame($expected, $sanitizer->sanitize($text));
    }

    public function test_sanitize_strips_emoji_zwj_when_keep_emoji_is_false(): void
    {
        $sanitizer = new AITextSanitizer(['keep_emoji' => false]);
        $text = "Family 👨‍👩‍👧‍👦"; // ZWJ is U+200D
        $expected = "Family 👨👩👧👦"; // The ZWJs are stripped
        self::assertSame($expected, $sanitizer->sanitize($text));
    }

    public function test_sanitize_removes_citations_when_enabled(): void
    {
        $sanitizer = new AITextSanitizer(['remove_citations' => true]);
        $text = "Here is some text (oaicite:5){index=5} and more text 【13†source】.";
        $expected = "Here is some text  and more text .";
        self::assertSame($expected, $sanitizer->sanitize($text));
    }

    public function test_sanitize_removes_citations_precise_format(): void
    {
        $sanitizer = new AITextSanitizer(['remove_citations' => true]);
        $text = "Test (oaicite:999){index=999} and (oaicite:12){index=34} formats.";
        $expected = "Test  and  formats.";
        self::assertSame($expected, $sanitizer->sanitize($text));
    }

    public function test_sanitize_normalizes_homoglyphs_when_enabled(): void
    {
        if (!class_exists(\Normalizer::class)) {
            $this->markTestSkipped('intl extension not installed.');
        }

        $sanitizer = new AITextSanitizer(['normalize_homoglyphs' => true]);
        $text = "ℌello"; // \u210C (BLACK-LETTER CAPITAL H)
        $expected = "Hello";
        self::assertSame($expected, $sanitizer->sanitize($text));
    }

    public function test_has_potential_homoglyphs(): void
    {
        $sanitizer = new AITextSanitizer();

        // Mixed scripts (should flag as potential homoglyphs)
        self::assertTrue($sanitizer->hasPotentialHomoglyphs("aаb")); // a (Latin), а (Cyrillic), b (Latin)
        self::assertTrue($sanitizer->hasPotentialHomoglyphs("aαb")); // a (Latin), α (Greek), b (Latin)

        // Single scripts (should not flag)
        self::assertFalse($sanitizer->hasPotentialHomoglyphs("aab")); // all Latin
        self::assertFalse($sanitizer->hasPotentialHomoglyphs("абв")); // all Cyrillic
        self::assertFalse($sanitizer->hasPotentialHomoglyphs("αβγ")); // all Greek
    }

    // ------------------------------------------------------------------ //
    //  Malformed UTF-8 robustness                                         //
    // ------------------------------------------------------------------ //

    public function test_sanitize_handles_malformed_utf8_gracefully(): void
    {
        $sanitizer = new AITextSanitizer();
        // An incomplete UTF-8 sequence
        $malformed = "hello\xC0world";
        // Should return input unchanged rather than null/crash
        $result = $sanitizer->sanitize($malformed);
        self::assertSame($malformed, $result);
    }

    public function test_detect_handles_malformed_utf8_gracefully(): void
    {
        $sanitizer = new AITextSanitizer();
        $malformed = "hello\xC0world";
        $report = $sanitizer->detect($malformed);
        self::assertTrue($report->isClean());
    }
}
