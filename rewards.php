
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

$message = "";
$error = "";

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

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// GET CUSTOMER POINTS
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(points), 0) AS balance
    FROM points_history
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$balance = (int)$stmt->get_result()->fetch_assoc()['balance'];

$stmt->close();

// GET PENDING REDEMPTION POINTS
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(points_used), 0) AS reserved
    FROM redemptions
    WHERE user_id = ? AND status = 'pending'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$reserved = (int)$stmt->get_result()->fetch_assoc()['reserved'];

$stmt->close();

$availablePoints = $balance - $reserved;


// PROCESS REDEMPTION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $reward_id = (int)($_POST['reward_id'] ?? 0);
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request. Please refresh the page.";

    } elseif ($reward_id <= 0) {

        $error = "Invalid reward selected.";

    } else {

        try {

            $conn->begin_transaction();

            // LOCK REWARD
            $stmt = $conn->prepare("
                SELECT reward_id, reward_name, points_required, stock, status
                FROM rewards
                WHERE reward_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $reward_id);
            $stmt->execute();

            $reward = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if (
                !$reward ||
                $reward['status'] !== 'available' ||
                (int)$reward['stock'] <= 0
            ) {
                throw new Exception("This reward is currently unavailable.");
            }

            // GET CURRENT POINTS
            $stmt = $conn->prepare("
                SELECT COALESCE(SUM(points), 0) AS balance
                FROM points_history
                WHERE user_id = ?
            ");

            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            $currentBalance = (int)$stmt->get_result()->fetch_assoc()['balance'];

            $stmt->close();

            // GET RESERVED POINTS
            $stmt = $conn->prepare("
                SELECT COALESCE(SUM(points_used), 0) AS reserved
                FROM redemptions
                WHERE user_id = ? AND status = 'pending'
            ");

            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            $currentReserved = (int)$stmt->get_result()->fetch_assoc()['reserved'];

            $stmt->close();

            $requiredPoints = (int)$reward['points_required'];

            // CHECK CUSTOMER POINTS
            if ($currentBalance - $currentReserved < $requiredPoints) {
                throw new Exception("You do not have enough points.");
            }

            // CHECK REWARD STOCK
            $stmt = $conn->prepare("
                SELECT COUNT(*) AS pending_count
                FROM redemptions
                WHERE reward_id = ? AND status = 'pending'
            ");

            $stmt->bind_param("i", $reward_id);
            $stmt->execute();

            $pendingCount = (int)$stmt->get_result()->fetch_assoc()['pending_count'];

            $stmt->close();

            if ($pendingCount >= (int)$reward['stock']) {
                throw new Exception("This reward is fully reserved.");
            }

            // CREATE REDEMPTION REQUEST
            $stmt = $conn->prepare("
                INSERT INTO redemptions
                (user_id, reward_id, points_used, status)
                VALUES (?, ?, ?, 'pending')
            ");

            $stmt->bind_param(
                "iii",
                $user_id,
                $reward_id,
                $requiredPoints
            );

            $stmt->execute();
            $stmt->close();

            $conn->commit();

            header("Location: rewards.php?requested=1");
            exit();

        } catch (Exception $e) {

            $conn->rollback();

            $error = $e->getMessage();
        }
    }
}


// SUCCESS MESSAGE
if (isset($_GET['requested'])) {
    $message = "Your redemption request has been submitted successfully!";
}


// REFRESH POINTS
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(points), 0) AS balance
    FROM points_history
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$balance = (int)$stmt->get_result()->fetch_assoc()['balance'];

$stmt->close();

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(points_used), 0) AS reserved
    FROM redemptions
    WHERE user_id = ? AND status = 'pending'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$reserved = (int)$stmt->get_result()->fetch_assoc()['reserved'];

$stmt->close();

$availablePoints = $balance - $reserved;


// GET AVAILABLE REWARDS
$rewards = $conn->query("
    SELECT *
    FROM rewards
    WHERE status = 'available'
    AND stock > 0
    ORDER BY points_required ASC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Rewards | Paris Baguette</title>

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

/* NAVIGATION BAR - same size and format as other customer pages */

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

/* POINTS CARD */

.points-card {
    background: linear-gradient(120deg, #203963, #304D79);
    color: white;
    padding: 35px;
    border-radius: 15px;
    margin-bottom: 40px;
}

.points-card p {
    color: #D5DCE7;
    font-size: 14px;
}

.points-card h2 {
    font-size: 42px;
    margin: 10px 0;
}

.points-card small {
    color: #C7A56A;
}

/* ALERTS */

.alert {
    padding: 15px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 13px;
}

.success {
    background: #E6F5EA;
    color: #267342;
}

.error {
    background: #FCE8E8;
    color: #B52B2B;
}

/* REWARDS */

.section-title {
    font-size: 25px;
    margin-bottom: 25px;
}

.reward-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 55px;
}

.reward-card {
    background: white;
    border-radius: 12px;
    padding: 28px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
    display: flex;
    flex-direction: column;
}

.reward-image {
    width: 100%;
    height: 180px;
    object-fit: cover;
    border-radius: 9px;
    margin-bottom: 20px;
}

.reward-icon {
    width: 65px;
    height: 65px;
    background: #F3EBDD;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 30px;
    margin-bottom: 20px;
}

.reward-card h3 {
    font-size: 18px;
    margin-bottom: 10px;
}

.reward-card p {
    color: #777;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 20px;
    flex-grow: 1;
}

.reward-points {
    color: #B18A51;
    font-size: 19px;
    font-weight: 700;
    margin-bottom: 10px;
}

.reward-stock {
    font-size: 12px;
    color: #777;
    margin-bottom: 20px;
}

/* REDEEM BUTTON */

.redeem-btn {
    background: #203963;
    color: white;
    border: none;
    padding: 13px;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    width: 100%;
    transition: 0.3s;
}

.redeem-btn:hover {
    background: #C7A56A;
}

.redeem-btn:disabled {
    background: #aaa;
    cursor: not-allowed;
}

/* EMPTY MESSAGE */

.empty {
    background: white;
    text-align: center;
    padding: 50px 20px;
    border-radius: 12px;
    color: #777;
    margin-bottom: 50px;
}

.empty h3 {
    color: #203963;
    margin-bottom: 10px;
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

@media(max-width: 1000px) {

    .navbar {
        height: auto;
        min-height: 112px;
        padding: 20px 5%;
        flex-direction: column;
        gap: 15px;
    }

    .nav-links {
        flex-wrap: wrap;
        justify-content: center;
        gap: 12px;
    }

    .nav-links a {
        margin-left: 0;
    }

    .reward-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 600px) {

    .navbar h2 {
        font-size: 22px;
    }

    .nav-links a {
        font-size: 12px;
    }

    .container {
        padding: 0 15px;
    }

    .heading h1 {
        font-size: 28px;
    }

    .reward-grid {
        grid-template-columns: 1fr;
    }

    .points-card h2 {
        font-size: 34px;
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
                        <li><a class="dropdown-item active-account-item" href="rewards.php">Rewards</a></li>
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


<!-- MAIN CONTENT -->

<div class="container">

    <div class="heading">

        <h1>SweetQuest Rewards</h1>

        <p>
            Enjoy exclusive rewards and redeem your points for delicious treats!
        </p>

    </div>


    <!-- ALERTS -->

    <?php if ($message): ?>

        <div class="alert success">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <!-- CUSTOMER POINTS -->

    <div class="points-card">

        <p>
            Welcome back, <?= htmlspecialchars($customerName) ?>!
        </p>

        <h2>
            <?= number_format($availablePoints) ?> Points
        </h2>

        <small>Available points to redeem</small>

        <?php if ($reserved > 0): ?>

            <p style="margin-top:12px;">
                <?= number_format($reserved) ?> points reserved for pending requests.
            </p>

        <?php endif; ?>

    </div>


    <!-- AVAILABLE REWARDS -->

    <h2 class="section-title">Available Rewards</h2>

    <?php if ($rewards->num_rows > 0): ?>

        <div class="reward-grid">

            <?php while ($reward = $rewards->fetch_assoc()): ?>

                <div class="reward-card">

                    <?php if (!empty($reward['image'])): ?>

                        <img
                            src="images/<?= htmlspecialchars(basename($reward['image']), ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($reward['reward_name']) ?>"
                            class="reward-image"
                        >

                    <?php else: ?>

                        <div class="reward-icon">
                            🎁
                        </div>

                    <?php endif; ?>


                    <h3>
                        <?= htmlspecialchars($reward['reward_name']) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars(
                            $reward['description'] ??
                            'Enjoy this exclusive Paris Baguette reward!'
                        ) ?>
                    </p>

                    <div class="reward-points">

                        <?= number_format((int)$reward['points_required']) ?> Points

                    </div>

                    <div class="reward-stock">

                        Stock: <?= (int)$reward['stock'] ?> available

                    </div>


                    <!-- REDEMPTION FORM -->

                    <form
                        method="POST"
                        action="rewards.php"
                        onsubmit="return confirm('Are you sure you want to redeem this reward?');"
                    >

                        <input
                            type="hidden"
                            name="reward_id"
                            value="<?= (int)$reward['reward_id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                        >

                        <button
                            type="submit"
                            class="redeem-btn"
                            <?= $availablePoints < (int)$reward['points_required'] ? 'disabled' : '' ?>
                        >

                            <?= $availablePoints < (int)$reward['points_required']
                                ? 'Not Enough Points'
                                : 'Redeem Reward' ?>

                        </button>

                    </form>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <h3>No Rewards Available Yet</h3>

            <p>
                Please check again later for new rewards.
            </p>

        </div>

    <?php endif; ?>

</div>


<!-- FOOTER -->

<footer>

    <h3>PARIS BAGUETTE</h3>

    <p>A Little Taste of Happiness.</p>

    <p>
        © 2026 Paris Baguette Malaysia. All Rights Reserved.
    </p>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
$conn->close();
?>
