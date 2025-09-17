<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "quickbite");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get filter parameters
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$start_date = $filter_date . ' 00:00:00';
$end_date = $filter_date . ' 23:59:59';

// Build the SQL query based on status filter
$user_id = $_SESSION['user_id'];
$sql = "
    SELECT 
        o.order_id,
        o.order_date,
        o.total_amount,
        o.order_status,
        o.payment_status,
        GROUP_CONCAT(fi.item_name SEPARATOR '||') as item_names,
        GROUP_CONCAT(oi.quantity SEPARATOR '||') as quantities,
        GROUP_CONCAT(oi.price SEPARATOR '||') as prices
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN food_items fi ON oi.item_id = fi.item_id
    WHERE o.user_id = ? AND o.order_date BETWEEN ? AND ?
";

// Add status filter if not 'all'
if ($filter_status !== 'all') {
    $sql .= " AND o.order_status = ?";
}

$sql .= " GROUP BY o.order_id ORDER BY o.order_date DESC";

$stmt = $conn->prepare($sql);

if ($filter_status !== 'all') {
    $stmt->bind_param("isss", $user_id, $start_date, $end_date, $filter_status);
} else {
    $stmt->bind_param("iss", $user_id, $start_date, $end_date);
}

$stmt->execute();
$orders_result = $stmt->get_result();
$orders = $orders_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - My Orders</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --success: #28a745;
            --warning: #ffc107;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            
        }
        
        .orders-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 2rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: var(--secondary);
        }
        
        .filter-section {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .filter-section label {
            font-weight: 500;
            color: var(--secondary);
        }
        
        .filter-section input[type="date"],
        .filter-section select {
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        .filter-section button {
            padding: 0.5rem 1rem;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .filter-section button:hover {
            background-color: #e67e3b;
        }
        
        .date-display {
            margin-left: auto;
            color: #666;
            font-size: 0.9rem;
        }
        
        .search-bar {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .search-bar input {
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .order-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
            flex-wrap: wrap;
        }
        
        .order-tab {
            padding: 0.5rem 1rem;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            position: relative;
            border-radius: 4px;
        }
        
        .order-tab.active {
            color: var(--primary);
            background-color: rgba(255, 140, 66, 0.1);
        }
        
        .order-tab.active::after {
            content: '';
            position: absolute;
            bottom: -1rem;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--primary);
        }
        
        .orders-list {
            display: grid;
            gap: 1.5rem;
        }
        
        .order-card {
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 1.5rem;
            transition: all 0.3s;
        }
        
        .order-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        
        .order-id {
            font-weight: bold;
            color: var(--secondary);
        }
        
        .order-date {
            color: #666;
        }
        
        .order-status {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-delivered {
            background-color: #d4edda;
            color: var(--success);
        }
        
        .status-ready {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status-preparing {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-pending {
            background-color: #e2e3e5;
            color: #383d41;
        }
        
        .order-details {
            display: flex;
            gap: 2rem;
            margin-bottom: 1rem;
        }
        
        .order-items {
            flex: 2;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px dashed #eee;
        }
        
        .order-summary {
            flex: 1;
            background: #f9f9f9;
            padding: 1rem;
            border-radius: 5px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .order-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: none;
        }
        
        .btn-outline {
            background: none;
            border: 1px solid var(--primary);
            color: var(--primary);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ddd;
        }
        
        @media (max-width: 768px) {
            .order-details {
                flex-direction: column;
            }
            
            .order-actions {
                justify-content: flex-start;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .filter-section {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .date-display {
                margin-left: 0;
                margin-top: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="orders-container">
        <div class="page-header">
            <h1>My Orders</h1>
        </div>
        
        <div class="filter-section">
    <label for="date-filter">Filter by Date:</label>
    <input type="date" id="date-filter" value="<?php echo $filter_date; ?>">
    <button id="apply-filter">Apply Filter</button>
    <div class="date-display">
        Showing orders for: <strong><?php echo date('F j, Y', strtotime($filter_date)); ?></strong>
        <?php if ($filter_status !== 'all'): ?>
            with status: <strong><?php echo ucfirst($filter_status); ?></strong>
        <?php endif; ?>
    </div>
</div>

<div class="order-tabs">
    <button class="order-tab <?php echo $filter_status === 'all' ? 'active' : ''; ?>" data-status="all">All Orders</button>
    <button class="order-tab <?php echo $filter_status === 'pending' ? 'active' : ''; ?>" data-status="pending">Pending</button>
    <button class="order-tab <?php echo $filter_status === 'preparing' ? 'active' : ''; ?>" data-status="preparing">Preparing</button>
    <button class="order-tab <?php echo $filter_status === 'ready' ? 'active' : ''; ?>" data-status="ready">Ready</button>
    <button class="order-tab <?php echo $filter_status === 'delivered' ? 'active' : ''; ?>" data-status="delivered">Delivered</button>
</div>
        
        <div class="orders-list">
            <?php if (count($orders) > 0): ?>
                <?php foreach ($orders as $order): 
                    // Parse the concatenated items
                    $item_names = explode('||', $order['item_names']);
                    $quantities = explode('||', $order['quantities']);
                    $prices = explode('||', $order['prices']);
                    
                    // Format order date
                    $order_date = date('d M Y', strtotime($order['order_date']));
                    
                    // Determine status class
                    $status_class = 'status-' . $order['order_status'];
                ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <span class="order-id">Order #QB<?php echo $order['order_id']; ?></span>
                            <span class="order-date"> - <?php echo $order_date; ?></span>
                        </div>
                        <span class="order-status <?php echo $status_class; ?>">
                            <?php echo ucfirst($order['order_status']); ?>
                        </span>
                    </div>
                    
                    <div class="order-details">
                        <div class="order-items">
                            <?php for ($i = 0; $i < count($item_names); $i++): ?>
                                <div class="order-item">
                                    <span><?php echo htmlspecialchars($item_names[$i]); ?> x<?php echo $quantities[$i]; ?></span>
                                    <span>₹<?php echo number_format($prices[$i] * $quantities[$i], 2); ?></span>
                                </div>
                            <?php endfor; ?>
                        </div>
                        
                        <div class="order-summary">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <div class="summary-row" style="font-weight: bold;">
                                <span>Total:</span>
                                <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-actions">
                        <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-outline">View Details</a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-bag"></i>
                    <h3>No orders found</h3>
                    <p>No orders found for <?php echo date('F j, Y', strtotime($filter_date)); ?>
                        <?php if ($filter_status !== 'all'): ?>
                            with status: <?php echo ucfirst($filter_status); ?>
                        <?php endif; ?>.
                    </p>
                    <a href="user_dashboard.php?page=menu" class="btn btn-primary" style="margin-top: 1rem;">Browse Menu</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Date and status filter functionality
        document.getElementById('apply-filter').addEventListener('click', function() {
            applyFilters();
        });
        
        // Tab functionality
        document.querySelectorAll('.order-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const status = this.getAttribute('data-status');
                document.getElementById('status-filter').value = status;
                applyFilters();
            });
        });
        
        function applyFilters() {
            const selectedDate = document.getElementById('date-filter').value;
            const selectedStatus = document.getElementById('status-filter').value;
            
            // Update the URL with the selected parameters
            const url = new URL(window.location.href);
            url.searchParams.set('date', selectedDate);
            url.searchParams.set('status', selectedStatus);
            
            // Use the SPA navigation to reload the orders page with the filter
            window.history.pushState({}, '', url);
            
            // Reload the orders content
            loadOrdersPage(selectedDate, selectedStatus);
        }
        
        // Function to load orders with date and status filter (for SPA)
        function loadOrdersPage(dateFilter, statusFilter) {
            // Show loading state
            const ordersList = document.querySelector('.orders-list');
            ordersList.innerHTML = `
                <div style="text-align: center; padding: 2rem;">
                    <div class="spinner" style="width: 40px; height: 40px; border: 4px solid rgba(0,0,0,0.1); border-radius: 50%; border-top-color: var(--primary); animation: spin 1s linear infinite; margin: 0 auto;"></div>
                    <p style="margin-top: 1rem;">Loading orders...</p>
                </div>
            `;
            
            // Update active tab
            document.querySelectorAll('.order-tab').forEach(tab => {
                if (tab.getAttribute('data-status') === statusFilter) {
                    tab.classList.add('active');
                } else {
                    tab.classList.remove('active');
                }
            });
            
            // Fetch the filtered orders
            fetch(`user_myorders.php?date=${dateFilter}&status=${statusFilter}`)
                .then(response => response.text())
                .then(html => {
                    // Extract just the orders list from the response
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newOrdersList = doc.querySelector('.orders-list');
                    
                    // Replace the content
                    ordersList.innerHTML = newOrdersList.innerHTML;
                    
                    // Update the date display
                    const dateDisplay = document.querySelector('.date-display');
                    const newDateDisplay = doc.querySelector('.date-display');
                    if (dateDisplay && newDateDisplay) {
                        dateDisplay.innerHTML = newDateDisplay.innerHTML;
                    }
                })
                .catch(error => {
                    console.error('Error loading filtered orders:', error);
                    ordersList.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h3>Error loading orders</h3>
                            <p>Please try again later.</p>
                            <button onclick="loadOrdersPage('${dateFilter}', '${statusFilter}')" class="btn btn-primary" style="margin-top: 1rem;">Retry</button>
                        </div>
                    `;
                });
        }
    </script>
</body>
</html>