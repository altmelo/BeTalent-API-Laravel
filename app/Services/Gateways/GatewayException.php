<?php

namespace App\Services\Gateways;

use RuntimeException;

class GatewayException extends RuntimeException
{
    public function __construct(string $message = 'Gateway error', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
