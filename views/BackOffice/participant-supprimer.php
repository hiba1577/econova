<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/EvenementController.php';

exigerAdmin(); // accès réservé aux administrateurs
$controller = new EvenementController();
$controller->adminParticipantDelete();
