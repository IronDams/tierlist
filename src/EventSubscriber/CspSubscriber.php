<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * TECH-015: adds a strict Content-Security-Policy header to every response.
 * The YouTube player (FR-10) is served from youtube-nocookie.com, and its
 * thumbnail is loaded from i.ytimg.com only after user action. `unsafe-inline`
 * is limited to styles, matching the inline style attributes already used
 * by the existing templates; no inline script is allowed.
 */
final class CspSubscriber implements EventSubscriberInterface
{
    public const POLICY = "default-src 'self'; script-src 'self' 'nonce-%s'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://i.ytimg.com; frame-src https://www.youtube-nocookie.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'";

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [['onKernelRequest', 0]],
            KernelEvents::RESPONSE => [['onKernelResponse', 0]],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $event->getRequest()->attributes->set('_csp_nonce', base64_encode(random_bytes(18)));
        }
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        $nonce = $event->getRequest()->attributes->get('_csp_nonce');
        if (!is_string($nonce)) {
            $nonce = base64_encode(random_bytes(18));
        }

        $event->getResponse()->headers->set('Content-Security-Policy', sprintf(self::POLICY, $nonce));
    }
}
