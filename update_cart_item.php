<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$conn = new mysqli("localhost", "root", "", "quickbite");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$cart_item_id = intval($input['cart_item_id'] ?? 0);
$action = in_array($input['action'] ?? '', ['increase', 'decrease']) ? $input['action'] : '';

if ($cart_item_id <= 0 || empty($action)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $conn->begin_transaction();
    
    // Verify item belongs to user's cart
    $stmt = $conn->prepare("
        SELECT ci.quantity 
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.cart_id
        WHERE ci.cart_item_id = ? AND c.user_id = ?
    ");
    $stmt->bind_param("ii", $cart_item_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Item not found in your cart");
    }
    
    $current = $result->fetch_assoc();
    $new_quantity = $action === 'increase' ? $current['quantity'] + 1 : $current['quantity'] - 1;
    
    if ($new_quantity <= 0) {
        $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_item_id = ?");
        $stmt->bind_param("i", $cart_item_id);
    } else {
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
        $stmt->bind_param("ii", $new_quantity, $cart_item_id);
    }
    
    $stmt->execute();
    
    if ($stmt->affected_rows === 0) {
        throw new Exception("Failed to update cart");
    }
    
    $conn->commit();
    echo json_encode(['success' => true, 'new_quantity' => max($new_quantity, 0)]);
    
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>