<?php
/**
 * Installation Verification Script
 * Run this file to check if your system is properly configured
 * Access via: http://yourserver/install_check.php
 * DELETE THIS FILE after successful installation!
 */

$errors = [];
$warnings = [];
$success = [];

// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
    $success[] = "✓ PHP version " . PHP_VERSION . " (OK)";
} else {
    $errors[] = "✗ PHP version " . PHP_VERSION . " is too old. Required: 7.4+";
}

// Check required PHP extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'session', 'json'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        $success[] = "✓ PHP extension '$ext' loaded";
    } else {
        $errors[] = "✗ PHP extension '$ext' not loaded";
    }
}

// Check if config file exists
if (file_exists('config.php')) {
    $success[] = "✓ config.php found";
    
    // Try to include it
    try {
        require_once 'config.php';
        
        // Check database connection
        try {
            $testQuery = $pdo->query("SELECT 1");
            $success[] = "✓ Database connection successful";
            
            // Check if tables exist
            $tables = ['rounds', 'criteria', 'contestants', 'judges', 'scores', 'score_totals'];
            foreach ($tables as $table) {
                $result = $pdo->query("SHOW TABLES LIKE '$table'");
                if ($result->rowCount() > 0) {
                    $success[] = "✓ Table '$table' exists";
                } else {
                    $errors[] = "✗ Table '$table' missing";
                }
            }
            
            // Check if default data exists
            $judgeCount = $pdo->query("SELECT COUNT(*) FROM judges")->fetchColumn();
            if ($judgeCount > 0) {
                $success[] = "✓ Default judges created ($judgeCount judges)";
            } else {
                $warnings[] = "⚠ No judges found in database";
            }
            
            $contestantCount = $pdo->query("SELECT COUNT(*) FROM contestants")->fetchColumn();
            if ($contestantCount > 0) {
                $success[] = "✓ Default contestants created ($contestantCount contestants)";
            } else {
                $warnings[] = "⚠ No contestants found in database";
            }
            
            $roundCount = $pdo->query("SELECT COUNT(*) FROM rounds")->fetchColumn();
            if ($roundCount >= 4) {
                $success[] = "✓ All rounds configured ($roundCount rounds)";
            } else {
                $errors[] = "✗ Missing rounds (found $roundCount, expected 4)";
            }
            
        } catch (PDOException $e) {
            $errors[] = "✗ Database connection failed: " . $e->getMessage();
        }
        
    } catch (Exception $e) {
        $errors[] = "✗ Error loading config.php: " . $e->getMessage();
    }
} else {
    $errors[] = "✗ config.php not found";
}

// Check file permissions
$writableFiles = ['config.php'];
foreach ($writableFiles as $file) {
    if (file_exists($file)) {
        if (is_readable($file)) {
            $success[] = "✓ $file is readable";
        } else {
            $errors[] = "✗ $file is not readable";
        }
    }
}

// Check API directory
if (is_dir('api')) {
    $success[] = "✓ API directory exists";
    
    $apiFiles = ['get_criteria.php', 'submit_score.php', 'get_score.php', 'check_round.php'];
    foreach ($apiFiles as $file) {
        if (file_exists("api/$file")) {
            $success[] = "✓ api/$file exists";
        } else {
            $errors[] = "✗ api/$file missing";
        }
    }
} else {
    $errors[] = "✗ API directory missing";
}

// Check web server
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$success[] = "✓ Web server: $serverSoftware";

// Check if mod_rewrite is available (Apache only)
if (function_exists('apache_get_modules')) {
    if (in_array('mod_rewrite', apache_get_modules())) {
        $success[] = "✓ Apache mod_rewrite enabled";
    } else {
        $warnings[] = "⚠ Apache mod_rewrite not detected (may not be required)";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Check - Voice Tabulation System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        .title-font {
            font-family: 'Playfair Display', serif;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen py-12 px-4">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-amber-500 to-amber-600 p-8 text-white">
                <h1 class="title-font text-4xl font-bold mb-2">Installation Check</h1>
                <p class="text-amber-100">Voice Tabulation System - Setup Verification</p>
            </div>

            <!-- Results -->
            <div class="p-8">
                <?php if (empty($errors)): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-6 mb-6">
                    <div class="flex items-center">
                        <div class="text-green-500 text-3xl mr-4">✓</div>
                        <div>
                            <h3 class="text-green-800 font-bold text-xl mb-1">Installation Successful!</h3>
                            <p class="text-green-700">Your system is properly configured and ready to use.</p>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-6 mb-6">
                    <div class="flex items-center">
                        <div class="text-red-500 text-3xl mr-4">✗</div>
                        <div>
                            <h3 class="text-red-800 font-bold text-xl mb-1">Installation Issues Found</h3>
                            <p class="text-red-700">Please fix the errors below before using the system.</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Errors -->
                <?php if (!empty($errors)): ?>
                <div class="mb-6">
                    <h3 class="text-lg font-bold text-red-800 mb-3 flex items-center">
                        <span class="text-2xl mr-2">⚠️</span> Errors (<?= count($errors) ?>)
                    </h3>
                    <div class="bg-red-50 rounded-lg p-4">
                        <ul class="space-y-2">
                            <?php foreach ($errors as $error): ?>
                            <li class="text-red-700 flex items-start">
                                <span class="mr-2">•</span>
                                <span><?= htmlspecialchars($error) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Warnings -->
                <?php if (!empty($warnings)): ?>
                <div class="mb-6">
                    <h3 class="text-lg font-bold text-amber-800 mb-3 flex items-center">
                        <span class="text-2xl mr-2">⚠️</span> Warnings (<?= count($warnings) ?>)
                    </h3>
                    <div class="bg-amber-50 rounded-lg p-4">
                        <ul class="space-y-2">
                            <?php foreach ($warnings as $warning): ?>
                            <li class="text-amber-700 flex items-start">
                                <span class="mr-2">•</span>
                                <span><?= htmlspecialchars($warning) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Success Items -->
                <?php if (!empty($success)): ?>
                <div class="mb-6">
                    <h3 class="text-lg font-bold text-green-800 mb-3 flex items-center">
                        <span class="text-2xl mr-2">✓</span> Passed Checks (<?= count($success) ?>)
                    </h3>
                    <div class="bg-green-50 rounded-lg p-4">
                        <ul class="space-y-2">
                            <?php foreach ($success as $item): ?>
                            <li class="text-green-700 flex items-start">
                                <span class="mr-2">•</span>
                                <span><?= htmlspecialchars($item) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Next Steps -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-6 mt-6">
                    <h3 class="text-blue-800 font-bold text-lg mb-3">Next Steps</h3>
                    <?php if (empty($errors)): ?>
                    <ol class="list-decimal list-inside text-blue-700 space-y-2">
                        <li>Delete this file (install_check.php) for security</li>
                        <li>Access the system at: <a href="login.php" class="underline font-semibold">login.php</a></li>
                        <li>Login with default credentials:
                            <ul class="ml-6 mt-2 space-y-1">
                                <li><strong>Judge:</strong> judge1 / judge123</li>
                                <li><strong>Admin:</strong> admin / judge123</li>
                            </ul>
                        </li>
                        <li><strong>Important:</strong> Change default passwords immediately!</li>
                        <li>Add contestants via SQL or admin interface</li>
                        <li>Activate the first round from admin panel</li>
                    </ol>
                    <?php else: ?>
                    <ol class="list-decimal list-inside text-blue-700 space-y-2">
                        <li>Fix all errors listed above</li>
                        <li>Run database.sql if tables are missing</li>
                        <li>Check config.php database credentials</li>
                        <li>Verify file permissions</li>
                        <li>Refresh this page to re-check</li>
                    </ol>
                    <?php endif; ?>
                </div>

                <!-- Actions -->
                <div class="mt-8 flex gap-4">
                    <button onclick="location.reload()" class="px-6 py-3 bg-amber-600 text-white rounded-lg font-semibold hover:bg-amber-700 transition-colors">
                        Recheck Installation
                    </button>
                    <?php if (empty($errors)): ?>
                    <a href="login.php" class="px-6 py-3 bg-green-600 text-white rounded-lg font-semibold hover:bg-green-700 transition-colors inline-block">
                        Go to Login Page
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Footer -->
            <div class="bg-gray-50 px-8 py-4 border-t">
                <p class="text-gray-600 text-sm">
                    <strong>Security Note:</strong> Please delete this file (install_check.php) after successful installation.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
