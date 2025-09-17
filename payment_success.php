<?php
session_start();

// Verify the payment was successful - in a real app, verify with Stripe API
$session_id = $_GET['session_id'] ?? '';

// Database connection
$conn = new mysqli("localhost", "root", "", "quickbite");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$order_id = null;
$order_total = 0;
$order_subtotal = 0;
$order_date = date('F j, Y, g:i a');
$token_number = null;
$order_items = [];
$points_earned = 0;
$points_used = $_SESSION['points_used'] ?? 0;
$points_discount = $_SESSION['points_discount'] ?? 0;
$milestone_bonus = 0;
$milestone_message = '';

if (isset($_SESSION['user_id'])) {
    // 1. Get cart items and calculate total
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("
        SELECT ci.*, fi.item_name, fi.price as current_price
        FROM carts c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        JOIN food_items fi ON ci.item_id = fi.item_id
        WHERE c.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    // Calculate total amount (use subtotal from session if points were used)
    $order_subtotal = $_SESSION['cart_subtotal'] ?? array_reduce($cart_items, function($sum, $item) {
        return $sum + ($item['price_at_addition'] * $item['quantity']);
    }, 0);
    
    $order_total = $_SESSION['cart_total'] ?? $order_subtotal;
    
    // Generate unique token number (format: QB-XXXX)
    $token_number = 'QB-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Ensure token is unique
    $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE token_number = ?");
    $stmt->bind_param("s", $token_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_row()[0];
    $stmt->close();
    
    // If token exists, generate a new one
    while ($count > 0) {
        $token_number = 'QB-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE token_number = ?");
        $stmt->bind_param("s", $token_number);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_row()[0];
        $stmt->close();
    }
    
    // 2. Create the order in database (store original subtotal)
    $stmt = $conn->prepare("
        INSERT INTO orders (user_id, total_amount, order_status, payment_status, stripe_session_id, token_number)
        VALUES (?, ?, 'pending', 'paid', ?, ?)
    ");
    $stmt->bind_param("idss", $user_id, $order_total, $session_id, $token_number);
    $stmt->execute();
    $order_id = $conn->insert_id;
    $stmt->close();
    
    // 3. Add order items
    if ($order_id && count($cart_items) > 0) {
        $stmt = $conn->prepare("
            INSERT INTO order_items (order_id, item_id, quantity, price)
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($cart_items as $item) {
            $stmt->bind_param("iiid", $order_id, $item['item_id'], $item['quantity'], $item['price_at_addition']);
            $stmt->execute();
            
            // Store order items for display
            $order_items[] = [
                'item_name' => $item['item_name'],
                'quantity' => $item['quantity'],
                'price' => $item['price_at_addition'],
                'subtotal' => $item['price_at_addition'] * $item['quantity']
            ];
        }
        $stmt->close();
    }
    
    // 4. LOYALTY POINTS: Calculate points earned (1 point per ₹10 spent on ORIGINAL amount)
    $points_earned = floor($order_subtotal / 10);
    
    // 5. LOYALTY POINTS: Get current points balance before this order
    $stmt = $conn->prepare("SELECT loyalty_points FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc();
    $current_points_before = $user_data['loyalty_points'] ?? 0;
    $stmt->close();
    
    // 6. LOYALTY POINTS: Check for milestone achievements
    $new_total_points = $current_points_before + $points_earned - $points_used;
    $points_before_order = $new_total_points - $points_earned + $points_used;
    
    // Check each hundred milestone
    for ($milestone = 100; $milestone <= 500; $milestone += 100) {
        // Check if user crossed this milestone with this order
        if ($points_before_order < $milestone && $new_total_points >= $milestone) {
            $bonus = $milestone / 10; // 10% of milestone
            $milestone_bonus += $bonus;
            $milestone_message = "Reached {$milestone} points! +{$bonus} bonus points!";
            
            // Record the bonus transaction
            $stmt = $conn->prepare("
                INSERT INTO points_transactions (user_id, order_id, points_value, transaction_type, description)
                VALUES (?, ?, ?, 'earned', ?)
            ");
            $stmt->bind_param("iiis", $user_id, $order_id, $bonus, $milestone_message);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    // 7. LOYALTY POINTS: Update user's points balance
    $total_points_change = $points_earned + $milestone_bonus - $points_used;
    
    if ($total_points_change != 0) {
        $stmt = $conn->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE user_id = ?");
        $stmt->bind_param("ii", $total_points_change, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    
    // 8. LOYALTY POINTS: Record points transactions
    
    // Record points earned from order
    if ($points_earned > 0) {
        $stmt = $conn->prepare("
            INSERT INTO points_transactions (user_id, order_id, points_value, transaction_type, description)
            VALUES (?, ?, ?, 'earned', ?)
        ");
        $description = "Order #" . $order_id;
        $stmt->bind_param("iiis", $user_id, $order_id, $points_earned, $description);
        $stmt->execute();
        $stmt->close();
    }
    
    // Record points redeemed
    if ($points_used > 0) {
        $stmt = $conn->prepare("
            INSERT INTO points_transactions (user_id, order_id, points_value, transaction_type, description)
            VALUES (?, ?, ?, 'redeemed', ?)
        ");
        $redemption_desc = "Redeemed for ₹" . $points_discount . " off order #" . $order_id;
        $points_used_negative = -$points_used;
        $stmt->bind_param("iiis", $user_id, $order_id, $points_used_negative, $redemption_desc);
        $stmt->execute();
        $stmt->close();
    }
    
    // 9. Clear the cart
    $stmt = $conn->prepare("SELECT cart_id FROM carts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_result = $stmt->get_result();
    
    if ($cart_result->num_rows > 0) {
        $cart = $cart_result->fetch_assoc();
        $cart_id = $cart['cart_id'];
        
        // Clear cart items
        $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
        $stmt->bind_param("i", $cart_id);
        $stmt->execute();
    }
    $stmt->close();
    
    // Clear session data
    unset($_SESSION['cart_total']);
    unset($_SESSION['cart_subtotal']);
    unset($_SESSION['points_used']);
    unset($_SESSION['points_discount']);
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - QuickBite</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        header {
            background-color: var(--white);
            box-shadow: var(--shadow-md);
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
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
            max-width: 800px;
            margin: 2rem auto;
            padding: 1.5rem;
            flex: 1;
        }
        
        .success-card {
            background-color: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 2.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background-color: var(--success-light);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            animation: scaleIn 0.5s ease-out;
        }
        
        @keyframes scaleIn {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        
        .success-card h1 {
            color: var(--success);
            margin-bottom: 1rem;
            font-size: 2.2rem;
        }
        
        .success-card p {
            color: var(--gray);
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
        }
        
        .order-details {
            background-color: var(--lighter);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin: 2rem 0;
            text-align: left;
        }
        
        .order-details h3 {
            color: var(--secondary);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary-light);
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: var(--gray);
        }
        
        .detail-value {
            font-weight: 500;
            color: var(--darker);
        }
        
        .points-earned {
            color: var(--success);
            font-weight: bold;
        }
        
        .points-redeemed {
            color: var(--danger);
            font-weight: bold;
        }
        
        .milestone-alert {
            background: linear-gradient(135deg, #FF8C42, #FF6B21);
            color: white;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            text-align: center;
        }
        
        .milestone-alert i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .total-row {
            font-weight: bold;
            font-size: 1.1rem;
            color: var(--secondary);
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 2px solid var(--primary-light);
        }
        
        /* Order items table styles */
        .order-items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.5rem 0;
        }
        
        .order-items-table th {
            background-color: var(--primary-light);
            color: var(--darker);
            padding: 0.75rem;
            text-align: left;
        }
        
        .order-items-table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .order-items-table tr:last-child td {
            border-bottom: none;
        }
        
        .item-name {
            text-align: left;
            font-weight: 500;
        }
        
        .item-quantity, .item-price, .item-subtotal {
            text-align: right;
        }
        
        .order-summary {
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 2px solid var(--primary-light);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
        }
        
        .summary-total {
            font-weight: bold;
            font-size: 1.2rem;
            color: var(--secondary);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            color: var(--white);
        }
        
        .btn-secondary:hover {
            background-color: var(--secondary-light);
        }
        
        /* NEW: Feedback button styles */
        .feedback-btn {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(106, 17, 203, 0.3);
            text-decoration: none;
            margin-top: 1rem;
        }
        
        .feedback-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(106, 17, 203, 0.4);
        }
        
        .feedback-btn i {
            margin-right: 8px;
        }
        
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background-color: var(--primary);
            opacity: 0.7;
            animation: confetti-fall 5s linear infinite;
        }
        
        @keyframes confetti-fall {
            0% {
                transform: translateY(-100px) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(500px) rotate(360deg);
                opacity: 0;
            }
        }
        
        footer {
            background-color: var(--white);
            padding: 1.5rem;
            text-align: center;
            margin-top: auto;
            border-top: 1px solid var(--gray-light);
        }
        
        footer p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
                margin: 1rem auto;
            }
            
            .success-card {
                padding: 1.5rem;
            }
            
            .order-items-table {
                font-size: 0.9rem;
            }
            
            .order-items-table th, 
            .order-items-table td {
                padding: 0.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .feedback-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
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
        <div class="success-card">
            <!-- Confetti animation elements -->
            <div class="confetti" style="left: 10%; animation-delay: 0s;"></div>
            <div class="confetti" style="left: 20%; animation-delay: 1s;"></div>
            <div class="confetti" style="left: 30%; animation-delay: 2s;"></div>
            <div class="confetti" style="left: 40%; animation-delay: 3s;"></div>
            <div class="confetti" style="left: 50%; animation-delay: 4s;"></div>
            <div class="confetti" style="left: 60%; animation-delay: 0.5s;"></div>
            <div class="confetti" style="left: 70%; animation-delay: 1.5s;"></div>
            <div class="confetti" style="left: 80%; animation-delay: 2.5s;"></div>
            <div class="confetti" style="left: 90%; animation-delay: 3.5s;"></div>
            
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            
            <h1>Payment Successful!</h1>
            <p>Thank you for your order. Your food will be prepared shortly.</p>
            
            <!-- Milestone Achievement Notification -->
            <?php if (!empty($milestone_message) && $milestone_bonus > 0): ?>
            <div class="milestone-alert">
                <i class="fas fa-trophy"></i>
                <h3>🎉 Milestone Achieved! 🎉</h3>
                <p style="margin: 0; font-weight: bold;"><?php echo $milestone_message; ?></p>
            </div>
            <?php endif; ?>
            
            <div class="order-details">
                <h3>Order Details</h3>
                
                <div class="detail-row">
                    <span class="detail-label">Order ID:</span>
                    <span class="detail-value">#<?php echo isset($order_id) ? $order_id : 'N/A'; ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Token Number:</span>
                    <span class="detail-value" style="font-weight: bold; color: var(--primary);"><?php echo isset($token_number) ? $token_number : 'N/A'; ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Order Date:</span>
                    <span class="detail-value"><?php echo isset($order_date) ? $order_date : 'N/A'; ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Payment Method:</span>
                    <span class="detail-value">Credit Card (Stripe)</span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Payment Status:</span>
                    <span class="detail-value" style="color: var(--success);">Completed</span>
                </div>
                
                <!-- Points Information -->
                <?php if ($points_used > 0): ?>
                <div class="detail-row">
                    <span class="detail-label">Points Redeemed:</span>
                    <span class="detail-value points-redeemed">-<?php echo $points_used; ?> points</span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Points Discount:</span>
                    <span class="detail-value" style="color: var(--success);">-₹<?php echo number_format($points_discount, 2); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($points_earned > 0): ?>
                <div class="detail-row">
                    <span class="detail-label">Points Earned:</span>
                    <span class="detail-value points-earned">+<?php echo $points_earned; ?> points</span>
                </div>
                <?php endif; ?>
                
                <?php if ($milestone_bonus > 0): ?>
                <div class="detail-row">
                    <span class="detail-label">Milestone Bonus:</span>
                    <span class="detail-value points-earned">+<?php echo $milestone_bonus; ?> points</span>
                </div>
                <?php endif; ?>
                
                <?php if ($points_earned > 0 || $points_used > 0 || $milestone_bonus > 0): ?>
                <div class="detail-row total-row">
                    <span class="detail-label">Net Points Change:</span>
                    <span class="detail-value" style="color: var(--primary); font-weight: bold;">
                        <?php 
                        $net_points = $points_earned + $milestone_bonus - $points_used;
                        echo ($net_points >= 0 ? '+' : '') . $net_points . ' points';
                        ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Order Items Table -->
            <div class="order-items">
                <h3>Order Summary</h3>
                <table class="order-items-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="item-quantity">Qty</th>
                            <th class="item-price">Price</th>
                            <th class="item-subtotal">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($order_items) && count($order_items) > 0): ?>
                            <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td class="item-quantity"><?php echo $item['quantity']; ?></td>
                                <td class="item-price">₹<?php echo number_format($item['price'], 2); ?></td>
                                <td class="item-subtotal">₹<?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">No items in this order</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <div class="order-summary">
                    <?php if ($points_discount > 0): ?>
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>₹<?php echo number_format($order_subtotal, 2); ?></span>
                    </div>
                    
                    <div class="summary-row" style="color: var(--success);">
                        <span>Points Discount:</span>
                        <span>-₹<?php echo number_format($points_discount, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row summary-total">
                        <span>Total Amount:</span>
                        <span>₹<?php echo number_format($order_total, 2); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="token-notice" style="background-color: var(--primary-light); color: var(--darker); padding: 1rem; border-radius: var(--border-radius); margin: 1.5rem 0;">
                <i class="fas fa-info-circle"></i> Please remember your token number (<strong><?php echo isset($token_number) ? $token_number : 'N/A'; ?></strong>) to collect your order.
            </div>
            
            <p>You can also view your order history in your dashboard.</p>
            
            <div class="action-buttons">
                <a href="user_dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Back to Dashboard
                </a>
                <a href="user_dashboard.php?page=orders" class="btn btn-secondary">
                    <i class="fas fa-history"></i> View Order History
                </a>
            </div>
            
            <!-- NEW: Feedback button -->
            <a href="feedback.php" class="feedback-btn">
                <i class="fas fa-comment-dots"></i> Give Feedback
            </a>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2023 QuickBite. All rights reserved.</p>
    </footer>
</body>
</html>