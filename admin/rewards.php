
<?php
session_start();
require_once '../db.php';

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin account required.");
}

$message = "";
$error = "";

// Helper function
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ADD / UPDATE REWARD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {

        $id = (int)($_POST['reward_id'] ?? 0);
        $name = trim($_POST['reward_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $points = (int)($_POST['points_required'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $status = $_POST['status'] ?? 'available';

        if (
            $name === '' ||
            $points < 1 ||
            $stock < 0 ||
            !in_array($status, ['available', 'unavailable'], true)
        ) {
            $error = "Please enter valid reward information.";
        } else {

            if ($id > 0) {

                $stmt = $conn->prepare(
                    "UPDATE rewards
                     SET reward_name = ?,
                         description = ?,
                         points_required = ?,
                         stock = ?,
                         status = ?
                     WHERE reward_id = ?"
                );

                $stmt->bind_param(
                    "ssiisi",
                    $name,
                    $description,
                    $points,
                    $stock,
                    $status,
                    $id
                );

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: rewards.php?updated=1");
                    exit();
                } else {
                    $error = "Unable to update reward.";
                }

                $stmt->close();

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO rewards
                    (reward_name, description, points_required, stock, status)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssiis",
                    $name,
                    $description,
                    $points,
                    $stock,
                    $status
                );

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: rewards.php?added=1");
                    exit();
                } else {
                    $error = "Unable to add reward.";
                }

                $stmt->close();
            }
        }
    }

    // DELETE REWARD
    if ($action === 'delete') {

        $id = (int)($_POST['reward_id'] ?? 0);

        if ($id > 0) {

            $stmt = $conn->prepare(
                "DELETE FROM rewards WHERE reward_id = ?"
            );

            $stmt->bind_param("i", $id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $stmt->close();
                header("Location: rewards.php?deleted=1");
                exit();
            } else {
                $error = "Unable to delete reward. It may have existing redemption records.";
            }

            $stmt->close();
        }
    }
}

// SUCCESS MESSAGES
if (isset($_GET['added'])) {
    $message = "Reward successfully added!";
} elseif (isset($_GET['updated'])) {
    $message = "Reward successfully updated!";
} elseif (isset($_GET['deleted'])) {
    $message = "Reward successfully deleted!";
}

// EDIT REWARD
$editReward = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM rewards WHERE reward_id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();
    $editReward = $result->fetch_assoc();

    $stmt->close();

    if (!$editReward) {
        $error = "Reward not found.";
    }
}

// GET ALL REWARDS
$result = $conn->query(
    "SELECT * FROM rewards ORDER BY reward_id DESC"
);

$totalRewards = $result->num_rows;

// COUNT AVAILABLE REWARDS
$availableResult = $conn->query(
    "SELECT COUNT(*) AS total
     FROM rewards
     WHERE status = 'available' AND stock > 0"
);

$availableRewards = $availableResult->fetch_assoc()['total'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Rewards | Paris Baguette</title>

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
    background: #C7A56A;
    padding: 10px 18px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 13px;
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

/* SUMMARY CARDS */

.summary {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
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

/* SECTIONS */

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

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 9px;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 15px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #203963;
}

.form-group textarea {
    height: 110px;
    resize: vertical;
}

/* BUTTONS */

.btn {
    border: none;
    padding: 12px 22px;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #203963;
    color: white;
}

.btn-primary:hover {
    background: #C7A56A;
}

.btn-edit {
    background: #F0E8D8;
    color: #203963;
}

.btn-delete {
    background: #FCE8E8;
    color: #B52B2B;
}

.btn-cancel {
    background: #eee;
    color: #555;
}

/* ALERTS */

.success {
    background: #E6F5EA;
    color: #267342;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 13px;
}

.error {
    background: #FCE8E8;
    color: #B52B2B;
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 13px;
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

.status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

.available {
    background: #E6F5EA;
    color: #267342;
}

.unavailable {
    background: #FCE8E8;
    color: #B52B2B;
}

.actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.actions form {
    margin: 0;
}

.actions .btn {
    padding: 8px 12px;
    font-size: 11px;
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

    .summary {
        grid-template-columns: 1fr;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .section {
        padding: 20px;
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


<div class="container">

    <!-- HEADING -->

    <div class="heading">

        <h1>Manage Rewards</h1>

        <p>Manage SweetQuest loyalty rewards and redemption points.</p>

    </div>


    <!-- NOTIFICATIONS -->

    <?php if ($message): ?>
        <div class="success">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>


    <!-- SUMMARY -->

    <div class="summary">

        <div class="summary-card">

            <p>Total Rewards</p>

            <h2><?= (int)$totalRewards ?></h2>

        </div>

        <div class="summary-card">

            <p>Available Rewards</p>

            <h2><?= (int)$availableRewards ?></h2>

        </div>

    </div>


    <!-- ADD / EDIT FORM -->

    <div class="section">

        <h2>
            <?= $editReward ? 'Edit Reward' : 'Add New Reward' ?>
        </h2>

        <form method="POST" action="rewards.php">

            <input type="hidden" name="action" value="save">

            <input
                type="hidden"
                name="reward_id"
                value="<?= e($editReward['reward_id'] ?? 0) ?>">

            <div class="form-grid">

                <div class="form-group">

                    <label>Reward Name *</label>

                    <input
                        type="text"
                        name="reward_name"
                        placeholder="Example: Free Croissant"
                        value="<?= e($editReward['reward_name'] ?? '') ?>"
                        maxlength="150"
                        required>

                </div>


                <div class="form-group">

                    <label>Points Required *</label>

                    <input
                        type="number"
                        name="points_required"
                        placeholder="Example: 100"
                        min="1"
                        value="<?= e($editReward['points_required'] ?? '') ?>"
                        required>

                </div>


                <div class="form-group">

                    <label>Stock Quantity</label>

                    <input
                        type="number"
                        name="stock"
                        min="0"
                        value="<?= e($editReward['stock'] ?? 0) ?>"
                        required>

                </div>


                <div class="form-group">

                    <label>Reward Status</label>

                    <select name="status">

                        <option value="available"
                            <?= ($editReward['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>
                            Available
                        </option>

                        <option value="unavailable"
                            <?= ($editReward['status'] ?? '') === 'unavailable' ? 'selected' : '' ?>>
                            Unavailable
                        </option>

                    </select>

                </div>


                <div class="form-group full">

                    <label>Reward Description</label>

                    <textarea
                        name="description"
                        placeholder="Enter reward description"><?= e($editReward['description'] ?? '') ?></textarea>

                </div>

            </div>


            <button type="submit" class="btn btn-primary">

                <?= $editReward ? 'Update Reward' : 'Add Reward' ?>

            </button>

            <?php if ($editReward): ?>

                <a href="rewards.php" class="btn btn-cancel">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- REWARD LIST -->

    <div class="section">

        <h2>Reward List</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Reward Name</th>
                        <th>Description</th>
                        <th>Points Required</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($reward = $result->fetch_assoc()): ?>

                        <tr>

                            <td>#<?= (int)$reward['reward_id'] ?></td>

                            <td class="reward-name">
                                <?= e($reward['reward_name']) ?>
                            </td>

                            <td>
                                <?= e($reward['description'] ?? '-') ?>
                            </td>

                            <td class="points">
                                <?= number_format((int)$reward['points_required']) ?> pts
                            </td>

                            <td>
                                <?= (int)$reward['stock'] ?>
                            </td>

                            <td>

                                <span class="status <?= e($reward['status']) ?>">

                                    <?= e(ucfirst($reward['status'])) ?>

                                </span>

                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        href="rewards.php?edit=<?= (int)$reward['reward_id'] ?>"
                                        class="btn btn-edit">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="rewards.php"
                                          onsubmit="return confirm('Are you sure you want to delete this reward?');">

                                        <input type="hidden" name="action" value="delete">

                                        <input
                                            type="hidden"
                                            name="reward_id"
                                            value="<?= (int)$reward['reward_id'] ?>">

                                        <button type="submit" class="btn btn-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" style="text-align:center;padding:40px;">
                            No rewards found. Add your first reward above.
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
