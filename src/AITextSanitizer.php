<?php
/**
 * AITextSanitizer — strips invisible watermarks and normalizes the tell-tale
 * typography that AI providers leave in generated text.
 *
 * Large language model outputs frequently carry characters that are invisible
 * when rendered but survive copy/paste: zero-width spaces and joiners, Unicode
 * "tag" characters (U+E0000–U+E007F) and variation selectors used for
 * steganographic watermarking, bidirectional controls, and unusual spaces such
 * as the narrow no-break space (U+202F). This class detects and removes them,
 * and can optionally normalize smart quotes, dashes and ellipses.
 *
 * The library is dependency-free and framework-agnostic.
 *
 * Quick start:
 *
 *     use iSerter\AiTextSanitizer\AITextSanitizer;
 *
 *     $clean = AITextSanitizer::clean_text($aiOutput);
 *
 *     // Or, with a reusable configured instance and a report:
 *     $sanitizer = new AITextSanitizer(['normalize_smart_quotes' => true]);
 *     $result    = $sanitizer->clean($aiOutput);
 *     if ($result->wasModified()) {
 *         error_log($result->getReport()->summary());
 *     }
 *     echo $result->getText();
 *
 * @package iSerter\AiTextSanitizer
 */

declare(strict_types=1);

namespace iSerter\AiTextSanitizer;

use InvalidArgumentException;

final class AITextSanitizer
{
    /**
     * Default options. Invisible / steganographic characters are removed by
     * default; whitespace anomalies are folded to a regular space; visible
     * typographic normalization (quotes, dashes, ellipses) is opt-in because
     * it changes rendered content, not just hidden bytes.
     *
     * @var array<string, bool>
     */
    private const DEFAULTS = [
        // --- Invisible / watermark removal (on by default) ---
        'remove_zero_width'          => true,  // ZWSP, ZWNJ, ZWJ, word joiner, BOM
        'remove_bidi'                => true,  // LRM/RLM, embeddings, overrides, isolates
        'remove_invisible_math'      => true,  // U+2061–U+2064
        'remove_variation_selectors' => true,  // U+FE00–FE0F, U+E0100–E01EF
        'remove_tag_chars'           => true,  // U+E0000–E007F (tag/steganography block)
        'remove_format_chars'        => true,  // soft hyphen, CGJ, fillers, interlinear
        'remove_braille_blank'       => true,  // U+2800 BRAILLE PATTERN BLANK
        'strip_control'              => true,  // stray C0/C1 controls (keeps TAB/LF/CR)

        // --- AI Artifacts & Advanced Watermarks (opt-in) ---
        'keep_emoji'                 => true,  // preserve ZWJ and variation selectors within emoji sequences
        'remove_citations'           => false, // remove AI-generated citations like (oaicite:1) or 【13†source】
        'normalize_homoglyphs'       => false, // apply NFKC normalization to neutralize homoglyphs

        // --- Whitespace normalization (on by default) ---
        'normalize_spaces'           => true,  // NBSP, narrow NBSP, em space, ... -> " "
        'normalize_line_separators'  => true,  // U+2028 -> "\n", U+2029 -> "\n\n"

        // --- Typographic normalization (opt-in) ---
        'normalize_smart_quotes'     => false, // curly quotes -> straight quotes
        'normalize_dashes'           => false, // en/em/etc. dashes -> "-"
        'normalize_ellipsis'         => false, // U+2026 -> "..."

        // --- Whitespace tidy-up (opt-in) ---
        'collapse_whitespace'        => false, // collapse runs, trim line ends, cap blank lines
        'trim'                       => false, // trim leading/trailing whitespace of the whole string
    ];

    /**
     * Maps each removal/normalization option to the registry category it acts
     * on. Drives both the cleaning passes and the "what changed" report.
     *
     * @var array<string, string>
     */
    private const OPTION_CATEGORY = [
        'remove_zero_width'          => CharacterRegistry::CAT_ZERO_WIDTH,
        'remove_bidi'                => CharacterRegistry::CAT_BIDI,
        'remove_invisible_math'      => CharacterRegistry::CAT_INVISIBLE_MATH,
        'remove_variation_selectors' => CharacterRegistry::CAT_VARIATION,
        'remove_tag_chars'           => CharacterRegistry::CAT_TAG,
        'remove_format_chars'        => CharacterRegistry::CAT_FORMAT,
        'remove_braille_blank'       => CharacterRegistry::CAT_BRAILLE_BLANK,
        'strip_control'              => CharacterRegistry::CAT_CONTROL,
        'normalize_spaces'           => CharacterRegistry::CAT_SPACE,
        'normalize_line_separators'  => CharacterRegistry::CAT_LINE_SEPARATOR,
        'normalize_smart_quotes'     => CharacterRegistry::CAT_SMART_QUOTE,
        'normalize_dashes'           => CharacterRegistry::CAT_DASH,
        'normalize_ellipsis'         => CharacterRegistry::CAT_ELLIPSIS,
    ];

    /**
     * Categories removed outright (replaced with an empty string).
     *
     * @var string[]
     */
    private const REMOVAL_CATEGORIES = [
        CharacterRegistry::CAT_ZERO_WIDTH,
        CharacterRegistry::CAT_BIDI,
        CharacterRegistry::CAT_INVISIBLE_MATH,
        CharacterRegistry::CAT_VARIATION,
        CharacterRegistry::CAT_TAG,
        CharacterRegistry::CAT_FORMAT,
        CharacterRegistry::CAT_BRAILLE_BLANK,
        CharacterRegistry::CAT_CONTROL,
    ];

    /** @var array<string, bool> */
    private array $options;

    /**
     * @param array<string, bool> $options Overrides for {@see self::DEFAULTS}.
     *
     * @throws InvalidArgumentException When an unknown option key is supplied.
     */
    public function __construct(array $options = [])
    {
        $unknown = array_diff(array_keys($options), array_keys(self::DEFAULTS));
        if ($unknown !== []) {
            throw new InvalidArgumentException(
                'Unknown AITextSanitizer option(s): ' . implode(', ', $unknown)
            );
        }

        $this->options = array_merge(self::DEFAULTS, array_map(
            static fn ($value): bool => (bool) $value,
            $options
        ));
    }

    /**
     * The default option set, for reference or building on top of.
     *
     * @return array<string, bool>
     */
    public static function defaultOptions(): array
    {
        return self::DEFAULTS;
    }

    // ------------------------------------------------------------------ //
    //  Cleaning                                                          //
    // ------------------------------------------------------------------ //

    /**
     * Sanitize a string and return the cleaned text.
     */
    public function sanitize(string $text): string
    {
        if ($text === '') {
            return '';
        }

        if ($this->options['normalize_homoglyphs'] && class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_KC);
            if ($normalized !== false) {
                $text = $normalized;
            }
        }

        if ($this->options['remove_citations']) {
            $text = $this->pregReplace('/\(oaicite:\d+\)\{index=\d+\}/u', '', $text);
            $text = $this->pregReplace('/【.*?】/u', '', $text);
        }

        $emojiPlaceholders = [];
        if ($this->options['keep_emoji']) {
            // Extract emojis containing ZWJ or Variation Selectors so they survive sanitization
            $text = preg_replace_callback(
                '/(?![A-Za-z0-9])\p{Emoji}[\p{Emoji_Modifier}\x{FE0F}\x{200D}\p{Emoji}\x{E0020}-\x{E007F}]*/u',
                static function (array $m) use (&$emojiPlaceholders): string {
                    $key = '___EMJ_' . count($emojiPlaceholders) . '___';
                    $emojiPlaceholders[$key] = $m[0];
                    return $key;
                },
                $text
            ) ?? $text;
        }

        // 1. Remove invisible / watermark characters in a single pass.
        $removalCategories = array_values(array_filter(
            self::REMOVAL_CATEGORIES,
            fn (string $category): bool => $this->isCategoryEnabled($category)
        ));
        $class = CharacterRegistry::characterClass($removalCategories);
        if ($class !== null) {
            $text = $this->pregReplace('/' . $class . '/u', '', $text);
        }

        if ($this->options['keep_emoji'] && $emojiPlaceholders !== []) {
            $text = str_replace(array_keys($emojiPlaceholders), array_values($emojiPlaceholders), $text);
        }

        // 2. Normalize unusual spaces to a plain U+0020 space.
        if ($this->options['normalize_spaces']) {
            $spaceClass = CharacterRegistry::characterClass([CharacterRegistry::CAT_SPACE]);
            $text = $this->pregReplace('/' . $spaceClass . '/u', ' ', $text);
        }

        // 3. Normalize line / paragraph separators to newlines.
        if ($this->options['normalize_line_separators']) {
            $text = $this->pregReplace('/\x{2028}/u', "\n", $text);
            $text = $this->pregReplace('/\x{2029}/u', "\n\n", $text);
        }

        // 4. Optional typographic normalization.
        if ($this->options['normalize_smart_quotes']) {
            $text = $this->pregReplace('/[\x{2018}\x{2019}\x{201A}\x{201B}\x{2032}\x{2039}\x{203A}]/u', "'", $text);
            $text = $this->pregReplace('/[\x{201C}\x{201D}\x{201E}\x{201F}\x{2033}\x{00AB}\x{00BB}]/u', '"', $text);
        }
        if ($this->options['normalize_dashes']) {
            $text = $this->pregReplace('/[\x{2010}-\x{2015}\x{2212}]/u', '-', $text);
        }
        if ($this->options['normalize_ellipsis']) {
            $text = $this->pregReplace('/\x{2026}/u', '...', $text);
        }

        // 5. Optional whitespace tidy-up.
        if ($this->options['collapse_whitespace']) {
            // Collapse runs of horizontal whitespace (spaces/tabs) to one space.
            $text = $this->pregReplace('/[^\S\n]+/u', ' ', $text);
            // Drop whitespace left at the end of a line.
            $text = $this->pregReplace('/ +\n/', "\n", $text);
            // Cap consecutive blank lines at one.
            $text = $this->pregReplace('/\n{3,}/', "\n\n", $text);
        }
        if ($this->options['trim']) {
            $text = trim($text);
        }

        return $text;
    }

    /**
     * Sanitize a string and return a {@see SanitizationResult} carrying both
     * the cleaned text and a report of every character that was acted upon.
     */
    public function clean(string $text): SanitizationResult
    {
        $report = $this->detect($text, $this->activeCharacterCategories());
        $sanitized = $this->sanitize($text);

        return new SanitizationResult($sanitized, $text, $report);
    }

    /**
     * Static convenience: sanitize with one call.
     *
     * @param array<string, bool> $options
     */
    public static function clean_text(string $text, array $options = []): string
    {
        return (new self($options))->sanitize($text);
    }

    // ------------------------------------------------------------------ //
    //  Detection                                                         //
    // ------------------------------------------------------------------ //

    /**
     * Scan text for suspicious characters without modifying it.
     *
     * @param string        $text       Text to scan.
     * @param string[]|null $categories Registry categories to look for.
     *                                  Defaults to the "invisible watermark"
     *                                  set (see CharacterRegistry::SUSPICIOUS_CATEGORIES).
     */
    public function detect(string $text, ?array $categories = null): DetectionResult
    {
        $categories ??= CharacterRegistry::SUSPICIOUS_CATEGORIES;
        $length = ($text === '') ? 0 : (int) mb_strlen($text, 'UTF-8');

        if ($text === '') {
            return new DetectionResult([], 0);
        }

        $class = CharacterRegistry::characterClass($categories);
        if ($class === null) {
            return new DetectionResult([], $length);
        }

        $matches = [];
        if (!preg_match_all('/' . $class . '/u', $text, $matches, PREG_OFFSET_CAPTURE)) {
            return new DetectionResult([], $length);
        }

        // Aggregate occurrences by code point, recording character offsets.
        $byCodepoint = [];
        foreach ($matches[0] as [$char, $byteOffset]) {
            $codepoint = mb_ord($char, 'UTF-8');
            if ($codepoint === false) {
                continue;
            }
            $charOffset = (int) mb_strlen(substr($text, 0, $byteOffset), 'UTF-8');
            if (!isset($byCodepoint[$codepoint])) {
                $byCodepoint[$codepoint] = ['char' => $char, 'offsets' => []];
            }
            $byCodepoint[$codepoint]['offsets'][] = $charOffset;
        }

        // Order findings by their first appearance in the text.
        uasort($byCodepoint, static fn (array $a, array $b): int => ($a['offsets'][0] ?? 0) <=> ($b['offsets'][0] ?? 0));

        $findings = [];
        foreach ($byCodepoint as $codepoint => $data) {
            $findings[] = new Finding(
                $codepoint,
                $data['char'],
                CharacterRegistry::nameOf($codepoint),
                CharacterRegistry::categoryOf($codepoint) ?? 'unknown',
                count($data['offsets']),
                $data['offsets'],
            );
        }

        return new DetectionResult($findings, $length);
    }

    /**
     * Convenience predicate: does the text contain any suspicious characters?
     *
     * @param string[]|null $categories Categories to check (defaults to the
     *                                  suspicious set).
     */
    public function isClean(string $text, ?array $categories = null): bool
    {
        return $this->detect($text, $categories)->isClean();
    }

    /**
     * Checks if the text has mixed scripts (e.g., Latin mixed with Cyrillic/Greek) 
     * within the same word, which is a strong indicator of homoglyph watermarking.
     */
    public function hasPotentialHomoglyphs(string $text): bool
    {
        return (bool) preg_match('/(?:[a-zA-Z][\p{Cyrillic}\p{Greek}])|(?:[\p{Cyrillic}\p{Greek}][a-zA-Z])/u', $text);
    }

    // ------------------------------------------------------------------ //
    //  Internals                                                         //
    // ------------------------------------------------------------------ //

    private function isCategoryEnabled(string $category): bool
    {
        foreach (self::OPTION_CATEGORY as $option => $mapped) {
            if ($mapped === $category) {
                return $this->options[$option] ?? false;
            }
        }

        return false;
    }

    /**
     * The registry categories that the current options would remove or
     * normalize — i.e. the categories a clean() report should cover.
     *
     * @return string[]
     */
    private function activeCharacterCategories(): array
    {
        $categories = [];
        foreach (self::OPTION_CATEGORY as $option => $category) {
            if ($this->options[$option] ?? false) {
                $categories[] = $category;
            }
        }

        return $categories;
    }

    /**
     * preg_replace that never silently corrupts: on a PCRE failure (e.g.
     * malformed UTF-8) it returns the input unchanged rather than null.
     */
    private function pregReplace(string $pattern, string $replacement, string $subject): string
    {
        $result = preg_replace($pattern, $replacement, $subject);

        return $result ?? $subject;
    }
}
