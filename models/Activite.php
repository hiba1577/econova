<?php

class Activite
{
    private $id;
    private $categorieId;
    private $nom;
    private $description;
    private $jour;
    private $heure;
    private $dureeMinutes;
    private $niveau;
    private $adapteVisuel;
    private $adapteAuditif;
    private $adapteMoteur;
    private $adapteCognitif;
    private $statut;

    public function __construct($id, $categorieId, $nom, $description, $jour, $heure, $dureeMinutes = 60, $niveau = 'debutant', $adapteVisuel = 0, $adapteAuditif = 0, $adapteMoteur = 0, $adapteCognitif = 0, $statut = 'active')
    {
        $this->id = $id;
        $this->categorieId = $categorieId;
        $this->nom = $nom;
        $this->description = $description;
        $this->jour = $jour;
        $this->heure = $heure;
        $this->dureeMinutes = $dureeMinutes;
        $this->niveau = $niveau;
        $this->adapteVisuel = $adapteVisuel;
        $this->adapteAuditif = $adapteAuditif;
        $this->adapteMoteur = $adapteMoteur;
        $this->adapteCognitif = $adapteCognitif;
        $this->statut = $statut;
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getCategorieId()
    {
        return $this->categorieId;
    }

    public function setCategorieId($categorieId)
    {
        $this->categorieId = $categorieId;
    }

    public function getNom()
    {
        return $this->nom;
    }

    public function setNom($nom)
    {
        $this->nom = $nom;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function setDescription($description)
    {
        $this->description = $description;
    }

    public function getJour()
    {
        return $this->jour;
    }

    public function setJour($jour)
    {
        $this->jour = $jour;
    }

    public function getHeure()
    {
        return $this->heure;
    }

    public function setHeure($heure)
    {
        $this->heure = $heure;
    }

    public function getDureeMinutes()
    {
        return $this->dureeMinutes;
    }

    public function setDureeMinutes($dureeMinutes)
    {
        $this->dureeMinutes = $dureeMinutes;
    }

    public function getNiveau()
    {
        return $this->niveau;
    }

    public function setNiveau($niveau)
    {
        $this->niveau = $niveau;
    }

    public function getAdapteVisuel()
    {
        return $this->adapteVisuel;
    }

    public function setAdapteVisuel($adapteVisuel)
    {
        $this->adapteVisuel = $adapteVisuel;
    }

    public function getAdapteAuditif()
    {
        return $this->adapteAuditif;
    }

    public function setAdapteAuditif($adapteAuditif)
    {
        $this->adapteAuditif = $adapteAuditif;
    }

    public function getAdapteMoteur()
    {
        return $this->adapteMoteur;
    }

    public function setAdapteMoteur($adapteMoteur)
    {
        $this->adapteMoteur = $adapteMoteur;
    }

    public function getAdapteCognitif()
    {
        return $this->adapteCognitif;
    }

    public function setAdapteCognitif($adapteCognitif)
    {
        $this->adapteCognitif = $adapteCognitif;
    }

    public function getStatut()
    {
        return $this->statut;
    }

    public function setStatut($statut)
    {
        $this->statut = $statut;
    }
}
