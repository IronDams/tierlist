<?php

declare(strict_types=1);

namespace App\Service;

/**
 * TECH-014: validates and sanitizes YouTube video references, and derives
 * the official privacy-enhanced embed URL (youtube-nocookie.com) from a
 * validated video ID. No autoplay parameter is ever emitted: playback is
 * always started manually by the user (FR-10). The embed URL is built
 * only here, server side, from a strictly validated ID.
 */
final class YoutubeVideoResolver
{
    public const STATUS_IDENTIFIED = 'identified';
    public const STATUS_NOT_IDENTIFIED = 'not_identified';
    public const STATUS_EMBED_BLOCKED = 'embed_blocked';

    public const ALLOWED_STATUSES = [
        self::STATUS_IDENTIFIED,
        self::STATUS_NOT_IDENTIFIED,
        self::STATUS_EMBED_BLOCKED,
    ];

    private const VIDEO_ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';
    private const EMBED_URL_TEMPLATE = 'https://www.youtube-nocookie.com/embed/%s?rel=0';

    /** Hosts allowed for YouTube URL parsing (raw video IDs bypass this list). */
    private const ALLOWED_URL_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'www.youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ];

    /**
     * Accepts a raw 11-character video ID or an https:// YouTube URL
     * (watch?v=, youtu.be/{id}, embed/{id}) and returns the sanitized
     * 11-character ID, or null when the input is rejected.
     */
    public function extractVideoId(string $input): ?string
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        if (preg_match(self::VIDEO_ID_PATTERN, $input) === 1) {
            return $input;
        }

        if (!filter_var($input, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($input);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        if ($parts['scheme'] !== 'https') {
            return null;
        }

        if (!in_array(strtolower($parts['host']), self::ALLOWED_URL_HOSTS, true)) {
            return null;
        }

        $query = [];
        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $candidate = $query['v'] ?? null;
        if (is_string($candidate) && preg_match(self::VIDEO_ID_PATTERN, $candidate) === 1) {
            return $candidate;
        }

        $path = trim($parts['path'] ?? '', '/');
        if ($path === '') {
            return null;
        }

        $segments = explode('/', $path);
        if (count($segments) === 2 && ($segments[0] === 'embed' || $segments[0] === 'shorts')) {
            $candidate = $segments[1];
            if (preg_match(self::VIDEO_ID_PATTERN, $candidate) === 1) {
                return $candidate;
            }

            return null;
        }

        if (count($segments) === 1 && str_ends_with(strtolower($parts['host']), 'youtu.be')) {
            $candidate = $segments[0];
            if (preg_match(self::VIDEO_ID_PATTERN, $candidate) === 1) {
                return $candidate;
            }
        }

        return null;
    }

    public function isValidStatus(?string $status): bool
    {
        return $status !== null && in_array($status, self::ALLOWED_STATUSES, true);
    }

    /**
     * Builds the official privacy-enhanced embed URL from a strictly
     * validated video ID. Never includes autoplay: playback starts only
     * on explicit user action (FR-10).
     */
    public function buildEmbedUrl(string $videoId): string
    {
        if (preg_match(self::VIDEO_ID_PATTERN, $videoId) !== 1) {
            throw new \InvalidArgumentException('Invalid YouTube video ID.');
        }

        return sprintf(self::EMBED_URL_TEMPLATE, $videoId);
    }

    /**
     * Resolves what may be exposed for a cartoon's stored video reference:
     * returns the payload (ID, status, server-built embed URL) only when
     * the status is `identified` and the stored ID is valid. Any other
     * state (not_identified, embed_blocked, NULL, invalid data) yields
     * null so the frontend keeps the existing generic-link fallback.
     */
    public function expose(?string $videoId, ?string $status): ?array
    {
        if ($status !== self::STATUS_IDENTIFIED) {
            return null;
        }

        if ($videoId === null || preg_match(self::VIDEO_ID_PATTERN, $videoId) !== 1) {
            return null;
        }

        return [
            'youtubeVideoId' => $videoId,
            'youtubeVideoStatus' => $status,
            'youtubeEmbedUrl' => $this->buildEmbedUrl($videoId),
        ];
    }
}
