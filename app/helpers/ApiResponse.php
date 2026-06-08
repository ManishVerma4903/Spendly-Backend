<?php
function successResponse($message = '', $data = null, $code = 200)
{
    return response()->json([
        'success' => true,
        "code" => $code,
        'message' => $message,
        'data' => $data,
    ], $code);
}
function errorResponse($message = '', $code = 400, $data = null)
{
    return response()->json([
        'success' => false,
        "code" => $code,
        'message' => $message,
        'data' => $data,
    ], $code);
}
