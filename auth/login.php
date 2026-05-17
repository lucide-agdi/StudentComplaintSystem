<?php
// auth/login.php
session_start();
require_once '../config/db.php';

// Already logged in — redirect by role
if (isset($_SESSION['user_id'])) {
    if (in_array($_SESSION['role'], ['admin', 'moderator'])) {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../student/dashboard.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // Role-based redirect
            if (in_array($user['role'], ['admin', 'moderator'])) {
                header('Location: ../admin/dashboard.php');
            } else {
                header('Location: ../student/dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — INES Voice</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="min-h-screen flex">

<!-- Login Form -->
<div class="w-full flex items-center justify-center p-6 sm:p-10 bg-slate-50">
    <div class="w-full max-w-md">

        <!-- Logo -->
        <div class="flex justify-center mb-8">
            <a href="../index.php" class="flex items-center gap-2">
                <div class="w-9 h-9 bg-indigo-600 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-bolt-lightning text-white"></i>
                </div>
                <span class="font-heading font-bold text-xl text-slate-900">INES Voice</span>
            </a>
        </div>

        <div class="glass-card rounded-3xl shadow-2xl shadow-slate-200 p-8 sm:p-10 border border-slate-100">
            <div class="mb-8">
                <h2 class="font-heading font-bold text-2xl text-slate-900 mb-1">Welcome back</h2>
                <p class="text-slate-500 text-sm">Sign in to your student or admin account</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-sm mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-5">
                <!-- Email -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2" for="email">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-envelope text-slate-400 text-sm"></i>
                        </div>
                        <input
                            class="input-field w-full py-3.5 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white"
                            id="email" type="email" name="email"
                            placeholder="you@student.ines.ac.rw"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            required autofocus>
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-semibold text-slate-700" for="password">Password</label>
                        <a href="#" class="text-xs text-indigo-600 hover:text-indigo-800 font-medium">Forgot password?</a>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-lock text-slate-400 text-sm"></i>
                        </div>
                        <input
                            class="input-field w-full py-3.5 pl-11 pr-12 rounded-2xl text-slate-800 text-sm bg-white"
                            id="password" type="password" name="password"
                            placeholder="••••••••"
                            required>
                        <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                            <i class="fa-solid fa-eye text-sm" id="eye-icon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember me -->
                <div class="flex items-center gap-2">
                    <input id="remember-me" name="remember-me" type="checkbox"
                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                    <label for="remember-me" class="text-sm text-slate-600 cursor-pointer">Keep me signed in</label>
                </div>

                <!-- Submit -->
                <button class="btn-primary w-full text-white font-bold py-3.5 px-6 rounded-2xl flex justify-center items-center gap-2 text-sm shadow-lg" type="submit">
                    <span>Sign In</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-100 text-center">
                <p class="text-sm text-slate-500">
                    New to INES Voice?
                    <a href="register.php" class="text-indigo-600 font-bold hover:text-indigo-800 transition-colors ml-1">Create an account →</a>
                </p>
            </div>
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">
            © 2026 INES Ruhengeri Voice Platform. All rights reserved.
        </p>
    </div>
</div>

<script>
    // Toggle password visibility
    const toggleBtn = document.getElementById('toggle-password');
    const pwdInput  = document.getElementById('password');
    const eyeIcon   = document.getElementById('eye-icon');
    toggleBtn.addEventListener('click', () => {
        const isText = pwdInput.type === 'text';
        pwdInput.type = isText ? 'password' : 'text';
        eyeIcon.className = isText ? 'fa-solid fa-eye text-sm' : 'fa-solid fa-eye-slash text-sm';
    });
</script>
</body>
</html>
