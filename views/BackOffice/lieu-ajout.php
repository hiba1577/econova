<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/LieuController.php';

exigerAdmin(); // accès réservé aux administrateurs
$controller = new LieuController();
$controller->adminCreate();
