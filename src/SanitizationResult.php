<?php
/**
 * SanitizationResult — the cleaned text plus a report of exactly what was
 * stripped or normalized to produce it.
 *
 * @package iSerter\AiTextSanitizer
 */

declare(strict_types=1);

namespace iSerter\AiTextSanitizer;

final class SanitizationResult implements \Stringable
{
    /**
     * @param string          $text     The sanitized text.
     * @param string          $original The text before sanitization.
     * @param DetectionResult $report   What was found (and thus acted upon).
     */
    public function __construct(
        public readonly string $text,
        public readonly string $original,
        private readonly DetectionResult $report,
    ) {
    }

    /**
     * The sanitized text.
     */
    public function getText(): string
    {
        return $this->text;
    }

    /**
     * True when sanitization changed the input.
     */
    public function wasModified(): bool
    {
        return $this->text !== $this->original;
    }

    /**
     * Number of characters removed or replaced.
     */
    public function changedCount(): int
    {
        return $this->report->totalCount();
    }

    /**
     * The detection report describing what was removed or normalized.
     */
    public function getReport(): DetectionResult
    {
        return $this->report;
    }

    public function __toString(): string
    {
        return $this->text;
    }
}
