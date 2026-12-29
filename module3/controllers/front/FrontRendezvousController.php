<?php

class FrontRendezvousController extends Controller
{
    private RendezVousDAO $dao;
    private RendezVousService $service;

    public function __construct()
    {
        parent::__construct('front');
        $this->dao = new RendezVousDAO();
        $this->service = new RendezVousService();
    }

    private function exigerConnexion(): int
    {
        $user = Auth::user();
        if (!$user) {
            header('Location: ' . APP_BASE_URL . '/views/FrontOffice/connexion.php');
            exit;
        }
        return (int) $user['id'];
    }

    private function formData(array $extra): array
    {
        return array_merge(['title' => 'Prendre rendez-vous', 'active' => 'rendezvous', 'errors' => [],
                            'creneaux' => $this->service->creneauxDuJour()], $extra);
    }

    
    public function mesRdv(): void
    {
        $uid = $this->exigerConnexion();
        $rdvs = $this->dao->findByUserJoin($uid);
        $this->render('rendezvous/mes_rdv', [
            'title' => 'Mes rendez-vous', 'active' => 'rendezvous',
            'rdvs' => $rdvs, 'service' => $this->service,
        ]);
    }

    
    public function create(): void
    {
        $this->exigerConnexion();
        $pro = (new ProfessionnelDAO())->find((int) ($_GET['pro'] ?? 0));
        if (!$pro || $pro->getStatut() !== 'valide') Router::erreur(404, 'Professionnel introuvable');
        $this->render('rendezvous/form', $this->formData(['mode' => 'create', 'pro' => $pro, 'old' => []]));
    }

    
    public function store(): void
    {
        $this->requirePost();
        $uid = $this->exigerConnexion();
        $_POST['utilisateur_id'] = $uid;
        $pro = (new ProfessionnelDAO())->find((int) ($_POST['professionnel_id'] ?? 0));
        if (!$pro) Router::erreur(404, 'Professionnel introuvable');

        $errors = $this->service->valider($_POST);
        if ($errors) {
            $this->render('rendezvous/form', $this->formData(['mode' => 'create', 'pro' => $pro, 'old' => $_POST, 'errors' => $errors]));
            return;
        }
        $_POST['statut'] = 'en_attente';
        $this->dao->create(RendezVous::fromArray($_POST));
        flash('success', 'Demande envoyée ! Le professionnel doit maintenant la confirmer.');
        $this->redirect('rendezvous', 'mesRdv');
    }

    
    private function monRdv(): array
    {
        $uid = $this->exigerConnexion();
        $rdv = $this->dao->findJoin($this->id());
        if (!$rdv || (int) $rdv['utilisateur_id'] !== $uid) Router::erreur(404, 'Rendez-vous introuvable');
        return $rdv;
    }

    
    public function edit(): void
    {
        $rdv = $this->monRdv();
        if (!$this->service->patientPeutModifier($rdv)) {
            flash('danger', 'Ce rendez-vous ne peut plus être modifié (délai de ' . DELAI_ANNULATION_H . ' h dépassé ou rendez-vous clos).');
            $this->redirect('rendezvous', 'mesRdv');
        }
        $pro = (new ProfessionnelDAO())->find((int) $rdv['professionnel_id']);
        $old = ['id' => $rdv['id'], 'professionnel_id' => $rdv['professionnel_id'], 'date_rdv' => substr($rdv['date_rdv'], 0, 10),
                'heure_rdv' => substr($rdv['date_rdv'], 11, 5), 'motif' => $rdv['motif']];
        $this->render('rendezvous/form', $this->formData(['title' => 'Modifier mon rendez-vous', 'mode' => 'edit', 'pro' => $pro, 'old' => $old]));
    }

    public function update(): void
    {
        $this->requirePost();
        $rdv = $this->monRdv();
        if (!$this->service->patientPeutModifier($rdv)) {
            flash('danger', 'Ce rendez-vous ne peut plus être modifié.');
            $this->redirect('rendezvous', 'mesRdv');
        }
        $_POST['utilisateur_id'] = Auth::userId();
        $_POST['professionnel_id'] = $rdv['professionnel_id'];   
        $pro = (new ProfessionnelDAO())->find((int) $rdv['professionnel_id']);
        $errors = $this->service->valider($_POST, (int) $rdv['id'], false);
        if ($errors) {
            $this->render('rendezvous/form', $this->formData(['title' => 'Modifier mon rendez-vous', 'mode' => 'edit', 'pro' => $pro, 'old' => $_POST + ['id' => $rdv['id']], 'errors' => $errors]));
            return;
        }
        
        $_POST['id'] = (int) $rdv['id'];
        $_POST['statut'] = 'en_attente';
        $this->dao->update(RendezVous::fromArray($_POST));
        flash('success', 'Rendez-vous modifié. Il doit être reconfirmé par le professionnel.');
        $this->redirect('rendezvous', 'mesRdv');
    }

    
    public function annuler(): void
    {
        $this->requirePost();
        $rdv = $this->monRdv();
        if (!$this->service->patientPeutModifier($rdv)) {
            flash('danger', 'Annulation impossible : il reste moins de ' . DELAI_ANNULATION_H . ' h ou le rendez-vous est déjà clos. Contactez directement le cabinet.');
        } else {
            $this->dao->updateStatut((int) $rdv['id'], 'annule');
            flash('success', 'Rendez-vous annulé.');
        }
        $this->redirect('rendezvous', 'mesRdv');
    }

    
    public function creneaux(): void
    {
        $this->json(AjaxHelper::creneaux($this->service, (int) ($_GET['pro'] ?? 0), $_GET['date'] ?? '', (int) ($_GET['exclude'] ?? 0) ?: null));
    }
}
