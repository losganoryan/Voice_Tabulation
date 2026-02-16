<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

$contestantId = isset($_GET['contestant_id']) ? (int)$_GET['contestant_id'] : 0;
$roundId = isset($_GET['round_id']) ? (int)$_GET['round_id'] : 0;
$judgeId = $_SESSION['judge_id'];

if (!$contestantId || !$roundId) {
    jsonResponse(['success' => false, 'message' => 'Missing required parameters']);
}

try {
    $stmt = $pdo->prepare("
        SELECT criterion_id, points
        FROM scores
        WHERE round_id = ? AND contestant_id = ? AND judge_id = ?
    ");
    $stmt->execute([$roundId, $contestantId, $judgeId]);
    $scores = $stmt->fetchAll();
    
    jsonResponse([
        'success' => true,
        'scores' => $scores
    ]);
    
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error fetching scores'], 500);
}
