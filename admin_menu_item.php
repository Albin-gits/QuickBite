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

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get category ID
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

// Handle toggle status request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['disable_item']) || isset($_POST['enable_item']))) {
    $item_id = intval($_POST['item_id']);
    $new_status = isset($_POST['disable_item']) ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE food_items SET is_active = ? WHERE item_id = ?");
    $stmt->bind_param("ii", $new_status, $item_id);
    
    if ($stmt->execute()) {
        $action = $new_status ? 'enabled' : 'disabled';
        $_SESSION['success_message'] = "Item $action successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating item status: " . $conn->error;
    }
    
    $stmt->close();
    header("Location: ".$_SERVER['PHP_SELF']."?category_id=$category_id");
    exit();
}

// Fetch category name
$stmt = $conn->prepare("SELECT category_name FROM categories WHERE category_id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$category_result = $stmt->get_result();
$category = $category_result->fetch_assoc();

// Fetch items in this category
$stmt = $conn->prepare("SELECT * FROM food_items WHERE category_id = ? ORDER BY display_order");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - Manage Food Items</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Your existing CSS styles remain exactly the same */
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --border-radius: 8px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background-color: var(--light);
            color: var(--dark);
            line-height: 1.6;
            padding-top: 10px;
            min-height: 100vh;
        }
        
       
        
        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1.5rem;
            
        }
        
        /* Breadcrumb Navigation */
        .breadcrumb {
            font-size: 1rem;
            color: var(--gray);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .breadcrumb a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .breadcrumb-separator {
            color: var(--gray);
        }
        
        /* Items List */
        .item-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            background-color: var(--white);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
        }
        
        .item-card {
            display: flex;
            gap: 1.25rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .item-card.inactive {
            opacity: 0.6;
        }
        
        .item-card:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        
        .item-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: var(--border-radius);
            flex-shrink: 0;
        }
        
        .item-details {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .item-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .stock-status {
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .in-stock {
            color: #28a745;
        }
        
        .out-of-stock {
            color: #dc3545;
        }
        
        .price {
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        /* Admin Action Buttons */
        .item-actions {
    display: flex;
    gap: 0.75rem;
    margin-top: 0.5rem;
    align-items: center; /* Add this line to vertically align buttons */
}

.action-btn{
    padding: 0.5rem 0.8rem;
    border-radius: var(--border-radius);
    font-size: 0.9rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center; /* Ensure icon and text are centered vertically */
    gap: 0.5rem;
    cursor: pointer;
    border: none;
    transition: all 0.2s;
}
        .action-btn.edit-btn {
    text-decoration: none; /* Remove underline from Edit button */
}
        .edit-btn {
            background-color: var(--secondary);
            color: white;
        }
        
        .edit-btn:hover {
            background-color: #233344;
        }
        
        .disable-btn {
            background-color: #dc3545;
            color: white;
        }
        
        .disable-btn:hover {
            background-color: #c82333;
        }
        
        .enable-btn {
            background-color: #28a745;
            color: white;
        }
        
        .enable-btn:hover {
            background-color: #218838;
        }
        
        /* Add New Item Card */
        .add-item-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            border: 2px dashed var(--gray-light);
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .add-item-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .add-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .add-text {
            font-size: 1.1rem;
            color: var(--secondary);
            font-weight: 600;
        }
        
        /* Alert Messages */
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            gap: 0.75rem;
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
        
        .alert i {
            font-size: 1.25rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            
            header {
                padding: 0.8rem 1rem;
            }
            
            .logo {
                font-size: 1.1rem;
            }
            
            .logo i {
                font-size: 1.3rem;
            }
            
            .back-to-home span {
                display: none;
            }
            
            .container {
                padding: 1rem;
            }
            
            .item-list {
                padding: 1rem;
            }
            
            .item-card {
                flex-direction: column;
                gap: 1rem;
            }
            
            .item-image {
                width: 100%;
                height: 150px;
            }
            
            .item-actions {
                flex-wrap: wrap;
            }
        }
        
        @media (max-width: 480px) {
            .breadcrumb {
                font-size: 0.9rem;
            }
            
            .item-image {
                height: 120px;
            }
        }
    </style>
</head>
<body>
    

    <!-- Container -->
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="javascript:history.back()">Categories</a>
            <span class="breadcrumb-separator">></span>
            <span>Manage <?php echo htmlspecialchars($category['category_name']); ?></span>
        </div>

        <!-- Alert messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <!-- Item List -->
        <div class="item-list">
            <?php if ($result->num_rows > 0): ?>
                <?php while($item = $result->fetch_assoc()): ?>
                    <?php $is_active = $item['is_active']; ?>
                    <div class="item-card <?php echo $is_active ? '' : 'inactive'; ?>">
                        <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" class="item-image">
                        <div class="item-details">
                            <div>
                                <h3 class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                <div class="stock-status <?php echo $item['is_in_stock'] ? 'in-stock' : 'out-of-stock'; ?>">
                                    <i class="fas fa-circle"></i>
                                    <?php echo $item['is_in_stock'] ? 'In Stock' : 'Out of Stock'; ?>
                                </div>
                                <div class="price">₹<?php echo number_format($item['price'], 2); ?></div>
                            </div>
                            <div class="item-actions">
                                <a href="admin_add_food_item.php?id=<?php echo $item['item_id']; ?>&category_id=<?php echo $category_id; ?>" class="action-btn edit-btn">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                    <?php if ($is_active): ?>
                                        <button type="submit" name="disable_item" class="action-btn disable-btn">
                                            <i class="fas fa-ban"></i> Disable
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" name="enable_item" class="action-btn enable-btn">
                                            <i class="fas fa-check"></i> Enable
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-utensils"></i>
                    <h3>No items found in this category</h3>
                    <p>Add new items using the button below</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Add New Item Card -->
        <div class="add-item-card" onclick="window.location.href='admin_add_food_item.php?category_id=<?php echo $category_id; ?>'">
            <div class="add-icon">
                <i class="fas fa-plus-circle"></i>
            </div>
            <div class="add-text">
                Add New Food Item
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
    </script>
</body>
</html>

<?php $conn->close(); ?>