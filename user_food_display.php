<?php
session_start();

// DB Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Get category ID safely
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

// Fetch category details
$stmt = $conn->prepare("SELECT * FROM categories WHERE category_id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$category_result = $stmt->get_result();
$category = $category_result->fetch_assoc();

if (!$category) {
    echo "<p>Category not found</p>";
    exit;
}

// Fetch items in this category
$stmt2 = $conn->prepare("SELECT fi.*, 
                        (SELECT COUNT(*) FROM favorites WHERE user_id = ? AND item_id = fi.item_id) AS is_favorite
                        FROM food_items fi 
                        WHERE fi.category_id = ? AND fi.is_active = 1
                        ORDER BY fi.display_order");
$stmt2->bind_param("ii", $user_id, $category_id);
$stmt2->execute();
$items_result = $stmt2->get_result();
?>
<?php include 'floating_cart.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - <?php echo htmlspecialchars($category['category_name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #FF8C42;
            --primary-light: #FFA66C;
            --primary-dark: #E6732B;
            --secondary: #2E4057;
            --secondary-light: #3D526D;
            --light: #f8f9fa;
            --lighter: #f0f2f5;
            --dark: #343a40;
            --darker: #212529;
            --success: #28a745;
            --success-light: #34ce57;
            --danger: #dc3545;
            --danger-light: #e4606d;
            --warning: #ffc107;
            --info: #17a2b8;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
            --border-radius: 8px;
            --border-radius-lg: 12px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background-color: var(--lighter);
            color: var(--darker);
            line-height: 1.6;
            padding-top: 80px;
            min-height: 100vh;
        }
        
        /* Header Styles */
        header {
            background-color: var(--white);
            box-shadow: var(--shadow-md);
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: var(--transition);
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
            border-radius: var(--border-radius);
            transition: var(--transition);
            white-space: nowrap;
        }
        
        .back-to-home:hover {
            background-color: var(--gray-light);
            color: var(--secondary-light);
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
            transition: var(--transition);
        }
        
        .breadcrumb a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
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
            transition: transform 0.3s ease;
        }
        
        .item-card:hover .item-image {
            transform: scale(1.05);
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
            color: var(--darker);
        }
        
        .stock-status {
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .in-stock {
            color: var(--success);
        }
        
        .out-of-stock {
            color: var(--danger);
        }
        
        .price {
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .add-to-cart {
            background-color: var(--primary);
            color: var(--white);
            border: none;
            padding: 0.6rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            width: fit-content;
        }
        
        .add-to-cart:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .add-to-cart:disabled {
            background-color: var(--gray-light);
            color: var(--gray);
            cursor: not-allowed;
        }
        
        .stock-icon {
            font-size: 0.7rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2rem;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
        }
        
        .empty-state i {
            font-size: 2.5rem;
            color: var(--gray-light);
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            color: var(--gray);
            margin-bottom: 0.5rem;
        }
        
        /* Floating Cart Button */
        .floating-cart-btn {
            position: fixed;
            bottom: 1.5rem;
            right: 1.5rem;
            background-color: var(--primary);
            color: var(--white);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            box-shadow: var(--shadow-lg);
            cursor: pointer;
            transition: var(--transition);
            z-index: 100;
        }
        
        .floating-cart-btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-3px) scale(1.05);
        }
        
        /* Favorite Button Styles */
        .favorite-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            color: var(--gray-light);
            transition: var(--transition);
            margin-left: 0.5rem;
        }
        
        .favorite-btn.favorited {
            color: var(--danger);
        }
        
        .favorite-btn:hover {
            transform: scale(1.1);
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
            
            .add-to-cart {
                width: 100%;
                justify-content: center;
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
    <!-- Header -->
    <header>
        <div class="logo">
            <i class="fas fa-utensils"></i>
            <span>QuickBite</span>
        </div>
        <a href="user_dashboard.php" class="back-to-home">
            <i class="fas fa-arrow-left"></i>
            <span>Dashboard</span>
        </a>
    </header>

    <!-- Container -->
    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="javascript:history.back()">Categories</a>
            <span class="breadcrumb-separator">></span>
            <span><?php echo htmlspecialchars($category['category_name']); ?></span>
        </div>

        <!-- Item List -->
        <div class="item-list">
            <?php if ($items_result->num_rows > 0): ?>
                <?php while($item = $items_result->fetch_assoc()): ?>
                    <?php $is_in_stock = $item['is_in_stock']; ?>
                    <div class="item-card">
                        <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" class="item-image">
                        <div class="item-details">
                            <div>
                                <h3 class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                <div class="stock-status <?php echo $is_in_stock ? 'in-stock' : 'out-of-stock'; ?>">
                                    <i class="fas fa-circle stock-icon"></i>
                                    <?php echo $is_in_stock ? 'In Stock' : 'Out of Stock'; ?>
                                </div>
                                <div class="price">₹<?php echo number_format($item['price'], 2); ?></div>
                            </div>
                            <div style="display: flex; align-items: center;">
                                <?php if ($is_in_stock): ?>
                                    <button class="add-to-cart" data-item-id="<?php echo $item['item_id']; ?>">
                                        <i class="fas fa-cart-plus"></i>
                                        Add to Cart
                                    </button>
                                <?php else: ?>
                                    <button class="add-to-cart" disabled>
                                        <i class="fas fa-ban"></i>
                                        Unavailable
                                    </button>
                                <?php endif; ?>
                                <button class="favorite-btn <?php echo $item['is_favorite'] ? 'favorited' : ''; ?>" 
                                        data-item-id="<?php echo $item['item_id']; ?>">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-utensils"></i>
                    <h3>No items found in this category</h3>
                    <p>Check back later or browse other categories</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

 
    
    
    

    <script>
        // Add to cart with fixed scope and JSON error handling
        document.querySelectorAll('.add-to-cart:not(:disabled)').forEach(button => {
            button.addEventListener('click', async function() {
                const itemId = this.dataset.itemId;
                const itemCard = this.closest('.item-card');
                const itemName = itemCard.querySelector('.item-name').textContent;

                const instructions = prompt(`Add special instructions for ${itemName} (optional):`, "") || "";

                const originalContent = this.innerHTML; // FIXED: moved outside try

                try {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
                    this.style.backgroundColor = 'var(--primary-dark)';
                    this.disabled = true;

                    const response = await fetch('add_to_cart.php', {
                        method: 'POST',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ item_id: itemId, instructions: instructions })
                    });

                    const text = await response.text(); // get raw text
                    let result;
                    try {
                        result = JSON.parse(text); // parse safely
                    } catch (e) {
                        throw new Error("Server error: " + text); // Show server error
                    }

                    if (result.success) {
                        this.innerHTML = '<i class="fas fa-check"></i> Added';
                        this.style.backgroundColor = 'var(--success)';
                        updateCartCount(result.cart_count);
                        showNotification(`${itemName} added to cart`);
                    } else if (result.login_required) {
                        window.location.href = result.login_url;
                        return;
                    } else {
                        throw new Error(result.message || 'Failed to add item');
                    }
                } catch (error) {
                    this.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error';
                    this.style.backgroundColor = 'var(--danger)';
                    alert(error.message);
                } finally {
                    setTimeout(() => {
                        this.innerHTML = originalContent;
                        this.style.backgroundColor = 'var(--primary)';
                        this.disabled = false;
                    }, 2000);
                }
            });
        });

        // Favorite button functionality
        document.querySelectorAll('.favorite-btn').forEach(button => {
            button.addEventListener('click', async function() {
                const itemId = this.dataset.itemId;
                const isFavorited = this.classList.contains('favorited');
                
                try {
                    const response = await fetch('toggle_favorite.php', {
                        method: 'POST',
                        credentials: 'include',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ 
                            item_id: itemId,
                            action: isFavorited ? 'remove' : 'add'
                        })
                    });

                    const result = await response.json();
                    
                    if (result.success) {
                        this.classList.toggle('favorited');
                        showNotification(result.message);
                    } else if (result.login_required) {
                        window.location.href = result.login_url;
                    } else {
                        throw new Error(result.message || 'Failed to update favorites');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showNotification(error.message, true);
                }
            });
        });

        function updateCartCount(count) {
            const cartBtn = document.querySelector('.floating-cart-btn');
            let countBadge = cartBtn.querySelector('.cart-count');
            if (!countBadge) {
                countBadge = document.createElement('span');
                countBadge.className = 'cart-count';
                cartBtn.appendChild(countBadge);
            }
            countBadge.textContent = count;
            countBadge.style.animation = 'bounce 0.5s';
            setTimeout(() => countBadge.style.animation = '', 500);
        }

        function showNotification(message, isError = false) {
            const notification = document.createElement('div');
            notification.className = `cart-notification ${isError ? 'error' : ''}`;
            notification.innerHTML = `<i class="fas fa-${isError ? 'times-circle' : 'check-circle'}"></i> ${message}`;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '1';
                notification.style.transform = 'translateY(0)';
            }, 10);

            setTimeout(() => {
                notification.style.opacity = '0';
                notification.style.transform = 'translateY(-20px)';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        const style = document.createElement('style');
        style.textContent = `
            @keyframes bounce {0%,100%{transform:scale(1);}50%{transform:scale(1.3);}}
            .cart-count {
                position:absolute;top:-5px;right:-5px;background:var(--danger-light);
                color:white;width:20px;height:20px;border-radius:50%;
                display:flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:bold;
            }
            .cart-notification {
                position:fixed;top:20px;right:20px;background:var(--success);color:white;
                padding:12px 20px;border-radius:var(--border-radius);box-shadow:var(--shadow-lg);
                z-index:2000;opacity:0;transform:translateY(-20px);transition:all 0.3s ease;
                display:flex;align-items:center;gap:8px;
            }
            .cart-notification.error {
                background: var(--danger);
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
