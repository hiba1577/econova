<?php
class Database
{
    public static function getConnection(): PDO
    {
        return config::getConnexion();
    }
}
