<?php
require_once 'config.php';

// If already logged in, redirect
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM judges WHERE username = ?");
        $stmt->execute([$username]);
        $judge = $stmt->fetch();
        
        if ($judge && password_verify($password, $judge['password'])) {
            $_SESSION['judge_id'] = $judge['id'];
            $_SESSION['judge_name'] = $judge['name'];
            $_SESSION['is_admin'] = $judge['is_admin'];
            
            if ($judge['is_admin']) {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $error = 'Invalid username or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Judge Login - The Voice Galimuyod</title>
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

    .glow {
        box-shadow: 0 0 20px rgba(251, 191, 36, 0.3), 0 0 40px rgba(251, 191, 36, 0.2);
    }

    .input-glow:focus {
        box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.3);
    }
    </style>
</head>

<body class="flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo/Header -->
        <div class="text-center mb-12 animate-fadeIn">
            <div class="inline-block mb-4">
                <svg class="w-20 h-20 mx-auto" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L2 7V17L12 22L22 17V7L12 2Z" stroke="#fbbf24" stroke-width="2"
                        stroke-linejoin="round" />
                    <path d="M12 12L12 22" stroke="#fbbf24" stroke-width="2" />
                    <path d="M12 2L12 12" stroke="#fbbf24" stroke-width="2" />
                    <path d="M2 7L12 12L22 7" stroke="#fbbf24" stroke-width="2" stroke-linejoin="round" />
                </svg>
            </div>
            <h1 class="title-font text-5xl font-bold shimmer mb-2">The Voice Galimuyod</h1>
            <p class="text-amber-200/70 text-xl tracking-widest uppercase">Judging Portal</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white/10 backdrop-blur-lg rounded-2xl p-8 glow border border-amber-500/20">
            <h2 class="title-font text-3xl font-bold text-amber-400 mb-6 text-center">Judge Sign In</h2>

            <?php if ($error): ?>
            <div class="bg-red-500/20 border border-red-500/50 text-red-300 px-4 py-3 rounded-lg mb-6">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <div>
                    <label class="block text-amber-200 text-sm font-semibold mb-2 tracking-wide uppercase"
                        for="username">
                        Username
                    </label>
                    <input type="text" id="username" name="username" required
                        class="input-glow w-full px-4 py-3 bg-slate-900/50 border border-amber-500/30 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-amber-500 transition-all"
                        placeholder="Enter your username">
                </div>

                <div>
                    <label class="block text-amber-200 text-sm font-semibold mb-2 tracking-wide uppercase"
                        for="password">
                        Password
                    </label>
                    <input type="password" id="password" name="password" required
                        class="input-glow w-full px-4 py-3 bg-slate-900/50 border border-amber-500/30 rounded-lg text-white placeholder-slate-400 focus:outline-none focus:border-amber-500 transition-all"
                        placeholder="Enter your password">
                </div>

                <button type="submit"
                    class="w-full bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-slate-900 font-bold py-4 rounded-lg transition-all transform hover:scale-[1.02] active:scale-[0.98] shadow-lg hover:shadow-xl title-font text-lg tracking-wide uppercase">
                    Enter Judging Portal
                </button>
            </form>

            <div class="mt-6 text-center text-slate-400 text-sm">
                <p>Demo Credentials:</p>
                <p class="text-amber-300/70 mt-1">Judge: <span class="font-semibold">judge1</span> / Password: <span
                        class="font-semibold">judge123</span></p>
                <p class="text-amber-300/70">Admin: <span class="font-semibold">admin</span> / Password: <span
                        class="font-semibold">judge123</span></p>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-8 text-slate-400 text-sm">
            <p>&copy; 2026 The Voice Galimuyod Tabulation System</p>
        </div>
    </div>

    <style>
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-fadeIn {
        animation: fadeIn 0.8s ease-out;
    }
    </style>
</body>

</html>