
<?php
session_start();
require_once __DIR__ . '/../db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check admin role
if (($_SESSION['role'] ?? '') !== 'admin') {
    die("Access denied. Admin account required.");
}

// Dashboard statistics
function getCount($conn, $table) {
    $allowed = [
        'users', 'products', 'transactions'
    ];

    if (!in_array($table, $allowed, true)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    return $result ? (int)$result->fetch_assoc()['total'] : 0;
}

$totalCustomers = getCount($conn, 'users');
$totalProducts = getCount($conn, 'products');
$totalOrders = getCount($conn, 'transactions');

$customerResult = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'customer'"
);
$totalCustomers = (int)$customerResult->fetch_assoc()['total'];

// Total sales from completed orders
$salesResult = $conn->query(
    "SELECT COALESCE(SUM(total_amount), 0) AS sales
     FROM transactions
     WHERE status = 'completed'"
);

$totalSales = (float)$salesResult->fetch_assoc()['sales'];

// Recent orders
$recentOrders = $conn->query(
    "SELECT t.transaction_number,
            t.transaction_date,
            t.total_amount,
            t.status,
            u.full_name
     FROM transactions t
     LEFT JOIN users u ON t.customer_id = u.user_id
     ORDER BY t.transaction_date DESC
     LIMIT 5"
);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | Paris Baguette</title>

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

/* NAVBAR */

.navbar {
    background: #203963;
    height: 112px;
    padding: 0 8%;
}

.navbar-brand {
    color: white !important;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.nav-link {
    color: white !important;
    font-size: 14px;
}

/* DASHBOARD */

.dashboard {
    padding: 55px 8%;
    min-height: 650px;
}

.welcome h1 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 10px;
}

.welcome p {
    color: #777;
    font-size: 14px;
    margin-bottom: 35px;
}

/* STATISTICS */

.stat-card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    height: 100%;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.stat-card p {
    color: #777;
    font-size: 13px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 28px;
    font-weight: 700;
    color: #203963;
}

.stat-icon {
    font-size: 25px;
    margin-bottom: 15px;
}

/* SECTION */

.section-card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    margin-top: 35px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.section-card h3 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 25px;
}

/* TABLE */

.table th {
    background: #F8F6F1;
    color: #203963;
    font-size: 13px;
    padding: 15px;
}

.table td {
    font-size: 13px;
    padding: 15px;
    vertical-align: middle;
}

/* STATUS */

.status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: capitalize;
}

.completed {
    background: #E4F4E7;
    color: #287443;
}

.cancelled {
    background: #FCE8E8;
    color: #B52B2B;
}

/* QUICK LINKS */

.quick-link {
    display: block;
    background: #F8F6F1;
    padding: 20px;
    border-radius: 10px;
    color: #203963;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: 0.3s;
}

.quick-link:hover {
    background: #203963;
    color: white;
}

/* FOOTER */

footer {
    background: #203963;
    color: white;
    text-align: center;
    padding: 30px;
}

footer p {
    font-size: 12px;
    color: #D5DCE7;
    margin: 5px;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .navbar {
        height: auto;
        padding: 20px 5%;
    }

    .dashboard {
        padding: 35px 5%;
    }

    .welcome h1 {
        font-size: 25px;
    }

}

</style>

</head>

<body>

<!-- NAVIGATION -->

<nav class="navbar navbar-expand-lg">

    <div class="container-fluid">

        <a class="navbar-brand" href="../index.php">
            PARIS BAGUETTE
        </a>

        <div class="ms-auto d-flex align-items-center gap-3">

            <span class="text-white small">
                Admin: <?= e($_SESSION['full_name']) ?>
            </span>

            <a href="../logout.php"
               class="btn btn-sm"
               style="background:#C7A56A;color:white;">
                Logout
            </a>

        </div>

    </div>

</nav>


<!-- DASHBOARD -->

<section class="dashboard">

    <div class="welcome">

        <h1>Admin Dashboard</h1>

        <p>
            Welcome back! Here's an overview of your Paris Baguette website.
        </p>

    </div>


    <!-- STATISTICS -->

    <div class="row g-4">

        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <div class="stat-icon">👥</div>

                <p>Total Customers</p>

                <h2><?= number_format($totalCustomers) ?></h2>

            </div>

        </div>


        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <div class="stat-icon">🥐</div>

                <p>Total Products</p>

                <h2><?= number_format($totalProducts) ?></h2>

            </div>

        </div>


        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <div class="stat-icon">🛒</div>

                <p>Total Orders</p>

                <h2><?= number_format($totalOrders) ?></h2>

            </div>

        </div>


        <div class="col-md-6 col-lg-3">

            <div class="stat-card">

                <div class="stat-icon">💰</div>

                <p>Total Sales</p>

                <h2 style="font-size:23px;">
                    RM <?= number_format($totalSales, 2) ?>
                </h2>

            </div>

        </div>

    </div>


    <!-- QUICK MANAGEMENT -->

    <div class="section-card">

        <h3>Management</h3>

        <div class="row g-3">

            <div class="col-md-4">
                <a href="products.php" class="quick-link">
                    Manage Products →
                </a>
            </div>

            <div class="col-md-4">
                <a href="customers.php" class="quick-link">
                    Manage Customers →
                </a>
            </div>

            <div class="col-md-4">
                <a href="orders.php" class="quick-link">
                    Manage Orders →
                </a>
            </div>

            <div class="col-md-4">
                <a href="rewards.php" class="quick-link">
                    Manage Rewards →
                </a>
            </div>
                        <div class="col-md-4">
                <a href="redemptions.php" class="quick-link">
                    Redemptions →
                </a>
            </div>

            <div class="col-md-4">
                <a href="challenges.php" class="quick-link">
                    Manage Challenges →
                </a>
            </div>

            <div class="col-md-4">
                <a href="reports.php" class="quick-link">
                    View Sales Reports →
                </a>
            </div>

        </div>

    </div>


    <!-- RECENT ORDERS -->

    <div class="section-card">

        <h3>Recent Orders</h3>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>

                    <tr>
                        <th>Order Number</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($recentOrders && $recentOrders->num_rows > 0): ?>

                        <?php while ($order = $recentOrders->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= e($order['transaction_number']) ?>
                                </td>

                                <td>
                                    <?= e($order['full_name'] ?? 'Unknown') ?>
                                </td>

                                <td>
                                    <?= e($order['transaction_date']) ?>
                                </td>

                                <td>
                                    RM <?= number_format((float)$order['total_amount'], 2) ?>
                                </td>

                                <td>

                                    <span class="status <?= strtolower($order['status']) === 'completed' ? 'completed' : (strtolower($order['status']) === 'cancelled' ? 'cancelled' : '') ?>">
                                        <?= e($order['status']) ?>
                                    </span>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="text-center">
                                No orders available.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</section>


<!-- FOOTER -->

<footer>

    <h5>PARIS BAGUETTE</h5>

    <p>PB SweetQuest | Admin Management System</p>

    <p>© 2026 Paris Baguette Malaysia. All Rights Reserved.</p>

</footer>

</body>
</html>
