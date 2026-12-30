
<?php
session_start();
require_once 'db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Customer information
$isLoggedIn = isset($_SESSION['user_id']);
$customerName = $_SESSION['full_name'] ?? '';

// Cart quantity
$cartCount = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}

$customer_id = (int)$_SESSION['user_id'];

// Retrieve customer's orders
$stmt = $conn->prepare(
    "SELECT transaction_id, transaction_number, transaction_date,
            subtotal, total_amount, payment_method, status
     FROM transactions
     WHERE customer_id = ?
     ORDER BY transaction_date DESC"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$orders = [];

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order History | Paris Baguette</title>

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

/* NAVIGATION BAR - MATCHES challenges_customer.php */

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

.account-menu .dropdown-item.active-account-item {
    background: #F4EFE5;
    color: #9A733E;
    font-weight: 600;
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

/* PAGE HEADER */

.page-header {
    background: linear-gradient(110deg, #F8F6F1, #EEE5D5);
    text-align: center;
    padding: 65px 10%;
}

.section-label {
    color: #B18A51;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 3px;
    margin-bottom: 12px;
}

.page-header h1 {
    font-size: 42px;
    font-weight: 700;
    margin-bottom: 12px;
}

.page-header p {
    color: #777;
    font-size: 14px;
}

/* ORDER CONTAINER */

.container {
    max-width: 1100px;
    margin: 50px auto;
    padding: 20px;
}

.order-heading {
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 25px;
}

/* ORDER CARD */

.order-card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.04);
}

.order-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.order-number {
    font-size: 16px;
    font-weight: 700;
}

.order-date {
    color: #888;
    font-size: 12px;
    margin-top: 5px;
}

/* STATUS */

.status {
    padding: 6px 13px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: capitalize;
}

.status.completed {
    background: #E4F4E7;
    color: #287443;
}

.status.cancelled {
    background: #FCE8E8;
    color: #B52B2B;
}

/* PRODUCTS */

.product-heading {
    font-size: 15px;
    font-weight: 600;
    margin: 22px 0 12px;
}

.product-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #eee;
    gap: 15px;
    font-size: 13px;
}

.product-name {
    font-weight: 500;
}

.product-quantity {
    color: #888;
    font-size: 12px;
    margin-top: 4px;
}

/* ORDER DETAILS */

.order-details {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-top: 22px;
}

.detail-item {
    font-size: 12px;
    color: #777;
}

.detail-item strong {
    display: block;
    color: #203963;
    font-size: 13px;
    margin-top: 5px;
}

.order-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #eee;
    padding-top: 20px;
    margin-top: 20px;
    font-size: 20px;
    font-weight: 700;
}

/* EMPTY ORDERS */

.empty-box {
    background: white;
    padding: 65px 20px;
    text-align: center;
    border-radius: 12px;
}

.empty-box h2 {
    font-size: 23px;
    margin-bottom: 12px;
}

.empty-box p {
    color: #777;
    font-size: 13px;
    margin-bottom: 25px;
}

/* BUTTON */

.btn {
    display: inline-block;
    padding: 13px 24px;
    background: #203963;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
}

.btn:hover {
    background: #C7A56A;
    color: white;
}

/* FOOTER */

footer {
    background: #203963;
    color: white;
    text-align: center;
    padding: 30px 10%;
}

footer h4 {
    font-size: 20px;
    margin-bottom: 10px;
}

footer p {
    color: #D5DCE7;
    font-size: 12px;
    margin-bottom: 5px;
}

/* RESPONSIVE */

@media(max-width: 991px) {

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

@media(max-width: 768px) {

    .navbar-brand {
        font-size: 19px;
    }

    .page-header h1 {
        font-size: 32px;
    }

    .order-card {
        padding: 20px;
    }

    .container {
        margin: 25px auto;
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
                        <li><a class="dropdown-item" href="my_profile.php">My Profile</a></li>
                        <li><a class="dropdown-item active-account-item" href="order_history.php">Order History</a></li>
                        <li><a class="dropdown-item" href="rewards.php">Rewards</a></li>
                        <li><a class="dropdown-item" href="my_rewards.php">My Rewards</a></li>
                        <li><a class="dropdown-item" href="leaderboard.php">Leaderboard</a></li>
                        <li><a class="dropdown-item" href="performance_graph.php">Performance Graph</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </li>

            </ul>
        </div>
    </div>
</nav>


<!-- PAGE HEADER -->

<section class="page-header">

    <div class="section-label">
        YOUR PURCHASES
    </div>

    <h1>My Order History</h1>

    <p>
        View and keep track of your previous Paris Baguette orders.
    </p>

</section>


<!-- ORDER HISTORY -->

<div class="container">

    <h2 class="order-heading">
        Previous Orders
    </h2>

    <?php if (empty($orders)): ?>

        <div class="empty-box">

            <h2>No Orders Yet</h2>

            <p>
                You haven't placed any orders with us yet.
                Start exploring our delicious products!
            </p>

            <a href="products.php" class="btn">
                Explore Products
            </a>

        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <?php

            $itemStmt = $conn->prepare(
                "SELECT ti.quantity,
                        ti.unit_price,
                        ti.subtotal,
                        p.product_name
                 FROM transaction_items ti
                 LEFT JOIN products p
                 ON ti.product_id = p.product_id
                 WHERE ti.transaction_id = ?"
            );

            $itemStmt->bind_param(
                "i",
                $order['transaction_id']
            );

            $itemStmt->execute();

            $itemResult = $itemStmt->get_result();

            $orderItems = [];

            while ($item = $itemResult->fetch_assoc()) {
                $orderItems[] = $item;
            }

            $itemStmt->close();

            ?>

            <div class="order-card">

                <div class="order-top">

                    <div>

                        <div class="order-number">
                            Order #<?= htmlspecialchars($order['transaction_number']) ?>
                        </div>

                        <div class="order-date">
                            <?= date(
                                'd M Y, h:i A',
                                strtotime($order['transaction_date'])
                            ) ?>
                        </div>

                    </div>

                    <span class="status <?= htmlspecialchars(strtolower($order['status'])) ?>">
                        <?= htmlspecialchars($order['status']) ?>
                    </span>

                </div>

                <div class="product-heading">
                    Products Purchased
                </div>

                <?php foreach ($orderItems as $item): ?>

                    <div class="product-row">

                        <div>

                            <div class="product-name">
                                <?= htmlspecialchars($item['product_name'] ?? 'Product unavailable') ?>
                            </div>

                            <div class="product-quantity">
                                Quantity: <?= (int)$item['quantity'] ?>
                                × RM <?= number_format($item['unit_price'], 2) ?>
                            </div>

                        </div>

                        <strong>
                            RM <?= number_format($item['subtotal'], 2) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

                <div class="order-details">

                    <div class="detail-item">
                        Payment Method

                        <strong>
                            <?= htmlspecialchars($order['payment_method'] ?? 'Not specified') ?>
                        </strong>
                    </div>

                    <div class="detail-item">
                        Order Subtotal

                        <strong>
                            RM <?= number_format($order['subtotal'], 2) ?>
                        </strong>
                    </div>

                </div>

                <div class="order-total">

                    <span>Total Amount</span>

                    <span>
                        RM <?= number_format($order['total_amount'], 2) ?>
                    </span>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>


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

<?php
$conn->close();
?>
