<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\TierCalculator;
use PHPUnit\Framework\TestCase;

final class TierCalculatorTest extends TestCase
{
    public function testEmptyVotesReturnsNullTier(): void
    {
        $calculator = new TierCalculator();
        $result = $calculator->computeFromValues([]);

        self::assertNull($result['tier']);
        self::assertNull($result['average']);
        self::assertSame(0, $result['voteCount']);
    }

    public function testAverageRoundingMapsToExpectedTiers(): void
    {
        $calculator = new TierCalculator();

        // 5 + 4 = 4.5 -> rounds half up to 5 (S)
        $resS = $calculator->computeFromValues([5, 4]);
        self::assertSame('S', $resS['tier']);
        self::assertSame(4.5, $resS['average']);
        self::assertSame(2, $resS['voteCount']);

        // 5 + 3 + 3 = 3.67 -> rounds to 4 (A)
        $resA = $calculator->computeFromValues([5, 3, 3]);
        self::assertSame('A', $resA['tier']);

        // 5 + 1 = 3.0 -> B
        $resB = $calculator->computeFromValues([5, 1]);
        self::assertSame('B', $resB['tier']);

        // 2 + 2 + 1 = 1.67 -> C
        $resC = $calculator->computeFromValues([2, 2, 1]);
        self::assertSame('C', $resC['tier']);

        // 1 + 1 + 2 = 1.33 -> D
        $resD = $calculator->computeFromValues([1, 1, 2]);
        self::assertSame('D', $resD['tier']);
    }

    public function testInvalidValueThrowsException(): void
    {
        $calculator = new TierCalculator();
        $this->expectException(\InvalidArgumentException::class);
        $calculator->computeFromValues([6]);
    }
}
