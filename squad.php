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




mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function query($conn, $sql, $types = '', ...$args) {
    $stmt = $conn->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$args);
    $stmt->execute();
    return $stmt;
}
function membership($conn, $uid) {
    return query($conn, 'SELECT s.* FROM squads s JOIN squad_members m ON s.squad_id=m.squad_id WHERE m.user_id=? LIMIT 1', 'i', $uid)->get_result()->fetch_assoc();
}
$_SESSION['squad_csrf'] = $_SESSION['squad_csrf'] ?? bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['squad_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $conn->begin_transaction();
        try {
            $user = query($conn, 'SELECT user_id FROM users WHERE user_id=? FOR UPDATE', 'i', $user_id)->get_result()->fetch_assoc();
            if (!$user) throw new DomainException('Account not found.');
            if (membership($conn, $user_id)) throw new DomainException('You already belong to a squad.');
            $action = $_POST['action'] ?? '';
            if ($action === 'create') {
                $name = trim((string)($_POST['squad_name'] ?? ''));
                if ($name === '' || strlen($name) > 100) throw new DomainException('Enter a squad name of up to 100 characters.');
                $code = strtoupper(bin2hex(random_bytes(6)));
                query($conn, 'INSERT INTO squads (squad_name, invite_code, created_by) VALUES (?, ?, ?)', 'ssi', $name, $code, $user_id);
                $sid = $conn->insert_id;
            } elseif ($action === 'join') {
                $code = strtoupper(trim((string)($_POST['invite_code'] ?? '')));
                $row = query($conn, 'SELECT squad_id FROM squads WHERE invite_code=? FOR UPDATE', 's', $code)->get_result()->fetch_assoc();
                if (!$row) throw new DomainException('Invite code not found.');
                $sid = (int)$row['squad_id'];
                $members = query($conn, 'SELECT squad_member_id FROM squad_members WHERE squad_id=? FOR UPDATE', 'i', $sid)->get_result();
                if ($members->num_rows >= 4) throw new DomainException('This squad is full.');
            } else { throw new DomainException('Invalid action.'); }
            query($conn, 'INSERT INTO squad_members (squad_id,user_id) VALUES (?,?)', 'ii', $sid, $user_id);
            $conn->commit();
            header('Location: squad.php'); exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $error = $ex instanceof DomainException ? $ex->getMessage() : 'Unable to save squad. Please try again.';
            if (!($ex instanceof DomainException)) error_log($ex->getMessage());
        }
    }
}
$squad = membership($conn, $user_id);
$members = [];
if ($squad) {
    $members = query($conn, 'SELECT u.user_id,u.full_name FROM squad_members m JOIN users u ON u.user_id=m.user_id WHERE m.squad_id=? ORDER BY m.squad_member_id', 'i', (int)$squad['squad_id'])->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Squad | Paris Baguette</title>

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


.squad-panel {background:white;padding:25px;border-radius:14px;box-shadow:0 5px 20px rgba(0,0,0,.04);margin-bottom:24px;}
.squad-panel label {font-weight:500;margin-bottom:8px;}
.squad-panel .btn-primary {background:#203963;border-color:#203963;}
.invite {overflow-wrap:anywhere;letter-spacing:1px;font-weight:600;}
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
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </li>

            </ul>
        </div>
    </div>
</nav>


<main class="container">
<div class="heading"><h1>SweetQuest Squads</h1><p>Team up with friends and earn rewards together.</p><a href="challenges_customer.php">Back to Challenges</a></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if (!$squad): ?>
<div class="welcome-banner"><h2>Better Together!</h2><p>Create your own squad or join your friends using an invite code.</p></div>
<div class="summary">
<form class="squad-panel" method="post"><h3>Create Squad</h3><p>Start a team of up to four members.</p><input type="hidden" name="csrf" value="<?= e($_SESSION['squad_csrf']) ?>"><input type="hidden" name="action" value="create"><label for="squad_name">Squad Name</label><input class="form-control mb-3" id="squad_name" name="squad_name" maxlength="100" required><button class="btn btn-primary" type="submit">Create Squad</button></form>
<form class="squad-panel" method="post"><h3>Join Squad</h3><p>Enter the invite code shared by your friend.</p><input type="hidden" name="csrf" value="<?= e($_SESSION['squad_csrf']) ?>"><input type="hidden" name="action" value="join"><label for="invite_code">Invite Code</label><input class="form-control mb-3" id="invite_code" name="invite_code" maxlength="20" required><button class="btn btn-primary" type="submit">Join Squad</button></form>
</div>
<?php else: ?>
<div class="welcome-banner"><p>MY SQUAD</p><h2><?= e($squad['squad_name']) ?></h2><p><?= count($members) ?> / 4 members</p></div>
<div class="squad-panel"><h3>Invite Friends</h3><p>Share this code with your friends.</p><div class="invite mb-3" id="code"><?= e($squad['invite_code']) ?></div><button type="button" class="btn btn-primary" id="copy">Copy Invite Code</button><span id="copyStatus" role="status" class="ms-2"></span></div>
<div class="squad-panel"><h3>Squad Members</h3><ul class="list-group list-group-flush"><?php foreach ($members as $member): ?><li class="list-group-item"><?= e($member['full_name']) ?><?= (int)$member['user_id'] === (int)$squad['created_by'] ? ' (Leader)' : '' ?><?= (int)$member['user_id'] === $user_id ? ' (You)' : '' ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
</main>
<script>document.getElementById('copy')?.addEventListener('click', async function(){try{await navigator.clipboard.writeText(document.getElementById('code').textContent.trim());document.getElementById('copyStatus').textContent='Copied!';}catch(e){document.getElementById('copyStatus').textContent='Please select and copy the code manually.';}});</script>
<!-- FOOTER -->

<footer>

    <h3>PARIS BAGUETTE</h3>

    <p>A Little Taste of Happiness.</p>

    <p>© 2026 Paris Baguette Malaysia. All Rights Reserved.</p>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
