<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle AJAX login request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajax_login'])) {
    $email = $conn->real_escape_string($_POST["email"]);
    $password = $_POST["password"];
    
    $response = ['success' => false, 'message' => 'Login failed! Incorrect email or password.'];

    $sql = "SELECT * FROM users WHERE email = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();

            if (!$row['is_active']) {
                // User exists but blocked
                $response['message'] = 'You are blocked. Please contact support.';
            } elseif (password_verify($password, $row['password_hash'])) {
                // Valid and active
                $_SESSION["user_id"] = $row["user_id"];
                $_SESSION["username"] = $row["username"];
                $_SESSION["user_type"] = $row["user_type"];
                $_SESSION['profile_pic'] = !empty($row['profile_pic']) ? $row['profile_pic'] : 'img/profile.jpeg';
                
                // Set admin-specific session variables if user is admin
                // Set role-specific session variables if user is admin or staff
if ($row["user_type"] === "admin") {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $row["user_id"];
} elseif ($row["user_type"] === "staff") {
    $_SESSION['staff_logged_in'] = true;
    $_SESSION['staff_id'] = $row["user_id"];
}
                
                $response['success'] = true;
                $response['redirect'] = getDashboardUrl($row["user_type"]);
            }
        }
        $stmt->close();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

function getDashboardUrl($user_type) {
    switch($user_type) {
        case "customer": return "user_dashboard.php";
        case "admin": return "admin_dashboard.php";
        case "staff": return "staff_dashboard.php";
        default: return "home.php";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background: url('https://images.pexels.com/photos/376464/pexels-photo-376464.jpeg') center/cover no-repeat fixed;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        header {
            background-color: transparent;
            color: white;
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: absolute;
            width: 100%;
            z-index: 1000;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: 1px;
            color: white;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
        }
        
        .back-to-home {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.3s;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
        }
        
        .back-to-home:hover {
            background-color: rgba(255,255,255,0.2);
        }
        
        .login-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .login-box {
            background-color: rgba(255, 255, 255, 0.92);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 450px;
            padding: 2.5rem;
            margin-top: 4rem;
            animation: fadeInUp 0.5s ease;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header h2 {
            color: #2E4057;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .login-header p {
            color: #666;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2E4057;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #FF8C42;
            box-shadow: 0 0 0 3px rgba(255, 140, 66, 0.2);
        }
        
        .password-container {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
        }
        
        .remember-me input {
            margin-right: 0.5rem;
        }
        
        .forgot-password {
            color: #FF8C42;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
        
        .login-btn {
            width: 100%;
            padding: 1rem;
            background-color: #FF8C42;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .login-btn:hover {
            background-color: #e67e3b;
        }
        
        .login-btn .spinner {
            display: none;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .error-message {
            color: #a94442;
            background-color: #f2dede;
            border: 1px solid #ebccd1;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            display: none;
        }
        
        .divider {
            display: flex;
            align-items: center;
            margin: 1.5rem 0;
            color: #999;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #ddd;
        }
        
        .divider-text {
            padding: 0 1rem;
        }
        
        .social-login {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .social-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #f5f5f5;
            color: #333;
            transition: background-color 0.3s;
        }
        
        .social-btn:hover {
            background-color: #e0e0e0;
        }
        
        .register-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #666;
        }
        
        .register-link a {
            color: #FF8C42;
            text-decoration: none;
            font-weight: 500;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        footer {
            background-color: rgba(128, 128, 128, 0.3);
            color: white;
            text-align: center;
            padding: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .login-box {
                padding: 1.5rem;
                margin-top: 5rem;
            }
            
            .login-header h2 {
                font-size: 1.5rem;
            }
            
            header {
                padding: 1rem;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <header>
        <div class="logo">QuikBite</div>
        <a href="home.php" class="back-to-home">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
    </header>
    
    <main class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h2>Welcome Back!</h2>
                <p>Sign in to your account to continue</p>
            </div>
            
            <div id="error-message" class="error-message"></div>
            
            <form id="loginForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-container">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                        <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                    </div>
                </div>
                
                <div class="remember-forgot">
                    <div class="remember-me">
                        <input type="checkbox" id="remember">
                        <label for="remember">Remember me</label>
                    </div>
                    <a href="forgotpassword.php" class="forgot-password">Forgot password?</a>
                </div>
                
                <button type="submit" class="login-btn">
                    <span class="btn-text">Login</span>
                    <i class="fas fa-spinner spinner"></i>
                </button>
                
                <div class="divider">
                    <span class="divider-text">or</span>
                </div>
                
                <div class="social-login">
                    <a href="#" class="social-btn" title="Login with Google">
                        <i class="fab fa-google"></i>
                    </a>
                    <a href="#" class="social-btn" title="Login with Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="social-btn" title="Login with Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                </div>
                
                <div class="register-link">
                    Don't have an account? <a href="registration.php">Register here</a>
                </div>
            </form>
        </div>
    </main>
    
    <footer>
        <p>© 2025 QuikBite Cafeteria. All rights reserved.</p>
    </footer>

    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');
        
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
        
        // AJAX form submission
        $(document).ready(function() {
            $('#loginForm').submit(function(e) {
                e.preventDefault();
                
                const $form = $(this);
                const $submitBtn = $form.find('.login-btn');
                const $btnText = $submitBtn.find('.btn-text');
                const $spinner = $submitBtn.find('.spinner');
                const $errorMsg = $('#error-message');
                
                // Show loading state
                $btnText.text('Logging in...');
                $spinner.show();
                $submitBtn.prop('disabled', true);
                
                // Hide previous error
                $errorMsg.hide();
                
                // Get form data
                const formData = {
                    email: $('#email').val(),
                    password: $('#password').val(),
                    ajax_login: true
                };
                
                // Send AJAX request
                $.ajax({
                    type: 'POST',
                    url: window.location.href,
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Redirect on success
                            window.location.href = response.redirect;
                        } else {
                            // Show error message
                            $errorMsg.text(response.message).show();
                        }
                    },
                    error: function() {
                        $errorMsg.text('An error occurred. Please try again.').show();
                    },
                    complete: function() {
                        // Reset button state
                        $btnText.text('Login');
                        $spinner.hide();
                        $submitBtn.prop('disabled', false);
                    }
                });
            });
        });
    </script>
</body>
</html>