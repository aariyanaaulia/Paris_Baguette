
<?php
session_start();
require_once __DIR__ . '/../db.php';

// ADMIN LOGIN PROTECTION
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

$adminName = $_SESSION['full_name'] ?? 'Admin';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';


// ========================================
// ADD OR UPDATE CHALLENGE
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {

        $id = (int)($_POST['challenge_id'] ?? 0);
        $name = trim($_POST['challenge_name'] ?? '');
        $challengeType = $_POST['challenge_type'] ?? 'individual';
        $description = trim($_POST['description'] ?? '');
        $target = (int)($_POST['target_value'] ?? 0);
        $points = (int)($_POST['bonus_points'] ?? 0);
        $start = $_POST['start_date'] ?? '';
        $end = $_POST['end_date'] ?? '';
        $status = $_POST['status'] ?? 'active';
        $imageName = trim($_POST['image'] ?? '');

        // IMAGE PATH VALIDATION
        // Only allow images inside the main images folder.

        if (
            $imageName !== '' &&
            (
                !preg_match('/^images\/[a-zA-Z0-9_\-\.\/ ]+\.(jpg|jpeg|png|webp)$/i', $imageName) ||
                strpos($imageName, '..') !== false
            )
        ) {
            $error = "Please enter a valid image path from the images folder.";
        }

        // CHECK IMAGE FILE EXISTS
        if ($error === '' && $imageName !== '') {

            $imageFile = realpath(
                __DIR__ . '/../' . $imageName
            );

            $imageFolder = realpath(__DIR__ . '/../images');

            if (
                !$imageFile ||
                !$imageFolder ||
                strpos($imageFile, $imageFolder . DIRECTORY_SEPARATOR) !== 0 ||
                !is_file($imageFile)
            ) {
                $error = "Image not found. Please check the image filename and folder.";
            }
        }

        // VALIDATION
        if ($error === '' && (
            $name === '' ||
            $target < 1 ||
            $points < 0 ||
            $start === '' ||
            $end === '' ||
            $end < $start ||
            !in_array($status, ['active', 'inactive'], true) ||
            !in_array($challengeType, ['individual', 'squad'], true)
        )) {
            $error = "Please enter valid challenge information.";
        }

        // SAVE TO DATABASE
        if ($error === '') {

            if ($id > 0) {

                $stmt = $conn->prepare("
                    UPDATE challenges
                    SET challenge_name = ?,
                        challenge_type = ?,
                        description = ?,
                        target_value = ?,
                        bonus_points = ?,
                        start_date = ?,
                        end_date = ?,
                        status = ?,
                        image = ?
                    WHERE challenge_id = ?
                ");

                $stmt->bind_param(
                    "sssiissssi",
                    $name,
                    $challengeType,
                    $description,
                    $target,
                    $points,
                    $start,
                    $end,
                    $status,
                    $imageName,
                    $id
                );

            } else {

                $stmt = $conn->prepare("
                    INSERT INTO challenges
                    (
                        challenge_name,
                        challenge_type,
                        description,
                        target_value,
                        bonus_points,
                        start_date,
                        end_date,
                        status,
                        image
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "sssiissss",
                    $name,
                    $challengeType,
                    $description,
                    $target,
                    $points,
                    $start,
                    $end,
                    $status,
                    $imageName
                );
            }

            if ($stmt->execute()) {

                $stmt->close();

                header("Location: challenges.php?saved=1");
                exit();

            } else {

                $error = "Unable to save challenge: " . $stmt->error;
                $stmt->close();
            }
        }
    }


    // ========================================
    // DELETE CHALLENGE
    // ========================================

    if ($action === 'delete') {

        $id = (int)($_POST['challenge_id'] ?? 0);

        $stmt = $conn->prepare("
            SELECT
                (SELECT COUNT(*) FROM challenge_progress WHERE challenge_id = ?) +
                (SELECT COUNT(*) FROM squad_challenge_progress WHERE challenge_id = ?) AS total
        ");

        $stmt->bind_param("ii", $id, $id);
        $stmt->execute();

        $count = (int)$stmt->get_result()->fetch_assoc()['total'];

        $stmt->close();

        if ($count > 0) {

            $error = "This challenge has customer progress records. Deactivate it instead.";

        } else {

            $stmt = $conn->prepare("
                DELETE FROM challenges
                WHERE challenge_id = ?
            ");

            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {

                $stmt->close();

                header("Location: challenges.php?deleted=1");
                exit();

            } else {

                $error = "Unable to delete challenge.";
                $stmt->close();
            }
        }
    }
}


// ========================================
// SUCCESS MESSAGES
// ========================================

if (isset($_GET['saved'])) {
    $message = "Challenge saved successfully!";
}

if (isset($_GET['deleted'])) {
    $message = "Challenge deleted successfully!";
}


// ========================================
// GET EDIT CHALLENGE
// ========================================

$editChallenge = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("
        SELECT *
        FROM challenges
        WHERE challenge_id = ?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editChallenge = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}


// ========================================
// CHALLENGE STATISTICS
// ========================================

$stats = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active
    FROM challenges
")->fetch_assoc();

$totalChallenges = (int)($stats['total'] ?? 0);
$activeChallenges = (int)($stats['active'] ?? 0);


// ========================================
// PROGRESS STATISTICS
// ========================================

$progressStats = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM challenge_progress) +
        (SELECT COUNT(*) FROM squad_challenge_progress) AS participants,
        (SELECT COALESCE(SUM(completed = 1), 0) FROM challenge_progress) +
        (SELECT COALESCE(SUM(completed = 1), 0) FROM squad_challenge_progress) AS completed
")->fetch_assoc();

$totalParticipants = (int)($progressStats['participants'] ?? 0);
$totalCompleted = (int)($progressStats['completed'] ?? 0);


// ========================================
// GET CHALLENGES
// ========================================

$challenges = $conn->query("
    SELECT
        c.*,
        CASE
            WHEN c.challenge_type = 'squad' THEN
                (SELECT COUNT(*) FROM squad_challenge_progress scp WHERE scp.challenge_id = c.challenge_id)
            ELSE COUNT(cp.progress_id)
        END AS participants,
        CASE
            WHEN c.challenge_type = 'squad' THEN
                (SELECT COUNT(*) FROM squad_challenge_progress scp WHERE scp.challenge_id = c.challenge_id AND scp.completed = 1)
            ELSE SUM(CASE WHEN cp.completed = 1 THEN 1 ELSE 0 END)
        END AS completed_count
    FROM challenges c
    LEFT JOIN challenge_progress cp
        ON c.challenge_id = cp.challenge_id
    GROUP BY c.challenge_id, c.challenge_type
    ORDER BY c.challenge_id DESC
");

if (!$challenges) {
    die("Unable to retrieve challenges: " . $conn->error);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Challenges | Paris Baguette Admin</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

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

/* CONTAINER */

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

.cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

.card p {
    color: #777;
    font-size: 13px;
}

.card h2 {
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

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

input, textarea, select {
    width: 100%;
    padding: 14px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

input:focus, textarea:focus, select:focus {
    border-color: #203963;
}

textarea {
    height: 100px;
    resize: vertical;
}

input[type="text"] {
    background: white;
}

/* IMAGE PREVIEW */

.image-preview {
    margin-top: 15px;
    width: 180px;
    height: 120px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #eee;
}

.image-help {
    display: block;
    color: #777;
    font-size: 11px;
    margin-top: 8px;
}

/* BUTTONS */

.btn {
    display: inline-block;
    padding: 11px 18px;
    border: none;
    border-radius: 6px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}

.primary {
    background: #203963;
    color: white;
}

.primary:hover {
    background: #C7A56A;
}

.edit {
    background: #F0E8D8;
    color: #203963;
}

.delete {
    background: #FCE8E8;
    color: #B52B2B;
}

.cancel {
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
    min-width: 1100px;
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

/* CHALLENGE IMAGE */

.challenge-image {
    width: 85px;
    height: 65px;
    object-fit: cover;
    border-radius: 7px;
}

.no-image {
    color: #999;
    font-size: 11px;
}

/* STATUS */

.badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
}

.active {
    background: #E6F5EA;
    color: #267342;
}

.inactive {
    background: #FCE8E8;
    color: #B52B2B;
}

/* ACTIONS */

.actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.actions form {
    margin: 0;
}

/* RESPONSIVE */

@media(max-width: 1000px) {

    .navbar {
        padding: 20px 5%;
    }

    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 768px) {

    .container {
        padding: 0 15px;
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

    .cards {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {

    .navbar {
        flex-direction: column;
        gap: 15px;
        padding: 20px 5%;
    }

    .navbar h2 {
        font-size: 21px;
    }

    .back-btn {
        padding: 10px 14px;
        font-size: 11px;
    }

    .heading h1 {
        font-size: 27px;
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

        <h1>Manage Challenges</h1>

        <p>
            Welcome, <?= e($adminName) ?>.
            Create and manage SweetQuest customer challenges.
        </p>

    </div>


    <!-- ALERTS -->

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


    <!-- SUMMARY CARDS -->

    <div class="cards">

        <div class="card">

            <p>Total Challenges</p>

            <h2><?= $totalChallenges ?></h2>

        </div>

        <div class="card">

            <p>Active Challenges</p>

            <h2><?= $activeChallenges ?></h2>

        </div>

        <div class="card">

            <p>Completed Challenges</p>

            <h2><?= $totalCompleted ?></h2>

        </div>

    </div>


    <!-- ADD / EDIT CHALLENGE -->

    <div class="section">

        <h2>
            <?= $editChallenge ? 'Edit Challenge' : 'Add New Challenge' ?>
        </h2>

        <form method="POST">

            <input type="hidden" name="action" value="save">

            <input
                type="hidden"
                name="challenge_id"
                value="<?= (int)($editChallenge['challenge_id'] ?? 0) ?>"
            >

            <div class="form-grid">

                <div class="form-group">

                    <label>Challenge Name *</label>

                    <input
                        type="text"
                        name="challenge_name"
                        placeholder="Example: Croissant Lover"
                        value="<?= e($editChallenge['challenge_name'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Challenge Type *</label>

                    <select name="challenge_type" required>
                        <option value="individual" <?= ($editChallenge['challenge_type'] ?? 'individual') === 'individual' ? 'selected' : '' ?>>
                            Individual Challenge
                        </option>
                        <option value="squad" <?= ($editChallenge['challenge_type'] ?? '') === 'squad' ? 'selected' : '' ?>>
                            Squad Challenge
                        </option>
                    </select>

                </div>


                <div class="form-group">

                    <label>Target Value *</label>

                    <input
                        type="number"
                        name="target_value"
                        min="1"
                        placeholder="Example: 5"
                        value="<?= e($editChallenge['target_value'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Bonus Points *</label>

                    <input
                        type="number"
                        name="bonus_points"
                        min="0"
                        placeholder="Example: 100"
                        value="<?= e($editChallenge['bonus_points'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Status</label>

                    <select name="status">

                        <option value="active"
                            <?= ($editChallenge['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="inactive"
                            <?= ($editChallenge['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label>Start Date *</label>

                    <input
                        type="date"
                        name="start_date"
                        value="<?= e($editChallenge['start_date'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>End Date *</label>

                    <input
                        type="date"
                        name="end_date"
                        value="<?= e($editChallenge['end_date'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group full">

                    <label>Description</label>

                    <textarea
                        name="description"
                        placeholder="Describe the challenge..."
                    ><?= e($editChallenge['description'] ?? '') ?></textarea>

                </div>


                <!-- IMAGE PATH -->

                <div class="form-group full">

                    <label>Challenge Image Path</label>

                    <input
                        type="text"
                        name="image"
                        placeholder="images/croissant.jpg"
                        value="<?= e($editChallenge['image'] ?? '') ?>"
                    >

                    <small class="image-help">
                        Enter the image filename from your paris_baguette/images folder.
                        Example: images/croissant.jpg
                    </small>

                    <?php if (!empty($editChallenge['image'])): ?>

                        <p style="font-size:12px; margin-top:12px;">
                            Current Image Preview:
                        </p>

                        <img
                            src="../<?= e($editChallenge['image']) ?>"
                            class="image-preview"
                            alt="Challenge Image"
                        >

                    <?php endif; ?>

                </div>

            </div>


            <button type="submit" class="btn primary">

                <?= $editChallenge ? 'Update Challenge' : 'Add Challenge' ?>

            </button>

            <?php if ($editChallenge): ?>

                <a href="challenges.php" class="btn cancel">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- CHALLENGE LIST -->

    <div class="section">

        <h2>Challenge List</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Challenge Name</th>
                        <th>Type</th>
                        <th>Image</th>
                        <th>Target</th>
                        <th>Bonus Points</th>
                        <th>Participants</th>
                        <th>Completed</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                    <?php if ($challenges->num_rows > 0): ?>

                        <?php while ($row = $challenges->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?= (int)$row['challenge_id'] ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= e($row['challenge_name']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e(ucfirst($row['challenge_type'] ?? 'individual')) ?>
                                </td>


                                <!-- IMAGE -->

                                <td>

                                    <?php if (!empty($row['image'])): ?>

                                        <img
                                            src="../<?= e($row['image']) ?>"
                                            class="challenge-image"
                                            alt="Challenge Image"
                                        >

                                    <?php else: ?>

                                        <span class="no-image">
                                            No Image
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>
                                    <?= (int)$row['target_value'] ?>
                                </td>

                                <td>
                                    <?= number_format((int)$row['bonus_points']) ?> pts
                                </td>

                                <td>
                                    <?= (int)$row['participants'] ?>
                                </td>

                                <td>
                                    <?= (int)$row['completed_count'] ?>
                                </td>

                                <td>
                                    <?= e(date('d M Y', strtotime($row['start_date']))) ?>
                                </td>

                                <td>
                                    <?= e(date('d M Y', strtotime($row['end_date']))) ?>
                                </td>

                                <td>

                                    <span class="badge <?= e($row['status']) ?>">
                                        <?= e(ucfirst($row['status'])) ?>
                                    </span>

                                </td>

                                <td>

                                    <div class="actions">

                                        <a
                                            href="challenges.php?edit=<?= (int)$row['challenge_id'] ?>"
                                            class="btn edit"
                                        >
                                            Edit
                                        </a>


                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this challenge?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="challenge_id"
                                                value="<?= (int)$row['challenge_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn delete"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="12" style="text-align:center;">
                                No challenges found.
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
$conn->close();
?>
