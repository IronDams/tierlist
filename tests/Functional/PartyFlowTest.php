<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Service\CartoonCatalogSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

final class PartyFlowTest extends WebTestCase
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

    public function testBilingualHomeAndFullPartyFlow(): void
    {
        $client = static::createClient();
        $this->resetDatabase($client);

        // 1. Home page in FR, switch to RU, switch back to FR
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Tier List Party', (string) $client->getResponse()->getContent());

        $client->request('GET', '/locale/ru');
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Присоединиться к игре', (string) $client->getResponse()->getContent());

        $client->request('GET', '/locale/fr');
        $crawler = $client->request('GET', '/');

        // 2. Host creates a party
        $createForm = $crawler->selectButton('Créer une partie')->form();
        $client->submit($createForm);
        self::assertResponseRedirects();
        $location = (string) $client->getResponse()->headers->get('Location');
        self::assertMatchesRegularExpression('#/host/([A-Z0-9]{6})$#', $location);
        preg_match('#/host/([A-Z0-9]{6})$#', $location, $matches);
        $code = $matches[1];

        $client->followRedirect();
        self::assertResponseIsSuccessful();
        $hostCookies = $client->getCookieJar()->all();

        // 3. Another client (fresh cookie jar) without host token cannot access host page or host-action
        $this->restoreCookies($client, []);
        $client->request('GET', '/host/' . $code);
        self::assertResponseStatusCodeSame(403);

        $client->request(
            'POST',
            '/api/party/' . $code . '/host-action',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['action' => 'start'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(403);

        // 4. Player 1 joins via code + nickname
        $homeCrawler1 = $client->request('GET', '/');
        $joinForm1 = $homeCrawler1->selectButton('Rejoindre')->form([
            'code' => $code,
            'nickname' => 'Alex',
        ]);
        $client->submit($joinForm1);
        self::assertResponseRedirects('/play/' . $code);
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        $player1Cookies = $client->getCookieJar()->all();

        // 5. Player 2 cannot reuse nickname "Alex", then joins as "Masha"
        $this->restoreCookies($client, []);
        $homeCrawler2 = $client->request('GET', '/');
        $client->submit($homeCrawler2->selectButton('Rejoindre')->form([
            'code' => $code,
            'nickname' => 'Alex',
        ]));
        self::assertResponseRedirects('/?code=' . $code);

        $homeCrawler2 = $client->request('GET', '/');
        $client->submit($homeCrawler2->selectButton('Rejoindre')->form([
            'code' => $code,
            'nickname' => 'Masha',
        ]));
        self::assertResponseRedirects('/play/' . $code);
        $player2Cookies = $client->getCookieJar()->all();

        // 6. Host starts the game
        $this->restoreCookies($client, $hostCookies);
        $client->request(
            'POST',
            '/api/party/' . $code . '/host-action',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['action' => 'start'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        // 7. Player 1 votes S (5), duplicate vote rejected (409)
        $this->restoreCookies($client, $player1Cookies);
        $client->request(
            'POST',
            '/api/party/' . $code . '/vote',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['tier' => 'S'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request(
            'POST',
            '/api/party/' . $code . '/vote',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['tier' => 'A'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);

        // 8. Player 2 votes C (2) -> average (5 + 2) / 2 = 3.5 -> rounded to 4 (A)
        $this->restoreCookies($client, $player2Cookies);
        $client->request(
            'POST',
            '/api/party/' . $code . '/vote',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['tier' => 'C'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        // 9. Host reveals round
        $this->restoreCookies($client, $hostCookies);
        $client->request(
            'POST',
            '/api/party/' . $code . '/host-action',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['action' => 'reveal'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        // 10. State API reflects revealed tier A and average 3.5
        $this->restoreCookies($client, $player1Cookies);
        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseIsSuccessful();
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('revealed', $state['roundStatus']);
        self::assertSame('A', $state['roundResult']['tier']);
        self::assertSame(3.5, $state['roundResult']['average']);
        self::assertSame(2, $state['roundResult']['voteCount']);

        // 11. Results page renders the first active snapshot entry in tier A
        $client->request('GET', '/results/' . $code);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Myster Mask', (string) $client->getResponse()->getContent());
    }
}
