<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/EvenementController.php';

$controller = new EvenementController();
$controller->inscription();
