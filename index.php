<?php
/**
 * VIVORA – Routeur principal
 * Point d'entrée unique de l'application.
 * Dispatche les requêtes vers le bon contrôleur et la bonne action
 * selon les paramètres GET : index.php?controller=X&action=Y
 *
 * Exemple : index.php?controller=lieu&action=list
 */

// ── Constante BASE_URL (chemin de base du projet sous XAMPP) ─
// Adapter si le dossier du projet s'appelle autrement.
define('BASE_URL', '/PROJET WEB1/');

// ── Session, rôles et CSRF (voir session.php) ────────────────
require_once __DIR__ . '/session.php';

// ── Chargement automatique des contrôleurs ───────────────────
spl_autoload_register(function (string $classe): void {
    $fichier = __DIR__ . '/controllers/' . $classe . '.php';
    if (file_exists($fichier)) {
        require_once $fichier;
    }
});

// Chargement manuel des modèles (pas de namespace)
require_once __DIR__ . '/models/Lieu.php';
require_once __DIR__ . '/models/Evenement.php';
require_once __DIR__ . '/models/AvisRepository.php'; // Task 2

// ── Lecture et nettoyage des paramètres GET ──────────────────
// On accepte uniquement les lettres, chiffres et tirets bas pour éviter toute injection
$controller = isset($_GET['controller']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['controller']) : 'home';
$action     = isset($_GET['action'])     ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['action'])     : 'index';

// ── Tableau de routage : contrôleur => [actions autorisées] ──
$routes = [
    'auth' => [
        'connexion'   => 'AuthController',
        'inscription' => 'AuthController',
        'deconnexion' => 'AuthController',
    ],
    'home' => [
        'index' => 'HomeController',
    ],
    'lieu' => [
        'list'        => 'LieuController',
        'show'        => 'LieuController',
        'adminList'   => 'LieuController',
        'adminCreate' => 'LieuController',
        'adminEdit'   => 'LieuController',
        'adminDelete' => 'LieuController',
    ],
    // ── Task 2 & 3 : Avis utilisateurs ──────────────────────────
    'avis' => [
        'creer'          => 'AvisController', // POST : soumettre un avis
        'modifier'       => 'AvisController', // GET/POST : éditer son avis
        'supprimer'      => 'AvisController', // POST : supprimer son avis
        'mesAvis'        => 'AvisController', // GET : page "Mes avis"
        'adminAvis'      => 'AvisController', // GET : liste admin
        'adminToggle'    => 'AvisController', // POST : masquer/afficher
        'adminSupprimer' => 'AvisController', // POST : suppression admin
    ],

    'evenement' => [
        'list'                    => 'EvenementController',
        'show'                    => 'EvenementController',
        'inscription'             => 'EvenementController',
        'adminDashboard'          => 'EvenementController',
        'adminList'               => 'EvenementController',
        'adminCreate'             => 'EvenementController',
        'adminEdit'               => 'EvenementController',
        'adminDelete'             => 'EvenementController',
        'adminParticipants'       => 'EvenementController',
        'adminTousParticipants'   => 'EvenementController', // Task 1 : tableau global
        'adminExportCsv'          => 'EvenementController', // Task 1 : export CSV
        'adminStatistiques'       => 'EvenementController', // Task 4 : graphiques
    ],
];

// ── Dispatch de la requête ────────────────────────────────────
if (isset($routes[$controller][$action])) {
    $classeControleur = $routes[$controller][$action];

    // ── CONTRÔLE D'ACCÈS ────────────────────────────────────────
    // Toute action « admin* » (Back Office) est réservée au rôle admin.
    // Un visiteur est renvoyé vers la connexion, un utilisateur simple reçoit un 403.
    if (strpos($action, 'admin') === 0) {
        requireRole('admin');
    }

    // Chargement du fichier contrôleur si l'autoload ne l'a pas fait
    $fichierControleur = __DIR__ . '/controllers/' . $classeControleur . '.php';
    if (!class_exists($classeControleur) && file_exists($fichierControleur)) {
        require_once $fichierControleur;
    }

    // Vérification que la classe et la méthode existent
    if (class_exists($classeControleur) && method_exists($classeControleur, $action)) {
        try {
            $objet = new $classeControleur();
            $objet->$action();
        } catch (RuntimeException $e) {
            // Ex. : base de données injoignable
            http_response_code(500);
            die(htmlspecialchars($e->getMessage()));
        }
    } else {
        // Méthode introuvable
        http_response_code(500);
        die('Erreur interne : contrôleur ou action invalide.');
    }
} else {
    // Route inconnue → page 404
    http_response_code(404);
    echo '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Page introuvable – Vivora</title>
    <style>
        body { font-family: sans-serif; text-align: center; padding: 60px; background: #F6F4EE; color: #123B3A; }
        h1   { color: #E07A5F; }
        a    { color: #1F7A72; }
    </style>
</head>
<body>
    <h1>404 – Page introuvable</h1>
    <p>La page que vous cherchez n\'existe pas.</p>
    <a href="index.php">← Retour à l\'accueil</a>
</body>
</html>';
}
