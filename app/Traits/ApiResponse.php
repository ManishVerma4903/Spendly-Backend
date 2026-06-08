<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Send a standardized API response.
     */
    protected function sendResponse($data, $message = 'OK', $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'code'    => $code,
            'locale'  => app()->getLocale(),
            'message' => $message,
            'data'    => $data,
        ], $code);
    }

    /**
     * Send a standardized API error response.
     */
    protected function sendError($message, $code = 400, $data = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code'    => $code,
            'locale'  => app()->getLocale(),
            'message' => $message,
            'data'    => $data,
        ], $code);
    }
}
