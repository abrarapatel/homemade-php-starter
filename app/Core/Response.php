<?php
// app/Core/Response.php

namespace App\Core;

class Response
{
    /**
     * Send CORS headers for API endpoints.
     */
    public static function setCorsHeaders(): void
    {
        $allowedOrigin = Env::get('CORS_ALLOWED_ORIGIN', '*');
        header('Access-Control-Allow-Origin: ' . ($allowedOrigin !== '' ? $allowedOrigin : '*'));
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Token');
    }

    /**
     * Send a JSON response and terminate execution.
     */
    public static function json($data, int $status = 200): void
    {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Send an empty response (such as 204 No Content) and terminate execution.
     */
    public static function noContent(int $status = 204): void
    {
        http_response_code($status);
        exit;
    }

    public static function redirect($url): void
    {
        header("Location: $url");
        exit;
    }
}
