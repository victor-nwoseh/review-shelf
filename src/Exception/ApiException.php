<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ApiException extends HttpException
{
    private array $errors = [];

    public static function notFound(string $message = 'Resource not found'): self
    {
        return new self(404, $message);
    }

    public static function badRequest(string $message = 'Bad request', array $errors = []): self
    {
        $exception = new self(400, $message);
        $exception->errors = $errors;
        return $exception;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
} 