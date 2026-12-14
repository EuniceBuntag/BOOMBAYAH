<?php
/**
 * File: core/Auth.php
 * Holds the currently authenticated user for this request.
 * Sources (in order): API bearer token (set by ApiAuthMiddleware),
 * PHP session, then the remember-me cookie.
 */
declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $resolved = false;
    private static bool $viaToken = false;

    public static function user(): ?array
    {
        if (!self::$resolved) {
            self::$resolved = true;
            $users = new UserRepository();
            $id = $_SESSION['user_id'] ?? null;
            if ($id) {
                $u = $users->find((int) $id);
                if ($u && $u['account_status'] === 'active') {
                    self::$user = $u;
                } else {
                    Session::destroy(); // account removed/blocked since login
                }
            } elseif (!empty($_COOKIE[AuthService::REMEMBER_COOKIE])) {
                self::$user = (new AuthService())->loginFromRememberCookie($_COOKIE[AuthService::REMEMBER_COOKIE]);
            }
        }
        return self::$user;
    }

    public static function setUser(?array $user, bool $viaToken = false): void
    {
        self::$user = $user;
        self::$resolved = true;
        self::$viaToken = $viaToken;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function viaToken(): bool
    {
        return self::$viaToken;
    }

    /** Throws 401/403 unless the user is logged in with one of the roles. */
    public static function requireRole(string ...$roles): array
    {
        $u = self::user();
        if (!$u) {
            throw HttpException::unauthorized();
        }
        if ($roles && !in_array($u['role'], $roles, true)) {
            throw HttpException::forbidden();
        }
        return $u;
    }
}
