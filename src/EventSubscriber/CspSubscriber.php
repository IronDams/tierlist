<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * TECH-015: adds a strict Content-Security-Policy header to every response.
 * The YouTube official player (FR-10) is served from youtube-nocookie.com:
 * this domain is the only third-party frame origin allowed. `unsafe-inline`
 * is limited to styles, matching the inline style attributes already used
 * by the existing templates; no inline script is allowed.
 */
final class CspSubscriber implements EventSubscriberInterface
{
    public const POLICY = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-src https://www.youtube-nocookie.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'";

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => [['onKernelResponse', 0]],
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        $event->getResponse()->headers->set('Content-Security-Policy', self::POLICY);
    }
}
