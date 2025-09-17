<?php
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['admin_logged_in'])) {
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

// Handle toggle status request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['disable_category']) || isset($_POST['enable_category']))) {
    $category_id = intval($_POST['category_id']);
    $new_status = isset($_POST['disable_category']) ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE categories SET is_active = ? WHERE category_id = ?");
    $stmt->bind_param("ii", $new_status, $category_id);
    
    if ($stmt->execute()) {
        $action = $new_status ? 'enabled' : 'disabled';
        $_SESSION['success_message'] = "Category $action successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating category status: " . $conn->error;
    }
    
    $stmt->close();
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
    <title>QuikBite - Admin Categories</title>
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
            padding: 20px;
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
        
        .admin-btn.primary {
            background-color: var(--primary);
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
        
        .delete-btn {
            background-color: #dc3545;
            color: white;
        }
        
        .view-btn {
            background-color: var(--primary);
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
                $is_active = $row['is_active'];
                echo '<div class="category-card" data-category-name="'.strtolower(htmlspecialchars($row['category_name'])).'"'.($is_active ? '' : ' style="opacity:0.7;"').'>';
                echo '<img src="'.$row["category_image"].'" alt="'.$row["category_name"].'" class="category-img">';
                echo '<div class="category-content">';
                echo '<h2 class="category-title">'.$row["category_name"].'</h2>';
                echo '<div class="category-actions">';
                echo '<a href="admin_menu_item.php?category_id='.$row["category_id"].'" class="action-btn view-btn">';
                echo '<i class="fas fa-eye"></i> View';
                echo '</a>';
                echo '<a href="admin_add_category.php?id='.$row["category_id"].'" class="action-btn edit-btn">';
                echo '<i class="fas fa-edit"></i> Edit';
                echo '</a>';
                
                echo '<form method="POST" style="display:inline;">';
                echo '<input type="hidden" name="category_id" value="'.$row["category_id"].'">';
                
                if ($is_active) {
                    echo '<button type="submit" name="disable_category" class="action-btn delete-btn">';
                    echo '<i class="fas fa-ban"></i> Disable';
                } else {
                    echo '<button type="submit" name="enable_category" class="action-btn enable-btn">';
                    echo '<i class="fas fa-check"></i> Enable';
                }
                
                echo '</button>';
                echo '</form>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
            }
        } else {
            echo "<p>No categories found</p>";
        }
        ?>
        
        <div class="category-card add-category-card" onclick="window.location.href='admin_add_category.php'">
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