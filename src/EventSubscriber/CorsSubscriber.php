<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpFoundation\Response;

class CorsSubscriber implements EventSubscriberInterface
{
    private string $corsAllowOrigin;

    public function __construct(string $corsAllowOrigin)
    {
        $this->corsAllowOrigin = $corsAllowOrigin;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 9999],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $origin = $request->headers->get('Origin');

        // If there's no origin header or it's not an API route, skip CORS check
        if (!$origin || !str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        // Check if origin matches allowed pattern
        if (!preg_match($this->corsAllowOrigin, $origin)) {
            $response = new Response(
                'CORS policy violation: Origin not allowed',
                Response::HTTP_FORBIDDEN
            );
            $event->setResponse($response);
            return;
        }
    }
} 