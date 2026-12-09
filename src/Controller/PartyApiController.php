<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\PartySession;
use App\Entity\Vote;
use App\Repository\CartoonRepository;
use App\Repository\ParticipantRepository;
use App\Repository\PartySessionRepository;
use App\Repository\VoteRepository;
use App\Service\TierCalculator;
use App\Service\VotesTableViewBuilder;
use App\Service\YoutubeVideoResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/party/{code}')]
final class PartyApiController extends AbstractController
{
    #[Route('/state', name: 'app_api_party_state', methods: ['GET'])]
    public function state(
        string $code,
        Request $request,
        PartySessionRepository $sessionRepository,
        ParticipantRepository $participantRepository,
        CartoonRepository $cartoonRepository,
        VoteRepository $voteRepository,
        TierCalculator $tierCalculator,
        VotesTableViewBuilder $votesTableBuilder,
        YoutubeVideoResolver $youtubeVideoResolver,
    ): JsonResponse {
        $party = $sessionRepository->findOneByCode($code);
        if ($party === null) {
            return $this->json(['error' => 'Party not found'], Response::HTTP_NOT_FOUND);
        }

        $hostToken = $request->getSession()->get('host_token_' . $party->getCode());
        $isHost = is_string($hostToken) && hash_equals($party->getHostToken(), $hostToken);

        $participantToken = $request->getSession()->get('participant_token_' . $party->getCode());
        $participant = is_string($participantToken)
            ? $participantRepository->findOneBySessionAndToken($party, $participantToken)
            : null;

        if (!$isHost && $participant === null) {
            return $this->json(['error' => 'Session authorization required'], Response::HTTP_FORBIDDEN);
        }

        $locale = $request->getLocale();
        $cartoons = $cartoonRepository->findBySnapshotIds($party->getCatalogSnapshotIds());
        $totalCartoons = count($cartoons);
        $currentIndex = $party->getCurrentCartoonIndex();
        $currentCartoon = $cartoons[$currentIndex] ?? null;

        $participants = [];
        foreach ($party->getParticipants() as $p) {
            $participants[] = ['nickname' => $p->getNickname()];
        }

        $currentCartoonData = null;
        $voteCount = 0;
        $hasVoted = false;
        $myVote = null;
        $roundResult = null;
        $votesTable = [];

        if ($currentCartoon !== null) {
            $currentCartoonData = [
                'id' => $currentCartoon->getId(),
                'slug' => $currentCartoon->getSlug(),
                'title' => $currentCartoon->getTitle($locale),
                'titleFr' => $currentCartoon->getTitleFr(),
                'titleRu' => $currentCartoon->getTitleRu(),
                'releaseYear' => $currentCartoon->getReleaseYear(),
                'imagePath' => '/' . ltrim($currentCartoon->getImagePath(), '/'),
                'genericUrl' => $currentCartoon->getGenericUrl(),
                'imageUrl' => $currentCartoon->getImageSourceUrl(),
                'imageLicense' => $currentCartoon->getImageLicense(),
            ];

            // FR-10: YouTube reference exposed only when the source status is
            // `identified` (embed URL built server side by the resolver, no
            // autoplay). Any other state keeps the generic-link fallback.
            $youtube = $youtubeVideoResolver->expose(
                $currentCartoon->getYoutubeVideoId(),
                $currentCartoon->getYoutubeVideoStatus(),
            );
            if ($youtube !== null) {
                $currentCartoonData += $youtube;
            }

            $votes = $voteRepository->findBySessionAndCartoon($party, $currentCartoon);
            $voteCount = count($votes);

            $votesTable = $votesTableBuilder->build($party->getParticipants(), $votes);

            if ($participant !== null) {
                $existingVote = $voteRepository->findOneBySessionParticipantCartoon($party, $participant, $currentCartoon);
                if ($existingVote !== null) {
                    $hasVoted = true;
                    $myVote = TierCalculator::valueToTier($existingVote->getTierValue());
                }
            }

            if ($party->getRoundStatus() === PartySession::ROUND_REVEALED) {
                $roundResult = $tierCalculator->computeFromVotes($votes);
            }
        }

        $upToIndex = match (true) {
            $party->getStatus() === PartySession::STATUS_WAITING => -1,
            $party->getStatus() === PartySession::STATUS_FINISHED => $totalCartoons - 1,
            $party->getRoundStatus() === PartySession::ROUND_REVEALED => $currentIndex,
            default => $currentIndex - 1,
        };

        $boardSummary = ['S' => [], 'A' => [], 'B' => [], 'C' => [], 'D' => []];
        if ($upToIndex >= 0) {
            $board = $tierCalculator->buildTierBoard($cartoons, $party->getVotes(), $upToIndex);
            foreach ($board['tiers'] as $tierKey => $items) {
                foreach ($items as $item) {
                    $boardSummary[$tierKey][] = [
                        'title' => $item['cartoon']->getTitle($locale),
                        'average' => $item['average'],
                        'imagePath' => '/' . ltrim($item['cartoon']->getImagePath(), '/'),
                    ];
                }
            }
        }

        $response = $this->json([
            'code' => $party->getCode(),
            'status' => $party->getStatus(),
            'roundStatus' => $party->getRoundStatus(),
            'currentCartoonIndex' => $currentIndex,
            'totalCartoons' => $totalCartoons,
            'participants' => $participants,
            'participantCount' => count($participants),
            'currentCartoon' => $currentCartoonData,
            'voteCount' => $voteCount,
            'hasVoted' => $hasVoted,
            'myVote' => $myVote,
            'roundResult' => $roundResult,
            'votesTable' => $votesTable,
            'board' => $boardSummary,
        ]);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    #[Route('/vote', name: 'app_api_party_vote', methods: ['POST'])]
    public function vote(
        string $code,
        Request $request,
        PartySessionRepository $sessionRepository,
        ParticipantRepository $participantRepository,
        CartoonRepository $cartoonRepository,
        VoteRepository $voteRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        $party = $sessionRepository->findOneByCode($code);
        if ($party === null) {
            return $this->json(['error' => 'Party not found'], Response::HTTP_NOT_FOUND);
        }

        $token = $request->getSession()->get('participant_token_' . $party->getCode());
        $participant = is_string($token) ? $participantRepository->findOneBySessionAndToken($party, $token) : null;
        if ($participant === null) {
            return $this->json(['error' => 'Participant not authenticated'], Response::HTTP_FORBIDDEN);
        }

        if ($party->getStatus() !== PartySession::STATUS_PLAYING || $party->getRoundStatus() !== PartySession::ROUND_VOTING) {
            return $this->json(['error' => 'Voting is closed'], Response::HTTP_CONFLICT);
        }

        $payload = json_decode($request->getContent(), true);
        $tier = is_array($payload) ? (string) ($payload['tier'] ?? '') : '';
        $tierValue = TierCalculator::tierToValue($tier);
        if ($tierValue === null) {
            return $this->json(['error' => 'Invalid tier'], Response::HTTP_BAD_REQUEST);
        }

        $cartoons = $cartoonRepository->findBySnapshotIds($party->getCatalogSnapshotIds());
        $cartoon = $cartoons[$party->getCurrentCartoonIndex()] ?? null;
        if ($cartoon === null) {
            return $this->json(['error' => 'No active cartoon'], Response::HTTP_CONFLICT);
        }

        if ($voteRepository->findOneBySessionParticipantCartoon($party, $participant, $cartoon) !== null) {
            return $this->json(['error' => 'Already voted'], Response::HTTP_CONFLICT);
        }

        $vote = new Vote($party, $participant, $cartoon, $tierValue);
        $em->persist($vote);
        $em->flush();

        $voteCount = count($voteRepository->findBySessionAndCartoon($party, $cartoon));

        return $this->json([
            'ok' => true,
            'tier' => TierCalculator::valueToTier($tierValue),
            'voteCount' => $voteCount,
        ]);
    }

    #[Route('/host-action', name: 'app_api_party_host_action', methods: ['POST'])]
    public function hostAction(
        string $code,
        Request $request,
        PartySessionRepository $sessionRepository,
        CartoonRepository $cartoonRepository,
        EntityManagerInterface $em,
    ): JsonResponse {
        $party = $sessionRepository->findOneByCode($code);
        if ($party === null) {
            return $this->json(['error' => 'Party not found'], Response::HTTP_NOT_FOUND);
        }

        $hostToken = $request->getSession()->get('host_token_' . $party->getCode());
        if (!is_string($hostToken) || !hash_equals($party->getHostToken(), $hostToken)) {
            return $this->json(['error' => 'Host authorization required'], Response::HTTP_FORBIDDEN);
        }

        $payload = json_decode($request->getContent(), true);
        $action = is_array($payload) ? (string) ($payload['action'] ?? '') : '';
        $cartoons = $cartoonRepository->findBySnapshotIds($party->getCatalogSnapshotIds());
        $totalCartoons = count($cartoons);

        if ($action === 'start' && $party->getStatus() === PartySession::STATUS_WAITING) {
            $party->setStatus($totalCartoons > 0 ? PartySession::STATUS_PLAYING : PartySession::STATUS_FINISHED);
            $party->setCurrentCartoonIndex(0);
            $party->setRoundStatus(PartySession::ROUND_VOTING);
        } elseif ($action === 'reveal' && $party->getStatus() === PartySession::STATUS_PLAYING) {
            $party->setRoundStatus(PartySession::ROUND_REVEALED);
        } elseif ($action === 'next' && $party->getStatus() === PartySession::STATUS_PLAYING) {
            $nextIndex = $party->getCurrentCartoonIndex() + 1;
            if ($nextIndex < $totalCartoons) {
                $party->setCurrentCartoonIndex($nextIndex);
                $party->setRoundStatus(PartySession::ROUND_VOTING);
            } else {
                $party->setStatus(PartySession::STATUS_FINISHED);
            }
        } else {
            return $this->json(['error' => 'Invalid action for current state'], Response::HTTP_BAD_REQUEST);
        }

        $em->flush();

        return $this->json([
            'ok' => true,
            'status' => $party->getStatus(),
            'roundStatus' => $party->getRoundStatus(),
            'currentCartoonIndex' => $party->getCurrentCartoonIndex(),
        ]);
    }
}
