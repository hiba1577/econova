<?php

class Notification
{
    private $id;
    private $utilisateurId;
    private $message;
    private $lu;
    private $dateCreation;
    private $lien;

    public function __construct($id, $utilisateurId, $message, $lu = 0, $dateCreation = null, $lien = null)
    {
        $this->id = $id;
        $this->utilisateurId = $utilisateurId;
        $this->message = $message;
        $this->lu = $lu;
        $this->dateCreation = $dateCreation;
        $this->lien = $lien;
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getUtilisateurId()
    {
        return $this->utilisateurId;
    }

    public function setUtilisateurId($utilisateurId)
    {
        $this->utilisateurId = $utilisateurId;
    }

    public function getMessage()
    {
        return $this->message;
    }

    public function setMessage($message)
    {
        $this->message = $message;
    }

    public function getLu()
    {
        return $this->lu;
    }

    public function setLu($lu)
    {
        $this->lu = $lu;
    }

    public function getDateCreation()
    {
        return $this->dateCreation;
    }

    public function setDateCreation($dateCreation)
    {
        $this->dateCreation = $dateCreation;
    }

    public function getLien()
    {
        return $this->lien;
    }

    public function setLien($lien)
    {
        $this->lien = $lien;
    }
}
