
<?php
session_start();
require_once __DIR__ . '/../db.php';

// ==========================================
// ADMIN ACCESS PROTECTION
// ==========================================

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    die("Access denied. Admin account required.");
}

// ==========================================
// HELPER FUNCTION
// ==========================================

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// DATE FILTER
// ==========================================

$today = date('Y-m-d');

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? $today;

function validDate($date) {
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

if (!validDate($startDate) || !validDate($endDate) || $startDate > $endDate) {
    $startDate = date('Y-m-01');
    $endDate = $today;
}

$startDateTime = $startDate . ' 00:00:00';
$endDateTime = $endDate . ' 23:59:59';

// ==========================================
// SUMMARY STATISTICS
// ==========================================

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales,
        COALESCE(AVG(total_amount), 0) AS average_order
    FROM transactions
    WHERE status = 'completed'
    AND transaction_date BETWEEN ? AND ?
");

$stmt->bind_param("ss", $startDateTime, $endDateTime);
$stmt->execute();

$summary = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totalOrders = (int)$summary['total_orders'];
$totalSales = (float)$summary['total_sales'];
$averageOrder = (float)$summary['average_order'];

// ==========================================
// DAILY SALES REPORT
// ==========================================

$stmt = $conn->prepare("
    SELECT
        DATE(transaction_date) AS sales_date,
        COUNT(*) AS total_orders,
        SUM(total_amount) AS daily_sales
    FROM transactions
    WHERE status = 'completed'
    AND transaction_date BETWEEN ? AND ?
    GROUP BY DATE(transaction_date)
    ORDER BY sales_date DESC
");

$stmt->bind_param("ss", $startDateTime, $endDateTime);
$stmt->execute();

$dailyResult = $stmt->get_result();

$dailySales = [];

while ($row = $dailyResult->fetch_assoc()) {
    $dailySales[] = $row;
}

$stmt->close();

// ==========================================
// BEST SELLING PRODUCTS
// ==========================================

$stmt = $conn->prepare("
    SELECT
        p.product_name,
        SUM(ti.quantity) AS total_quantity,
        SUM(ti.subtotal) AS total_revenue
    FROM transaction_items ti
    INNER JOIN transactions t
        ON ti.transaction_id = t.transaction_id
    LEFT JOIN products p
        ON ti.product_id = p.product_id
    WHERE t.status = 'completed'
    AND t.transaction_date BETWEEN ? AND ?
    GROUP BY ti.product_id, p.product_name
    ORDER BY total_quantity DESC
    LIMIT 10
");

$stmt->bind_param("ss", $startDateTime, $endDateTime);
$stmt->execute();

$productResult = $stmt->get_result();

$bestProducts = [];

while ($row = $productResult->fetch_assoc()) {
    $bestProducts[] = $row;
}

$stmt->close();

// ==========================================
// ORDER DETAILS
// ==========================================

$stmt = $conn->prepare("
    SELECT
        t.transaction_number,
        t.transaction_date,
        t.total_amount,
        t.payment_method,
        u.full_name
    FROM transactions t
    LEFT JOIN users u
        ON t.customer_id = u.user_id
    WHERE t.status = 'completed'
    AND t.transaction_date BETWEEN ? AND ?
    ORDER BY t.transaction_date DESC
");

$stmt->bind_param("ss", $startDateTime, $endDateTime);
$stmt->execute();

$orderResult = $stmt->get_result();

$orders = [];

while ($row = $orderResult->fetch_assoc()) {
    $orders[] = $row;
}

$stmt->close();

// ==========================================
// EXPORT CSV
// ==========================================

if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    $filename = 'paris_baguette_sales_' .
        $startDate . '_to_' . $endDate . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // UTF-8 BOM for Excel
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, ['PARIS BAGUETTE - SALES REPORT']);
    fputcsv($output, ['Report Period', $startDate . ' to ' . $endDate]);
    fputcsv($output, []);

    fputcsv($output, ['Total Orders', $totalOrders]);
    fputcsv($output, ['Total Sales (RM)', number_format($totalSales, 2, '.', '')]);
    fputcsv($output, ['Average Order (RM)', number_format($averageOrder, 2, '.', '')]);

    fputcsv($output, []);

    fputcsv($output, [
        'Order Number',
        'Customer',
        'Date',
        'Payment Method',
        'Total (RM)'
    ]);

    foreach ($orders as $order) {

        fputcsv($output, [
            $order['transaction_number'],
            $order['full_name'] ?? 'Unknown',
            $order['transaction_date'],
            $order['payment_method'],
            number_format((float)$order['total_amount'], 2, '.', '')
        ]);
    }

    fclose($output);
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sales Reports | Paris Baguette Admin</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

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

/* NAVBAR */

.navbar {
    background: #203963;
    height: 112px;
    padding: 0 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar h2 {
    color: white;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.navbar a {
    background: #C7A56A;
    color: white;
    text-decoration: none;
    padding: 12px 22px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
}

.navbar a:hover {
    background: #B18A51;
}

/* MAIN */

.container {
    max-width: 1450px;
    margin: 50px auto;
    padding: 0 8%;
}

.page-heading {
    margin-bottom: 30px;
}

.page-heading h1 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 8px;
}

.page-heading p {
    color: #777;
    font-size: 14px;
}

/* FILTER */

.filter-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.filter-box h3 {
    font-size: 18px;
    margin-bottom: 20px;
}

.filter-form {
    display: flex;
    align-items: end;
    gap: 18px;
    flex-wrap: wrap;
}

.filter-group {
    flex: 1;
    min-width: 180px;
}

.filter-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

.filter-group input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-family: inherit;
}

.filter-btn,
.export-btn {
    border: none;
    padding: 13px 22px;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.filter-btn {
    background: #203963;
    color: white;
}

.filter-btn:hover {
    background: #C7A56A;
}

.export-btn {
    background: #C7A56A;
    color: white;
}

.export-btn:hover {
    background: #B18A51;
}

/* SUMMARY CARDS */

.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    padding: 28px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.summary-card p {
    color: #777;
    font-size: 13px;
    margin-bottom: 12px;
}

.summary-card h2 {
    font-size: 28px;
    font-weight: 700;
}

/* SECTION */

.section {
    background: white;
    padding: 28px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.section h2 {
    font-size: 20px;
    margin-bottom: 22px;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

thead {
    background: #203963;
    color: white;
}

th {
    padding: 15px;
    text-align: left;
    font-size: 12px;
}

td {
    padding: 15px;
    border-bottom: 1px solid #eee;
    font-size: 12px;
}

tbody tr:hover {
    background: #FAF8F3;
}

.amount {
    font-weight: 600;
    color: #203963;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #777;
}

/* REPORT INFO */

.report-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.report-info p {
    color: #777;
    font-size: 12px;
}

/* FOOTER */

footer {
    background: #203963;
    color: white;
    text-align: center;
    padding: 30px;
}

footer h3 {
    font-size: 20px;
    margin-bottom: 8px;
}

footer p {
    color: #D5DCE7;
    font-size: 12px;
    margin-top: 5px;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .navbar {
        height: auto;
        padding: 25px 5%;
        flex-direction: column;
        gap: 20px;
    }

    .navbar h2 {
        font-size: 22px;
    }

    .container {
        padding: 0 5%;
        margin: 30px auto;
    }

    .page-heading h1 {
        font-size: 26px;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .section {
        padding: 20px;
    }

    .filter-form {
        flex-direction: column;
        align-items: stretch;
    }

    .filter-group {
        width: 100%;
    }

    .filter-btn,
    .export-btn {
        width: 100%;
        text-align: center;
    }

}

@media print {

    .navbar,
    .filter-box,
    .export-btn,
    footer {
        display: none;
    }

    body {
        background: white;
    }

    .container {
        max-width: 100%;
        margin: 0;
        padding: 20px;
    }

    .section,
    .summary-card {
        box-shadow: none;
        border: 1px solid #ddd;
    }

}

</style>

</head>

<body>

<!-- NAVIGATION BAR -->

<nav class="navbar">

    <h2>PARIS BAGUETTE</h2>

    <a href="dashboard.php">
        Back to Dashboard
    </a>

</nav>


<div class="container">

    <!-- PAGE HEADING -->

    <div class="page-heading">

        <h1>Sales Reports</h1>

        <p>
            Monitor your Paris Baguette sales performance and order revenue.
        </p>

    </div>


    <!-- DATE FILTER -->

    <div class="filter-box">

        <h3>Filter Sales Report</h3>

        <form method="GET" class="filter-form">

            <div class="filter-group">

                <label>Start Date</label>

                <input
                    type="date"
                    name="start_date"
                    value="<?= e($startDate) ?>"
                    max="<?= e($today) ?>"
                    required
                >

            </div>

            <div class="filter-group">

                <label>End Date</label>

                <input
                    type="date"
                    name="end_date"
                    value="<?= e($endDate) ?>"
                    max="<?= e($today) ?>"
                    required
                >

            </div>

            <button type="submit" class="filter-btn">
                Apply Filter
            </button>

            <a
                href="reports.php"
                class="filter-btn"
                style="background:#777;"
            >
                Reset
            </a>

        </form>

    </div>


    <!-- SUMMARY STATISTICS -->

    <div class="summary">

        <div class="summary-card">

            <p>Total Sales Revenue</p>

            <h2>
                RM <?= number_format($totalSales, 2) ?>
            </h2>

        </div>

        <div class="summary-card">

            <p>Total Completed Orders</p>

            <h2>
                <?= number_format($totalOrders) ?>
            </h2>

        </div>

        <div class="summary-card">

            <p>Average Order Value</p>

            <h2>
                RM <?= number_format($averageOrder, 2) ?>
            </h2>

        </div>

    </div>


    <!-- DAILY SALES -->

    <div class="section">

        <div class="report-info">

            <h2>Daily Sales Report</h2>

            <p>
                Period: <?= e(date('d M Y', strtotime($startDate))) ?>
                – <?= e(date('d M Y', strtotime($endDate))) ?>
            </p>

        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Date</th>
                        <th>Completed Orders</th>
                        <th>Total Sales</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($dailySales)): ?>

                        <?php foreach ($dailySales as $day): ?>

                            <tr>

                                <td>
                                    <?= e(date(
                                        'd M Y',
                                        strtotime($day['sales_date'])
                                    )) ?>
                                </td>

                                <td>
                                    <?= number_format((int)$day['total_orders']) ?>
                                </td>

                                <td class="amount">
                                    RM <?= number_format(
                                        (float)$day['daily_sales'],
                                        2
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty">
                                No sales recorded for this period.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- BEST SELLING PRODUCTS -->

    <div class="section">

        <h2>Best-Selling Products</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Product Name</th>
                        <th>Quantity Sold</th>
                        <th>Total Revenue</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($bestProducts)): ?>

                        <?php foreach ($bestProducts as $index => $product): ?>

                            <tr>

                                <td>
                                    <?= $index + 1 ?>
                                </td>

                                <td>
                                    <?= e($product['product_name'] ?? 'Product unavailable') ?>
                                </td>

                                <td>
                                    <?= number_format((int)$product['total_quantity']) ?>
                                </td>

                                <td class="amount">
                                    RM <?= number_format(
                                        (float)$product['total_revenue'],
                                        2
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty">
                                No product sales available.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- ORDER RECORDS -->

    <div class="section">

        <div class="report-info">

            <h2>Completed Order Records</h2>

            <a
                href="?start_date=<?= e($startDate) ?>&end_date=<?= e($endDate) ?>&export=csv"
                class="export-btn"
            >
                Export CSV
            </a>

        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Order Number</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Payment Method</th>
                        <th>Total Amount</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($orders)): ?>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <td>
                                    <?= e($order['transaction_number']) ?>
                                </td>

                                <td>
                                    <?= e($order['full_name'] ?? 'Unknown') ?>
                                </td>

                                <td>
                                    <?= e(date(
                                        'd M Y, h:i A',
                                        strtotime($order['transaction_date'])
                                    )) ?>
                                </td>

                                <td>
                                    <?= e($order['payment_method']) ?>
                                </td>

                                <td class="amount">
                                    RM <?= number_format(
                                        (float)$order['total_amount'],
                                        2
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                No completed orders found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- PRINT BUTTON -->

    <div style="text-align:right;margin-bottom:35px;">

        <button
            onclick="window.print()"
            class="filter-btn"
        >
            Print Sales Report
        </button>

    </div>

</div>


<!-- FOOTER -->

<footer>

    <h3>PARIS BAGUETTE</h3>

    <p>PB SweetQuest | Admin Management System</p>

    <p>© 2026 Paris Baguette Malaysia. All Rights Reserved.</p>

</footer>

</body>

</html>

<?php
$conn->close();
?>
