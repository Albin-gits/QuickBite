<?php
session_start();

// Verify admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "quickbite");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$orders = [];
$success_message = '';
$error_message = '';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $new_status = isset($_POST['new_status']) ? trim($_POST['new_status']) : '';

    // Basic validation of status
    $allowed_statuses = ['pending', 'preparing', 'ready', 'delivered', 'cancelled'];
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

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// Build the SQL query with filters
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
    WHERE 1=1
";

// Add status filter condition
if ($status_filter !== 'all') {
    $sql .= " AND o.order_status = ?";
}

// Add date filter condition
if (!empty($date_filter)) {
    $sql .= " AND DATE(o.order_date) = ?";
}

$sql .= "
    GROUP BY o.order_id
    ORDER BY o.order_date DESC
";

$stmt = $conn->prepare($sql);

if ($stmt) {
    // Bind parameters if filtering
    if ($status_filter !== 'all' && !empty($date_filter)) {
        $stmt->bind_param("ss", $status_filter, $date_filter);
    } elseif ($status_filter !== 'all') {
        $stmt->bind_param("s", $status_filter);
    } elseif (!empty($date_filter)) {
        $stmt->bind_param("s", $date_filter);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    $stmt->close();
} else {
    $error_message = "Failed to prepare select statement: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Orders - Admin Dashboard</title>
    <style>
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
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
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .filters-container {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .filters-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--secondary);
        }
        
        .form-control {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .btn {
            padding: 10px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            text-align: center;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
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
        
        .btn-danger {
            background-color: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
        }
        
        .btn-info {
            background-color: var(--info);
            color: white;
        }
        
        .btn-info:hover {
            background-color: #138496;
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
        
        .status.delivered {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status.cancelled {
            background-color: #f8d7da;
            color: #721c24;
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
            max-width: 300px;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background-color: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary);
            margin: 10px 0;
        }
        
        .stat-label {
            color: var(--secondary);
            font-weight: 500;
        }
        
        .action-dropdown {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ddd;
            background-color: white;
            margin-right: 5px;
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
            
            .filter-form {
                grid-template-columns: 1fr;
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
            
            .stats-container {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                padding: 10px;
            }
            
            .header h1 {
                font-size: 1.3rem;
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
            
            .filters-container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-clipboard-list"></i> Admin Orders</h1>
            
        </div>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <!-- Filters Section -->
        <div class="filters-container">
            <h2 class="filters-title"><i class="fas fa-filter"></i> Filter Orders</h2>
            <form method="GET" action="admin_orders.php" class="filter-form">
                <div class="form-group">
                    <label for="status">Order Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="preparing" <?php echo $status_filter === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                        <option value="ready" <?php echo $status_filter === 'ready' ? 'selected' : ''; ?>>Ready</option>
                        <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date">Order Date</label>
                    <input type="date" id="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date_filter); ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Apply Filters</button>
                    <a href="admin_orders.php" class="btn btn-secondary" style="margin-top: 10px;"><i class="fas fa-times"></i> Clear Filters</a>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <?php if (!empty($orders)): ?>
            <div class="table-container">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Date & Time</th>
                            <th>Token #</th>
                            <th>Status</th>
                            <th>Total Amount</th>
                            
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#QB<?php echo htmlspecialchars($order['order_id']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td class="items-list"><?php echo htmlspecialchars($order['items_with_quantities']); ?></td>
                                <td><?php echo date("M j, Y h:i A", strtotime($order['order_date'])); ?></td>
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
                                <td>₹<?php echo number_format($order['total_amount'], 2); ?></td>
                                
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <p><i class="fas fa-clipboard-list fa-2x" style="margin-bottom: 15px;"></i></p>
                <p>
                    <?php if ($status_filter !== 'all' || !empty($date_filter)): ?>
                        No orders found with the selected filters.
                    <?php else: ?>
                        No orders found.
                    <?php endif; ?>
                </p>
                <a href="admin_orders.php" class="btn btn-primary">Clear Filters</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Auto-hide success messages after 2 seconds
        setTimeout(function() {
            var alert = document.querySelector('.alert-success');
            if(alert) alert.style.display = 'none';
        }, 2000);
    </script>
</body>
</html>