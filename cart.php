
<?php
session_start();
require_once 'db.php';

// Initialise cart
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = "";

// Customer information
$isLoggedIn = isset($_SESSION['user_id']);
$customerName = $_SESSION['full_name'] ?? '';

// Cart quantity
$cartCount = array_sum($_SESSION['cart']);

// Add product to cart
if (isset($_POST['add_to_cart'])) {

    $product_id = (int)$_POST['product_id'];

    $stmt = $conn->prepare(
        "SELECT product_id, product_name, price, stock
         FROM products
         WHERE product_id = ? AND status = 'available'"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product && $product['stock'] > 0) {

        $current_qty = $_SESSION['cart'][$product_id] ?? 0;

        if ($current_qty < $product['stock']) {
            $_SESSION['cart'][$product_id] = $current_qty + 1;
            $message = "Product added to your cart!";
        } else {
            $message = "Sorry, stock limit reached.";
        }

    } else {
        $message = "Product is unavailable.";
    }
}

// Save the latest quantities before updating the cart OR proceeding to checkout.
if (isset($_POST['update_cart']) || isset($_POST['proceed_to_checkout'])) {

    foreach (($_POST['quantity'] ?? []) as $id => $qty) {

        $id = (int)$id;
        $qty = max(0, (int)$qty);

        if ($id <= 0) {
            continue;
        }

        $stmt = $conn->prepare(
            "SELECT stock, status FROM products WHERE product_id = ?"
        );

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);

        } elseif ($result && $result['status'] === 'available') {
            // Never allow the cart quantity to exceed available stock.
            $_SESSION['cart'][$id] = min($qty, (int)$result['stock']);
        } else {
            unset($_SESSION['cart'][$id]);
        }
    }

    // Checkout must only be opened AFTER the new quantities are saved in session.
    if (isset($_POST['proceed_to_checkout'])) {
        header("Location: checkout.php");
        exit();
    }

    $message = "Cart updated successfully!";
}

// Remove product
if (isset($_POST['remove_item'])) {

    $id = (int)$_POST['remove_item'];

    unset($_SESSION['cart'][$id]);

    $message = "Product removed from cart.";
}

// Retrieve cart products
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {

    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $conn->prepare(
        "SELECT * FROM products
         WHERE product_id IN ($placeholders)"
    );

    $types = str_repeat('i', count($ids));
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $row['quantity'] = $_SESSION['cart'][$row['product_id']];
        $row['subtotal'] = $row['price'] * $row['quantity'];

        $cart_items[] = $row;
        $total += $row['subtotal'];
    }

    $stmt->close();
}

// Update cart count after changes
$cartCount = array_sum($_SESSION['cart']);

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Shopping Cart | Paris Baguette</title>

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

/* NAVIGATION BAR - same dimensions and styling as index.php */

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


/* CART SECTION */

.cart-section {
    padding: 75px 10%;
    min-height: 650px;
}

.cart-container {
    max-width: 1220px;
    margin: auto;
}

/* HEADING */

.page-title {
    font-size: 38px;
    font-weight: 700;
    margin-bottom: 10px;
    color: #203963;
}

.subtitle {
    color: #777777;
    font-size: 15px;
    margin-bottom: 35px;
}

/* MESSAGE */

.message {
    background: #E4F4E7;
    color: #287443;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    font-size: 13px;
}

/* CART BOX */

.cart-box {
    background: #FFFFFF;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

/* TABLE */

table {
    width: 100%;
    border-collapse: collapse;
}

.cart-table-scroll {
    width: 100%;
}

th {
    background: #F8F6F1;
    color: #203963;
    font-size: 15px;
    font-weight: 600;
    padding: 20px 15px;
    text-align: left;
}

td {
    padding: 25px 15px;
    border-bottom: 1px solid #EEEEEE;
    font-size: 14px;
    color: #46566D;
    vertical-align: middle;
}

/* PRODUCT IMAGE */

.product-img {
    width: 85px;
    height: 75px;
    object-fit: contain;
    border-radius: 8px;
    background: #F8F6F1;
    padding: 5px;
}

/* QUANTITY */

input[type="number"] {
    width: 75px;
    height: 42px;
    padding: 8px 10px;
    border: 1px solid #DDDDDD;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    color: #203963;
}

input[type="number"]:focus {
    outline: none;
    border-color: #203963;
}

/* REMOVE BUTTON */

.remove-btn {
    background: #B94B4B;
    color: #FFFFFF;
    border: none;
    padding: 10px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-family: inherit;
    font-size: 12px;
    transition: 0.3s;
}

.remove-btn:hover {
    background: #963838;
}

/* TOTAL */

.total {
    text-align: right;
    margin-top: 30px;
    font-size: 25px;
    font-weight: 700;
    color: #203963;
}

/* BUTTONS */

.buttons {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 35px;
    gap: 15px;
}

.right-buttons {
    display: flex;
    gap: 10px;
}

.btn {
    display: inline-block;
    padding: 14px 23px;
    background: #203963;
    color: #FFFFFF;
    text-decoration: none;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-family: inherit;
    font-size: 13px;
    font-weight: 500;
    transition: 0.3s;
}

.btn:hover {
    background: #C7A56A;
    color: #FFFFFF;
}

/* EMPTY CART */

.empty {
    text-align: center;
    padding: 75px 25px;
}

.empty h2 {
    font-size: 27px;
    font-weight: 600;
    color: #203963;
}

.empty p {
    color: #777777;
    margin: 15px 0 25px;
    font-size: 14px;
}

/* FOOTER */

footer {
    background: #203963;
    color: #FFFFFF;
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

    .cart-section {
        padding: 50px 5%;
    }
}

@media (max-width: 768px) {

    .page-title {
        font-size: 30px;
    }

    .cart-box {
        overflow: visible;
        padding: 20px;
    }

    /* Only the product table scrolls horizontally on small screens. */
    .cart-table-scroll {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 10px;
    }

    .cart-table-scroll table {
        min-width: 750px;
    }

    /* Cart actions stay below the table and do not move with its scroll. */
    .buttons {
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 12px;
        margin-top: 25px;
    }

    .right-buttons {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .buttons .btn,
    .right-buttons .btn {
        display: block;
        width: 100%;
        text-align: center;
        white-space: normal;
    }

    .total {
        font-size: 21px;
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
                    <a class="nav-link cart-link active" href="cart.php">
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
                            <li><a class="dropdown-item" href="my_profile.php">My Profile</a></li>
                            <li><a class="dropdown-item" href="order_history.php">Order History</a></li>
                            <li><a class="dropdown-item" href="rewards.php">Rewards</a></li>
                            <li><a class="dropdown-item" href="my_rewards.php">My Rewards</a></li>
                            <li><a class="dropdown-item" href="leaderboard.php">Leaderboard</a></li>
                            <li><a class="dropdown-item" href="performance_graph.php">Performance Graph</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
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


<!-- SHOPPING CART SECTION -->

<section class="cart-section">

    <div class="cart-container">

        <h1 class="page-title">
            My Shopping Cart
        </h1>

        <p class="subtitle">
            Review your delicious selections before checkout.
        </p>

        <?php if ($message): ?>

            <div class="message">
                <?= e($message) ?>
            </div>

        <?php endif; ?>


        <?php if (empty($cart_items)): ?>

            <div class="cart-box empty">

                <h2>Your cart is empty</h2>

                <p>
                    Discover our freshly baked products
                    and add your favourites!
                </p>

                <a href="products.php" class="btn">
                    Explore Products
                </a>

            </div>

        <?php else: ?>

            <div class="cart-box">

                <form method="POST" action="cart.php">

                    <div class="cart-table-scroll">
                    <table>

                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Name</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($cart_items as $item): ?>

                                <tr>

                                    <td>
                                        <img
                                            class="product-img"
                                            src="<?= e($item['image'] ?: 'images/placeholder.png') ?>"
                                            alt="<?= e($item['product_name']) ?>"
                                            onerror="this.onerror=null;this.src='https://placehold.co/100x100?text=Product';">
                                    </td>

                                    <td>
                                        <?= e($item['product_name']) ?>
                                    </td>

                                    <td>
                                        RM <?= number_format((float)$item['price'], 2) ?>
                                    </td>

                                    <td>
                                        <input
                                            class="quantity-input"
                                            type="number"
                                            name="quantity[<?= (int)$item['product_id'] ?>]"
                                            value="<?= (int)$item['quantity'] ?>"
                                            min="0"
                                            max="<?= (int)$item['stock'] ?>"
                                            data-price="<?= htmlspecialchars((string)$item['price'], ENT_QUOTES, 'UTF-8') ?>"
                                            aria-label="Quantity for <?= e($item['product_name']) ?>">
                                    </td>

                                    <td class="item-subtotal">
                                        RM <?= number_format((float)$item['subtotal'], 2) ?>
                                    </td>

                                    <td>
                                        <button
                                            type="submit"
                                            name="remove_item"
                                            value="<?= (int)$item['product_id'] ?>"
                                            class="remove-btn">
                                            Remove
                                        </button>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>
                    </div>

                    <div class="total" id="cartTotal" data-total="<?= htmlspecialchars((string)$total, ENT_QUOTES, 'UTF-8') ?>">
                        Total: RM <?= number_format($total, 2) ?>
                    </div>

                    <div class="buttons">

                        <a href="products.php" class="btn">
                            Continue Shopping
                        </a>

                        <div class="right-buttons">

                            <button
                                type="submit"
                                name="update_cart"
                                class="btn">
                                Update Cart
                            </button>

                            <button
                                type="submit"
                                name="proceed_to_checkout"
                                value="1"
                                class="btn">
                                Proceed to Checkout
                            </button>

                        </div>

                    </div>

                </form>

            </div>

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

<script>
// Update row subtotals and the cart total immediately when quantities change.
// The form is still submitted to PHP when Update Cart or Proceed to Checkout is clicked.
document.addEventListener('DOMContentLoaded', function () {
    const quantityInputs = document.querySelectorAll('.quantity-input');
    const totalElement = document.getElementById('cartTotal');

    function updateDisplayedTotals() {
        let total = 0;

        quantityInputs.forEach(function (input) {
            const price = parseFloat(input.dataset.price) || 0;
            const max = parseInt(input.max, 10);
            let quantity = parseInt(input.value, 10);

            if (Number.isNaN(quantity) || quantity < 0) {
                quantity = 0;
            }

            if (!Number.isNaN(max) && quantity > max) {
                quantity = max;
            }

            const subtotal = price * quantity;
            total += subtotal;

            const row = input.closest('tr');
            const subtotalCell = row ? row.querySelector('.item-subtotal') : null;

            if (subtotalCell) {
                subtotalCell.textContent = 'RM ' + subtotal.toFixed(2);
            }
        });

        if (totalElement) {
            totalElement.textContent = 'Total: RM ' + total.toFixed(2);
        }
    }

    quantityInputs.forEach(function (input) {
        input.addEventListener('input', updateDisplayedTotals);
        input.addEventListener('change', updateDisplayedTotals);
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$conn->close();
?>
