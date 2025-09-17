<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

// include TCPDF via Composer autoload
require __DIR__ . '/vendor/autoload.php';

// Handle export requests FIRST - before any HTML output
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    $timeframe = isset($_GET['timeframe']) ? $_GET['timeframe'] : 'month';
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
    
    // Set date range based on timeframe
    if ($timeframe === 'week') {
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
    } elseif ($timeframe === 'month') {
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
    } elseif ($timeframe === 'year') {
        $start_date = date('Y-m-d', strtotime('-1 year'));
        $end_date = date('Y-m-d');
    } elseif ($timeframe === 'custom' && (!empty($start_date) && !empty($end_date))) {
        // use custom
    } else {
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
        $timeframe = 'month';
    }

    // DB connection
    $conn = new mysqli("localhost", "root", "", "quickbite");

    // === Fetch same data you already calculate ===
    $date_condition = "DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'";

    // Total Revenue
    $total_revenue = 0;
    $res = $conn->query("SELECT SUM(total_amount) as total FROM orders o WHERE $date_condition AND payment_status = 'paid'");
    if ($res) $total_revenue = $res->fetch_assoc()['total'] ?? 0;

    // Total Orders
    $total_orders = 0;
    $res = $conn->query("SELECT COUNT(*) as count FROM orders o WHERE $date_condition");
    if ($res) $total_orders = $res->fetch_assoc()['count'] ?? 0;

    // Average Order Value
    $avg_order_value = $total_orders > 0 ? $total_revenue / $total_orders : 0;

    // New Customers
    $new_customers = 0;
    $res = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'customer' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'");
    if ($res) $new_customers = $res->fetch_assoc()['count'] ?? 0;

    // Popular Items
    $popular_items = [];
    $res = $conn->query("
        SELECT fi.item_name, SUM(oi.quantity) as total_quantity, SUM(oi.quantity * oi.price) as total_revenue
        FROM order_items oi 
        JOIN orders o ON oi.order_id = o.order_id 
        JOIN food_items fi ON oi.item_id = fi.item_id 
        WHERE $date_condition AND o.payment_status = 'paid'
        GROUP BY fi.item_id 
        ORDER BY total_quantity DESC 
        LIMIT 10
    ");
    if ($res) while ($row = $res->fetch_assoc()) $popular_items[] = $row;

    // Order Status Distribution
    $status_distribution = [];
    $res = $conn->query("
        SELECT order_status, COUNT(*) as count 
        FROM orders 
        WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
        GROUP BY order_status
    ");
    if ($res) while ($row = $res->fetch_assoc()) $status_distribution[$row['order_status']] = $row['count'];

    // Payment Method Distribution
    $payment_distribution = [];
    $res = $conn->query("
        SELECT payment_status, COUNT(*) as count 
        FROM orders 
        WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
        GROUP BY payment_status
    ");
    if ($res) while ($row = $res->fetch_assoc()) $payment_distribution[$row['payment_status']] = $row['count'];

    $conn->close();

    // === Generate PDF using TCPDF ===
    // === Generate PDF using TCPDF ===
$pdf = new \TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('QuickBite');
$pdf->SetAuthor('QuickBite Reports');
$pdf->SetTitle('QuickBite Sales Report');
$pdf->SetMargins(15, 15, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(true, 25);
$pdf->SetFont('helvetica', '', 10);
$pdf->AddPage();

// Add logo and header
$html = '
<style>
    .header { 
        background-color: #FF8C42; 
        color: white; 
        padding: 10px; 
        text-align: center; 
        border-radius: 5px;
        margin-bottom: 15px;
    }
    .subheader { 
        background-color: #f2f2f2; 
        padding: 8px; 
        font-weight: bold;
        margin: 10px 0 5px 0;
        border-left: 4px solid #FF8C42;
    }
    .summary-box {
        border: 1px solid #ddd;
        border-radius: 5px;
        padding: 10px;
        margin-bottom: 15px;
        background-color: #f9f9f9;
    }
    .summary-item {
        margin: 5px 0;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin: 10px 0;
    }
    th {
        background-color: #2E4057;
        color: white;
        padding: 8px;
        text-align: left;
    }
    td {
        padding: 8px;
        border-bottom: 1px solid #ddd;
    }
    tr:nth-child(even) {
        background-color: #f2f2f2;
    }
    .footer {
        text-align: center;
        font-size: 0.8em;
        color: #666;
        margin-top: 20px;
    }
    .highlight {
        font-weight: bold;
        color: #FF8C42;
    }
</style>

<div class="header">
    <h1 style="margin: 0; font-size: 24px;">QuickBite Sales Report</h1>
    <p style="margin: 5px 0 0 0; font-size: 14px;">Restaurant Analytics & Performance Summary</p>
</div>

<div style="margin-bottom: 15px;">
    <p><strong>Report Period:</strong> ' . date('M j, Y', strtotime($start_date)) . ' to ' . date('M j, Y', strtotime($end_date)) . '</p>
    <p><strong>Timeframe:</strong> ' . ucfirst($timeframe) . '</p>
    <p><strong>Generated on:</strong> ' . date('M j, Y, g:i a') . '</p>
</div>

<div class="summary-box">
    <h2 style="color: #2E4057; margin-top: 0; border-bottom: 1px solid #ddd; padding-bottom: 5px;">Performance Summary</h2>
    
    <table width="100%">
        <tr>
            <td width="25%" class="summary-item"><strong>Total Revenue:</strong></td>
            <td width="25%" class="highlight">₹' . number_format($total_revenue, 2) . '</td>
            <td width="25%" class="summary-item"><strong>New Customers:</strong></td>
            <td width="25%">' . $new_customers . '</td>
        </tr>
        <tr>
            <td class="summary-item"><strong>Total Orders:</strong></td>
            <td>' . $total_orders . '</td>
            <td class="summary-item"><strong>Avg. Order Value:</strong></td>
            <td class="highlight">₹' . number_format($avg_order_value, 2) . '</td>
        </tr>
    </table>
</div>

<div class="subheader">Top 10 Popular Menu Items</div>';

if (!empty($popular_items)) {
    $html .= '
    <table>
        <tr>
            <th width="50%">Item Name</th>
            <th width="25%" style="text-align: center;">Quantity Sold</th>
            <th width="25%" style="text-align: right;">Revenue (₹)</th>
        </tr>';
    
    foreach ($popular_items as $item) {
        $html .= '
        <tr>
            <td>' . htmlspecialchars($item['item_name']) . '</td>
            <td style="text-align: center;">' . $item['total_quantity'] . '</td>
            <td style="text-align: right;">₹' . number_format($item['total_revenue'], 2) . '</td>
        </tr>';
    }
    
    $html .= '</table>';
} else {
    $html .= '<p style="font-style: italic; color: #666;">No popular items data available for this period.</p>';
}

$html .= '<div class="subheader">Order Status Distribution</div>';

if (!empty($status_distribution)) {
    $html .= '
    <table>
        <tr>
            <th width="80%">Status</th>
            <th width="20%" style="text-align: center;">Count</th>
        </tr>';
    
    foreach ($status_distribution as $status => $count) {
        $percentage = $total_orders > 0 ? ($count / $total_orders) * 100 : 0;
        $html .= '
        <tr>
            <td>' . ucfirst($status) . '</td>
            <td style="text-align: center;">' . $count . ' (' . number_format($percentage, 1) . '%)</td>
        </tr>';
    }
    
    $html .= '</table>';
} else {
    $html .= '<p style="font-style: italic; color: #666;">No order status data available for this period.</p>';
}

$html .= '<div class="subheader">Payment Status Distribution</div>';

if (!empty($payment_distribution)) {
    $html .= '
    <table>
        <tr>
            <th width="80%">Payment Status</th>
            <th width="20%" style="text-align: center;">Count</th>
        </tr>';
    
    foreach ($payment_distribution as $status => $count) {
        $percentage = $total_orders > 0 ? ($count / $total_orders) * 100 : 0;
        $html .= '
        <tr>
            <td>' . ucfirst($status) . '</td>
            <td style="text-align: center;">' . $count . ' (' . number_format($percentage, 1) . '%)</td>
        </tr>';
    }
    
    $html .= '</table>';
} else {
    $html .= '<p style="font-style: italic; color: #666;">No payment status data available for this period.</p>';
}

// Add footer
$html .= '
<div class="footer">
    <hr style="border: 0.5px solid #ddd; margin: 20px 0 10px 0;">
    <p>QuickBite Restaurant Management System | Report generated on ' . date('Y-m-d H:i:s') . '</p>
</div>';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('quickbite_sales_report_' . date('Y-m-d') . '.pdf', 'D');
exit();
}

// ========== your existing dashboard PHP continues below ==========
$conn = new mysqli("localhost", "root", "", "quickbite");

// Get filter parameters
$timeframe = isset($_GET['timeframe']) ? $_GET['timeframe'] : 'month';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

        // Set date range based on timeframe
        if ($timeframe === 'week') {
            $start_date = date('Y-m-d', strtotime('-7 days'));
            $end_date = date('Y-m-d');
        } elseif ($timeframe === 'month') {
            $start_date = date('Y-m-d', strtotime('-30 days'));
            $end_date = date('Y-m-d');
        } elseif ($timeframe === 'year') {
            $start_date = date('Y-m-d', strtotime('-1 year'));
            $end_date = date('Y-m-d');
        } elseif ($timeframe === 'custom' && (!empty($start_date) && !empty($end_date))) {
            // Custom date range is already set
        } else {
            // Default to month if custom dates are not provided
            $start_date = date('Y-m-d', strtotime('-30 days'));
            $end_date = date('Y-m-d');
            $timeframe = 'month';
        }

        // Build date condition for SQL queries
        $date_condition = "DATE(o.created_at) BETWEEN '$start_date' AND '$end_date'";

        // Total Revenue
        $total_revenue = 0;
        $res = $conn->query("SELECT SUM(total_amount) as total FROM orders o WHERE $date_condition AND payment_status = 'paid'");
        if ($res) {
            $total_revenue = $res->fetch_assoc()['total'] ?? 0;
        }

        // Total Orders
        $total_orders = 0;
        $res = $conn->query("SELECT COUNT(*) as count FROM orders o WHERE $date_condition");
        if ($res) {
            $total_orders = $res->fetch_assoc()['count'] ?? 0;
        }

        // Average Order Value
        $avg_order_value = $total_orders > 0 ? $total_revenue / $total_orders : 0;

        // New Customers
        $new_customers = 0;
        $res = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'customer' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'");
        if ($res) {
            $new_customers = $res->fetch_assoc()['count'] ?? 0;
        }

        // Popular Items
        $popular_items = [];
        $res = $conn->query("
            SELECT fi.item_name, SUM(oi.quantity) as total_quantity, SUM(oi.quantity * oi.price) as total_revenue
            FROM order_items oi 
            JOIN orders o ON oi.order_id = o.order_id 
            JOIN food_items fi ON oi.item_id = fi.item_id 
            WHERE $date_condition AND o.payment_status = 'paid'
            GROUP BY fi.item_id 
            ORDER BY total_quantity DESC 
            LIMIT 10
        ");

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $popular_items[] = $row;
            }
        }

        // Order Status Distribution
        $status_distribution = [];
        $res = $conn->query("
            SELECT order_status, COUNT(*) as count 
            FROM orders 
            WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
            GROUP BY order_status
        ");

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $status_distribution[$row['order_status']] = $row['count'];
            }
        }

        // Daily Revenue Data (for chart)
        $daily_revenue = [];
        $res = $conn->query("
            SELECT DATE(created_at) as date, SUM(total_amount) as revenue
            FROM orders 
            WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' AND payment_status = 'paid'
            GROUP BY DATE(created_at)
            ORDER BY date
        ");

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $daily_revenue[$row['date']] = $row['revenue'];
            }
        }

        // Payment Method Distribution
        $payment_distribution = [];
        $res = $conn->query("
            SELECT payment_status, COUNT(*) as count 
            FROM orders 
            WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
            GROUP BY payment_status
        ");

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $payment_distribution[$row['payment_status']] = $row['count'];
            }
        }

        $conn->close();
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Reports - Admin Dashboard</title>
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
                    min-height: 100vh;
                }
                
                .container {
                    max-width: 1400px;
                    margin: 0 auto;
                    padding: 20px;
                }
                
                .header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 20px;
                    padding-bottom: 15px;
                    border-bottom: 1px solid #ddd;
                }
                
                .header h1 {
                    color: var(--secondary);
                    font-size: 1.8rem;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                }
                
                .breadcrumb {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    color: #6c757d;
                    font-size: 0.9rem;
                }
                
                .breadcrumb a {
                    color: var(--primary);
                    text-decoration: none;
                }
                
                /* Filters Section */
                .filters {
                    background-color: white;
                    padding: 20px;
                    border-radius: 8px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                    margin-bottom: 20px;
                }
                
                .filters h2 {
                    margin-bottom: 15px;
                    color: var(--secondary);
                    font-size: 1.3rem;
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
                
                /* Stats Cards */
                .stats-cards {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                    gap: 20px;
                    margin-bottom: 20px;
                }
                
                .stat-card {
                    background-color: white;
                    border-radius: 8px;
                    padding: 20px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                    text-align: center;
                }
                
                .stat-card h3 {
                    font-size: 1.8rem;
                    margin-bottom: 10px;
                    color: var(--secondary);
                }
                
                .stat-card p {
                    color: #6c757d;
                    font-size: 0.9rem;
                }
                
                .stat-icon {
                    font-size: 2rem;
                    margin-bottom: 15px;
                    color: var(--primary);
                }
                
                /* Charts Section */
                .charts {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 20px;
                    margin-bottom: 20px;
                }
                
                .chart-container {
                    background-color: white;
                    border-radius: 8px;
                    padding: 20px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                    height: 400px;
                    display: flex;
                    flex-direction: column;
                }
                
                .chart-header {
                    margin-bottom: 15px;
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
                }
                
                .chart-canvas {
                    width: 100% !important;
                    height: 100% !important;
                }
                
                /* Tables Section */
                .tables {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 20px;
                    margin-bottom: 20px;
                }
                
                .table-container {
                    background-color: white;
                    border-radius: 8px;
                    padding: 20px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                    overflow-x: auto;
                }
                
                .table-header {
                    margin-bottom: 15px;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }
                
                .table-header h2 {
                    font-size: 1.2rem;
                    color: var(--secondary);
                    margin: 0;
                }
                
                table {
                    width: 100%;
                    border-collapse: collapse;
                }
                
                table th, table td {
                    padding: 12px 15px;
                    text-align: left;
                    border-bottom: 1px solid #eee;
                }
                
                table th {
                    background-color: #f8f9fa;
                    font-weight: 500;
                    color: var(--secondary);
                }
                
                /* Buttons */
                .btn {
                    padding: 10px 15px;
                    border-radius: 5px;
                    border: none;
                    cursor: pointer;
                    font-weight: 500;
                    transition: all 0.3s;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    gap: 5px;
                    text-decoration: none;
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
                
                .export-info {
                    background-color: #f8f9fa;
                    border-left: 4px solid var(--primary);
                    padding: 15px;
                    margin-top: 15px;
                    border-radius: 4px;
                }
                
                .export-info h3 {
                    margin-bottom: 10px;
                    color: var(--secondary);
                    font-size: 1.1rem;
                }
                
                .export-info ul {
                    padding-left: 20px;
                }
                
                .export-info li {
                    margin-bottom: 8px;
                }
                
                /* Responsive */
                @media (max-width: 1200px) {
                    .charts, .tables {
                        grid-template-columns: 1fr;
                    }
                }
                
                @media (max-width: 768px) {
                    .header {
                        flex-direction: column;
                        align-items: flex-start;
                        gap: 10px;
                    }
                    
                    .filter-form {
                        grid-template-columns: 1fr;
                    }
                    
                    .stats-cards {
                        grid-template-columns: 1fr 1fr;
                    }
                    
                    .chart-container {
                        height: 350px;
                    }
                    
                    .export-buttons {
                        flex-direction: column;
                    }
                }
                
                @media (max-width: 576px) {
                    .stats-cards {
                        grid-template-columns: 1fr;
                    }
                    
                    .chart-container {
                        height: 300px;
                        padding: 15px;
                    }
                    
                    .table-container {
                        padding: 15px;
                    }
                    
                    table th, table td {
                        padding: 10px;
                        font-size: 0.9rem;
                    }
                }
            </style>
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
        </head>
        <body>
            <div class="container">
                <!-- Header -->
                <div class="header">
                    <h1><i class="fas fa-chart-line"></i> Reports & Analytics</h1>
                    
                </div>
                
                <!-- Filters -->
                <div class="filters">
                    <h2><i class="fas fa-filter"></i> Filter Reports</h2>
                    <form method="GET" class="filter-form">
                        <div class="form-group">
                            <label for="timeframe">Timeframe</label>
                            <select id="timeframe" name="timeframe" class="form-control" onchange="this.form.submit()">
                                <option value="week" <?php echo $timeframe === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                                <option value="month" <?php echo $timeframe === 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                                <option value="year" <?php echo $timeframe === 'year' ? 'selected' : ''; ?>>Last 12 Months</option>
                                <option value="custom" <?php echo $timeframe === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                            </select>
                        </div>
                        
                        <?php if ($timeframe === 'custom'): ?>
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply Filters</button>
                            <a href="admin_reports.php" class="btn btn-secondary" style="margin-top: 10px;"><i class="fas fa-sync"></i> Reset</a>
                        </div>
                    </form>
                </div>
                
                <!-- Stats Cards -->
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                        <h3>₹<?php echo number_format($total_revenue, 2); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h3><?php echo $total_orders; ?></h3>
                        <p>Total Orders</p>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-tag"></i>
                        </div>
                        <h3>₹<?php echo number_format($avg_order_value, 2); ?></h3>
                        <p>Average Order Value</p>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3><?php echo $new_customers; ?></h3>
                        <p>New Customers</p>
                    </div>
                </div>
                
                <!-- Charts Section -->
                <div class="charts">
                    <div class="chart-container">
                        <div class="chart-header">
                            <h2>Revenue Trend</h2>
                        </div>
                        <div class="chart-wrapper">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="chart-container">
                        <div class="chart-header">
                            <h2>Order Status Distribution</h2>
                        </div>
                        <div class="chart-wrapper">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Tables Section -->
                <div class="tables">
                    <div class="table-container">
                        <div class="table-header">
                            <h2>Most Popular Items</h2>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Quantity Sold</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($popular_items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                    <td><?php echo $item['total_quantity']; ?></td>
                                    <td>₹<?php echo number_format($item['total_revenue'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($popular_items)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center;">No data available</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="table-container">
                        <div class="table-header">
                            <h2>Payment Status</h2>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Payment Status</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payment_distribution as $status => $count): 
                                    $percentage = $total_orders > 0 ? ($count / $total_orders) * 100 : 0;
                                ?>
                                <tr>
                                    <td><?php echo ucfirst($status); ?></td>
                                    <td><?php echo $count; ?></td>
                                    <td><?php echo number_format($percentage, 1); ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($payment_distribution)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center;">No data available</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Export Section -->
                <div class="filters">
                    <h2><i class="fas fa-download"></i> Export Reports</h2>
                    <div class="export-buttons" style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="?export=pdf&timeframe=<?php echo $timeframe; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> Export as PDF
                        </a>
                    </div>
                    
                    
                </div>
            </div>
            
            <script>
                // Revenue Trend Chart
                const revenueCtx = document.getElementById('revenueChart');
                const revenueChart = new Chart(revenueCtx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode(array_keys($daily_revenue)); ?>,
                        datasets: [{
                            label: 'Daily Revenue (₹)',
                            data: <?php echo json_encode(array_values($daily_revenue)); ?>,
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

                // Order Status Chart
                const statusCtx = document.getElementById('statusChart');
                const statusChart = new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: <?php echo json_encode(array_keys($status_distribution)); ?>,
                        datasets: [{
                            data: <?php echo json_encode(array_values($status_distribution)); ?>,
                            backgroundColor: [
                                'rgba(255, 140, 66, 0.8)',
                                'rgba(46, 64, 87, 0.8)',
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(220, 53, 69, 0.8)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            </script>
        </body>
        </html>