<?php
/**
 * CharacterRegistry — the single source of truth for the Unicode code points
 * that AITextSanitizer treats as invisible watermarks, format controls, or
 * normalizable typography.
 *
 * Everything else in the library (the cleaner and the detector) is driven by
 * the data and helpers exposed here, so adding coverage means editing one file.
 *
 * @package iSerter\AiTextSanitizer
 */

declare(strict_types=1);

namespace iSerter\AiTextSanitizer;

final class CharacterRegistry
{
    // --- Category keys -----------------------------------------------------
    // Invisible / steganographic categories (removed outright).
    public const CAT_ZERO_WIDTH        = 'zero_width';
    public const CAT_BIDI              = 'bidi';
    public const CAT_INVISIBLE_MATH    = 'invisible_math';
    public const CAT_VARIATION         = 'variation_selector';
    public const CAT_TAG               = 'tag';
    public const CAT_FORMAT            = 'format';
    public const CAT_BRAILLE_BLANK     = 'braille_blank';
    public const CAT_CONTROL           = 'control';

    // Normalization categories (replaced with a visible equivalent).
    public const CAT_SPACE             = 'space';
    public const CAT_LINE_SEPARATOR    = 'line_separator';
    public const CAT_SMART_QUOTE       = 'smart_quote';
    public const CAT_DASH              = 'dash';
    public const CAT_ELLIPSIS          = 'ellipsis';

    /**
     * Categories scanned by detect() when the caller does not narrow the set.
     * These are the "is this text watermarked?" signals — invisible characters
     * and unusual spaces. Purely typographic categories (quotes, dashes,
     * ellipsis) are intentionally excluded: a curly quote is not a watermark.
     *
     * @var string[]
     */
    public const SUSPICIOUS_CATEGORIES = [
        self::CAT_ZERO_WIDTH,
        self::CAT_BIDI,
        self::CAT_INVISIBLE_MATH,
        self::CAT_VARIATION,
        self::CAT_TAG,
        self::CAT_FORMAT,
        self::CAT_BRAILLE_BLANK,
        self::CAT_SPACE,
        self::CAT_LINE_SEPARATOR,
    ];

    // --- Code point sets ---------------------------------------------------

    /** Zero-width characters and joiners. @var int[] */
    private const ZERO_WIDTH = [
        0x200B, // ZERO WIDTH SPACE
        0x200C, // ZERO WIDTH NON-JOINER
        0x200D, // ZERO WIDTH JOINER
        0x2060, // WORD JOINER
        0xFEFF, // ZERO WIDTH NO-BREAK SPACE (BOM)
    ];

    /** Bidirectional and directional formatting/marks. @var int[] */
    private const BIDI = [
        0x061C, // ARABIC LETTER MARK
        0x200E, // LEFT-TO-RIGHT MARK
        0x200F, // RIGHT-TO-LEFT MARK
        0x202A, // LEFT-TO-RIGHT EMBEDDING
        0x202B, // RIGHT-TO-LEFT EMBEDDING
        0x202C, // POP DIRECTIONAL FORMATTING
        0x202D, // LEFT-TO-RIGHT OVERRIDE
        0x202E, // RIGHT-TO-LEFT OVERRIDE
        0x2066, // LEFT-TO-RIGHT ISOLATE
        0x2067, // RIGHT-TO-LEFT ISOLATE
        0x2068, // FIRST STRONG ISOLATE
        0x2069, // POP DIRECTIONAL ISOLATE
    ];

    /** Invisible mathematical operators. @var int[] */
    private const INVISIBLE_MATH = [
        0x2061, // FUNCTION APPLICATION
        0x2062, // INVISIBLE TIMES
        0x2063, // INVISIBLE SEPARATOR
        0x2064, // INVISIBLE PLUS
    ];

    /** Miscellaneous deprecated / invisible format characters. @var int[] */
    private const FORMAT = [
        0x00AD, // SOFT HYPHEN
        0x034F, // COMBINING GRAPHEME JOINER
        0x115F, // HANGUL CHOSEONG FILLER
        0x1160, // HANGUL JUNGSEONG FILLER
        0x17B4, // KHMER VOWEL INHERENT AQ
        0x17B5, // KHMER VOWEL INHERENT AA
        0x180E, // MONGOLIAN VOWEL SEPARATOR
        0x3164, // HANGUL FILLER
        0xFFA0, // HALFWIDTH HANGUL FILLER
        0xFFF9, // INTERLINEAR ANNOTATION ANCHOR
        0xFFFA, // INTERLINEAR ANNOTATION SEPARATOR
        0xFFFB, // INTERLINEAR ANNOTATION TERMINATOR
    ];

    /** Blank braille pattern — renders as empty width, used to smuggle bits. @var int[] */
    private const BRAILLE_BLANK = [
        0x2800, // BRAILLE PATTERN BLANK
    ];

    /** Unusual whitespace normalized to a regular space (U+0020). @var int[] */
    private const SPACE = [
        0x00A0, // NO-BREAK SPACE
        0x1680, // OGHAM SPACE MARK
        0x2000, // EN QUAD
        0x2001, // EM QUAD
        0x2002, // EN SPACE
        0x2003, // EM SPACE
        0x2004, // THREE-PER-EM SPACE
        0x2005, // FOUR-PER-EM SPACE
        0x2006, // SIX-PER-EM SPACE
        0x2007, // FIGURE SPACE
        0x2008, // PUNCTUATION SPACE
        0x2009, // THIN SPACE
        0x200A, // HAIR SPACE
        0x202F, // NARROW NO-BREAK SPACE
        0x205F, // MEDIUM MATHEMATICAL SPACE
        0x3000, // IDEOGRAPHIC SPACE
    ];

    /** Line/paragraph separators normalized to newlines. @var int[] */
    private const LINE_SEPARATOR = [
        0x2028, // LINE SEPARATOR
        0x2029, // PARAGRAPH SEPARATOR
    ];

    /**
     * Best-effort human-readable names, keyed by code point. Range-based
     * categories (tags, variation selectors, controls) are named on the fly
     * by {@see self::nameOf()}.
     *
     * @var array<int, string>
     */
    private const NAMES = [
        0x200B => 'ZERO WIDTH SPACE',
        0x200C => 'ZERO WIDTH NON-JOINER',
        0x200D => 'ZERO WIDTH JOINER',
        0x2060 => 'WORD JOINER',
        0xFEFF => 'ZERO WIDTH NO-BREAK SPACE (BOM)',
        0x061C => 'ARABIC LETTER MARK',
        0x200E => 'LEFT-TO-RIGHT MARK',
        0x200F => 'RIGHT-TO-LEFT MARK',
        0x202A => 'LEFT-TO-RIGHT EMBEDDING',
        0x202B => 'RIGHT-TO-LEFT EMBEDDING',
        0x202C => 'POP DIRECTIONAL FORMATTING',
        0x202D => 'LEFT-TO-RIGHT OVERRIDE',
        0x202E => 'RIGHT-TO-LEFT OVERRIDE',
        0x2066 => 'LEFT-TO-RIGHT ISOLATE',
        0x2067 => 'RIGHT-TO-LEFT ISOLATE',
        0x2068 => 'FIRST STRONG ISOLATE',
        0x2069 => 'POP DIRECTIONAL ISOLATE',
        0x2061 => 'FUNCTION APPLICATION',
        0x2062 => 'INVISIBLE TIMES',
        0x2063 => 'INVISIBLE SEPARATOR',
        0x2064 => 'INVISIBLE PLUS',
        0x00AD => 'SOFT HYPHEN',
        0x034F => 'COMBINING GRAPHEME JOINER',
        0x115F => 'HANGUL CHOSEONG FILLER',
        0x1160 => 'HANGUL JUNGSEONG FILLER',
        0x17B4 => 'KHMER VOWEL INHERENT AQ',
        0x17B5 => 'KHMER VOWEL INHERENT AA',
        0x180E => 'MONGOLIAN VOWEL SEPARATOR',
        0x3164 => 'HANGUL FILLER',
        0xFFA0 => 'HALFWIDTH HANGUL FILLER',
        0xFFF9 => 'INTERLINEAR ANNOTATION ANCHOR',
        0xFFFA => 'INTERLINEAR ANNOTATION SEPARATOR',
        0xFFFB => 'INTERLINEAR ANNOTATION TERMINATOR',
        0x2800 => 'BRAILLE PATTERN BLANK',
        0x00A0 => 'NO-BREAK SPACE',
        0x1680 => 'OGHAM SPACE MARK',
        0x2000 => 'EN QUAD',
        0x2001 => 'EM QUAD',
        0x2002 => 'EN SPACE',
        0x2003 => 'EM SPACE',
        0x2004 => 'THREE-PER-EM SPACE',
        0x2005 => 'FOUR-PER-EM SPACE',
        0x2006 => 'SIX-PER-EM SPACE',
        0x2007 => 'FIGURE SPACE',
        0x2008 => 'PUNCTUATION SPACE',
        0x2009 => 'THIN SPACE',
        0x200A => 'HAIR SPACE',
        0x202F => 'NARROW NO-BREAK SPACE',
        0x205F => 'MEDIUM MATHEMATICAL SPACE',
        0x3000 => 'IDEOGRAPHIC SPACE',
        0x2028 => 'LINE SEPARATOR',
        0x2029 => 'PARAGRAPH SEPARATOR',
        0x2018 => 'LEFT SINGLE QUOTATION MARK',
        0x2019 => 'RIGHT SINGLE QUOTATION MARK',
        0x201A => 'SINGLE LOW-9 QUOTATION MARK',
        0x201B => 'SINGLE HIGH-REVERSED-9 QUOTATION MARK',
        0x201C => 'LEFT DOUBLE QUOTATION MARK',
        0x201D => 'RIGHT DOUBLE QUOTATION MARK',
        0x201E => 'DOUBLE LOW-9 QUOTATION MARK',
        0x201F => 'DOUBLE HIGH-REVERSED-9 QUOTATION MARK',
        0x2032 => 'PRIME',
        0x2033 => 'DOUBLE PRIME',
        0x2039 => 'SINGLE LEFT-POINTING ANGLE QUOTATION MARK',
        0x203A => 'SINGLE RIGHT-POINTING ANGLE QUOTATION MARK',
        0x00AB => 'LEFT-POINTING DOUBLE ANGLE QUOTATION MARK',
        0x00BB => 'RIGHT-POINTING DOUBLE ANGLE QUOTATION MARK',
        0x2010 => 'HYPHEN',
        0x2011 => 'NON-BREAKING HYPHEN',
        0x2012 => 'FIGURE DASH',
        0x2013 => 'EN DASH',
        0x2014 => 'EM DASH',
        0x2015 => 'HORIZONTAL BAR',
        0x2212 => 'MINUS SIGN',
        0x2026 => 'HORIZONTAL ELLIPSIS',
    ];

    /**
     * PCRE character-class fragments (without the enclosing brackets) per
     * category, for use with the /u modifier. Range-based categories are
     * expressed as ranges so the regex stays compact.
     *
     * @var array<string, string>
     */
    private const CLASS_FRAGMENTS = [
        self::CAT_ZERO_WIDTH     => '\x{200B}\x{200C}\x{200D}\x{2060}\x{FEFF}',
        self::CAT_BIDI           => '\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}',
        self::CAT_INVISIBLE_MATH => '\x{2061}-\x{2064}',
        self::CAT_VARIATION      => '\x{FE00}-\x{FE0F}\x{E0100}-\x{E01EF}',
        self::CAT_TAG            => '\x{E0000}-\x{E007F}',
        self::CAT_FORMAT         => '\x{00AD}\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180E}\x{3164}\x{FFA0}\x{FFF9}-\x{FFFB}',
        self::CAT_BRAILLE_BLANK  => '\x{2800}',
        self::CAT_CONTROL        => '\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}-\x{009F}',
        self::CAT_SPACE          => '\x{00A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}',
        self::CAT_LINE_SEPARATOR => '\x{2028}\x{2029}',
        self::CAT_SMART_QUOTE    => '\x{2018}\x{2019}\x{201A}\x{201B}\x{201C}\x{201D}\x{201E}\x{201F}\x{2032}\x{2033}\x{2039}\x{203A}\x{00AB}\x{00BB}',
        self::CAT_DASH           => '\x{2010}-\x{2015}\x{2212}',
        self::CAT_ELLIPSIS       => '\x{2026}',
    ];

    /**
     * Return the PCRE character class (including brackets, e.g. "[\x{200B}...]")
     * matching every code point in the given categories, or null when the set
     * is empty. Suitable for use with a /u pattern.
     *
     * @param string[] $categories
     */
    public static function characterClass(array $categories): ?string
    {
        $fragments = '';
        foreach ($categories as $category) {
            if (isset(self::CLASS_FRAGMENTS[$category])) {
                $fragments .= self::CLASS_FRAGMENTS[$category];
            }
        }

        return $fragments === '' ? null : '[' . $fragments . ']';
    }

    /**
     * Classify a single code point into one of the registry categories, or
     * return null if the character is considered ordinary. Range-based
     * categories (variation selectors, tags, controls) are matched here.
     */
    public static function categoryOf(int $codepoint): ?string
    {
        if (in_array($codepoint, self::ZERO_WIDTH, true)) {
            return self::CAT_ZERO_WIDTH;
        }
        if (in_array($codepoint, self::BIDI, true)) {
            return self::CAT_BIDI;
        }
        if (in_array($codepoint, self::INVISIBLE_MATH, true)) {
            return self::CAT_INVISIBLE_MATH;
        }
        if (($codepoint >= 0xFE00 && $codepoint <= 0xFE0F)
            || ($codepoint >= 0xE0100 && $codepoint <= 0xE01EF)) {
            return self::CAT_VARIATION;
        }
        if ($codepoint >= 0xE0000 && $codepoint <= 0xE007F) {
            return self::CAT_TAG;
        }
        if (in_array($codepoint, self::FORMAT, true)) {
            return self::CAT_FORMAT;
        }
        if (in_array($codepoint, self::BRAILLE_BLANK, true)) {
            return self::CAT_BRAILLE_BLANK;
        }
        if (in_array($codepoint, self::SPACE, true)) {
            return self::CAT_SPACE;
        }
        if (in_array($codepoint, self::LINE_SEPARATOR, true)) {
            return self::CAT_LINE_SEPARATOR;
        }
        // Control characters, excluding the everyday TAB, LF and CR.
        if (($codepoint <= 0x001F || ($codepoint >= 0x007F && $codepoint <= 0x009F))
            && $codepoint !== 0x09 && $codepoint !== 0x0A && $codepoint !== 0x0D) {
            return self::CAT_CONTROL;
        }
        // Typographic normalization targets (only surfaced when explicitly scanned).
        if (($codepoint >= 0x2018 && $codepoint <= 0x201F)
            || in_array($codepoint, [0x2032, 0x2033, 0x2039, 0x203A, 0x00AB, 0x00BB], true)) {
            return self::CAT_SMART_QUOTE;
        }
        if (($codepoint >= 0x2010 && $codepoint <= 0x2015) || $codepoint === 0x2212) {
            return self::CAT_DASH;
        }
        if ($codepoint === 0x2026) {
            return self::CAT_ELLIPSIS;
        }

        return null;
    }

    /**
     * Best-effort human-readable name for a code point.
     */
    public static function nameOf(int $codepoint): string
    {
        if (isset(self::NAMES[$codepoint])) {
            return self::NAMES[$codepoint];
        }
        if ($codepoint >= 0xFE00 && $codepoint <= 0xFE0F) {
            return 'VARIATION SELECTOR-' . ($codepoint - 0xFE00 + 1);
        }
        if ($codepoint >= 0xE0100 && $codepoint <= 0xE01EF) {
            return 'VARIATION SELECTOR-' . ($codepoint - 0xE0100 + 17);
        }
        if ($codepoint === 0xE0001) {
            return 'LANGUAGE TAG';
        }
        if ($codepoint >= 0xE0020 && $codepoint <= 0xE007E) {
            return sprintf("TAG '%s'", chr($codepoint - 0xE0000));
        }
        if ($codepoint >= 0xE0000 && $codepoint <= 0xE007F) {
            return 'TAG CHARACTER';
        }

        return sprintf('U+%04X', $codepoint);
    }

    /**
     * Format a code point in the conventional "U+XXXX" notation.
     */
    public static function notation(int $codepoint): string
    {
        return sprintf('U+%04X', $codepoint);
    }
}
