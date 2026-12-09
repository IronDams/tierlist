<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Cartoon;
use App\Entity\PartySession;
use App\Repository\CartoonRepository;
use App\Repository\PartySessionRepository;
use App\Service\PartyCodeGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PartyHostController extends AbstractController
{
    #[Route('/party/create', name: 'app_party_create', methods: ['POST'])]
    public function create(
        Request $request,
        PartyCodeGenerator $codeGenerator,
        CartoonRepository $cartoonRepository,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('create_party', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $code = $codeGenerator->generateUniqueCode();
        $hostToken = $codeGenerator->generateToken();
        $session = new PartySession($code, $hostToken);
        $session->setCatalogSnapshotIds(array_values(array_filter(array_map(
            static fn (Cartoon $cartoon): ?int => $cartoon->getId(),
            $cartoonRepository->findActiveOrdered(),
        ))));

        $em->persist($session);
        $em->flush();

        $request->getSession()->set('host_token_' . $code, $hostToken);

        return $this->redirectToRoute('app_party_host', ['code' => $code]);
    }

    #[Route('/host/{code}', name: 'app_party_host', methods: ['GET'])]
    public function host(
        string $code,
        Request $request,
        PartySessionRepository $sessionRepository,
        CartoonRepository $cartoonRepository,
    ): Response {
        $party = $sessionRepository->findOneByCode($code);
        if ($party === null) {
            throw $this->createNotFoundException('Party not found.');
        }

        $sessionToken = $request->getSession()->get('host_token_' . $party->getCode());
        if (!is_string($sessionToken) || !hash_equals($party->getHostToken(), $sessionToken)) {
            throw $this->createAccessDeniedException('Host authorization required.');
        }

        if ($party->getStatus() === PartySession::STATUS_FINISHED) {
            return $this->redirectToRoute('app_party_results', ['code' => $party->getCode()]);
        }

        $cartoons = $cartoonRepository->findBySnapshotIds($party->getCatalogSnapshotIds());

        return $this->render('party/host.html.twig', [
            'party' => $party,
            'totalCartoons' => count($cartoons),
        ]);
    }
}
