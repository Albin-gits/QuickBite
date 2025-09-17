<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "quickbite");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_GET['order_id'])) {
    die("Invalid request");
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Fetch order details
$stmt = $conn->prepare("
    SELECT 
        o.order_id,
        o.token_number,
        o.order_date,
        o.total_amount,
        o.order_status,
        o.payment_status,
        o.stripe_session_id
    FROM orders o
    WHERE o.order_id = ? AND o.user_id = ?
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found");
}

// Fetch order items
$stmt = $conn->prepare("
    SELECT fi.item_name, oi.quantity, oi.price
    FROM order_items oi
    JOIN food_items fi ON oi.item_id = fi.item_id
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();
$order_items = $items_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch loyalty points transactions for this order
$stmt = $conn->prepare("
    SELECT 
        points_value,
        transaction_type,
        description,
        created_at
    FROM points_transactions 
    WHERE order_id = ? AND user_id = ?
    ORDER BY created_at
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$points_result = $stmt->get_result();
$points_transactions = $points_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate points summary
$points_earned = 0;
$points_redeemed = 0;
$points_bonus = 0;

foreach ($points_transactions as $transaction) {
    if ($transaction['transaction_type'] === 'earned') {
        if (strpos($transaction['description'], 'bonus') !== false) {
            $points_bonus += $transaction['points_value'];
        } else {
            $points_earned += $transaction['points_value'];
        }
    } else if ($transaction['transaction_type'] === 'redeemed') {
        $points_redeemed += abs($transaction['points_value']);
    }
}

$net_points_change = $points_earned + $points_bonus - $points_redeemed;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt - QuickBite</title>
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
        .points-bonus {
            color: var(--warning);
            font-weight: bold;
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
        .token-notice {
            background-color: var(--primary-light);
            color: var(--darker);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin: 1.5rem 0;
        }
        .token-notice strong {
            color: var(--primary);
        }
        
        /* Points transactions table */
        .points-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.5rem 0;
        }
        .points-table th {
            background-color: var(--secondary-light);
            color: var(--white);
            padding: 0.75rem;
            text-align: left;
        }
        .points-table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--gray-light);
        }
        .points-table tr:last-child td {
            border-bottom: none;
        }
        .points-positive {
            color: var(--success);
            font-weight: bold;
        }
        .points-negative {
            color: var(--danger);
            font-weight: bold;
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
            .order-items-table, .points-table {
                font-size: 0.9rem;
            }
            .order-items-table th, 
            .order-items-table td,
            .points-table th,
            .points-table td {
                padding: 0.5rem;
            }
            .action-buttons {
                flex-direction: column;
            }
            .btn {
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
            <div class="success-icon">
                <i class="fas fa-receipt"></i>
            </div>
            <h1>Order Receipt</h1>
            <p>Thank you for your order. Your food will be prepared shortly.</p>
            
            <div class="order-details">
                <h3>Order Details</h3>
                <div class="detail-row">
                    <span class="detail-label">Order ID:</span>
                    <span class="detail-value">#<?php echo $order['order_id']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Token Number:</span>
                    <span class="detail-value" style="font-weight: bold; color: var(--primary);"><?php echo $order['token_number'] ?? 'N/A'; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Order Date:</span>
                    <span class="detail-value"><?php echo date("F j, Y, g:i a", strtotime($order['order_date'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Payment Method:</span>
                    <span class="detail-value">Credit Card (Stripe)</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Payment Status:</span>
                    <span class="detail-value" style="color: var(--success);">Paid</span>
                </div>
                
                <!-- Loyalty Points Summary -->
                <?php if ($points_earned > 0 || $points_redeemed > 0 || $points_bonus > 0): ?>
                <div class="detail-row total-row">
                    <span class="detail-label">Loyalty Points Summary:</span>
                    <span class="detail-value"></span>
                </div>
                
                <?php if ($points_earned > 0): ?>
                <div class="detail-row">
                    <span class="detail-label">Points Earned:</span>
                    <span class="detail-value points-earned">+<?php echo $points_earned; ?> points</span>
                </div>
                <?php endif; ?>
                
                <?php if ($points_bonus > 0): ?>
                <div class="detail-row">
                    <span class="detail-label">Bonus Points:</span>
                    <span class="detail-value points-bonus">+<?php echo $points_bonus; ?> points</span>
                </div>
                <?php endif; ?>
                
                <?php if ($points_redeemed > 0): ?>
                <div class="detail-row">
                    <span class="detail-label">Points Redeemed:</span>
                    <span class="detail-value points-redeemed">-<?php echo $points_redeemed; ?> points</span>
                </div>
                <?php endif; ?>
                
                <div class="detail-row total-row">
                    <span class="detail-label">Net Points Change:</span>
                    <span class="detail-value" style="color: var(--primary); font-weight: bold;">
                        <?php echo ($net_points_change >= 0 ? '+' : '') . $net_points_change; ?> points
                    </span>
                </div>
                <?php endif; ?>
            </div>
            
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
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td class="item-quantity"><?php echo $item['quantity']; ?></td>
                            <td class="item-price">₹<?php echo number_format($item['price'], 2); ?></td>
                            <td class="item-subtotal">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="order-summary">
                    <div class="summary-row summary-total">
                        <span>Total Amount:</span>
                        <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Points Transactions Details -->
            <?php if (!empty($points_transactions)): ?>
            <div class="order-details">
                <h3><i class="fas fa-coins"></i> Points Transactions</h3>
                <table class="points-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Description</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($points_transactions as $transaction): ?>
                        <tr>
                            <td><?php echo date("M j, g:i a", strtotime($transaction['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($transaction['description']); ?></td>
                            <td class="<?php echo $transaction['points_value'] >= 0 ? 'points-positive' : 'points-negative'; ?>">
                                <?php echo ($transaction['points_value'] >= 0 ? '+' : '') . $transaction['points_value']; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <div class="token-notice">
                <i class="fas fa-info-circle"></i> Please remember your token number (<strong style="color: #212529;"><?php echo $order['token_number'] ?? 'N/A'; ?></strong>) to collect your order.
            </div>
            
            <div class="action-buttons">
                <a href="user_dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Back to Dashboard
                </a>
                <a href="user_dashboard.php?page=orders" class="btn btn-secondary">
                    <i class="fas fa-history"></i> View Order History
                </a>
            </div>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2023 QuickBite. All rights reserved.</p>
    </footer>
</body>
</html>