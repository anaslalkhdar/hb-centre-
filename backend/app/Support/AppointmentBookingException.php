<?php

namespace App\Support;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class AppointmentBookingException extends RuntimeException implements Responsable
{
    /**
     * @param  array<string, list<string>>  $fieldErrors
     */
    public function __construct(
        public readonly string $conflictCode,
        public readonly array $fieldErrors,
    ) {
        $first = $fieldErrors[array_key_first($fieldErrors)][0] ?? 'Créneau indisponible.';
        parent::__construct($first);
    }

    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->conflictCode,
            'errors' => $this->fieldErrors,
        ], 422);
    }
}
