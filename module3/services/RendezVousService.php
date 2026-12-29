<?php




class RendezVousService
{
    private RendezVousDAO $dao;
    private ProfessionnelDAO $proDao;

    public function __construct()
    {
        $this->dao    = new RendezVousDAO();
        $this->proDao = new ProfessionnelDAO();
    }

    
    public function actualiser(): void
    {
        try { $this->dao->expirerEnAttentePassees(); } catch (Throwable $e) {  }
    }

    
    public function creneauxDuJour(): array
    {
        $out = [];
        for ($m = HEURE_OUVERTURE * 60; $m < HEURE_FERMETURE * 60; $m += DUREE_CRENEAU) {
            $out[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        }
        return $out;
    }

    public function jourOuvre(string $date): bool
    {
        return !in_array((int) date('w', strtotime($date)), JOURS_FERMES, true);
    }

    



    public function disponibilites(int $proId, string $date, ?int $excludeId = null): array
    {
        $occupes = $this->dao->creneauxOccupes($proId, "$date 00:00:00", "$date 23:59:59", $excludeId);
        $minTs   = time() + DELAI_MIN_RESERVATION_H * 3600;
        $res = [];
        foreach ($this->creneauxDuJour() as $h) {
            $libre = !in_array("$date $h", $occupes, true) && strtotime("$date $h:00") >= $minTs;
            $res[] = ['h' => $h, 'libre' => $libre];
        }
        return $res;
    }

    
    public function prochainCreneau(int $proId): ?string
    {
        $debut = date('Y-m-d');
        $fin   = date('Y-m-d', strtotime('+21 days'));
        $occupes = $this->dao->creneauxOccupes($proId, "$debut 00:00:00", "$fin 23:59:59");
        $minTs = time() + DELAI_MIN_RESERVATION_H * 3600;
        for ($i = 0; $i <= 21; $i++) {
            $jour = date('Y-m-d', strtotime("+$i days"));
            if (!$this->jourOuvre($jour)) continue;
            foreach ($this->creneauxDuJour() as $h) {
                if (strtotime("$jour $h:00") >= $minTs && !in_array("$jour $h", $occupes, true)) {
                    return "$jour $h:00";
                }
            }
        }
        return null;
    }

    



    public function valider(array $d, ?int $excludeId = null, bool $nouveau = true): array
    {
        $v = new Validator($d);
        $v->required('professionnel_id', 'Le professionnel')
          ->required('date_rdv', 'La date')->date('date_rdv', 'La date')
          ->required('heure_rdv', "L'heure")
          ->required('motif', 'Le motif')->length('motif', 'Le motif', 5, 255);
        $errors = $v->errors();

        $proId = (int) ($d['professionnel_id'] ?? 0);
        $uid   = (int) ($d['utilisateur_id'] ?? 0);

        
        if (!isset($errors['professionnel_id'])) {
            $pro = $this->proDao->find($proId);
            if (!$pro || $pro->getStatut() !== 'valide') {
                $errors['professionnel_id'] = "Ce professionnel n'est pas disponible à la réservation.";
            }
        }

        
        if (!isset($errors['heure_rdv']) && !in_array($d['heure_rdv'], $this->creneauxDuJour(), true)) {
            $errors['heure_rdv'] = 'Choisissez un créneau de ' . DUREE_CRENEAU . ' min entre ' . HEURE_OUVERTURE . 'h et ' . HEURE_FERMETURE . 'h.';
        }

        if (!isset($errors['date_rdv']) && !isset($errors['heure_rdv'])) {
            $date = $d['date_rdv'];
            $dt   = $date . ' ' . $d['heure_rdv'] . ':00';
            $ts   = strtotime($dt);

            
            if (!$this->jourOuvre($date)) {
                $errors['date_rdv'] = 'Les cabinets sont fermés le dimanche.';
            }
            
            elseif ($ts < time() + DELAI_MIN_RESERVATION_H * 3600) {
                $errors['date_rdv'] = 'Le rendez-vous doit être pris au moins ' . DELAI_MIN_RESERVATION_H . ' h à l\'avance.';
            }
            
            elseif ($ts > strtotime('+' . HORIZON_RESERVATION_JOURS . ' days')) {
                $errors['date_rdv'] = 'Impossible de réserver au-delà de ' . HORIZON_RESERVATION_JOURS . ' jours.';
            }
            
            elseif (!isset($errors['professionnel_id']) && $this->dao->creneauPris($proId, $dt, $excludeId)) {
                $errors['heure_rdv'] = 'Ce créneau est déjà réservé pour ce professionnel.';
            }
            
            elseif ($uid > 0 && $this->dao->patientOccupe($uid, $dt, $excludeId)) {
                $errors['heure_rdv'] = 'Vous avez déjà un rendez-vous à cette date et cette heure.';
            }
        }

        
        if ($nouveau && $uid > 0 && !isset($errors['professionnel_id'])
            && $this->dao->countEnAttentePatientPro($uid, $proId, $excludeId) >= MAX_RDV_ATTENTE_PAR_PRO) {
            $errors['professionnel_id'] = 'Vous avez déjà ' . MAX_RDV_ATTENTE_PAR_PRO . ' demandes en attente chez ce professionnel.';
        }
        return $errors;
    }

    

    private const TRANSITIONS = [
        'en_attente' => ['confirme', 'refuse', 'annule'],
        'confirme'   => ['annule'],
        'refuse'     => [],
        'annule'     => [],
        'expire'     => [],
    ];

    public function transitionAutorisee(string $de, string $vers): bool
    {
        return $de === $vers || in_array($vers, self::TRANSITIONS[$de] ?? [], true);
    }

    
    public function patientPeutModifier(array $rdv): bool
    {
        return in_array($rdv['statut'], STATUTS_ACTIFS, true)
            && strtotime($rdv['date_rdv']) - time() >= DELAI_ANNULATION_H * 3600;
    }

    
    public function peutEtreSupprime(array $rdv): bool
    {
        return !($rdv['statut'] === 'confirme' && strtotime($rdv['date_rdv']) >= time());
    }

    
    public function estImminent(array $rdv): bool
    {
        $diff = strtotime($rdv['date_rdv']) - time();
        return in_array($rdv['statut'], STATUTS_ACTIFS, true) && $diff > 0 && $diff <= 24 * 3600;
    }
}
