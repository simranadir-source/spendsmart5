<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

if ($_POST) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Basic validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        try {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Check if email already exists
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check_stmt->execute([$email]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = "Email already exists!";
            } else {
                // Insert new user into MySQL
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_password]);
                
                if ($stmt->rowCount() > 0) {
                    $mysql_id = $pdo->lastInsertId();
                    $_SESSION['user_id'] = $mysql_id;
                    $_SESSION['user_name'] = $name;
                    
                    // SYNC TO MONGODB - FIXED FIELD NAMES
                    $mongoData = [
                        'mysql_id' => (int)$mysql_id,
                        'name' => $name,
                        'email' => $email,
                        'password' => $hashed_password, // Changed from 'password_hash'
                        'created_at' => date('Y-m-d H:i:s'),
                        'synced_to_mongo' => true
                    ];
                    syncToMongoDB('users', $mongoData);
                    
                    // Redirect to index.php immediately
                    header('Location: index.php');
                    exit;
                } else {
                    $error = "Failed to create account. Please try again.";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - SpendSmart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --secondary-purple: #a855f7;
            --accent-purple: #7c3aed;
            --deep-purple: #6d28d9;
            --light-purple: #c4b5fd;
            --dark-bg: #0f0f23;
            --darker-bg: #0a0a1a;
            --card-bg: #1a1a2e;
            --card-hover: #252547;
            --white: #ffffff;
            --light-text: #e2e8f0;
            --text-primary: #ffffff;
            --text-secondary: #f1f5f9;
            --gradient: linear-gradient(135deg, var(--primary-purple) 0%, var(--accent-purple) 100%);
            --gradient-hover: linear-gradient(135deg, var(--secondary-purple) 0%, var(--deep-purple) 100%);
            --glow: 0 0 20px rgba(139, 92, 246, 0.5);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--dark-bg);
            color: var(--text-primary);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            padding: 2rem 1rem;
            width: 100%;
            max-width: 500px;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            overflow: hidden;
            position: relative;
            backdrop-filter: blur(10px);
        }

        .card:hover {
            transform: translateY(-10px) scale(1.01);
            border-color: var(--primary-purple);
            box-shadow: var(--glow), 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--gradient);
            animation: gradientShift 3s ease infinite;
        }

        .card-body {
            padding: 3rem 2.5rem;
        }

        .logo-container {
            text-align: center;
            margin-bottom: 1.5rem;
            animation: logoFloat 4s ease-in-out infinite;
        }

        .logo {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            transition: all 0.4s ease;
        }

        .logo:hover {
            transform: rotate(10deg) scale(1.1);
            filter: drop-shadow(0 0 15px rgba(139, 92, 246, 0.6));
        }

        .logo img {
            max-width: 100%;
            height: auto;
            filter: brightness(0) saturate(100%) invert(24%) sepia(97%) saturate(2135%) hue-rotate(250deg) brightness(93%) contrast(93%);
        }

        h2 {
            color: var(--text-primary);
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
            animation: textGlow 2s ease-in-out infinite alternate;
        }

        .form-group {
            position: relative;
            margin-bottom: 1.8rem;
            animation: slideUp 0.6s ease-out forwards;
            opacity: 0;
        }

        .form-group:nth-child(1) { animation-delay: 0.2s; }
        .form-group:nth-child(2) { animation-delay: 0.4s; }
        .form-group:nth-child(3) { animation-delay: 0.6s; }

        .form-group i:not(.password-toggle i) {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-purple);
            z-index: 5;
            transition: all 0.3s ease;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 12px;
            color: var(--text-primary);
            padding: 0.85rem 1rem 0.85rem 50px;
            transition: all 0.4s ease;
            font-size: 1rem;
            height: auto;
            width: 100%;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--primary-purple);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.3);
            color: var(--text-primary);
            transform: translateY(-2px);
        }

        .form-control:focus + i:not(.password-toggle i) {
            color: var(--secondary-purple);
            transform: translateY(-50%) scale(1.2);
        }

        .btn-primary {
            background: var(--gradient);
            border: none;
            border-radius: 12px;
            font-weight: 600;
            padding: 1rem;
            font-size: 1.1rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.4);
        }

        .btn-primary:hover {
            background: var(--gradient-hover);
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 25px rgba(139, 92, 246, 0.6);
        }

        .btn-primary:active {
            transform: translateY(0) scale(0.98);
        }

        .btn-primary::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }

        .btn-primary:hover::after {
            left: 100%;
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.2rem;
            animation: shake 0.5s ease-in-out;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border-left: 4px solid #ef4444;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #86efac;
            border-left: 4px solid #22c55e;
        }

        a {
            color: var(--primary-purple);
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        a:hover {
            color: var(--secondary-purple);
            text-shadow: 0 0 10px rgba(168, 85, 247, 0.5);
        }

        .floating-shapes {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -1;
            overflow: hidden;
        }

        .shape {
            position: absolute;
            border-radius: 50%;
            background: var(--gradient);
            opacity: 0.1;
            animation: float 15s infinite linear;
        }

        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .shape:nth-child(3) {
            width: 60px;
            height: 60px;
            top: 40%;
            left: 85%;
            animation-delay: -10s;
        }

        .shape:nth-child(4) {
            width: 100px;
            height: 100px;
            top: 20%;
            left: 75%;
            animation-delay: -7s;
        }

        .shape:nth-child(5) {
            width: 70px;
            height: 70px;
            top: 65%;
            left: 15%;
            animation-delay: -12s;
        }

        /* FIXED PASSWORD TOGGLE STYLING */
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: var(--light-purple);
            cursor: pointer;
            z-index: 10;
            transition: all 0.3s ease;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: var(--primary-purple);
            transform: translateY(-50%) scale(1.2);
        }

        .password-toggle i {
            font-size: 1rem;
        }

        /* Adjust password input padding to accommodate the eye icon */
        .password-input {
            padding-right: 45px !important;
        }

        .brand-text {
            background: var(--gradient);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
        }

        /* Animations */
        @keyframes float {
            0% {
                transform: translateY(0) rotate(0deg) scale(1);
            }
            33% {
                transform: translateY(-30px) rotate(120deg) scale(1.1);
            }
            66% {
                transform: translateY(20px) rotate(240deg) scale(0.9);
            }
            100% {
                transform: translateY(0) rotate(360deg) scale(1);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(139, 92, 246, 0.4);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(139, 92, 246, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(139, 92, 246, 0);
            }
        }

        @keyframes gradientShift {
            0% {
                background: var(--gradient);
            }
            50% {
                background: linear-gradient(135deg, var(--secondary-purple) 0%, var(--deep-purple) 100%);
            }
            100% {
                background: var(--gradient);
            }
        }

        @keyframes logoFloat {
            0% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-10px);
            }
            100% {
                transform: translateY(0);
            }
        }

        @keyframes textGlow {
            from {
                text-shadow: 0 0 5px rgba(139, 92, 246, 0.5);
            }
            to {
                text-shadow: 0 0 15px rgba(139, 92, 246, 0.8), 0 0 20px rgba(139, 92, 246, 0.6);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes shake {
            0%, 100% {
                transform: translateX(0);
            }
            10%, 30%, 50%, 70%, 90% {
                transform: translateX(-5px);
            }
            20%, 40%, 60%, 80% {
                transform: translateX(5px);
            }
        }

        .fade-in {
            animation: fadeIn 1s ease-out;
        }

        .slide-in-left {
            animation: slideInLeft 0.8s ease-out;
        }

        @media (max-width: 768px) {
            .card-body {
                padding: 2.5rem 1.5rem;
            }
            
            .container {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="container">
        <div class="card fade-in">
            <div class="card-body">
                <div class="logo-container">
                    <div class="logo">
                        <img src="spendsmart_logo_2-removebg-preview.png" alt="SpendSmart Logo" width="70" height="70"> 
                    </div>
                </div>
                
                <h2 class="slide-in-left">
                    Join <span class="brand-text">SpendSmart</span>
                </h2>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger fade-in"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success fade-in"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST" id="signupForm">
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" name="name" placeholder="Full Name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" class="form-control" name="email" placeholder="Email Address" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control password-input" id="password" name="password" placeholder="Password" required>
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 btn-lg" id="submitBtn">Create Account</button>
                </form>
                
                <div class="text-center mt-4">
                    <p class="text-light">Already have an account? <a href="login.php" class="fw-bold">Login here</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password visibility toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Form submission loading state
        document.getElementById('signupForm').addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
            submitBtn.disabled = true;
        });

        // Add focus effects to form inputs
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (this.value === '') {
                    this.parentElement.classList.remove('focused');
                }
            });
        });

        // Add typing animation to placeholders
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control');
            
            inputs.forEach(input => {
                const placeholder = input.getAttribute('placeholder');
                input.setAttribute('placeholder', '');
                
                let i = 0;
                const typeWriter = () => {
                    if (i < placeholder.length) {
                        input.setAttribute('placeholder', placeholder.substring(0, i+1));
                        i++;
                        setTimeout(typeWriter, 50);
                    }
                };
                
                // Start typing animation when element comes into view
                setTimeout(typeWriter, 600 + (Array.from(inputs).indexOf(input) * 200));
            });
        });
    </script>
</body>
</html>