<?php

namespace App\EventSubscriber;

use App\Attribute\RateLimited;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;

class RateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private RateLimiterFactory $apiBookLimiter
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ControllerEvent::class => 'onKernelController',
        ];
    }

    public function onKernelController(ControllerEvent $event): void
    {
        $controller = $event->getController();
        if (is_array($controller)) {
            $controller = $controller[0];
        }

        $reflectionClass = new \ReflectionClass($controller);
        $attributes = $reflectionClass->getAttributes(RateLimited::class);

        if (empty($attributes)) {
            return;
        }

        $limiter = $this->apiBookLimiter->create($event->getRequest()->getClientIp());
        $limit = $limiter->consume();
        
        if (!$limit->isAccepted()) {
            $waitTime = $limit->getRetryAfter()->getTimestamp() - time();
            throw new TooManyRequestsHttpException(
                $waitTime,
                'Too many requests. Please try again later.',
                null,
                ['Retry-After' => $waitTime]
            );
        }
    }
} 