<?php

declare(strict_types=1);

namespace iSerter\AiTextSanitizer\Tests;

use iSerter\AiTextSanitizer\DetectionResult;
use iSerter\AiTextSanitizer\SanitizationResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SanitizationResult::class)]
final class SanitizationResultTest extends TestCase
{
    private DetectionResult $cleanReport;
    private DetectionResult $dirtyReport;

    protected function setUp(): void
    {
        $this->cleanReport = new DetectionResult([], 10);
        $this->dirtyReport = new DetectionResult([
            new \iSerter\AiTextSanitizer\Finding(0x200B, "\u{200B}", 'ZWSP', 'zero_width', 2, [0, 5]),
        ], 10);
    }

    public function test_getText_returns_sanitized_text(): void
    {
        $result = new SanitizationResult('hello', 'hello world', $this->cleanReport);
        self::assertSame('hello', $result->getText());
    }

    public function test_wasModified_true_when_text_differs(): void
    {
        $result = new SanitizationResult('hello', 'hello world', $this->dirtyReport);
        self::assertTrue($result->wasModified());
    }

    public function test_wasModified_false_when_text_same(): void
    {
        $result = new SanitizationResult('hello', 'hello', $this->cleanReport);
        self::assertFalse($result->wasModified());
    }

    public function test_changedCount_returns_report_total(): void
    {
        $result = new SanitizationResult('hello', 'hello world', $this->dirtyReport);
        self::assertSame(2, $result->changedCount());
    }

    public function test_getReport_returns_detection_result(): void
    {
        $result = new SanitizationResult('hello', 'hello world', $this->dirtyReport);
        self::assertSame($this->dirtyReport, $result->getReport());
    }

    public function test_toString_returns_sanitized_text(): void
    {
        $result = new SanitizationResult('cleaned', 'original', $this->cleanReport);
        self::assertSame('cleaned', (string) $result);
    }
}
