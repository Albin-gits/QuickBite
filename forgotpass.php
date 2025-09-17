<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $email = $_POST['email'] ?? '';
    $oldPass = $_POST['old_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    
    // Verify old password
    if (isset($_POST['verify'])) {
        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($oldPass, $user['password_hash'])) {
                $_SESSION['password_verified'] = true;
                $_SESSION['verified_email'] = $email;
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Incorrect password']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Email not found']);
        }
        exit;
    }
    
    // Update password
    if (isset($_POST['reset'])) {
        // Check if password was verified for this email
        if (!isset($_SESSION['password_verified']) || !isset($_SESSION['verified_email']) || $_SESSION['verified_email'] !== $email) {
            echo json_encode(['success' => false, 'message' => 'Please verify your old password first']);
            exit;
        }
        
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed, $email);
        
        if ($stmt->execute()) {
            // Clear verification flag after successful reset
            unset($_SESSION['password_verified']);
            unset($_SESSION['verified_email']);
            echo json_encode(['success' => true, 'message' => 'Password updated successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update password']);
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Reset Password</title>
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background: #dfdbdbff;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        
        
        /* Password Reset Form */
        .password-reset-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .password-reset-box {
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
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .password-reset-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .password-reset-header h2 {
            color: #2E4057;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .password-reset-header p {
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
        
        .reset-btn {
            width: 100%;
            padding: 1rem;
            background-color: #FF8C42;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .reset-btn:hover {
            background-color: #e67e3b;
        }
        
        .verify-btn {
            width: 100%;
            padding: 0.7rem;
            background-color: #FF8C42;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-top: 0.5rem;
        }
        
        .verify-btn:hover {
            background-color: #1a2635;
        }
        
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #666;
        }
        
        .login-link a {
            color: #FF8C42;
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        /* Message Styles */
        .message {
            margin: 1rem 0;
            padding: 0.8rem;
            border-radius: 5px;
            display: none;
        }
        
        .success {
            background: #dff0d8;
            color: #3c763d;
            border: 1px solid #d6e9c6;
        }
        
        .error {
            background: #f2dede;
            color: #a94442;
            border: 1px solid #ebccd1;
        }
        
        /* Footer */
        footer {
            background-color:rgba(128, 128, 128, 0.3);
            color: white;
            text-align: center;
            padding: 1.5rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .password-reset-box {
                padding: 1.5rem;
                margin-top: 5rem;
            }
            
            .password-reset-header h2 {
                font-size: 1.5rem;
            }
            
            header {
                padding: 1rem;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
   
    
    <main class="password-reset-container">
        <div class="password-reset-box">
            <div class="password-reset-header">
                <h2>Change Your Password</h2>
                <p>Enter your email and new password below</p>
            </div>
            
            <form id="resetForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" class="form-control" placeholder="Enter your registered email" required>
                </div>
                
                <div class="form-group">
                    <label for="old_password">Old Password</label>
                    <div class="password-container">
                        <input type="password" id="old_password" class="form-control" placeholder="Enter your current password" required>
                        <i class="fas fa-eye toggle-password" id="toggleOldPassword"></i>
                    </div>
                    <button type="button" class="verify-btn" id="verifyBtn">Verify Password</button>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <div class="password-container">
                        <input type="password" id="new_password" class="form-control" placeholder="Enter new password" required>
                        <i class="fas fa-eye toggle-password" id="toggleNewPassword"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="password-container">
                        <input type="password" id="confirm_password" class="form-control" placeholder="Confirm new password" required>
                        <i class="fas fa-eye toggle-password" id="toggleConfirmPassword"></i>
                    </div>
                </div>
                
                <div id="message" class="message"></div>
                
                <button type="button" class="reset-btn" id="resetBtn">Change Password</button>
                
                
            </form>
        </div>
    </main>
    
    <footer>
        <p>© 2025 QuikBite Cafeteria. All rights reserved.</p>
    </footer>
    
    <script>
        // Toggle password visibility
        const toggleOldPassword = document.getElementById('toggleOldPassword');
        const oldPassword = document.getElementById('old_password');
        const toggleNewPassword = document.getElementById('toggleNewPassword');
        const newPassword = document.getElementById('new_password');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const confirmPassword = document.getElementById('confirm_password');
        
        toggleOldPassword.addEventListener('click', function() {
            const type = oldPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            oldPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
        
        toggleNewPassword.addEventListener('click', function() {
            const type = newPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            newPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
        
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
        
        // Track verification status
        let isVerified = false;
        let verifiedEmail = '';
        
        // Verify old password
        document.getElementById('verifyBtn').addEventListener('click', function() {
            const email = document.getElementById('email').value;
            const oldPass = oldPassword.value;
            
            if (!email.includes('@')) {
                showMessage('Please enter a valid email address', 'error');
                return;
            }
            
            if (!oldPass) {
                showMessage('Please enter your old password', 'error');
                return;
            }
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `verify=1&email=${encodeURIComponent(email)}&old_password=${encodeURIComponent(oldPass)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    isVerified = true;
                    verifiedEmail = email;
                    showMessage('Password verified! You can now set a new password.', 'success');
                } else {
                    isVerified = false;
                    verifiedEmail = '';
                    showMessage(data.message || 'Verification failed', 'error');
                }
            })
            .catch(error => {
                isVerified = false;
                verifiedEmail = '';
                showMessage('An error occurred. Please try again.', 'error');
            });
        });
        
        // Reset password
        document.getElementById('resetBtn').addEventListener('click', function() {
            const email = document.getElementById('email').value;
            const newPass = newPassword.value;
            const confirmPass = confirmPassword.value;
            
            if (!email.includes('@')) {
                showMessage('Please enter a valid email address', 'error');
                return;
            }
            
            if (!isVerified || verifiedEmail !== email) {
                showMessage('Please verify your old password first', 'error');
                return;
            }
            
            if (newPass !== confirmPass) {
                showMessage('Passwords do not match!', 'error');
                return;
            }
            
            if (newPass.length < 8) {
                showMessage('Password must be at least 8 characters long!', 'error');
                return;
            }
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `reset=1&email=${encodeURIComponent(email)}&new_password=${encodeURIComponent(newPass)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    isVerified = false;
                    verifiedEmail = '';
                    showMessage(data.message || 'Password reset successfully!', 'success');
                    // Redirect after successful reset
                    
                } else {
                    showMessage(data.message || 'Password reset failed', 'error');
                }
            })
            .catch(error => {
                showMessage('An error occurred. Please try again.', 'error');
            });
        });
        
        function showMessage(text, type) {
            const message = document.getElementById('message');
            message.textContent = text;
            message.className = `message ${type}`;
            message.style.display = 'block';
            
            // Hide message after 5 seconds
            setTimeout(() => {
                message.style.display = 'none';
            }, 5000);
        }
    </script>
</body>
</html>