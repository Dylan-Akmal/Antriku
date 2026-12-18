<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Dilempar saat aturan antrean dilanggar. Laravel otomatis memanggil render().
 */
class QueueRuleException extends Exception
{
    public function __construct(
        string $message,
        private readonly int $status = 409,
        private readonly array $extra = [],
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(
            array_merge(['message' => $this->getMessage()], $this->extra),
            $this->status,
        );
    }
}