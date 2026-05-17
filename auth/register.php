<?php
// auth/register.php
session_start();
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email is already registered.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, student_id, department, password) VALUES (?, ?, ?, ?, ?)');
            
            if ($stmt->execute([$full_name, $email, $student_id, $department, $hashed_password])) {
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'Registration failed. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — INES Voice</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="gradient-bg flex items-center justify-center min-h-screen py-10 px-4 relative overflow-hidden">

<!-- Decorative ladder -->
<div class="ladder" style="opacity:0.05; left: 10%; top: 10%; transform: rotate(-15deg);">
    <div class="ladder-rail"></div>
    <div class="ladder-rungs">
        <?php for($i=0; $i<10; $i++): ?>
        <div class="ladder-rung"></div>
        <?php endfor; ?>
    </div>
</div>

<div class="glass-card p-8 sm:p-10 rounded-3xl shadow-2xl w-full max-w-lg border border-white/20 relative z-10">
    <div class="text-center mb-8">
        <a href="../index.php" class="inline-flex items-center gap-3 mb-4">
            <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fa-solid fa-bolt-lightning text-white text-sm"></i>
            </div>
            <span class="font-heading font-bold text-2xl text-slate-900">INES <span style="color:var(--orange)">Voice</span></span>
        </a>
        <h2 class="font-heading font-black text-2xl text-slate-800">Create your account</h2>
        <p class="text-slate-500 text-sm mt-1">Join the official student grievance platform</p>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($success) ?></span>
            <div class="mt-3">
                <a href="login.php" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition-colors inline-block text-sm">Go to Login</a>
            </div>
        </div>
    <?php else: ?>

        <form method="POST" action="register.php" class="space-y-4">
            <div>
                <label class="block text-slate-700 text-xs font-bold mb-2 uppercase tracking-wider" for="full_name">Full Name *</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-user text-slate-400 text-sm"></i>
                    </div>
                    <input class="input-field w-full py-3 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="full_name" type="text" name="full_name" placeholder="John Doe" required>
                </div>
            </div>

            <div>
                <label class="block text-slate-700 text-xs font-bold mb-2 uppercase tracking-wider" for="email">University Email *</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-envelope text-slate-400 text-sm"></i>
                    </div>
                    <input class="input-field w-full py-3 pl-11 pr-4 rounded-2xl text-slate-800 text-sm bg-white" id="email" type="email" name="email" placeholder="you@student.ines.ac.rw" required>
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-700 text-xs font-bold mb-2 uppercase tracking-wider" for="student_id">Student ID</label>
                    <input class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="student_id" type="text" name="student_id" placeholder="STU1234">
                </div>
                <div>
                    <label class="block text-slate-700 text-xs font-bold mb-2 uppercase tracking-wider" for="department">Department</label>
                    <input class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="department" type="text" name="department" placeholder="Computer Science">
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-700 text-xs font-bold mb-2 uppercase tracking-wider" for="password">Password *</label>
                    <input class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="password" type="password" name="password" placeholder="••••••••" required>
                </div>
                <div>
                    <label class="block text-slate-700 text-xs font-bold mb-2 uppercase tracking-wider" for="confirm_password">Confirm *</label>
                    <input class="input-field w-full py-3 px-4 rounded-2xl text-slate-800 text-sm bg-white" id="confirm_password" type="password" name="confirm_password" placeholder="••••••••" required>
                </div>
            </div>

            <div class="pt-2">
                <button class="btn-primary w-full text-white font-bold py-3.5 px-6 rounded-2xl flex justify-center items-center gap-2 text-sm shadow-lg shadow-indigo-200" type="submit">
                    <span>Create Account</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </form>
    <?php endif; ?>
    
    <div class="mt-6 text-center text-sm text-gray-600">
        Already have an account? <a href="login.php" class="text-blue-600 font-bold hover:text-blue-800 transition-colors">Sign in</a>
    </div>
</div>

</body>
</html>
