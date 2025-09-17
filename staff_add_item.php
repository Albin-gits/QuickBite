<?php
session_start();

if (!isset($_SESSION['staff_logged_in'])) {
    header("Location: login.php");
    exit();
}

// DB Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get category ID and item ID
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Initialize item data
$item = [
    'item_id' => '',
    'item_name' => '',
    'price' => '',
    'image_path' => '',
    'is_in_stock' => 1,
    'is_edit' => false
];

// Fetch item data if editing
if ($item_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM food_items WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $item = $result->fetch_assoc();
        $item['is_edit'] = true;
        $item['is_in_stock'] = $item['is_in_stock'] ?? 1;
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item['item_name'] = trim($_POST['item_name']);
    $item['price'] = floatval($_POST['price']);
    $item['is_in_stock'] = isset($_POST['is_in_stock']) ? 1 : 0;
    
    // Validate inputs
    if (empty($item['item_name'])) {
        $error = "Item name is required";
    } elseif (empty($item['price']) || $item['price'] <= 0) {
        $error = "Price must be greater than 0";
    } else {
        // Handle file upload
        $target_dir = "img/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $image_path = $item['image_path'];
        if (isset($_FILES['image_path']) && $_FILES['image_path']['error'] == UPLOAD_ERR_OK) {
            $file_ext = pathinfo($_FILES['image_path']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_ext;
            $target_file = $target_dir . $file_name;
            
            if (getimagesize($_FILES['image_path']['tmp_name']) !== false) {
                if (move_uploaded_file($_FILES['image_path']['tmp_name'], $target_file)) {
                    if (!empty($item['image_path']) && file_exists($item['image_path'])) {
                        unlink($item['image_path']);
                    }
                    $image_path = $target_file;
                } else {
                    $error = "Error uploading file";
                }
            } else {
                $error = "File is not an image";
            }
        }
        
        if (!$item['is_edit'] && empty($image_path) && empty($_FILES['image_path']['name'])) {
            $error = "Item image is required";
        }
        
        if (empty($error)) {
        if ($item['is_edit']) {
            $stmt = $conn->prepare("UPDATE food_items SET item_name = ?, price = ?, image_path = ?, is_in_stock = ? WHERE item_id = ?");
            $stmt->bind_param("sdsii", $item['item_name'], $item['price'], $image_path, $item['is_in_stock'], $item['item_id']);
            $success_message = "Item updated successfully!";
        } else {
            $stmt = $conn->prepare("INSERT INTO food_items (item_name, price, image_path, is_in_stock, category_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sdsii", $item['item_name'], $item['price'], $image_path, $item['is_in_stock'], $category_id);
            $success_message = "Item added successfully!";
        }

        if ($stmt->execute()) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'message' => $success_message,
        'redirect' => 'staff_menu_item.php?category_id=' . $category_id // Add redirect URL
    ]);
    exit;
} else {
            echo json_encode(['success' => false, 'message' => "Error saving item: " . $conn->error]);
            exit();
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => $error]);
        exit();
    }
}
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $item['is_edit'] ? 'Edit' : 'Add'; ?> Food Item</title>
    <style>
        /* Your existing CSS styles remain exactly the same */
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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            
        }
        
        
        
        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            padding: 2rem;
            margin-top: 10px;
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .form-header h1 {
            color: var(--secondary);
            margin-bottom: 0.5rem;
        }
        
        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
            display: none;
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
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--secondary);
            font-weight: 500;
        }
        
        .form-group input, 
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .form-group .file-input {
            padding: 0.5rem;
        }
        
        .form-group .checkbox-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-group .checkbox-container input {
            width: auto;
        }
        
        .preview-image {
            max-width: 100%;
            max-height: 200px;
            margin-top: 1rem;
            display: none;
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>

    
    <div class="form-container">
        <div class="form-header">
            <h1><?php echo $item['is_edit'] ? 'Edit' : 'Add New'; ?> Food Item</h1>
        </div>
        
        <div id="error-message" class="alert alert-danger" style="display: <?php echo isset($error) ? 'block' : 'none'; ?>;">
            <?php echo isset($error) ? $error : ''; ?>
        </div>
        
        <form id="itemForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
            
            <div class="form-group">
                <label for="item_name">Item Name *</label>
                <input type="text" id="item_name" name="item_name" value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="price">Price (₹) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $item['price']; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="image_path">Item Image <?php echo !$item['is_edit'] ? '*' : ''; ?></label>
                <input type="file" id="image_path" name="image_path" class="file-input" accept="image/*" onchange="previewImage(this)" <?php echo !$item['is_edit'] ? 'required' : ''; ?>>
                <?php if (!empty($item['image_path'])): ?>
                    <img id="imagePreview" class="preview-image" src="<?php echo $item['image_path']; ?>" alt="Current Image" style="display: block;">
                <?php else: ?>
                    <img id="imagePreview" class="preview-image" src="#" alt="Preview" style="display: none;">
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <div class="checkbox-container">
                    <input type="checkbox" id="is_in_stock" name="is_in_stock" value="1" <?php echo $item['is_in_stock'] ? 'checked' : ''; ?>>
                    <label for="is_in_stock">In Stock</label>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="javascript:history.back()" style="text-decoration:none;" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> <?php echo $item['is_edit'] ? 'Update' : 'Save'; ?> Item
                </button>
            </div>
        </form>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const file = input.files[0];
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            
            if (file) {
                reader.readAsDataURL(file);
            }
        }

        document.getElementById('itemForm').addEventListener('submit', function(e) {
            const itemName = document.getElementById('item_name').value.trim();
            const price = document.getElementById('price').value;
            const imageInput = document.getElementById('image_path');
            
            if (!itemName) {
                e.preventDefault();
                alert('Item name is required');
                return;
            }
            
            if (!price || parseFloat(price) <= 0) {
                e.preventDefault();
                alert('Price must be greater than 0');
                return;
            }
            
            <?php if (!$item['is_edit']): ?>
            if (!imageInput.files || imageInput.files.length === 0) {
                e.preventDefault();
                alert('Item image is required');
                return;
            }
            <?php endif; ?>
        });
        document.getElementById('itemForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    const errorDiv = document.getElementById('error-message');
    errorDiv.style.display = 'none';

    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    submitBtn.disabled = true;

    const formData = new FormData(this);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show green success message
            errorDiv.className = 'alert alert-success';
            errorDiv.textContent = data.message;
            errorDiv.style.display = 'block';

            // Redirect to the URL provided in the response
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500); // 1.5 second delay before redirect
            }
        } else {
            errorDiv.className = 'alert alert-danger';
            errorDiv.textContent = data.message;
            errorDiv.style.display = 'block';
        }
    })
    .catch(() => {
        errorDiv.className = 'alert alert-danger';
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.style.display = 'block';
    })
    .finally(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});
    </script>
</body>
</html>