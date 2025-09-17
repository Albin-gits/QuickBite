<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} 

// Initialize variables
$name = $email = $feedback_type = $message = "";
$rating = 0;
$success = false;
$error = null;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize inputs
    $name = filter_var(trim($_POST['name']), FILTER_SANITIZE_STRING);
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $rating = intval($_POST['rating']);
    $feedback_type = filter_var(trim($_POST['feedback-type']), FILTER_SANITIZE_STRING);
    $message = filter_var(trim($_POST['message']), FILTER_SANITIZE_STRING);
    
    // Basic validation
    if (empty($name) || empty($email) || empty($message) || $rating === 0) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($rating < 1 || $rating > 5) {
        $error = "Please select a valid rating.";
    } else {
        // Get user_id from session if user is logged in
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;
        
        $stmt = $conn->prepare("
            INSERT INTO feedback_submissions (user_id, name, email, rating, message, feedback_type) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isssss", $user_id, $name, $email, $rating, $message, $feedback_type);

        if ($stmt->execute()) {
            $success = true;
            // Clear form fields
            $name = $email = $message = "";
            $rating = 0;
            $feedback_type = "";
        } else {
            $error = "Sorry, there was an error submitting your feedback. Please try again later.";
        }
        $stmt->close();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Feedback</title>
    <style>
        /* Base Styles - Consistent with contact page */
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
        
        /* Feedback Form Container */
        .feedback-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .feedback-box {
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
        
        .feedback-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .feedback-header h2 {
            color: #2E4057;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .feedback-header p {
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
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #FF8C42;
            box-shadow: 0 0 0 3px rgba(255, 140, 66, 0.2);
        }
        
        /* Rating Styles */
        .rating-group {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        
        .rating-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
        }
        
        .rating-option input {
            display: none;
        }
        
        .rating-label {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #666;
            transition: all 0.3s;
            margin-bottom: 0.5rem;
        }
        
        .rating-option input:checked + .rating-label {
            background-color: #FF8C42;
            color: white;
            transform: scale(1.1);
        }
        
        .rating-text {
            font-size: 0.8rem;
            color: #666;
        }
        
        /* Submit Button */
        .submit-btn {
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
        
        .submit-btn:hover {
            background-color: #e67e3b;
        }
        
        /* Message Styles */
        .message {
            margin: 1rem 0;
            padding: 0.8rem;
            border-radius: 5px;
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
            background-color: rgba(128, 128, 128, 0.3);
            color: white;
            text-align: center;
            padding: 1.5rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .feedback-box {
                padding: 1.5rem;
                margin-top: 5rem;
            }
            
            .feedback-header h2 {
                font-size: 1.5rem;
            }
            
            header {
                padding: 1rem;
            }
            
            .rating-label {
                width: 40px;
                height: 40px;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <header>
        <div class="logo">QuikBite</div>
        <a href="home.php" class="back-to-home">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
    </header>
    
    <main class="feedback-container">
        <div class="feedback-box">
            <div class="feedback-header">
                <h2>Share Your Feedback</h2>
                <p>We value your opinion to help us improve our service</p>
            </div>
            
            <?php if ($success): ?>
    <div class="message success">Thank you for your feedback! We appreciate your time.</div>
<?php elseif ($error): ?>
    <div class="message error"><?php echo $error; ?></div>
<?php endif; ?>

            
            <form method="POST">
                <div class="form-group">
                    <label for="name">Your Name</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="Enter your name" required value="<?php echo htmlspecialchars($name); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required value="<?php echo htmlspecialchars($email); ?>">
                </div>
                
                <div class="form-group">
                    <label>How would you rate your experience?</label>
                    <div class="rating-group">
                        <label class="rating-option">
                            <input type="radio" name="rating" value="1" required>
                            <span class="rating-label">1</span>
                            <span class="rating-text">Poor</span>
                        </label>
                        <label class="rating-option">
                            <input type="radio" name="rating" value="2">
                            <span class="rating-label">2</span>
                            <span class="rating-text">Fair</span>
                        </label>
                        <label class="rating-option">
                            <input type="radio" name="rating" value="3">
                            <span class="rating-label">3</span>
                            <span class="rating-text">Good</span>
                        </label>
                        <label class="rating-option">
                            <input type="radio" name="rating" value="4">
                            <span class="rating-label">4</span>
                            <span class="rating-text">Very Good</span>
                        </label>
                        <label class="rating-option">
                            <input type="radio" name="rating" value="5">
                            <span class="rating-label">5</span>
                            <span class="rating-text">Excellent</span>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="feedback-type">Feedback Type</label>
                    <select id="feedback-type" name="feedback-type" class="form-control" required>
                        <option value="" disabled selected>Select feedback type</option>
                        <option value="compliment">Compliment</option>
                        <option value="suggestion">Suggestion</option>
                        <option value="complaint">Complaint</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="message">Your Feedback</label>
                    <textarea id="message" name="message" class="form-control" placeholder="Please share your detailed feedback..." required><?php echo htmlspecialchars($message); ?></textarea>
                </div>
                
                
                
                <button type="submit" class="submit-btn">Submit Feedback</button>
            </form>
        </div>
    </main>
    
    <footer>
        <p>© 2025 QuikBite Cafeteria. All rights reserved.</p>
    </footer>
</body>
</html>