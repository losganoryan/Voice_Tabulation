<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$rounds = $pdo->query("SELECT * FROM rounds ORDER BY id")->fetchAll();
$activeRound = getActiveRound($pdo);

// Handle round activation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activate_round'])) {
    $roundId = (int)$_POST['round_id'];
    
    // Deactivate all rounds
    $pdo->query("UPDATE rounds SET is_active = 0");
    
    // Activate selected round
    $stmt = $pdo->prepare("UPDATE rounds SET is_active = 1 WHERE id = ?");
    $stmt->execute([$roundId]);
    
    header('Location: admin.php?success=round_activated');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - The Voice Galimuyod</title>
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

    .card-active {
        border-color: rgba(251, 191, 36, 0.6);
        box-shadow: 0 0 30px rgba(251, 191, 36, 0.3);
    }
    </style>
</head>

<body>
    <!-- Header -->
    <nav class="bg-slate-900/80 backdrop-blur-sm border-b border-amber-500/20">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="title-font text-2xl font-bold text-amber-400">The Voice Galimuyod</h1>
                    <p class="text-amber-200/70 text-sm">Administrator: <?= htmlspecialchars($_SESSION['judge_name']) ?>
                    </p>
                </div>
                <div class="flex items-center gap-4">
                    <a href="index.php"
                        class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-colors">
                        Judge Portal
                    </a>
                    <a href="results.php"
                        class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-semibold transition-colors">
                        View Results
                    </a>
                    <a href="logout.php"
                        class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-colors">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        <!-- Page Title -->
        <div class="mb-8">
            <h2 class="title-font text-5xl font-bold shimmer mb-2">Admin Dashboard</h2>
            <p class="text-amber-200/70 text-lg">Manage competition rounds and view results</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 bg-green-500/20 border border-green-500/50 text-green-300 px-6 py-4 rounded-xl">
            <div class="flex items-center">
                <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span class="font-semibold">Round activated successfully! All judges can now see the new active
                    round.</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Current Active Round -->
        <div class="card card-active rounded-2xl p-8 mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-amber-400 text-sm font-semibold uppercase tracking-wide mb-2">Currently Active
                        Round</div>
                    <h3 class="title-font text-4xl font-bold text-white"><?= htmlspecialchars($activeRound['name']) ?>
                    </h3>
                    <p class="text-amber-200/70 text-lg mt-2">All judges are currently scoring this round</p>
                </div>
                <div class="text-right">
                    <div
                        class="inline-flex items-center px-6 py-3 bg-amber-500/20 border border-amber-500 rounded-full">
                        <span class="w-3 h-3 bg-amber-500 rounded-full animate-pulse mr-3"></span>
                        <span class="text-amber-300 font-bold uppercase tracking-wide">Live</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Round Management -->
        <div class="mb-8">
            <h3 class="title-font text-3xl font-bold text-amber-400 mb-6">Round Management</h3>
            <p class="text-amber-200/70 mb-6">Select a round to activate it for all judges. Only one round can be active
                at a time.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($rounds as $round): ?>
                <div
                    class="card <?= $round['is_active'] ? 'card-active' : '' ?> rounded-xl p-6 transition-all duration-300">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-3">
                                <h4 class="title-font text-2xl font-bold text-white">
                                    <?= htmlspecialchars($round['name']) ?></h4>
                                <?php if ($round['is_active']): ?>
                                <span
                                    class="px-3 py-1 bg-amber-500 text-slate-900 text-xs font-bold rounded-full uppercase">Active</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-amber-200/70 mb-4">Maximum Score: <span
                                    class="text-amber-400 font-semibold"><?= $round['max_score'] ?> points</span></p>

                            <!-- Criteria List -->
                            <?php
                            $criteria = getRoundCriteria($pdo, $round['id']);
                            ?>
                            <div class="bg-slate-900/30 rounded-lg p-4 mb-4">
                                <div class="text-amber-300 text-sm font-semibold mb-2 uppercase tracking-wide">Scoring
                                    Criteria:</div>
                                <ul class="space-y-1 text-slate-300">
                                    <?php foreach ($criteria as $criterion): ?>
                                    <li class="flex items-center justify-between">
                                        <span><?= htmlspecialchars($criterion['name']) ?></span>
                                        <span class="text-amber-400 font-semibold"><?= $criterion['max_points'] ?>
                                            pts</span>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <?php if (!$round['is_active']): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="activate_round" value="1">
                                <input type="hidden" name="round_id" value="<?= $round['id'] ?>">
                                <button type="submit"
                                    onclick="return confirm('Activate <?= htmlspecialchars($round['name']) ?>? This will switch all judges to this round.')"
                                    class="w-full bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-900 font-bold py-3 rounded-lg transition-all transform hover:scale-[1.02] active:scale-[0.98] shadow-lg title-font uppercase tracking-wide">
                                    Activate This Round
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="card rounded-2xl p-8">
            <h3 class="title-font text-3xl font-bold text-amber-400 mb-6">Quick Statistics</h3>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <?php
                $totalContestants = $pdo->query("SELECT COUNT(*) FROM contestants WHERE is_active = 1")->fetchColumn();
                $totalJudges = $pdo->query("SELECT COUNT(*) FROM judges WHERE is_admin = 0")->fetchColumn();
                $totalScores = $pdo->query("SELECT COUNT(*) FROM score_totals WHERE round_id = " . $activeRound['id'])->fetchColumn();
                $completionRate = $totalContestants > 0 ? round(($totalScores / ($totalContestants * $totalJudges)) * 100, 1) : 0;
                ?>

                <div class="bg-slate-900/30 rounded-lg p-6 text-center">
                    <div class="text-4xl font-bold text-amber-400 mb-2"><?= $totalContestants ?></div>
                    <div class="text-slate-300">Active Contestants</div>
                </div>

                <div class="bg-slate-900/30 rounded-lg p-6 text-center">
                    <div class="text-4xl font-bold text-amber-400 mb-2"><?= $totalJudges ?></div>
                    <div class="text-slate-300">Active Judges</div>
                </div>

                <div class="bg-slate-900/30 rounded-lg p-6 text-center">
                    <div class="text-4xl font-bold text-amber-400 mb-2"><?= $totalScores ?></div>
                    <div class="text-slate-300">Scores Submitted</div>
                </div>

                <div class="bg-slate-900/30 rounded-lg p-6 text-center">
                    <div class="text-4xl font-bold text-amber-400 mb-2"><?= $completionRate ?>%</div>
                    <div class="text-slate-300">Completion Rate</div>
                </div>
            </div>
        </div>
    </div>

    <?php
        include './footer.php'
   ?>
</body>

</html>