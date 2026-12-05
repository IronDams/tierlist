<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Participant;
use App\Repository\ParticipantRepository;
use App\Repository\PartySessionRepository;
use App\Service\CartoonCatalogSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

final class VotesTableAccessTest extends WebTestCase
{
    private function resetDatabase(KernelBrowser $client): void
    {
        $container = $client->getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $em->getConfiguration()->setUseSchemaEditorApi(true);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        /** @var CartoonCatalogSeeder $seeder */
        $seeder = $container->get(CartoonCatalogSeeder::class);
        $seeder->seed(false);
    }

    /** @param list<Cookie> $cookies */
    private function restoreCookies(KernelBrowser $client, array $cookies): void
    {
        $jar = $client->getCookieJar();
        $jar->clear();
        foreach ($cookies as $cookie) {
            $jar->set($cookie);
        }
    }

    /**
     * @return array{code: string, hostCookies: list<Cookie>, playerCookies: list<Cookie>, player2Cookies: list<Cookie>}
     */
    private function createPartyWithTwoPlayers(KernelBrowser $client): array
    {
        $crawler = $client->request('GET', '/');
        $createForm = $crawler->selectButton('Créer une partie')->form();
        $client->submit($createForm);
        self::assertResponseRedirects();
        preg_match('#/host/([A-Z0-9]{6})$#', (string) $client->getResponse()->headers->get('Location'), $matches);
        $code = $matches[1];
        $client->followRedirect();
        $hostCookies = $client->getCookieJar()->all();

        $this->restoreCookies($client, []);
        $crawler = $client->request('GET', '/');
        $client->submit($crawler->selectButton('Rejoindre')->form(['code' => $code, 'nickname' => 'Alice']));
        self::assertResponseRedirects('/play/' . $code);
        $client->followRedirect();
        $playerCookies = $client->getCookieJar()->all();

        $this->restoreCookies($client, []);
        $crawler = $client->request('GET', '/');
        $client->submit($crawler->selectButton('Rejoindre')->form(['code' => $code, 'nickname' => 'Boris']));
        self::assertResponseRedirects('/play/' . $code);
        $client->followRedirect();
        $player2Cookies = $client->getCookieJar()->all();

        return ['code' => $code, 'hostCookies' => $hostCookies, 'playerCookies' => $playerCookies, 'player2Cookies' => $player2Cookies];
    }

    private function hostAction(KernelBrowser $client, string $code, string $action): void
    {
        $client->request(
            'POST',
            '/api/party/' . $code . '/host-action',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['action' => $action], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
    }

    private function vote(KernelBrowser $client, string $code, string $tier): void
    {
        $client->request(
            'POST',
            '/api/party/' . $code . '/vote',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['tier' => $tier], JSON_THROW_ON_ERROR),
        );
    }

    public function testUnauthorizedAccessIsRejectedAndAuthorizedMembersSeeVotesTable(): void
    {
        $client = static::createClient();
        $this->resetDatabase($client);
        $party = $this->createPartyWithTwoPlayers($client);
        $code = $party['code'];

        // 1. Unknown session: 404
        $this->restoreCookies($client, []);
        $client->request('GET', '/api/party/NOPE99/state');
        self::assertResponseStatusCodeSame(404);

        // 2. No token at all: 403, no votesTable exposed
        $this->restoreCookies($client, []);
        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseStatusCodeSame(403);
        $body = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('votesTable', $body);
        self::assertStringNotContainsString('Alice', $body);

        // 3. Host starts the game, Alice votes S
        $this->restoreCookies($client, $party['hostCookies']);
        $this->hostAction($client, $code, 'start');

        $this->restoreCookies($client, $party['playerCookies']);
        $this->vote($client, $code, 'S');
        self::assertResponseIsSuccessful();

        // 4. Host sees the votes table (Alice S, Boris not_voted), no-store, minimized payload
        $this->restoreCookies($client, $party['hostCookies']);
        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseIsSuccessful();
        self::assertResponseHasHeader('Cache-Control');
        self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'));
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([
            ['nickname' => 'Alice', 'tier' => 'S'],
            ['nickname' => 'Boris', 'tier' => 'not_voted'],
        ], $state['votesTable']);
        self::assertArrayNotHasKey('participant_token_' . $code, $state);
        self::assertArrayNotHasKey('host_token_' . $code, $state);
        self::assertSame(['nickname', 'tier'], array_keys($state['votesTable'][0]));

        // 5. Player also sees the table, with her own vote reflected
        $this->restoreCookies($client, $party['playerCookies']);
        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseIsSuccessful();
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('S', $state['myVote']);
        self::assertTrue($state['hasVoted']);
        self::assertSame([
            ['nickname' => 'Alice', 'tier' => 'S'],
            ['nickname' => 'Boris', 'tier' => 'not_voted'],
        ], $state['votesTable']);

        // 6. BR-05 preserved: a second vote is still rejected with 409
        $this->vote($client, $code, 'A');
        self::assertResponseStatusCodeSame(409);

        // 7. Boris votes C: table updates on next state poll
        $this->restoreCookies($client, $party['player2Cookies']);
        $this->vote($client, $code, 'C');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseIsSuccessful();
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('C', $state['myVote']);
        self::assertSame([
            ['nickname' => 'Alice', 'tier' => 'S'],
            ['nickname' => 'Boris', 'tier' => 'C'],
        ], $state['votesTable']);
    }

    public function testStaleForeignTokenIsRejected(): void
    {
        $client = static::createClient();
        $this->resetDatabase($client);
        $party = $this->createPartyWithTwoPlayers($client);
        $code = $party['code'];

        $this->restoreCookies($client, $party['hostCookies']);
        $this->hostAction($client, $code, 'start');

        // Rotate Boris' token in the DB: his browser session now holds a token
        // that matches no participant of this session (foreign token).
        $container = $client->getContainer();
        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        /** @var ParticipantRepository $participants */
        $participants = $container->get(ParticipantRepository::class);
        /** @var PartySessionRepository $sessions */
        $sessions = $container->get(PartySessionRepository::class);
        $session = $sessions->findOneBy(['code' => $code]);
        self::assertNotNull($session);
        $boris = $participants->findOneBySessionAndNickname($session, 'Boris');
        self::assertNotNull($boris);
        $property = new \ReflectionProperty(Participant::class, 'participantToken');
        $property->setValue($boris, 'rotated-token-value');
        $em->flush();

        $this->restoreCookies($client, $party['player2Cookies']);
        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseStatusCodeSame(403);
        $body = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('votesTable', $body);

        // The rotated-token participant cannot vote either (403, vote endpoint unchanged)
        $this->vote($client, $code, 'S');
        self::assertResponseStatusCodeSame(403);
    }
}
