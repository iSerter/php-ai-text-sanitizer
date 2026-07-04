<?php
/**
 * DetectionResult — the outcome of scanning a string for invisible watermarks
 * and other suspicious characters. Immutable and safe to pass around.
 *
 * @package iSerter\AiTextSanitizer
 */

declare(strict_types=1);

namespace iSerter\AiTextSanitizer;

final class DetectionResult
{
    /**
     * @param Finding[] $findings One entry per distinct suspicious code point.
     * @param int       $length   Length (in characters) of the scanned text.
     */
    public function __construct(
        private readonly array $findings,
        private readonly int $length,
    ) {
    }

    /**
     * True when no suspicious characters were found.
     */
    public function isClean(): bool
    {
        return $this->findings === [];
    }

    /**
     * True when at least one suspicious character was found.
     */
    public function hasWatermarks(): bool
    {
        return $this->findings !== [];
    }

    /**
     * @return Finding[]
     */
    public function getFindings(): array
    {
        return $this->findings;
    }

    /**
     * Total number of suspicious characters found across all findings.
     */
    public function totalCount(): int
    {
        $total = 0;
        foreach ($this->findings as $finding) {
            $total += $finding->count;
        }

        return $total;
    }

    /**
     * Distinct categories represented in the findings.
     *
     * @return string[]
     */
    public function categories(): array
    {
        $categories = [];
        foreach ($this->findings as $finding) {
            $categories[$finding->category] = true;
        }

        return array_keys($categories);
    }

    /**
     * Length (in characters) of the text that was scanned.
     */
    public function scannedLength(): int
    {
        return $this->length;
    }

    /**
     * A compact, human-readable one-line summary — handy for logs.
     */
    public function summary(): string
    {
        if ($this->isClean()) {
            return 'clean (no suspicious characters)';
        }

        $parts = [];
        foreach ($this->findings as $finding) {
            $parts[] = sprintf('%s %s x%d', $finding->notation(), $finding->name, $finding->count);
        }

        return sprintf(
            '%d suspicious character(s) across %d code point(s): %s',
            $this->totalCount(),
            count($this->findings),
            implode('; ', $parts)
        );
    }

    /**
     * @return array{clean:bool, total:int, length:int, categories:string[], findings:array<int, array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'clean'      => $this->isClean(),
            'total'      => $this->totalCount(),
            'length'     => $this->length,
            'categories' => $this->categories(),
            'findings'   => array_map(static fn (Finding $f): array => $f->toArray(), $this->findings),
        ];
    }
}
