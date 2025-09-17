<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

/* ----------------- HANDLE PHOTO UPLOAD ----------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    header('Content-Type: application/json');

    $file = $_FILES['photo'];
    $uploadDir = "img/uploads/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type']);
        exit;
    }

    $fileName = 'profile_' . $user_id . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
    $filePath = $uploadDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // Fetch old photo
        $oldPhotoStmt = $conn->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
        $oldPhotoStmt->bind_param("i", $user_id);
        $oldPhotoStmt->execute();
        $oldResult = $oldPhotoStmt->get_result();
        $oldPhoto = $oldResult->fetch_assoc()['profile_pic'];

        // Delete old file if exists and not default
        if (!empty($oldPhoto) && $oldPhoto !== 'img/profile.jpeg' && file_exists($oldPhoto)) {
            unlink($oldPhoto);
        }

        // Save new photo
        $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE user_id = ?");
        $stmt->bind_param("si", $filePath, $user_id);
        $stmt->execute();

        // Update session
        $_SESSION['profile_pic'] = $filePath;

        echo json_encode(['success' => true, 'message' => 'Photo updated', 'photo' => $filePath]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'File upload failed']);
        exit;
    }
}

/* ----------------- HANDLE REMOVE PHOTO ----------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_photo'])) {
    header('Content-Type: application/json');

    // Fetch existing photo
    $oldPhotoStmt = $conn->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
    $oldPhotoStmt->bind_param("i", $user_id);
    $oldPhotoStmt->execute();
    $oldResult = $oldPhotoStmt->get_result();
    $oldPhoto = $oldResult->fetch_assoc()['profile_pic'];

    // Delete old file if exists
    if (!empty($oldPhoto) && $oldPhoto !== 'img/profile.jpeg' && file_exists($oldPhoto)) {
        unlink($oldPhoto);
    }

    // Reset to default
    $stmt = $conn->prepare("UPDATE users SET profile_pic = NULL WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $_SESSION['profile_pic'] = 'img/profile.jpeg';

    echo json_encode(['success' => true, 'message' => 'Photo removed', 'photo' => 'img/profile.jpeg']);
    exit;
}

/* ----------------- HANDLE PROFILE UPDATE ----------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username']) && !isset($_FILES['photo']) && !isset($_POST['remove_photo'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    // Validation
    if (empty($username) || empty($email)) {
        $response['message'] = "Username and email are required";
        echo json_encode($response);
        exit;
    }

    if (strlen($username) < 3) {
        $response['message'] = "Username must be at least 3 characters";
        echo json_encode($response);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = "Invalid email format";
        echo json_encode($response);
        exit;
    }

    if (!empty($phone) && !preg_match('/^\d{10}$/', $phone)) {
        $response['message'] = "Phone number must be 10 digits";
        echo json_encode($response);
        exit;
    }

    // Check duplicates
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
    $stmt->bind_param("ssi", $username, $email, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $response['message'] = "Username or email already exists";
        echo json_encode($response);
        exit;
    }

    // Update user
    $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ? WHERE user_id = ?");
    $stmt->bind_param("sssi", $username, $email, $phone, $user_id);
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = "Profile updated successfully";
        $response['user'] = [
            'username' => $username,
            'email' => $email,
            'phone' => $phone
        ];
    } else {
        $response['message'] = "Error updating profile: " . $conn->error;
    }

    echo json_encode($response);
    exit;
}

/* ----------------- FETCH USER DATA ----------------- */
$stmt = $conn->prepare("SELECT username, email, phone, profile_pic FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$profilePic = !empty($user['profile_pic']) ? $user['profile_pic'] : 'img/profile.jpeg';

// Ensure session fallback
if (empty($_SESSION['profile_pic']) || !file_exists($_SESSION['profile_pic'])) {
    $_SESSION['profile_pic'] = $profilePic;
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Profile Settings</title>
    <style>
        :root { --primary:#FF8C42; --secondary:#2E4057; --danger:#dc3545;}
        body { background-color:#f5f5f5; font-family:'Segoe UI',sans-serif;}
        .settings-container { max-width:800px; margin:20px auto; background:white; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); padding:2rem;}
        .avatar-container { display:flex; align-items:center; gap:1rem; margin-bottom:1.5rem;}
        .avatar { width:80px; height:80px; border-radius:50%; object-fit:cover;}
        .btn { padding:0.7rem 1.4rem; border-radius:5px; cursor:pointer; font-weight:500; }
        .btn-outline { border:1px solid var(--primary); color:var(--primary); background:none;}
        .btn-outline:hover { background:var(--primary); color:white;}
        .btn-primary { background:var(--primary); color:white; border:none;}
        .alert { display:none; padding:0.8rem; margin-bottom:1rem; border-radius:5px;}
        .alert-success { background:#d4edda; color:#155724;}
        .alert-danger { background:#f8d7da; color:#721c24;}
        label { display:block; margin-top:1rem; margin-bottom:0.4rem;}
        input[type="text"],input[type="email"],input[type="tel"] { width:100%; padding:0.8rem; border:1px solid #ddd; border-radius:5px; }
        .password-section { margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #eee;}
        .password-section h2 { color: var(--secondary); margin-bottom: 1rem; font-size: 1.25rem;}
    </style>
</head>
<body>
<div class="settings-container">
    <h1 style="margin-bottom:1.5rem;color:var(--secondary);">Profile Settings</h1>

    <div id="alert-message" class="alert"></div>

    <!-- Avatar -->
    <div class="avatar-container">
        <img src="<?php echo htmlspecialchars(!empty($_SESSION['profile_pic']) && file_exists($_SESSION['profile_pic']) 
            ? $_SESSION['profile_pic'] 
            : 'img/profile.jpeg'); ?>" alt="Profile" class="avatar" id="profile-img">
        <div>
            <input type="file" id="photo-input" accept="image/*" style="display:none;">
            <button type="button" class="btn btn-outline" id="change-photo-btn">Change Photo</button>
            <button type="button" class="btn btn-outline" id="remove-photo-btn">Remove Photo</button>
        </div>
    </div>

    <!-- Form -->
    <form id="profile-form">
        <label>Username</label>
        <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
        <label>Email</label>
        <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        <label>Phone</label>
        <input type="tel" name="phone" id="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
        <button type="submit" class="btn btn-primary" style="margin-top:1rem;">Save Changes</button>
        <div class="password-section">
            <h2>Password Settings</h2>
            <a href="forgotpass.php"><button type="button" class="btn btn-outline" id="change-password-btn">
                <i class="fas fa-lock"></i> Change Password
            </button></a>
        </div>
    </form>
</div>
<script>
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

        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitBtn.disabled = true;

        try {
            const response = await fetch(window.location.href, {  // SAME PAGE
                method: 'POST',
                body: new FormData(profileForm)
            });

            const data = await response.json();

            alertBox.textContent = data.message;
            alertBox.className = `alert alert-${data.success ? 'success' : 'danger'}`;
            alertBox.style.display = 'block';

            if (data.success) {
                document.getElementById('username').value = data.user.username;
                document.getElementById('email').value = data.user.email;
                document.getElementById('phone').value = data.user.phone || '';
            }
        } catch (error) {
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
                const response = await fetch(window.location.href, { // SAME PAGE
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
                const response = await fetch(window.location.href, { // SAME PAGE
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
                alertBox.textContent = 'Failed to remove photo.';
                alertBox.className = 'alert alert-danger';
                alertBox.style.display = 'block';
            }
        });
    }
}
document.addEventListener('DOMContentLoaded', initSettingsPage);
</script>

</body>
</html>
