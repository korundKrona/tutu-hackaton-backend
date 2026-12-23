<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::RESPONSE)]
final class CacheControlListener
{
    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        if (!str_starts_with($path, '/api/') || str_starts_with($path, '/api/v1/')) {
            return;
        }

        $event->getResponse()->headers->set('Cache-Control', 'no-store');
    }
}
