<?php
session_start(); // This must be the very first line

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

// Fetch categories from database
$sql = "SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite - Full Menu</title>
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
            color: #333;
            opacity: 1;
    transition: opacity 0.4s ease-in-out;
            padding-bottom: 80px; /* Space for fixed button */
        }
        .fade-out {
    opacity: 0;
    transition: opacity 0.4s ease-in-out;
}

        /* Header */
        .menu-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .menu-header h1 {
            font-size: 1.5rem;
            color: var(--secondary);
        }
        
        .call-now {
            background-color: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-weight: bold;
        }
        .page-transition {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: white;
        z-index: 9999;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.4s ease-in-out;
    }
    
    .page-transition.active {
        opacity: 1;
    }
        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        .search-container {
    position: relative;
    display: inline-block;
}
.search-icon {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #FF8C42 !important;
    font-size: 1.2rem;
    pointer-events: none;
}

        #searchBar {
    padding: 0.5rem 1rem;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 1rem;
    width: 250px;
    transition: all 0.3s ease;
    padding-right: 2.2rem; /* Space for icon */
}

#searchBar:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 5px rgba(255, 140, 66, 0.5);
}

        /* Category Cards */
        .category-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s;
            cursor: pointer;
        }
        
        .category-card:hover {  
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .category-img {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }
        
        .category-content {
            padding: 1rem;
        }
        
        .category-title {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: var(--secondary);
            text-transform: uppercase;
        }
        .fade-out {
    opacity: 0;
    transition: opacity 0.4s ease-in-out;
}

        .view-items {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            margin-top: 0.5rem;
        }
        
        
        @media (max-width: 768px) {
            .menu-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
<div class="page-transition" id="pageTransition"></div> 
<div class="menu-header">
    <h1>Categories</h1>
    <div class="search-container" style="position:relative;">
    <input type="text" id="searchBar" placeholder="Search Food items..." style="padding-right:2.2rem;">
    <span class="search-icon">
        <i class="fas fa-search"></i>
    </span>
</div>
</div>

    </div>
    
    <div class="menu-grid">
        <?php
        if ($result->num_rows > 0) {
            // Output data of each row
            while($row = $result->fetch_assoc()) {
                echo '<div class="category-card" data-category-id="'.$row["category_id"].'">';
                echo '<img src="'.$row["category_image"].'" alt="'.$row["category_name"].'" class="category-img">';
                echo '<div class="category-content">';
                echo '<h2 class="category-title">'.$row["category_name"].'</h2>';
                echo '<a href="user_food_display.php?category_id='.$row["category_id"].'" class="view-items">View Items</a>';
                echo '</div>';
                echo '</div>';
            }
        } else {
            echo "<p>No categories found</p>";
        }
        ?>
    </div>

    

    <script>
    document.addEventListener('DOMContentLoaded', () => {
    // Category card click handler
    document.querySelectorAll('.category-card').forEach(card => {
        card.addEventListener('click', (e) => {
            if (!e.target.closest('.view-items')) {
                const categoryId = card.dataset.categoryId;
                window.location.href = 'items.php?category_id=' + categoryId;
            }
        });
    });

    // Search bar transition to search page
    const searchBar = document.getElementById('searchBar');
    const pageTransition = document.getElementById('pageTransition');
    
    if (searchBar) {
        searchBar.addEventListener('focus', () => {
            // Start the transition
            pageTransition.classList.add('active');
            
            // Navigate after transition completes
            setTimeout(() => {
                window.location.href = 'search_food.php';
            }, 400);
        });
    }
}); 
</script>

</body>
</html>

<?php
$conn->close();
?>
