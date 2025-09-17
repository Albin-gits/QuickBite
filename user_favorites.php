<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=favorites.php");
    exit;
}

// DB Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "quickbite";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Fetch favorite items with category information
$stmt = $conn->prepare("SELECT fi.*, c.category_name FROM favorites f 
                       JOIN food_items fi ON f.item_id = fi.item_id
                       JOIN categories c ON fi.category_id = c.category_id
                       WHERE f.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$favorites_result = $stmt->get_result();
$favorites = $favorites_result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickBite - Favorites</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #FF8C42;
            --primary-light: #FFA66C;
            --primary-dark: #E6732B;
            --secondary: #2E4057;
            --secondary-light: #3D526D;
            --light: #f8f9fa;
            --lighter: #f0f2f5;
            --dark: #343a40;
            --darker: #212529;
            --success: #28a745;
            --danger: #dc3545;
            --gray-light: #e9ecef;
            --white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', sans-serif; }
        body { background: var(--lighter); }

        .container { max-width:1200px; margin:0 auto; padding:1.5rem; }
        .page-header { margin-bottom:1.5rem; font-size:1.5rem; font-weight:600; color: var(--secondary); }

        .item-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
        }
        .item-card {
            display: flex;
            gap: 1.25rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-light);
            text-decoration: none;
            color: inherit;
        }
        .item-card:last-child { border-bottom:none; padding-bottom:0; }

        .item-image {
            width: 100px; height: 100px; object-fit: cover;
            border-radius: var(--border-radius); flex-shrink:0;
            transition: transform 0.3s ease;
        }
        .item-card:hover .item-image { transform: scale(1.05); }
        .item-card:hover { box-shadow: var(--shadow-md); }

        .item-details { flex:1; display:flex; flex-direction:column; justify-content:space-between; }
        .item-name { font-size:1.1rem; font-weight:600; margin-bottom:0.5rem; color: var(--darker); }
        .price { font-size:1.1rem; font-weight:bold; color:var(--primary); margin-bottom:1rem; }
        .category { 
            font-size: 0.9rem;
            color: var(--secondary-light);
            margin-bottom: 0.5rem;
        }

        .price-container {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.remove-favorite {
    background: none;
    border: none;
    font-size: 1.2rem;
    color: var(--danger);
    cursor: pointer;
    transition: var(--transition);
    padding: 0.25rem;
    margin-left: 0.25rem;
    margin-bottom: 0.8rem;
}

.remove-favorite:hover {
    transform: scale(1.1);
    
}

        .empty-state {
            text-align:center; padding:2rem; background:white;
            border-radius: var(--border-radius); box-shadow: var(--shadow-sm);
        }
        .empty-state i { font-size:2.5rem; color: var(--gray-light); margin-bottom:1rem; }
        .empty-state h3 { color: var(--gray); margin-bottom:0.5rem; }
        .browse-btn {
            display:inline-block; padding:0.75rem 1.5rem; background: var(--primary);
            color:white; border-radius: var(--border-radius); text-decoration:none;
        }
        .browse-btn:hover { background: var(--primary-dark); }

        @media (max-width: 768px) {
            .item-card { flex-direction:column; gap:1rem; }
            .item-image { width:100%; height:150px; }
        }
        @media (max-width:480px) {
            .item-image { height:120px; }
        }
    </style>
</head>
<body>
    <!-- Container -->
    <div class="container">
        <div class="page-header">Your Favorite Items</div>

        <div class="item-list">
    <?php if (count($favorites) > 0): ?>
        <?php foreach ($favorites as $item): ?>
            <a href="user_food_display.php?category_id=<?= $item['category_id'] ?>" class="item-card" data-item-id="<?= $item['item_id'] ?>">
                <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['item_name']) ?>" class="item-image">
                <div class="item-details">
                    <div>
                        <h3 class="item-name"><?= htmlspecialchars($item['item_name']) ?></h3>
                        <div class="category"><?= htmlspecialchars($item['category_name']) ?></div>
                        <div class="price-container">
                            <span class="price">₹<?= number_format($item['price'], 2) ?></span>
                            <button class="remove-favorite" data-item-id="<?= $item['item_id'] ?>">
                                <i class="fas fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-heart"></i>
                    <h3>No favorite items yet</h3>
                    <p>Browse our menu and add items to your favorites</p>
                    <a href="user_dashboard.php?page=menu" class="browse-btn">Browse Menu</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Remove from favorites
        document.querySelectorAll('.remove-favorite').forEach(button => {
            button.addEventListener('click', async function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const itemId = this.dataset.itemId;
                const itemCard = this.closest('.item-card');
                
                try {
                    const response = await fetch('remove_favorite.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ 
                            item_id: itemId 
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Remove the item card from UI
                        itemCard.style.opacity = '0';
                        setTimeout(() => {
                            itemCard.remove();
                            
                            // If no favorites left, show empty state
                            if (document.querySelectorAll('.item-card').length === 0) {
                                document.querySelector('.item-list').innerHTML = `
                                    <div class="empty-state">
                                        <i class="fas fa-heart"></i>
                                        <h3>No favorite items yet</h3>
                                        <p>Browse our menu and add items to your favorites</p>
                                        <a href="user_dashboard.php" class="browse-btn">Browse Menu</a>
                                    </div>
                                `;
                            }
                        }, 300);
                    }
                } catch (error) {
                    console.error('Error:', error);
                }
            });
        });
    </script>
</body>
</html>