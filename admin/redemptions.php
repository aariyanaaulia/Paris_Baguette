
<?php
session_start();
require_once __DIR__ . '/../db.php';

// ADMIN LOGIN PROTECTION
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

$adminName = $_SESSION['full_name'] ?? 'Admin';

// GET TOTAL REDEMPTION REQUESTS
$stats = $conn->query("
    SELECT COUNT(*) AS total_requests
    FROM redemptions
");

$statistics = $stats->fetch_assoc();

$totalRequests = (int)($statistics['total_requests'] ?? 0);


// GET ALL REDEMPTION REQUESTS
$requests = $conn->query("
    SELECT
        r.redemption_id,
        r.points_used,
        r.redemption_date,
        u.full_name,
        u.email,
        rw.reward_name
    FROM redemptions r
    LEFT JOIN users u
        ON r.user_id = u.user_id
    LEFT JOIN rewards rw
        ON r.reward_id = rw.reward_id
    ORDER BY r.redemption_date DESC
");

if (!$requests) {
    die("Unable to retrieve redemption records: " .
        htmlspecialchars($conn->error));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Redemption Management | Paris Baguette</title>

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
    min-height: 117px;
    padding: 0 8%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar h2 {
    color: white;
    font-size: 30px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin: 0;
}

.back-btn {
    background: #C7A56A;
    color: white;
    padding: 14px 23px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: 0.3s;
}

.back-btn:hover {
    background: #B18A51;
}

/* MAIN CONTAINER */

.container {
    max-width: 1450px;
    margin: 50px auto;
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

.summary {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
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

/* SECTION */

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
    min-width: 850px;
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
    padding: 50px 20px;
    color: #777;
}

.empty h3 {
    color: #203963;
    margin-bottom: 10px;
}

/* RESPONSIVE */

@media(max-width: 768px) {

    .navbar {
        padding: 20px 5%;
        min-height: 100px;
    }

    .navbar h2 {
        font-size: 21px;
    }

    .back-btn {
        padding: 10px 14px;
        font-size: 11px;
    }

    .container {
        padding: 0 15px;
    }

    .heading h1 {
        font-size: 27px;
    }

    .section {
        padding: 20px;
    }
}

</style>

</head>

<body>

<!-- NAVIGATION BAR -->

<nav class="navbar">

    <h2>PARIS BAGUETTE</h2>

    <a href="dashboard.php" class="back-btn">
        Back to Dashboard
    </a>

</nav>


<!-- MAIN CONTENT -->

<div class="container">

    <div class="heading">

        <h1>Redemption Management</h1>

        <p>
            Welcome, <?= htmlspecialchars($adminName) ?>.
            View customer SweetQuest reward redemption requests.
        </p>

    </div>


    <!-- TOTAL REQUESTS -->

    <div class="summary">

        <div class="summary-card">

            <p>Total Redemption Requests</p>

            <h2><?= $totalRequests ?></h2>

        </div>

    </div>


    <!-- REDEMPTION HISTORY -->

    <div class="section">

        <h2>Customer Redemption Requests</h2>

        <?php if ($requests->num_rows > 0): ?>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Redemption ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Reward</th>
                            <th>Points Used</th>
                            <th>Request Date</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php while ($row = $requests->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?= (int)$row['redemption_id'] ?>
                                </td>

                                <td class="reward-name">

                                    <?= htmlspecialchars(
                                        $row['full_name'] ?? 'Unknown customer'
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $row['email'] ?? '-'
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $row['reward_name'] ?? 'Reward unavailable'
                                    ) ?>

                                </td>

                                <td class="points">

                                    <?= number_format(
                                        (int)$row['points_used']
                                    ) ?> pts

                                </td>

                                <td>

                                    <?= !empty($row['redemption_date'])
                                        ? htmlspecialchars(
                                            date(
                                                'd M Y',
                                                strtotime($row['redemption_date'])
                                            )
                                        )
                                        : '-' ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">

                <h3>No Redemption Requests Yet</h3>

                <p>
                    Customer reward redemption requests will appear here.
                </p>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>
