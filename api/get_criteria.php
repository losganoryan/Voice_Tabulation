<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

$roundId = isset($_GET['round_id']) ? (int)$_GET['round_id'] : 0;

if (!$roundId) {
    jsonResponse(['success' => false, 'message' => 'Round ID required']);
}

try {
    $criteria = getRoundCriteria($pdo, $roundId);
    jsonResponse([
        'success' => true,
        'criteria' => $criteria
    ]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error fetching criteria'], 500);
}
