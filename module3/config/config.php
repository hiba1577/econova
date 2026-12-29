<?php
date_default_timezone_set('Africa/Tunis');

define('ROOT', dirname(__DIR__));
define('APP_BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '', 3)), '/'));
define('BASE_URL', APP_BASE_URL . '/views/' . (ESPACE === 'back' ? 'BackOffice' : 'FrontOffice'));
define('HEURE_OUVERTURE', 8);
define('HEURE_FERMETURE', 18);
define('DUREE_CRENEAU', 30);
define('JOURS_FERMES', [0]);
define('DELAI_MIN_RESERVATION_H', 2);
define('HORIZON_RESERVATION_JOURS', 60);
define('DELAI_ANNULATION_H', 24);
define('MAX_RDV_ATTENTE_PAR_PRO', 2);
define('SPECIALITES', [
    'Médecin généraliste', 'Kinésithérapeute', 'Psychologue', 'Ergothérapeute',
    'Nutritionniste', 'Orthophoniste', 'Cardiologue', 'Ophtalmologue', 'Gériatre',
]);
define('STATUTS_RDV', [
    'en_attente' => 'En attente',
    'confirme' => 'Confirmé',
    'refuse' => 'Refusé',
    'annule' => 'Annulé',
    'expire' => 'Expiré',
]);
define('STATUTS_ACTIFS', ['en_attente', 'confirme']);
define('STATUTS_PRO', [
    'en_attente' => 'En attente de validation',
    'valide' => 'Validé',
    'refuse' => 'Refusé',
]);
