<?php
session_start();
require_once 'db.php';

// CUSTOMER LOGIN PROTECTION
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$customerName = $_SESSION['full_name'] ?? 'Customer';

// CART COUNT
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (is_array($item)) {
            $cartCount += (int)($item['quantity'] ?? $item['qty'] ?? 0);
        } else {
            $cartCount += (int)$item;
        }
    }
}

// GET REDEMPTION HISTORY
$stmt = $conn->prepare("
    SELECT
        r.redemption_id,
        r.points_used,
        r.redemption_date,
        r.status,
        rw.reward_name,
        rw.description
    FROM redemptions r
    LEFT JOIN rewards rw
        ON r.reward_id = rw.reward_id
    WHERE r.user_id = ?
    ORDER BY r.redemption_date DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$history = $stmt->get_result();
$totalRequests = $history->num_rows;
$totalPointsUsed = 0;
$records = [];

while ($row = $history->fetch_assoc()) {
    $records[] = $row;
    $totalPointsUsed += (int)$row['points_used'];
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Rewards | Paris Baguette</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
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

/* NAVIGATION BAR - SHARED CUSTOMER NAVBAR */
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
.account-menu .dropdown-item:focus,
.account-menu .dropdown-item.active-account-item {
    background: #F4EFE5;
    color: #9A733E;
}

.account-menu .dropdown-item.active-account-item {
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

/* MAIN CONTAINER */
.container {
    max-width: 1300px;
    margin: 50px auto;
    padding: 0 30px;
}

.heading {
    margin-bottom: 30px;
}

.heading h1 {
    font-size: 36px;
    margin-bottom: 8px;
    font-weight: 700;
}

.heading p {
    color: #777;
    font-size: 14px;
}

/* SUMMARY CARDS */
.summary {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.summary-card p {
    color: #777;
    font-size: 13px;
}

.summary-card h2 {
    font-size: 30px;
    margin-top: 8px;
}

/* REDEMPTION HISTORY SECTION */
.section {
    background: white;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.section h2 {
    font-size: 21px;
    margin-bottom: 25px;
}

/* TABLE */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

thead {
    background: #203963;
    color: white;
}

th {
    padding: 16px;
    text-align: left;
    font-size: 12px;
}

td {
    padding: 16px;
    border-bottom: 1px solid #eee;
    font-size: 12px;
}

tbody tr:hover {
    background: #FAF8F3;
}

.reward-name {
    font-weight: 600;
}

.points {
    color: #B18A51;
    font-weight: 700;
}

/* EMPTY MESSAGE */
.empty {
    text-align: center;
    padding: 55px 20px;
    color: #777;
}

.empty h3 {
    color: #203963;
    margin-bottom: 10px;
}

.empty a {
    display: inline-block;
    margin-top: 20px;
    background: #203963;
    color: white;
    padding: 12px 22px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    transition: 0.3s;
}

.empty a:hover {
    background: #C7A56A;
}

/* FOOTER */
footer {
    background: #203963;
    color: white;
    text-align: center;
    padding: 30px;
}

footer p {
    color: #D5DCE7;
    font-size: 12px;
    margin-top: 7px;
}

/* RESPONSIVE */
@media(max-width: 768px) {
    .container {
        padding: 0 15px;
    }

    .heading h1 {
        font-size: 27px;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .section {
        padding: 20px;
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
                        <li><a class="dropdown-item" href="order_history.php">Order History</a></li>
                        <li><a class="dropdown-item" href="rewards.php">Rewards</a></li>
                        <li><a class="dropdown-item active-account-item" href="my_rewards.php">My Rewards</a></li>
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

<!-- MAIN CONTENT -->
<div class="container">

    <div class="heading">
        <h1>My Rewards</h1>
        <p>Track your SweetQuest reward redemption history.</p>
    </div>

    <div class="summary">
        <div class="summary-card">
            <p>Total Redemption Requests</p>
            <h2><?= $totalRequests ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Points Used</p>
            <h2><?= number_format($totalPointsUsed) ?></h2>
        </div>
    </div>

    <div class="section">
        <h2>Redemption History</h2>

        <?php if (!empty($records)): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Redemption ID</th>
                            <th>Reward Name</th>
                            <th>Description</th>
                            <th>Points Used</th>
                            <th>Request Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($records as $row): ?>
                            <tr>
                                <td>#<?= (int)$row['redemption_id'] ?></td>
                                <td class="reward-name">
                                    <?= htmlspecialchars($row['reward_name'] ?? 'Reward unavailable') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($row['description'] ?? '-') ?>
                                </td>
                                <td class="points">
                                    <?= number_format((int)$row['points_used']) ?> pts
                                </td>
                                <td>
                                    <?= htmlspecialchars(date('d M Y', strtotime($row['redemption_date']))) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty">
                <h3>No Redemption History Yet</h3>
                <p>You have not submitted any reward redemption requests.</p>
                <a href="rewards.php">Explore Rewards</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- FOOTER -->
<footer>
    <h3>PARIS BAGUETTE</h3>
    <p>A Little Taste of Happiness.</p>
    <p>© 2026 Paris Baguette Malaysia. All Rights Reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$conn->close();
?>
