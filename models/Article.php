<?php

class Article
{
    private $id;
    private $auteurId;
    private $titre;
    private $contenu;
    private $datePublication;
    private $dateModification;

    public function __construct($id, $auteurId, $titre, $contenu, $datePublication = null, $dateModification = null)
    {
        $this->id = $id;
        $this->auteurId = $auteurId;
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->datePublication = $datePublication;
        $this->dateModification = $dateModification;
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getAuteurId()
    {
        return $this->auteurId;
    }

    public function setAuteurId($auteurId)
    {
        $this->auteurId = $auteurId;
    }

    public function getTitre()
    {
        return $this->titre;
    }

    public function setTitre($titre)
    {
        $this->titre = $titre;
    }

    public function getContenu()
    {
        return $this->contenu;
    }

    public function setContenu($contenu)
    {
        $this->contenu = $contenu;
    }

    public function getDatePublication()
    {
        return $this->datePublication;
    }

    public function setDatePublication($datePublication)
    {
        $this->datePublication = $datePublication;
    }

    public function getDateModification()
    {
        return $this->dateModification;
    }

    public function setDateModification($dateModification)
    {
        $this->dateModification = $dateModification;
    }
}

