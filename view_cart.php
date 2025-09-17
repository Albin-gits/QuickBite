<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=view_cart.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "quickbite");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Get cart items with current prices
$stmt = $conn->prepare("
    SELECT c.cart_id, ci.*, fi.item_name, fi.image_path, fi.price as current_price
    FROM carts c
    JOIN cart_items ci ON c.cart_id = ci.cart_id
    JOIN food_items fi ON ci.item_id = fi.item_id
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate totals (NO TAX)
$subtotal = array_reduce($cart_items, fn($sum, $item) => $sum + ($item['price_at_addition'] * $item['quantity']), 0);
$total = $subtotal;

// Get user's loyalty points
$stmt = $conn->prepare("SELECT loyalty_points FROM users WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$current_points = $user_data['loyalty_points'] ?? 0;
$stmt->close();

// Store points in session
$_SESSION['current_points'] = $current_points;

// Define redemption options (discount only)
$redemption_options = [
    ['points' => 50, 'discount' => 5, 'label' => '50 points = ₹5 Off'],
    ['points' => 100, 'discount' => 10, 'label' => '100 points = ₹10 Off'],
    ['points' => 200, 'discount' => 25, 'label' => '200 points = ₹25 Off'],
    ['points' => 300, 'discount' => 40, 'label' => '300 points = ₹40 Off'],
    ['points' => 500, 'discount' => 75, 'label' => '500 points = ₹75 Off']
];

// Filter available options user can afford
$available_options = array_filter($redemption_options, fn($opt) => $opt['points'] <= $current_points);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - Your Cart</title>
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
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1.5rem;
        }
        
        h1 {
            color: var(--secondary);
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }
        
        .cart-items {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .cart-item {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            padding: 1.5rem;
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }
        
        .cart-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-details h3 {
            font-size: 1.1rem;
            color: var(--darker);
            margin-bottom: 0.5rem;
        }
        
        .item-details p {
            color: var(--gray);
            margin-bottom: 0.75rem;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 1rem 0;
        }
        
        .quantity-controls button {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            background-color: var(--primary);
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .quantity-controls button:hover {
            background-color: var(--primary-dark);
        }
        
        .quantity {
            min-width: 30px;
            text-align: center;
        }
        
        .instructions {
            font-size: 0.9rem;
            color: var(--gray);
            font-style: italic;
            margin: 0.5rem 0;
        }
        
        .breadcrumb {
            font-size: 1.2rem;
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
        
        .remove-item {
            background-color: var(--danger-light);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 0.9rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .remove-item:hover {
            background-color: var(--danger);
        }
        
        .cart-summary {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .cart-summary h2 {
            color: var(--secondary);
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .summary-row.total {
            font-weight: bold;
            font-size: 1.1rem;
            border-bottom: none;
            margin-top: 0.5rem;
        }
        
        .checkout-btn {
            width: 100%;
            padding: 1rem;
            background-color: var(--success);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-weight: 600;
            font-size: 1rem;
            margin-top: 1.5rem;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .checkout-btn:hover {
            background-color: var(--success-light);
        }
        
        .empty-cart {
            text-align: center;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            padding: 2rem;
        }
        
        .empty-cart i {
            font-size: 3rem;
            color: var(--gray-light);
            margin-bottom: 1rem;
        }
        
        .empty-cart h3 {
            color: var(--gray);
            margin-bottom: 0.5rem;
        }
        
        .empty-cart p {
            color: var(--gray);
            margin-bottom: 1.5rem;
        }
        
        .browse-btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color: var(--primary);
            color: white;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .browse-btn:hover {
            background-color: var(--primary-dark);
        }
        
        /* Points Redemption Styles */
        .points-redemption {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .points-redemption h2 {
            color: var(--secondary);
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .points-redemption h2 i {
            color: var(--primary);
        }
        
        .redemption-options {
            margin-top: 1rem;
        }
        
        .redemption-option {
            margin-bottom: 0.5rem;
            padding: 0.75rem;
            border: 1px solid var(--gray-light);
            border-radius: var(--border-radius);
            transition: var(--transition);
        }
        
        .redemption-option:hover {
            border-color: var(--primary);
            background-color: var(--lighter);
        }
        
        .redemption-option input[type="radio"] {
            margin-right: 0.5rem;
        }
        
        .redemption-option label {
            cursor: pointer;
            font-weight: 500;
        }
        
        .redemption-option input:checked + label {
            color: var(--primary);
            font-weight: bold;
        }
        
        /* Notification styles */
        .cart-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--success);
            color: white;
            padding: 12px 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            z-index: 2000;
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .cart-notification.error {
            background: var(--danger);
        }
        
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            
            .cart-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .cart-item img {
                width: 100%;
                height: 150px;
            }
        }
    </style>
    <script src="https://js.stripe.com/v3/"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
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
    
    <div class="container">
        <div class="breadcrumb">
            <a href="user_dashboard.php?page=menu">Menu</a>
            <span class="breadcrumb-separator">></span>
            <span>Cart</span>
        </div>
        
        <?php if (count($cart_items) > 0): ?>
            <div class="cart-items">
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item" data-unit-price="<?= $item['price_at_addition'] ?>">
                        <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['item_name']) ?>">
                        <div class="item-details">
                            <h3><?= htmlspecialchars($item['item_name']) ?></h3>
                            <p>Price: ₹<?= number_format($item['price_at_addition'], 2) ?></p>
                            <div class="quantity-controls">
                                <button class="decrease-qty" data-item-id="<?= $item['cart_item_id'] ?>">-</button>
                                <span class="quantity"><?= $item['quantity'] ?></span>
                                <button class="increase-qty" data-item-id="<?= $item['cart_item_id'] ?>">+</button>
                            </div>
                            <?php if (!empty($item['special_instructions'])): ?>
                                <p class="instructions">Special: <?= htmlspecialchars($item['special_instructions']) ?></p>
                            <?php endif; ?>
                            <button class="remove-item" data-item-id="<?= $item['cart_item_id'] ?>">
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Points Redemption Section -->
            <?php if (count($available_options) > 0): ?>
            <div class="points-redemption">
                <h2><i class="fas fa-gift"></i> Use Your Points</h2>
                <p>You have <strong><?= $current_points ?> points</strong> available</p>
                
                <div class="redemption-options">
                    <?php foreach ($available_options as $option): ?>
                        <div class="redemption-option" data-points="<?= $option['points'] ?>" data-discount="<?= $option['discount'] ?>">
                            <input type="radio" name="points_redemption" 
       id="points_<?= $option['points'] ?>" 
       value="<?= $option['points'] ?>">
<label for="points_<?= $option['points'] ?>">
    <?= $option['label'] ?>
</label>
                        </div>
                    <?php endforeach; ?>
                    <div class="redemption-option">
                        <input type="radio" name="points_redemption" id="points_none" value="0" checked>
<label for="points_none">Don't use points</label>
                    </div>
                </div>
            </div>
            <?php elseif (count($cart_items) > 0): ?>
            <div class="points-redemption">
                <p>You have <strong><?= $current_points ?> points</strong>. Save more to redeem rewards!</p>
            </div>
            <?php endif; ?>
            
            <div class="cart-summary">
                <h2>Order Summary</h2>
                
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span id="subtotal">₹<?= number_format($subtotal, 2) ?></span>
                </div>
                
                <!-- Points Discount Row (initially hidden) -->
                <div class="summary-row points-discount" style="display: none;">
                    <span>Points Discount:</span>
                    <span id="points-discount-amount" style="color: var(--success);">-₹0.00</span>
                </div>
                
                <div class="summary-row total">
                    <span>Total:</span>
                    <span id="total">₹<?= number_format($total, 2) ?></span>
                </div>
                
                <button class="checkout-btn">Proceed to Checkout</button>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Your cart is empty</h3>
                <p>Browse our menu to add delicious items to your cart</p>
                <a href="user_dashboard.php?page=menu" class="browse-btn">Browse Menu</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Global variables for points redemption
        let selectedPoints = 0;
        let pointsDiscount = 0;

        // Update cart summary with NO tax
        const updateCartSummary = () => {
            let subtotal = 0;
            
            document.querySelectorAll('.cart-item').forEach(item => {
                const price = parseFloat(item.dataset.unitPrice);
                const quantity = parseInt(item.querySelector('.quantity').textContent);
                subtotal += price * quantity;
            });
            
            document.getElementById('subtotal').textContent = '₹' + subtotal.toFixed(2);
            
            // Recalculate total with points discount
            const newTotal = Math.max(0, subtotal - pointsDiscount);
            document.getElementById('total').textContent = '₹' + newTotal.toFixed(2);
        };

        const showNotification = (message, isError = false) => {
            const notification = document.createElement('div');
            notification.className = `cart-notification ${isError ? 'error' : ''}`;
            notification.innerHTML = `<i class="fas fa-${isError ? 'times-circle' : 'check-circle'}"></i> ${message}`;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.opacity = '1';
                setTimeout(() => {
                    notification.style.opacity = '0';
                    setTimeout(() => notification.remove(), 300);
                }, 2500);
            }, 10);
        };

        // Points redemption functionality
        const updatePointsRedemption = () => {
            const selectedOption = document.querySelector('input[name="points_redemption"]:checked');
            const pointsRow = document.querySelector('.points-discount');
            const discountAmount = document.getElementById('points-discount-amount');
            
            if (selectedOption && selectedOption.id !== 'points_none') {
    selectedPoints = parseInt(selectedOption.value);
    const option = selectedOption.closest('.redemption-option');
    pointsDiscount = parseInt(option.dataset.discount);
    
    pointsRow.style.display = 'flex';
    discountAmount.textContent = '-₹' + pointsDiscount.toFixed(2);
} else {
    selectedPoints = 0;
    pointsDiscount = 0;
    pointsRow.style.display = 'none';
    discountAmount.textContent = '-₹0.00';
}

            
            // Update the cart summary with new totals
            updateCartSummary();
        };

        // Quantity change handler
        const handleQuantityChange = async (button) => {
            const cartItemId = button.dataset.itemId;
            const isIncrease = button.classList.contains('increase-qty');
            const quantityElement = button.parentElement.querySelector('.quantity');
            
            button.disabled = true;
            
            try {
                const response = await fetch('update_cart_item.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        cart_item_id: cartItemId, 
                        action: isIncrease ? 'increase' : 'decrease' 
                    })
                });
                
                const result = await response.json();
                
                if (!result.success) throw new Error(result.message || 'Update failed');
                
                quantityElement.textContent = result.new_quantity;
                
                if (result.new_quantity <= 0) {
                    button.closest('.cart-item').remove();
                    showNotification('Item removed');
                }
                
                updateCartSummary();
            } catch (error) {
                console.error('Error:', error);
                showNotification(error.message, true);
            } finally {
                button.disabled = false;
            }
        };

        // Remove item handler
        const handleRemoveItem = async (button) => {
            if (!confirm('Remove this item from cart?')) return;
            
            const cartItemId = button.dataset.itemId;
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Removing...';
            
            try {
                const response = await fetch('remove_cart_item.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ cart_item_id: cartItemId })
                });
                
                const result = await response.json();
                
                if (!result.success) throw new Error(result.message || 'Removal failed');
                
                button.closest('.cart-item').remove();
                showNotification('Item removed');
                updateCartSummary();
            } catch (error) {
                console.error('Error:', error);
                showNotification(error.message, true);
            } finally {
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-trash"></i> Remove';
            }
        };

        // Checkout handler with points data
        document.querySelector('.checkout-btn')?.addEventListener('click', () => {
            const checkoutBtn = document.querySelector('.checkout-btn');
            checkoutBtn.disabled = true;
            checkoutBtn.textContent = 'Processing...';
            
            // Include points data in the request
            fetch("create_checkout_session.php", { 
                method: "POST",
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    points_used: selectedPoints,
                    points_discount: pointsDiscount
                })
            })
            .then(response => response.json())
            .then(session => {
                if (session.error) {
                    throw new Error(session.error);
                }
                
                var stripe = Stripe("pk_test_51RzA7SHKKc5ju4yLoKabz4zKzLqXLzdJlOjZxyBXho0WtH1ibl23s4T99CWpEDKfxHzEUiMGsCDMreiwFvTCo9zy00RtsjJ6YV");
                return stripe.redirectToCheckout({ sessionId: session.id });
            })
            .then(result => {
                if (result.error) {
                    showNotification(result.error.message, true);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification(error.message, true);
            })
            .finally(() => {
                checkoutBtn.disabled = false;
                checkoutBtn.textContent = 'Proceed to Checkout';
            });
        });

        // Event Listeners
        document.querySelectorAll('.quantity-controls button').forEach(button => {
            button.addEventListener('click', () => handleQuantityChange(button));
        });

        document.querySelectorAll('.remove-item').forEach(button => {
            button.addEventListener('click', () => handleRemoveItem(button));
        });

        // Points redemption option change listeners
        document.querySelectorAll('input[name="points_redemption"]').forEach(radio => {
            radio.addEventListener('change', updatePointsRedemption);
        });

        // Initialize cart summary
        updateCartSummary();
    </script>
</body>
</html>