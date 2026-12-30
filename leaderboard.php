
<?php
session_start();

require_once 'db.php';

// LOGIN INFORMATION
$isLoggedIn = isset($_SESSION['user_id']);
$customerName = $_SESSION['full_name'] ?? '';

// CART QUANTITY
$cartCount = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}

// CURRENT PAGE
$currentPage = basename($_SERVER['PHP_SELF']);

// GET LEADERBOARD DATA
$leaderboard = [];
$error = '';

$sql = "
    SELECT
        u.user_id,
        u.full_name,
        COALESCE(SUM(ph.points), 0) AS total_points
    FROM users u
    LEFT JOIN points_history ph
        ON u.user_id = ph.user_id
    GROUP BY u.user_id, u.full_name
    HAVING total_points > 0
    ORDER BY total_points DESC, u.full_name ASC
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $leaderboard[] = $row;
    }
} else {
    $error = "Unable to load leaderboard: " . $conn->error;
}

// GET CURRENT CUSTOMER RANK
$myRank = null;

if ($isLoggedIn) {
    foreach ($leaderboard as $index => $player) {
        if ((int)$player['user_id'] === (int)$_SESSION['user_id']) {
            $myRank = $index + 1;
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Leaderboard | Paris Baguette</title>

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
.navbar .nav-link.active:not(.leaderboard-toggle) {
    color: #D6B77B !important;
}

.navbar .nav-link.active:not(.leaderboard-toggle)::after {
    content: "";
    position: absolute;
    left: 11px;
    right: 11px;
    bottom: 3px;
    height: 2px;
    background: #D6B77B;
    border-radius: 2px;
}

/* CART */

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

/* LEADERBOARD BUTTON */

.leaderboard-toggle {
    border: 1px solid rgba(214, 183, 123, 0.75);
    border-radius: 6px;
    padding: 9px 14px !important;
    margin-left: 7px !important;
    color: #FFFFFF !important;
    display: inline-block;
}

.leaderboard-toggle:hover,
.leaderboard-toggle:focus,
.leaderboard-toggle.active {
    background: #C7A56A;
    border-color: #C7A56A;
    color: #FFFFFF !important;
}

/* ACCOUNT BUTTON */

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

/* ACCOUNT DROPDOWN */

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

.account-menu .dropdown-item:hover {
    background: #F4EFE5;
    color: #9A733E;
}

.navbar-toggler {
    border: 1px solid rgba(255,255,255,0.65);
}

.navbar-toggler-icon {
    filter: brightness(0) invert(1);
}

/* PAGE HEADER */

.page-header {
    text-align: center;
    padding: 65px 20px 35px;
}

.section-label {
    color: #B18A51;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.page-header h1 {
    font-size: 40px;
    font-weight: 700;
    margin-bottom: 12px;
}

.page-header p {
    color: #777777;
    font-size: 14px;
}

/* CUSTOMER RANK CARD */

.my-rank-card {
    max-width: 1100px;
    margin: 0 auto 35px;
    padding: 28px 35px;
    background: #203963;
    border-radius: 13px;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.my-rank-card h3 {
    font-size: 20px;
    font-weight: 600;
    margin-bottom: 7px;
}

.my-rank-card p {
    font-size: 13px;
    color: #D5DCE7;
    margin: 0;
}

.rank-number {
    font-size: 36px;
    font-weight: 700;
    color: #D6B77B;
}

/* LEADERBOARD CONTAINER */

.leaderboard-container {
    max-width: 1100px;
    margin: 0 auto 80px;
    padding: 0 20px;
}

.leaderboard-box {
    background: #FFFFFF;
    border-radius: 14px;
    padding: 30px;
    box-shadow: 0 8px 25px rgba(32,57,99,0.06);
}

.leaderboard-title {
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 25px;
}

/* TABLE */

.leaderboard-table {
    width: 100%;
    border-collapse: collapse;
}

.leaderboard-table thead {
    background: #203963;
    color: #FFFFFF;
}

.leaderboard-table th {
    padding: 16px;
    font-size: 13px;
    font-weight: 600;
    text-align: left;
}

.leaderboard-table td {
    padding: 17px 16px;
    border-bottom: 1px solid #EEEEEE;
    font-size: 13px;
    color: #555555;
}

.leaderboard-table tbody tr:hover {
    background: #F8F6F1;
}

.leaderboard-table tbody tr:last-child td {
    border-bottom: none;
}

.rank-position {
    font-weight: 700;
    color: #203963;
    font-size: 16px;
}

.customer-name {
    color: #203963;
    font-weight: 600;
}

.points-value {
    color: #B18A51;
    font-weight: 700;
}

/* TOP THREE */

.top-rank {
    color: #B18A51;
    font-weight: 700;
}

.my-row {
    background: #F8F2E6;
}

/* EMPTY STATE */

.empty-message {
    text-align: center;
    padding: 45px 15px;
    color: #777777;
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

    .leaderboard-toggle,
    .account-toggle {
        margin: 5px 0 !important;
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

    .page-header h1 {
        font-size: 30px;
    }

    .leaderboard-box {
        padding: 18px 12px;
        overflow-x: auto;
    }

    .leaderboard-table {
        min-width: 500px;
    }

    .my-rank-card {
        padding: 22px;
    }
}

</style>

</head>

<body>

<!-- NAVIGATION BAR -->

<nav class="navbar navbar-expand-lg">

<div class="container-fluid">

    <a class="navbar-brand" href="index.php">
        PARIS BAGUETTE
    </a>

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
                    Cart
                    <span class="cart-badge">
                        <?= (int)$cartCount ?>
                    </span>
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
                        <a class="dropdown-item" href="my_profile.php">
                            My Profile
                        </a>
                    </li>

                    <li>
                        <a class="dropdown-item" href="order_history.php">
                            Order History
                        </a>
                    </li>

                    <li>
                        <a class="dropdown-item" href="rewards.php">
                            Rewards
                        </a>
                    </li>

                    <li>
                        <a class="dropdown-item" href="my_rewards.php">
                            My Rewards
                        </a>
                    </li>

                    <li>
                        <a class="dropdown-item" href="leaderboard.php">
                            Leaderboard
                        </a>
                    </li>

                    <li>
                        <a class="dropdown-item" href="performance_graph.php">
                            Performance Graph
                        </a>
                    </li>

                    <li><hr class="dropdown-divider"></li>

                    <li>
                        <a class="dropdown-item" href="logout.php">
                            Logout
                        </a>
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


<!-- PAGE HEADER -->

<section class="page-header">

    <div class="section-label">
        PB SweetQuest
    </div>

    <h1>Customer Leaderboard</h1>

    <p>
        Discover the top SweetQuest members and see who has earned
        the most loyalty points!
    </p>

</section>


<!-- MY RANK -->

<?php if ($isLoggedIn): ?>

<div class="my-rank-card">

    <div>
        <h3>Hello, <?= htmlspecialchars($customerName) ?>!</h3>

        <p>
            Keep shopping and completing challenges to earn more points.
        </p>
    </div>

    <div>
        <p>Your Current Ranking</p>

        <div class="rank-number">
            <?= $myRank !== null ? '#' . $myRank : 'Not Ranked' ?>
        </div>
    </div>

</div>

<?php endif; ?>


<!-- LEADERBOARD TABLE -->

<div class="leaderboard-container">

    <div class="leaderboard-box">

        <h2 class="leaderboard-title">
            Top SweetQuest Members
        </h2>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php elseif (count($leaderboard) > 0): ?>

            <div class="table-responsive">

                <table class="leaderboard-table">

                    <thead>

                        <tr>
                            <th>Rank</th>
                            <th>Customer Name</th>
                            <th>Total Points</th>
                            <th>Achievement</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($leaderboard as $index => $player): ?>

                        <?php
                            $rank = $index + 1;

                            $isMe = $isLoggedIn &&
                                (int)$player['user_id'] ===
                                (int)$_SESSION['user_id'];

                            if ($rank === 1) {
                                $achievement = 'Top Member';
                            } elseif ($rank === 2) {
                                $achievement = '2nd Place';
                            } elseif ($rank === 3) {
                                $achievement = '3rd Place';
                            } else {
                                $achievement = 'SweetQuest Member';
                            }
                        ?>

                        <tr class="<?= $isMe ? 'my-row' : '' ?>">

                            <td>
                                <span class="rank-position
                                    <?= $rank <= 3 ? 'top-rank' : '' ?>">
                                    #<?= $rank ?>
                                </span>
                            </td>

                            <td>
                                <span class="customer-name">
                                    <?= htmlspecialchars($player['full_name']) ?>

                                    <?php if ($isMe): ?>
                                        (You)
                                    <?php endif; ?>

                                </span>
                            </td>

                            <td>
                                <span class="points-value">
                                    <?= number_format((int)$player['total_points']) ?>
                                    Points
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($achievement) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-message">

                <h5>No leaderboard records yet.</h5>

                <p>
                    Start shopping and completing challenges
                    to become one of the top members!
                </p>

            </div>

        <?php endif; ?>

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


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
