<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/LieuController.php';

$controller = new LieuController();
$controller->list();
