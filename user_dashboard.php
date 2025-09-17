<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "quickbite");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$total_orders = 0;
$favorite_items = 0;
$loyalty_points = 0;
$total_spent = 0;
$recent_orders = [];

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Get total orders count
    $stmt = $conn->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $total_orders = $row['order_count'];
    }
    $stmt->close();
    
    // Get favorite items count
    $stmt = $conn->prepare("SELECT COUNT(*) as favorite_count FROM favorites WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $favorite_items = $row['favorite_count'];
    }
    $stmt->close();
    
    // Get loyalty points
    $stmt = $conn->prepare("SELECT loyalty_points FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $loyalty_points = $row['loyalty_points'];
    }
    $stmt->close();
    
    // Get total amount spent
    $stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_spent FROM orders WHERE user_id = ? AND payment_status = 'paid'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $total_spent = $row['total_spent'];
    }
    $stmt->close();
    
    // Get recent orders
    $stmt = $conn->prepare("
        SELECT 
            o.order_id, 
            o.order_date, 
            o.total_amount, 
            o.order_status,
            o.token_number,
            GROUP_CONCAT(fi.item_name SEPARATOR ', ') as items
        FROM orders o
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN food_items fi ON oi.item_id = fi.item_id
        WHERE o.user_id = ?
        GROUP BY o.order_id
        ORDER BY o.order_date DESC
        LIMIT 3
    ");
    
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $recent_orders[] = $row;
        }
        
        $stmt->close();
    }
}

$conn->close();
?>
<?php include 'floating_cart.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - User Dashboard</title>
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
            min-height: 100vh;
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
        
        .search-bar input {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 300px;
            max-width: 100%;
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
        
        .card-icon.favorites {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }
        
        .card-icon.points {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        .card-icon.history {
            background-color: rgba(46, 64, 87, 0.1);
            color: var(--secondary);
        }
        
        .card h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .card p {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Recent Orders */
        .recent-orders {
            background-color: white;
            border-radius: 5px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow-x: auto;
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
            min-width: 800px;
        }
        
        table th, table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        table th {
            background-color: #f8f9fa;
            font-weight: 500;
            color: var(--secondary);
        }
        
        .status {
            padding: 0.3rem 0.5rem;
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
        
        .status.completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status.preparing {
            background-color: #cce5ff;
            color: #004085;
        }
        .card-icon.cart {
    background-color: rgba(255, 140, 66, 0.15);
    color: #FF8C42;
}
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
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
        
        /* Loading Animation */
        .loading-container {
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
            border-top-color: var(--primary);
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Error Message */
        .error-message {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .error-message p {
            margin-bottom: 1rem;
            color: var(--danger);
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            cursor: pointer;
            font-size: 1.5rem;
            color: var(--secondary);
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
                padding: 1rem;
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
            
            .card {
                padding: 1rem;
            }
            
            table th, table td {
                padding: 0.8rem;
            }
        }
        
        @media (max-width: 576px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            .top-nav {
                flex-wrap: wrap;
                gap: 1rem;
            }
            
            .search-bar {
                order: 2;
                width: 100%;
            }
            
            .search-bar input {
                width: 100%;
            }
            
            table th, table td {
                padding: 0.5rem;
                font-size: 0.9rem;
            }
            
            .btn {
                padding: 0.3rem 0.6rem;
                font-size: 0.8rem;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><?php echo htmlspecialchars($_SESSION['username'] ?? 'Guest'); ?></h3>
            <p>Customer</p>
            <div class="mobile-close-btn" id="mobileCloseBtn">
                <i class="fas fa-times"></i>
            </div>
        </div>
        <div class="sidebar-menu">
            <a href="#" class="active" data-page="dashboard"><i class="fas fa-home"></i> Dashboard</a>
            <a href="#" data-page="menu"><i class="fas fa-utensils"></i> Menu</a>
            <a href="#" data-page="orders"><i class="fas fa-shopping-cart"></i> My Orders</a>
            <a href="#" data-page="favorites"><i class="fas fa-heart"></i> Favorites</a>
            <a href="#" data-page="points"><i class="fas fa-coins"></i> Loyalty Points</a>

            <div class="menu-title">Account</div>
            <a href="#" data-page="settings"><i class="fas fa-user"></i> Profile</a>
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
                <h1>QuickBite</h1>

            </div>
            <div class="user-info">
    <img src="<?php echo htmlspecialchars($_SESSION['profile_pic']); ?>" alt="User">
    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
</div>
        </div>
        
        <!-- Content Container -->
        <div id="content-container">
            <!-- Initial content will be loaded here by JavaScript -->
            <div class="loading-container">
                <div class="spinner"></div>
            </div>
        </div>
    </div>
    
    <!-- Dashboard Template -->
    <template id="dashboard-template">
    <div class="dashboard-cards">
        <div class="card">
            <div class="card-header">
                <h3><?php echo $total_orders; ?></h3>
                <div class="card-icon cart">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
            <p>Total Orders</p>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3><?php echo $favorite_items; ?></h3>
                <div class="card-icon favorites">
                    <i class="fas fa-heart"></i>
                </div>
            </div>
            <p>Favorite Items</p>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3><?php echo $loyalty_points; ?></h3>
                <div class="card-icon points">
                    <i class="fas fa-coins"></i>
                </div>
            </div>
            <p>Loyalty Points</p>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3>₹<?php echo number_format($total_spent, 2); ?></h3>
                <div class="card-icon history">
                    <i class="fas fa-history"></i>
                </div>
            </div>
            <p>Total Spent</p>
        </div>
    </div>
    
    <div class="recent-orders">
        <div class="section-title">
            <h2>Recent Orders</h2>
            <a href="user_dashboard.php?page=orders" data-page="orders">View All</a>
        </div>
        
        <?php if (!empty($recent_orders)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Items</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td>#QB<?php echo $order['order_id']; ?></td>
                            <td><?php echo htmlspecialchars($order['items']); ?></td>
                            <td><?php echo date("d M Y", strtotime($order['order_date'])); ?></td>
                            <td>₹<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <span class="status <?php 
                                    echo $order['order_status'] === 'delivered' ? 'completed' : 
                                    ($order['order_status'] === 'preparing' || $order['order_status'] === 'ready' ? 'preparing' : 'pending'); 
                                ?>">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 2rem; color: #666;">
                <p style="margin-bottom:10px;">No recent orders found.</p>
                <a href="user_dashboard.php?page=menu" data-page="menu" class="btn btn-primary">Order Now</a>
            </div>
        <?php endif; ?>
    </div>
</template>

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

        // Page navigation functionality
        const contentContainer = document.getElementById('content-container');
        const templates = {
            dashboard: document.getElementById('dashboard-template').content
            // Other templates can be added here if needed
        };

        // Map of pages to their corresponding PHP files
        const pageFiles = {
            'menu': 'user_food_menu.php',
            'orders': 'user_myorders.php',
            'favorites': 'user_favorites.php',
            'points': 'user_points.php',
            'settings': 'user_settings.php'
        };

        // Function to load page content
        function loadPage(page) {
            // Show loading spinner
            contentContainer.innerHTML = '<div class="loading-container"><div class="spinner"></div></div>';
            
            // Close mobile sidebar if open
            sidebar.classList.remove('active');
            
            // Update active menu item
            document.querySelectorAll('.sidebar-menu a').forEach(item => {
                item.classList.remove('active');
                if (item.getAttribute('data-page') === page) {
                    item.classList.add('active');
                }
            });
            
            if (pageFiles[page]) {
                // Load the external page
                fetch(pageFiles[page])
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.text();
                    })
                    .then(html => {
                        contentContainer.innerHTML = html;
                        // Initialize page-specific functionality
                        initPage(page);
                    })
                    .catch(error => {
                        console.error(`Error loading ${page} page:`, error);
                        contentContainer.innerHTML = `
                            <div class="error-message">
                                <p>Failed to load ${page} page. Please try again later.</p>
                                <button onclick="loadPage('${page}')" class="btn btn-primary">Retry</button>
                            </div>
                        `;
                    });
            } else if (templates[page]) {
                // For pages with templates
                setTimeout(() => {
                    contentContainer.innerHTML = '';
                    contentContainer.appendChild(document.importNode(templates[page], true));
                    initPage(page);
                }, 500);
            } else {
                contentContainer.innerHTML = '<p>Page not found</p>';
            }
        }

        
        // Initialize page-specific functionality
        function initPage(page) {
            switch(page) {
                case 'dashboard':
                    initDashboardPage();
                    break;
                case 'menu':
                    initMenuPage();
                    break;
                case 'orders':
                    initOrdersPage();
                    break;
                case 'favorites':
                    initFavoritesPage();
                    break;
                case 'points':
                    initPointsPage();
                    break;
                case 'settings':
                    initSettingsPage();
                    break;
            }
        }

        // Dashboard page initialization
        function initDashboardPage() {
            console.log('Dashboard page initialized');
            // Add any dashboard-specific JS here
        }

        // Menu page initialization
        function initMenuPage() {
    console.log('Menu page initialized');
    
    // Category selection (existing unchanged)
    const categoryButtons = document.querySelectorAll('.category-btn');
    if (categoryButtons) {
        categoryButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                const category = this.getAttribute('data-category');
                
                // Update active button
                document.querySelectorAll('.category-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Filter menu items
                document.querySelectorAll('.menu-item').forEach(item => {
                    if (category === 'all' || item.getAttribute('data-category') === category) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    }
    
    // Add to cart functionality (existing unchanged)
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    if (addToCartButtons) {
        addToCartButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                const menuItem = this.closest('.menu-item');
                const itemName = menuItem.querySelector('.menu-item-title').textContent;
                const itemPrice = menuItem.querySelector('.menu-item-price').textContent;
                alert(`Added to cart: ${itemName} (${itemPrice})`);
            });
        });
    }
    
    // Menu search functionality (existing unchanged)
    const menuSearch = document.getElementById('menu-search');
    if (menuSearch) {
        const menuSearchBtn = menuSearch.nextElementSibling;
        
        menuSearchBtn.addEventListener('click', searchMenu);
        menuSearch.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') searchMenu();
        });
        
        function searchMenu() {
            const term = menuSearch.value.toLowerCase();
            document.querySelectorAll('.menu-item').forEach(item => {
                const name = item.querySelector('.menu-item-title').textContent.toLowerCase();
                const desc = item.querySelector('.menu-item-desc').textContent.toLowerCase();
                if (name.includes(term) || desc.includes(term)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    }
    
    // NEW: Search bar transition to separate search page
    const searchBar = document.getElementById('searchBar');
    if (searchBar) {
        // Add click event (works on mobile)
        searchBar.addEventListener('click', function(e) {
            // Prevent any parent handlers
            e.stopPropagation();
            
            // Add fade-out effect
            document.body.classList.add('fade-out');
            
            // Redirect after transition
            setTimeout(() => {
                window.location.href = 'search_food.php';
            }, 400);
        });
        
        // Add focus event (works on desktop)
        searchBar.addEventListener('focus', function(e) {
            // Prevent any parent handlers
            e.stopPropagation();
            
            // Add fade-out effect
            document.body.classList.add('fade-out');
            
            // Redirect after transition
            setTimeout(() => {
                window.location.href = 'search_food.php';
            }, 400);
        });
    }
    
}

        // Orders page initialization
function initOrdersPage() {
    console.log('Orders page initialized');
    
    // Set up date filter functionality
    const dateFilter = document.getElementById('date-filter');
    const applyFilterBtn = document.getElementById('apply-filter');
    
    // Set up tab functionality for status filtering
    const orderTabs = document.querySelectorAll('.order-tab');
    orderTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            orderTabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Get the status from data attribute
            const status = this.getAttribute('data-status');
            
            // Apply filters with the selected status
            applyFilters(status);
        });
    });
    
    if (dateFilter && applyFilterBtn) {
        applyFilterBtn.addEventListener('click', function() {
            // Get the currently active status tab
            const activeTab = document.querySelector('.order-tab.active');
            const status = activeTab ? activeTab.getAttribute('data-status') : 'all';
            
            applyFilters(status);
        });
    }
}

// Function to apply both date and status filters
function applyFilters(statusFilter = 'all') {
    const selectedDate = document.getElementById('date-filter').value;
    loadOrdersPage(selectedDate, statusFilter);
}

// Function to load orders with date and status filter
function loadOrdersPage(dateFilter, statusFilter = 'all') {
    // Show loading state
    const ordersList = document.querySelector('.orders-list');
    if (ordersList) {
        ordersList.innerHTML = `
            <div style="text-align: center; padding: 2rem;">
                <div class="spinner" style="width: 40px; height: 40px; border: 4px solid rgba(0,0,0,0.1); border-radius: 50%; border-top-color: var(--primary); animation: spin 1s linear infinite; margin: 0 auto;"></div>
                <p style="margin-top: 1rem;">Loading orders...</p>
            </div>
        `;
    }
    
    // Update the URL with the selected parameters
    const url = new URL(window.location.href);
    url.searchParams.set('date', dateFilter);
    url.searchParams.set('status', statusFilter);
    window.history.pushState({}, '', url);
    
    // Fetch the filtered orders
    fetch(`user_myorders.php?date=${dateFilter}&status=${statusFilter}`)
        .then(response => response.text())
        .then(html => {
            // Extract just the orders list from the response
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newOrdersList = doc.querySelector('.orders-list');
            const newDateDisplay = doc.querySelector('.date-display');
            
            // Replace the content
            if (ordersList && newOrdersList) {
                ordersList.innerHTML = newOrdersList.innerHTML;
            }
            
            // Update the date display
            const dateDisplay = document.querySelector('.date-display');
            if (dateDisplay && newDateDisplay) {
                dateDisplay.innerHTML = newDateDisplay.innerHTML;
            }
        })
        .catch(error => {
            console.error('Error loading filtered orders:', error);
            if (ordersList) {
                ordersList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Error loading orders</h3>
                        <p>Please try again later.</p>
                        <button onclick="loadOrdersPage('${dateFilter}', '${statusFilter}')" class="btn btn-primary" style="margin-top: 1rem;">Retry</button>
                    </div>
                `;
            }
        });
}

        // Favorites page initialization
        function initFavoritesPage() {
            console.log('Favorites page initialized');
            // Add any favorites-specific JS here
        }

        // Points page initialization
       function initPointsPage() {
    console.log('Points page initialized');
    
    // Load points data
    loadPointsData();
       }

function loadPointsData() {
    // Show loading state
    document.getElementById('pointsBalance').textContent = '...';
    document.getElementById('pointsValue').textContent = 'Loading...';
    document.getElementById('progressFill').style.width = '0%';
    document.getElementById('nextRewardText').textContent = 'Loading...';
    
    // Fetch points data from server
    fetch('get_points_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updatePointsDisplay(data.points_balance);
                loadPointsHistory();
            } else {
                showPointsError('Failed to load points data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showPointsError('Failed to load points data');
        });
}

function updatePointsDisplay(points) {
    const pointsBalance = document.getElementById('pointsBalance');
    const pointsValue = document.getElementById('pointsValue');
    const progressFill = document.getElementById('progressFill');
    const nextRewardText = document.getElementById('nextRewardText');
    
    pointsBalance.textContent = points;
    pointsValue.textContent = `₹${(points * 0.10).toFixed(2)} worth of rewards`;
    
    // FIXED: Update progress bar to show progress toward maximum milestone (500)
   const milestones = [100, 200, 400, 500];
let nextMilestone = milestones.find(m => points < m);
let pointsToNext = nextMilestone ? nextMilestone - points : 0;

progressFill.style.width = `${Math.min((points / (nextMilestone || 500)) * 100, 100)}%`;
nextRewardText.textContent = nextMilestone
    ? `${pointsToNext} points to next reward`
    : 'You reached the maximum milestone!';
}

function loadPointsHistory() {
    const historyLoading = document.getElementById('historyLoading');
    const historyError = document.getElementById('historyError');
    const historyTable = document.getElementById('historyTable');
    
    historyLoading.style.display = 'block';
    historyError.style.display = 'none';
    historyTable.style.display = 'none';
    
    fetch('get_points_history.php')
        .then(response => response.json())
        .then(data => {
            historyLoading.style.display = 'none';
            
            if (data.success && data.history.length > 0) {
                historyTable.style.display = 'table';
                populateHistoryTable(data.history);
            } else {
                historyError.style.display = 'block';
                historyError.innerHTML = '<i class="fas fa-info-circle"></i><p>No points history found</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            historyLoading.style.display = 'none';
            historyError.style.display = 'block';
        });
}

function populateHistoryTable(history) {
    const historyBody = document.getElementById('historyBody');
    historyBody.innerHTML = '';
    
    history.forEach(transaction => {
        const row = document.createElement('tr');
        
        const dateCell = document.createElement('td');
        dateCell.textContent = new Date(transaction.created_at).toLocaleDateString();
        
        const descCell = document.createElement('td');
        descCell.textContent = transaction.description;
        
        const pointsCell = document.createElement('td');
        pointsCell.textContent = transaction.points_value > 0 ? 
            `+${transaction.points_value}` : 
            transaction.points_value;
        
        // Add appropriate class based on transaction type
        if (transaction.points_value > 0) {
            if (transaction.description.toLowerCase().includes('bonus')) {
                pointsCell.className = 'points-bonus';
            } else {
                pointsCell.className = 'points-earned';
            }
        } else {
            pointsCell.className = 'points-redeemed';
        }
        
        row.appendChild(dateCell);
        row.appendChild(descCell);
        row.appendChild(pointsCell);
        
        historyBody.appendChild(row);
    });
}

function showPointsError(message) {
    const pointsCard = document.getElementById('pointsCard');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i><p>${message}</p>`;
    
    pointsCard.appendChild(errorDiv);
}

        // Settings page initialization
 // Settings page initialization
function initSettingsPage() {
    const profileForm = document.getElementById('profile-form');
    const changePhotoBtn = document.getElementById('change-photo-btn');
    const removePhotoBtn = document.getElementById('remove-photo-btn');
    const photoInput = document.getElementById('photo-input');
    const profileImg = document.getElementById('profile-img');
    const alertBox = document.getElementById('alert-message');

    if (!profileForm) return;

    /* ---- PROFILE FORM UPDATE ---- */
    profileForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;

        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitBtn.disabled = true;

        try {
            const response = await fetch('user_settings.php', {
                method: 'POST',
                body: new FormData(profileForm)
            });

            const data = await response.json();

            // Show message
            alertBox.textContent = data.message;
            alertBox.className = `alert alert-${data.success ? 'success' : 'danger'}`;
            alertBox.style.display = 'block';

            // Update form fields on success
            if (data.success) {
                document.getElementById('username').value = data.user.username;
                document.getElementById('email').value = data.user.email;
                document.getElementById('phone').value = data.user.phone || '';
            }
        } catch (error) {
            console.error('Update failed:', error);
            alertBox.textContent = 'Failed to update profile. Please try again.';
            alertBox.className = 'alert alert-danger';
            alertBox.style.display = 'block';
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
            setTimeout(() => alertBox.style.display = 'none', 5000);
        }
    });

    /* ---- PHOTO UPLOAD ---- */
    if (changePhotoBtn && photoInput) {
        changePhotoBtn.addEventListener('click', () => photoInput.click());

        photoInput.addEventListener('change', async () => {
            const file = photoInput.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('photo', file);

            try {
                const response = await fetch('user_settings.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    profileImg.src = data.photo;
                } else {
                    alertBox.textContent = data.message;
                    alertBox.className = 'alert alert-danger';
                    alertBox.style.display = 'block';
                }
            } catch (error) {
                alertBox.textContent = 'Photo upload failed.';
                alertBox.className = 'alert alert-danger';
                alertBox.style.display = 'block';
            }
        });
    }

    /* ---- REMOVE PHOTO ---- */
    if (removePhotoBtn) {
        removePhotoBtn.addEventListener('click', async () => {
            const formData = new FormData();
            formData.append('remove_photo', '1');

            try {
                const response = await fetch('user_settings.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    profileImg.src = data.photo; // Default image
                } else {
                    alertBox.textContent = data.message;
                    alertBox.className = 'alert alert-danger';
                    alertBox.style.display = 'block';
                }
            } catch (error) {
                alertBox.textContent = 'Failed to remove photo.';
                alertBox.className = 'alert alert-danger';
                alertBox.style.display = 'block';
            }
        });
    }
}

/* Initialize on DOM load */
document.addEventListener('DOMContentLoaded', initSettingsPage);

/* Re-initialize on SPA navigation */
document.addEventListener('spa-navigate', (e) => {
    if (e.detail.page === 'settings') {
        initSettingsPage();
    }
});


        // Set up sidebar navigation
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            // Skip logout link
            if (link.getAttribute('href') !== 'logout.php') {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const page = this.getAttribute('data-page');
                    if (page) {
                        loadPage(page);
                        // Update browser history
                        window.history.pushState({page}, '', `?page=${page}`);
                    }
                });
            }
        });

        // Handle browser back/forward navigation
        window.addEventListener('popstate', function(event) {
            const page = event.state?.page || 'dashboard';
            loadPage(page);
        });

        // Load initial page based on URL
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const pageParam = urlParams.get('page');
            const initialPage = pageParam || 'dashboard';
            
            loadPage(initialPage);
        });
    </script>
</body>
</html>