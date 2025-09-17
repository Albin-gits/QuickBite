<?php


// Default count
$cart_count = 0;

if (isset($_SESSION['user_id'])) {
    $conn = new mysqli("localhost", "root", "", "quickbite");
    if (!$conn->connect_error) {
        $stmt = $conn->prepare("
            SELECT SUM(quantity) as total_items
            FROM cart_items ci
            JOIN carts c ON ci.cart_id = c.cart_id
            WHERE c.user_id = ?
        ");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $cart_count = $result['total_items'] ?? 0;
        $stmt->close();
        $conn->close();
    }
}
?>

<style>
    @keyframes bounce {0%,100%{transform:scale(1);}50%{transform:scale(1.3);}}

    .floating-cart-btn {
        position: fixed;
        bottom: 1.5rem;
        right: 1.5rem;
        background-color: #FF8C42;
        color: white;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        cursor: pointer;
        transition: all 0.3s ease;
        z-index: 100;
    }

    .floating-cart-btn:hover {
        background-color: #E6732B;
        transform: translateY(-3px) scale(1.05);
    }

    .cart-count {
        position: absolute;
        top: -5px;
        right: -5px;
        background: #e4606d;
        color: white;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        font-weight: bold;
    }

    .cart-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        background: #28a745;
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        z-index: 2000;
        opacity: 0;
        transform: translateY(-20px);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cart-notification.error {
        background: #dc3545;
    }
</style>

<!-- Floating Cart Button -->
<div class="floating-cart-btn">
    <a href="view_cart.php" style="color:white;">
        <i class="fas fa-shopping-cart"></i>
    </a>
    <?php if ($cart_count > 0): ?>
        <span class="cart-count"><?= $cart_count ?></span>
    <?php endif; ?>
</div>


<script>
    function updateCartCount(count) {
        const cartBtn = document.querySelector('.floating-cart-btn');
        let countBadge = cartBtn.querySelector('.cart-count');
        if (!countBadge) {
            countBadge = document.createElement('span');
            countBadge.className = 'cart-count';
            cartBtn.appendChild(countBadge);
        }
        countBadge.textContent = count;
        countBadge.style.animation = 'bounce 0.5s';
        setTimeout(() => countBadge.style.animation = '', 500);
    }

    function showNotification(message, isError = false) {
        const notification = document.createElement('div');
        notification.className = `cart-notification ${isError ? 'error' : ''}`;
        notification.innerHTML = `<i class="fas fa-${isError ? 'times-circle' : 'check-circle'}"></i> ${message}`;
        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.opacity = '1';
            notification.style.transform = 'translateY(0)';
        }, 10);

        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transform = 'translateY(-20px)';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
</script>
