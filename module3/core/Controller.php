<?php

abstract class Controller
{
    public function __construct(protected string $espace)
    {
        Auth::boot();
    }

    protected function render(string $view, array $data = []): void
    {
        extract($data);
        $title  = $title  ?? 'Vivora';
        $active = $active ?? '';
        ob_start();
        require ROOT . "/views/{$this->espace}/$view.php";
        $content = ob_get_clean();
        require ROOT . "/views/{$this->espace}/layout.php";
    }

    protected function redirect(string $c, string $a = 'index', array $params = []): void
    {
        header('Location: ' . url($c, $a, $params, $this->espace));
        exit;
    }

    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::check()) {
            Router::erreur(400, 'Requête invalide');
        }
    }

    protected function id(string $key = 'id'): int
    {
        return (int) ($_GET[$key] ?? $_POST[$key] ?? 0);
    }

    protected function json(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
