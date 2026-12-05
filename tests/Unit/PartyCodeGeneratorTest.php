<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\PartyCodeGenerator;
use PHPUnit\Framework\TestCase;

final class PartyCodeGeneratorTest extends TestCase
{
    public function testGenerateRawCodeUsesUnambiguousAlphabet(): void
    {
        $generator = new PartyCodeGenerator();
        for ($i = 0; $i < 20; $i++) {
            $code = $generator->generateRawCode(6);
            self::assertSame(6, strlen($code));
            self::assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $code);
        }
    }

    public function testGenerateTokenReturnsHex64Chars(): void
    {
        $generator = new PartyCodeGenerator();
        $token = $generator->generateToken();
        self::assertSame(64, strlen($token));
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }
}
