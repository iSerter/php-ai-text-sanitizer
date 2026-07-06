<?php

declare(strict_types=1);

namespace iSerter\AiTextSanitizer\Tests;

use iSerter\AiTextSanitizer\DetectionResult;
use iSerter\AiTextSanitizer\Finding;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DetectionResult::class)]
final class DetectionResultTest extends TestCase
{
    public function test_isClean_true_when_no_findings(): void
    {
        $result = new DetectionResult([], 100);
        self::assertTrue($result->isClean());
    }

    public function test_isClean_false_when_findings_exist(): void
    {
        $result = new DetectionResult([$this->makeFinding()], 100);
        self::assertFalse($result->isClean());
    }

    public function test_hasWatermarks_inverse_of_isClean(): void
    {
        $clean = new DetectionResult([], 100);
        self::assertFalse($clean->hasWatermarks());

        $dirty = new DetectionResult([$this->makeFinding()], 100);
        self::assertTrue($dirty->hasWatermarks());
    }

    public function test_totalCount_sums_all_finding_counts(): void
    {
        $result = new DetectionResult([
            $this->makeFinding(codepoint: 0x200B, count: 2),
            $this->makeFinding(codepoint: 0xFEFF, count: 1),
        ], 100);

        self::assertSame(3, $result->totalCount());
    }

    public function test_totalCount_zero_when_clean(): void
    {
        $result = new DetectionResult([], 100);
        self::assertSame(0, $result->totalCount());
    }

    public function test_categories_returns_deduped_category_keys(): void
    {
        $result = new DetectionResult([
            $this->makeFinding(codepoint: 0x200B, category: 'zero_width'),
            $this->makeFinding(codepoint: 0xFEFF, category: 'zero_width'),
            $this->makeFinding(codepoint: 0x202F, category: 'space'),
        ], 100);

        self::assertEqualsCanonicalizing(['zero_width', 'space'], $result->categories());
    }

    public function test_scannedLength_returns_constructor_length(): void
    {
        $result = new DetectionResult([], 42);
        self::assertSame(42, $result->scannedLength());
    }

    public function test_summary_clean(): void
    {
        $result = new DetectionResult([], 50);
        self::assertSame('clean (no suspicious characters)', $result->summary());
    }

    public function test_summary_dirty(): void
    {
        $result = new DetectionResult([
            $this->makeFinding(codepoint: 0x200B, name: 'ZERO WIDTH SPACE', count: 2),
            $this->makeFinding(codepoint: 0xFEFF, name: 'ZERO WIDTH NO-BREAK SPACE (BOM)', count: 1),
        ], 100);

        $summary = $result->summary();

        self::assertStringContainsString('3 suspicious character(s)', $summary);
        self::assertStringContainsString('2 code point(s)', $summary);
        self::assertStringContainsString('U+200B ZERO WIDTH SPACE x2', $summary);
        self::assertStringContainsString('U+FEFF ZERO WIDTH NO-BREAK SPACE (BOM) x1', $summary);
    }

    public function test_toArray_returns_expected_structure(): void
    {
        $finding = $this->makeFinding(codepoint: 0x200B, name: 'ZWSP', category: 'zero_width', count: 1);
        $result = new DetectionResult([$finding], 50);

        $arr = $result->toArray();

        self::assertFalse($arr['clean']);
        self::assertSame(1, $arr['total']);
        self::assertSame(50, $arr['length']);
        self::assertSame(['zero_width'], $arr['categories']);
        self::assertCount(1, $arr['findings']);
        self::assertSame(0x200B, $arr['findings'][0]['codepoint']);
    }

    public function test_toArray_on_clean_result(): void
    {
        $result = new DetectionResult([], 42);

        $arr = $result->toArray();

        self::assertTrue($arr['clean']);
        self::assertSame(0, $arr['total']);
        self::assertSame(42, $arr['length']);
        self::assertSame([], $arr['categories']);
        self::assertSame([], $arr['findings']);
    }

    private function makeFinding(
        int $codepoint = 0x200B,
        string $name = 'test',
        string $category = 'test',
        int $count = 1,
    ): Finding {
        return new Finding(
            codepoint: $codepoint,
            char: mb_chr($codepoint, 'UTF-8') ?: '?',
            name: $name,
            category: $category,
            count: $count,
            offsets: array_fill(0, $count, 0),
        );
    }
}
