<?php
/**
 * Endpoint AJAX : assistant IA Vivora
 * Appelé en POST par assets/js/chat.js
 */
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/AssistantController.php';

$action = $_GET['action'] ?? 'repondre';
$ctrl   = new AssistantController();

if ($action === 'effacer') {
    $ctrl->effacer();
} else {
    $ctrl->repondre();
}
