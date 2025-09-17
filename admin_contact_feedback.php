<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch contact submissions
$contact_query = "SELECT * FROM contact_submissions ORDER BY submission_date DESC";
$contact_result = $conn->query($contact_query);
$contact_count = $contact_result->num_rows;

// Fetch feedback submissions
$feedback_query = "SELECT * FROM feedback_submissions ORDER BY submission_date DESC";
$feedback_result = $conn->query($feedback_query);
$feedback_count = $feedback_result->num_rows;

// Handle delete requests
if (isset($_GET['delete'])) {
    $type = $_GET['type'];
    $id = $_GET['id'];
    
    if ($type === 'contact') {
        $delete_query = "DELETE FROM contact_submissions WHERE submission_id = ?";
    } else {
        $delete_query = "DELETE FROM feedback_submissions WHERE feedback_id = ?";
    }
    
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Record deleted successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting record: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Handle AJAX request for details
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_details') {
    $id = $_GET['id'] ?? 0;
    $type = $_GET['type'] ?? '';
    
    if ($type === 'contact') {
        $query = "SELECT * FROM contact_submissions WHERE submission_id = ?";
    } else {
        $query = "SELECT * FROM feedback_submissions WHERE feedback_id = ?";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        echo json_encode(['success' => true, 'data' => $data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Record not found']);
    }
    
    $stmt->close();
    $conn->close();
    exit;
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Contact & Feedback Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background: #f5f5f5;
            color: #333;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        
        
        .page-title {
            text-align: center;
            margin: 2rem 0;
            color: #2E4057;
        }
        
        .toggle-buttons {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
            border-bottom: 1px solid #ddd;
        }
        
        .toggle-btn {
            padding: 1rem 2rem;
            background: none;
            border: none;
            font-size: 1.1rem;
            font-weight: 600;
            color: #777;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .toggle-btn.active {
            color: #FF8C42;
        }
        
        .toggle-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: #FF8C42;
        }
        
        .content-section {
            display: none;
            animation: fadeIn 0.5s ease;
        }
        
        .content-section.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .search-box {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .search-input {
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 300px;
            font-size: 1rem;
        }
        
        .entries-count {
            font-weight: 600;
            color: #2E4057;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .data-table th {
            background-color: #2E4057;
            color: white;
            padding: 1rem;
            text-align: left;
        }
        
        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .data-table tr:hover {
            background-color: #f9f9f9;
        }
        
        .rating {
            display: flex;
            color: #FF8C42;
        }
        
        .message-preview {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .badge {
            display: inline-block;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge-compliment {
            background-color: #dff0d8;
            color: #3c763d;
        }
        
        .badge-suggestion {
            background-color: #d9edf7;
            color: #31708f;
        }
        
        .badge-complaint {
            background-color: #f2dede;
            color: #a94442;
        }
        
        .badge-other {
            background-color: #fcf8e3;
            color: #8a6d3b;
        }
        
        .action-btn {
            padding: 0.5rem 1rem;
            background: none;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .action-btn.view {
            color: #2E4057;
        }
        
        .action-btn.view:hover {
            background-color: #2E4057;
            color: white;
        }
        
        .action-btn.delete {
            color: #a94442;
        }
        
        .action-btn.delete:hover {
            background-color: #a94442;
            color: white;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 2rem;
            gap: 0.5rem;
        }
        
        .pagination-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            background: white;
            cursor: pointer;
            border-radius: 4px;
        }
        
        .pagination-btn.active {
            background-color: #FF8C42;
            color: white;
            border-color: #FF8C42;
        }
        
        .no-data {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 8px;
            color: #777;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            padding: 2rem;
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #777;
        }
        
        .modal-title {
            margin-bottom: 1.5rem;
            color: #2E4057;
        }
        
        .detail-row {
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .detail-label {
            font-weight: 600;
            color: #2E4057;
            margin-bottom: 0.5rem;
        }
        
        .detail-value {
            color: #555;
        }
        
        .message {
            margin: 1rem 0;
            padding: 0.8rem;
            border-radius: 5px;
        }
        
        .success {
            background: #dff0d8;
            color: #3c763d;
            border: 1px solid #d6e9c6;
        }
        .message {
    transition: opacity 0.5s ease;
}
        .error {
            background: #f2dede;
            color: #a94442;
            border: 1px solid #ebccd1;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .search-box {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .search-input {
                width: 100%;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    
    <div class="container">
        
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message <?php echo $_SESSION['message_type']; ?>">
                <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
                unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="toggle-buttons">
            <button class="toggle-btn active" data-target="contact-content">Inquiries</button>
            <button class="toggle-btn" data-target="feedback-content">Feedbacks</button>
        </div>
        
        <!-- Contact Submissions Section -->
        <div id="contact-content" class="content-section active">
            <div class="search-box">
                
                <div class="entries-count">Total: <span id="contact-count"><?php echo $contact_count; ?></span> entries</div>
            </div>
            
            <?php if ($contact_count > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Message</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $contact_result->fetch_assoc()): ?>
                    <tr>
                        
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td class="message-preview" title="<?php echo htmlspecialchars($row['message']); ?>">
                            <?php echo strlen($row['message']) > 50 ? substr($row['message'], 0, 50) . '...' : $row['message']; ?>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($row['submission_date'])); ?></td>
                        <td>
                            <button class="action-btn view" data-id="<?php echo $row['submission_id']; ?>" data-type="contact">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn delete" data-id="<?php echo $row['submission_id']; ?>" data-type="contact">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                <p>No Inquiries found.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Feedback Submissions Section -->
        <div id="feedback-content" class="content-section">
            <div class="search-box">
                
                <div class="entries-count">Total: <span id="feedback-count"><?php echo $feedback_count; ?></span> entries</div>
            </div>
            
            <?php if ($feedback_count > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                     
                        <th>Name</th>
                        <th>Email</th>
                        <th>Rating</th>
                        <th>Type</th>
                        <th>Message Preview</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $feedback_result->fetch_assoc()): ?>
                    <tr>
                        
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td>
                            <div class="rating">
                                <?php
                                $rating = $row['rating'];
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $rating) {
                                        echo '<i class="fas fa-star"></i>';
                                    } else {
                                        echo '<i class="far fa-star"></i>';
                                    }
                                }
                                ?>
                            </div>
                        </td>
                        <td>
                            <?php
                            $badge_class = '';
                            switch ($row['feedback_type']) {
                                case 'compliment':
                                    $badge_class = 'badge-compliment';
                                    break;
                                case 'suggestion':
                                    $badge_class = 'badge-suggestion';
                                    break;
                                case 'complaint':
                                    $badge_class = 'badge-complaint';
                                    break;
                                default:
                                    $badge_class = 'badge-other';
                            }
                            ?>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($row['feedback_type']); ?></span>
                        </td>
                        <td class="message-preview" title="<?php echo htmlspecialchars($row['message']); ?>">
                            <?php echo strlen($row['message']) > 50 ? substr($row['message'], 0, 50) . '...' : $row['message']; ?>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($row['submission_date'])); ?></td>
                        <td>
                            <button class="action-btn view" data-id="<?php echo $row['feedback_id']; ?>" data-type="feedback">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn delete" data-id="<?php echo $row['feedback_id']; ?>" data-type="feedback">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                <p>No feedbacks found.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Detail Modal -->
    <div class="modal" id="detail-modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2 class="modal-title" id="modal-title">Submission Details</h2>
            <div id="modal-content">
                <!-- Content will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <script>
        // Toggle between contact and feedback sections
        document.querySelectorAll('.toggle-btn').forEach(button => {
            button.addEventListener('click', () => {
                // Update active button
                document.querySelectorAll('.toggle-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                button.classList.add('active');
                
                // Show corresponding content
                const target = button.getAttribute('data-target');
                document.querySelectorAll('.content-section').forEach(section => {
                    section.classList.remove('active');
                });
                document.getElementById(target).classList.add('active');
            });
        });
        
        // Modal functionality
        const modal = document.getElementById('detail-modal');
        const closeModal = document.querySelector('.close-modal');
        
        document.querySelectorAll('.action-btn.view').forEach(button => {
            button.addEventListener('click', () => {
                const id = button.getAttribute('data-id');
                const type = button.getAttribute('data-type');
                fetchDetails(id, type);
            });
        });
        
        // Delete functionality
        document.querySelectorAll('.action-btn.delete').forEach(button => {
            button.addEventListener('click', () => {
                const id = button.getAttribute('data-id');
                const type = button.getAttribute('data-type');
                
                if (confirm('Are you sure you want to delete this record?')) {
                    window.location.href = `?delete=1&type=${type}&id=${id}`;
                }
            });
        });
        
        closeModal.addEventListener('click', () => {
            modal.style.display = 'none';
        });
        
        window.addEventListener('click', (event) => {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        function fetchDetails(id, type) {
            const modalTitle = document.getElementById('modal-title');
            const modalContent = document.getElementById('modal-content');
            
            // Show loading state
            modalTitle.textContent = 'Loading...';
            modalContent.innerHTML = '<p>Please wait while we fetch the details.</p>';
            modal.style.display = 'flex';
            
            // Make AJAX request to fetch details
            const xhr = new XMLHttpRequest();
            xhr.open('GET', `?ajax=get_details&id=${id}&type=${type}`, true);
            xhr.onload = function() {
                if (this.status === 200) {
                    try {
                        const data = JSON.parse(this.responseText);
                        
                        if (data.success) {
                            modalTitle.textContent = `${type === 'contact' ? 'Inquiry' : 'Feedback'} Submission`;
                            
                            let html = '';
                            for (const [key, value] of Object.entries(data.data)) {
                                if (key === 'message') {
                                    html += `
                                        <div class="detail-row">
                                            <div class="detail-label">${key.charAt(0).toUpperCase() + key.slice(1)}</div>
                                            <div class="detail-value">${value}</div>
                                        </div>
                                    `;
                                } else if (key === 'rating' && type === 'feedback') {
                                    let stars = '';
                                    for (let i = 1; i <= 5; i++) {
                                        stars += i <= value 
                                            ? '<i class="fas fa-star"></i>' 
                                            : '<i class="far fa-star"></i>';
                                    }
                                    html += `
                                        <div class="detail-row">
                                            <div class="detail-label">${key.charAt(0).toUpperCase() + key.slice(1)}</div>
                                            <div class="detail-value">
                                                <div class="rating">${stars}</div>
                                            </div>
                                        </div>
                                    `;
                                } else if (key === 'feedback_type' && type === 'feedback') {
                                    let badgeClass = '';
                                    switch(value) {
                                        case 'compliment':
                                            badgeClass = 'badge-compliment';
                                            break;
                                        case 'suggestion':
                                            badgeClass = 'badge-suggestion';
                                            break;
                                        case 'complaint':
                                            badgeClass = 'badge-complaint';
                                            break;
                                        default:
                                            badgeClass = 'badge-other';
                                    }
                                    html += `
                                        <div class="detail-row">
                                            <div class="detail-label">Type</div>
                                            <div class="detail-value">
                                                <span class="badge ${badgeClass}">${value.charAt(0).toUpperCase() + value.slice(1)}</span>
                                            </div>
                                        </div>
                                    `;
                                } else if (key !== 'submission_id' && key !== 'feedback_id' & key !== 'user_id') {
                                    html += `
                                        <div class="detail-row">
                                            <div class="detail-label">${key.charAt(0).toUpperCase() + key.slice(1)}</div>
                                            <div class="detail-value">${value}</div>
                                        </div>
                                    `;
                                }
                            }
                            
                            modalContent.innerHTML = html;
                        } else {
                            modalTitle.textContent = 'Error';
                            modalContent.innerHTML = `<p>${data.message}</p>`;
                        }
                    } catch (e) {
                        modalTitle.textContent = 'Error';
                        modalContent.innerHTML = '<p>Error parsing response. Please try again.</p>';
                    }
                } else {
                    modalTitle.textContent = 'Error';
                    modalContent.innerHTML = '<p>Failed to fetch details. Please try again.</p>';
                }
            };
            xhr.onerror = function() {
                modalTitle.textContent = 'Error';
                modalContent.innerHTML = '<p>Request failed. Please check your connection.</p>';
            };
            xhr.send();
        }
        // Auto-dismiss messages after 3 seconds
setTimeout(function() {
    const messages = document.querySelectorAll('.message');
    messages.forEach(message => {
        message.style.opacity = '0';
        setTimeout(() => {
            message.style.display = 'none';
        }, 500);
    });
}, 3000);
        // Search functionality
        const contactSearch = document.getElementById('contact-search');
        const feedbackSearch = document.getElementById('feedback-search');
        
        contactSearch.addEventListener('keyup', () => {
            filterTable('contact-content', contactSearch.value);
        });
        
        feedbackSearch.addEventListener('keyup', () => {
            filterTable('feedback-content', feedbackSearch.value);
        });
        
        function filterTable(sectionId, query) {
            const table = document.querySelector(`#${sectionId} table`);
            if (!table) return;
            
            const rows = table.querySelectorAll('tbody tr');
            let visibleCount = 0;
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query.toLowerCase())) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Update count
            document.querySelector(`#${sectionId} .entries-count span`).textContent = visibleCount;
        }
    </script>
</body>
</html>