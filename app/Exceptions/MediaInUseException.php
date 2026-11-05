<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class MediaInUseException extends RuntimeException
{
    /**
     * @param  list<array{type: string, id: int, label: string}>  $usages
     */
    public function __construct(public readonly array $usages)
    {
        parent::__construct('This file is still in use. Remove it from the listed content first.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'usages' => $this->usages], 409);
    }
}
