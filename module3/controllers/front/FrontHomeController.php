<?php
class FrontHomeController extends Controller
{
    public function __construct() { parent::__construct('front'); }

    public function index(): void
    {
        $dao = new ProfessionnelDAO();
        $this->render('home/index', [
            'title' => 'Accueil', 'active' => 'home',
            'villes' => $dao->villes(),
            'nbPros' => count($dao->search([], true)),
        ]);
    }
}
