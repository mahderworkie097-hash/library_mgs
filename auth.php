<?php
include 'config.php';


$page_title = "eLibrary - Login / Signup";
$error = '';
$success = '';

// Get user info for header (if logged in)
$user_name = "Guest";
$user_role = "guest";
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT name, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($user_data = $result->fetch_assoc()) {
        $user_name = $user_data['name'];
        $user_role = $user_data['role'];
    }
    $stmt->close();
    
    // Redirect if already logged in
    header('Location: ' . ($_SESSION['user_role'] === 'admin' ? 'admin-dashboard.php' : 'user-dashboard.php'));
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($action === 'login') {
        // LOGIN
        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                
                header('Location: ' . ($user['role'] === 'admin' ? 'admin-dashboard.php' : 'user-dashboard.php'));
                exit;
            } else {
                $error = "Wrong password. Please try again.";
            }
        } else {
            $error = "No account found with this email.";
        }
        $stmt->close();
        
    } elseif ($action === 'register') {
        // REGISTER
        $name = trim($_POST['name'] ?? '');
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Simple validation
        if (empty($name) || empty($email) || empty($password)) {
            $error = "Please fill in all fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            // Check if email exists
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            
            if ($check_stmt->get_result()->num_rows > 0) {
                $error = "Email already registered. Please login.";
            } else {
                // Create user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'member')");
                $stmt->bind_param("sss", $name, $email, $hashed_password);
                
                if ($stmt->execute()) {
                    $user_id = $stmt->insert_id;
                    
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_role'] = 'member';
                    
                    $success = "Account created successfully! Redirecting...";
                    
                    // Redirect after 2 seconds
                    header("refresh:2;url=user-dashboard.php");
                } else {
                    $error = "Registration failed. Please try again.";
                }
                $stmt->close();
            }
            $check_stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        /* Header Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        
        .site-header {
            background: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }
        
        .logo-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #1e40af;
        }
        
        .logo-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .brand-text h1 {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .brand-text p {
            font-size: 0.85rem;
            color: #64748b;
        }
        
        .nav-menu {
            display: flex;
            gap: 24px;
            align-items: center;
        }
        
        .nav-link {
            color: #475569;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            background: #f1f5f9;
            color: #1e40af;
        }
        
        .nav-link.active {
            background: #eff6ff;
            color: #1e40af;
            font-weight: 600;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }
        
        .user-role {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: capitalize;
        }
        
        /* Auth Page Styles */
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .auth-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
            overflow: hidden;
            margin: 40px auto;
        }
        
        .auth-tabs {
            display: flex;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .auth-tab {
            flex: 1;
            padding: 16px;
            background: none;
            border: none;
            font-size: 16px;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .auth-tab.active {
            color: #4f46e5;
            border-bottom: 3px solid #4f46e5;
            margin-bottom: -2px;
        }
        
        .auth-content {
            padding: 32px;
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 24px;
        }
        
        .auth-logo {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            color: white;
        }
        
        .auth-header h2 {
            color: #1e293b;
            margin-bottom: 8px;
            font-size: 24px;
        }
        
        .auth-header p {
            color: #64748b;
            font-size: 14px;
        }
        
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .error {
            background: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #ef4444;
        }
        
        .success {
            background: #d1fae5;
            color: #059669;
            border-left: 4px solid #10b981;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #475569;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .password-wrapper {
            position: relative;
        }
        
        .password-wrapper input {
            padding-right: 40px;
        }
        
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px;
        }
        
        .auth-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .auth-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
        }
        
        .auth-btn:active {
            transform: translateY(0);
        }
        
        .divider {
            text-align: center;
            margin: 24px 0;
            position: relative;
            color: #94a3b8;
            font-size: 14px;
        }
        
        .divider::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 45%;
            height: 1px;
            background: #e2e8f0;
        }
        
        .divider::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            width: 45%;
            height: 1px;
            background: #e2e8f0;
        }
        
        .switch-text {
            text-align: center;
            margin-top: 24px;
            color: #64748b;
            font-size: 14px;
        }
        
        .switch-link {
            color: #4f46e5;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
        }
        
        .switch-link:hover {
            text-decoration: underline;
        }
        
        /* Loading spinner */
        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .loading .spinner {
            display: inline-block;
        }
        
        .loading .btn-text {
            display: none;
        }
        
        /* Footer */
        .site-footer {
            background: #1e293b;
            color: #cbd5e1;
            padding: 40px 20px;
            margin-top: 60px;
        }
        
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }
        
        .footer-section h3 {
            color: white;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: #cbd5e1;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        .copyright {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #334155;
            color: #94a3b8;
            font-size: 0.9rem;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .header-container {
                padding: 0 16px;
                height: 60px;
            }
            
            .brand-text h1 {
                font-size: 1.2rem;
            }
            
            .brand-text p {
                display: none;
            }
            
            .nav-menu {
                gap: 12px;
            }
            
            .nav-link {
                padding: 6px 8px;
                font-size: 0.9rem;
            }
            
            .user-info {
                display: none;
            }
            
            .auth-container {
                margin: 20px 16px;
                border-radius: 12px;
            }
            
            .auth-content {
                padding: 24px;
            }
        }
        
        @media (max-width: 480px) {
            .auth-container {
                border-radius: 12px;
            }
            
            .auth-content {
                padding: 20px;
            }
            
            .auth-tab {
                padding: 12px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body style="background-image: url(./img/logo.jpg);">
    <!-- Header -->
    <header class="site-header">
        <div class="header-container">
            <a href="index.php" class="logo-brand">
                <div class="logo-icon">
                    <img style="width:45px" src="./img/library.png" alt="">
                </div>
                <div class="brand-text">
                    <h1>eLibrary</h1>
                    
                </div>
            </a>
            
            <nav class="nav-menu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="catalog.php" class="nav-link">Books</a>
                <a href="about.php" class="nav-link">About</a>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo $_SESSION['user_role'] === 'admin' ? 'admin-dashboard.php' : 'user-dashboard.php'; ?>" 
                       class="nav-link active">Dashboard</a>
                <?php else: ?>
                    <a href="auth.php" class="nav-link active">Login</a>
                <?php endif; ?>
            </nav>
            
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                </div>
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                    <span class="user-role"><?php echo $user_role; ?></span>
                </div>
            </div>
        </div>
    </header>

    <!-- Auth Container -->
    <div class="auth-container">
        <!-- Tabs -->
        <div class="auth-tabs">
            <button class="auth-tab active" onclick="showTab('login')" id="login-tab">Login</button>
            <button class="auth-tab" onclick="showTab('register')" id="register-tab">Sign Up</button>
        </div>
        
        <!-- Login Form -->
        <div class="auth-content" id="login-content">
            <div class="auth-header">
                <div class="auth-logo">
                     <img style="width:45px" src="./img/library.png" alt="">
                </div>
                <h2>Welcome Back</h2>
                <p>Sign in to your eLibrary account</p>
            </div>
            
            <?php if ($error && (!isset($_POST['action']) || $_POST['action'] === 'login')): ?>
                <div class="message error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" onsubmit="return validateLogin()">
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <label for="login-email">Email Address</label>
                    <input type="email" id="login-email" name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                           placeholder="your@email.com" required>
                </div>
                
                <div class="form-group">
                    <label for="login-password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="login-password" name="password" 
                               placeholder="Enter your password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('login-password')">
                            👁️
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="auth-btn" id="login-btn">
                    <span class="btn-text">Sign In</span>
                    <span class="spinner"></span>
                </button>
            </form>
            
            <div class="switch-text">
                Don't have an account? 
                <a href="#" class="switch-link" onclick="showTab('register'); return false;">Sign up here</a>
            </div>
        </div>
        
        <!-- Register Form -->
        <div class="auth-content" id="register-content" style="display: none;">
            <div class="auth-header">
                <div class="auth-logo">
                     <img style="width:45px" src="./img/library.png" alt="">
                </div>
                <h2>Join eLibrary</h2>
                <p>Create your free account</p>
            </div>
            
            <?php if ($success): ?>
                <div class="message success">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php elseif ($error && isset($_POST['action']) && $_POST['action'] === 'register'): ?>
                <div class="message error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" onsubmit="return validateRegister()">
                <input type="hidden" name="action" value="register">
                
                <div class="form-group">
                    <label for="register-name">Full Name</label>
                    <input type="text" id="register-name" name="name" 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                           placeholder="Your name" required>
                </div>
                
                <div class="form-group">
                    <label for="register-email">Email Address</label>
                    <input type="email" id="register-email" name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                           placeholder="your@email.com" required>
                </div>
                
                <div class="form-group">
                    <label for="register-password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="register-password" name="password" 
                               placeholder="At least 6 characters" required 
                               oninput="checkPassword()">
                        <button type="button" class="toggle-password" onclick="togglePassword('register-password')">
                            👁️
                        </button>
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                        Password strength: <span id="password-strength">None</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm-password">Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="confirm-password" name="confirm_password" 
                               placeholder="Re-enter your password" required 
                               oninput="checkPasswordMatch()">
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm-password')">
                            👁️
                        </button>
                    </div>
                    <div style="font-size: 12px; margin-top: 4px;">
                        <span id="password-match"></span>
                    </div>
                </div>
                
                <button type="submit" class="auth-btn" id="register-btn">
                    <span class="btn-text">Create Account</span>
                    <span class="spinner"></span>
                </button>
            </form>
            
            <div class="switch-text">
                Already have an account? 
                <a href="#" class="switch-link" onclick="showTab('login'); return false;">Login here</a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>About eLibrary</h3>
                <p>A modern digital library system providing access to thousands of books, journals, and resources.</p>
            </div>
            
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="catalog.php">Book Catalog</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contact Info</h3>
                <ul class="footer-links">
                    <li>Email: support@elibrary.com</li>
                    <li>Phone: (123) 456-7890</li>
                    <li>Address: 123 Library St, Book City</li>
                </ul>
            </div>
        </div>
        
        <div class="copyright">
            &copy; <?php echo date('Y'); ?> eLibrary System. All rights reserved.
        </div>
    </footer>

    <script>
        // Tab switching
        function showTab(tabName) {
            const loginTab = document.getElementById('login-tab');
            const registerTab = document.getElementById('register-tab');
            const loginContent = document.getElementById('login-content');
            const registerContent = document.getElementById('register-content');
            
            if (tabName === 'login') {
                loginTab.classList.add('active');
                registerTab.classList.remove('active');
                loginContent.style.display = 'block';
                registerContent.style.display = 'none';
            } else {
                registerTab.classList.add('active');
                loginTab.classList.remove('active');
                loginContent.style.display = 'none';
                registerContent.style.display = 'block';
            }
        }
        
        // Show register tab if there was a register error
        <?php if (!empty($error) && isset($_POST['action']) && $_POST['action'] === 'register'): ?>
        showTab('register');
        <?php endif; ?>
        
        // Password visibility toggle
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            field.type = field.type === 'password' ? 'text' : 'password';
        }
        
        // Password strength checker
        function checkPassword() {
            const password = document.getElementById('register-password').value;
            const strengthText = document.getElementById('password-strength');
            
            if (!password) {
                strengthText.textContent = 'None';
                strengthText.style.color = '#64748b';
                return;
            }
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            const levels = ['None', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
            const colors = ['#64748b', '#ef4444', '#f59e0b', '#3b82f6', '#10b981', '#059669'];
            
            strengthText.textContent = levels[strength];
            strengthText.style.color = colors[strength];
        }
        
        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('register-password').value;
            const confirm = document.getElementById('confirm-password').value;
            const matchText = document.getElementById('password-match');
            
            if (!confirm) {
                matchText.textContent = '';
                return;
            }
            
            if (password === confirm) {
                matchText.textContent = '✓ Passwords match';
                matchText.style.color = '#10b981';
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.style.color = '#ef4444';
            }
        }
        
        // Form validation
        function validateLogin() {
            const email = document.getElementById('login-email').value;
            const password = document.getElementById('login-password').value;
            const btn = document.getElementById('login-btn');
            
            if (!email || !password) {
                alert('Please fill in all fields');
                return false;
            }
            
            if (!isValidEmail(email)) {
                alert('Please enter a valid email address');
                return false;
            }
            
            // Show loading
            btn.classList.add('loading');
            return true;
        }
        
        function validateRegister() {
            const name = document.getElementById('register-name').value;
            const email = document.getElementById('register-email').value;
            const password = document.getElementById('register-password').value;
            const confirm = document.getElementById('confirm-password').value;
            const btn = document.getElementById('register-btn');
            
            if (!name || !email || !password || !confirm) {
                alert('Please fill in all fields');
                return false;
            }
            
            if (!isValidEmail(email)) {
                alert('Please enter a valid email address');
                return false;
            }
            
            if (password.length < 6) {
                alert('Password must be at least 6 characters');
                return false;
            }
            
            if (password !== confirm) {
                alert('Passwords do not match');
                return false;
            }
            
            // Show loading
            btn.classList.add('loading');
            return true;
        }
        
        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        // Enter key to submit form
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const activeForm = document.querySelector('.auth-content:not([style*="display: none"]) form');
                if (activeForm) {
                    activeForm.requestSubmit();
                }
            }
        });
        
        // Auto-focus on first field when tab changes
        document.getElementById('login-tab').addEventListener('click', function() {
            setTimeout(() => document.getElementById('login-email').focus(), 50);
        });
        
        document.getElementById('register-tab').addEventListener('click', function() {
            setTimeout(() => document.getElementById('register-name').focus(), 50);
        });
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-check password if there's already a value
            const password = document.getElementById('register-password')?.value;
            if (password) {
                checkPassword();
            }
            
            // Check password match
            const confirm = document.getElementById('confirm-password')?.value;
            if (confirm) {
                checkPasswordMatch();
            }
        });
    </script>
</body>
</html>