
<?php
// START SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// LOGIN INFORMATION
$isLoggedIn = isset($_SESSION['user_id']);
$customerName = $_SESSION['full_name'] ?? '';

// CART QUANTITY
$cartCount = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Paris Baguette | Home</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

/* GENERAL */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #F8F6F1;
    color: #203963;
}

/* NAVIGATION BAR */

.navbar {
    background-color: #203963;
    min-height: 88px;
    padding: 14px 6%;
    display: flex;
    align-items: center;
    box-shadow: 0 3px 14px rgba(20, 37, 65, 0.10);
    position: relative;
    z-index: 1000;
}

.navbar .container-fluid {
    min-height: 58px;
    display: flex;
    align-items: center;
}

.navbar-brand {
    color: #FFFFFF !important;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 1.3px;
    text-decoration: none;
    line-height: 1;
    margin: 0;
    white-space: nowrap;
}

.navbar-brand:hover {
    color: #D6B77B !important;
}

.navbar-collapse {
    align-items: center;
}

.navbar-nav {
    align-items: center;
    gap: 5px;
}

.navbar .nav-link {
    color: #F7F7F7 !important;
    font-size: 14px;
    font-weight: 500;
    padding: 10px 11px !important;
    margin: 0;
    white-space: nowrap;
    text-decoration: none;
    transition: color 0.2s ease;
    position: relative;
}

.navbar .nav-link:hover,
.navbar .nav-link.active {
    color: #D6B77B !important;
}

.navbar .nav-link.active::after {
    content: "";
    position: absolute;
    left: 11px;
    right: 11px;
    bottom: 3px;
    height: 2px;
    background: #D6B77B;
    border-radius: 2px;
}

.cart-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.cart-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 21px;
    height: 21px;
    padding: 0 6px;
    background: #C7A56A;
    color: #FFFFFF;
    border-radius: 50px;
    font-size: 11px;
    font-weight: 600;
}

.account-toggle {
    border: 1px solid rgba(214, 183, 123, 0.75);
    border-radius: 6px;
    padding: 9px 14px !important;
    margin-left: 7px !important;
    color: #FFFFFF !important;
}

.account-toggle:hover,
.account-toggle:focus {
    background: #C7A56A;
    border-color: #C7A56A;
    color: #FFFFFF !important;
}

.account-toggle::after {
    margin-left: 8px;
    vertical-align: 0.15em;
}

.account-menu {
    min-width: 205px;
    margin-top: 13px !important;
    padding: 8px;
    border: 0;
    border-radius: 9px;
    box-shadow: 0 10px 30px rgba(20, 37, 65, 0.18);
}

.account-menu .dropdown-item {
    color: #203963;
    font-size: 13px;
    font-weight: 500;
    padding: 10px 12px;
    border-radius: 5px;
}

.account-menu .dropdown-item:hover,
.account-menu .dropdown-item:focus {
    background: #F4EFE5;
    color: #9A733E;
}

.account-menu .dropdown-divider {
    margin: 5px 0;
}

.navbar-toggler {
    border: 1px solid rgba(255,255,255,0.65);
    padding: 7px 10px;
}

.navbar-toggler:focus {
    box-shadow: 0 0 0 0.15rem rgba(214,183,123,0.35);
}

.navbar-toggler-icon {
    filter: brightness(0) invert(1);
}

@media (max-width: 1199px) {
    .navbar {
        padding-left: 4%;
        padding-right: 4%;
    }

    .navbar-brand {
        font-size: 23px;
    }

    .navbar .nav-link {
        font-size: 13px;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
}

@media (max-width: 991px) {
    .navbar {
        min-height: 78px;
        padding: 12px 5%;
    }

    .navbar-collapse {
        margin-top: 14px;
        padding: 12px 0 5px;
        border-top: 1px solid rgba(255,255,255,0.15);
    }

    .navbar-nav {
        align-items: stretch;
        gap: 2px;
    }

    .navbar .nav-link {
        display: block;
        padding: 10px 4px !important;
    }

    .navbar .nav-link.active::after {
        display: none;
    }

    .account-toggle {
        margin: 5px 0 0 !important;
        display: inline-block !important;
        width: fit-content;
    }

    .account-menu {
        margin-top: 5px !important;
    }
}

@media (max-width: 768px) {
    .navbar-brand {
        font-size: 21px;
    }
}

/* HERO SECTION */

.hero {
    background: linear-gradient(110deg, #F8F6F1, #EEE5D5);
    padding: 90px 10%;
    min-height: 580px;
    display: flex;
    align-items: center;
}

.hero-content {
    padding-right: 30px;
}

.hero-label {
    color: #B18A51;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 18px;
}

.hero h1 {
    font-size: 53px;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: -1.5px;
    margin-bottom: 22px;
}

.hero p {
    color: #626B78;
    font-size: 15px;
    line-height: 1.9;
    margin-bottom: 30px;
    max-width: 550px;
}

.hero-image {
    width: 100%;
    height: 380px;
    object-fit: cover;
    border-radius: 15px;
    box-shadow: 0 12px 35px rgba(32,57,99,0.12);
}

/* BUTTONS */

.btn-primary-custom {
    display: inline-block;
    background: #203963;
    color: white;
    padding: 14px 27px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    margin-right: 10px;
    transition: 0.3s;
}

.btn-primary-custom:hover {
    background: #C7A56A;
    color: white;
    transform: translateY(-2px);
}

.btn-outline-custom {
    display: inline-block;
    background: transparent;
    color: #203963;
    border: 1px solid #203963;
    padding: 13px 27px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: 0.3s;
}

.btn-outline-custom:hover {
    background: #203963;
    color: white;
}

/* WELCOME SECTION */

.welcome-section {
    padding: 85px 10%;
    text-align: center;
    background: white;
}

.section-label {
    color: #B18A51;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.welcome-section h2 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 18px;
}

.welcome-section p {
    color: #737373;
    font-size: 14px;
    line-height: 1.9;
    max-width: 700px;
    margin: auto;
}

/* SWEETQUEST SECTION */

.sweetquest-section {
    padding: 85px 10%;
    text-align: center;
    background: #F8F6F1;
}

.sweetquest-section h2 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 15px;
}

.sweetquest-section .description {
    color: #737373;
    font-size: 14px;
    margin-bottom: 40px;
}

.feature-card {
    background: white;
    padding: 30px 20px;
    border-radius: 12px;
    height: 100%;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
    transition: 0.3s;
}

.feature-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}

.feature-icon {
    font-size: 35px;
    margin-bottom: 15px;
}

.feature-card h5 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 10px;
}

.feature-card p {
    color: #777;
    font-size: 13px;
    line-height: 1.8;
}

/* FOOTER */

footer {
    background: #203963;
    color: white;
    padding: 35px 10%;
    text-align: center;
}

footer h4 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 12px;
}

footer p {
    font-size: 12px;
    color: #D5DCE7;
    margin-bottom: 8px;
}

/* RESPONSIVE */

@media (max-width: 991px) {

    .navbar {
        height: auto;
        min-height: 112px;
        padding: 15px 5%;
    }

    .navbar .container-fluid {
        height: auto;
        flex-wrap: wrap;
    }

    .navbar-collapse {
        flex-basis: 100%;
    }

    .navbar-nav {
        align-items: flex-start;
    }

    .nav-link {
        margin-left: 0;
        padding: 10px 0 !important;
    }
}

@media (max-width: 768px) {

    .navbar-brand {
        font-size: 22px;
    }

    .hero {
        padding: 55px 7%;
        text-align: center;
    }

    .hero-content {
        padding-right: 0;
    }

    .hero h1 {
        font-size: 36px;
    }

    .hero-image {
        height: 280px;
        margin-top: 35px;
    }

    .welcome-section,
    .sweetquest-section {
        padding: 60px 7%;
    }

    .welcome-section h2,
    .sweetquest-section h2 {
        font-size: 25px;
    }
}

</style>

</head>

<body>

<!-- NAVIGATION BAR -->

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">

        <a class="navbar-brand" href="index.php">PARIS BAGUETTE</a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu"
                aria-controls="navbarMenu"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="about.php">About Us</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="products.php">Products</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="challenges_customer.php">Challenges</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link cart-link" href="cart.php">
                        Cart <span class="cart-badge"><?= (int)$cartCount ?></span>
                    </a>
                </li>

                <?php if ($isLoggedIn): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle account-toggle"
                           href="#"
                           id="accountDropdown"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            My Account
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end account-menu"
                            aria-labelledby="accountDropdown">
                            <li>
                                <a class="dropdown-item" href="my_profile.php">My Profile</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="order_history.php">Order History</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="rewards.php">Rewards</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="my_rewards.php">My Rewards</a>
                            </li>
                                                        <li>
                            <a class="dropdown-item" href="leaderboard.php">Leaderboard</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="performance_graph.php">Performance Graph</a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="logout.php">Logout</a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>


<!-- HERO SECTION -->

<section class="hero">

    <div class="container-fluid">

        <div class="row align-items-center">

            <div class="col-lg-6 hero-content">

                <div class="hero-label">
                    Welcome to Paris Baguette
                </div>

                <h1>
                    A Little Taste of Happiness.
                </h1>

                <p>
                    Discover freshly baked pastries, delicious cakes
                    and delightful beverages at Paris Baguette.
                    Every bite brings a little sweetness to your day.
                </p>

                <a href="products.php" class="btn-primary-custom">
                    Explore Our Products
                </a>

                <?php if (!$isLoggedIn): ?>

                    <a href="register.php" class="btn-outline-custom">
                        Join SweetQuest
                    </a>

                <?php else: ?>

                    <a href="cart.php" class="btn-outline-custom">
                        View My Cart
                    </a>

                <?php endif; ?>

            </div>

            <div class="col-lg-6 text-center">

                <img
                    src="https://images.unsplash.com/photo-1509440159596-0249088772ff?w=900"
                    alt="Freshly baked bread"
                    class="hero-image">

            </div>

        </div>

    </div>

</section>


<!-- WELCOME SECTION -->

<section class="welcome-section">

    <div class="section-label">
        Our Story
    </div>

    <h2>Welcome to Paris Baguette</h2>

    <p>
        Paris Baguette brings together the art of French-inspired
        baking and the warmth of a modern café experience.
        From freshly baked bread to beautiful cakes and delicious
        beverages, every visit is made to be memorable.
    </p>

</section>


<!-- SWEETQUEST SECTION -->

<section class="sweetquest-section">

    <div class="section-label">
        A Little Extra Sweetness
    </div>

    <h2>Discover PB SweetQuest</h2>

    <p class="description">
        Enjoy more than just your favourite bakery treats.
        Collect points, unlock achievements and enjoy exclusive rewards.
    </p>

    <div class="row g-4">

        <div class="col-md-4">

            <div class="feature-card">

                <div class="feature-icon">⭐</div>

                <h5>Earn Sweet Points</h5>

                <p>
                    Collect points through eligible purchases
                    and selected activities.
                </p>

            </div>

        </div>

        <div class="col-md-4">

            <div class="feature-card">

                <div class="feature-icon">🏆</div>

                <h5>Unlock Badges</h5>

                <p>
                    Complete exciting bakery challenges
                    and celebrate your achievements.
                </p>

            </div>

        </div>

        <div class="col-md-4">

            <div class="feature-card">

                <div class="feature-icon">🎁</div>

                <h5>Enjoy Rewards</h5>

                <p>
                    Redeem your collected points for
                    exciting rewards and special offers.
                </p>

            </div>

        </div>

    </div>

    <div class="mt-5">

        <?php if (!$isLoggedIn): ?>

            <a href="login.php" class="btn-primary-custom">
                Join PB SweetQuest
            </a>

        <?php else: ?>

            <a href="products.php" class="btn-primary-custom">
                Explore Products
            </a>

        <?php endif; ?>

    </div>

</section>


<!-- FOOTER -->

<footer>

    <h4>PARIS BAGUETTE</h4>

    <p>A Little Taste of Happiness.</p>

    <p>
        © 2026 Paris Baguette Malaysia. All Rights Reserved.
    </p>

    <p>
        PB SweetQuest | Bakery Experience Beyond Rewards
    </p>

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
