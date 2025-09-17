<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikBite</title>
    <style>
        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: #f9f9f9;
            color: #333;
            line-height: 1.6;
        }
        
        /* Header & Navigation */
        header {
            background-color: rgba(128, 128, 128, 0.1);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: absolute;
            width: 100%;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: 1px;
            color: white;
        }
        
        /* Desktop Navigation */
        .desktop-nav {
            display: flex;
            align-items: center;
        }
        
        .desktop-nav a {
            color: white;
            text-decoration: none;
            margin-left: 1.5rem;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.3s;
        }
        
        .desktop-nav a:hover {
            background-color: rgba(255,255,255,0.2);
        }
        
        /* Updated Mobile Navigation */
        .mobile-menu-btn {
            display: none;
            cursor: pointer;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            z-index: 1002;
        }

        .mobile-nav {
            position: fixed;
            top: 0;
            right: -100%;
            width: 80%;
            max-width: 300px;
            height: 100vh;
            background-color: #2E4057;
            display: flex;
            flex-direction: column;
            padding: 2rem 1rem;
            transition: left 0.3s ease;
            z-index: 1001;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.2);
        }

        .mobile-nav.active {
            right: 0;
        }

        .mobile-nav-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .mobile-nav-header .logo {
            font-size: 1.5rem;
            color: white;
        }

        .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .mobile-nav-links {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .mobile-nav a {
            color: white;
            text-decoration: none;
            padding: 0.8rem 1rem;
            border-radius: 5px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            
        }

        .mobile-nav a i {
            margin-right: 1rem;
            width: 20px;
            text-align: center;
        
        }

        .mobile-nav a:hover {
            background-color: rgba(255,255,255,0.1);
            
        }

        .mobile-nav a.active {
            background-color: rgba(255,255,255,0.1);
            
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        /* Hero Section */
        .hero {
            text-align: center;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: url('https://images.pexels.com/photos/941869/pexels-photo-941869.jpeg') center/cover no-repeat;
            position: relative;
            color: white;
            padding-top: 80px;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.4);
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0 2rem;
            max-width: 800px;
            margin: 0 auto;
        }
        
        h1 {
            font-size: clamp(2.5rem, 5vw, 3.5rem);
            margin-bottom: 2rem;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.8);
        }
        
        /* Button Style */
        .cssbuttons-io-button {
            background: #FF8C42;
            color: white;
            font-family: inherit;
            padding: 0.35em;
            padding-left: 1.2em;
            font-size: 17px;
            font-weight: 500;
            border-radius: 0.9em;
            border: none;
            letter-spacing: 0.05em;
            display: flex;
            align-items: center;
            box-shadow: inset 0 0 1.6em -0.6em rgba(113, 77, 166, 0.7);
            overflow: hidden;
            position: relative;
            height: 2.8em;
            padding-right: 3.3em;
            cursor: pointer;
            margin-top: 3rem;
            transition: transform 0.2s;
        }
        
        .cssbuttons-io-button:hover {
            transform: translateY(-2px);
        }

        .cssbuttons-io-button .icon {
            background: white;
            margin-left: 1em;
            position: absolute;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 2.2em;
            width: 2.2em;
            border-radius: 0.7em;
            box-shadow: 0.1em 0.1em 0.6em 0.2em rgba(255, 140, 66, 0.7);
            right: 0.3em;
            transition: all 0.3s;
        }

        .cssbuttons-io-button:hover .icon {
            width: calc(100% - 0.6em);
        }

        .cssbuttons-io-button .icon svg {
            width: 1.1em;
            transition: transform 0.3s;
            color: #FF8C42;
        }

        .cssbuttons-io-button:hover .icon svg {
            transform: translateX(0.1em);
        }

        .cssbuttons-io-button:active .icon {
            transform: scale(0.95);
        }

        /* Scroll Down Animation */
        .scroll-indicator {
            position: absolute;
            left: 50%;
            bottom: 40px;
            transform: translateX(-50%);
            width: 24px;
            height: 24px;
        }

        .chevron {
            position: absolute;
            width: 28px;
            height: 8px;
            opacity: 0;
            transform: scale3d(0.5, 0.5, 0.5);
            animation: move 3s ease-out infinite;
        }

        .chevron:first-child {
            animation: move 3s ease-out 1s infinite;
        }

        .chevron:nth-child(2) {
            animation: move 3s ease-out 2s infinite;
        }

        .chevron:before,
        .chevron:after {
            content: ' ';
            position: absolute;
            top: 0;
            height: 100%;
            width: 51%;
            background: #fff;
        }

        .chevron:before {
            left: 0;
            transform: skew(0deg, 30deg);
        }

        .chevron:after {
            right: 0;
            width: 50%;
            transform: skew(0deg, -30deg);
        }

        @keyframes move {
            25% {
                opacity: 1;
            }
            33% {
                opacity: 1;
                transform: translateY(30px);
            }
            67% {
                opacity: 1;
                transform: translateY(40px);
            }
            100% {
                opacity: 0;
                transform: translateY(55px) scale3d(0.5, 0.5, 0.5);
            }
        }

        /* Food Menu Section */
        .food-menu {
            padding: 2rem 4rem;
            background-color: #f9f9f9;
        }

        .section-title {
            text-align: center;
            margin-bottom: 3rem;
            font-size: clamp(2rem, 4vw, 2.5rem);
            color: #2E4057;
        }

        .food-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .food-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .food-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .food-img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .food-info {
            padding: 1.5rem;
            padding-top: 0.5rem;
        }

        .food-title {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: #2E4057;
        }

        .food-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: #FF8C42;
        }

        .add-to-cart {
            display: block;
            width: 100%;
            padding: 0.8rem;
            margin-top: 1rem;
            background-color: #FF8C42;
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .add-to-cart:hover {
            background-color: #e67e3b;
        }
        
        /* Footer */
        footer {
            background-color: #2E4057;
            color: white;
            padding: 3rem 2rem 1rem;
            width: 100%;
            margin-top: auto;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto 2rem;
        }

        .footer-section {
            margin-bottom: 1.5rem;
        }

        .footer-section h3 {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: #FF8C42;
            border-bottom: 2px solid #FF8C42;
            padding-bottom: 0.5rem;
            display: inline-block;
        }

        .footer-section p, 
        .footer-section address {
            color: #ddd;
            line-height: 1.6;
            font-style: normal;
        }

        .footer-section a {
            color: #ddd;
            text-decoration: none;
            transition: color 0.3s;
            display: block;
            margin-bottom: 0.5rem;
        }

        .footer-section a:hover {
            color: #FF8C42;
        }

        .social-icons {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-icons a {
            color: white;
            font-size: 1.5rem;
        }

        .copyright {
            text-align: center;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: 1.5rem;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .desktop-nav {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .hero {
                padding-top: 70px;
            }
            
            .food-cards {
                grid-template-columns: 1fr;
            }

            .food-menu {
                padding: 2rem 1rem;
            }
            
        }

        @media (max-width: 480px) {
            header {
                padding: 1rem;
            }
            
            .hero-content {
                padding: 0 1rem;
            }
            
            .section-title {
                margin-bottom: 2rem;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <!-- Header with Navigation -->
    <header>
        <div class="logo">QuickBite</div>
        
        <!-- Desktop Navigation -->
        <nav class="desktop-nav">
            <a style="background-color: rgba(255,255,255,0.2)" href="#">Home</a>
            <a href="feedback.php">Feedback</a>
            <a href="contact.php">Contact</a>
            <a href="login.php">Login</a>
        </nav>
        
        <!-- Mobile Menu Button -->
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
    </header>
    
    <!-- Mobile Navigation -->
    <div class="mobile-nav" id="mobileNav">
        <div class="mobile-nav-header">
            <div class="logo">QuickBite</div>
            <button class="close-btn" id="closeBtn">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mobile-nav-links">
            <a href="#" class="active">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="feedback.php">
                <i class="fas fa-comment"></i> Feedback
            </a>
            <a href="contact.php">
                <i class="fas fa-envelope"></i> Contact
            </a>
            <a href="login.php">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        </div>
    </div>
    
    <!-- Overlay for mobile menu -->
    <div class="overlay" id="overlay"></div>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Skip the Line, Not the Food</h1>
            <a href="login.php" style="text-decoration:none;"><button class="cssbuttons-io-button">
                Order Now
                <div class="icon">
                    <svg height="24" width="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M0 0h24v24H0z" fill="none"></path>
                        <path d="M16.172 11l-5.364-5.364 1.414-1.414L20 12l-7.778 7.778-1.414-1.414L16.172 13H4v-2z" fill="currentColor"></path>
                    </svg>
                </div>
            </button></a>
        </div>
        <div class="scroll-indicator">
            <div class="chevron"></div>
            <div class="chevron"></div>
            <div class="chevron"></div>
        </div>
    </section>

    <!-- Food Menu Section -->
    <section class="food-menu">
        <h2 class="section-title">Our Menu</h2>
        <a href="login.php" style="text-decoration:none;"><div class="food-cards">
            <!-- Food Card 1 -->
            <div class="food-card">
                <img src="img/alfaham.jpeg" alt="Alfaham" class="food-img">
                <div class="food-info">
                    <h3 class="food-title">Alfaham</h3>
                    <p class="food-price">₹160</p>
                    <button class="add-to-cart">Add to Cart</button>
                </div>
            </div>

            <!-- Food Card 2 -->
            <div class="food-card">
                <img src="img/biriyani.jpeg" alt="Biriyani" class="food-img">
                <div class="food-info">
                    <h3 class="food-title">Biriyani</h3>
                    <p class="food-price">₹150</p>
                    <button class="add-to-cart">Add to Cart</button>
                </div>
            </div>

            <!-- Food Card 3 -->
            <div class="food-card">
                <img src="img/shavarma.jpeg" alt="Shavarma" class="food-img">
                <div class="food-info">
                    <h3 class="food-title">Shawarma</h3>
                    <p class="food-price">₹100</p>
                    <button class="add-to-cart">Add to Cart</button>
                </div>
            </div>

            <!-- Food Card 4 -->
            <div class="food-card">
                <img src="img/mandhi.jpeg" alt="Tacos" class="food-img">
                <div class="food-info">
                    <h3 class="food-title">Mandhi</h3>
                    <p class="food-price">₹210</p>
                    <button class="add-to-cart">Add to Cart</button>
                </div>
            </div>

            <!-- Food Card 5 -->
            <div class="food-card">
                <img src="img/fajitas.jpeg" alt="Salad" class="food-img">
                <div class="food-info">
                    <h3 class="food-title">Fajitas</h3>
                    <p class="food-price">₹320</p>
                    <button class="add-to-cart">Add to Cart</button>
                </div>
            </div>

            <!-- Food Card 6 -->
            <div class="food-card">
                <img src="img/redvelvet.jpg" alt="Sandwich" class="food-img">
                <div class="food-info">
                    <h3 class="food-title">Red Velvet</h3>
                    <p class="food-price">₹65</p>
                    <button class="add-to-cart">Add to Cart</button>
                </div>
            </div>
        </div></a>
    </section>
    
    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>About Us</h3>
                <p>QuikBite is revolutionizing cafeteria dining with our fast, convenient ordering system. Founded in 2025, we're committed to reducing wait times and improving your campus dining experience.</p>
                <div class="social-icons">
  <a href="https://www.facebook.com/" target="_blank"><i class="fab fa-facebook"></i></a>
  <a href="https://x.com/" target="_blank"><i class="fab fa-twitter"></i></a>
  <a href="https://www.instagram.com/" target="_blank"><i class="fab fa-instagram"></i></a>
</div>

            </div>

            <div class="footer-section">
                <h3>Contact Info</h3>
                <address>
                    <p><i class="fas fa-map-marker-alt"></i> Cafeteria, Magis</p>
                    <p><i class="fas fa-phone"></i> +91 98765 43210</p>
                    <p><i class="fas fa-envelope"></i> contact: quickbite@gmail.com</p>
                    <p><i class="fas fa-clock"></i> Mon-Fri: 7AM-8PM, Sat-Sun: Closed</p>
                </address>
            </div>
        </div>

        <div class="copyright">
            <p>© 2025 QuikBite Cafeteria. All rights reserved.</p>
        </div>
    </footer>

    <!-- JavaScript for Mobile Menu -->
    <script>
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileNav = document.getElementById('mobileNav');
        const closeBtn = document.getElementById('closeBtn');
        const overlay = document.getElementById('overlay');
        
        function toggleMobileMenu() {
            mobileNav.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.style.overflow = mobileNav.classList.contains('active') ? 'hidden' : '';
        }
        
        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
        closeBtn.addEventListener('click', toggleMobileMenu);
        overlay.addEventListener('click', toggleMobileMenu);
        
        // Close menu when clicking on links
        document.querySelectorAll('.mobile-nav a').forEach(link => {
            link.addEventListener('click', () => {
                mobileNav.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            });
        });
    </script>
</body>
</html>