<?php
session_start();

// Verify staff authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "quickbite");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure current_orders is always defined
$current_orders = [];

// Initialize variables to avoid undefined warnings
$search_token = '';
$success_message = '';
$error_message = '';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $new_status = isset($_POST['new_status']) ? trim($_POST['new_status']) : '';

    // Basic validation of status
    $allowed_statuses = ['pending', 'preparing', 'ready', 'delivered'];
    if ($order_id > 0 && in_array($new_status, $allowed_statuses, true)) {
        $stmt_update = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
        if ($stmt_update) {
            $stmt_update->bind_param("si", $new_status, $order_id);

            if ($stmt_update->execute()) {
                $success_message = "Order #QB{$order_id} status updated to {$new_status}";
            } else {
                $error_message = "Failed to update order status";
            }
            $stmt_update->close();
        } else {
            $error_message = "Failed to prepare update statement: " . $conn->error;
        }
    } else {
        $error_message = "Invalid order id or status.";
    }
}

// Check if a search token was provided
$search_token = isset($_GET['search_token']) ? trim($_GET['search_token']) : '';
$search_placeholder = $search_token ? $search_token : 'Enter token number...';

// Build the SQL query with optional search
$sql = "
    SELECT 
        o.order_id, 
        o.user_id,
        o.order_date, 
        o.total_amount, 
        o.order_status,
        o.token_number,
        u.username as customer_name,
        GROUP_CONCAT(CONCAT(fi.item_name, ' (x', oi.quantity, ')') SEPARATOR ', ') as items_with_quantities
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN food_items fi ON oi.item_id = fi.item_id
    WHERE o.order_status IN ('pending', 'preparing', 'ready')
";

// Add search condition if a token was provided
if (!empty($search_token)) {
    $sql .= " AND o.token_number = ?";
}

$sql .= "
    GROUP BY o.order_id
    ORDER BY 
        CASE o.order_status
            WHEN 'pending' THEN 1
            WHEN 'preparing' THEN 2
            WHEN 'ready' THEN 3
        END,
        o.order_date DESC
";

$stmt = $conn->prepare($sql);

if ($stmt) {
    // Bind parameter if searching
    if (!empty($search_token)) {
        $stmt->bind_param("s", $search_token);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $current_orders[] = $row;
    }

    $stmt->close();
} else {
    // helpful debug message (optional)
    $error_message = "Failed to prepare select statement: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Current Orders - Staff Dashboard</title>
    <style>
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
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
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
            gap: 15px;
        }
        
        .header h1 {
            color: var(--secondary);
            font-size: 1.8rem;
        }
        
        .nav-links {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .nav-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            padding: 5px 0;
        }
        
        .nav-links a.active {
            border-bottom: 2px solid var(--primary);
        }
        
        .alert {
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .search-container {
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }
        
        .search-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        
        .search-input {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            min-width: 200px;
            flex-grow: 1;
        }
        
        .btn {
            padding: 10px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            text-align: center;
            display: inline-block;
        }
        
        .btn-sm {
            padding: 8px 12px;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #e67e3b;
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #253446;
        }
        
        .btn-success {
            background-color: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background-color: #218838;
        }
        
        .btn-warning {
            background-color: var(--warning);
            color: #212529;
        }
        
        .btn-warning:hover {
            background-color: #e0a800;
        }
        
        .table-container {
            width: 100%;
            overflow-x: auto;
            margin-bottom: 20px;
            background-color: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-radius: 5px;
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        
        .orders-table th, .orders-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .orders-table th {
            background-color: #f8f9fa;
            font-weight: 500;
            color: var(--secondary);
            position: sticky;
            top: 0;
        }
        
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            min-width: 90px;
            text-align: center;
        }
        
        .status.pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status.preparing {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .status.ready {
            background-color: #d4edda;
            color: #155724;
        }
        
        .action-form {
            display: inline-block;
            margin-right: 5px;
        }
        
        .no-orders {
            text-align: center;
            padding: 40px;
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .no-orders p {
            margin-bottom: 15px;
            color: #666;
        }
        
        .token-number {
            font-weight: bold;
            font-size: 1.1rem;
            color: var(--primary);
            background-color: #FFF5EB;
            padding: 8px 12px;
            border-radius: 5px;
            display: inline-block;
            text-align: center;
            min-width: 80px;
        }
        
        .items-list {
            line-height: 1.5;
        }
        
        .search-info {
            font-size: 0.9rem;
            color: #666;
        }
        
        .highlight {
            background-color: #fff3cd;
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--secondary);
            cursor: pointer;
        }
        
        /* Responsive styles */
        @media (max-width: 1200px) {
            .container {
                padding: 15px;
            }
            
            .orders-table th, 
            .orders-table td {
                padding: 10px 12px;
            }
        }
        
        @media (max-width: 992px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .nav-links {
                width: 100%;
                margin-top: 10px;
                padding-top: 10px;
                border-top: 1px solid #eee;
            }
            
            .search-container {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .search-form {
                width: 100%;
            }
            
            .search-input {
                width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .header h1 {
                font-size: 1.5rem;
            }
            
            .orders-table th, 
            .orders-table td {
                padding: 8px 10px;
                font-size: 0.9rem;
            }
            
            .btn {
                padding: 8px 12px;
                font-size: 0.9rem;
            }
            
            .token-number {
                font-size: 1rem;
                padding: 6px 10px;
            }
            
            .status {
                min-width: 80px;
                font-size: 0.75rem;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                padding: 10px;
            }
            
            .header {
                flex-direction: row;
                align-items: center;
            }
            
            .header h1 {
                font-size: 1.3rem;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .nav-links {
                display: none;
                position: absolute;
                top: 70px;
                left: 0;
                right: 0;
                background-color: white;
                box-shadow: 0 4px 10px rgba(0,0,0,0.1);
                padding: 15px;
                z-index: 100;
                flex-direction: column;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .orders-table th, 
            .orders-table td {
                padding: 6px 8px;
                font-size: 0.85rem;
            }
            
            .btn {
                width: 100%;
                margin-bottom: 5px;
            }
            
            .action-form {
                display: block;
                margin-right: 0;
                margin-bottom: 5px;
            }
            
            .token-number {
                font-size: 0.9rem;
                padding: 4px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Current Orders</h1>
            
        </div>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="search-container">
            <form method="GET" action="staff_orders.php" class="search-form">
                <input 
                    type="text" 
                    name="search_token" 
                    class="search-input" 
                    placeholder="<?php echo htmlspecialchars($search_placeholder); ?>"
                    value="<?php echo htmlspecialchars($search_token); ?>"
                >
                <button type="submit" class="btn btn-primary">Search Token</button>
                <?php if (!empty($search_token)): ?>
                    <a href="staff_orders.php" class="btn btn-secondary">Clear Search</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (!empty($search_token)): ?>
            <p class="search-info">
                <?php 
                $order_count = count($current_orders);
                echo "Showing " . $order_count . " order" . ($order_count !== 1 ? 's' : '') . " for token #" . htmlspecialchars($search_token);
                ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($current_orders)): ?>
            <div class="table-container">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items (Quantity)</th>
                            <th>Time</th>
                            <th>Token #</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($current_orders as $order): ?>
                            <tr <?php echo (!empty($search_token) && $order['token_number'] == $search_token) ? 'class="highlight"' : ''; ?>>
                                <td>#QB<?php echo htmlspecialchars($order['order_id']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td class="items-list"><?php echo htmlspecialchars($order['items_with_quantities']); ?></td>
                                <td><?php echo date("h:i A", strtotime($order['order_date'])); ?></td>
                                <td>
                                    <?php if ($order['token_number']): ?>
                                        <span class="token-number">#<?php echo htmlspecialchars($order['token_number']); ?></span>
                                    <?php else: ?>
                                        <span>N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status <?php echo htmlspecialchars($order['order_status']); ?>">
                                        <?php echo ucfirst(htmlspecialchars($order['order_status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($order['order_status'] === 'pending'): ?>
                                        <form class="action-form" method="POST">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
                                            <input type="hidden" name="new_status" value="preparing">
                                            <button type="submit" name="update_status" class="btn btn-primary btn-sm">Start Preparing</button>
                                        </form>
                                    <?php elseif ($order['order_status'] === 'preparing'): ?>
                                        <form class="action-form" method="POST">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
                                            <input type="hidden" name="new_status" value="ready">
                                            <button type="submit" name="update_status" class="btn btn-success btn-sm">Mark as Ready</button>
                                        </form>
                                    <?php elseif ($order['order_status'] === 'ready'): ?>
                                        <form class="action-form" method="POST">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
                                            <input type="hidden" name="new_status" value="delivered">
                                            <button type="submit" name="update_status" class="btn btn-warning btn-sm">Mark as Delivered</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <p>
                    <?php if (!empty($search_token)): ?>
                        No orders found for token #<?php echo htmlspecialchars($search_token); ?>
                    <?php else: ?>
                        No current orders to display
                    <?php endif; ?>
                </p>
                <p>All orders have been processed or there are no new orders.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Auto-hide success messages after 2 seconds
        setTimeout(function() {
            var alert = document.querySelector('.alert-success');
            if(alert) alert.style.display = 'none';
        }, 2000);
        
        // Toggle mobile menu
        function toggleMenu() {
            var navLinks = document.getElementById('navLinks');
            navLinks.classList.toggle('active');
        }
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            var navLinks = document.getElementById('navLinks');
            var menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (!navLinks.contains(event.target) && !menuBtn.contains(event.target)) {
                navLinks.classList.remove('active');
            }
        });
    </script>
</body>
</html>