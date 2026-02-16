<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

try {
    $activeRound = getActiveRound($pdo);
    
    if ($activeRound) {
        jsonResponse([
            'success' => true,
            'round_id' => $activeRound['id'],
            'round_name' => $activeRound['name']
        ]);
    } else {
        jsonResponse([
            'success' => false,
            'message' => 'No active round'
        ]);
    }
    
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error checking round'], 500);
}
