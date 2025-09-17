<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "quickbite");

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action']; // 'approve' or 'reject'
    
    // Get request details
    $stmt = $conn->prepare("SELECT r.*, 
                          IF(r.request_type='category', c.category_name, i.item_name) as target_name,
                          u.username 
                          FROM status_requests r
                          LEFT JOIN categories c ON r.request_type='category' AND r.target_id = c.category_id
                          LEFT JOIN food_items i ON r.request_type='item' AND r.target_id = i.item_id
                          JOIN users u ON r.user_id = u.user_id
                          WHERE r.request_id = ?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($request) {
        if ($action === 'approve') {
            // Update status based on request type
            $new_status = $request['requested_action'] === 'enable' ? 1 : 0;
            
            if ($request['request_type'] === 'category') {
                $update = $conn->prepare("UPDATE categories SET is_active = ? WHERE category_id = ?");
            } else {
                $update = $conn->prepare("UPDATE food_items SET is_active = ? WHERE item_id = ?");
            }
            
            $update->bind_param("ii", $new_status, $request['target_id']);
            $update->execute();
            $update->close();
        }
        
        // Delete the request
        $delete = $conn->prepare("DELETE FROM status_requests WHERE request_id = ?");
        $delete->bind_param("i", $request_id);
        $delete->execute();
        $delete->close();
        
        $_SESSION['success_message'] = "Request processed successfully";
    } else {
        $_SESSION['error_message'] = "Request not found";
    }
    
    header("Location: admin_requests.php");
    exit();
}

// Fetch all pending requests with user details
$requests = $conn->query("SELECT r.*, 
                         IF(r.request_type='category', c.category_name, i.item_name) as target_name,
                         u.username as staff_name 
                         FROM status_requests r
                         LEFT JOIN categories c ON r.request_type='category' AND r.target_id = c.category_id
                         LEFT JOIN food_items i ON r.request_type='item' AND r.target_id = i.item_id
                         JOIN users u ON r.user_id = u.user_id
                         ORDER BY r.request_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - Status Requests</title>
    <style>
        :root {
            --primary: #FF8C42;
            --secondary: #2E4057;
            --light: #f8f9fa;
            --dark: #343a40;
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
            padding: 20px;
            padding-bottom: 80px;
        }
        
        
        
        .requests-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            padding: 1.5rem;
        }
        
        .request-card {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            margin-bottom: 1rem;
        }
        
        .request-card:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .request-card h3 {
            color: var(--secondary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .request-card p {
            margin-bottom: 0.5rem;
            color: #666;
        }
        
        .request-actions {
            display: flex;
            gap: 10px;
            margin-top: 1rem;
        }
        
        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .approve-btn {
            background-color: #28a745;
            color: white;
        }
        
        .reject-btn {
            background-color: #dc3545;
            color: white;
        }
        
        .request-type {
            background-color: var(--primary);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: var(--secondary);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: #666;
            font-size: 1rem;
        }
        
        @media (max-width: 768px) {
            .request-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>
    
    <div class="requests-container">
        <?php if ($requests->num_rows > 0): ?>
            <?php while($request = $requests->fetch_assoc()): ?>
                <div class="request-card">
                    <h3>
                        <span class="request-type">
                            <?php echo ucfirst($request['request_type']); ?>
                        </span>
                        <?php echo htmlspecialchars($request['target_name']); ?>
                    </h3>
                    <p>
                        <i class="fas fa-user"></i> Requested by: <?php echo htmlspecialchars($request['staff_name']); ?>
                    </p>
                    <p>
                        <i class="fas fa-clock"></i> Requested on: <?php echo $request['request_date']; ?>
                    </p>
                    <p>
                        <i class="fas fa-exchange-alt"></i> Action: 
                        <span style="color: <?php echo $request['requested_action'] === 'enable' ? '#28a745' : '#dc3545'; ?>">
                            <?php echo ucfirst($request['requested_action']); ?>
                        </span>
                    </p>
                    
                    <div class="request-actions">
                        <form method="POST">
                            <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                            <button type="submit" name="action" value="approve" class="action-btn approve-btn">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button type="submit" name="action" value="reject" class="action-btn reject-btn">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>All Clear!</h3>
                <p>There are no pending requests at this time.</p>
                <p>Check back later or return to your dashboard.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Auto-hide messages after 3 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 3000);
        
        // Confirm before processing request
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const action = this.querySelector('button[type="submit"][clicked=true]').value;
                if (!confirm(`Are you sure you want to ${action} this request?`)) {
                    e.preventDefault();
                }
            });
            
            // Track which button was clicked
            form.querySelectorAll('button[type="submit"]').forEach(btn => {
                btn.addEventListener('click', function() {
                    this.setAttribute('clicked', 'true');
                });
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();