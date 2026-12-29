<?php

class Commentaire
{
    private $id;
    private $articleId;
    private $utilisateurId;
    private $contenu;
    private $dateCommentaire;
    private $signale;
    private $statut;

    public function __construct($id, $articleId, $utilisateurId, $contenu, $dateCommentaire = null, $signale = 0, $statut = 'visible')
    {
        $this->id = $id;
        $this->articleId = $articleId;
        $this->utilisateurId = $utilisateurId;
        $this->contenu = $contenu;
        $this->dateCommentaire = $dateCommentaire;
        $this->signale = $signale;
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

    public function getArticleId()
    {
        return $this->articleId;
    }

    public function setArticleId($articleId)
    {
        $this->articleId = $articleId;
    }

    public function getUtilisateurId()
    {
        return $this->utilisateurId;
    }

    public function setUtilisateurId($utilisateurId)
    {
        $this->utilisateurId = $utilisateurId;
    }

    public function getContenu()
    {
        return $this->contenu;
    }

    public function setContenu($contenu)
    {
        $this->contenu = $contenu;
    }

    public function getDateCommentaire()
    {
        return $this->dateCommentaire;
    }

    public function setDateCommentaire($dateCommentaire)
    {
        $this->dateCommentaire = $dateCommentaire;
    }

    public function getSignale()
    {
        return $this->signale;
    }

    public function setSignale($signale)
    {
        $this->signale = $signale;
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
