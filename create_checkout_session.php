<?php
session_start();
require_once 'vendor/autoload.php';

// Load .env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Set Stripe secret from environment
\Stripe\Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);
// DB connection
$conn = new mysqli("localhost", "root", "", "quickbite");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Get points redemption data
$input = json_decode(file_get_contents('php://input'), true);
$customer_email = $input['customer_email'] ?? '';
$points_used = $input['points_used'] ?? 0;
$points_discount = $input['points_discount'] ?? 0;

// Fetch cart items
$stmt = $conn->prepare("
    SELECT ci.*, fi.item_name, fi.price as current_price
    FROM carts c
    JOIN cart_items ci ON c.cart_id = ci.cart_id
    JOIN food_items fi ON ci.item_id = fi.item_id
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Subtotal
$subtotal = array_reduce($cart_items, fn($sum, $item) => $sum + ($item['price_at_addition'] * $item['quantity']), 0);

// Apply discount (just for backend tracking)
$total = max(0, $subtotal - $points_discount);

// Store for success page
$_SESSION['cart_total'] = $total;
$_SESSION['cart_subtotal'] = $subtotal;
$_SESSION['points_used'] = $points_used;
$_SESSION['points_discount'] = $points_discount;

// Build line items (NO negative amounts!)
$line_items = [];
foreach ($cart_items as $item) {
    $line_items[] = [
        'price_data' => [
            'currency' => 'inr',
            'product_data' => ['name' => $item['item_name']],
            'unit_amount' => $item['price_at_addition'] * 100,
        ],
        'quantity' => $item['quantity'],
    ];
}

// If discount applied, create a Stripe coupon
$discounts = [];
if ($points_discount > 0) {
    $coupon = \Stripe\Coupon::create([
        'amount_off' => $points_discount * 100, // paise
        'currency' => 'inr',
        'name' => 'Loyalty Points Discount',
    ]);
    $discounts[] = ['coupon' => $coupon->id];
}

// Create checkout session
try {
    $checkout_params = [
        'payment_method_types' => ['card'],
        'line_items' => $line_items,
        'mode' => 'payment',
        'success_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/mini_project/payment_success.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/mini_project/view_cart.php',
    ];

    if (!empty($customer_email) && filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $checkout_params['customer_email'] = $customer_email;
    }

    if (!empty($discounts)) {
        $checkout_params['discounts'] = $discounts;
    }

    $session = \Stripe\Checkout\Session::create($checkout_params);

    echo json_encode([
        'id' => $session->id,
        'points_data' => [
            'points_used' => $points_used,
            'points_discount' => $points_discount,
            'subtotal' => $subtotal,
            'total' => $total
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

$conn->close();
?>
