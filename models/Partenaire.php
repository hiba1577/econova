<?php

class Partenaire
{
    private $id;
    private $nom;
    private $type;
    private $email;
    private $telephone;
    private $adresse;
    private $description;
    private $logo;
    private $statut;
    private $dateDebut;
    private $rampeAcces;
    private $ascenseur;
    private $parkingHandicap;
    private $toilettesAdaptees;
    private $langueDesSignes;
    private $niveauSponsor;

    public function __construct($id, $nom, $type, $email, $telephone, $adresse, $description, $logo = null, $statut = 'actif', $dateDebut = null, $rampeAcces = 0, $ascenseur = 0, $parkingHandicap = 0, $toilettesAdaptees = 0, $langueDesSignes = 0, $niveauSponsor = 'aucun')
    {
        $this->id = $id;
        $this->nom = $nom;
        $this->type = $type;
        $this->email = $email;
        $this->telephone = $telephone;
        $this->adresse = $adresse;
        $this->description = $description;
        $this->logo = $logo;
        $this->statut = $statut;
        $this->dateDebut = $dateDebut;
        $this->rampeAcces = $rampeAcces;
        $this->ascenseur = $ascenseur;
        $this->parkingHandicap = $parkingHandicap;
        $this->toilettesAdaptees = $toilettesAdaptees;
        $this->langueDesSignes = $langueDesSignes;
        $this->niveauSponsor = $niveauSponsor;
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getNom()
    {
        return $this->nom;
    }

    public function setNom($nom)
    {
        $this->nom = $nom;
    }

    public function getType()
    {
        return $this->type;
    }

    public function setType($type)
    {
        $this->type = $type;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail($email)
    {
        $this->email = $email;
    }

    public function getTelephone()
    {
        return $this->telephone;
    }

    public function setTelephone($telephone)
    {
        $this->telephone = $telephone;
    }

    public function getAdresse()
    {
        return $this->adresse;
    }

    public function setAdresse($adresse)
    {
        $this->adresse = $adresse;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function setDescription($description)
    {
        $this->description = $description;
    }

    public function getLogo()
    {
        return $this->logo;
    }

    public function setLogo($logo)
    {
        $this->logo = $logo;
    }

    public function getStatut()
    {
        return $this->statut;
    }

    public function setStatut($statut)
    {
        $this->statut = $statut;
    }

    public function getDateDebut()
    {
        return $this->dateDebut;
    }

    public function setDateDebut($dateDebut)
    {
        $this->dateDebut = $dateDebut;
    }

    public function getRampeAcces()
    {
        return $this->rampeAcces;
    }

    public function setRampeAcces($rampeAcces)
    {
        $this->rampeAcces = $rampeAcces;
    }

    public function getAscenseur()
    {
        return $this->ascenseur;
    }

    public function setAscenseur($ascenseur)
    {
        $this->ascenseur = $ascenseur;
    }

    public function getParkingHandicap()
    {
        return $this->parkingHandicap;
    }

    public function setParkingHandicap($parkingHandicap)
    {
        $this->parkingHandicap = $parkingHandicap;
    }

    public function getToilettesAdaptees()
    {
        return $this->toilettesAdaptees;
    }

    public function setToilettesAdaptees($toilettesAdaptees)
    {
        $this->toilettesAdaptees = $toilettesAdaptees;
    }

    public function getLangueDesSignes()
    {
        return $this->langueDesSignes;
    }

    public function setLangueDesSignes($langueDesSignes)
    {
        $this->langueDesSignes = $langueDesSignes;
    }

    public function getNiveauSponsor()
    {
        return $this->niveauSponsor;
    }

    public function setNiveauSponsor($niveauSponsor)
    {
        $this->niveauSponsor = $niveauSponsor;
    }
}
