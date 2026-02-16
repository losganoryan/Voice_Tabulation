<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

$roundId = isset($_POST['round_id']) ? (int)$_POST['round_id'] : 0;
$contestantId = isset($_POST['contestant_id']) ? (int)$_POST['contestant_id'] : 0;
$scores = isset($_POST['scores']) ? $_POST['scores'] : [];
$judgeId = $_SESSION['judge_id'];

if (!$roundId || !$contestantId || empty($scores)) {
    jsonResponse(['success' => false, 'message' => 'Missing required fields']);
}

try {
    // Get round max score and criteria
    $stmt = $pdo->prepare("SELECT max_score FROM rounds WHERE id = ?");
    $stmt->execute([$roundId]);
    $round = $stmt->fetch();
    
    if (!$round) {
        jsonResponse(['success' => false, 'message' => 'Invalid round']);
    }
    
    $criteria = getRoundCriteria($pdo, $roundId);
    $criteriaMap = [];
    foreach ($criteria as $criterion) {
        $criteriaMap[$criterion['id']] = $criterion['max_points'];
    }
    
    // Validate scores
    $totalScore = 0;
    foreach ($scores as $criterionId => $points) {
        $criterionId = (int)$criterionId;
        $points = (float)$points;
        
        if (!isset($criteriaMap[$criterionId])) {
            jsonResponse(['success' => false, 'message' => 'Invalid criterion']);
        }
        
        if ($points < 0 || $points > $criteriaMap[$criterionId]) {
            jsonResponse(['success' => false, 'message' => 'Score out of range']);
        }
        
        $totalScore += $points;
    }
    
    if ($totalScore > $round['max_score']) {
        jsonResponse(['success' => false, 'message' => 'Total score exceeds maximum']);
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    try {
        // Delete existing scores for this combination
        $stmt = $pdo->prepare("
            DELETE FROM scores 
            WHERE round_id = ? AND contestant_id = ? AND judge_id = ?
        ");
        $stmt->execute([$roundId, $contestantId, $judgeId]);
        
        // Insert new scores
        $stmt = $pdo->prepare("
            INSERT INTO scores (round_id, contestant_id, judge_id, criterion_id, points)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        foreach ($scores as $criterionId => $points) {
            $stmt->execute([$roundId, $contestantId, $judgeId, (int)$criterionId, (float)$points]);
        }
        
        // Update or insert total score
        $stmt = $pdo->prepare("
            INSERT INTO score_totals (round_id, contestant_id, judge_id, total_score)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE total_score = ?, submitted_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$roundId, $contestantId, $judgeId, $totalScore, $totalScore]);
        
        $pdo->commit();
        
        jsonResponse([
            'success' => true,
            'message' => 'Score submitted successfully',
            'total_score' => $totalScore
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error submitting score: ' . $e->getMessage()], 500);
}
