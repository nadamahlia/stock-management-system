<?php

namespace App\DataTable;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Raised when a DataTable request contains a non-whitelisted column, operator,
 * sort or pagination value. Always rendered as HTTP 422 (also for Inertia visits).
 */
class InvalidDataTableQuery extends HttpException
{
    /**
     * @param  array<string, string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(422, 'Paramètres de tableau invalides : '.implode(' ', array_values($errors)));
    }

    public function render(Request $request): ?JsonResponse
    {
        if (! $request->expectsJson()) {
            return null;
        }

        return response()->json([
            'message' => 'Paramètres de tableau invalides.',
            'errors' => $this->errors,
        ], 422);
    }
}
