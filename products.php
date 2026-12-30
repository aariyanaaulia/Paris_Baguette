
<?php
session_start();
require_once 'db.php';

// Initialise cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// LOGIN INFORMATION
$isLoggedIn = isset($_SESSION['user_id']);
$customerName = $_SESSION['full_name'] ?? '';

// Add selected quantity to cart
if (isset($_POST['add_to_cart'])) {

    $product_id = (int)($_POST['product_id'] ?? 0);
    $requestedQty = max(1, (int)($_POST['quantity'] ?? 1));

    $stmtCart = $conn->prepare(
        "SELECT product_id, product_name, stock, status
         FROM products
         WHERE product_id = ?"
    );

    $stmtCart->bind_param("i", $product_id);
    $stmtCart->execute();
    $selectedProduct = $stmtCart->get_result()->fetch_assoc();
    $stmtCart->close();

    if (!$selectedProduct ||
        $selectedProduct['status'] !== 'available' ||
        (int)$selectedProduct['stock'] <= 0) {

        $_SESSION['cart_message'] = "Sorry, this product is unavailable.";

    } else {

        $currentQty = (int)($_SESSION['cart'][$product_id] ?? 0);
        $availableToAdd = (int)$selectedProduct['stock'] - $currentQty;

        if ($requestedQty > $availableToAdd) {
            $_SESSION['cart_message'] =
                "Only " . max(0, $availableToAdd) . " more item(s) can be added to your cart.";
        } else {
            $_SESSION['cart'][$product_id] = $currentQty + $requestedQty;
            $_SESSION['cart_message'] =
                $selectedProduct['product_name'] . " added to your cart!";
        }
    }

    header("Location: products.php" . (!empty($_GET['search']) || !empty($_GET['category']) ?
        "?" . http_build_query(['search' => $_GET['search'] ?? '', 'category' => $_GET['category'] ?? 0]) : ""));
    exit;
}

// Cart item count
$cartCount = array_sum($_SESSION['cart']);

// Get success message
$cartMessage = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

// Get search and category filters
$search = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);

// Get categories
$categoryQuery = "SELECT * FROM categories ORDER BY category_name";
$categoryResult = $conn->query($categoryQuery);

// Get products
$sql = "SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c
        ON p.category_id = c.category_id
        WHERE 1=1";

if ($search !== '' && $category > 0) {

    $sql .= " AND p.product_name LIKE ? AND p.category_id = ?";

} elseif ($search !== '') {

    $sql .= " AND p.product_name LIKE ?";

} elseif ($category > 0) {

    $sql .= " AND p.category_id = ?";
}

$sql .= " ORDER BY p.product_name ASC";

$stmt = $conn->prepare($sql);

if ($search !== '' && $category > 0) {

    $keyword = "%" . $search . "%";
    $stmt->bind_param("si", $keyword, $category);

} elseif ($search !== '') {

    $keyword = "%" . $search . "%";
    $stmt->bind_param("s", $keyword);

} elseif ($category > 0) {

    $stmt->bind_param("i", $category);
}

$stmt->execute();
$productResult = $stmt->get_result();

// Escape output safely
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Paris Baguette | Products</title>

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

/* PAGE HEADER */

.page-header {
    background: linear-gradient(110deg, #F8F6F1, #EEE5D5);
    padding: 75px 10%;
    text-align: center;
}

.section-label {
    color: #B18A51;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 15px;
}

.page-header h1 {
    font-size: 42px;
    font-weight: 700;
    margin-bottom: 15px;
}

.page-header p {
    color: #737373;
    font-size: 14px;
    line-height: 1.9;
}

/* PRODUCTS SECTION */

.products-section {
    padding: 65px 10%;
}

/* SEARCH AND FILTER */

.search-box {
    background: #FFFFFF;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 40px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.search-box input,
.search-box select {
    height: 48px;
    border: 1px solid #DDDDDD;
    border-radius: 6px;
    padding: 10px 15px;
    font-family: inherit;
    font-size: 13px;
    width: 100%;
    outline: none;
}

.search-box input:focus,
.search-box select:focus {
    border-color: #203963;
}

.search-btn {
    background: #203963;
    color: #FFFFFF;
    border: none;
    border-radius: 6px;
    height: 48px;
    width: 100%;
    font-size: 13px;
    font-weight: 600;
    transition: 0.3s;
}

.search-btn:hover {
    background: #C7A56A;
}

/* PRODUCT CARDS */

.product-card {
    background: #FFFFFF;
    border-radius: 12px;
    overflow: hidden;
    height: 100%;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
    transition: 0.3s;
}

.product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 25px rgba(0,0,0,0.09);
}

.product-image {
    width: 100%;
    height: 250px;
    object-fit: cover;
    display: block;
    background: #EEEEEE;
}

.product-info {
    padding: 22px;
}

.product-category {
    color: #B18A51;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1.5px;
    text-transform: uppercase;
}

.product-info h5 {
    font-size: 17px;
    font-weight: 600;
    margin: 10px 0;
}

.product-description {
    color: #777777;
    font-size: 12px;
    line-height: 1.8;
    min-height: 45px;
}

.product-price {
    font-size: 20px;
    font-weight: 700;
    margin-top: 20px;
    color: #203963;
}

.stock-status {
    font-size: 11px;
    font-weight: 600;
    margin-top: 12px;
    margin-bottom: 18px;
}

.available {
    color: #25834A;
}

.unavailable {
    color: #C0392B;
}

/* ADD TO CART BUTTON */

.add-cart-btn {
    width: 100%;
    padding: 12px;
    background: #203963;
    color: #FFFFFF;
    border: none;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.add-cart-btn:hover {
    background: #C7A56A;
    color: #203963;
}

.add-cart-btn:disabled {
    background: #CCCCCC;
    color: #666666;
    cursor: not-allowed;
}

/* CLICKABLE PRODUCT CARDS */
.product-card {
    cursor: pointer;
}

.product-card:focus-within {
    outline: 2px solid #C7A56A;
    outline-offset: 3px;
}

.product-card .product-image {
    transition: transform 0.35s ease;
}

.product-card:hover .product-image {
    transform: scale(1.025);
}

.product-card {
    isolation: isolate;
}

/* PRODUCT DETAIL POPUP */
.product-detail-modal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 18px 55px rgba(20, 37, 65, 0.22);
}

.product-detail-modal .modal-header {
    border-bottom: 0;
    padding: 18px 22px 8px;
}

.product-detail-modal .modal-title {
    color: #203963;
    font-size: 20px;
    font-weight: 700;
}

.product-detail-modal .btn-close {
    box-shadow: none;
}

.product-detail-modal .modal-body {
    padding: 12px 24px 26px;
}

.modal-product-image {
    width: 100%;
    height: 290px;
    object-fit: cover;
    border-radius: 10px;
    background: #F1EEE8;
    margin-bottom: 20px;
}

.modal-product-category {
    color: #B18A51;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.7px;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.modal-product-description {
    color: #777;
    font-size: 13px;
    line-height: 1.8;
    margin-bottom: 18px;
}

.modal-product-price {
    color: #203963;
    font-size: 25px;
    font-weight: 700;
    margin-bottom: 8px;
}

.modal-stock-status {
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 20px;
}

.modal-quantity-label {
    color: #203963;
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.modal-quantity-input {
    width: 100%;
    max-width: 125px;
    height: 43px;
    border: 1px solid #D8D8D8;
    border-radius: 7px;
    padding: 8px 12px;
    color: #203963;
    font-family: inherit;
}

.modal-add-cart-btn {
    width: 100%;
    margin-top: 20px;
    padding: 14px 18px;
    background: #203963;
    color: #FFF;
    border: 0;
    border-radius: 7px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    transition: 0.25s;
}

.modal-add-cart-btn:hover {
    background: #C7A56A;
    color: #203963;
}

.modal-add-cart-btn:disabled {
    background: #CCC;
    color: #666;
    cursor: not-allowed;
}

@media (max-width: 575px) {
    .product-detail-modal .modal-dialog {
        margin: 12px;
    }
    .modal-product-image {
        height: 220px;
    }
    .product-detail-modal .modal-body {
        padding: 10px 18px 22px;
    }
}

/* PRODUCT COUNT */

.product-count {
    font-size: 13px;
    color: #777777;
    margin-bottom: 25px;
}

/* SUCCESS MESSAGE */

.success-message {
    background: #E5F3E9;
    color: #25834A;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    font-size: 13px;
    font-weight: 500;
}

/* EMPTY MESSAGE */

.empty-message {
    background: #FFFFFF;
    padding: 60px 20px;
    text-align: center;
    border-radius: 12px;
    color: #777777;
}

.empty-message h4 {
    color: #203963;
    font-weight: 600;
    margin-bottom: 15px;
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

@media (max-width: 768px) {
    .page-header {
        padding: 55px 7%;
    }

    .page-header h1 {
        font-size: 32px;
    }

    .products-section {
        padding: 45px 7%;
    }

    .product-image {
        height: 220px;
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
                    <a class="nav-link active" href="products.php">Products</a>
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


<!-- PAGE HEADER -->

<section class="page-header">

    <div class="section-label">
        FRESHLY BAKED FOR YOU
    </div>

    <h1>Our Products</h1>

    <p>
        Discover our delicious selection of freshly baked bread,
        pastries, cakes, sandwiches and beverages.
    </p>

</section>


<!-- PRODUCTS SECTION -->

<section class="products-section">

    <div class="container-fluid">

        <!-- SUCCESS MESSAGE -->

        <?php if ($cartMessage !== ''): ?>

            <div class="success-message">

                <?php echo e($cartMessage); ?>

                <a href="cart.php"
                   style="color:#203963; font-weight:600; margin-left:8px;">

                    View Cart

                </a>

            </div>

        <?php endif; ?>


        <!-- SEARCH AND CATEGORY FILTER -->

        <form method="GET" action="products.php" class="search-box">

            <div class="row g-3">

                <div class="col-md-6">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search for your favourite products..."
                        value="<?php echo e($search); ?>">

                </div>

                <div class="col-md-4">

                    <select name="category">

                        <option value="0">All Categories</option>

                        <?php while ($cat = $categoryResult->fetch_assoc()): ?>

                            <option
                                value="<?php echo (int)$cat['category_id']; ?>"
                                <?php echo ($category == $cat['category_id']) ? 'selected' : ''; ?>>

                                <?php echo e($cat['category_name']); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="col-md-2">

                    <button type="submit" class="search-btn">
                        Search
                    </button>

                </div>

            </div>

        </form>


        <!-- PRODUCT COUNT -->

        <div class="product-count">

            Showing <?php echo $productResult->num_rows; ?> product(s)

        </div>


        <!-- PRODUCT DISPLAY -->

        <div class="row g-4">

            <?php if ($productResult->num_rows > 0): ?>

                <?php while ($product = $productResult->fetch_assoc()): ?>

                    <?php
                    $isAvailable = (
                        $product['status'] === 'available'
                        && (int)$product['stock'] > 0
                    );
                    ?>

                    <div class="col-lg-4 col-md-6">

                        <div class="product-card product-card-trigger"
                             role="button"
                             tabindex="0"
                             data-bs-toggle="modal"
                             data-bs-target="#productDetailModal"
                             data-product-id="<?php echo (int)$product['product_id']; ?>"
                             data-name="<?php echo e($product['product_name']); ?>"
                             data-category="<?php echo e($product['category_name'] ?? 'Other'); ?>"
                             data-description="<?php echo e($product['description']); ?>"
                             data-price="<?php echo number_format((float)$product['price'], 2, '.', ''); ?>"
                             data-stock="<?php echo (int)$product['stock']; ?>"
                             data-available="<?php echo $isAvailable ? '1' : '0'; ?>"
                             data-image="<?php echo e($product['image'] ?: 'images/placeholder.png'); ?>"
                             aria-label="View details for <?php echo e($product['product_name']); ?>">

                            <img
                                src="<?php echo e($product['image'] ?: 'images/placeholder.png'); ?>"
                                alt="<?php echo e($product['product_name']); ?>"
                                class="product-image"
                                onerror="this.onerror=null; this.src='https://placehold.co/600x400?text=Image+Not+Found';">

                            <div class="product-info">
                                <div class="product-category">
                                    <?php echo e($product['category_name'] ?? 'Other'); ?>
                                </div>

                                <h5><?php echo e($product['product_name']); ?></h5>

                                <p class="product-description">
                                    <?php echo e($product['description']); ?>
                                </p>

                                <div class="product-price">
                                    RM <?php echo number_format((float)$product['price'], 2); ?>
                                </div>

                                <div class="stock-status <?php echo $isAvailable ? 'available' : 'unavailable'; ?>">
                                    <?php if ($isAvailable): ?>
                                        Available | <?php echo (int)$product['stock']; ?> in stock
                                    <?php else: ?>
                                        Currently Unavailable
                                    <?php endif; ?>
                                </div>

                                <div class="add-cart-btn text-center">
                                    <?php echo $isAvailable ? 'View Product +' : 'View Details'; ?>
                                </div>
                            </div>
                        </div>

                    </div>

                <?php endwhile; ?>


            <?php else: ?>

                <!-- NO PRODUCTS FOUND -->

                <div class="col-12">

                    <div class="empty-message">

                        <h4>No Products Found</h4>

                        <p>
                            Sorry, we couldn't find any products matching your search.
                            Please try another product or category.
                        </p>

                        <a href="products.php"
                           class="btn btn-primary mt-3"
                           style="background:#203963;border:none;">

                            View All Products

                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- PRODUCT DETAIL MODAL -->
<div class="modal fade product-detail-modal" id="productDetailModal" tabindex="-1" aria-labelledby="productModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productModalTitle">Product Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <img id="modalProductImage" class="modal-product-image" src="" alt="Product image">
                <div class="modal-product-category" id="modalProductCategory"></div>
                <h3 class="modal-title mb-2" id="modalProductName"></h3>
                <p class="modal-product-description" id="modalProductDescription"></p>
                <div class="modal-product-price" id="modalProductPrice"></div>
                <div class="modal-stock-status" id="modalProductStock"></div>

                <form method="POST" action="products.php" id="modalAddToCartForm">
                    <input type="hidden" name="product_id" id="modalProductId">
                    <label for="modalProductQuantity" class="modal-quantity-label">Quantity</label>
                    <input type="number" name="quantity" id="modalProductQuantity" class="modal-quantity-input" value="1" min="1" step="1" required>
                    <button type="submit" name="add_to_cart" value="1" class="modal-add-cart-btn" id="modalAddToCartButton">
                        Add to Cart +
                    </button>
                </form>
            </div>
        </div>
    </div>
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


<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('productDetailModal');
    const modalImage = document.getElementById('modalProductImage');
    const modalName = document.getElementById('modalProductName');
    const modalCategory = document.getElementById('modalProductCategory');
    const modalDescription = document.getElementById('modalProductDescription');
    const modalPrice = document.getElementById('modalProductPrice');
    const modalStock = document.getElementById('modalProductStock');
    const modalProductId = document.getElementById('modalProductId');
    const modalQuantity = document.getElementById('modalProductQuantity');
    const addButton = document.getElementById('modalAddToCartButton');

    function openProductDetails(card) {
        const name = card.dataset.name || 'Product';
        const category = card.dataset.category || '';
        const description = card.dataset.description || 'No description available.';
        const price = Number(card.dataset.price || 0).toFixed(2);
        const stock = parseInt(card.dataset.stock || '0', 10);
        const available = card.dataset.available === '1' && stock > 0;
        const image = card.dataset.image || 'images/placeholder.png';

        modalImage.src = image;
        modalImage.alt = name;
        modalImage.onerror = function () {
            this.onerror = null;
            this.src = 'https://placehold.co/900x600?text=Image+Not+Found';
        };
        modalName.textContent = name;
        modalCategory.textContent = category;
        modalDescription.textContent = description;
        modalPrice.textContent = 'RM ' + price;
        modalProductId.value = card.dataset.productId;
        modalQuantity.value = 1;
        modalQuantity.min = 1;
        modalQuantity.max = Math.max(stock, 1);
        modalQuantity.disabled = !available;
        addButton.disabled = !available;

        if (available) {
            modalStock.textContent = 'Available | ' + stock + ' in stock';
            modalStock.style.color = '#25834A';
            addButton.textContent = 'Add to Cart +';
        } else {
            modalStock.textContent = 'Currently Unavailable';
            modalStock.style.color = '#C0392B';
            addButton.textContent = 'Unavailable';
        }
    }

    document.querySelectorAll('.product-card-trigger').forEach(function (card) {
        card.addEventListener('show.bs.modal', function () {
            openProductDetails(card);
        });

        card.addEventListener('click', function (event) {
            if (event.target.closest('a, button, form, input, select, textarea')) return;
            openProductDetails(card);
        });

        card.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openProductDetails(card);
                const modalInstance = bootstrap.Modal.getOrCreateInstance(modal);
                modalInstance.show();
            }
        });
    });

    modalQuantity.addEventListener('input', function () {
        const max = parseInt(this.max || '1', 10);
        const value = parseInt(this.value || '1', 10);
        if (value > max) this.value = max;
        if (value < 1) this.value = 1;
    });

    modal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        if (trigger && trigger.classList.contains('product-card-trigger')) {
            openProductDetails(trigger);
        }
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php
$stmt->close();
$conn->close();
?>
