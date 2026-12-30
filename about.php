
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

    <title>Paris Baguette | About Us</title>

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

/* ABOUT HERO */

        .about-hero {
            background: linear-gradient(110deg, #F8F6F1, #EEE5D5);
            padding: 90px 10%;
            text-align: center;
        }

        .section-label {
            color: #B18A51;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .about-hero h1 {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .about-hero p {
            color: #737373;
            font-size: 15px;
            line-height: 1.9;
            max-width: 850px;
            margin: auto;
        }

        /* PASSION SECTION */

        .passion-section {
            padding: 90px 10%;
            background: #F8F6F1;
        }

        .passion-section h2 {
            font-size: 34px;
            font-weight: 700;
            margin-bottom: 25px;
        }

        .passion-section p {
            color: #737373;
            font-size: 15px;
            line-height: 2;
            margin-bottom: 20px;
        }

        .about-image {
            width: 100%;
            height: 380px;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 12px 35px rgba(32,57,99,0.10);
        }

        /* OUR VALUES */

        .values-section {
            padding: 85px 10%;
            text-align: center;
            background: #FFFFFF;
        }

        .values-section h2 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 40px;
        }

        .value-card {
            background: #F8F6F1;
            padding: 35px 22px;
            border-radius: 12px;
            height: 100%;
            transition: 0.3s;
        }

        .value-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.07);
        }

        .value-icon {
            font-size: 35px;
            margin-bottom: 15px;
        }

        .value-card h5 {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .value-card p {
            color: #737373;
            font-size: 13px;
            line-height: 1.9;
        }

        /* CLOSING SECTION */

        .closing-section {
            padding: 75px 10%;
            text-align: center;
            background: #EEE5D5;
        }

        .closing-section h2 {
            font-size: 30px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .closing-section p {
            color: #737373;
            font-size: 14px;
            line-height: 1.9;
            max-width: 700px;
            margin: auto;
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
                min-height: 100px;
                padding: 15px 5%;
            }

            .navbar .container-fluid {
                height: auto;
                flex-wrap: wrap;
            }

            .navbar-collapse {
                flex-basis: 100%;
            }

            .nav-link {
                margin-left: 0;
                padding: 10px 0;
            }

        }

        @media (max-width: 768px) {

            .navbar-brand {
                font-size: 19px;
            }

            .about-hero {
                padding: 65px 7%;
            }

            .about-hero h1 {
                font-size: 34px;
            }

            .passion-section {
                padding: 60px 7%;
            }

            .passion-section h2 {
                font-size: 27px;
            }

            .about-image {
                height: 280px;
                margin-top: 25px;
            }

            .values-section,
            .closing-section {
                padding: 60px 7%;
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
                    <a class="nav-link" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="about.php">About Us</a>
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


<!-- ABOUT HERO SECTION -->

    <section class="about-hero">

        <div class="section-label">
            Discover Our Story
        </div>

        <h1>Our Story</h1>

        <p>
            Discover the story behind Paris Baguette, where bakery
            traditions meet modern café experiences.
            We believe every moment deserves a little sweetness.
        </p>

    </section>


    <!-- PASSION FOR BAKING -->

    <section class="passion-section">

        <div class="container-fluid">

            <div class="row align-items-center">

                <div class="col-lg-6">

                    <h2>A Passion for Baking</h2>

                    <p>
                        Paris Baguette is a bakery café brand inspired
                        by French baking traditions. It brings together
                        freshly baked bread, delicious pastries,
                        beautiful cakes and quality beverages.
                    </p>

                    <p>
                        Our goal is to create enjoyable café experiences
                        through delicious products, welcoming service
                        and memorable moments.
                    </p>

                </div>

                <div class="col-lg-6">

                    <img
                        src="https://images.unsplash.com/photo-1555507036-ab1f4038808a?w=900"
                        alt="Freshly baked French pastries"
                        class="about-image">

                </div>

            </div>

        </div>

    </section>


    <!-- OUR VALUES -->

    <section class="values-section">

        <div class="section-label">
            What Makes Us Special
        </div>

        <h2>Our Values</h2>

        <div class="row g-4">

            <div class="col-md-4">

                <div class="value-card">

                    <div class="value-icon">🥐</div>

                    <h5>Quality Products</h5>

                    <p>
                        We focus on delivering delicious bakery
                        products made with care and attention.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="value-card">

                    <div class="value-icon">❤️</div>

                    <h5>Customer Experience</h5>

                    <p>
                        We aim to create a warm and welcoming
                        environment for every customer.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="value-card">

                    <div class="value-icon">✨</div>

                    <h5>Everyday Happiness</h5>

                    <p>
                        We believe that good food and meaningful
                        moments can make every day special.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- CLOSING SECTION -->

    <section class="closing-section">

        <h2>A Little Taste of Happiness</h2>

        <p>
            Whether you are enjoying a freshly baked pastry,
            sharing a beautiful cake or relaxing with your
            favourite beverage, Paris Baguette is here to make
            every moment sweeter.
        </p>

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
