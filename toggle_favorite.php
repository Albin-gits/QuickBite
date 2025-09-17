<?php
session_start();
header('Content-Type: application/json'); // Tell browser it's JSON
ob_start(); // Prevent accidental output

// --- DB CONNECTION ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit;
}
// ----------------------

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'login_required' => true,
        'login_url' => 'login.php?redirect=' . urlencode($_SERVER['HTTP_REFERER'] ?? 'user_dashboard.php')
    ]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$item_id = intval($data['item_id']);
$action = $data['action']; // 'add' or 'remove'
$user_id = $_SESSION['user_id'];

$response = ['success' => false];

try {
    if ($action === 'add') {
        // Check if already favorited
        $stmt = $conn->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND item_id = ?");
        $stmt->bind_param("ii", $user_id, $item_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO favorites (user_id, item_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $user_id, $item_id);
            if ($stmt->execute()) {
                $response = [
                    'success' => true,
                    'message' => 'Added to favorites'
                ];
            }
        } else {
            $response = [
                'success' => true,
                'message' => 'Already in favorites'
            ];
        }
    } elseif ($action === 'remove') {
        $stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND item_id = ?");
        $stmt->bind_param("ii", $user_id, $item_id);
        if ($stmt->execute()) {
            $response = [
                'success' => true,
                'message' => 'Removed from favorites'
            ];
        }
    }
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
$conn->close();
ob_end_flush();
?>
