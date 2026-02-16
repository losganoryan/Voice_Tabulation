<?php
require_once 'config.php';
requireLogin();

// Get filter parameters
$selectedRoundId = isset($_GET['round']) ? (int)$_GET['round'] : null;

// Get all rounds
$rounds = $pdo->query("SELECT * FROM rounds ORDER BY id")->fetchAll();

// If no round selected, use active round
if (!$selectedRoundId) {
    $activeRound = getActiveRound($pdo);
    $selectedRoundId = $activeRound['id'];
}

// Get selected round info
$stmt = $pdo->prepare("SELECT * FROM rounds WHERE id = ?");
$stmt->execute([$selectedRoundId]);
$selectedRound = $stmt->fetch();

// Get aggregated results
$stmt = $pdo->prepare("
    SELECT 
        c.id as contestant_id,
        c.name as contestant_name,
        c.contestant_number,
        AVG(st.total_score) as average_score,
        MIN(st.total_score) as min_score,
        MAX(st.total_score) as max_score,
        COUNT(DISTINCT st.judge_id) as judge_count
    FROM contestants c
    LEFT JOIN score_totals st ON c.id = st.contestant_id AND st.round_id = ?
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY average_score DESC, c.contestant_number
");
$stmt->execute([$selectedRoundId]);
$results = $stmt->fetchAll();

// Get detailed scores by judge
$stmt = $pdo->prepare("
    SELECT 
        st.contestant_id,
        j.name as judge_name,
        st.total_score
    FROM score_totals st
    JOIN judges j ON st.judge_id = j.id
    WHERE st.round_id = ?
    ORDER BY st.contestant_id, j.name
");
$stmt->execute([$selectedRoundId]);
$detailedScores = $stmt->fetchAll();

// Organize detailed scores by contestant
$scoresByContestant = [];
foreach ($detailedScores as $score) {
    $scoresByContestant[$score['contestant_id']][] = $score;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - The Voice Galimuyod</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Cormorant+Garamond:wght@300;400;600&display=swap"
        rel="stylesheet">
    <style>
    body {
        font-family: 'Cormorant Garamond', serif;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
        min-height: 100vh;
    }

    .title-font {
        font-family: 'Playfair Display', serif;
    }

    .shimmer {
        background: linear-gradient(90deg, #f59e0b 0%, #fbbf24 50%, #f59e0b 100%);
        background-size: 200% 100%;
        animation: shimmer 3s infinite;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    @keyframes shimmer {

        0%,
        100% {
            background-position: 200% 0;
        }

        50% {
            background-position: -200% 0;
        }
    }

    .card {
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(251, 191, 36, 0.2);
    }

    .rank-1 {
        background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
        color: #0f172a;
    }

    .rank-2 {
        background: linear-gradient(135deg, #c0c0c0 0%, #e8e8e8 100%);
        color: #0f172a;
    }

    .rank-3 {
        background: linear-gradient(135deg, #cd7f32 0%, #e6a95f 100%);
        color: #0f172a;
    }

    @media print {
        body {
            background: white;
        }

        .no-print {
            display: none;
        }
    }
    </style>
</head>

<body>
    <!-- Header -->
    <nav class="bg-slate-900/80 backdrop-blur-sm border-b border-amber-500/20 no-print">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="title-font text-2xl font-bold text-amber-400">The Voice Galimuyod</h1>
                    <p class="text-amber-200/70 text-sm">Results & Rankings</p>
                </div>
                <div class="flex items-center gap-4">
                    <?php if (isAdmin()): ?>
                    <a href="admin.php"
                        class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-semibold transition-colors">
                        Admin Panel
                    </a>
                    <?php endif; ?>
                    <a href="index.php"
                        class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-colors">
                        Back to Judging
                    </a>
                    <button onclick="window.print()"
                        class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-colors">
                        Print Results
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        <!-- Page Header -->
        <div class="flex items-center justify-between mb-8">
            <div>
                <h2 class="title-font text-5xl font-bold shimmer mb-2">Competition Results</h2>
                <p class="text-amber-200/70 text-lg"><?= htmlspecialchars($selectedRound['name']) ?></p>
            </div>

            <!-- Round Selector -->
            <div class="no-print">
                <label class="block text-amber-200 text-sm font-semibold mb-2 uppercase tracking-wide">Select
                    Round</label>
                <select onchange="window.location.href='results.php?round=' + this.value"
                    class="px-4 py-3 bg-slate-900/50 border border-amber-500/30 rounded-lg text-white focus:outline-none focus:border-amber-500 transition-all">
                    <?php foreach ($rounds as $round): ?>
                    <option value="<?= $round['id'] ?>" <?= $round['id'] == $selectedRoundId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($round['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Results Table -->
        <div class="card rounded-2xl overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-slate-900/50">
                        <tr>
                            <th class="px-6 py-4 text-left text-amber-400 font-bold uppercase tracking-wide">Rank</th>
                            <th class="px-6 py-4 text-left text-amber-400 font-bold uppercase tracking-wide">Contestant
                            </th>
                            <th class="px-6 py-4 text-center text-amber-400 font-bold uppercase tracking-wide">Average
                                Score</th>
                            <th class="px-6 py-4 text-center text-amber-400 font-bold uppercase tracking-wide">Min Score
                            </th>
                            <th class="px-6 py-4 text-center text-amber-400 font-bold uppercase tracking-wide">Max Score
                            </th>
                            <th class="px-6 py-4 text-center text-amber-400 font-bold uppercase tracking-wide">Judges
                            </th>
                            <th class="px-6 py-4 text-center text-amber-400 font-bold uppercase tracking-wide no-print">
                                Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amber-500/10">
                        <?php 
                        $rank = 1;
                        foreach ($results as $result): 
                            $hasScore = $result['judge_count'] > 0;
                            $rankClass = '';
                            if ($hasScore) {
                                if ($rank == 1) $rankClass = 'rank-1';
                                elseif ($rank == 2) $rankClass = 'rank-2';
                                elseif ($rank == 3) $rankClass = 'rank-3';
                            }
                        ?>
                        <tr class="hover:bg-slate-900/20 transition-colors">
                            <td class="px-6 py-5">
                                <?php if ($hasScore): ?>
                                <div
                                    class="inline-flex items-center justify-center w-12 h-12 <?= $rankClass ?> rounded-full font-bold text-xl">
                                    <?= $rank ?>
                                </div>
                                <?php else: ?>
                                <div class="text-slate-500">-</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-5">
                                <div class="flex items-center">
                                    <div
                                        class="w-10 h-10 rounded-full bg-amber-500/20 flex items-center justify-center text-amber-400 font-bold mr-3">
                                        <?= $result['contestant_number'] ?>
                                    </div>
                                    <div>
                                        <div class="text-white font-semibold text-lg">
                                            <?= htmlspecialchars($result['contestant_name']) ?></div>
                                        <div class="text-slate-400 text-sm">Contestant
                                            #<?= $result['contestant_number'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-5 text-center">
                                <?php if ($hasScore): ?>
                                <div class="text-3xl font-bold text-amber-400">
                                    <?= number_format($result['average_score'], 2) ?>
                                </div>
                                <?php else: ?>
                                <div class="text-slate-500">No scores yet</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-5 text-center text-slate-300 text-lg">
                                <?= $hasScore ? number_format($result['min_score'], 2) : '-' ?>
                            </td>
                            <td class="px-6 py-5 text-center text-slate-300 text-lg">
                                <?= $hasScore ? number_format($result['max_score'], 2) : '-' ?>
                            </td>
                            <td class="px-6 py-5 text-center">
                                <span
                                    class="inline-flex items-center px-3 py-1 bg-amber-500/20 text-amber-300 rounded-full text-sm font-semibold">
                                    <?= $result['judge_count'] ?> judge<?= $result['judge_count'] != 1 ? 's' : '' ?>
                                </span>
                            </td>
                            <td class="px-6 py-5 text-center no-print">
                                <?php if ($hasScore): ?>
                                <button onclick="toggleDetails(<?= $result['contestant_id'] ?>)"
                                    class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-semibold transition-colors">
                                    View Details
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <!-- Detailed Scores Row (Hidden by default) -->
                        <?php if ($hasScore && isset($scoresByContestant[$result['contestant_id']])): ?>
                        <tr id="details-<?= $result['contestant_id'] ?>" class="hidden bg-slate-900/30">
                            <td colspan="7" class="px-6 py-5">
                                <div class="max-w-2xl mx-auto">
                                    <h4 class="title-font text-xl font-bold text-amber-400 mb-4">Individual Judge Scores
                                    </h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <?php foreach ($scoresByContestant[$result['contestant_id']] as $judgeScore): ?>
                                        <div class="bg-slate-900/50 rounded-lg p-4 flex items-center justify-between">
                                            <span
                                                class="text-slate-300"><?= htmlspecialchars($judgeScore['judge_name']) ?></span>
                                            <span
                                                class="text-amber-400 font-bold text-lg"><?= number_format($judgeScore['total_score'], 2) ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>

                        <?php 
                        if ($hasScore) $rank++;
                        endforeach; 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Summary Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="card rounded-xl p-6">
                <div class="text-amber-400 text-sm font-semibold uppercase tracking-wide mb-2">Total Contestants</div>
                <div class="text-4xl font-bold text-white"><?= count($results) ?></div>
            </div>

            <div class="card rounded-xl p-6">
                <div class="text-amber-400 text-sm font-semibold uppercase tracking-wide mb-2">Scores Submitted</div>
                <div class="text-4xl font-bold text-white">
                    <?= array_sum(array_column($results, 'judge_count')) ?>
                </div>
            </div>

            <div class="card rounded-xl p-6">
                <div class="text-amber-400 text-sm font-semibold uppercase tracking-wide mb-2">Average Score</div>
                <div class="text-4xl font-bold text-white">
                    <?php
                     $scoresWithData = array_filter($results, function($r) {
                        return $r['judge_count'] > 0;
                    });
                    $overallAvg = count($scoresWithData) > 0 ? 
                array_sum(array_column($scoresWithData, 'average_score')) / count($scoresWithData) : 0;
                    echo number_format($overallAvg, 2);
                    ?>
                </div>
            </div>
        </div>
    </div>

    <?php
        require 'footer.php'
   ?>

    <script>
    function toggleDetails(contestantId) {
        const detailsRow = document.getElementById('details-' + contestantId);
        if (detailsRow.classList.contains('hidden')) {
            detailsRow.classList.remove('hidden');
        } else {
            detailsRow.classList.add('hidden');
        }
    }
    </script>
</body>

</html>