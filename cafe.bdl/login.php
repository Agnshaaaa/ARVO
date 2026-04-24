<?php
require_once 'config.php';

// Jika sudah login, redirect ke index
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi!";
    } else {
        $conn = getConnection();
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                
                // Login successful - no need to log activity for now
                
                header('Location: index.php');
                exit();
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }
        
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Kasir | Cafe POS System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary-dark: #1A0F0A;
            --primary-main: #3D1F0F;
            --primary-light: #6B4226;
            --gold-dark: #A67C52;
            --gold-main: #D4AF37;
            --gold-light: #F1C27D;
            --gold-lighter: #F9E79F;
            --neutral-dark: #0D0D0D;
            --neutral-main: #2C2C2C;
            --neutral-light: #5A5A5A;
            --neutral-lighter: #F8F8F8;
            --neutral-white: #FFFFFF;
            --success: #1B5E20;
            --error: #B71C1C;
            --warning: #E65100;
            --gradient-gold: linear-gradient(135deg, var(--gold-main) 0%, var(--gold-light) 50%, var(--gold-lighter) 100%);
            --gradient-primary: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-main) 50%, var(--primary-light) 100%);
            --gradient-background: linear-gradient(135deg, #FEFCF9 0%, #F0EDE7 50%, #E8DCC0 100%);
            --shadow-sm: 0 2px 16px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 6px 32px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 12px 48px rgba(0, 0, 0, 0.14);
            --shadow-xl: 0 20px 80px rgba(0, 0, 0, 0.18);
            --shadow-gold: 0 0 40px rgba(212, 175, 55, 0.4);
            --radius-sm: 16px;
            --radius-md: 24px;
            --radius-lg: 32px;
            --radius-xl: 48px;
            --radius-full: 9999px;
        }
        
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--gradient-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
            color: var(--neutral-dark);
            line-height: 1.7;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 10% 20%, rgba(212, 175, 55, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(161, 136, 104, 0.15) 0%, transparent 40%),
                linear-gradient(45deg, rgba(255, 255, 255, 0.05) 0%, transparent 100%);
            pointer-events: none;
        }
        
        .login-container {
            width: 100%;
            max-width: 440px;
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.8s ease-out;
        }
        
        .login-card {
            background: var(--gradient-background);
            border-radius: var(--radius-xl);
            padding: 60px 50px;
            box-shadow: var(--shadow-xl);
            border: 2px solid rgba(212, 175, 55, 0.15);
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 8px;
            height: 100%;
            background: var(--gradient-gold);
            border-radius: var(--radius-xl) 0 0 var(--radius-xl);
        }
        
        .login-card::after {
            content: '';
            position: absolute;
            top: 30px;
            right: 30px;
            width: 120px;
            height: 120px;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 50px;
            position: relative;
            z-index: 1;
        }
        
        .login-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .login-logo-icon {
            width: 70px;
            height: 70px;
            background: var(--gradient-gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: var(--primary-dark);
            box-shadow: var(--shadow-gold);
            position: relative;
            animation: pulse 2s infinite;
        }
        
        .login-logo-icon::before {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 50%;
            background: var(--gradient-gold);
            opacity: 0.3;
            z-index: -1;
        }
        
        .login-title {
            font-size: 36px;
            font-weight: 900;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 1px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            font-family: 'Montserrat', sans-serif;
        }
        
        .login-subtitle {
            color: var(--primary-main);
            font-size: 16px;
            font-weight: 500;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-top: 10px;
            opacity: 0.9;
            font-family: 'Montserrat', sans-serif;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 28px;
            position: relative;
            z-index: 1;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: 0.3px;
        }
        
        .form-label i {
            color: var(--gold-main);
            font-size: 18px;
            width: 24px;
            text-align: center;
        }
        
        .form-control {
            padding: 20px 24px;
            border: 2px solid rgba(212, 175, 55, 0.25);
            border-radius: var(--radius-lg);
            font-size: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: rgba(255, 255, 255, 0.95);
            color: var(--neutral-dark);
            font-family: 'Poppins', sans-serif;
            box-shadow: var(--shadow-sm);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--gold-main);
            box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.15), var(--shadow-md);
            transform: translateY(-2px);
        }
        
        .form-control::placeholder {
            color: var(--neutral-light);
            opacity: 0.7;
        }
        
        .btn-login {
            background: var(--gradient-gold);
            color: var(--primary-dark);
            padding: 22px;
            border: none;
            border-radius: var(--radius-lg);
            font-size: 17px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-top: 15px;
            box-shadow: var(--shadow-md);
            letter-spacing: 0.5px;
            text-transform: uppercase;
            position: relative;
            overflow: hidden;
            border: 2px solid transparent;
        }
        
        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-login:hover::before {
            left: 100%;
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .btn-login:active {
            transform: translateY(-1px);
        }
        
        .btn-login i {
            font-size: 20px;
        }
        
        .alert {
            padding: 22px 25px;
            border-radius: var(--radius-lg);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 18px;
            background: linear-gradient(135deg, rgba(183, 28, 28, 0.1), rgba(229, 57, 53, 0.1));
            color: var(--error);
            border-left: 6px solid var(--error);
            box-shadow: var(--shadow-md);
            backdrop-filter: blur(10px);
            animation: slideInRight 0.4s ease-out;
        }
        
        .alert i {
            font-size: 24px;
        }
        
        .demo-info {
            background: rgba(212, 175, 55, 0.1);
            border-radius: var(--radius-lg);
            padding: 25px;
            margin-top: 35px;
            font-size: 14px;
            text-align: center;
            border: 1px solid rgba(212, 175, 55, 0.2);
            backdrop-filter: blur(10px);
        }
        
        .demo-info strong {
            color: var(--primary-main);
            font-weight: 700;
            display: block;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .demo-info span {
            color: var(--neutral-light);
            display: inline-block;
            margin: 5px 0;
        }
        
        .login-footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid rgba(212, 175, 55, 0.2);
            color: var(--neutral-light);
            font-size: 14px;
            position: relative;
            z-index: 1;
        }
        
        .version-badge {
            display: inline-block;
            background: var(--gradient-gold);
            color: var(--primary-dark);
            padding: 6px 15px;
            border-radius: var(--radius-full);
            font-size: 12px;
            font-weight: 700;
            margin-left: 10px;
            box-shadow: var(--shadow-sm);
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(212, 175, 55, 0.5);
            }
            70% {
                box-shadow: 0 0 0 20px rgba(212, 175, 55, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(212, 175, 55, 0);
            }
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
        }
        
        /* Floating elements */
        .floating-element {
            position: absolute;
            z-index: 0;
            opacity: 0.1;
        }
        
        .floating-element.coffee {
            top: 10%;
            left: 10%;
            font-size: 60px;
            color: var(--gold-main);
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-element.cookie {
            bottom: 15%;
            right: 10%;
            font-size: 50px;
            color: var(--gold-light);
            animation: float 7s ease-in-out infinite 1s;
        }
        
        .floating-element.cup {
            top: 20%;
            right: 15%;
            font-size: 45px;
            color: var(--gold-lighter);
            animation: float 8s ease-in-out infinite 0.5s;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .login-card {
                padding: 40px 30px;
            }
            
            .login-logo-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }
            
            .login-title {
                font-size: 30px;
            }
            
            .form-control {
                padding: 18px 20px;
            }
            
            .btn-login {
                padding: 20px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .login-card {
                padding: 35px 25px;
                border-radius: var(--radius-lg);
            }
            
            .login-logo {
                gap: 15px;
                margin-bottom: 25px;
            }
            
            .login-logo-icon {
                width: 55px;
                height: 55px;
                font-size: 25px;
            }
            
            .login-title {
                font-size: 26px;
            }
            
            .login-subtitle {
                font-size: 14px;
                letter-spacing: 2px;
            }
            
            .form-control {
                padding: 16px 18px;
            }
            
            .btn-login {
                padding: 18px;
                font-size: 16px;
            }
            
            .floating-element {
                display: none;
            }
        }
        
        /* Loading state */
        .btn-login.loading {
            position: relative;
            color: transparent;
        }
        
        .btn-login.loading::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            border: 3px solid var(--primary-dark);
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body>
    <!-- Floating decorative elements -->
    <div class="floating-element coffee">
        <i class="fas fa-coffee"></i>
    </div>
    <div class="floating-element cookie">
        <i class="fas fa-cookie-bite"></i>
    </div>
    <div class="floating-element cup">
        <i class="fas fa-mug-hot"></i>
    </div>
    
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <div class="login-logo-icon">
                        <i class="fas fa-cash-register"></i>
                    </div>
                    <div>
                        <div class="login-title">CafePOS</div>
                    </div>
                </div>
                <p style="color: var(--neutral-light); font-size: 16px; max-width: 320px; margin: 0 auto;">                </p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form" id="loginForm">
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user-circle"></i> Username Kasir
                    </label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-control" 
                           required 
                           placeholder="masukkan username kasir"
                           autofocus
                           autocomplete="username">
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-key"></i> Password
                    </label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           required 
                           placeholder="masukkan password"
                           autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn-login" id="loginButton">
                    <i class="fas fa-sign-in-alt"></i> Login ke Dashboard
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Add loading state to login button
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const button = document.getElementById('loginButton');
            const originalHTML = button.innerHTML;
            
            // Show loading state
            button.classList.add('loading');
            button.disabled = true;
            button.innerHTML = '';
            
            // Revert after 5 seconds (in case of error)
            setTimeout(() => {
                button.classList.remove('loading');
                button.disabled = false;
                button.innerHTML = originalHTML;
            }, 5000);
        });
        
        // Add enter key submit
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.target.matches('button')) {
                const form = document.getElementById('loginForm');
                const button = document.getElementById('loginButton');
                
                if (!button.disabled) {
                    form.dispatchEvent(new Event('submit'));
                }
            }
        });
        
        // Auto focus on username field
        window.addEventListener('load', function() {
            document.getElementById('username').focus();
        });
    </script>
</body>
</html>