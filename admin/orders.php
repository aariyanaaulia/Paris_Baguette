
<?php
session_start();
require_once '../db.php';

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin account required.");
}

// Update order status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_status'])) {

    $transaction_id = (int)$_POST['transaction_id'];
    $status = $_POST['status'];

    if (in_array($status, ['completed', 'cancelled'], true)) {

        $stmt = $conn->prepare(
            "UPDATE transactions SET status = ? WHERE transaction_id = ?"
        );

        $stmt->bind_param("si", $status, $transaction_id);
        $stmt->execute();
        $stmt->close();

        header("Location: orders.php?updated=1");
        exit();
    }
}

// Get all orders and customer information
$sql = "
    SELECT
        t.transaction_id,
        t.transaction_number,
        t.transaction_date,
        t.subtotal,
        t.total_amount,
        t.payment_method,
        t.status,
        u.full_name,
        u.email,
        u.phone
    FROM transactions t
    LEFT JOIN users u ON t.customer_id = u.user_id
    ORDER BY t.transaction_date DESC
";

$result = $conn->query($sql);

// Get all ordered products
$itemSQL = "
    SELECT
        ti.transaction_id,
        p.product_name,
        ti.quantity,
        ti.unit_price,
        ti.subtotal
    FROM transaction_items ti
    LEFT JOIN products p ON ti.product_id = p.product_id
    ORDER BY ti.transaction_id
";

$itemResult = $conn->query($itemSQL);

$orderItems = [];

while ($item = $itemResult->fetch_assoc()) {
    $orderItems[$item['transaction_id']][] = $item;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Orders | Paris Baguette</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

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
    min-height: 100px;
    padding: 0 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar h2 {
    color: white;
    font-size: 27px;
    letter-spacing: 1.5px;
}

.navbar a {
    color: white;
    text-decoration: none;
    background: #C7A56A;
    padding: 10px 18px;
    border-radius: 5px;
    font-size: 13px;
}

/* MAIN CONTENT */

.container {
    max-width: 1450px;
    margin: 55px auto;
    padding: 0 30px;
}

.page-heading {
    margin-bottom: 30px;
}

.page-heading h1 {
    font-size: 34px;
    margin-bottom: 8px;
}

.page-heading p {
    color: #777;
    font-size: 14px;
}

/* SUCCESS MESSAGE */

.success-message {
    background: #E6F5EA;
    color: #267342;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 25px;
    font-size: 13px;
}

/* ORDER CARD */

.order-card {
    background: white;
    border-radius: 12px;
    padding: 28px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 1px solid #eee;
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.order-header h3 {
    font-size: 19px;
}

.order-date {
    color: #777;
    font-size: 12px;
    margin-top: 5px;
}

/* STATUS */

.status {
    padding: 7px 14px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: capitalize;
}

.completed {
    background: #E5F5E9;
    color: #267342;
}

.cancelled {
    background: #FCE8E8;
    color: #B52B2B;
}

/* DETAILS */

.details-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.detail-box {
    background: #F8F6F1;
    padding: 17px;
    border-radius: 8px;
}

.detail-box small {
    color: #777;
    display: block;
    margin-bottom: 7px;
    font-size: 11px;
}

.detail-box strong {
    font-size: 13px;
    overflow-wrap: anywhere;
}

/* PRODUCT TABLE */

.table-wrapper {
    overflow-x: auto;
    margin-bottom: 22px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th {
    background: #203963;
    color: white;
    padding: 13px;
    text-align: left;
    font-size: 12px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #eee;
    font-size: 12px;
}

.total {
    text-align: right;
    font-size: 19px;
    font-weight: 700;
    margin-bottom: 20px;
}

/* UPDATE STATUS */

.status-form {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.status-form select {
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-family: inherit;
}

.update-btn {
    background: #203963;
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-family: inherit;
}

.update-btn:hover {
    background: #C7A56A;
}

.no-orders {
    background: white;
    padding: 60px;
    text-align: center;
    border-radius: 12px;
    color: #777;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .navbar {
        padding: 20px 5%;
        gap: 15px;
    }

    .navbar h2 {
        font-size: 19px;
    }

    .container {
        padding: 0 15px;
    }

    .details-grid {
        grid-template-columns: 1fr;
    }

    .page-heading h1 {
        font-size: 27px;
    }

    .order-card {
        padding: 18px;
    }
}

</style>

</head>

<body>

<!-- NAVIGATION -->

<nav class="navbar">

    <h2>PARIS BAGUETTE</h2>

    <a href="dashboard.php">Back to Dashboard</a>

</nav>


<!-- MAIN CONTENT -->

<div class="container">

    <div class="page-heading">

        <h1>Manage Orders</h1>

        <p>View and manage customer orders and payments.</p>

    </div>


    <?php if (isset($_GET['updated'])): ?>

        <div class="success-message">
            Order status updated successfully!
        </div>

    <?php endif; ?>


    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($order = $result->fetch_assoc()): ?>

            <div class="order-card">

                <!-- ORDER HEADER -->

                <div class="order-header">

                    <div>

                        <h3>
                            Order #<?= htmlspecialchars($order['transaction_number']) ?>
                        </h3>

                        <div class="order-date">
                            <?= htmlspecialchars($order['transaction_date']) ?>
                        </div>

                    </div>

                    <span class="status <?= htmlspecialchars($order['status']) ?>">
                        <?= htmlspecialchars(ucfirst($order['status'])) ?>
                    </span>

                </div>


                <!-- CUSTOMER DETAILS -->

                <div class="details-grid">

                    <div class="detail-box">

                        <small>Customer Name</small>

                        <strong>
                            <?= htmlspecialchars($order['full_name'] ?? 'Unknown') ?>
                        </strong>

                    </div>


                    <div class="detail-box">

                        <small>Email Address</small>

                        <strong>
                            <?= htmlspecialchars($order['email'] ?? '-') ?>
                        </strong>

                    </div>


                    <div class="detail-box">

                        <small>Phone Number</small>

                        <strong>
                            <?= htmlspecialchars($order['phone'] ?? '-') ?>
                        </strong>

                    </div>


                    <div class="detail-box">

                        <small>Payment Method</small>

                        <strong>
                            <?= htmlspecialchars($order['payment_method'] ?? '-') ?>
                        </strong>

                    </div>

                </div>


                <!-- ORDERED PRODUCTS -->

                <h4 style="margin-bottom:15px;">
                    Ordered Products
                </h4>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>Product Name</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Subtotal</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php
                        $items = $orderItems[$order['transaction_id']] ?? [];
                        ?>

                        <?php if (!empty($items)): ?>

                            <?php foreach ($items as $item): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($item['product_name'] ?? 'Product unavailable') ?>
                                    </td>

                                    <td>
                                        <?= (int)$item['quantity'] ?>
                                    </td>

                                    <td>
                                        RM <?= number_format((float)$item['unit_price'], 2) ?>
                                    </td>

                                    <td>
                                        RM <?= number_format((float)$item['subtotal'], 2) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4">No product details found.</td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- TOTAL -->

                <div class="total">

                    Total: RM <?= number_format((float)$order['total_amount'], 2) ?>

                </div>


                <!-- UPDATE STATUS -->

                <form method="POST" class="status-form">

                    <input
                        type="hidden"
                        name="transaction_id"
                        value="<?= (int)$order['transaction_id'] ?>">

                    <select name="status">

                        <option value="completed"
                            <?= $order['status'] === 'completed' ? 'selected' : '' ?>>
                            Completed
                        </option>

                        <option value="cancelled"
                            <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>
                            Cancelled
                        </option>

                    </select>

                    <button
                        type="submit"
                        name="update_status"
                        class="update-btn">

                        Update Status

                    </button>

                </form>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="no-orders">

            <h2>No Orders Found</h2>

            <p>Customer orders will appear here after checkout.</p>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
