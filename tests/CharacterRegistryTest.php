<?php

declare(strict_types=1);

namespace iSerter\AiTextSanitizer\Tests;

use iSerter\AiTextSanitizer\CharacterRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CharacterRegistry::class)]
final class CharacterRegistryTest extends TestCase
{
    // ------------------------------------------------------------------ //
    //  characterClass                                                     //
    // ------------------------------------------------------------------ //

    public function test_characterClass_returns_bracketed_class(): void
    {
        $class = CharacterRegistry::characterClass([CharacterRegistry::CAT_ZERO_WIDTH]);
        self::assertNotNull($class);
        self::assertStringStartsWith('[', $class);
        self::assertStringEndsWith(']', $class);
        self::assertStringContainsString('\x{200B}', $class);
    }

    public function test_characterClass_null_for_empty_array(): void
    {
        self::assertNull(CharacterRegistry::characterClass([]));
    }

    public function test_characterClass_null_for_unknown_category(): void
    {
        self::assertNull(CharacterRegistry::characterClass(['nonexistent']));
    }

    public function test_characterClass_combines_multiple_categories(): void
    {
        $class = CharacterRegistry::characterClass([
            CharacterRegistry::CAT_ZERO_WIDTH,
            CharacterRegistry::CAT_ELLIPSIS,
        ]);

        self::assertNotNull($class);
        self::assertStringContainsString('\x{200B}', $class);
        self::assertStringContainsString('\x{2026}', $class);
    }

    public function test_characterClass_ignores_unknown_categories(): void
    {
        $class = CharacterRegistry::characterClass([
            CharacterRegistry::CAT_ZERO_WIDTH,
            'unknown_category',
        ]);

        self::assertNotNull($class);
        self::assertStringContainsString('\x{200B}', $class);
        self::assertStringNotContainsString('unknown_category', $class);
    }

    // ------------------------------------------------------------------ //
    //  categoryOf                                                         //
    // ------------------------------------------------------------------ //

    /** @return iterable<string, array{int, string}> */
    public static function categoryOfProvider(): iterable
    {
        yield 'zero width space' => [0x200B, CharacterRegistry::CAT_ZERO_WIDTH];
        yield 'zero width non-joiner' => [0x200C, CharacterRegistry::CAT_ZERO_WIDTH];
        yield 'zero width joiner' => [0x200D, CharacterRegistry::CAT_ZERO_WIDTH];
        yield 'word joiner' => [0x2060, CharacterRegistry::CAT_ZERO_WIDTH];
        yield 'BOM' => [0xFEFF, CharacterRegistry::CAT_ZERO_WIDTH];

        yield 'ALM' => [0x061C, CharacterRegistry::CAT_BIDI];
        yield 'LRM' => [0x200E, CharacterRegistry::CAT_BIDI];
        yield 'RLM' => [0x200F, CharacterRegistry::CAT_BIDI];
        yield 'LRE' => [0x202A, CharacterRegistry::CAT_BIDI];
        yield 'RLE' => [0x202B, CharacterRegistry::CAT_BIDI];
        yield 'PDF' => [0x202C, CharacterRegistry::CAT_BIDI];
        yield 'LRO' => [0x202D, CharacterRegistry::CAT_BIDI];
        yield 'RLO' => [0x202E, CharacterRegistry::CAT_BIDI];
        yield 'LRI' => [0x2066, CharacterRegistry::CAT_BIDI];
        yield 'RLI' => [0x2067, CharacterRegistry::CAT_BIDI];
        yield 'FSI' => [0x2068, CharacterRegistry::CAT_BIDI];
        yield 'PDI' => [0x2069, CharacterRegistry::CAT_BIDI];

        yield 'function application' => [0x2061, CharacterRegistry::CAT_INVISIBLE_MATH];
        yield 'invisible times' => [0x2062, CharacterRegistry::CAT_INVISIBLE_MATH];
        yield 'invisible separator' => [0x2063, CharacterRegistry::CAT_INVISIBLE_MATH];
        yield 'invisible plus' => [0x2064, CharacterRegistry::CAT_INVISIBLE_MATH];

        yield 'variation selector-1' => [0xFE00, CharacterRegistry::CAT_VARIATION];
        yield 'variation selector-16' => [0xFE0F, CharacterRegistry::CAT_VARIATION];
        yield 'variation selector-17' => [0xE0100, CharacterRegistry::CAT_VARIATION];
        yield 'variation selector-256' => [0xE01EF, CharacterRegistry::CAT_VARIATION];

        yield 'language tag' => [0xE0001, CharacterRegistry::CAT_TAG];
        yield 'tag space' => [0xE0020, CharacterRegistry::CAT_TAG];
        yield 'tag A' => [0xE0041, CharacterRegistry::CAT_TAG];
        yield 'tag exact start' => [0xE0000, CharacterRegistry::CAT_TAG];
        yield 'tag exact end' => [0xE007F, CharacterRegistry::CAT_TAG];

        yield 'soft hyphen' => [0x00AD, CharacterRegistry::CAT_FORMAT];
        yield 'CGJ' => [0x034F, CharacterRegistry::CAT_FORMAT];
        yield 'hangul choseong filler' => [0x115F, CharacterRegistry::CAT_FORMAT];
        yield 'hangul jungseong filler' => [0x1160, CharacterRegistry::CAT_FORMAT];
        yield 'khmer aq' => [0x17B4, CharacterRegistry::CAT_FORMAT];
        yield 'khmer aa' => [0x17B5, CharacterRegistry::CAT_FORMAT];
        yield 'mongolian vowel separator' => [0x180E, CharacterRegistry::CAT_FORMAT];
        yield 'hangul filler' => [0x3164, CharacterRegistry::CAT_FORMAT];
        yield 'halfwidth hangul filler' => [0xFFA0, CharacterRegistry::CAT_FORMAT];
        yield 'interlinear anchor' => [0xFFF9, CharacterRegistry::CAT_FORMAT];
        yield 'interlinear separator' => [0xFFFA, CharacterRegistry::CAT_FORMAT];
        yield 'interlinear terminator' => [0xFFFB, CharacterRegistry::CAT_FORMAT];

        yield 'braille blank' => [0x2800, CharacterRegistry::CAT_BRAILLE_BLANK];

        yield 'NBSP' => [0x00A0, CharacterRegistry::CAT_SPACE];
        yield 'ogham' => [0x1680, CharacterRegistry::CAT_SPACE];
        yield 'en quad' => [0x2000, CharacterRegistry::CAT_SPACE];
        yield 'em quad' => [0x2001, CharacterRegistry::CAT_SPACE];
        yield 'en space' => [0x2002, CharacterRegistry::CAT_SPACE];
        yield 'em space' => [0x2003, CharacterRegistry::CAT_SPACE];
        yield 'three-per-em' => [0x2004, CharacterRegistry::CAT_SPACE];
        yield 'four-per-em' => [0x2005, CharacterRegistry::CAT_SPACE];
        yield 'six-per-em' => [0x2006, CharacterRegistry::CAT_SPACE];
        yield 'figure space' => [0x2007, CharacterRegistry::CAT_SPACE];
        yield 'punctuation space' => [0x2008, CharacterRegistry::CAT_SPACE];
        yield 'thin space' => [0x2009, CharacterRegistry::CAT_SPACE];
        yield 'hair space' => [0x200A, CharacterRegistry::CAT_SPACE];
        yield 'narrow NBSP' => [0x202F, CharacterRegistry::CAT_SPACE];
        yield 'medium math space' => [0x205F, CharacterRegistry::CAT_SPACE];
        yield 'ideographic space' => [0x3000, CharacterRegistry::CAT_SPACE];

        yield 'line separator' => [0x2028, CharacterRegistry::CAT_LINE_SEPARATOR];
        yield 'paragraph separator' => [0x2029, CharacterRegistry::CAT_LINE_SEPARATOR];

        yield 'smart single quotes' => [0x2018, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'right single' => [0x2019, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'low-9 single' => [0x201A, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'reversed-9 single' => [0x201B, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'left double' => [0x201C, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'right double' => [0x201D, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'low-9 double' => [0x201E, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'reversed-9 double' => [0x201F, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'prime' => [0x2032, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'double prime' => [0x2033, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'left angle' => [0x2039, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'right angle' => [0x203A, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'left guillemet' => [0x00AB, CharacterRegistry::CAT_SMART_QUOTE];
        yield 'right guillemet' => [0x00BB, CharacterRegistry::CAT_SMART_QUOTE];

        yield 'hyphen' => [0x2010, CharacterRegistry::CAT_DASH];
        yield 'non-breaking hyphen' => [0x2011, CharacterRegistry::CAT_DASH];
        yield 'figure dash' => [0x2012, CharacterRegistry::CAT_DASH];
        yield 'en dash' => [0x2013, CharacterRegistry::CAT_DASH];
        yield 'em dash' => [0x2014, CharacterRegistry::CAT_DASH];
        yield 'horizontal bar' => [0x2015, CharacterRegistry::CAT_DASH];
        yield 'minus' => [0x2212, CharacterRegistry::CAT_DASH];

        yield 'ellipsis' => [0x2026, CharacterRegistry::CAT_ELLIPSIS];

        yield 'control NUL' => [0x0000, CharacterRegistry::CAT_CONTROL];
        yield 'control US' => [0x001F, CharacterRegistry::CAT_CONTROL];
        yield 'control DEL' => [0x007F, CharacterRegistry::CAT_CONTROL];
        yield 'control APC' => [0x009F, CharacterRegistry::CAT_CONTROL];
    }

    /** @return iterable<string, array{int}> */
    public static function categoryOfNullProvider(): iterable
    {
        yield 'space' => [0x0020];
        yield 'space exact bound' => [0x0020];
        yield 'tilde exact bound' => [0x007E];
        yield 'tab' => [0x0009];
        yield 'LF' => [0x000A];
        yield 'CR' => [0x000D];
        yield 'letter A' => [0x0041];
        yield 'CJK ideograph' => [0x4E00];
        yield 'emoji' => [0x1F600];
        yield 'tag out of bound low' => [0xDFFFF];
        yield 'tag out of bound high' => [0xE0080];
    }

    #[DataProvider('categoryOfProvider')]
    public function test_categoryOf_returns_expected_category(int $codepoint, string $expected): void
    {
        self::assertSame($expected, CharacterRegistry::categoryOf($codepoint));
    }

    #[DataProvider('categoryOfNullProvider')]
    public function test_categoryOf_returns_null_for_ordinary_characters(int $codepoint): void
    {
        self::assertNull(CharacterRegistry::categoryOf($codepoint));
    }

    // ------------------------------------------------------------------ //
    //  nameOf                                                             //
    // ------------------------------------------------------------------ //

    /** @return iterable<string, array{int, string}> */
    public static function nameOfProvider(): iterable
    {
        yield 'zero width space' => [0x200B, 'ZERO WIDTH SPACE'];
        yield 'BOM' => [0xFEFF, 'ZERO WIDTH NO-BREAK SPACE (BOM)'];
        yield 'en dash' => [0x2013, 'EN DASH'];
        yield 'em dash' => [0x2014, 'EM DASH'];
        yield 'variation selector-1' => [0xFE00, 'VARIATION SELECTOR-1'];
        yield 'variation selector-16' => [0xFE0F, 'VARIATION SELECTOR-16'];
        yield 'variation selector-17' => [0xE0100, 'VARIATION SELECTOR-17'];
        yield 'variation selector-256' => [0xE01EF, 'VARIATION SELECTOR-256'];
        yield 'language tag' => [0xE0001, 'LANGUAGE TAG'];
        yield "tag 'A'" => [0xE0041, "TAG 'A'"];
        yield "tag ' '" => [0xE0020, "TAG ' '"];
        yield "tag '~'" => [0xE007E, "TAG '~'"];
        yield 'unknown codepoint' => [0x1F600, 'U+1F600'];
    }

    #[DataProvider('nameOfProvider')]
    public function test_nameOf_returns_human_readable_name(int $codepoint, string $expected): void
    {
        self::assertSame($expected, CharacterRegistry::nameOf($codepoint));
    }

    // ------------------------------------------------------------------ //
    //  notation                                                           //
    // ------------------------------------------------------------------ //

    /** @return iterable<string, array{int, string}> */
    public static function notationProvider(): iterable
    {
        yield 'zero width space' => [0x200B, 'U+200B'];
        yield 'BOM' => [0xFEFF, 'U+FEFF'];
        yield 'variation selector' => [0xFE00, 'U+FE00'];
        yield 'tag A' => [0xE0041, 'U+E0041'];
        yield 'emoji' => [0x1F600, 'U+1F600'];
    }

    #[DataProvider('notationProvider')]
    public function test_notation_formats_code_point(int $codepoint, string $expected): void
    {
        self::assertSame($expected, CharacterRegistry::notation($codepoint));
    }
}
