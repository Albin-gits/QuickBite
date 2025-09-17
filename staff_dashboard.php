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

// Get dashboard statistics
$stats = [
    'new_orders' => 0,
    'preparing' => 0,
    'ready' => 0,
    'cancelled_today' => 0
];

$stmt = $conn->prepare("SELECT COUNT(*) as count 
    FROM orders 
    WHERE order_status = 'pending' 
      AND order_date >= CURDATE() 
      AND order_date < CURDATE() + INTERVAL 1 DAY");
$stmt->execute();
$result = $stmt->get_result();
$stats['new_orders'] = $result->fetch_assoc()['count'];
$stmt->close();

// Count preparing orders today
$stmt = $conn->prepare("SELECT COUNT(*) as count 
    FROM orders 
    WHERE order_status = 'preparing' 
      AND order_date >= CURDATE() 
      AND order_date < CURDATE() + INTERVAL 1 DAY");
$stmt->execute();
$result = $stmt->get_result();
$stats['preparing'] = $result->fetch_assoc()['count'];
$stmt->close();

// Count ready orders today
$stmt = $conn->prepare("SELECT COUNT(*) as count 
    FROM orders 
    WHERE order_status = 'ready' 
      AND order_date >= CURDATE() 
      AND order_date < CURDATE() + INTERVAL 1 DAY");
$stmt->execute();
$result = $stmt->get_result();
$stats['ready'] = $result->fetch_assoc()['count'];
$stmt->close();

// Count completed orders today
$stmt = $conn->prepare("SELECT COUNT(*) as count 
    FROM orders 
    WHERE order_status = 'delivered' 
      AND order_date >= CURDATE() 
      AND order_date < CURDATE() + INTERVAL 1 DAY");
$stmt->execute();
$result = $stmt->get_result();
$stats['completed_today'] = $result->fetch_assoc()['count'];
$stmt->close();

// Total orders today
$stmt = $conn->prepare("SELECT COUNT(*) as count 
    FROM orders 
    WHERE order_date >= CURDATE() 
      AND order_date < CURDATE() + INTERVAL 1 DAY");
$stmt->execute();
$result = $stmt->get_result();
$stats['total_today'] = $result->fetch_assoc()['count'];
$stmt->close();

// Get current orders (pending, preparing, ready) - only latest 3 (today only)
$current_orders = [];
$stmt = $conn->prepare("
    SELECT 
        o.order_id, 
        o.user_id,
        o.order_date, 
        o.order_status,
        o.token_number,
        u.username as customer_name,
        GROUP_CONCAT(CONCAT(fi.item_name, ' (x', oi.quantity, ')') SEPARATOR ', ') as items
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN food_items fi ON oi.item_id = fi.item_id
    WHERE o.order_status IN ('pending', 'preparing', 'ready')
      AND o.order_date >= CURDATE()
      AND o.order_date < CURDATE() + INTERVAL 1 DAY
    GROUP BY o.order_id 
    ORDER BY o.order_date DESC 
    LIMIT 3
");

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $current_orders[] = $row;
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
    <title>QuikBite - Staff Dashboard</title>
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
            max-height: 100vh;
            display: flex;
        }
        .menu-title {
            padding: 0.8rem 1.5rem;
            color: #aaa;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 1rem;
            position: relative;
            top: 0;
            background-color: var(--secondary);
            z-index: 1;
        }
        /* Sidebar */
        .sidebar {
            width: 250px;
            background-color: var(--secondary);
            color: white;
            height: 100vh;
            position: fixed;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            background-color: rgba(0,0,0,0.1);
            text-align: center;
            position: relative;
        }
        
        .sidebar-header h3 {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-header p {
            font-size: 0.8rem;
            color: #ccc;
        }
        
        .mobile-close-btn {
            display: none;
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: white;
        }
        
        .sidebar-menu {
            padding: 1rem 0;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 0.8rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
            cursor: pointer;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(255,255,255,0.1);
            border-left: 4px solid var(--primary);
        }
        
        .sidebar-menu a i {
            margin-right: 0.5rem;
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 1.5rem;
            transition: all 0.3s;
        }
        
        /* Top Navigation */
        .top-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: white;
            padding: 1rem 1.5rem;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
        }
        
        .search-bar {
            display: flex;
            align-items: center;
            color: var(--secondary);
        }
        
        .search-bar input {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 300px;
        }
        
        .search-bar button {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            margin-left: 0.5rem;
            cursor: pointer;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 0.5rem;
        }
        
        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .card {
            background-color: white;
            border-radius: 5px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .card-icon.orders {
            background-color: rgba(255, 140, 66, 0.1);
            color: var(--primary);
        }
        
        .card-icon.preparing {
            background-color: rgba(46, 64, 87, 0.1);
            color: var(--secondary);
        }
        
        .card-icon.ready {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        .card-icon.cancelled {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }
        
        .card h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .card p {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Current Orders */
        .current-orders {
            background-color: white;
            border-radius: 5px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-title {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-title h2 {
            font-size: 1.5rem;
            color: var(--secondary);
        }
        
        .section-title a {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th, table td {
            padding: 1.2rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        table th {
            background-color: #f8f9fa;
            font-weight: 500;
            color: var(--secondary);
            padding: 1.5rem;
        }
        
        /* Increased spacing between columns */
        table th:nth-child(1), table td:nth-child(1) { width: 12%; } /* Order ID */
        table th:nth-child(2), table td:nth-child(2) { width: 15%; } /* Customer */
        table th:nth-child(3), table td:nth-child(3) { width: 35%; } /* Items */
        table th:nth-child(4), table td:nth-child(4) { width: 15%; } /* Time */
        table th:nth-child(5), table td:nth-child(5) { width: 15%; } /* Status */
        
        .status {
            padding: 0.5rem 0.8rem;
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
        
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-sm {
            padding: 0.3rem 0.6rem;
            font-size: 0.8rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #e67e3b;
        }
        
        .btn-success {
            background-color: var(--success);
            color: white;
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
        
        /* Order Details */
        .order-details {
            display: none;
            background-color: white;
            border-radius: 5px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-top: 1.5rem;
        }
        
        .order-details.active {
            display: block;
        }
        
        .order-items {
            margin-bottom: 1rem;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-actions {
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            cursor: pointer;
            font-size: 1.5rem;
            color: var(--secondary);
        }
        
        /* Content Container */
        .content-container {
            display: none;
        }
        
        .content-container.active {
            display: block;
        }
        
        /* Loading Spinner */
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 200px;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(0, 0, 0, 0.1);
            border-radius: 50%;
            border-top: 4px solid var(--primary);
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                left: -250px;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .mobile-close-btn {
                display: block;
            }
            
            .search-bar input {
                width: 200px;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-cards {
                grid-template-columns: 1fr 1fr;
            }
            
            .search-bar input {
                width: 150px;
            }
        }
        
        @media (max-width: 576px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
        
        /* Add these new styles for the iframe content area */
        .content-area {
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 3.5rem;
            overflow: hidden;
        }
        
        .content-header {
            padding: 1rem 1.5rem;
            background-color: #f8f9fa;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .content-header h2 {
            font-size: 1.2rem;
            color: var(--secondary);
            margin: 0;
        }
        
        .content-iframe {
            width: 100%;
            height: calc(100vh - 200px);
            border: none;
        }
        
        .back-to-dashboard {
            display: none;
            padding: 0.5rem 1rem;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .dashboard-content {
            display: block;
        }
        
        .page-content {
            display: none;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><?php echo htmlspecialchars($_SESSION['username']); ?></h3>
            <p>Kitchen Staff</p>
            <div class="mobile-close-btn" id="mobileCloseBtn">
                <i class="fas fa-times"></i>
            </div>
        </div>
        <div class="sidebar-menu">
            <a href="staff_dashboard.php" class="active dashboard-link" data-page="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="staff_orders.php" class="page-link" data-page="orders"><i class="fas fa-shopping-cart"></i> Orders</a>
            <a href="staff_menu_category.php" class="page-link" data-page="menu"><i class="fas fa-utensils"></i> Menu</a>
            <a href="staff_orderhistory.php" class="page-link" data-page="history"><i class="fas fa-clock"></i> Order History</a>
            <div class="menu-title">Account</div>
            <a href="staff_settings.php" class="page-link" data-page="settings"><i class="fas fa-user"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <div class="top-nav">
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
            <div class="search-bar">
                <h1 id="page-title">Staff Dashboard</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo htmlspecialchars($_SESSION['profile_pic']); ?>" alt="User">
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
        </div>
        
        <!-- Dashboard Content (shown by default) -->
        <div class="dashboard-content" id="dashboard-content">
            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $stats['new_orders']; ?></h3>
                        <div class="card-icon orders">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                    <p>New Orders</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $stats['preparing']; ?></h3>
                        <div class="card-icon preparing">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <p>Preparing</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $stats['ready']; ?></h3>
                        <div class="card-icon ready">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                    <p>Ready for Pickup</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $stats['completed_today']; ?></h3>
                        <div class="card-icon ready">
                            <i class="fas fa-check-double"></i>
                        </div>
                    </div>
                    <p>Completed Today</p>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $stats['total_today']; ?></h3>
                        <div class="card-icon orders">
                            <i class="fas fa-list"></i>
                        </div>
                    </div>
                    <p>Total Orders Today</p>
                </div>
            </div>
            
            <!-- Current Orders -->
            <div class="current-orders">
                <div class="section-title">
                    <h2>Current Orders</h2>
                </div>
                
                <?php if (!empty($current_orders)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($current_orders as $order): ?>
                                <tr>
                                    <td>#QB<?php echo $order['order_id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['items']); ?></td>
                                    <td><?php echo date("h:i A", strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <span class="status <?php echo $order['order_status']; ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: #666;">
                        <p>No current orders found.</p>
                        <p>All orders have been processed or there are no new orders.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Page Content Area (hidden by default) -->
        <div class="page-content" id="page-content">
            <div class="content-area">
                <div class="content-header">
                    <h2 id="content-title">Page Title</h2>
                    <button class="back-to-dashboard" id="backToDashboard">Back to Dashboard</button>
                </div>
                <iframe id="contentFrame" class="content-iframe" src="about:blank"></iframe>
            </div>
        </div>
    </div>
    
    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileCloseBtn = document.getElementById('mobileCloseBtn');
        const sidebar = document.getElementById('sidebar');
        
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.add('active');
        });
        
        mobileCloseBtn.addEventListener('click', function() {
            sidebar.classList.remove('active');
        });
        
        // Close sidebar when clicking on menu items
        document.querySelectorAll('.sidebar-menu a').forEach(item => {
            item.addEventListener('click', () => {
                sidebar.classList.remove('active');
            });
        });

        // Page Navigation System
        const dashboardContent = document.getElementById('dashboard-content');
        const pageContent = document.getElementById('page-content');
        const contentFrame = document.getElementById('contentFrame');
        const contentTitle = document.getElementById('content-title');
        const pageTitle = document.getElementById('page-title');
        const backToDashboard = document.getElementById('backToDashboard');
        const dashboardLink = document.querySelector('.dashboard-link');
        
        // Add click event to all page links
        document.querySelectorAll('.page-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Get the page URL and title
                const url = this.getAttribute('href');
                const title = this.querySelector('i').nextSibling.textContent.trim();
                
                // Update the iframe source and page title
                contentFrame.src = url;
                contentTitle.textContent = title;
                pageTitle.textContent = title;
                
                // Show the page content and hide dashboard
                dashboardContent.style.display = 'none';
                pageContent.style.display = 'block';
                backToDashboard.style.display = 'block';
                
                // Update active menu item
                document.querySelectorAll('.sidebar-menu a').forEach(a => {
                    a.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
        
        // Back to dashboard functionality
        backToDashboard.addEventListener('click', function() {
            dashboardContent.style.display = 'block';
            pageContent.style.display = 'none';
            contentFrame.src = 'about:blank';
            pageTitle.textContent = 'Staff Dashboard';
            
            // Reset active menu item to dashboard
            document.querySelectorAll('.sidebar-menu a').forEach(a => {
                a.classList.remove('active');
            });
            dashboardLink.classList.add('active');
        });
        
        // Dashboard link functionality
        dashboardLink.addEventListener('click', function(e) {
            e.preventDefault();
            dashboardContent.style.display = 'block';
            pageContent.style.display = 'none';
            contentFrame.src = 'about:blank';
            pageTitle.textContent = 'Staff Dashboard';
            
            // Update active menu item
            document.querySelectorAll('.sidebar-menu a').forEach(a => {
                a.classList.remove('active');
            });
            this.classList.add('active');
        });

        // Handle iframe load events to update the page title with the loaded page's title
        contentFrame.addEventListener('load', function() {
            try {
                // Try to get the title from the iframe document
                const iframeTitle = contentFrame.contentDocument.title;
                if (iframeTitle && iframeTitle !== '') {
                    contentTitle.textContent = iframeTitle;
                    pageTitle.textContent = iframeTitle;
                }
            } catch (e) {
                // Cross-origin restrictions may prevent accessing iframe content
                console.log('Could not access iframe title due to security restrictions');
            }
        });
    </script>
</body>
</html>