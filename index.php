<?php
require_once 'config.php';
requireLogin();

$activeRound = getActiveRound($pdo);
$contestants = getActiveContestants($pdo);

if (!$activeRound) {
    die("No active round. Please contact the administrator.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Judge Scoring - <?= htmlspecialchars($activeRound['name']) ?></title>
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

    .card:hover {
        border-color: rgba(251, 191, 36, 0.4);
        box-shadow: 0 0 20px rgba(251, 191, 36, 0.2);
    }

    .score-input:focus {
        box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3);
    }

    .total-display {
        background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
        animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.9;
        }
    }
    </style>
</head>

<body>
    <!-- Header -->
    <nav class="bg-slate-900/80 backdrop-blur-sm border-b border-amber-500/20 sticky top-0 z-50">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="title-font text-2xl font-bold text-amber-400">The Voice Galimuyod</h1>
                    <p class="text-amber-200/70 text-sm">Judge: <?= htmlspecialchars($_SESSION['judge_name']) ?></p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <div class="text-amber-300 font-semibold uppercase tracking-wide text-sm">Active Round</div>
                        <div class="title-font text-xl text-white"><?= htmlspecialchars($activeRound['name']) ?></div>
                    </div>
                    <?php if (isAdmin()): ?>
                    <a href="admin.php"
                        class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-semibold transition-colors">
                        Admin Panel
                    </a>
                    <?php endif; ?>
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
        <!-- Round Info Banner -->
        <div class="card rounded-2xl p-6 mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="title-font text-4xl font-bold shimmer mb-2"><?= htmlspecialchars($activeRound['name']) ?>
                    </h2>
                    <p class="text-amber-200/70 text-lg">Maximum Score: <span
                            class="text-amber-400 font-bold"><?= $activeRound['max_score'] ?> points</span></p>
                </div>
                <div class="text-right">
                    <a href="results.php"
                        class="inline-block px-6 py-3 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-900 font-bold rounded-lg transition-all transform hover:scale-105 shadow-lg">
                        View Results
                    </a>
                </div>
            </div>
        </div>

        <!-- Contestants Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <?php foreach ($contestants as $contestant): ?>
            <div class="card rounded-2xl p-6 transition-all duration-300" data-contestant-id="<?= $contestant['id'] ?>">
                <!-- Contestant Header -->
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-amber-500/20">
                    <div>
                        <div class="text-amber-400 text-sm font-semibold uppercase tracking-wide">Contestant
                            #<?= $contestant['contestant_number'] ?></div>
                        <h3 class="title-font text-2xl font-bold text-white">
                            <?= htmlspecialchars($contestant['name']) ?></h3>
                    </div>
                    <div class="text-right">
                        <div class="text-slate-400 text-xs uppercase tracking-wide">Total Score</div>
                        <div class="total-score text-4xl font-bold text-amber-400"
                            data-contestant="<?= $contestant['id'] ?>">0</div>
                    </div>
                </div>

                <!-- Scoring Form -->
                <form class="scoring-form space-y-4" data-contestant-id="<?= $contestant['id'] ?>">
                    <input type="hidden" name="round_id" value="<?= $activeRound['id'] ?>">
                    <input type="hidden" name="contestant_id" value="<?= $contestant['id'] ?>">

                    <div class="criteria-container space-y-4"></div>

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full mt-6 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-900 font-bold py-4 rounded-lg transition-all transform hover:scale-[1.02] active:scale-[0.98] shadow-lg hover:shadow-xl title-font text-lg uppercase tracking-wide disabled:opacity-50 disabled:cursor-not-allowed">
                        Submit Score
                    </button>

                    <div class="status-message mt-4 text-center text-sm"></div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
        include './footer.php'
   ?>



    <script>
    // Round criteria configuration
    const roundCriteria = {
        <?= $activeRound['id'] ?>: []
    };

    // Fetch criteria for active round
    fetch('api/get_criteria.php?round_id=<?= $activeRound['id'] ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                roundCriteria[<?= $activeRound['id'] ?>] = data.criteria;
                initializeForms();
            }
        });

    function initializeForms() {
        const forms = document.querySelectorAll('.scoring-form');

        forms.forEach(form => {
            const contestantId = form.dataset.contestantId;
            const container = form.querySelector('.criteria-container');
            const criteria = roundCriteria[<?= $activeRound['id'] ?>];

            // Generate input fields for each criterion
            criteria.forEach(criterion => {
                const div = document.createElement('div');
                div.className = 'criterion-input';
                div.innerHTML = `
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-amber-200 font-semibold">${criterion.name}</label>
                            <span class="text-amber-400/70 text-sm">Max: ${criterion.max_points} pts</span>
                        </div>
                        <input 
                            type="number" 
                            name="scores[${criterion.id}]"
                            step="0.01"
                            min="0" 
                            max="${criterion.max_points}"
                            class="score-input w-full px-4 py-3 bg-slate-900/50 border border-amber-500/30 rounded-lg text-white text-lg font-semibold focus:outline-none focus:border-amber-500 transition-all"
                            placeholder="0.00"
                            data-max="${criterion.max_points}"
                            data-criterion-id="${criterion.id}"
                            required
                        >
                        <div class="error-message text-red-400 text-sm mt-1 hidden"></div>
                    `;
                container.appendChild(div);
            });

            // Add event listeners for real-time calculation
            const inputs = form.querySelectorAll('.score-input');
            inputs.forEach(input => {
                input.addEventListener('input', () => {
                    validateAndCalculate(form, contestantId);
                });
            });

            // Handle form submission
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                submitScore(form, contestantId);
            });

            // Load existing scores if any
            loadExistingScores(contestantId);
        });
    }

    function validateAndCalculate(form, contestantId) {
        const inputs = form.querySelectorAll('.score-input');
        let total = 0;
        let isValid = true;

        inputs.forEach(input => {
            const value = parseFloat(input.value) || 0;
            const max = parseFloat(input.dataset.max);
            const errorMsg = input.parentElement.querySelector('.error-message');

            if (value > max) {
                errorMsg.textContent = `Cannot exceed ${max} points`;
                errorMsg.classList.remove('hidden');
                input.classList.add('border-red-500');
                isValid = false;
            } else if (value < 0) {
                errorMsg.textContent = 'Score cannot be negative';
                errorMsg.classList.remove('hidden');
                input.classList.add('border-red-500');
                isValid = false;
            } else {
                errorMsg.classList.add('hidden');
                input.classList.remove('border-red-500');
                total += value;
            }
        });

        // Update total display
        const totalDisplay = document.querySelector(`.total-score[data-contestant="${contestantId}"]`);
        totalDisplay.textContent = total.toFixed(2);

        // Enable/disable submit button
        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.disabled = !isValid;

        return isValid;
    }

    function submitScore(form, contestantId) {
        const formData = new FormData(form);
        const statusMsg = form.querySelector('.status-message');
        const submitBtn = form.querySelector('button[type="submit"]');

        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';
        statusMsg.textContent = '';

        fetch('api/submit_score.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statusMsg.innerHTML =
                        '<span class="text-green-400 font-semibold">✓ Score submitted successfully!</span>';
                    setTimeout(() => {
                        statusMsg.textContent = '';
                    }, 3000);
                } else {
                    statusMsg.innerHTML = `<span class="text-red-400">✗ ${data.message}</span>`;
                }
            })
            .catch(error => {
                statusMsg.innerHTML = '<span class="text-red-400">✗ Error submitting score</span>';
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Score';
            });
    }

    function loadExistingScores(contestantId) {
        fetch(`api/get_score.php?contestant_id=${contestantId}&round_id=<?= $activeRound['id'] ?>`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.scores) {
                    const form = document.querySelector(`.scoring-form[data-contestant-id="${contestantId}"]`);
                    data.scores.forEach(score => {
                        const input = form.querySelector(
                            `input[data-criterion-id="${score.criterion_id}"]`);
                        if (input) {
                            input.value = score.points;
                        }
                    });
                    validateAndCalculate(form, contestantId);
                }
            });
    }

    // Auto-refresh active round every 30 seconds
    setInterval(() => {
        fetch('api/check_round.php')
            .then(response => response.json())
            .then(data => {
                if (data.round_id !== <?= $activeRound['id'] ?>) {
                    location.reload();
                }
            });
    }, 30000);
    </script>
</body>

</html>