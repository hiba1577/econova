<?php

class BackRendezvousController extends Controller
{
    private RendezVousDAO $dao;
    private RendezVousService $service;

    public function __construct()
    {
        parent::__construct('back');
        $this->dao = new RendezVousDAO();
        $this->service = new RendezVousService();
    }

    private function data(array $extra = []): array
    {
        return array_merge(['title' => 'Rendez-vous', 'active' => 'rendezvous', 'errors' => []], $extra);
    }

    private function formData(array $extra): array
    {
        return $this->data($extra + [
            'pros'  => (new ProfessionnelDAO())->search([], true),
            'users' => (new UtilisateurDAO())->all(),
            'creneaux' => $this->service->creneauxDuJour(),
        ]);
    }

    public function index(): void
    {
        $f = [
            'statut' => $_GET['statut'] ?? '',
            'professionnel_id' => (int) ($_GET['professionnel_id'] ?? 0),
            'date' => $_GET['date'] ?? '',
        ];
        $this->render('rendezvous/index', $this->data([
            'rdvs' => $this->dao->findAllJoin($f), 'f' => $f,
            'pros' => (new ProfessionnelDAO())->search(),
            'service' => $this->service,
        ]));
    }

    public function create(): void
    {
        $this->render('rendezvous/form', $this->formData(['mode' => 'create', 'old' => ['statut' => 'confirme']]));
    }

    public function store(): void
    {
        $this->requirePost();
        $errors = $this->service->valider($_POST);
        $patient = (new UtilisateurDAO())->find((int) ($_POST['utilisateur_id'] ?? 0));
        if (!$patient || ($patient['statut'] ?? '') !== 'actif') $errors['utilisateur_id'] = 'Sélectionnez un compte patient actif.';
        $statut = $_POST['statut'] ?? 'confirme';
        if (!in_array($statut, ['en_attente', 'confirme'], true)) $errors['statut'] = 'Un nouveau rendez-vous doit être en attente ou confirmé.';
        if ($errors) {
            $this->render('rendezvous/form', $this->formData(['mode' => 'create', 'old' => $_POST, 'errors' => $errors]));
            return;
        }
        $_POST['statut'] = $statut;
        $this->dao->create(RendezVous::fromArray($_POST));
        flash('success', 'Rendez-vous créé.');
        $this->redirect('rendezvous');
    }

    public function edit(): void
    {
        $r = $this->dao->find($this->id());
        if (!$r) Router::erreur(404, 'Rendez-vous introuvable');
        $old = ['id' => $r->getId(), 'professionnel_id' => $r->getProfessionnelId(), 'utilisateur_id' => $r->getUtilisateurId(),
                'date_rdv' => $r->getDate(), 'heure_rdv' => $r->getHeure(), 'motif' => $r->getMotif(), 'statut' => $r->getStatut()];
        $this->render('rendezvous/form', $this->formData(['mode' => 'edit', 'old' => $old]));
    }

    public function update(): void
    {
        $this->requirePost();
        $id = $this->id();
        $actuel = $this->dao->find($id);
        if (!$actuel) Router::erreur(404, 'Rendez-vous introuvable');

        $errors = $this->service->valider($_POST, $id, false);
        $patient = (new UtilisateurDAO())->find((int) ($_POST['utilisateur_id'] ?? 0));
        if (!$patient || ($patient['statut'] ?? '') !== 'actif') $errors['utilisateur_id'] = 'Sélectionnez un compte patient actif.';
        $nouveauStatut = $_POST['statut'] ?? $actuel->getStatut();
        if (!is_string($nouveauStatut) || !array_key_exists($nouveauStatut, STATUTS_RDV)) {
            $errors['statut'] = 'Statut invalide.';
        } elseif (!$this->service->transitionAutorisee($actuel->getStatut(), $nouveauStatut)) {
            $errors['statut'] = 'Transition interdite : un rendez-vous « ' . STATUTS_RDV[$actuel->getStatut()] . ' » ne peut pas passer à « ' . STATUTS_RDV[$nouveauStatut] . ' ».';
        }
        if ($errors) {
            $this->render('rendezvous/form', $this->formData(['mode' => 'edit', 'old' => $_POST + ['id' => $id], 'errors' => $errors]));
            return;
        }
        $_POST['id'] = $id;
        $this->dao->update(RendezVous::fromArray($_POST));
        flash('success', 'Rendez-vous modifié.');
        $this->redirect('rendezvous');
    }

    public function delete(): void
    {
        $this->requirePost();
        $rdv = $this->dao->findJoin($this->id());
        if ($rdv && !$this->service->peutEtreSupprime($rdv)) {
            flash('danger', 'Un rendez-vous confirmé à venir ne peut pas être supprimé : annulez-le d\'abord.');
        } elseif ($rdv) {
            $this->dao->delete($rdv['id']);
            flash('success', 'Rendez-vous supprimé.');
        }
        $this->redirect('rendezvous');
    }

    
    private function changerStatut(string $statut, string $message): void
    {
        $this->requirePost();
        $rdv = $this->dao->findJoin($this->id());
        if (!$rdv) Router::erreur(404, 'Rendez-vous introuvable');
        if (!$this->service->transitionAutorisee($rdv['statut'], $statut) || $rdv['statut'] === $statut) {
            flash('danger', 'Action impossible pour un rendez-vous « ' . STATUTS_RDV[$rdv['statut']] . ' ».');
        } else {
            $this->dao->updateStatut($rdv['id'], $statut);
            flash('success', $message);
        }
        $this->redirect('rendezvous');
    }

    public function confirmer(): void { $this->changerStatut('confirme', 'Rendez-vous confirmé.'); }
    public function refuser(): void   { $this->changerStatut('refuse', 'Rendez-vous refusé.'); }
    public function annuler(): void   { $this->changerStatut('annule', 'Rendez-vous annulé.'); }

    
    public function creneaux(): void
    {
        $this->json(AjaxHelper::creneaux($this->service, (int) ($_GET['pro'] ?? 0), $_GET['date'] ?? '', (int) ($_GET['exclude'] ?? 0) ?: null));
    }
}
