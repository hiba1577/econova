<?php
/**
 * VIVORA – Contrôleur de la page d'accueil du Front Office.
 * Action : index – page d'accueil (présentation + aperçu des lieux et événements).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Lieu.php';
require_once __DIR__ . '/../models/Evenement.php';
require_once __DIR__ . '/../models/LieuRepository.php';
require_once __DIR__ . '/../models/EvenementRepository.php';

class HomeController
{
    public function index(): void
    {
        $nbLieux = $nbEvenements = 0;
        $lieux = $evenements = [];
        $erreurBase = false;

        // La page d'accueil reste affichée même si la base est indisponible.
        try {
            $lieuRepo  = new LieuRepository();
            $evenRepo  = new EvenementRepository();
            $nbLieux      = $lieuRepo->count();
            $nbEvenements = $evenRepo->countAVenir();
            $lieux      = array_slice($lieuRepo->findAll(), 0, 3);
            $evenements = array_slice($evenRepo->findAll(true), 0, 3);
        } catch (Throwable $e) {
            $erreurBase = true;
        }

        require __DIR__ . '/../views/front/accueil.php';
    }
}
