<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Cartoon;
use App\Entity\Vote;

final class TierCalculator
{
    public const TIER_MAP = [
        5 => 'S',
        4 => 'A',
        3 => 'B',
        2 => 'C',
        1 => 'D',
    ];

    public const VALUE_MAP = [
        'S' => 5,
        'A' => 4,
        'B' => 3,
        'C' => 2,
        'D' => 1,
    ];

    public const TIERS = ['S', 'A', 'B', 'C', 'D'];

    public static function tierToValue(string $tier): ?int
    {
        return self::VALUE_MAP[strtoupper(trim($tier))] ?? null;
    }

    public static function valueToTier(int $value): ?string
    {
        return self::TIER_MAP[$value] ?? null;
    }

    /**
     * @param list<int> $values
     *
     * @return array{tier: ?string, average: ?float, voteCount: int}
     */
    public function computeFromValues(array $values): array
    {
        $count = count($values);
        if ($count === 0) {
            return ['tier' => null, 'average' => null, 'voteCount' => 0];
        }

        $sum = 0;
        foreach ($values as $value) {
            if ($value < 1 || $value > 5) {
                throw new \InvalidArgumentException(sprintf('Invalid tier value %d; expected 1..5.', $value));
            }
            $sum += $value;
        }

        $average = round($sum / $count, 2);
        $rounded = (int) round($sum / $count, 0, PHP_ROUND_HALF_UP);
        $rounded = max(1, min(5, $rounded));

        return [
            'tier' => self::TIER_MAP[$rounded],
            'average' => $average,
            'voteCount' => $count,
        ];
    }

    /**
     * @param iterable<Vote> $votes
     *
     * @return array{tier: ?string, average: ?float, voteCount: int}
     */
    public function computeFromVotes(iterable $votes): array
    {
        $values = [];
        foreach ($votes as $vote) {
            $values[] = $vote->getTierValue();
        }

        return $this->computeFromValues($values);
    }

    /**
     * @param list<Cartoon>  $cartoons
     * @param iterable<Vote> $allVotes
     *
     * @return array{
     *     tiers: array<string, list<array{cartoon: Cartoon, average: float, voteCount: int}>>,
     *     unranked: list<Cartoon>
     * }
     */
    public function buildTierBoard(array $cartoons, iterable $allVotes, ?int $upToIndex = null): array
    {
        $votesByCartoon = [];
        foreach ($allVotes as $vote) {
            $cartoonId = $vote->getCartoon()->getId();
            if ($cartoonId !== null) {
                $votesByCartoon[$cartoonId][] = $vote->getTierValue();
            }
        }

        $tiers = ['S' => [], 'A' => [], 'B' => [], 'C' => [], 'D' => []];
        $unranked = [];

        foreach ($cartoons as $index => $cartoon) {
            if ($upToIndex !== null && $index > $upToIndex) {
                break;
            }
            $cartoonId = $cartoon->getId();
            $result = $this->computeFromValues($cartoonId !== null ? ($votesByCartoon[$cartoonId] ?? []) : []);
            if ($result['tier'] === null || $result['average'] === null) {
                $unranked[] = $cartoon;
                continue;
            }
            $tiers[$result['tier']][] = [
                'cartoon' => $cartoon,
                'average' => $result['average'],
                'voteCount' => $result['voteCount'],
            ];
        }

        return ['tiers' => $tiers, 'unranked' => $unranked];
    }
}
