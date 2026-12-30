<?php

class Avis
{
    private $id;
    private $partenaireId;
    private $evenementId;
    private $utilisateurId;
    private $note;
    private $commentaire;
    private $dateAvis;
    private $signale;
    private $statut;

    public function __construct(
        $id, $partenaireId, $evenementId, $utilisateurId,
        $note, $commentaire = '', $dateAvis = null, $signale = 0, $statut = 'visible'
    ) {
        $this->id            = $id;
        $this->partenaireId  = $partenaireId;
        $this->evenementId   = $evenementId;
        $this->utilisateurId = $utilisateurId;
        $this->note          = $note;
        $this->commentaire   = $commentaire;
        $this->dateAvis      = $dateAvis;
        $this->signale       = $signale;
        $this->statut        = $statut;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getPartenaireId() { return $this->partenaireId; }
    public function setPartenaireId($v) { $this->partenaireId = $v; }

    public function getEvenementId() { return $this->evenementId; }
    public function setEvenementId($v) { $this->evenementId = $v; }

    public function getUtilisateurId() { return $this->utilisateurId; }
    public function setUtilisateurId($v) { $this->utilisateurId = $v; }

    public function getNote() { return $this->note; }
    public function setNote($v) { $this->note = $v; }

    public function getCommentaire() { return $this->commentaire; }
    public function setCommentaire($v) { $this->commentaire = $v; }

    public function getDateAvis() { return $this->dateAvis; }
    public function setDateAvis($v) { $this->dateAvis = $v; }

    public function getSignale() { return $this->signale; }
    public function setSignale($v) { $this->signale = $v; }

    public function getStatut() { return $this->statut; }
    public function setStatut($v) { $this->statut = $v; }
}
