<?php

class JournalAdmin
{
    private $id;
    private $adminId;
    private $action;
    private $cibleId;
    private $details;
    private $dateAction;

    public function __construct($id, $adminId, $action, $cibleId, $details, $dateAction = null)
    {
        $this->id = $id;
        $this->adminId = $adminId;
        $this->action = $action;
        $this->cibleId = $cibleId;
        $this->details = $details;
        $this->dateAction = $dateAction;
    }

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getAdminId()
    {
        return $this->adminId;
    }

    public function setAdminId($adminId)
    {
        $this->adminId = $adminId;
    }

    public function getAction()
    {
        return $this->action;
    }

    public function setAction($action)
    {
        $this->action = $action;
    }

    public function getCibleId()
    {
        return $this->cibleId;
    }

    public function setCibleId($cibleId)
    {
        $this->cibleId = $cibleId;
    }

    public function getDetails()
    {
        return $this->details;
    }

    public function setDetails($details)
    {
        $this->details = $details;
    }

    public function getDateAction()
    {
        return $this->dateAction;
    }

    public function setDateAction($dateAction)
    {
        $this->dateAction = $dateAction;
    }
}
