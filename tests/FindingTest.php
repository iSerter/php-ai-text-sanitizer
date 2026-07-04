<?php

declare(strict_types=1);

namespace iSerter\AiTextSanitizer\Tests;

use iSerter\AiTextSanitizer\Finding;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Finding::class)]
final class FindingTest extends TestCase
{
    public function test_constructor_sets_public_readonly_properties(): void
    {
        $finding = new Finding(
            codepoint: 0x200B,
            char: "\u{200B}",
            name: 'ZERO WIDTH SPACE',
            category: 'zero_width',
            count: 3,
            offsets: [0, 5, 10],
        );

        self::assertSame(0x200B, $finding->codepoint);
        self::assertSame("\u{200B}", $finding->char);
        self::assertSame('ZERO WIDTH SPACE', $finding->name);
        self::assertSame('zero_width', $finding->category);
        self::assertSame(3, $finding->count);
        self::assertSame([0, 5, 10], $finding->offsets);
    }

    public function test_notation_returns_U_plus_hex(): void
    {
        $finding = new Finding(0xFEFF, "\u{FEFF}", 'BOM', 'zero_width', 1, [0]);
        self::assertSame('U+FEFF', $finding->notation());
    }

    public function test_toArray_returns_expected_structure(): void
    {
        $finding = new Finding(0x2026, "\u{2026}", 'HORIZONTAL ELLIPSIS', 'ellipsis', 2, [3, 7]);

        $arr = $finding->toArray();

        self::assertSame(0x2026, $arr['codepoint']);
        self::assertSame('U+2026', $arr['notation']);
        self::assertSame('HORIZONTAL ELLIPSIS', $arr['name']);
        self::assertSame('ellipsis', $arr['category']);
        self::assertSame(2, $arr['count']);
        self::assertSame([3, 7], $arr['offsets']);
    }
}
