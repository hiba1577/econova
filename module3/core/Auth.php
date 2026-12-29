<?php
class Auth
{
    public static function boot(): void
    {
        self::user();
    }

    public static function userId(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    public static function user(): ?array
    {
        $id = self::userId();
        if ($id <= 0) {
            return null;
        }
        $user = (new UtilisateurDAO())->find($id);
        if (!$user || ($user['statut'] ?? 'bloque') !== 'actif') {
            unset($_SESSION['user']);
            return null;
        }
        $_SESSION['user'] = array_merge($_SESSION['user'], $user);
        return $user;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && $user['role'] === 'admin';
    }
}
