<?php
/**
 * Adaptateur : les modèles du module Lieux et Événements appellent
 * Database::getInstance()->getConnection(). On leur fournit la connexion PDO
 * commune au site (config.php), pour qu'il n'y ait qu'une seule configuration.
 */
require_once __DIR__ . '/../config.php';

class Database
{
    private static $instance = null;

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return config::getConnexion();
    }
}
