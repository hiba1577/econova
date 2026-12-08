<?php
/**
 * VIVORA – Sessions, rôles et protection CSRF (même principe que le module 1 Econova).
 * Inclus par index.php avant tout dispatch.
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_only_cookies', 1);
    session_start();
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Expiration après 30 minutes d'inactivité
if (isset($_SESSION['derniere_activite']) && time() - $_SESSION['derniere_activite'] > 1800) {
    fermerSession();
    session_start();
    $_SESSION['erreur'] = 'Votre session a expiré après 30 minutes d\'inactivité. Veuillez vous reconnecter.';
}
$_SESSION['derniere_activite'] = time();

function connecterUtilisateur(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'     => (int) $u['id'],
        'nom'    => $u['nom'],
        'prenom' => $u['prenom'],
        'email'  => $u['email'],
        'role'   => $u['role'],
    ];
    unset($_SESSION['csrf_token']);
}

function estConnecte(): bool
{
    return isset($_SESSION['user']);
}

function estAdmin(): bool
{
    return estConnecte() && $_SESSION['user']['role'] === 'admin';
}

/** Redirige vers la page de connexion si personne n'est connecté. */
function requireAuth(): void
{
    if (!estConnecte()) {
        $_SESSION['erreur'] = 'Veuillez vous connecter pour accéder à cette page.';
        header('Location: ' . BASE_URL . 'index.php?controller=auth&action=connexion');
        exit;
    }
}

/** Réserve une page à un rôle. Un utilisateur simple reçoit une erreur 403. */
function requireRole(string $role): void
{
    requireAuth();
    if ($_SESSION['user']['role'] !== $role) {
        http_response_code(403);
        require __DIR__ . '/views/erreurs/403.php';
        exit;
    }
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function champCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCsrfToken()) . '">';
}

function verifyCsrfToken($token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function fermerSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
