<?php

class BackProfessionnelController extends Controller
{
    private ProfessionnelDAO $dao;
    private ProfessionnelService $service;

    public function __construct()
    {
        parent::__construct('back');
        $this->dao = new ProfessionnelDAO();
        $this->service = new ProfessionnelService($this->dao);
    }

    private function data(array $extra = []): array
    {
        return array_merge(['title' => 'Professionnels', 'active' => 'professionnel', 'errors' => []], $extra);
    }

    
    public function index(): void
    {
        $f = ['q' => trim($_GET['q'] ?? ''), 'specialite' => $_GET['specialite'] ?? '', 'statut' => $_GET['statut'] ?? ''];
        $this->render('professionnel/index', $this->data(['pros' => $this->dao->search($f), 'f' => $f]));
    }

    
    public function show(): void
    {
        $pro = $this->dao->find($this->id());
        if (!$pro) Router::erreur(404, 'Professionnel introuvable');
        $rdvs = (new RendezVousDAO())->findAllJoin(['professionnel_id' => $pro->getId()]);
        $this->render('professionnel/show', $this->data(['pro' => $pro, 'rdvs' => $rdvs]));
    }

    
    public function create(): void
    {
        $this->render('professionnel/form', $this->data(['mode' => 'create', 'old' => ['statut' => 'valide']]));
    }

    
    public function store(): void
    {
        $this->requirePost();
        $errors = $this->service->valider($_POST);
        if ($errors) {
            $this->render('professionnel/form', $this->data(['mode' => 'create', 'old' => $_POST, 'errors' => $errors]));
            return;
        }
        $_POST['statut'] = $_POST['statut'] ?? 'valide';
        $pro = Professionnel::fromArray($_POST);
        $this->dao->create($pro);
        flash('success', 'Professionnel ajouté avec succès.');
        $this->redirect('professionnel');
    }

    
    public function edit(): void
    {
        $pro = $this->dao->find($this->id());
        if (!$pro) Router::erreur(404, 'Professionnel introuvable');
        $this->render('professionnel/form', $this->data(['mode' => 'edit', 'old' => $pro->toArray()]));
    }

    
    public function update(): void
    {
        $this->requirePost();
        $id = $this->id();
        if (!$this->dao->find($id)) Router::erreur(404, 'Professionnel introuvable');
        $errors = $this->service->valider($_POST, $id);
        if ($errors) {
            $this->render('professionnel/form', $this->data(['mode' => 'edit', 'old' => $_POST + ['id' => $id], 'errors' => $errors]));
            return;
        }
        $_POST['id'] = $id;
        $this->dao->update(Professionnel::fromArray($_POST));
        flash('success', 'Professionnel modifié.');
        $this->redirect('professionnel');
    }

    
    public function delete(): void
    {
        $this->requirePost();
        $id = $this->id();
        if (!$this->dao->find($id)) {
            Router::erreur(404, 'Professionnel introuvable');
        }
        if (!$this->service->peutEtreSupprime($id)) {
            flash('danger', 'Suppression impossible : ce professionnel possède un historique de rendez-vous.');
        } else {
            $this->dao->delete($id);
            flash('success', 'Professionnel supprimé.');
        }
        $this->redirect('professionnel');
    }

    
    public function valider(): void
    {
        $this->requirePost();
        $id = $this->id();
        if (!$this->dao->find($id)) Router::erreur(404, 'Professionnel introuvable');
        $this->dao->updateStatut($id, 'valide');
        flash('success', 'Professionnel validé : il est maintenant visible et réservable.');
        $this->redirect('professionnel');
    }

    public function refuser(): void
    {
        $this->requirePost();
        $id = $this->id();
        if (!$this->dao->find($id)) Router::erreur(404, 'Professionnel introuvable');
        if ($this->dao->countRdvActifsAVenir($id) > 0) {
            flash('danger', 'Impossible de refuser : des rendez-vous actifs sont encore programmés.');
        } else {
            $this->dao->updateStatut($id, 'refuse');
            flash('success', 'Professionnel refusé.');
        }
        $this->redirect('professionnel');
    }
}
