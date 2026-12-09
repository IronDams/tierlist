<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Service\CartoonCatalogSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\Console\Tester\CommandTester;

final class YoutubePlayerStateTest extends WebTestCase
{
    private const CSP_HEADER = 'Content-Security-Policy';
    private const EMBED_URL = 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0';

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

    private function createParty(KernelBrowser $client): string
    {
        $crawler = $client->request('GET', '/');
        $createForm = $crawler->selectButton('Créer une partie')->form();
        $client->submit($createForm);
        self::assertResponseRedirects();
        preg_match('#/host/([A-Z0-9]{6})$#', (string) $client->getResponse()->headers->get('Location'), $matches);
        $code = $matches[1];
        $client->followRedirect();

        return $code;
    }

    private function hostCookiesOf(KernelBrowser $client): array
    {
        return $client->getCookieJar()->all();
    }

    private function restoreCookies(KernelBrowser $client, array $cookies): void
    {
        $jar = $client->getCookieJar();
        $jar->clear();
        foreach ($cookies as $cookie) {
            $jar->set($cookie);
        }
    }

    private function setState(KernelBrowser $client, string $slug, string $status, ?string $video): void
    {
        $application = new Application($client->getKernel());
        $command = $application->find('app:cartoon:set-video');
        $tester = new CommandTester($command);
        $args = ['slug' => $slug, 'status' => $status];
        if ($video !== null) {
            $args['video'] = $video;
        }
        $tester->execute($args);
        self::assertSame(0, $tester->getStatusCode());
    }

    public function testVideoExposureIsConditionalAndCspIsApplied(): void
    {
        $client = static::createClient();
        $this->resetDatabase($client);
        $code = $this->createParty($client);
        $hostCookies = $this->hostCookiesOf($client);

        // 1. No session token: 403 (unchanged authorization)
        $this->restoreCookies($client, []);
        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseStatusCodeSame(403);

        // 2. Host starts the game; cartoon 1 has no video reference yet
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

        $client->request('GET', '/api/party/' . $code . '/state');
        self::assertResponseIsSuccessful();
        $response = $client->getResponse();
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // CSP applied on the state API response
        self::assertTrue($response->headers->has(self::CSP_HEADER));
        $csp = (string) $response->headers->get(self::CSP_HEADER);
        self::assertStringContainsString("img-src 'self' data: https://i.ytimg.com", $csp);
        self::assertStringContainsString("frame-src https://www.youtube-nocookie.com", $csp);
        self::assertStringContainsString("script-src 'self'", $csp);
        self::assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\\/]+=*'/", $csp);
        self::assertStringContainsString("style-src 'self' 'unsafe-inline'", $csp);
        self::assertStringContainsString("frame-ancestors 'self'", $csp);
        self::assertStringContainsString("base-uri 'self'", $csp);
        self::assertStringContainsString("form-action 'self'", $csp);

        $state = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($state['currentCartoon']);
        self::assertArrayNotHasKey('youtubeVideoId', $state['currentCartoon']);
        self::assertArrayNotHasKey('youtubeVideoStatus', $state['currentCartoon']);
        self::assertArrayNotHasKey('youtubeEmbedUrl', $state['currentCartoon']);
        // Fallback link still present
        self::assertArrayHasKey('genericUrl', $state['currentCartoon']);

        // 3. not_identified: fields still omitted
        $this->setState($client, 'myster-mask', 'not_identified', null);
        $client->request('GET', '/api/party/' . $code . '/state');
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('youtubeVideoId', $state['currentCartoon']);
        self::assertArrayNotHasKey('youtubeEmbedUrl', $state['currentCartoon']);

        // 4. embed_blocked: video exists but integration unavailable → fallback
        $this->setState($client, 'myster-mask', 'embed_blocked', 'dQw4w9WgXcQ');
        $client->request('GET', '/api/party/' . $code . '/state');
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('youtubeEmbedUrl', $state['currentCartoon']);
        self::assertArrayNotHasKey('youtubeVideoId', $state['currentCartoon']);

        // 5. identified: fields exposed, embed URL built server side, no autoplay
        $this->setState($client, 'myster-mask', 'identified', 'dQw4w9WgXcQ');
        $client->request('GET', '/api/party/' . $code . '/state');
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('dQw4w9WgXcQ', $state['currentCartoon']['youtubeVideoId']);
        self::assertSame('identified', $state['currentCartoon']['youtubeVideoStatus']);
        self::assertSame(self::EMBED_URL, $state['currentCartoon']['youtubeEmbedUrl']);
        self::assertStringNotContainsStringIgnoringCase('autoplay', (string) json_encode($state));

        // 6. Fallback remains: genericUrl untouched
        self::assertArrayHasKey('genericUrl', $state['currentCartoon']);

        // 7. CSP also applied on host and play screens (no regression)
        $client->request('GET', '/host/' . $code);
        self::assertResponseIsSuccessful();
        self::assertTrue($client->getResponse()->headers->has(self::CSP_HEADER));
        $pageNonce = [];
        self::assertSame(
            1,
            preg_match('/<script type="importmap" nonce="([^"]+)">/', (string) $client->getResponse()->getContent(), $pageNonce),
        );
        self::assertStringContainsString("'nonce-" . $pageNonce[1] . "'", (string) $client->getResponse()->headers->get(self::CSP_HEADER));
        self::assertStringNotContainsString('data:application/javascript,', (string) $client->getResponse()->getContent());
        self::assertMatchesRegularExpression('#<link rel="stylesheet" href="/assets/styles/app-[^"]+\.css">#', (string) $client->getResponse()->getContent());
        $page = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('id="youtube-thumbnail-btn"', $page);
        self::assertSame(1, preg_match('/<img\b(?=[^>]*\bid="youtube-thumbnail")[^>]*>/', $page, $thumbnailTag));
        self::assertStringNotContainsString(' src=', $thumbnailTag[0]);
        $this->restoreCookies($client, []);
        $client->request('GET', '/play/' . $code);
        self::assertTrue($client->getResponse()->isRedirect('/?code=' . $code));

        // 8. Command validation: invalid video reference and invalid status rejected
        $application = new Application($client->getKernel());
        $tester = new CommandTester($application->find('app:cartoon:set-video'));
        $tester->execute(['slug' => 'les-schtroumpfs', 'status' => 'identified', 'video' => 'https://evil.example.com/watch?v=dQw4w9WgXcQ']);
        self::assertSame(1, $tester->getStatusCode());
        $tester->execute(['slug' => 'les-schtroumpfs', 'status' => 'bogus_status']);
        self::assertSame(1, $tester->getStatusCode());
        $tester->execute(['slug' => 'les-schtroumpfs', 'status' => 'identified']);
        self::assertSame(1, $tester->getStatusCode());
        $tester->execute(['slug' => 'unknown-slug', 'status' => 'not_identified']);
        self::assertSame(1, $tester->getStatusCode());

        // 9. Idempotency: same input, same result
        $this->restoreCookies($client, $hostCookies);
        $this->setState($client, 'myster-mask', 'identified', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $client->request('GET', '/api/party/' . $code . '/state');
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(self::EMBED_URL, $state['currentCartoon']['youtubeEmbedUrl']);

        // 10. BR-05 preserved: second vote on the round still rejected with 409
        $crawler = $client->request('GET', '/');
        $client->submit($crawler->selectButton('Rejoindre')->form(['code' => $code, 'nickname' => 'Alice']));
        self::assertResponseRedirects('/play/' . $code);
        $client->followRedirect();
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
    }
}
