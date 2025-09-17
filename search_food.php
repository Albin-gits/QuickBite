<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Determine the appropriate redirect URL based on user type
$redirectUrl = "user_food_display.php"; // Default for non-logged in users
if (isset($_SESSION['user_type'])) {
    switch ($_SESSION['user_type']) {
        case 'admin':
            $redirectUrl = "admin_menu_item.php";
            break;
        case 'staff':
            $redirectUrl = "staff_menu_item.php";
            break;
        // user_food_display.php remains the default for 'user' type
    }
}

$searchTerm = isset($_GET['q']) ? trim($_GET['q']) : '';

// Fetch all active food items with category_id
$sql = "SELECT item_id, item_name, price, image_path, category_id FROM food_items WHERE is_active = 1";
if (!empty($searchTerm)) {
    $sql .= " AND LOWER(item_name) LIKE LOWER(?)";
    $searchParam = "%$searchTerm%";
}

$stmt = $conn->prepare($sql);
if (!empty($searchTerm)) {
    $stmt->bind_param("s", $searchParam);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - Search</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* Your existing CSS styles remain exactly the same */
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
            --gray-light: #e9ecef;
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
            padding-top: 70px;
        }
        
        /* Header Styles */
        header {
            background-color: var(--white);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            margin-bottom: 0px;
        }
        
        .logo {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .logo i {
            font-size: 1.5rem;
        }
        
        .back-to-home {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            color: var(--secondary);
            font-weight: 500;
            padding: 0.5rem 0.8rem;
            border-radius: 4px;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        
        .back-to-home:hover {
            background-color: var(--gray-light);
        }
        
        /* Main Content Container */
        .main-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Search Container */
        .search-container {
            padding: 15px;
            background: white;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-top: 20px; /* To avoid overlap with fixed header */
        }
        
        .search-input-container {
            display: flex;
            align-items: center;
            background: #f5f5f5;
            border-radius: 5px;
            padding: 8px 15px;
            border: 1px solid #ddd;
        }
        
        .search-input {
            flex: 1;
            border: none;
            background: transparent;
            outline: none;
            font-size: 16px;
            padding: 8px;
        }
        
        .search-input-container i {
            color: #777;
        }
        
        /* Food Items List */
        .food-list {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .food-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .food-item:hover {
            background-color: #f9f9f9;
        }
        
        .food-item:last-child {
            border-bottom: none;
        }
        
        .food-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 15px;
        }
        
        .food-details {
            flex: 1;
        }
        
        .food-name {
            font-size: 16px;
            font-weight: bold;
            color: var(--secondary);
            margin-bottom: 5px;
        }
        
        .food-price {
            font-weight: bold;
            color: var(--primary);
            font-size: 16px;
        }
        
        .no-results {
            padding: 20px;
            text-align: center;
            color: #666;
        }
        
        .food-link {
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            width: 100%;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="logo">
            <i class="fas fa-utensils"></i>
            <span>QuickBite</span>
        </div>
        <a href="javascript:history.back()" class="back-to-home">
            <i class="fas fa-arrow-left"></i>
            <span>Back</span>
        </a>
    </header>
    
    <!-- Main Content -->
    <div class="main-container">
        <!-- Search Container -->
        <div class="search-container">
            <div class="search-input-container">
                <input type="text" class="search-input" id="searchInput" 
                       placeholder="Search food items..." value="<?= htmlspecialchars($searchTerm) ?>" autofocus>
                <i class="fas fa-search"></i>
            </div>
        </div>
        
        <!-- Food Items List -->
        <div class="food-list">
            <?php if ($result->num_rows > 0): ?>
                <?php while($item = $result->fetch_assoc()): ?>
                    <div class="food-item" data-name="<?= strtolower(htmlspecialchars($item['item_name'])) ?>">
                        <a href="<?= $redirectUrl ?>?category_id=<?= $item['category_id'] ?>" class="food-link">
                            <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['item_name']) ?>" class="food-image">
                            <div class="food-details">
                                <div class="food-name"><?= htmlspecialchars($item['item_name']) ?></div>
                                <div class="food-price">₹<?= number_format($item['price'], 2) ?></div>
                            </div>
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <p>No food items found<?= !empty($searchTerm) ? " for '".htmlspecialchars($searchTerm)."'" : '' ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const foodItems = document.querySelectorAll('.food-item');
        
        // Real-time search functionality
        searchInput.addEventListener('input', function() {
            const term = this.value.trim().toLowerCase();
            let hasResults = false;
            
            foodItems.forEach(item => {
                const itemName = item.getAttribute('data-name');
                if (term === '' || itemName.includes(term)) {
                    item.style.display = 'flex';
                    hasResults = true;
                } else {
                    item.style.display = 'none';
                }
            });
            
            // Show "no results" message if needed
            document.querySelector('.no-results').style.display = 
                !hasResults && term !== '' ? 'block' : 'none';
        });
        
        // Handle Enter key to update URL
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const term = this.value.trim();
                window.location.href = 'search_food.php?q=' + encodeURIComponent(term);
            }
        });
    });
    </script>
</body>
</html>
<?php
$conn->close();
?>