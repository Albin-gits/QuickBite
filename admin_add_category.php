<?php
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

// DB Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$category = [
    'category_id' => '',
    'category_name' => '',
    'category_image' => '',
    'display_order' => 0,
    'is_edit' => false
];

// Check if we're editing an existing category
// When fetching category data for editing
if (isset($_GET['id'])) {
    $category_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $category = $result->fetch_assoc();
        $category['is_edit'] = true;
    }
    $stmt->close();
} else {
    // For new categories, calculate next display order
    $order_query = "SELECT MAX(display_order) as max_order FROM categories";
    $order_result = $conn->query($order_query);
    if ($order_result->num_rows > 0) {
        $row = $order_result->fetch_assoc();
        $category['display_order'] = $row['max_order'] + 1;
    }
}

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category['category_name'] = trim($_POST['category_name']);
    $category['display_order'] = intval($_POST['display_order']);
    
    // Validate inputs
    if (empty($category['category_name'])) {
        $error = "Category name is required";
    } else {
        // Handle file upload
        $target_dir = "img/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $image_path = $category['category_image'];
        if (isset($_FILES['category_image']) && $_FILES['category_image']['error'] == UPLOAD_ERR_OK) {
            $file_ext = pathinfo($_FILES['category_image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_ext;
            $target_file = $target_dir . 'category_' . $file_name;
            
            // Check if image file is a actual image
            $check = getimagesize($_FILES['category_image']['tmp_name']);
            if ($check !== false) {
                if (move_uploaded_file($_FILES['category_image']['tmp_name'], $target_file)) {
                    // Delete old image if it exists
                    if (!empty($category['category_image']) && file_exists($category['category_image'])) {
                        unlink($category['category_image']);
                    }
                    $image_path = $target_file;
                } else {
                    $error = "Sorry, there was an error uploading your file.";
                }
            } else {
                $error = "File is not an image.";
            }
        }
        
        if (empty($error)) {
            if ($category['is_edit']) {
                // Update existing category
                $stmt = $conn->prepare("UPDATE categories SET category_name = ?, category_image = ?, display_order = ? WHERE category_id = ?");
                $stmt->bind_param("ssii", $category['category_name'], $image_path, $category['display_order'], $category['category_id']);
                $success_message = "Category updated successfully!";
            } else {
                // Insert new category
                $stmt = $conn->prepare("INSERT INTO categories (category_name, category_image, display_order) VALUES (?, ?, ?)");
                $stmt->bind_param("ssi", $category['category_name'], $image_path, $category['display_order']);
                $success_message = "Category added successfully!";
            }
            
            if ($stmt->execute()) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $success_message]);
                exit;
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Error saving category']);
                exit;
            }
            $stmt->close();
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
    <title><?php echo $category['is_edit'] ? 'Edit' : 'Add'; ?> Category</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            padding: 2rem;
            margin-top: 0px; /* Adjust for fixed header */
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
        
        .form-group .file-input-label {
            display: inline-block;
            padding: 0.5rem 1rem;
            background-color: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .form-group .file-input-label:hover {
            background-color: #e0e0e0;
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
            transition: background-color 0.3s;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #e67e22;
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #1d2b3a;
        }
        
        .preview-image {
            max-width: 100%;
            max-height: 200px;
            margin-top: 1rem;
            display: none;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    
    <div class="form-container">
        <div class="form-header">
            <h1><?php echo $category['is_edit'] ? 'Edit' : 'Add New'; ?> Category</h1>
        </div>
        
        <div id="error-message" class="alert alert-danger" style="display: none;"></div>
        <div id="success-message" class="alert alert-success" style="display: none;"></div>
        
        <form id="categoryForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="category_id" value="<?php echo $category['category_id']; ?>">
            
            <div class="form-group">
                <label for="category_name">Category Name</label>
                <input type="text" id="category_name" name="category_name" value="<?php echo htmlspecialchars($category['category_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="category_image">Category Image</label>
                <input type="file" id="category_image" name="category_image" class="file-input" accept="image/*" onchange="previewImage(this)">
                <?php if (!empty($category['category_image'])): ?>
                    <img id="imagePreview" class="preview-image" src="<?php echo $category['category_image']; ?>" alt="Current Image" style="display: block;">
                <?php else: ?>
                    <img id="imagePreview" class="preview-image" src="#" alt="Preview" style="display: none;">
                <?php endif; ?>
            </div>
            
            <div class="form-group">
    <label for="display_order">Display Order</label>
    <input type="number" id="display_order" name="display_order" 
           value="<?php echo $category['display_order']; ?>" 
           <?php echo $category['is_edit'] ? 'readonly' : ''; ?>>
</div>
            
            <div class="form-actions">
                <a href="admin_menu_category.php" style="text-decoration:none;" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> <?php echo $category['is_edit'] ? 'Update' : 'Save'; ?> Category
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

        document.getElementById('categoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            const successDiv = document.getElementById('success-message');
            const errorDiv = document.getElementById('error-message');
            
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
                    successDiv.textContent = data.message;
                    successDiv.style.display = 'block';
                    errorDiv.style.display = 'none';
                    
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = 'admin_menu_category.php';
                    }, 3000);
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.style.display = 'block';
                    successDiv.style.display = 'none';
                }
            })
            .catch(error => {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.style.display = 'block';
                successDiv.style.display = 'none';
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    </script>
</body>
</html>