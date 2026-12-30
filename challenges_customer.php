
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

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cartItem) {
        $cartCount += is_array($cartItem)
            ? (int)($cartItem['quantity'] ?? 1)
            : (int)$cartItem;
    }
}



// ========================================
// CHALLENGE TYPE: INDIVIDUAL OR SQUAD
// ========================================
$challengeType = strtolower($_GET['type'] ?? 'individual');
if (!in_array($challengeType, ['individual', 'squad'], true)) {
    $challengeType = 'individual';
}

// ========================================
// GET THE CUSTOMER'S SQUAD ID
// Do this on BOTH individual and squad pages,
// because the summary counts both challenge types.
// ========================================
$squad_id = 0;

$squadStmt = $conn->prepare("
    SELECT squad_id
    FROM squad_members
    WHERE user_id = ?
    LIMIT 1
");

if (!$squadStmt) {
    die('Unable to prepare squad lookup: ' . htmlspecialchars($conn->error));
}

$squadStmt->bind_param("i", $user_id);
$squadStmt->execute();
$squadResult = $squadStmt->get_result();

if ($squadRow = $squadResult->fetch_assoc()) {
    $squad_id = (int)$squadRow['squad_id'];
}

$squadStmt->close();

// ========================================
// GET ACTIVE CHALLENGES AND THEIR PROGRESS
// ========================================
$stmt = $conn->prepare("
    SELECT
        c.challenge_id,
        c.challenge_name,
        c.challenge_type,
        c.description,
        c.image,
        c.target_value,
        c.bonus_points,
        c.start_date,
        c.end_date,
        COALESCE(cp.current_progress, scp.current_progress, 0) AS current_progress,
        COALESCE(cp.completed, scp.completed, 0) AS completed
    FROM challenges c
    LEFT JOIN challenge_progress cp
        ON c.challenge_id = cp.challenge_id
        AND cp.user_id = ?
        AND c.challenge_type = 'individual'
    LEFT JOIN squad_challenge_progress scp
        ON c.challenge_id = scp.challenge_id
        AND scp.squad_id = ?
        AND c.challenge_type = 'squad'
    WHERE c.status = 'active'
      AND c.challenge_type = ?
      AND (c.start_date IS NULL OR c.start_date <= CURDATE())
      AND (c.end_date IS NULL OR c.end_date >= CURDATE())
    ORDER BY c.challenge_id DESC
");

if (!$stmt) {
    die('Unable to prepare challenge query: ' . htmlspecialchars($conn->error));
}

$stmt->bind_param("iis", $user_id, $squad_id, $challengeType);
$stmt->execute();
$result = $stmt->get_result();

$challenges = [];
$totalBonusPoints = 0;

while ($row = $result->fetch_assoc()) {
    $challenges[] = $row;

    // Bonus points for completed challenges in the currently displayed type.
    if ((int)$row['completed'] === 1) {
        $totalBonusPoints += (int)$row['bonus_points'];
    }
}

$stmt->close();

// ========================================
// COUNT ALL AVAILABLE CHALLENGES
// Include BOTH individual and squad challenges,
// regardless of which challenge page is open.
// ========================================
$availableStmt = $conn->prepare("
    SELECT COUNT(*) AS total_available
    FROM challenges
    WHERE status = 'active'
      AND (start_date IS NULL OR start_date <= CURDATE())
      AND (end_date IS NULL OR end_date >= CURDATE())
");

if (!$availableStmt) {
    die('Unable to prepare available challenge count: ' . htmlspecialchars($conn->error));
}

$availableStmt->execute();
$availableResult = $availableStmt->get_result();
$availableRow = $availableResult->fetch_assoc();
$totalChallenges = (int)($availableRow['total_available'] ?? 0);
$availableStmt->close();

// ========================================
// COUNT COMPLETED CHALLENGES ACROSS BOTH TYPES
// Individual: completed challenges for this customer.
// Squad: completed challenges for this customer's squad.
// ========================================
$countStmt = $conn->prepare("
    SELECT
        (
            SELECT COUNT(DISTINCT challenge_id)
            FROM challenge_progress
            WHERE user_id = ?
              AND completed = 1
        )
        +
        (
            SELECT COUNT(DISTINCT challenge_id)
            FROM squad_challenge_progress
            WHERE squad_id = ?
              AND completed = 1
        ) AS total_completed
");

if (!$countStmt) {
    die('Unable to prepare completed challenge count: ' . htmlspecialchars($conn->error));
}

$countStmt->bind_param("ii", $user_id, $squad_id);
$countStmt->execute();
$countResult = $countStmt->get_result();
$countRow = $countResult->fetch_assoc();
$totalCompleted = (int)($countRow['total_completed'] ?? 0);
$countStmt->close();


// ========================================
// HELPER FUNCTION
// ========================================

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= $challengeType === 'squad' ? 'Squad Challenges' : 'Individual Challenges' ?> | Paris Baguette</title>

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

/* NAVIGATION BAR - same sizing and styling as index.php */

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
}

.heading p {
    color: #777;
    font-size: 14px;
}

/* WELCOME BANNER */

.welcome-banner {
    background: linear-gradient(120deg, #203963, #344F79);
    color: white;
    padding: 35px;
    border-radius: 15px;
    margin-bottom: 40px;
}

.welcome-banner p {
    font-size: 14px;
    color: #E0E5ED;
}

.welcome-banner h2 {
    font-size: 36px;
    margin: 12px 0;
}

.welcome-banner .highlight {
    color: #C7A56A;
}

/* SUMMARY */

.summary {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 40px;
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

/* INDIVIDUAL / SQUAD CHALLENGE SELECTOR */

.challenge-type-selector {
    display: flex;
    gap: 15px;
    margin: 28px 0 38px;
}

.challenge-type-button {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 7px;
    padding: 22px 25px;
    border: 1px solid #E5E0D7;
    border-radius: 12px;
    background: #FFFFFF;
    color: #203963;
    text-decoration: none;
    transition: 0.2s ease;
}

.challenge-type-button:hover {
    border-color: #C7A56A;
    transform: translateY(-2px);
    color: #203963;
}

.challenge-type-button.active {
    background: #203963;
    border-color: #203963;
    color: #FFFFFF;
}

.challenge-type-button strong {
    font-size: 19px;
}

.challenge-type-button span {
    font-size: 12px;
    opacity: 0.78;
}

.squad-info {
    background: #FFFFFF;
    border-left: 4px solid #C7A56A;
    border-radius: 9px;
    padding: 18px 22px;
    margin: 0 0 28px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.03);
}

.squad-info p {
    color: #777;
    font-size: 13px;
    margin: 6px 0 12px;
}

.squad-info a {
    display: inline-block;
    background: #203963;
    color: #FFFFFF;
    text-decoration: none;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 13px;
}

@media(max-width: 600px) {
    .challenge-type-selector {
        flex-direction: column;
        gap: 10px;
    }
}

/* CHALLENGES */

.section-heading {
    margin-bottom: 25px;
}

.section-heading h2 {
    font-size: 25px;
    margin-bottom: 6px;
}

.section-heading p {
    font-size: 13px;
    color: #777;
}

.challenge-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.challenge-card {
    background: white;
    border-radius: 13px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
    transition: 0.3s;
}

.challenge-card:hover {
    transform: translateY(-4px);
}

/* CHALLENGE IMAGE */

.challenge-image {
    width: 100%;
    height: 210px;
    object-fit: cover;
    display: block;
}

.no-image {
    width: 100%;
    height: 210px;
    background: #F0E8D8;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #B18A51;
    font-size: 14px;
}

/* CHALLENGE CONTENT */

.challenge-content {
    padding: 25px;
}

.challenge-card h3 {
    font-size: 19px;
    margin-bottom: 10px;
}

.challenge-description {
    font-size: 13px;
    color: #777;
    line-height: 1.7;
    min-height: 45px;
}

.bonus {
    margin: 20px 0;
    color: #B18A51;
    font-size: 23px;
    font-weight: 700;
}

.bonus small {
    font-size: 12px;
    font-weight: 500;
}

/* PROGRESS */

.progress-info {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 9px;
}

.progress-bar {
    width: 100%;
    height: 9px;
    background: #EAE6DE;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #C7A56A;
    border-radius: 20px;
    transition: width 0.3s;
}

.completed-fill {
    background: #4A9B68;
}

/* STATUS */

.challenge-status {
    display: inline-block;
    margin-top: 20px;
    padding: 7px 14px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

.status-active {
    background: #FFF3D8;
    color: #A16D13;
}

.status-completed {
    background: #E6F5EA;
    color: #267342;
}

/* DATES */

.challenge-date {
    margin-top: 15px;
    font-size: 11px;
    color: #999;
}

/* EMPTY MESSAGE */

.empty {
    background: white;
    text-align: center;
    padding: 60px 20px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.empty h3 {
    margin-bottom: 10px;
}

.empty p {
    color: #777;
    font-size: 13px;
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

@media(max-width: 1100px) {

    .challenge-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 768px) {

    .container {
        padding: 0 15px;
    }

    .heading h1 {
        font-size: 28px;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .challenge-grid {
        grid-template-columns: 1fr;
    }

    .welcome-banner h2 {
        font-size: 28px;
    }

    .challenge-image,
    .no-image {
        height: 200px;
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
                    <a class="nav-link active" href="challenges_customer.php">Challenges</a>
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

        <h1>SweetQuest Challenges</h1>

        <p>
            Choose between individual challenges and squad challenges to earn extra reward points!
        </p>

    </div>


    <!-- WELCOME BANNER -->

    <div class="welcome-banner">

        <p>Welcome back, <?= e($customerName) ?>!</p>

        <h2>
            Your Next Reward Starts Here!
        </h2>

        <p>
            Complete challenges and collect
            <span class="highlight">bonus points</span>
            to enjoy more delicious treats.
        </p>

    </div>


    <!-- SUMMARY -->

    <div class="summary">

        <div class="summary-card">

            <p>Available Challenges</p>

            <h2><?= $totalChallenges ?></h2>

        </div>

        <div class="summary-card">

            <p>Completed Challenges</p>

            <h2><?= $totalCompleted ?></h2>

        </div>

    </div>


    <!-- CHOOSE CHALLENGE TYPE -->
    <div class="challenge-type-selector">
        <a href="challenges_customer.php?type=individual"
           class="challenge-type-button <?= $challengeType === 'individual' ? 'active' : '' ?>">
            <strong>Individual Challenges</strong>
            <span>Complete challenges on your own and earn personal bonus points.</span>
        </a>

        <a href="challenges_customer.php?type=squad"
           class="challenge-type-button <?= $challengeType === 'squad' ? 'active' : '' ?>">
            <strong>Squad Challenges</strong>
            <span>Team up with friends and complete challenges together.</span>
        </a>
    </div>

    <?php if ($challengeType === 'squad'): ?>
        <div class="squad-info">
            <strong>Ready to take on a challenge with your friends?</strong>
            <p>Create a squad or join an existing squad using an invite code before participating.</p>
            <a href="squad.php">Create or Join a Squad</a>
        </div>
    <?php endif; ?>

    <!-- CHALLENGE LIST -->

    <div class="section-heading">

        <h2><?= $challengeType === 'squad' ? 'Available Squad Challenges' : 'Available Individual Challenges' ?></h2>

        <p>
            <?= $challengeType === 'squad'
                ? 'Work together with your squad to complete these challenges.'
                : 'Complete these challenges individually and earn bonus points.' ?>
        </p>

    </div>


    <?php if (!empty($challenges)): ?>

        <div class="challenge-grid">

            <?php foreach ($challenges as $challenge): ?>

                <?php

                $target = max(1, (int)$challenge['target_value']);
                $progress = (int)$challenge['current_progress'];
                $completed = (int)$challenge['completed'] === 1;
                $percentage = min(100, ($progress / $target) * 100);

                // IMAGE PATH
                $imagePath = trim($challenge['image'] ?? '');

                // Only use paths from the project's images folder
                $validImage = (
                    preg_match(
                        '/^images\/[a-zA-Z0-9_\-\.\/ ]+\.(jpg|jpeg|png|webp)$/i',
                        $imagePath
                    ) &&
                    strpos($imagePath, '..') === false
                );

                ?>

                <div class="challenge-card">

                    <!-- CHALLENGE IMAGE -->

                    <?php if ($validImage): ?>

                        <img
                            src="<?= e($imagePath) ?>"
                            alt="<?= e($challenge['challenge_name']) ?>"
                            class="challenge-image"
                            loading="lazy"
                        >

                    <?php else: ?>

                        <div class="no-image">
                            No Image Available
                        </div>

                    <?php endif; ?>


                    <!-- CHALLENGE CONTENT -->

                    <div class="challenge-content">

                        <h3>
                            <?= e($challenge['challenge_name']) ?>
                        </h3>

                        <p class="challenge-description">

                            <?= e(
                                $challenge['description'] ??
                                'Complete this challenge to earn bonus points!'
                            ) ?>

                        </p>


                        <!-- BONUS POINTS -->

                        <div class="bonus">

                            +<?= number_format((int)$challenge['bonus_points']) ?>

                            <small> BONUS POINTS</small>

                        </div>


                        <!-- PROGRESS -->

                        <div class="progress-info">
                            <span><?= $challengeType === 'squad' ? 'Squad Progress' : 'Your Progress' ?></span>
                            <span><?= $progress ?> / <?= $target ?></span>
                        </div>

                        <?php if ($challengeType === 'squad' && $squad_id === 0): ?>
                            <p class="challenge-date">Join a squad to start tracking progress.</p>
                        <?php else: ?>
                            <div class="progress-bar">
                                <div
                                    class="progress-fill <?= $completed ? 'completed-fill' : '' ?>"
                                    style="width: <?= $percentage ?>%;"
                                ></div>
                            </div>
                        <?php endif; ?>

                        <!-- STATUS -->
                        <?php if ($challengeType === 'squad' && $squad_id === 0): ?>
                            <span class="challenge-status status-active">Join a Squad</span>
                        <?php elseif ($completed): ?>
                            <span class="challenge-status status-completed">Completed</span>
                        <?php else: ?>
                            <span class="challenge-status status-active">In Progress</span>
                        <?php endif; ?>


                        <!-- END DATE -->

                        <?php if (!empty($challenge['end_date'])): ?>

                            <p class="challenge-date">

                                Ends:

                                <?= e(
                                    date(
                                        'd M Y',
                                        strtotime($challenge['end_date'])
                                    )
                                ) ?>

                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty">

            <h3>No Active Challenges Yet</h3>

            <p>
                There are currently no available challenges.
                Please check again later!
            </p>

        </div>

    <?php endif; ?>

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
