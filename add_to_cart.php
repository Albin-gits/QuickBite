<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to add items to cart',
        'login_required' => true,
        'login_url' => 'login.php?redirect=' . urlencode($_SERVER['HTTP_REFERER'] ?? 'user_dashboard.php')
    ]);
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Get input data - works with both form-data and json requests
if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
    $data = json_decode(file_get_contents('php://input'), true);
    $itemId = isset($data['item_id']) ? intval($data['item_id']) : 0;
    $instructions = isset($data['instructions']) ? trim($data['instructions']) : '';
} else {
    $itemId = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
    $instructions = isset($_POST['instructions']) ? trim($_POST['instructions']) : '';
}

// Validate item exists and is available
$itemCheck = $conn->prepare("SELECT price FROM food_items WHERE item_id = ? AND is_active = TRUE AND is_in_stock = TRUE");
$itemCheck->bind_param("i", $itemId);
$itemCheck->execute();
$itemResult = $itemCheck->get_result();

if ($itemResult->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Item not available']);
    exit;
}
$item = $itemResult->fetch_assoc();

$conn->begin_transaction();
try {
    // Get or create cart for user
    $cartQuery = $conn->prepare("SELECT cart_id FROM carts WHERE user_id = ?");
    $cartQuery->bind_param("i", $_SESSION['user_id']);
    $cartQuery->execute();
    $cartResult = $cartQuery->get_result();

    if ($cartResult->num_rows === 0) {
        $createCart = $conn->prepare("INSERT INTO carts (user_id) VALUES (?)");
        $createCart->bind_param("i", $_SESSION['user_id']);
        $createCart->execute();
        $cartId = $conn->insert_id;
    } else {
        $cart = $cartResult->fetch_assoc();
        $cartId = $cart['cart_id'];
    }

    // Add or update item in cart
    $addItem = $conn->prepare("
        INSERT INTO cart_items (cart_id, item_id, quantity, price_at_addition, special_instructions)
        VALUES (?, ?, 1, ?, ?)
        ON DUPLICATE KEY UPDATE 
            quantity = quantity + 1,
            special_instructions = VALUES(special_instructions)
    ");
    $addItem->bind_param("iids", $cartId, $itemId, $item['price'], $instructions);
    $addItem->execute();

    // Get updated cart count
    $countQuery = $conn->prepare("SELECT SUM(quantity) as item_count FROM cart_items WHERE cart_id = ?");
    $countQuery->bind_param("i", $cartId);
    $countQuery->execute();
    $countResult = $countQuery->get_result();
    $count = $countResult->fetch_assoc()['item_count'] ?? 0;

    $conn->commit();

    echo json_encode([
        'success' => true,
        'cart_count' => $count,
        'message' => 'Item added to cart'
    ]);
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
$conn->close();
?>