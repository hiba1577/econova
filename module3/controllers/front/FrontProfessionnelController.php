<?php

class FrontProfessionnelController extends Controller
{
    private ProfessionnelDAO $dao;

    public function __construct()
    {
        parent::__construct('front');
        $this->dao = new ProfessionnelDAO();
    }

    
    public function index(): void
    {
        $f = [
            'q' => trim($_GET['q'] ?? ''), 'specialite' => $_GET['specialite'] ?? '',
            'ville' => $_GET['ville'] ?? '', 'accessible' => !empty($_GET['accessible']),
        ];
        $pros = $this->dao->search($f, true);   
        $service = new RendezVousService();
        foreach ($pros as &$p) {
            $p['prochain'] = $service->prochainCreneau((int) $p['id']);   
        }
        unset($p);
        $this->render('professionnel/index', [
            'title' => 'Trouver un professionnel', 'active' => 'professionnel',
            'pros' => $pros, 'f' => $f, 'villes' => $this->dao->villes(),
        ]);
    }

    public function show(): void
    {
        $pro = $this->dao->find($this->id());
        if (!$pro || $pro->getStatut() !== 'valide') Router::erreur(404, 'Professionnel introuvable');
        $this->render('professionnel/show', [
            'title' => $pro->getNomComplet(), 'active' => 'professionnel', 'pro' => $pro,
            'prochain' => (new RendezVousService())->prochainCreneau($pro->getId()),
        ]);
    }
}
