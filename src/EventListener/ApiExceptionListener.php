<?php

namespace App\EventListener;

use App\Exception\ApiException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ApiExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        
        if (!$exception instanceof ApiException) {
            return;
        }

        $data = [
            'error' => $exception->getMessage()
        ];

        if ($exception->getErrors()) {
            $data['errors'] = $exception->getErrors();
        }

        $event->setResponse(new JsonResponse(
            $data,
            $exception->getStatusCode()
        ));
    }
} 