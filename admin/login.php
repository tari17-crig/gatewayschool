<?php

/**
 * Ernest Gateway Education Services - Modern Admin Login Portal
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/models/Auth.php';

$auth = new Auth();

// If already logged in, redirect to dashboard
if ($auth->check()) {
    header("Location: index.php");
    exit();
}

$error = '';
$csrfToken = $auth->getCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!$auth->validateCsrfToken($token)) {
        $error = 'Security validation failed (CSRF). Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($password)) {
            $error = 'Please enter both your username and password.';
        } else {
            if ($auth->login($username, $password)) {
                header("Location: index.php");
                exit();
            } else {
                $error = 'Invalid username or password. Please verify your credentials.';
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
    <title>Admin Login | Ernest Gateway Education Services</title>
    <link rel="icon" type="image/png" href="../assets/images/logo-emblem.png">
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="assets/css/admin.css">
    <style>
        body {
            background-color: #05160b;
            background-image: 
                radial-gradient(circle at 18% 20%, rgba(16, 185, 129, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 82% 80%, rgba(4, 120, 87, 0.24) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(5, 22, 11, 0.9) 0%, #05160b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: var(--font-sans);
            position: relative;
            overflow: hidden;
        }

        /* Ambient floating glow decorative circles */
        .ambient-glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            z-index: 1;
            pointer-events: none;
        }
        .glow-1 {
            width: 320px;
            height: 320px;
            background: rgba(16, 185, 129, 0.14);
            top: 5%;
            left: 10%;
        }
        .glow-2 {
            width: 380px;
            height: 380px;
            background: rgba(5, 150, 105, 0.18);
            bottom: 5%;
            right: 10%;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-radius: var(--radius-xl);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(52, 211, 153, 0.2);
            width: 100%;
            max-width: 450px;
            padding: 42px 38px;
            position: relative;
            z-index: 10;
            animation: cardEntrance 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes cardEntrance {
            from {
                opacity: 0;
                transform: translateY(16px) scale(0.97);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-logo-wrap {
            position: relative;
            display: inline-block;
            margin-bottom: 18px;
        }

        .login-logo {
            width: 82px;
            height: 82px;
            border-radius: var(--radius-lg);
            padding: 6px;
            background: #ffffff;
            border: 2px solid rgba(16, 185, 129, 0.35);
            box-shadow: 0 8px 24px rgba(4, 120, 87, 0.25);
            object-fit: cover;
        }

        .login-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            background-color: var(--primary-tint);
            border: 1px solid rgba(16, 185, 129, 0.25);
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 10px;
        }

        .login-title {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }

        .login-subtitle {
            font-size: 0.9rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .input-group-custom {
            position: relative;
            margin-bottom: 20px;
        }

        .input-icon-lead {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-subtle);
            font-size: 1rem;
            transition: var(--transition);
            pointer-events: none;
        }

        .input-group-custom .form-control {
            padding-left: 44px;
            padding-right: 48px;
            height: 48px;
            font-size: 0.95rem;
        }

        .input-group-custom .form-control:focus + .input-icon-lead {
            color: var(--primary-light);
        }

        .password-toggle-btn {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-subtle);
            cursor: pointer;
            font-size: 1rem;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .password-toggle-btn:hover {
            color: var(--primary);
        }

        .login-btn {
            width: 100%;
            height: 48px;
            font-size: 0.98rem;
            font-weight: 700;
            border-radius: var(--radius-sm);
            margin-top: 10px;
            letter-spacing: 0.2px;
        }

        .login-footer-credentials {
            margin-top: 28px;
            padding: 14px 18px;
            border-radius: var(--radius-md);
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            font-size: 0.82rem;
            color: var(--text-muted);
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .login-footer-credentials i {
            color: var(--primary);
            font-size: 1.1rem;
            margin-top: 2px;
        }

        .login-footer-credentials code {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            padding: 2px 6px;
            border-radius: var(--radius-xs);
            color: var(--primary-dark);
            font-weight: 700;
            font-size: 0.82rem;
        }

        .back-to-website {
            text-align: center;
            margin-top: 20px;
            font-size: 0.86rem;
        }

        .back-to-website a {
            color: var(--text-muted);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
        }

        .back-to-website a:hover {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="ambient-glow glow-1"></div>
    <div class="ambient-glow glow-2"></div>

    <div class="login-card">
        <div class="login-header">
            <div class="login-logo-wrap">
                <img src="../assets/images/LOGOO2.png" alt="Ernest Gateway Education Services" class="login-logo">
            </div>
            <div>
                <span class="login-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                    Admin Portal v2.2
                </span>
            </div>
            <h1 class="login-title">Portal Administration</h1>
            <p class="login-subtitle">Sign in to manage website content and admissions</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" novalidate autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="form-group">
                <label for="username" class="form-label">Username or Email</label>
                <div class="input-group-custom">
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-control" 
                        placeholder="e.g. admin" 
                        required 
                        autofocus
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                    >
                    <i class="fa-solid fa-user input-icon-lead"></i>
                </div>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <label for="password" class="form-label" style="margin-bottom: 0;">Password</label>
                </div>
                <div class="input-group-custom password-wrap">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="••••••••••••" 
                        required
                    >
                    <i class="fa-solid fa-lock input-icon-lead"></i>
                    <button type="button" class="password-toggle-btn" id="togglePasswordBtn" aria-label="Toggle password visibility">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary login-btn">
                <span>Sign In to Dashboard</span>
                <i class="fa-solid fa-arrow-right" style="font-size: 0.9rem;"></i>
            </button>
        </form>

        <div class="login-footer-credentials">
            <i class="fa-solid fa-key"></i>
            <div>
                <strong style="color: var(--text-main); display: block; margin-bottom: 3px;">Default System Access:</strong>
                User: <code>admin</code> &bull; Password: <code>GatewayAdmin2026!</code>
            </div>
        </div>

        <div class="back-to-website">
            <a href="../index.html">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Gateway Public Website</span>
            </a>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
</body>
</html>
