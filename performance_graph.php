<?php
// START SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// LOGIN INFORMATION
$isLoggedIn = isset($_SESSION['user_id']);
$customerName = $_SESSION['full_name'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF']);

// CART QUANTITY
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = array_sum($_SESSION['cart']);
}

// GET MONTHLY POINTS AND CHALLENGE BONUSES
$sql = "
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS month,
        SUM(
            CASE
                WHEN activity_type IN ('earned', 'challenge_bonus')
                THEN points
                ELSE 0
            END
        ) AS points_earned,
        SUM(
            CASE
                WHEN activity_type = 'challenge_bonus'
                THEN 1
                ELSE 0
            END
        ) AS challenges_completed
    FROM points_history
    WHERE user_id = ?
      AND created_at >= DATE_SUB(
          DATE_FORMAT(CURDATE(), '%Y-%m-01'),
          INTERVAL 11 MONTH
      )
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$monthlyData = [];
while ($row = $result->fetch_assoc()) {
    $monthlyData[$row['month']] = $row;
}
$stmt->close();

// PREPARE THE LAST 12 MONTHS
$labels = [];
$monthlyPoints = [];
$monthlyChallenges = [];

for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $labels[] = date('M Y', strtotime($month . '-01'));
    $monthlyPoints[] = (int)($monthlyData[$month]['points_earned'] ?? 0);
    $monthlyChallenges[] = (int)($monthlyData[$month]['challenges_completed'] ?? 0);
}

// TOTAL ACCUMULATED POINTS
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(points), 0) AS total
    FROM points_history
    WHERE user_id = ?
      AND activity_type IN ('earned', 'challenge_bonus')
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totalResult = $stmt->get_result()->fetch_assoc();
$totalPoints = (int)$totalResult['total'];
$stmt->close();

// CHALLENGE BONUS RECORDS IN THE LAST 12 MONTHS
$totalChallenges = array_sum($monthlyChallenges);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Performance | Paris Baguette</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

/* NAVIGATION BAR - MATCHES index.php */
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

/* PERFORMANCE GRAPH CONTENT */
.performance-container {
    max-width: 1200px;
    margin: 45px auto;
    padding: 0 25px;
}

.page-title {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 8px;
}

.subtitle {
    color: #888;
    margin-bottom: 30px;
    font-size: 14px;
}

.summary {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.summary-card {
    background: #FFFFFF;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.04);
}

.summary-card p {
    color: #888;
    font-size: 14px;
    margin-bottom: 12px;
}

.summary-card h2 {
    font-size: 32px;
    color: #203963;
    font-weight: 700;
}

.graph-card {
    background: #FFFFFF;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.04);
}

.graph-card h3 {
    font-size: 21px;
    font-weight: 600;
    margin-bottom: 8px;
}

.graph-card .description {
    color: #888;
    font-size: 13px;
    margin-bottom: 25px;
}

.chart-container {
    position: relative;
    height: 380px;
    width: 100%;
}

.back-btn {
    display: inline-block;
    background: #203963;
    color: #FFFFFF;
    padding: 12px 25px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    margin-top: 25px;
    transition: 0.3s;
}

.back-btn:hover {
    background: #C7A56A;
    color: #FFFFFF;
}

@media (max-width: 650px) {
    .summary {
        grid-template-columns: 1fr;
    }

    .page-title {
        font-size: 25px;
    }

    .chart-container {
        height: 300px;
    }
}
</style>
</head>

<body>

<!-- NAVIGATION BAR - SAME STRUCTURE AS index.php -->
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
                                <a class="dropdown-item" href="my_profile.php">My Profile</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="order_history.php">Order History</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="rewards.php">Rewards</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="my_rewards.php">My Rewards</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="leaderboard.php">Leaderboard</a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="performance_graph.php">Performance Graph</a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="logout.php">Logout</a>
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

<!-- PERFORMANCE GRAPH CONTENT -->
<main class="performance-container">

    <h1 class="page-title">My Performance</h1>

    <p class="subtitle">
        Monitor your SweetQuest achievements, accumulated points and completed challenges.
    </p>

    <div class="summary">
        <div class="summary-card">
            <p>Total Sweet Points Accumulated</p>
            <h2><?= number_format($totalPoints) ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Challenges Completed</p>
            <h2><?= number_format($totalChallenges) ?></h2>
        </div>
    </div>

    <section class="graph-card">
        <h3>Monthly Performance</h3>
        <p class="description">
            View your Sweet Points earned and challenges completed over the last 12 months.
        </p>

        <div class="chart-container">
            <canvas id="performanceChart"></canvas>
        </div>
    </section>

    <a href="my_profile.php" class="back-btn">Back to My Profile</a>

</main>

<script>
const labels = <?= json_encode($labels) ?>;
const points = <?= json_encode($monthlyPoints) ?>;
const challenges = <?= json_encode($monthlyChallenges) ?>;

const ctx = document.getElementById('performanceChart');

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [
            {
                label: 'Sweet Points Earned',
                data: points,
                backgroundColor: '#203963',
                borderRadius: 6,
                yAxisID: 'y'
            },
            {
                label: 'Challenges Completed',
                data: challenges,
                backgroundColor: '#C7A56A',
                borderRadius: 6,
                yAxisID: 'y1'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            legend: {
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                position: 'left',
                title: {
                    display: true,
                    text: 'Sweet Points'
                },
                ticks: {
                    precision: 0
                }
            },
            y1: {
                beginAtZero: true,
                position: 'right',
                title: {
                    display: true,
                    text: 'Challenges Completed'
                },
                grid: {
                    drawOnChartArea: false
                },
                ticks: {
                    precision: 0
                }
            },
            x: {
                title: {
                    display: true,
                    text: 'Month'
                }
            }
        }
    }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
