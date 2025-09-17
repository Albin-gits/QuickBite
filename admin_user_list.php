<?php
session_start();

// --- DB Connection ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Handle AJAX Toggle Request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    header('Content-Type: application/json');
    $user_id = intval($_POST['user_id']);

    $res = $conn->query("SELECT is_active FROM users WHERE user_id = $user_id");
    if ($res->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    $row = $res->fetch_assoc();
    $newStatus = $row['is_active'] ? 0 : 1;

    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE user_id = ?");
    $stmt->bind_param("ii", $newStatus, $user_id);
    $success = $stmt->execute();

    echo json_encode([
        'success' => $success,
        'new_status' => $newStatus,
        'message' => $success ? 'Status updated' : 'Error updating status'
    ]);
    exit;
}

// --- Handle Add User Request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    header('Content-Type: application/json');
    
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $user_type = $_POST['user_type'];
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($user_type)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    
    // Check if username or email already exists
    $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
    $check_stmt->bind_param("ss", $username, $email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
        exit;
    }
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user
    $insert_stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, phone, user_type) VALUES (?, ?, ?, ?, ?)");
    $insert_stmt->bind_param("sssss", $username, $email, $password_hash, $phone, $user_type);
    $success = $insert_stmt->execute();
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'User created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error creating user: ' . $conn->error]);
    }
    exit;
}

// --- Handle Get User Data for Editing ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['get_user'])) {
    header('Content-Type: application/json');
    $user_id = intval($_POST['user_id']);
    
    $stmt = $conn->prepare("SELECT user_id, username, email, phone, user_type, is_active FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    $user = $result->fetch_assoc();
    echo json_encode(['success' => true, 'user' => $user]);
    exit;
}

// --- Handle Update User Request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    header('Content-Type: application/json');
    
    $user_id = intval($_POST['user_id']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $user_type = $_POST['user_type'];
    $change_password = isset($_POST['change_password']) && $_POST['change_password'] === 'true';
    $password = $change_password ? $_POST['password'] : '';
    
    // Validation
    if (empty($username) || empty($email) || empty($user_type)) {
        echo json_encode(['success' => false, 'message' => 'Required fields are missing']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    if ($change_password && strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    
    // Check if username or email already exists (excluding current user)
    $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
    $check_stmt->bind_param("ssi", $username, $email, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
        exit;
    }
    
    // Update user
    if ($change_password) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ?, user_type = ?, password_hash = ? WHERE user_id = ?");
        $stmt->bind_param("sssssi", $username, $email, $phone, $user_type, $password_hash, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ?, user_type = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $username, $email, $phone, $user_type, $user_id);
    }
    
    $success = $stmt->execute();
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating user: ' . $conn->error]);
    }
    exit;
}

// --- Fetch Customers & Staff ---
$customers_result = $conn->query("SELECT user_id, username, email, phone, is_active FROM users WHERE user_type='customer' ORDER BY created_at DESC");
$staff_result = $conn->query("SELECT user_id, username, email, phone, is_active FROM users WHERE user_type='staff' ORDER BY created_at DESC");

// Initialize variables to avoid undefined errors
$customers = [];
$staff = [];

if ($customers_result) {
    while ($row = $customers_result->fetch_assoc()) {
        $customers[] = $row;
    }
}

if ($staff_result) {
    while ($row = $staff_result->fetch_assoc()) {
        $staff[] = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User & Staff Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
            --success: #28a745;
            --danger: #dc3545;
            --info: #17a2b8;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: #f5f5f5; 
            padding: 15px;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            overflow: hidden;
        }
        
        h1 { 
            color: var(--secondary); 
            margin-bottom: 20px;
            font-size: 1.8rem;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tabs { 
            display: flex; 
            gap: 5px; 
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 10px 15px; 
            border: none; 
            border-radius: 5px 5px 0 0; 
            cursor: pointer;
            background: #ddd; 
            font-weight: bold;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .tab-btn.active { 
            background: var(--secondary); 
            color: white;
        }
        
        .tab-btn:hover:not(.active) {
            background: #ccc;
        }
        
        .tab-content { 
            display: none; 
            background: white;
            border-radius: 5px;
            overflow: auto;
        }
        
        .tab-content.active { 
            display: block; 
        }
        
        .table-container {
            overflow-x: auto;
            width: 100%;
            margin-top: 15px;
            border: 1px solid #eee;
            border-radius: 5px;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            background: white; 
            min-width: 600px;
        }
        
        th, td { 
            padding: 12px 15px; 
            border-bottom: 1px solid #ddd; 
            text-align: left; 
            white-space: nowrap;
        }
        
        th { 
            background: var(--secondary); 
            color: white;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .btn { 
            padding: 8px 12px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-weight: 500;
            transition: all 0.2s ease;
            min-width: 100px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .btn-danger { 
            background: var(--primary); 
            color: white; 
        }
        
        .btn-danger:hover {
            background: #e67e00;
        }
        
        .btn-success { 
            background: var(--secondary); 
            color: white;
        }
        
        .btn-success:hover {
            background: #1a2d3f;
        }
        
        .btn-primary {
            background: var(--success);
            color: white;
        }
        
        .btn-primary:hover {
            background: #218838;
        }
        
        .btn-info {
            background: var(--info);
            color: white;
        }
        
        .btn-info:hover {
            background: #138496;
        }
        
        .status-active {
            color: var(--success);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-inactive {
            color: var(--danger);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .no-data {
            text-align: center;
            padding: 30px;
            color: #6c757d;
            font-style: italic;
        }
        
        /* Add User Form Styles */
        .add-user-form {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #eee;
        }
        
        .form-title {
            margin-bottom: 15px;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--secondary);
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(255, 140, 66, 0.2);
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }
        
        .modal-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: var(--secondary);
            color: white;
            border-radius: 8px 8px 0 0;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: white;
            cursor: pointer;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .password-toggle {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .password-toggle input {
            margin-right: 10px;
        }
        
        /* Alert Messages */
        .alert {
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            display: none;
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
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .container {
                padding: 15px;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            th, td {
                padding: 10px 12px;
                font-size: 0.9rem;
            }
            
            .btn {
                min-width: 80px;
                padding: 6px 10px;
                font-size: 0.8rem;
            }
            
            .add-user-form {
                padding: 15px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                width: 95%;
            }
        }
        
        @media (max-width: 576px) {
            .tabs {
                flex-direction: column;
                gap: 5px;
            }
            
            .tab-btn {
                border-radius: 5px;
                width: 100%;
            }
            
            th, td {
                padding: 8px 10px;
            }
            
            h1 {
                font-size: 1.3rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
            }
            
            .modal-footer {
                flex-direction: column;
            }
            
            .modal-footer .btn {
                width: 100%;
            }
        }
        
        /* Card view for mobile */
        .card-view {
            display: none;
        }
        
        .user-card {
            border: 1px solid #eee;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .user-card .field {
            display: flex;
            margin-bottom: 10px;
        }
        
        .user-card .field-label {
            font-weight: bold;
            min-width: 80px;
            color: var(--secondary);
        }
        
        .user-card .actions {
            margin-top: 15px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        @media (max-width: 768px) {
            .table-container {
                display: none;
            }
            
            .card-view {
                display: block;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1><i class="fas fa-users-cog"></i> User & Staff Management</h1>

    <!-- Alert Messages -->
    <div id="alertSuccess" class="alert alert-success"></div>
    <div id="alertError" class="alert alert-error"></div>

    <!-- Add User Form -->
    <div class="add-user-form">
        <h3 class="form-title"><i class="fas fa-user-plus"></i> Add New User</h3>
        <form id="addUserForm">
            <div class="form-grid">
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone">
                </div>
                <div class="form-group">
                    <label for="user_type">User Type *</label>
                    <select id="user_type" name="user_type" required>
                        <option value="">Select Type</option>
                        <option value="customer">Customer</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="reset" class="btn btn-danger">Clear</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add User
                </button>
            </div>
        </form>
    </div>

    <!-- Tabs -->
    <div class="tabs">
        <button class="tab-btn active" data-tab="customers">
            <i class="fas fa-users"></i> Customers
        </button>
        <button class="tab-btn" data-tab="staff">
            <i class="fas fa-user-tie"></i> Staff
        </button>
    </div>

    <!-- Customers Table -->
    <div id="customers" class="tab-content active">
        <h2><i class="fas fa-list"></i> Customer Users</h2>
        
        <?php if (empty($customers)): ?>
            <div class="no-data">
                <i class="fas fa-users fa-2x" style="margin-bottom: 15px;"></i>
                <p>No customer accounts found.</p>
            </div>
        <?php else: ?>
            <!-- Table view for larger screens -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($customers as $row) { ?>
                        <tr data-id="<?= $row['user_id'] ?>">
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['phone']) ?></td>
                            <td class="<?= $row['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <i class="fas fa-circle"></i> <?= $row['is_active'] ? 'Active' : 'Blocked' ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <button class="btn btn-info edit-btn" data-id="<?= $row['user_id'] ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn <?= $row['is_active'] ? 'btn-danger' : 'btn-success' ?> toggle-btn">
                                        <?= $row['is_active'] ? '<i class="fas fa-ban"></i> Block' : '<i class="fas fa-check"></i> Unblock' ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Card view for mobile -->
            <div class="card-view">
                <?php foreach ($customers as $row) { ?>
                <div class="user-card" data-id="<?= $row['user_id'] ?>">
                    <div class="field">
                        <span class="field-label">Username:</span>
                        <span class="field-value"><?= htmlspecialchars($row['username']) ?></span>
                    </div>
                    <div class="field">
                        <span class="field-label">Email:</span>
                        <span class="field-value"><?= htmlspecialchars($row['email']) ?></span>
                    </div>
                    <div class="field">
                        <span class="field-label">Phone:</span>
                        <span class="field-value"><?= htmlspecialchars($row['phone']) ?></span>
                    </div>
                    <div class="field">
                        <span class="field-label">Status:</span>
                        <span class="<?= $row['is_active'] ? 'status-active' : 'status-inactive' ?>">
                            <i class="fas fa-circle"></i> <?= $row['is_active'] ? 'Active' : 'Blocked' ?>
                        </span>
                    </div>
                    <div class="actions">
                        <button class="btn btn-info edit-btn" data-id="<?= $row['user_id'] ?>">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn <?= $row['is_active'] ? 'btn-danger' : 'btn-success' ?> toggle-btn">
                            <?= $row['is_active'] ? '<i class="fas fa-ban"></i> Block' : '<i class="fas fa-check"></i> Unblock' ?>
                        </button>
                    </div>
                </div>
                <?php } ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Staff Table -->
    <div id="staff" class="tab-content">
        <h2><i class="fas fa-list"></i> Staff Users</h2>
        
        <?php if (empty($staff)): ?>
            <div class="no-data">
                <i class="fas fa-user-tie fa-2x" style="margin-bottom: 15px;"></i>
                <p>No staff accounts found.</p>
            </div>
        <?php else: ?>
            <!-- Table view for larger screens -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($staff as $row) { ?>
                        <tr data-id="<?= $row['user_id'] ?>">
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['phone']) ?></td>
                            <td class="<?= $row['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                <i class="fas fa-circle"></i> <?= $row['is_active'] ? 'Active' : 'Blocked' ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <button class="btn btn-info edit-btn" data-id="<?= $row['user_id'] ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn <?= $row['is_active'] ? 'btn-danger' : 'btn-success' ?> toggle-btn">
                                        <?= $row['is_active'] ? '<i class="fas fa-ban"></i> Block' : '<i class="fas fa-check"></i> Unblock' ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Card view for mobile -->
            <div class="card-view">
                <?php foreach ($staff as $row) { ?>
                <div class="user-card" data-id="<?= $row['user_id'] ?>">
                    <div class="field">
                        <span class="field-label">Username:</span>
                        <span class="field-value"><?= htmlspecialchars($row['username']) ?></span>
                    </div>
                    <div class="field">
                        <span class="field-label">Email:</span>
                        <span class="field-value"><?= htmlspecialchars($row['email']) ?></span>
                    </div>
                    <div class="field">
                        <span class="field-label">Phone:</span>
                        <span class="field-value"><?= htmlspecialchars($row['phone']) ?></span>
                    </div>
                    <div class="field">
                        <span class="field-label">Status:</span>
                        <span class="<?= $row['is_active'] ? 'status-active' : 'status-inactive' ?>">
                            <i class="fas fa-circle"></i> <?= $row['is_active'] ? 'Active' : 'Blocked' ?>
                        </span>
                    </div>
                    <div class="actions">
                        <button class="btn btn-info edit-btn" data-id="<?= $row['user_id'] ?>">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn <?= $row['is_active'] ? 'btn-danger' : 'btn-success' ?> toggle-btn">
                            <?= $row['is_active'] ? '<i class="fas fa-ban"></i> Block' : '<i class="fas fa-check"></i> Unblock' ?>
                        </button>
                    </div>
                </div>
                <?php } ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal" id="editUserModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i> Edit User</h3>
            <button class="close-modal">&times;</button>
        </div>
        <div class="modal-body">
            <form id="editUserForm">
                <input type="hidden" id="edit_user_id" name="user_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_username">Username *</label>
                        <input type="text" id="edit_username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email *</label>
                        <input type="email" id="edit_email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Phone</label>
                        <input type="tel" id="edit_phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="edit_user_type">User Type *</label>
                        <select id="edit_user_type" name="user_type" required>
                            <option value="">Select Type</option>
                            <option value="customer">Customer</option>
                            <option value="staff">Staff</option>
                        </select>
                    </div>
                </div>
                <div class="password-toggle">
                    <input type="checkbox" id="change_password" name="change_password" value="true">
                    <label for="change_password">Change Password</label>
                </div>
                <div class="form-group" id="password_field" style="display: none;">
                    <label for="edit_password">New Password *</label>
                    <input type="password" id="edit_password" name="password" minlength="6">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-danger" id="cancelEdit">Cancel</button>
            <button type="button" class="btn btn-primary" id="saveUserChanges">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </div>
    </div>
</div>

<script>
// Tab Switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(tc => tc.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(btn.dataset.tab).classList.add('active');
    });
});

// Toggle Button Handler
function setupToggleButtons() {
    document.querySelectorAll('.toggle-btn').forEach(button => {
        button.addEventListener('click', function() {
            const card = this.closest('.user-card');
            const row = this.closest('tr');
            const element = card || row;
            const userId = element.dataset.id;

            const formData = new FormData();
            formData.append('toggle_user', '1');
            formData.append('user_id', userId);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Update status text
                    const statusElement = element.querySelector('.status-active, .status-inactive');
                    if (statusElement) {
                        if (data.new_status == 1) {
                            statusElement.innerHTML = '<i class="fas fa-circle"></i> Active';
                            statusElement.className = 'status-active';
                        } else {
                            statusElement.innerHTML = '<i class="fas fa-circle"></i> Blocked';
                            statusElement.className = 'status-inactive';
                        }
                    }
                    
                    // Update button
                    if (data.new_status == 1) {
                        this.innerHTML = '<i class="fas fa-ban"></i> Block';
                        this.className = 'btn btn-danger toggle-btn';
                    } else {
                        this.innerHTML = '<i class="fas fa-check"></i> Unblock';
                        this.className = 'btn btn-success toggle-btn';
                    }
                } else {
                    showAlert(data.message, 'error');
                }
            });
        });
    });
}

// Edit Button Handler
function setupEditButtons() {
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function() {
            const userId = this.dataset.id;
            
            // Show loading state
            const modal = document.getElementById('editUserModal');
            const modalBody = modal.querySelector('.modal-body');
            modalBody.innerHTML = '<div style="text-align: center; padding: 20px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading user data...</p></div>';
            modal.style.display = 'flex';
            
            // Fetch user data
            const formData = new FormData();
            formData.append('get_user', '1');
            formData.append('user_id', userId);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Populate the form with user data
                    modalBody.innerHTML = `
                        <form id="editUserForm">
                            <input type="hidden" id="edit_user_id" name="user_id" value="${data.user.user_id}">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="edit_username">Username *</label>
                                    <input type="text" id="edit_username" name="username" value="${data.user.username}" required>
                                </div>
                                <div class="form-group">
                                    <label for="edit_email">Email *</label>
                                    <input type="email" id="edit_email" name="email" value="${data.user.email}" required>
                                </div>
                                <div class="form-group">
                                    <label for="edit_phone">Phone</label>
                                    <input type="tel" id="edit_phone" name="phone" value="${data.user.phone || ''}">
                                </div>
                                <div class="form-group">
                                    <label for="edit_user_type">User Type *</label>
                                    <select id="edit_user_type" name="user_type" required>
                                        <option value="">Select Type</option>
                                        <option value="customer" ${data.user.user_type === 'customer' ? 'selected' : ''}>Customer</option>
                                        <option value="staff" ${data.user.user_type === 'staff' ? 'selected' : ''}>Staff</option>
                                    </select>
                                </div>
                            </div>
                            <div class="password-toggle">
                                <input type="checkbox" id="change_password" name="change_password" value="true">
                                <label for="change_password">Change Password</label>
                            </div>
                            <div class="form-group" id="password_field" style="display: none;">
                                <label for="edit_password">New Password *</label>
                                <input type="password" id="edit_password" name="password" minlength="6">
                            </div>
                        </form>
                    `;
                    
                    // Set up the password toggle
                    document.getElementById('change_password').addEventListener('change', function() {
                        const passwordField = document.getElementById('password_field');
                        passwordField.style.display = this.checked ? 'block' : 'none';
                    });
                } else {
                    modalBody.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
                }
            })
            .catch(error => {
                modalBody.innerHTML = `<div class="alert alert-error">Error loading user data</div>`;
            });
        });
    });
}

// Save User Changes
document.getElementById('saveUserChanges').addEventListener('click', function() {
    const formData = new FormData();
    formData.append('update_user', '1');
    formData.append('user_id', document.getElementById('edit_user_id').value);
    formData.append('username', document.getElementById('edit_username').value);
    formData.append('email', document.getElementById('edit_email').value);
    formData.append('phone', document.getElementById('edit_phone').value);
    formData.append('user_type', document.getElementById('edit_user_type').value);
    
    const changePassword = document.getElementById('change_password').checked;
    formData.append('change_password', changePassword);
    
    if (changePassword) {
        formData.append('password', document.getElementById('edit_password').value);
    }
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            document.getElementById('editUserModal').style.display = 'none';
            // Reload the page to see the updated user data
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showAlert(data.message, 'error');
        }
    })
    .catch(error => {
        showAlert('An error occurred. Please try again.', 'error');
    });
});

// Add User Form Handler
document.getElementById('addUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('add_user', '1');
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            this.reset();
            // Reload the page to see the new user
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showAlert(data.message, 'error');
        }
    })
    .catch(error => {
        showAlert('An error occurred. Please try again.', 'error');
    });
});

// Modal Controls
document.querySelectorAll('.close-modal, #cancelEdit').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('editUserModal').style.display = 'none';
    });
});

// Show Alert Message
function showAlert(message, type) {
    const alertSuccess = document.getElementById('alertSuccess');
    const alertError = document.getElementById('alertError');
    
    if (type === 'success') {
        alertSuccess.textContent = message;
        alertSuccess.style.display = 'block';
        alertError.style.display = 'none';
        
        // Auto-hide after 3 seconds
        setTimeout(() => {
            alertSuccess.style.display = 'none';
        }, 3000);
    } else {
        alertError.textContent = message;
        alertError.style.display = 'block';
        alertSuccess.style.display = 'none';
    }
}

// Initialize buttons
setupToggleButtons();
setupEditButtons();
</script>
</body>
</html>