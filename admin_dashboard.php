<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "quickbite");

// Count pending requests
$request_count = 0;
$count_query = $conn->query("SELECT COUNT(*) as count FROM status_requests");
if ($count_query) {
    $request_count = $count_query->fetch_assoc()['count'];
}

// Count inquiries
$inquiry_count = 0;
$res = $conn->query("SELECT COUNT(*) as count FROM contact_submissions");
if ($res) {
    $inquiry_count = $res->fetch_assoc()['count'];
}

// Count feedbacks
$feedback_count = 0;
$res = $conn->query("SELECT COUNT(*) as count FROM feedback_submissions");
if ($res) {
    $feedback_count = $res->fetch_assoc()['count'];
}

// Count today's orders
$today_orders_count = 0;
$today = date('Y-m-d');
$res = $conn->query("SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) = '$today'");
if ($res) {
    $today_orders_count = $res->fetch_assoc()['count'];
}

// Count total users
$total_users_count = 0;
$res = $conn->query("SELECT COUNT(*) as count FROM users where user_type = 'customer'");
if ($res) {
    $total_users_count = $res->fetch_assoc()['count'];
}

//Count total staffs
$total_staffs_count = 0;
$res = $conn->query("SELECT COUNT(*) as count FROM users where user_type = 'staff'");
if ($res) {
    $total_staffs_count = $res->fetch_assoc()['count'];
}

// Count monthly revenue
$monthly_revenue = 0;
$current_month = date('Y-m');
$res = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE_FORMAT(order_date, '%Y-%m') = '$current_month' AND payment_status = 'paid'");
if ($res) {
    $monthly_revenue = $res->fetch_assoc()['total'] ?? 0;
}

// Count menu items
$menu_items_count = 0;
$res = $conn->query("SELECT COUNT(*) as count FROM food_items WHERE is_active = TRUE");
if ($res) {
    $menu_items_count = $res->fetch_assoc()['count'];
}

// Get chart data
$timeframe = isset($_GET['timeframe']) ? $_GET['timeframe'] : 'week';
$sales_data = [];
$popular_items = [];

// Sales data based on timeframe
if ($timeframe === 'week') {
    // Last 7 days data
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $day_name = date('D', strtotime($date));
        $res = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE(order_date) = '$date' AND payment_status = 'paid'");
        $sales_data[$day_name] = $res ? ($res->fetch_assoc()['total'] ?? 0) : 0;
    }
} elseif ($timeframe === 'month') {
    // Last 30 days data
    for ($i = 29; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $res = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE(order_date) = '$date' AND payment_status = 'paid'");
        $sales_data[date('M j', strtotime($date))] = $res ? ($res->fetch_assoc()['total'] ?? 0) : 0;
    }
} else { // year
    // Last 12 months data
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $month_name = date('M Y', strtotime($month));
        $res = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE_FORMAT(order_date, '%Y-%m') = '$month' AND payment_status = 'paid'");
        $sales_data[$month_name] = $res ? ($res->fetch_assoc()['total'] ?? 0) : 0;
    }
}

// Popular items data
if ($timeframe === 'week') {
    $res = $conn->query("
        SELECT fi.item_name, SUM(oi.quantity) as total_quantity 
        FROM order_items oi 
        JOIN orders o ON oi.order_id = o.order_id 
        JOIN food_items fi ON oi.item_id = fi.item_id 
        WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND o.payment_status = 'paid'
        GROUP BY fi.item_id 
        ORDER BY total_quantity DESC 
        LIMIT 5
    ");
} elseif ($timeframe === 'month') {
    $res = $conn->query("
        SELECT fi.item_name, SUM(oi.quantity) as total_quantity 
        FROM order_items oi 
        JOIN orders o ON oi.order_id = o.order_id 
        JOIN food_items fi ON oi.item_id = fi.item_id 
        WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND o.payment_status = 'paid'
        GROUP BY fi.item_id 
        ORDER BY total_quantity DESC 
        LIMIT 5
    ");
} else { // year
    $res = $conn->query("
        SELECT fi.item_name, SUM(oi.quantity) as total_quantity 
        FROM order_items oi 
        JOIN orders o ON oi.order_id = o.order_id 
        JOIN food_items fi ON oi.item_id = fi.item_id 
        WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR) AND o.payment_status = 'paid'
        GROUP BY fi.item_id 
        ORDER BY total_quantity DESC 
        LIMIT 5
    ");
}

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $popular_items[$row['item_name']] = $row['total_quantity'];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Admin Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
         
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
            --danger: #dc3545;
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
            color: #333;
            max-height: 100vh;
            display: flex;
            overflow-x: hidden;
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
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            background-color: rgba(0,0,0,0.1);
            text-align: center;
            position: sticky;
            top: 0;
            z-index: 1;
            position: relative;
        }
        
        .sidebar-header h3 {
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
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
            height: calc(100vh - 100px);
            overflow-y: auto;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 0.8rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
            font-size: 0.9rem;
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
        
        .sidebar-menu .menu-title {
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
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 1.5rem;
            transition: all 0.3s;
            max-width: 1400px;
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
        
        .search-bar h1 {
            font-size: 1.5rem;
            margin: 0;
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
            object-fit: cover;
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
        
        .card-icon.users {
            background-color: rgba(46, 64, 87, 0.1);
            color: var(--secondary);
        }
        
        .card-icon.revenue {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        .card-icon.products {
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
        
        /* Charts Section */
        .charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .chart-container {
            background-color: white;
            border-radius: 5px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: 400px;
            display: flex;
            flex-direction: column;
        }
        
        .chart-header {
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chart-header h2 {
            font-size: 1.2rem;
            color: var(--secondary);
            margin: 0;
        }
        
        .chart-wrapper {
            flex: 1;
            position: relative;
            min-height: 300px;
        }
        
        .chart-canvas {
            width: 100% !important;
            height: 100% !important;
        }
        
        select {
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: white;
        }
        
        .request-badge {
            background-color: var(--danger);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            margin-left: 0.5rem;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            cursor: pointer;
            font-size: 1.5rem;
            color: var(--secondary);
            background: none;
            border: none;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .charts {
                grid-template-columns: 1fr;
            }
        }
        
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
                padding: 1rem;
            }
            
            .mobile-menu-btn {
                display: block;
            }

            .mobile-close-btn {
                display: block;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-cards {
                grid-template-columns: 1fr 1fr;
            }
            
            .card {
                padding: 1rem;
            }
            
            .top-nav {
                flex-wrap: wrap;
                gap: 1rem;
            }
            
            .search-bar {
                order: 2;
                width: 100%;
            }
            
            .search-bar h1 {
                font-size: 1.3rem;
            }
        }
        
        @media (max-width: 576px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            .chart-container {
                height: 350px;
                padding: 1rem;
            }
            
            .chart-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .chart-header h2 {
                font-size: 1.1rem;
            }
        }
    
        
        /* Add these new styles for the iframe content area */
        .content-area {
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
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
            <h3><?php echo htmlspecialchars($_SESSION['username'] ?? 'Guest'); ?></h3>
            <p>Administrator</p>
            <div class="mobile-close-btn" id="mobileCloseBtn">
                <i class="fas fa-times"></i>
            </div>
        </div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php" class="active dashboard-link" data-page="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            
            <div class="menu-title">Management</div>
            <a href="admin_user_list.php" class="page-link" data-page="users"><i class="fas fa-users"></i> Users</a>
            <a href="admin_menu_category.php" class="page-link" data-page="menu"><i class="fas fa-utensils"></i> Menu</a>
            <a href="admin_orders.php" class="page-link" data-page="orders"><i class="fas fa-shopping-cart"></i> Orders</a>
            <a href="admin_reports.php" class="page-link" data-page="reports"><i class="fas fa-chart-line"></i> Reports</a>
            <a href="admin_requests.php" class="page-link" data-page="requests"><i class="fas fa-envelope"></i> Requests
                <?php if ($request_count > 0): ?>
                    <span class="request-badge"><?php echo $request_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="admin_contact_feedback.php" class="page-link" data-page="feedback">
                <i class="fas fa-comments"></i> Feedbacks &amp; Inquiries
                <?php if ($inquiry_count > 0 || $feedback_count > 0): ?>
                    <span class="request-badge">
                        <?php echo $inquiry_count + $feedback_count; ?>
                    </span>
                <?php endif; ?>
            </a>
        
            <div class="menu-title">Account</div>
            <a href="admin_settings.php" class="page-link" data-page="settings"><i class="fas fa-user"></i> Profile</a>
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
                <h1>Admin Dashboard</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo htmlspecialchars($_SESSION['profile_pic'] ?? 'https://via.placeholder.com/40'); ?>" alt="User">
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
        </div>
        
        <!-- Dashboard Content (shown by default) -->
        <div class="dashboard-content" id="dashboard-content">
            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $today_orders_count; ?></h3>
                        <div class="card-icon orders">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                    <p>Today's Orders</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $total_users_count; ?></h3>
                        <div class="card-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <p>Total Users</p>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $total_staffs_count; ?></h3>
                        <div class="card-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <p>Total Staffs</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>₹<?php echo number_format($monthly_revenue, 2); ?></h3>
                        <div class="card-icon revenue">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                    <p>Monthly Revenue</p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $menu_items_count; ?></h3>
                        <div class="card-icon products">
                            <i class="fas fa-utensils"></i>
                        </div>
                    </div>
                    <p>Menu Items</p>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts">
                <div class="chart-container">
                    <div class="chart-header">
                        <h2>Sales Overview</h2>
                        <form method="GET" style="display: inline;">
                            <select name="timeframe" onchange="this.form.submit()">
                                <option value="week" <?php echo $timeframe === 'week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="month" <?php echo $timeframe === 'month' ? 'selected' : ''; ?>>This Month</option>
                                <option value="year" <?php echo $timeframe === 'year' ? 'selected' : ''; ?>>This Year</option>
                            </select>
                        </form>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="salesChart" class="chart-canvas"></canvas>
                    </div>
                </div>
                
                <div class="chart-container">
                    <div class="chart-header">
                        <h2>Popular Items</h2>
                        <form method="GET" style="display: inline;">
                            <select name="timeframe" onchange="this.form.submit()">
                                <option value="week" <?php echo $timeframe === 'week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="month" <?php echo $timeframe === 'month' ? 'selected' : ''; ?>>This Month</option>
                                <option value="year" <?php echo $timeframe === 'year' ? 'selected' : ''; ?>>This Year</option>
                            </select>
                        </form>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="popularItemsChart" class="chart-canvas"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Page Content Area (hidden by default) -->
        <div class="page-content" id="page-content">
            <div class="content-area">
                <div class="content-header">
                    <h2 id="page-title">Page Title</h2>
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
            backToDashboard.style.display = 'none';
            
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
            backToDashboard.style.display = 'none';
            
            // Update active menu item
            document.querySelectorAll('.sidebar-menu a').forEach(a => {
                a.classList.remove('active');
            });
            this.classList.add('active');
        });

        // Wait for DOM to be fully loaded before initializing charts
        document.addEventListener('DOMContentLoaded', function() {
            // Sales Chart
            const salesCtx = document.getElementById('salesChart');
            if (salesCtx) {
                try {
                    const salesChart = new Chart(salesCtx, {
                        type: 'line',
                        data: {
                            labels: <?php echo json_encode(array_keys($sales_data)); ?>,
                            datasets: [{
                                label: 'Revenue (₹)',
                                data: <?php echo json_encode(array_values($sales_data)); ?>,
                                backgroundColor: 'rgba(255, 140, 66, 0.2)',
                                borderColor: 'rgba(255, 140, 66, 1)',
                                borderWidth: 2,
                                tension: 0.3,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: function(value) {
                                            return '₹' + value;
                                        }
                                    }
                                }
                            }
                        }
                    });
                    console.log('Sales chart created successfully');
                } catch (e) {
                    console.error('Error creating sales chart:', e);
                }
            } else {
                console.error('Sales chart canvas not found');
            }

            // Popular Items Chart
            const itemsCtx = document.getElementById('popularItemsChart');
            if (itemsCtx) {
                try {
                    const itemsChart = new Chart(itemsCtx, {
                        type: 'bar',
                        data: {
                            labels: <?php echo json_encode(array_keys($popular_items)); ?>,
                            datasets: [{
                                label: 'Quantity Sold',
                                data: <?php echo json_encode(array_values($popular_items)); ?>,
                                backgroundColor: 'rgba(46, 64, 87, 0.7)',
                                borderColor: 'rgba(46, 64, 87, 1)',
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });
                    console.log('Items chart created successfully');
                } catch (e) {
                    console.error('Error creating items chart:', e);
                }
            } else {
                console.error('Items chart canvas not found');
            }
        });
    </script>
</body>
</html>