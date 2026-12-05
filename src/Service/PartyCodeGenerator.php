<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\PartySessionRepository;

final class PartyCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly ?PartySessionRepository $sessionRepository = null,
    ) {
    }

    public function generateUniqueCode(int $length = 6): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = $this->generateRawCode($length);
            if ($this->sessionRepository === null || $this->sessionRepository->findOneByCode($code) === null) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique party code.');
    }

    public function generateRawCode(int $length = 6): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $code;
    }

    public function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }
}
