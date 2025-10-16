<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use JMS\Serializer\SerializerInterface;
use JMS\Serializer\SerializationContext;

/**
 * Abstract API controller to provide common functionality for API controllers
 */
abstract class AbstractApiController extends AbstractController
{
    protected SerializerInterface $serializer;

    public function __construct(SerializerInterface $serializer)
    {
        $this->serializer = $serializer;
    }

    /**
     * Returns a JSON response with the given data and status code
     *
     * @param mixed $data The data to be returned as JSON
     * @param int $status The HTTP status code
     * @param array $headers Additional headers for the response
     * @param SerializationContext|null $context The serialization context
     * @return JsonResponse
     */
    protected function jsonResponse($data, int $status = 200, array $headers = [], ?SerializationContext $context = null): JsonResponse
    {
        if ($context === null) {
            $context = SerializationContext::create()
                ->enableMaxDepthChecks();
        }

        $json = $this->serializer->serialize($data, 'json', clone $context);
        return new JsonResponse($json, $status, $headers, true);
    }
} 