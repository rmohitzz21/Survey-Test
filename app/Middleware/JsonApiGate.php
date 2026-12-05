<?php
declare(strict_types=1);

namespace App\Middleware;

/**
 * Shared JSON API bootstrap: session + auth gate + body + CSRF on mutating methods.
 * Entry scripts still require auth.php / db.php / functions.php first.
 */
final class JsonApiGate
{
    /**
     * Staff portal APIs (inquiry, leave, …).
     * POST/PUT/PATCH/DELETE require CSRF; body is always parsed (may be empty on GET).
     *
     * @return array{0: array, 1: array} [user, body]
     */
    public static function staff(): array
    {
        sp_session_start();
        require_staff_json();
        $body = get_json_body();
        self::csrfIfMutating($body);
        return [current_user(), $body];
    }

    /**
     * Any authenticated user (accounts, follow-up, …).
     *
     * @return array{0: array, 1: array} [user, body]
     */
    public static function auth(): array
    {
        sp_session_start();
        require_auth_json();
        $body = get_json_body();
        self::csrfIfMutating($body);
        return [current_user(), $body];
    }

    /**
     * Authenticated GET (no body/CSRF) or POST (body + CSRF) — accounts list pattern.
     *
     * @return array{0: array, 1: array, 2: string} [user, body, method]
     */
    public static function authGetOrPost(): array
    {
        sp_session_start();
        require_auth_json();
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $body = ($method === 'GET') ? [] : get_json_body();
        if ($method === 'POST') {
            require_csrf($body);
        }
        return [current_user(), $body, $method];
    }

    /**
     * Staff GET/POST for list/create resources (inquiries).
     *
     * @return array{0: array, 1: array, 2: string} [user, body, method]
     */
    public static function staffGetOrPost(): array
    {
        sp_session_start();
        require_staff_json();
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $body = ($method === 'GET') ? [] : get_json_body();
        if ($method === 'POST') {
            require_csrf($body);
        }
        return [current_user(), $body, $method];
    }

    private static function csrfIfMutating(array $body): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            require_csrf($body);
        }
    }
}
