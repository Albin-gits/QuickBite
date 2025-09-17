<?php
session_start();

// Check if user is logged in as staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    header("Location: login.php");
    exit();
}

// DB Connection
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

// Handle category status change requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_action'])) {
    $category_id = intval($_POST['category_id']);
    $action = $_POST['request_action'] === 'enable' ? 'enable' : 'disable';
    $user_id = $_SESSION['user_id'];
    
    // Check if request already exists
    $check_stmt = $conn->prepare("SELECT * FROM status_requests 
                                WHERE request_type = 'category' 
                                AND target_id = ? 
                                AND user_id = ?");
    $check_stmt->bind_param("ii", $category_id, $user_id);
    $check_stmt->execute();
    $exists = $check_stmt->get_result()->num_rows > 0;
    $check_stmt->close();
    
    if (!$exists) {
        // Insert into the new status_requests table
        $stmt = $conn->prepare("INSERT INTO status_requests 
                              (request_type, target_id, user_id, requested_action) 
                              VALUES ('category', ?, ?, ?)");
        $stmt->bind_param("iis", $category_id, $user_id, $action);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Request to $action category has been sent to admin";
        } else {
            $_SESSION['error_message'] = "Failed to send request: " . $conn->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "You already have a pending request for this category";
    }
    
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Fetch all categories from database (both active and inactive)
$sql = "SELECT * FROM categories ORDER BY display_order";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - Staff Categories</title>
    <style>
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: #333;
           
            padding-bottom: 80px;
            transition: opacity 0.4s ease-in-out;
        }
        
        /* Page transition overlay */
        .page-transition {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: white;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s ease-in-out;
        }
        
        .page-transition.active {
            opacity: 1;
        }
        
        .fade-out {
            opacity: 0;
            transition: opacity 0.4s ease-in-out;
        }
        
        .menu-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .menu-header h1 {
            font-size: 1.5rem;
            color: var(--secondary);
        }
        
        .admin-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .admin-btn {
            background-color: var(--secondary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Search Container Styles */
        .search-container {
            position: relative;
            margin-left: auto;
            margin-right: 15px;
        }
        
        .search-input {
            padding: 0.5rem 1rem;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 1rem;
            width: 250px;
            transition: all 0.3s ease;
            padding-right: 2.2rem;
            cursor: pointer;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 5px rgba(255, 140, 66, 0.5);
        }
        
        .search-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 1.2rem;
            pointer-events: none;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }
       
        .category-card.inactive {
            opacity: 0.7;
            position: relative;
            background-color: #f8f9fa;
        }

        .inactive-label {
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: #dc3545;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 1;
        }

        .category-card.inactive .category-img {
            opacity: 0.8;
        }

        .category-card.inactive .category-title {
            color: #6c757d;
        }
        
        .category-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            cursor: pointer;
            position: relative;
        }
        
        .category-card:hover {  
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .category-img {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }
        
        .category-content {
            padding: 1rem;
        }
        
        .category-title {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: var(--secondary);
            text-transform: uppercase;
        }
        
        .category-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 0.5rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: none;
            cursor: pointer;
        }
        
        .edit-btn {
            background-color: var(--secondary);
            color: white;
        }
        
        .view-btn {
            background-color: var(--primary);
            color: white;
        }

        .request-btn {
            padding: 0.5rem;
            border-radius: 5px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: none;
            cursor: pointer;
        }
        
        .request-disable {
            background-color: #dc3545;
            color: white;
        }
        
        .request-enable {
            background-color: #28a745;
            color: white;
        }
        
        .add-category-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 2px dashed #ccc;
            min-height: 300px;
        }
        
        .add-category-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
        }
        
        .add-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .add-text {
            font-size: 1.2rem;
            color: var(--secondary);
            font-weight: bold;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 768px) {
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            .menu-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .admin-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .search-container {
                margin: 10px 0;
                width: 100%;
            }
            
            .search-input {
                width: 100%;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <!-- Page transition overlay -->
    <div class="page-transition" id="pageTransition"></div>
    
    <div class="menu-header">
        <h1>Manage Categories</h1>
        <div class="admin-actions">
            <div class="search-container">
                <input type="text" id="searchBar" class="search-input" placeholder="Search ..." readonly>
                <span class="search-icon">
                    <i class="fas fa-search"></i>
                </span>
            </div>
            
        </div>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>
    
    <div class="menu-grid">
    <?php
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            echo '<div class="category-card'.($row["is_active"] ? '' : ' inactive').'">';
            if (!$row["is_active"]) {
                echo '<div class="inactive-label">Disabled</div>';
            }
            echo '<img src="'.$row["category_image"].'" alt="'.$row["category_name"].'" class="category-img">';
            echo '<div class="category-content">';
            echo '<h2 class="category-title">'.$row["category_name"].'</h2>';
            echo '<div class="category-actions">';
            echo '<a href="staff_menu_item.php?category_id='.$row["category_id"].'" class="action-btn view-btn">';
            echo '<i class="fas fa-eye"></i> View';
            echo '</a>';
            echo '<a href="staff_add_category.php?id='.$row["category_id"].'" class="action-btn edit-btn">';
            echo '<i class="fas fa-edit"></i> Edit';
            echo '</a>';
            
            // Add request buttons (unchanged in appearance)
            if ($row["is_active"]) {
                echo '<form method="POST" style="display:inline;">';
                echo '<input type="hidden" name="category_id" value="'.$row["category_id"].'">';
                echo '<input type="hidden" name="request_action" value="disable">';
                echo '<button type="submit" class="request-btn request-disable">';
                echo '<i class="fas fa-ban"></i> Request Disable';
                echo '</button>';
                echo '</form>';
            } else {
                echo '<form method="POST" style="display:inline;">';
                echo '<input type="hidden" name="category_id" value="'.$row["category_id"].'">';
                echo '<input type="hidden" name="request_action" value="enable">';
                echo '<button type="submit" class="request-btn request-enable">';
                echo '<i class="fas fa-check"></i> Request Enable';
                echo '</button>';
                echo '</form>';
            }
            
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
    } else {
        echo "<p>No categories found</p>";
    }
    ?>
    
    <div class="category-card add-category-card" onclick="window.location.href='staff_add_category.php'">
        <div class="add-icon">
            <i class="fas fa-plus-circle"></i>
        </div>
        <div class="add-text">
            Add New Category
        </div>
    </div>
</div>

    <script>
        // Auto-hide messages after 3 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 3000);
        
        // Confirm before submitting request
        document.querySelectorAll('form').forEach(form => {
            if (form.querySelector('input[name="request_action"]')) {
                form.addEventListener('submit', function(e) {
                    const action = this.querySelector('input[name="request_action"]').value;
                    if (!confirm(`Are you sure you want to request to ${action} this category?`)) {
                        e.preventDefault();
                    }
                });
            }
        });
        
        // Search bar click handler
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchBar');
            const pageTransition = document.getElementById('pageTransition');
            
            // Make the entire search container clickable
            const searchContainer = document.querySelector('.search-container');
            
            searchContainer.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Start the transition
                pageTransition.classList.add('active');
                
                // Navigate after transition completes
                setTimeout(() => {
                    window.location.href = 'search_food.php';
                }, 400);
            });
            
            // Also handle focus for keyboard navigation
            searchInput.addEventListener('focus', function(e) {
                e.preventDefault();
                
                // Start the transition
                pageTransition.classList.add('active');
                
                // Navigate after transition completes
                setTimeout(() => {
                    window.location.href = 'search_food.php';
                }, 400);
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>