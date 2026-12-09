<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Participant;
use App\Entity\PartySession;
use App\Repository\CartoonRepository;
use App\Repository\ParticipantRepository;
use App\Repository\PartySessionRepository;
use App\Service\PartyCodeGenerator;
use App\Service\TierCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class PartyPlayController extends AbstractController
{
    #[Route('/party/join', name: 'app_party_join', methods: ['POST'])]
    public function join(
        Request $request,
        PartySessionRepository $sessionRepository,
        ParticipantRepository $participantRepository,
        PartyCodeGenerator $codeGenerator,
        EntityManagerInterface $em,
        TranslatorInterface $translator,
    ): Response {
        if (!$this->isCsrfTokenValid('join_party', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $code = strtoupper(trim((string) $request->request->get('code', '')));
        $nickname = trim((string) $request->request->get('nickname', ''));

        if (!preg_match('/^[A-Z0-9]{4,8}$/', $code)) {
            $this->addFlash('error', $translator->trans('error.invalid_code'));

            return $this->redirectToRoute('app_home');
        }

        if ($nickname === '' || mb_strlen($nickname) > 30) {
            $this->addFlash('error', $translator->trans('error.invalid_nickname'));

            return $this->redirectToRoute('app_home', ['code' => $code]);
        }

        $party = $sessionRepository->findOneByCode($code);
        if ($party === null) {
            $this->addFlash('error', $translator->trans('error.party_not_found'));

            return $this->redirectToRoute('app_home');
        }

        if ($party->getStatus() === PartySession::STATUS_FINISHED) {
            return $this->redirectToRoute('app_party_results', ['code' => $party->getCode()]);
        }

        $sessionKey = 'participant_token_' . $party->getCode();
        $existingToken = $request->getSession()->get($sessionKey);
        if (is_string($existingToken)) {
            $existing = $participantRepository->findOneBySessionAndToken($party, $existingToken);
            if ($existing !== null) {
                return $this->redirectToRoute('app_party_play', ['code' => $party->getCode()]);
            }
        }

        if ($participantRepository->findOneBySessionAndNickname($party, $nickname) !== null) {
            $this->addFlash('error', $translator->trans('error.nickname_taken'));

            return $this->redirectToRoute('app_home', ['code' => $code]);
        }

        $token = $codeGenerator->generateToken();
        $participant = new Participant($party, $nickname, $token);
        $em->persist($participant);
        $em->flush();

        $request->getSession()->set($sessionKey, $token);

        return $this->redirectToRoute('app_party_play', ['code' => $party->getCode()]);
    }

    #[Route('/play/{code}', name: 'app_party_play', methods: ['GET'])]
    public function play(
        string $code,
        Request $request,
        PartySessionRepository $sessionRepository,
        ParticipantRepository $participantRepository,
        CartoonRepository $cartoonRepository,
    ): Response {
        $party = $sessionRepository->findOneByCode($code);
        if ($party === null) {
            throw $this->createNotFoundException('Party not found.');
        }

        if ($party->getStatus() === PartySession::STATUS_FINISHED) {
            return $this->redirectToRoute('app_party_results', ['code' => $party->getCode()]);
        }

        $token = $request->getSession()->get('participant_token_' . $party->getCode());
        $participant = is_string($token) ? $participantRepository->findOneBySessionAndToken($party, $token) : null;
        if ($participant === null) {
            return $this->redirectToRoute('app_home', ['code' => $party->getCode()]);
        }

        return $this->render('party/play.html.twig', [
            'party' => $party,
            'participant' => $participant,
            'totalCartoons' => count($cartoonRepository->findBySnapshotIds($party->getCatalogSnapshotIds())),
        ]);
    }

    #[Route('/results/{code}', name: 'app_party_results', methods: ['GET'])]
    public function results(
        string $code,
        PartySessionRepository $sessionRepository,
        CartoonRepository $cartoonRepository,
        TierCalculator $tierCalculator,
    ): Response {
        $party = $sessionRepository->findOneByCode($code);
        if ($party === null) {
            throw $this->createNotFoundException('Party not found.');
        }

        $cartoons = $cartoonRepository->findBySnapshotIds($party->getCatalogSnapshotIds());
        $board = $tierCalculator->buildTierBoard($cartoons, $party->getVotes());

        return $this->render('party/results.html.twig', [
            'party' => $party,
            'board' => $board,
            'tiers' => TierCalculator::TIERS,
        ]);
    }
}
