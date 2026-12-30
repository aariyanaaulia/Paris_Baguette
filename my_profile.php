<?php
session_start();
require_once 'db.php';

// Check customer login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];

$currentPage = basename($_SERVER['PHP_SELF']);
$accountLabel = 'My Account';


// Cart quantity for the navigation badge
$cartCount = isset($_SESSION['cart']) && is_array($_SESSION['cart'])
    ? array_sum($_SESSION['cart'])
    : 0;

// Helper function
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// ==========================================
// AVATAR SELECTION
// ==========================================

// These filenames must match the images inside your existing images folder.
$avatarOptions = [
    'avatar1.jpg' => 'Croissant',
    'avatar2.jpg' => 'Cupcake',
    'avatar3.jpg' => 'Cake'
];

$avatarMessage = '';
$avatarMessageType = '';

// Save the selected avatar.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_avatar'])) {
    $selectedAvatar = $_POST['avatar'] ?? '';

    // Only allow the three approved avatar filenames.
    if (array_key_exists($selectedAvatar, $avatarOptions)) {
        $updateAvatar = $conn->prepare("
            UPDATE users
            SET avatar = ?
            WHERE user_id = ? AND role = 'customer'
        ");

        $updateAvatar->bind_param("si", $selectedAvatar, $userId);

        if ($updateAvatar->execute()) {
            $avatarMessage = 'Your avatar has been saved successfully.';
            $avatarMessageType = 'success';
        } else {
            $avatarMessage = 'Unable to save your avatar. Please try again.';
            $avatarMessageType = 'danger';
        }

        $updateAvatar->close();
    } else {
        $avatarMessage = 'Please select a valid avatar.';
        $avatarMessageType = 'danger';
    }
}

// ==========================================
// 1. AUTOMATICALLY CREATE / UPDATE BADGES
// ==========================================

// Rename the old Seasonal Explorer badge if it still exists.
// This keeps its existing badge_id and any existing customer_badges records.
$renameBadge = $conn->prepare("
    UPDATE badges
    SET badge_name = 'Loyal Customer',
        description = 'Complete 5 purchases to earn this badge.',
        image = 'images/loyalcustomer.png'
    WHERE badge_name = 'Seasonal Explorer'
");
$renameBadge->execute();
$renameBadge->close();

$badgeDefinitions = [
    [
        'name' => 'First Bite',
        'description' => 'Complete your first purchase.',
        'image' => 'images/firstbite.png'
    ],
    [
        'name' => 'Pastry Explorer',
        'description' => 'Purchase products from 3 different categories.',
        'image' => 'images/pastryexplorer.png'
    ],
    [
        'name' => 'Cake Lover',
        'description' => 'Purchase at least 3 cakes.',
        'image' => 'images/cakelover.png'
    ],
    [
        'name' => 'Loyal Customer',
        'description' => 'Complete 5 purchases to earn this badge.',
        'image' => 'images/loyalcustomer.png'
    ]
];

foreach ($badgeDefinitions as $badge) {

    $check = $conn->prepare("
        SELECT badge_id
        FROM badges
        WHERE badge_name = ?
        LIMIT 1
    ");

    $check->bind_param("s", $badge['name']);
    $check->execute();

    $existing = $check->get_result()->fetch_assoc();
    $check->close();

    if ($existing) {

        $update = $conn->prepare("
            UPDATE badges
            SET description = ?, image = ?
            WHERE badge_id = ?
        ");

        $update->bind_param(
            "ssi",
            $badge['description'],
            $badge['image'],
            $existing['badge_id']
        );

        $update->execute();
        $update->close();

    } else {

        $insert = $conn->prepare("
            INSERT INTO badges (badge_name, description, image)
            VALUES (?, ?, ?)
        ");

        $insert->bind_param(
            "sss",
            $badge['name'],
            $badge['description'],
            $badge['image']
        );

        $insert->execute();
        $insert->close();
    }
}

// ==========================================
// 1A. AUTOMATICALLY AWARD LOYAL CUSTOMER
// ==========================================

// Count this customer's completed purchases.
$orderCountStmt = $conn->prepare("
    SELECT COUNT(*) AS total_orders
    FROM transactions
    WHERE customer_id = ?
      AND status = 'completed'
");
$orderCountStmt->bind_param("i", $userId);
$orderCountStmt->execute();
$orderCount = (int)$orderCountStmt->get_result()->fetch_assoc()['total_orders'];
$orderCountStmt->close();

// Award the badge once the customer has completed 5 purchases.
// NOT EXISTS prevents duplicate customer_badges records.
if ($orderCount >= 5) {

    $loyalBadgeName = 'Loyal Customer';

    $badgeIdStmt = $conn->prepare("
        SELECT badge_id
        FROM badges
        WHERE badge_name = ?
        LIMIT 1
    ");
    $badgeIdStmt->bind_param("s", $loyalBadgeName);
    $badgeIdStmt->execute();
    $loyalBadge = $badgeIdStmt->get_result()->fetch_assoc();
    $badgeIdStmt->close();

    if ($loyalBadge) {
        $loyalBadgeId = (int)$loyalBadge['badge_id'];

        $awardStmt = $conn->prepare("
            INSERT INTO customer_badges (user_id, badge_id)
            SELECT ?, ?
            WHERE NOT EXISTS (
                SELECT 1
                FROM customer_badges
                WHERE user_id = ?
                  AND badge_id = ?
            )
        ");
        $awardStmt->bind_param(
            "iiii",
            $userId,
            $loyalBadgeId,
            $userId,
            $loyalBadgeId
        );
        $awardStmt->execute();
        $awardStmt->close();
    }
}

// ==========================================
// 2. GET CUSTOMER INFORMATION
// ==========================================

$stmt = $conn->prepare("
    SELECT user_id, full_name, email, phone, created_at, avatar
    FROM users
    WHERE user_id = ? AND role = 'customer'
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Customer account not found.");
}

// Use the default avatar if the customer has not selected one yet.
$currentAvatar = $user['avatar'] ?? 'avatar1.jpg';
if (!array_key_exists($currentAvatar, $avatarOptions)) {
    $currentAvatar = 'avatar1.jpg';
}

// ==========================================
// 3. GET TOTAL SWEET POINTS
// ==========================================

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(points), 0) AS total_points
    FROM points_history
    WHERE user_id = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$pointsData = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totalPoints = (int)$pointsData['total_points'];

// ==========================================
// 4. GET EARNED BADGES COUNT
// ==========================================

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total_badges
    FROM customer_badges
    WHERE user_id = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$badgeData = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totalBadges = (int)$badgeData['total_badges'];

// ==========================================
// 5. GET ALL BADGES
// ==========================================

$stmt = $conn->prepare("
    SELECT
        b.badge_id,
        b.badge_name,
        b.description,
        b.image,
        cb.earned_at
    FROM badges b
    LEFT JOIN customer_badges cb
        ON b.badge_id = cb.badge_id
        AND cb.user_id = ?
    ORDER BY b.badge_id ASC
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$allBadges = $stmt->get_result();
$stmt->close();

// ==========================================
// 6. GET CHALLENGE PROGRESS
// ==========================================

$stmt = $conn->prepare("
    SELECT
        c.challenge_id,
        c.challenge_name,
        c.target_value,
        c.bonus_points,
        c.end_date,
        c.status,
        COALESCE(cp.current_progress, 0) AS current_progress,
        COALESCE(cp.completed, 0) AS completed

    FROM challenges c

    LEFT JOIN challenge_progress cp
        ON c.challenge_id = cp.challenge_id
        AND cp.user_id = ?

    WHERE c.status = 'active'

    ORDER BY c.challenge_id DESC
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$challengeResult = $stmt->get_result();

$challenges = [];
$completedCount = 0;

while ($challenge = $challengeResult->fetch_assoc()) {

    $challenges[] = $challenge;

    if ((int)$challenge['completed'] === 1) {
        $completedCount++;
    }
}

$stmt->close();

// ==========================================
// 7. GET RECENT POINTS ACTIVITY
// ==========================================

$stmt = $conn->prepare("
    SELECT
        points,
        activity_type,
        description,
        created_at

    FROM points_history

    WHERE user_id = ?

    ORDER BY created_at DESC

    LIMIT 5
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$historyResult = $stmt->get_result();

$history = [];

while ($item = $historyResult->fetch_assoc()) {
    $history[] = $item;
}

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Profile | Paris Baguette</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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

/* NAVIGATION BAR - matching the other customer pages */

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
    width: 90%;
    max-width: 1250px;
    margin: 45px auto;
}

.page-heading {
    margin-bottom: 30px;
}

.page-heading h1 {
    font-size: 34px;
    margin-bottom: 8px;
}

.page-heading p {
    color: #888;
}

/* PROFILE CARD */

.profile-card {
    background: white;
    border-radius: 18px;
    padding: 35px;
    display: flex;
    align-items: center;
    gap: 25px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.profile-avatar {
    width: 120px;
    height: 120px;
    background: #F8F6F1;
    border: 3px solid #D6B77B;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.avatar-section {
    background: #FFFFFF;
    padding: 30px;
    border-radius: 17px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.avatar-section .section-title {
    margin-bottom: 8px;
}

.avatar-description {
    color: #888;
    font-size: 13px;
    margin-bottom: 22px;
}

.avatar-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.avatar-option {
    display: block;
    border: 2px solid #EAE7E0;
    border-radius: 14px;
    padding: 16px;
    text-align: center;
    cursor: pointer;
    transition: 0.2s ease;
    background: #FFFFFF;
}

.avatar-option:hover {
    border-color: #C7A56A;
    transform: translateY(-3px);
}

.avatar-option.selected {
    border-color: #B18A51;
    background: #FFFCF6;
    box-shadow: 0 0 0 2px rgba(177,138,81,0.12);
}

.avatar-option input {
    accent-color: #203963;
    margin-right: 6px;
}

.avatar-option img {
    display: block;
    width: 130px;
    height: 130px;
    max-width: 100%;
    object-fit: contain;
    margin: 8px auto 12px;
}

.avatar-option strong {
    display: block;
    color: #203963;
    font-size: 14px;
}

.avatar-save-button {
    display: inline-block;
    border: 0;
    background: #203963;
    color: #FFFFFF;
    padding: 12px 24px;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    margin-top: 20px;
    cursor: pointer;
    transition: 0.2s ease;
}

.avatar-save-button:hover {
    background: #B18A51;
}

.avatar-alert {
    padding: 12px 15px;
    border-radius: 8px;
    margin: 16px 0;
    font-size: 13px;
}

.avatar-alert.success {
    color: #24613D;
    background: #EAF6EE;
    border: 1px solid #B9E1C5;
}

.avatar-alert.danger {
    color: #842029;
    background: #F8D7DA;
    border: 1px solid #F1AEB5;
}

.profile-info h2 {
    font-size: 25px;
    margin-bottom: 7px;
}

.profile-info p {
    color: #888;
    font-size: 14px;
    margin: 4px 0;
}

.member-since {
    color: #B18A51 !important;
    font-weight: 600;
}

/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    border-radius: 15px;
    padding: 28px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.stat-card p {
    color: #888;
    font-size: 14px;
    margin-bottom: 10px;
}

.stat-card h2 {
    font-size: 32px;
    color: #203963;
}

/* SECTIONS */

.section-card {
    background: white;
    padding: 30px;
    border-radius: 17px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.section-title {
    font-size: 22px;
    margin-bottom: 23px;
}

/* BADGES */

.badge-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.badge-item {
    border: 1px solid #eee;
    border-radius: 15px;
    padding: 25px 18px;
    text-align: center;
    background: white;
    transition: 0.3s;
}

.badge-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 18px rgba(0,0,0,0.06);
}

.badge-item img {
    width: 140px;
    height: 140px;
    object-fit: contain;
    display: block;
    margin: 0 auto 15px;
}

.badge-item h3 {
    font-size: 16px;
    margin-bottom: 8px;
    color: #203963;
}

.badge-item p {
    color: #888;
    font-size: 12px;
    line-height: 1.7;
}

.badge-item.locked {
    opacity: 0.55;
    background: #fafafa;
}

.badge-item.earned {
    border: 1px solid #B18A51;
    background: #fffdf9;
}

.badge-status {
    display: inline-block;
    margin-top: 14px;
    font-size: 12px;
    font-weight: 600;
}

.badge-item.earned .badge-status {
    color: #43865E;
}

.badge-item.locked .badge-status {
    color: #999;
}

/* CHALLENGES */

.challenge-item {
    border: 1px solid #eee;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 15px;
}

.challenge-item:last-child {
    margin-bottom: 0;
}

.challenge-top {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
}

.challenge-top h3 {
    font-size: 16px;
}

.challenge-top span {
    font-size: 13px;
    font-weight: 600;
}

.progress-bg {
    width: 100%;
    height: 9px;
    background: #E8E6E0;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #B99A5B;
    border-radius: 20px;
}

.challenge-status {
    margin-top: 12px;
    color: #888;
    font-size: 12px;
}

/* HISTORY */

.history-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 17px 0;
    border-bottom: 1px solid #eee;
    gap: 15px;
}

.history-row:last-child {
    border-bottom: none;
}

.history-row p {
    color: #888;
    font-size: 12px;
    margin-top: 5px;
}

.history-points {
    font-weight: 700;
    color: #43865E;
    white-space: nowrap;
}

.empty-message {
    color: #888;
    font-size: 14px;
    padding: 15px 0;
}

/* BUTTON */

.back-button {
    display: inline-block;
    background: #203963;
    color: white;
    text-decoration: none;
    padding: 13px 25px;
    border-radius: 8px;
    font-size: 13px;
    margin-top: 10px;
    transition: 0.3s;
}

.back-button:hover {
    background: #B18A51;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .badge-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .profile-card {
        flex-direction: column;
        text-align: center;
    }

    .avatar-grid {
        grid-template-columns: 1fr;
    }

    .page-heading h1 {
        font-size: 27px;
    }
}

@media(max-width: 480px) {

    .badge-grid {
        grid-template-columns: 1fr;
    }

    .container {
        width: 92%;
    }

    .section-card {
        padding: 20px;
    }

    .badge-item img {
        width: 120px;
        height: 120px;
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
                        <li><a class="dropdown-item <?= $currentPage === 'my_profile.php' ? 'active-account-item' : '' ?>" href="my_profile.php">My Profile</a></li>
                        <li><a class="dropdown-item <?= $currentPage === 'order_history.php' ? 'active-account-item' : '' ?>" href="order_history.php">Order History</a></li>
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


<div class="container">

    <!-- PAGE HEADING -->

    <div class="page-heading">

        <h1>My Profile</h1>

        <p>
            Welcome to your personal PB SweetQuest dashboard.
        </p>

    </div>


    <!-- CUSTOMER INFORMATION -->

    <div class="profile-card">

        <div class="profile-avatar">
            <img
                src="<?= e('images/' . $currentAvatar) ?>"
                alt="<?= e($avatarOptions[$currentAvatar]) ?> avatar"
                onerror="this.style.display='none';"
            >
        </div>

        <div class="profile-info">

            <h2><?= e($user['full_name']) ?></h2>

            <p><?= e($user['email']) ?></p>

            <p>
                Phone:
                <?= !empty($user['phone'])
                    ? e($user['phone'])
                    : 'Not provided' ?>
            </p>

            <p class="member-since">

                Member since:
                <?= date('d M Y', strtotime($user['created_at'])) ?>

            </p>

        </div>

    </div>


    <!-- CHOOSE YOUR SWEETQUEST AVATAR -->

    <div class="avatar-section">
        <h2 class="section-title">Choose Your Avatar</h2>
        <p class="avatar-description">
            Personalize your profile by choosing your favourite Paris Baguette character.
        </p>

        <?php if ($avatarMessage !== ''): ?>
            <div class="avatar-alert <?= e($avatarMessageType) ?>">
                <?= e($avatarMessage) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="my_profile.php">
            <div class="avatar-grid">
                <?php foreach ($avatarOptions as $filename => $avatarName): ?>
                    <label class="avatar-option <?= $currentAvatar === $filename ? 'selected' : '' ?>">
                        <input
                            type="radio"
                            name="avatar"
                            value="<?= e($filename) ?>"
                            <?= $currentAvatar === $filename ? 'checked' : '' ?>
                            required
                        >
                        <img
                            src="<?= e('images/' . $filename) ?>"
                            alt="<?= e($avatarName) ?> avatar"
                            onerror="this.alt='Avatar image not found';"
                        >
                        <strong><?= e($avatarName) ?></strong>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" name="save_avatar" value="1" class="avatar-save-button">
                Save Avatar
            </button>
        </form>
    </div>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">

            <p>Total Sweet Points</p>

            <h2>
                <?= number_format($totalPoints) ?>
            </h2>

        </div>


        <div class="stat-card">

            <p>Badges Earned</p>

            <h2>
                <?= $totalBadges ?>
            </h2>

        </div>


        <div class="stat-card">

            <p>Challenges Completed</p>

            <h2>
                <?= $completedCount ?>
            </h2>

        </div>

    </div>


    <!-- MY BADGES -->

    <div class="section-card">

        <h2 class="section-title">My Badges</h2>

        <div class="badge-grid">

            <?php if ($allBadges->num_rows > 0): ?>

                <?php while ($badge = $allBadges->fetch_assoc()): ?>

                    <?php

                    $isEarned = !empty($badge['earned_at']);

                    ?>

                    <div class="badge-item <?= $isEarned ? 'earned' : 'locked' ?>">

                        <img
                            src="<?= e($badge['image']) ?>"
                            alt="<?= e($badge['badge_name']) ?>"
                            onerror="this.style.display='none';"
                        >

                        <h3>
                            <?= e($badge['badge_name']) ?>
                        </h3>

                        <p>
                            <?= e($badge['description']) ?>
                        </p>

                        <span class="badge-status">

                            <?= $isEarned ? 'Earned' : 'Not Yet Earned' ?>

                        </span>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="empty-message">
                    No badges available yet.
                </p>

            <?php endif; ?>

        </div>

    </div>


    <!-- MY CHALLENGE PROGRESS -->

    <div class="section-card">

        <h2 class="section-title">
            My Challenge Progress
        </h2>

        <?php if (count($challenges) > 0): ?>

            <?php foreach ($challenges as $challenge): ?>

                <?php

                $target = max(1, (int)$challenge['target_value']);

                $current = (int)$challenge['current_progress'];

                $percentage = min(
                    100,
                    ($current / $target) * 100
                );

                ?>

                <div class="challenge-item">

                    <div class="challenge-top">

                        <h3>
                            <?= e($challenge['challenge_name']) ?>
                        </h3>

                        <span>
                            <?= $current ?> / <?= $target ?>
                        </span>

                    </div>


                    <div class="progress-bg">

                        <div
                            class="progress-fill"
                            style="width:<?= $percentage ?>%;">
                        </div>

                    </div>


                    <div class="challenge-status">

                        <?php if ((int)$challenge['completed'] === 1): ?>

                            Completed!

                        <?php else: ?>

                            In Progress

                        <?php endif; ?>

                        | Bonus:
                        <?= (int)$challenge['bonus_points'] ?>
                        Points

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-message">

                No active challenges available at the moment.

            </p>

        <?php endif; ?>

    </div>


    <!-- RECENT POINTS ACTIVITY -->

    <div class="section-card">

        <h2 class="section-title">
            Recent Points Activity
        </h2>

        <?php if (count($history) > 0): ?>

            <?php foreach ($history as $item): ?>

                <div class="history-row">

                    <div>

                        <strong>
                            <?= e($item['activity_type']) ?>
                        </strong>

                        <p>
                            <?= e($item['description']) ?>
                        </p>

                        <p>

                            <?= date(
                                'd M Y, h:i A',
                                strtotime($item['created_at'])
                            ) ?>

                        </p>

                    </div>


                    <div class="history-points">

                        <?= (int)$item['points'] > 0 ? '+' : '' ?>

                        <?= number_format((int)$item['points']) ?> pts

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-message">

                No points activity yet.
                Start shopping to earn Sweet Points!

            </p>

        <?php endif; ?>

    </div>


    <!-- BACK TO HOME -->

    <a href="index.php" class="back-button">

        Back to Home

    </a>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>