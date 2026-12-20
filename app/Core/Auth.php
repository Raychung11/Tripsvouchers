<?php
declare(strict_types=1);

namespace App\Core;

class Auth
{
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'name'  => $user['name'] ?? '',
            'email' => $user['email'] ?? '',
            'role'  => $user['role'] ?? 'merchant',
        ];
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    /** Failed sign-ins allowed per email+IP, and per IP, in LOGIN_WINDOW seconds. */
    private const LOGIN_MAX_PER_EMAIL = 5;
    private const LOGIN_MAX_PER_IP    = 20;
    private const LOGIN_WINDOW        = 900;

    /** True when this email or this IP has failed to sign in too often recently. */
    public static function lockedOut(string $email): bool
    {
        $ip = RateLimit::ip();
        return RateLimit::tooMany('login', strtolower($email) . '|' . $ip, self::LOGIN_MAX_PER_EMAIL, self::LOGIN_WINDOW)
            || RateLimit::tooMany('login-ip', $ip, self::LOGIN_MAX_PER_IP, self::LOGIN_WINDOW);
    }

    private static function recordFailure(string $email): void
    {
        $ip = RateLimit::ip();
        RateLimit::hit('login', strtolower($email) . '|' . $ip, self::LOGIN_WINDOW);
        RateLimit::hit('login-ip', $ip, self::LOGIN_WINDOW);
    }

    public static function attempt(string $email, string $password, ?string $expectedRole = null): ?array
    {
        if (self::lockedOut($email)) {
            return null;
        }
        $row = Database::fetch('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
        if (!$row || !password_verify($password, $row['password'])) {
            self::recordFailure($email);
            return null;
        }
        RateLimit::clear('login', strtolower($email) . '|' . RateLimit::ip());
        if ($expectedRole && $row['role'] !== $expectedRole && !($expectedRole === 'admin' && $row['role'] === 'gov')) {
            return null;
        }
        if (($row['status'] ?? 'active') !== 'active') {
            return null;
        }
        self::login($row);
        return $row;
    }
}
