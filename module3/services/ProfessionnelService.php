<?php

class ProfessionnelService
{
    public function __construct(private ?ProfessionnelDAO $dao = null)
    {
        $this->dao = $this->dao ?? new ProfessionnelDAO();
    }

    
    public function valider(array $d, ?int $id = null): array
    {
        $v = new Validator($d);
        $v->required('nom', 'Le nom')->length('nom', 'Le nom', 2, 50)->name('nom', 'Le nom')
          ->required('prenom', 'Le prénom')->length('prenom', 'Le prénom', 2, 50)->name('prenom', 'Le prénom')
          ->required('specialite', 'La spécialité')->in('specialite', 'La spécialité', SPECIALITES)
          ->required('email', "L'e-mail")->email('email', "L'e-mail")->length('email', "L'e-mail", 5, 100)
          ->required('telephone', 'Le téléphone')->phone('telephone', 'Le téléphone')
          ->required('ville', 'La ville')->length('ville', 'La ville', 2, 60)
          ->required('adresse', "L'adresse")->length('adresse', "L'adresse", 5, 150)
          ->required('tarif', 'Le tarif')->number('tarif', 'Le tarif', 0, 500);
        $errors = $v->errors();

        $statut = $d['statut'] ?? 'en_attente';
        if (!is_string($statut) || !array_key_exists($statut, STATUTS_PRO)) {
            $errors['statut'] = 'Le statut du professionnel est invalide.';
        } elseif ($statut === 'refuse' && $id !== null && $this->dao->countRdvActifsAVenir($id) > 0) {
            $errors['statut'] = 'Impossible de refuser un professionnel ayant des rendez-vous actifs à venir.';
        }

        if (!isset($errors['email']) && $this->dao->emailExists(trim($d['email']), $id)) {
            $errors['email'] = 'Un professionnel utilise déjà cette adresse e-mail.';
        }
        return $errors;
    }

    
    public function peutEtreSupprime(int $id): bool
    {
        return $this->dao->countRdvTotal($id) === 0;
    }
}
