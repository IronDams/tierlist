<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\YoutubeVideoResolver;
use PHPUnit\Framework\TestCase;

final class YoutubeVideoResolverTest extends TestCase
{
    private YoutubeVideoResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new YoutubeVideoResolver();
    }

    public function testAcceptsValidRawVideoId(): void
    {
        self::assertSame('dQw4w9WgXcQ', $this->resolver->extractVideoId('dQw4w9WgXcQ'));
        self::assertSame('ABCabc-_012', $this->resolver->extractVideoId('ABCabc-_012'));
        self::assertSame('11111111111', $this->resolver->extractVideoId(' 11111111111 '));
    }

    public function testRejectsInvalidRawIds(): void
    {
        self::assertNull($this->resolver->extractVideoId('short7char'));
        self::assertNull($this->resolver->extractVideoId('this-id-is-way-too-long'));
        self::assertNull($this->resolver->extractVideoId('has!special'));
        self::assertNull($this->resolver->extractVideoId('spaces inside'));
        self::assertNull($this->resolver->extractVideoId(''));
        self::assertNull($this->resolver->extractVideoId('11ch_ar$xyz'));
    }

    public function testAcceptsWatchUrl(): void
    {
        self::assertSame(
            'dQw4w9WgXcQ',
            $this->resolver->extractVideoId('https://www.youtube.com/watch?v=dQw4w9WgXcQ'),
        );
        self::assertSame(
            'dQw4w9WgXcQ',
            $this->resolver->extractVideoId('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s'),
        );
        self::assertSame(
            'dQw4w9WgXcQ',
            $this->resolver->extractVideoId('https://m.youtube.com/watch?v=dQw4w9WgXcQ'),
        );
    }

    public function testAcceptsShortUrl(): void
    {
        self::assertSame(
            'dQw4w9WgXcQ',
            $this->resolver->extractVideoId('https://youtu.be/dQw4w9WgXcQ'),
        );
        self::assertSame(
            'dQw4w9WgXcQ',
            $this->resolver->extractVideoId('https://youtu.be/dQw4w9WgXcQ?t=10'),
        );
    }

    public function testAcceptsEmbedUrl(): void
    {
        self::assertSame(
            'dQw4w9WgXcQ',
            $this->resolver->extractVideoId('https://www.youtube.com/embed/dQw4w9WgXcQ'),
        );
        self::assertSame(
            'dQw4w9WgXcQ',
            $this->resolver->extractVideoId('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0'),
        );
    }

    public function testRejectsForeignDomainsAndSchemes(): void
    {
        self::assertNull($this->resolver->extractVideoId('http://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        self::assertNull($this->resolver->extractVideoId('https://evil.example.com/watch?v=dQw4w9WgXcQ'));
        self::assertNull($this->resolver->extractVideoId('https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ'));
        self::assertNull($this->resolver->extractVideoId('https://vimeo.com/12345678901'));
        self::assertNull($this->resolver->extractVideoId('ftp://youtu.be/dQw4w9WgXcQ'));
        self::assertNull($this->resolver->extractVideoId('javascript:alert(1)'));
    }

    public function testRejectsWellFormedUrlWithBadId(): void
    {
        self::assertNull($this->resolver->extractVideoId('https://www.youtube.com/watch?v=too_short'));
        self::assertNull($this->resolver->extractVideoId('https://youtu.be/notanid11'));
        self::assertNull($this->resolver->extractVideoId('https://www.youtube.com/watch'));
        self::assertNull($this->resolver->extractVideoId('https://www.youtube.com/playlist?list=PL1234567890'));
    }

    public function testStatusesValidatedAgainstEnum(): void
    {
        self::assertTrue($this->resolver->isValidStatus('identified'));
        self::assertTrue($this->resolver->isValidStatus('not_identified'));
        self::assertTrue($this->resolver->isValidStatus('embed_blocked'));
        self::assertFalse($this->resolver->isValidStatus(' Identified '));
        self::assertFalse($this->resolver->isValidStatus('unknown'));
        self::assertFalse($this->resolver->isValidStatus(''));
        self::assertFalse($this->resolver->isValidStatus(null));
    }

    public function testBuildsExactEmbedUrlWithoutAutoplay(): void
    {
        self::assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            $this->resolver->buildEmbedUrl('dQw4w9WgXcQ'),
        );
        self::assertStringNotContainsString('autoplay', $this->resolver->buildEmbedUrl('dQw4w9WgXcQ'));
    }

    public function testBuildEmbedUrlRejectsInvalidId(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->resolver->buildEmbedUrl('"><script>');
    }

    public function testExposeOnlyForIdentifiedWithValidId(): void
    {
        $expected = [
            'youtubeVideoId' => 'dQw4w9WgXcQ',
            'youtubeVideoStatus' => 'identified',
            'youtubeEmbedUrl' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
        ];
        self::assertSame($expected, $this->resolver->expose('dQw4w9WgXcQ', 'identified'));
    }

    public function testExposeReturnsNullForFallbackStates(): void
    {
        self::assertNull($this->resolver->expose('dQw4w9WgXcQ', 'not_identified'));
        self::assertNull($this->resolver->expose('dQw4w9WgXcQ', 'embed_blocked'));
        self::assertNull($this->resolver->expose('dQw4w9WgXcQ', null));
        self::assertNull($this->resolver->expose(null, 'not_identified'));
        self::assertNull($this->resolver->expose(null, null));
        self::assertNull($this->resolver->expose('bad-id-12', 'identified'));
        self::assertNull($this->resolver->expose(null, 'identified'));
    }
}
