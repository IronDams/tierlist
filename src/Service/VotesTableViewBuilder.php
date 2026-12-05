<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Participant;
use App\Entity\Vote;

/**
 * Builds the live votes table (FR-08) for the current round: one entry per
 * participant with the chosen tier or "not_voted". Minimized payload:
 * nickname + tier only, no tokens or internal ids.
 */
final class VotesTableViewBuilder
{
    public const NOT_VOTED = 'not_voted';

    /**
     * @param iterable<Participant> $participants
     * @param iterable<Vote>        $votes          votes cast for the current cartoon
     *
     * @return list<array{nickname: string, tier: string}>
     */
    public function build(iterable $participants, iterable $votes): array
    {
        $tierByParticipant = [];
        foreach ($votes as $vote) {
            $key = $vote->getParticipant()->getId() ?? spl_object_id($vote->getParticipant());
            $tierByParticipant[$key] = TierCalculator::valueToTier($vote->getTierValue()) ?? self::NOT_VOTED;
        }

        $table = [];
        foreach ($participants as $participant) {
            $key = $participant->getId() ?? spl_object_id($participant);
            $table[] = [
                'nickname' => $participant->getNickname(),
                'tier' => $tierByParticipant[$key] ?? self::NOT_VOTED,
            ];
        }

        return $table;
    }
}
