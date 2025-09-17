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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $full_name = $conn->real_escape_string($_POST["full_name"]);
    $email = $conn->real_escape_string($_POST["email"]);
    $phone = $conn->real_escape_string($_POST["phone"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm-password"]; // Match the exact name from form

    // Password confirmation check
    if ($password !== $confirm_password) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit();
    }

    $p = password_hash($password, PASSWORD_DEFAULT);
    // Rest of your code...
    $p = password_hash($password, PASSWORD_DEFAULT); // Hash the password

    // Check if email already exists
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<script>alert('Email already registered!');</script>";
    } else {
       // Insert new user
$user_type = 'customer'; // Add this line
$insertStmt = $conn->prepare("INSERT INTO users (username, email, password_hash, phone, user_type) VALUES (?, ?, ?, ?, ?)");
$insertStmt->bind_param("sssss", $full_name, $email, $p, $phone, $user_type); // Fixed
        if ($insertStmt->execute()) {
            echo "<script>alert('Registration successful!'); window.location.href='login.php';</script>";
        } else {
            echo "<script>alert('Error: " . $conn->error . "');</script>";
        }
        $insertStmt->close();
    }
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Register</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Base Styles */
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
        
        /* Transparent Header */
        header {
            background-color: transparent;
            color: white;
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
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
        
        /* Registration Form */
        .register-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .register-box {
            background-color: rgba(255, 255, 255, 0.92);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 500px;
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
        
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .register-header h2 {
            color: #2E4057;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .register-header p {
            color: #666;
        }
        
        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            flex: 1;
            margin-bottom: 0;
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
        
        .terms {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }
        
        .terms input {
            margin-right: 0.5rem;
            margin-top: 0.2rem;
        }
        
        .terms label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .terms a {
            color: #FF8C42;
            text-decoration: none;
        }
        
        .terms a:hover {
            text-decoration: underline;
        }
        
        .register-btn {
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
        
        .register-btn:hover {
            background-color: #e67e3b;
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
        
        /* Footer */
        footer {
            background-color: rgba(128, 128, 128, 0.3);
            color: white;
            text-align: center;
            padding: 1.5rem;
        }
        
        /* Validation Styles */
        .form-text {
            font-size: 0.8rem;
            margin-top: 0.25rem;
        }
        .valid {
            color: #28a745;
        }
        .invalid {
            color: #dc3545;
        }
        .is-invalid {
            border-color: #dc3545;
        }
        .is-valid {
            border-color: #28a745;
        }
        
        /* Add smooth transitions for validation states */
        .form-control {
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .register-box {
                padding: 1.5rem;
                margin-top: 5rem;
            }
            
            .register-header h2 {
                font-size: 1.5rem;
            }
            
            header {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="logo">QuikBite</div>
        <a href="home.php" class="back-to-home">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
    </header>
    
    <main class="register-container">
        <div class="register-box">
            <div class="register-header">
                <h2>Create Your Account</h2>
                <p>Join QuikBite to start ordering faster</p>
            </div>
            
            <form id="registrationForm" action="" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="full-name">Full Name</label>
                        <input type="text" id="full-name" name="full_name" class="form-control" placeholder="Enter your full name" required>
                        <small id="full-name-feedback" class="form-text"></small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required>
                    <small id="email-feedback" class="form-text"></small>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control" placeholder="Enter 10-digit phone number" required maxlength="10">
                    <small id="phone-feedback" class="form-text"></small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-container">
                            <input type="password" id="password" name="password" class="form-control" placeholder="Create password" required minlength="8">
                            <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                        </div>
                        <small id="password-feedback" class="form-text"></small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm-password">Confirm Password</label>
                        <div class="password-container">
                            <input type="password" id="confirm-password" name="confirm-password" class="form-control" placeholder="Confirm password" required>
                            <i class="fas fa-eye toggle-password" id="toggleConfirmPassword"></i>
                        </div>
                        <small id="confirm-password-feedback" class="form-text"></small>
                    </div>
                </div>
                
                <div class="terms">
                    <input type="checkbox" id="agree-terms" name="agree_terms" required>
                    <label for="agree-terms">I agree to the <a href="terms_condition.html">Terms of Service</a> and <a href="privacy_policy.html">Privacy Policy</a></label>
                </div>
                
                <button type="submit" class="register-btn" id="submit-btn">Create Account</button>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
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
        
        // Toggle confirm password visibility
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const confirmPassword = document.getElementById('confirm-password');
        
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
        
        // AJAX Form Validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('registrationForm');
            const inputs = form.querySelectorAll('input');
            
            // Validate on blur (when user leaves a field)
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    validateField(this);
                });
            });
            
            // Validate on input (for immediate feedback)
            document.getElementById('password').addEventListener('input', function() {
                validateField(this);
                validateField(document.getElementById('confirm-password'));
            });
            
            document.getElementById('confirm-password').addEventListener('input', function() {
                validateField(this);
            });
            
            function validateField(field) {
                const value = field.value.trim();
                const feedbackId = field.id + '-feedback';
                const feedback = document.getElementById(feedbackId);
                
                // Clear previous validation classes
                field.classList.remove('is-valid', 'is-invalid');
                if (feedback) feedback.className = 'form-text';
                
                // Skip validation if field is empty (but not for required fields on submit)
                if (value === '') return;
                
                let isValid = false;
                let message = '';
                
                switch(field.id) {
                    case 'full-name':
                        isValid = value.length >= 3;
                        message = isValid ? 'valid' : 'Name must be at least 3 characters';
                        break;
                        
                    case 'email':
                        isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
                        message = isValid ? 'Valid email' : 'Please enter a valid email';
                        break;
                        
                    case 'phone':
                        isValid = /^\d{10}$/.test(value);
                        message = isValid ? 'Valid phone number' : 'Phone must be 10 digits';
                        break;
                        
                    case 'password':
                        isValid = value.length >= 8;
                        message = isValid ? 'Strong password' : 'Password must be at least 8 characters';
                        break;
                        
                    case 'confirm-password':
                        const password = document.getElementById('password').value;
                        isValid = value === password;
                        message = isValid ? 'Passwords match' : 'Passwords do not match';
                        break;
                }
                
                if (field.id && feedback) {
                    field.classList.add(isValid ? 'is-valid' : 'is-invalid');
                    feedback.textContent = message;
                    feedback.classList.add(isValid ? 'valid' : 'invalid');
                }
            }
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                let formIsValid = true;
                
                inputs.forEach(input => {
                    if (input.required && input.value.trim() === '') {
                        input.classList.add('is-invalid');
                        const feedback = document.getElementById(input.id + '-feedback');
                        if (feedback) {
                            feedback.textContent = 'This field is required';
                            feedback.classList.add('invalid');
                        }
                        formIsValid = false;
                    } else if (input.type !== 'checkbox') {
                        validateField(input);
                        if (input.classList.contains('is-invalid')) {
                            formIsValid = false;
                        }
                    }
                });
                
                // Check terms checkbox
                const termsCheckbox = document.getElementById('agree-terms');
                if (!termsCheckbox.checked) {
                    const termsLabel = termsCheckbox.nextElementSibling;
                    termsLabel.style.color = '#dc3545';
                    formIsValid = false;
                } else {
                    termsCheckbox.nextElementSibling.style.color = '#666';
                }
                
                if (!formIsValid) {
                    e.preventDefault();
                    // Scroll to first error
                    const firstError = form.querySelector('.is-invalid');
                    if (firstError) {
                        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });
        });
    </script>
</body>
</html>