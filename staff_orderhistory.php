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

// Get filter parameters
$date_filter = $_GET['date'] ?? '';
$status_filter = $_GET['status'] ?? '';
$token_filter = $_GET['token'] ?? '';
// Build query for order history
$query = "
    SELECT 
        o.order_id, 
        o.user_id,
        o.order_date, 
        o.total_amount, 
        o.order_status,
        o.token_number,
        u.username as customer_name,
        GROUP_CONCAT(CONCAT(fi.item_name, ' (x', oi.quantity, ')') SEPARATOR ', ') as items
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN food_items fi ON oi.item_id = fi.item_id
    WHERE o.order_status IN ('delivered', 'cancelled')
";

// Add filters if specified
$params = [];
$types = '';

if (!empty($date_filter)) {
    $query .= " AND DATE(o.order_date) = ?";
    $params[] = $date_filter;
    $types .= 's';
}

if (!empty($status_filter) && in_array($status_filter, ['delivered', 'cancelled'])) {
    $query .= " AND o.order_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}
if (!empty($token_filter)) {
    $query .= " AND o.token_number = ?";
    $params[] = $token_filter;
    $types .= 's';
}
$query .= " GROUP BY o.order_id ORDER BY o.order_date DESC";

// Prepare and execute query
$order_history = [];
$stmt = $conn->prepare($query);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $order_history[] = $row;
    }
    
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History - Staff Dashboard</title>
    <style>
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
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
            max-width: 1200px;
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
        
        .filters {
            background-color: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 150px;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--secondary);
        }
        
        .form-group input, .form-group select {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 100%;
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
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #e67e3b;
        }
        
        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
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
        
        .status.delivered {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status.cancelled {
            background-color: #f8d7da;
            color: #721c24;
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
        
        .token-highlight {
            background-color: #FF8C42;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
        }
        
        .search-container {
            margin-bottom: 20px;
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
            
            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .form-group {
                width: 100%;
            }
            
            .search-form {
                flex-direction: column;
                align-items: stretch;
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
            
            .token-highlight {
                font-size: 0.9rem;
                padding: 3px 6px;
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
            
            .filters {
                padding: 10px;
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
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Order History</h1>
            
        </div>
        
        <div class="search-container">
            <form method="GET" action="staff_orderhistory.php" class="search-form">
                <input 
                    type="text" 
                    name="token" 
                    class="search-input"
                    placeholder="Enter token number..."
                    value="<?php echo htmlspecialchars($token_filter); ?>"
                >
                <button type="submit" class="btn btn-primary">Search Token</button>
                <?php if (!empty($token_filter)): ?>
                    <a href="staff_orderhistory.php" class="btn btn-outline">Clear Search</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="filters">
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label for="date">Date:</label>
                    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                </div>
                <div class="form-group">
                    <label for="status">Status:</label>
                    <input type="text" value="Delivered" readonly
                        style="padding: 10px 12px; border: 1px solid #bbb; border-radius: 5px; background: #fff; color: #2f8242ff; font-weight: 500; width: 100%;">
                    <input type="hidden" name="status" value="delivered">
                </div>
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="staff_orderhistory.php" class="btn btn-outline">Clear Filters</a>
            </form>
        </div>
        
        <?php if (!empty($order_history)): ?>
            <div class="table-container">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items (Quantity)</th>
                            <th>Date & Time</th>
                            <th>Token #</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_history as $order): ?>
                            <tr>
                                <td>#QB<?php echo $order['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['items']); ?></td>
                                <td><?php echo date("M d, Y h:i A", strtotime($order['order_date'])); ?></td>
                                <td>
                                    <?php if ($order['token_number']): ?>
                                        <span class="token-highlight">#<?php echo $order['token_number']; ?></span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status <?php echo $order['order_status']; ?>">
                                        <?php echo ucfirst($order['order_status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <p>No order history found</p>
                <p>Try adjusting your filters or check back later.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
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