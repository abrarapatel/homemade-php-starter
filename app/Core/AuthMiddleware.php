<?php
// app/Core/AuthMiddleware.php

namespace App\Core;

class AuthMiddleware
{
    /**
     * Check if user is authenticated
     *
     * @return bool
     */
    public static function check()
    {
        return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }

    /**
     * Extract static API token from Authorization Bearer or X-API-Token header.
     */
    public static function extractApiToken(): ?string
    {
        $authHeader = self::getHeaderValue('Authorization', ['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION']);
        if ($authHeader !== null && preg_match('/^Bearer\s+(\S+)$/i', $authHeader, $matches)) {
            return $matches[1];
        }

        $apiTokenHeader = self::getHeaderValue('X-API-Token', ['HTTP_X_API_TOKEN']);
        if ($apiTokenHeader !== null && $apiTokenHeader !== '') {
            return $apiTokenHeader;
        }

        return null;
    }

    /**
     * Validate the incoming API token against the configured static token.
     */
    public static function checkApiToken(?string $expectedToken = null): bool
    {
        $expected = $expectedToken ?? self::getConfiguredApiToken();
        if ($expected === '') {
            return false;
        }

        $provided = self::extractApiToken();
        if ($provided === null || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    /**
     * Enforce static bearer token authentication for API endpoints.
     */
    public static function requireApiToken(?string $expectedToken = null): void
    {
        $expected = $expectedToken ?? self::getConfiguredApiToken();
        if ($expected === '') {
            Response::json(['success' => false, 'message' => 'Server API token is not configured'], 500);
        }

        if (!self::checkApiToken($expected)) {
            header('WWW-Authenticate: Bearer');
            Response::json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
    }

    /**
     * Require authentication or redirect to login
     *
     * @param string $redirectUrl Optional custom redirect URL
     * @return void
     */
    public static function requireAuth($redirectUrl = 'admin/login')
    {
        if (!self::check()) {
            // Store the intended URL to redirect back after login
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];

            // Use BASE_URL for proper redirect
            $fullRedirectUrl = (defined('BASE_URL') ? BASE_URL : '/') . $redirectUrl;
            header('Location: ' . $fullRedirectUrl);
            exit;
        }
    }

    /**
     * Login user
     *
     * @param string $username
     * @param string $password
     * @return bool
     */
    public static function login($username, $password)
    {
        // Static credentials
        $validUsername = 'admin';
        $validPassword = 'password';

        if ($username === $validUsername && $password === $validPassword) {
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
            $_SESSION['login_time'] = time();

            return true;
        }

        return false;
    }

    /**
     * Logout user
     *
     * @return void
     */
    public static function logout()
    {
        // Unset all session variables
        $_SESSION = array();

        // Destroy the session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }

        // Destroy the session
        session_destroy();
    }

    /**
     * Get intended URL after login
     *
     * @param string $default
     * @return string
     */
    public static function getIntendedUrl($default = 'admin/works')
    {
        if (isset($_SESSION['intended_url'])) {
            $url = $_SESSION['intended_url'];
            unset($_SESSION['intended_url']);
            return $url;
        }

        // Return default with BASE_URL
        return (defined('BASE_URL') ? BASE_URL : '/') . $default;
    }

    private static function getConfiguredApiToken(): string
    {
        $authConfig = require __DIR__ . '/../config/auth.php';
        return isset($authConfig['api_token']) ? (string) $authConfig['api_token'] : '';
    }

    private static function getHeaderValue(string $headerName, array $serverKeys): ?string
    {
        foreach ($serverKeys as $key) {
            if (!empty($_SERVER[$key])) {
                return trim((string) $_SERVER[$key]);
            }
        }

        $headerSources = [];
        if (function_exists('getallheaders')) {
            $headerSources[] = getallheaders();
        }
        if (function_exists('apache_request_headers')) {
            $headerSources[] = apache_request_headers();
        }

        foreach ($headerSources as $headers) {
            if (!is_array($headers)) {
                continue;
            }
            foreach ($headers as $name => $value) {
                if (strcasecmp((string) $name, $headerName) === 0) {
                    return trim((string) $value);
                }
            }
        }

        return null;
    }
}
