<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Cartoon;
use App\Entity\Participant;
use App\Entity\PartySession;
use App\Entity\Vote;
use App\Service\VotesTableViewBuilder;
use PHPUnit\Framework\TestCase;

final class VotesTableViewBuilderTest extends TestCase
{
    public function testBuildsWithTiersAndNotVotedInStableOrder(): void
    {
        $party = new PartySession('AB12CD', 'host-token');
        $cartoon = new Cartoon('tom-sawyer', 'Tom Sawyer', 'Том Сойер', 1980, 'images/cartoons/tom-sawyer.svg', 'https://example.com', 1);

        $alice = new Participant($party, 'Alice', 'tok-a');
        $boris = new Participant($party, 'Boris', 'tok-b');
        $clara = new Participant($party, 'Clara', 'tok-c');

        $this->setIds([$alice, $boris, $clara], [11, 12, 13]);

        $votes = [
            new Vote($party, $clara, $cartoon, 2), // C
            new Vote($party, $alice, $cartoon, 5), // S
        ];

        $table = (new VotesTableViewBuilder())->build([$alice, $boris, $clara], $votes);

        self::assertSame([
            ['nickname' => 'Alice', 'tier' => 'S'],
            ['nickname' => 'Boris', 'tier' => 'not_voted'],
            ['nickname' => 'Clara', 'tier' => 'C'],
        ], $table);
    }

    public function testBuildsWithoutVotesMarksEveryoneNotVoted(): void
    {
        $party = new PartySession('ZZZZZZ', 'host-token');
        $alice = new Participant($party, 'Alice', 'tok-a');
        $boris = new Participant($party, 'Boris', 'tok-b');
        $this->setIds([$alice, $boris], [1, 2]);

        $table = (new VotesTableViewBuilder())->build([$alice, $boris], []);

        self::assertSame([
            ['nickname' => 'Alice', 'tier' => 'not_voted'],
            ['nickname' => 'Boris', 'tier' => 'not_voted'],
        ], $table);
    }

    public function testBuildWithNoParticipantsReturnsEmptyList(): void
    {
        self::assertSame([], (new VotesTableViewBuilder())->build([], []));
    }

    /**
     * @param list<Participant> $participants
     * @param list<int>         $ids
     */
    private function setIds(array $participants, array $ids): void
    {
        foreach ($participants as $index => $participant) {
            $property = new \ReflectionProperty(Participant::class, 'id');
            $property->setValue($participant, $ids[$index]);
        }
    }
}
