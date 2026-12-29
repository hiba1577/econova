<?php

class Router
{
    public static function dispatch(string $espace): void
    {
        (new RendezVousService())->actualiser(); 

        $c = preg_replace('/[^a-zA-Z]/', '', $_GET['c'] ?? ($espace === 'back' ? 'dashboard' : 'home'));
        $a = preg_replace('/[^a-zA-Z]/', '', $_GET['a'] ?? 'index');
        $class = ucfirst($espace) . ucfirst($c) . 'Controller';

        if (!class_exists($class) || $a === '') {
            self::erreur(404, 'Page introuvable');
        }

        Auth::boot();
        if ($espace === 'back' && !Auth::user()) {
            header('Location: ' . APP_BASE_URL . '/views/FrontOffice/connexion.php');
            exit;
        }
        if ($espace === 'back' && !Auth::isAdmin()) {
            self::erreur(403, "Accès réservé à l'administration");
        }

        $controller = new $class();
        if (!is_callable([$controller, $a])) {
            self::erreur(404, 'Page introuvable');
        }
        $controller->$a();
    }

    public static function erreur(int $code, string $message): void
    {
        http_response_code($code);
        $espace = defined('ESPACE') ? ESPACE : 'front';
        $title = $message; $active = '';
        ob_start();
        require ROOT . '/views/error.php';
        $content = ob_get_clean();
        require ROOT . "/views/$espace/layout.php";
        exit;
    }
}
