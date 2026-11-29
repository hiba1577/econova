<?php

class Campagne
{
    private $id;
    private $partenaireId;
    private $titre;
    private $description;
    private $objectifMontant;
    private $dateDebut;
    private $dateFin;
    private $statut;
    private $urgence;

    public function __construct($id, $partenaireId, $titre, $description, $objectifMontant, $dateDebut, $dateFin, $statut = 'active', $urgence = 0)
    {
        $this->id = $id;
        $this->partenaireId = $partenaireId;
        $this->titre = $titre;
        $this->description = $description;
        $this->objectifMontant = $objectifMontant;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
        $this->statut = $statut;
        $this->urgence = $urgence;
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getPartenaireId()
    {
        return $this->partenaireId;
    }

    public function setPartenaireId($partenaireId)
    {
        $this->partenaireId = $partenaireId;
    }

    public function getTitre()
    {
        return $this->titre;
    }

    public function setTitre($titre)
    {
        $this->titre = $titre;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function setDescription($description)
    {
        $this->description = $description;
    }

    public function getObjectifMontant()
    {
        return $this->objectifMontant;
    }

    public function setObjectifMontant($objectifMontant)
    {
        $this->objectifMontant = $objectifMontant;
    }

    public function getDateDebut()
    {
        return $this->dateDebut;
    }

    public function setDateDebut($dateDebut)
    {
        $this->dateDebut = $dateDebut;
    }

    public function getDateFin()
    {
        return $this->dateFin;
    }

    public function setDateFin($dateFin)
    {
        $this->dateFin = $dateFin;
    }

    public function getStatut()
    {
        return $this->statut;
    }

    public function setStatut($statut)
    {
        $this->statut = $statut;
    }

    public function getUrgence()
    {
        return $this->urgence;
    }

    public function setUrgence($urgence)
    {
        $this->urgence = $urgence;
    }
}
