<?php
/**
 * Finding — an immutable record of one suspicious code point discovered in a
 * piece of text, aggregated across every position at which it occurs.
 *
 * @package iSerter\AiTextSanitizer
 */

declare(strict_types=1);

namespace iSerter\AiTextSanitizer;

final class Finding
{
    /**
     * @param int   $codepoint The Unicode code point (e.g. 0x200B).
     * @param string $char      The literal character, as a UTF-8 string.
     * @param string $name      Human-readable Unicode name (best effort).
     * @param string $category  Registry category key (e.g. "zero_width").
     * @param int   $count      Number of occurrences in the scanned text.
     * @param int[] $offsets    Zero-based character offsets of each occurrence.
     */
    public function __construct(
        public readonly int $codepoint,
        public readonly string $char,
        public readonly string $name,
        public readonly string $category,
        public readonly int $count,
        public readonly array $offsets,
    ) {
    }

    /**
     * The conventional "U+XXXX" notation for this code point.
     */
    public function notation(): string
    {
        return CharacterRegistry::notation($this->codepoint);
    }

    /**
     * @return array{codepoint:int, notation:string, name:string, category:string, count:int, offsets:int[]}
     */
    public function toArray(): array
    {
        return [
            'codepoint' => $this->codepoint,
            'notation'  => $this->notation(),
            'name'      => $this->name,
            'category'  => $this->category,
            'count'     => $this->count,
            'offsets'   => $this->offsets,
        ];
    }
}
