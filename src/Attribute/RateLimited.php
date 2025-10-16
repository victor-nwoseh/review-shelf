<?php

namespace App\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class RateLimited
{
    public function __construct(
        public string $limiter = 'api_books'
    ) {
    }
} 