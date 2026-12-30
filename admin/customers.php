
<?php
session_start();
require_once '../db.php';

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin account required.");
}

// Search customers
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT user_id, full_name, email, phone, role, created_at
    FROM users
    WHERE role = 'customer'
";

if ($search !== '') {
    $sql .= " AND (
        full_name LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
    )";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if ($search !== '') {
    $keyword = "%".$search."%";
    $stmt->bind_param("sss", $keyword, $keyword, $keyword);
}

$stmt->execute();
$result = $stmt->get_result();

// Total customers
$countResult = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'customer'"
);

$totalCustomers = $countResult->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Customers | Paris Baguette</title>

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

/* CONTAINER */

.container {
    max-width: 1450px;
    margin: 55px auto;
    padding: 0 30px;
}

.heading {
    margin-bottom: 30px;
}

.heading h1 {
    font-size: 34px;
    margin-bottom: 8px;
}

.heading p {
    color: #777;
    font-size: 14px;
}

/* SUMMARY */

.summary-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 30px;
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

/* CUSTOMER SECTION */

.customer-section {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.section-header h2 {
    font-size: 21px;
}

/* SEARCH */

.search-form {
    display: flex;
    gap: 8px;
}

.search-form input {
    padding: 11px 14px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-family: inherit;
    font-size: 12px;
    width: 240px;
}

.search-form button {
    background: #203963;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 5px;
    cursor: pointer;
    font-family: inherit;
}

.search-form button:hover {
    background: #C7A56A;
}

.clear-btn {
    text-decoration: none;
    color: #203963;
    font-size: 12px;
    padding: 10px;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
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
    padding: 17px 16px;
    border-bottom: 1px solid #eee;
    font-size: 12px;
}

tbody tr:hover {
    background: #FAF8F3;
}

/* CUSTOMER ID */

.customer-id {
    font-weight: 600;
    color: #B18A51;
}

/* CUSTOMER NAME */

.customer-name {
    font-weight: 600;
}

/* ROLE */

.role-badge {
    background: #E6F5EA;
    color: #267342;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

/* EMPTY */

.empty-message {
    text-align: center;
    padding: 50px 20px;
    color: #777;
}

.empty-message h3 {
    color: #203963;
    margin-bottom: 10px;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .navbar {
        padding: 20px 5%;
    }

    .navbar h2 {
        font-size: 20px;
    }

    .container {
        padding: 0 15px;
    }

    .heading h1 {
        font-size: 27px;
    }

    .customer-section {
        padding: 18px;
    }

    .section-header {
        align-items: flex-start;
    }

    .search-form input {
        width: 180px;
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

    <div class="heading">

        <h1>Manage Customers</h1>

        <p>View and manage registered Paris Baguette customers.</p>

    </div>


    <!-- CUSTOMER SUMMARY -->

    <div class="summary-card">

        <p>Total Registered Customers</p>

        <h2><?= (int)$totalCustomers ?></h2>

    </div>


    <!-- CUSTOMER LIST -->

    <div class="customer-section">

        <div class="section-header">

            <h2>Customer List</h2>

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search customer..."
                    value="<?= htmlspecialchars($search) ?>">

                <button type="submit">Search</button>

                <?php if ($search !== ''): ?>

                    <a href="customers.php" class="clear-btn">
                        Clear
                    </a>

                <?php endif; ?>

            </form>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Customer ID</th>
                        <th>Full Name</th>
                        <th>Email Address</th>
                        <th>Phone Number</th>
                        <th>Role</th>
                        <th>Registration Date</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($customer = $result->fetch_assoc()): ?>

                        <tr>

                            <td class="customer-id">
                                #<?= (int)$customer['user_id'] ?>
                            </td>

                            <td class="customer-name">
                                <?= htmlspecialchars($customer['full_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($customer['email']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($customer['phone'] ?? '-') ?>
                            </td>

                            <td>
                                <span class="role-badge">
                                    <?= htmlspecialchars(ucfirst($customer['role'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= date(
                                    'd M Y',
                                    strtotime($customer['created_at'])
                                ) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6">

                            <div class="empty-message">

                                <h3>No Customers Found</h3>

                                <p>There are no matching customer records.</p>

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
?>
