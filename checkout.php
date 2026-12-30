
<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');

require_once 'db.php';

// CUSTOMER LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = (int)$_SESSION['user_id'];

$message = "";
$success = false;
$orderNumber = "";
$pointsEarned = 0;
$challengeBonusEarned = 0;
$challengeNamesCompleted = [];
$mysteryRewardsEarned = [];
$badgesEarnedThisOrder = [];

// =====================================
// GET CART ITEMS
// =====================================

function getCartItems($conn) {

    $items = [];
    $total = 0;

    if (empty($_SESSION['cart'])) {
        return [$items, $total];
    }

    $ids = [];

    foreach ($_SESSION['cart'] as $id => $qty) {
        if ((int)$qty > 0) {
            $ids[] = (int)$id;
        }
    }

    if (empty($ids)) {
        return [$items, $total];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "
        SELECT
            p.product_id,
            p.product_name,
            p.price,
            p.stock,
            p.status,
            p.category_id
        FROM products p
        WHERE p.product_id IN ($placeholders)
    ";

    $stmt = $conn->prepare($sql);

    $types = str_repeat('i', count($ids));
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        // Cart stores quantity as an integer
        $qty = (int)($_SESSION['cart'][$row['product_id']] ?? 0);

        if ($qty <= 0 || $row['status'] !== 'available') {
            continue;
        }

        $row['quantity'] = $qty;
        $row['subtotal'] = (float)$row['price'] * $qty;

        $items[] = $row;
        $total += $row['subtotal'];
    }

    $stmt->close();

    return [$items, $total];
}

// =====================================
// INITIAL CART
// =====================================

list($cart_items, $total) = getCartItems($conn);

if (empty($cart_items) && !isset($_SESSION['last_order_number'])) {
    header("Location: products.php");
    exit();
}

// =====================================
// PROCESS CHECKOUT
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['place_order'])
) {

    $delivery_name = trim($_POST['delivery_name'] ?? '');
    $delivery_phone = trim($_POST['delivery_phone'] ?? '');
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';

    $allowed_methods = [
        'Cash on Delivery',
        'Online Banking',
        'Debit/Credit Card'
    ];

    if (
        $delivery_name === '' ||
        $delivery_phone === '' ||
        $delivery_address === '' ||
        !in_array($payment_method, $allowed_methods, true)
    ) {

        $message = "Please complete all checkout information.";

    } else {

        list($cart_items, $total) = getCartItems($conn);

        if (empty($cart_items)) {

            $message = "Your cart is empty.";

        } else {

            $conn->begin_transaction();

            try {

                // CHECK STOCK
                foreach ($cart_items as $item) {

                    $stmt = $conn->prepare("
                        SELECT stock, status
                        FROM products
                        WHERE product_id = ?
                        FOR UPDATE
                    ");

                    $product_id = (int)$item['product_id'];

                    $stmt->bind_param("i", $product_id);
                    $stmt->execute();

                    $product = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (
                        !$product ||
                        $product['status'] !== 'available' ||
                        $item['quantity'] > $product['stock']
                    ) {
                        throw new Exception(
                            "Insufficient stock for " . $item['product_name']
                        );
                    }
                }

                // CREATE ORDER
                $subtotal = $total;
                $total_amount = $total;

                $orderNumber = 'PB' . date('YmdHis') . random_int(100, 999);
                $status = 'completed';

                $stmt = $conn->prepare("
                    INSERT INTO transactions
                    (
                        transaction_number,
                        customer_id,
                        subtotal,
                        total_amount,
                        payment_method,
                        status,
                        delivery_name,
                        delivery_phone,
                        delivery_address
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "siddsssss",
                    $orderNumber,
                    $customer_id,
                    $subtotal,
                    $total_amount,
                    $payment_method,
                    $status,
                    $delivery_name,
                    $delivery_phone,
                    $delivery_address
                );

                $stmt->execute();

                $transaction_id = $conn->insert_id;
                $stmt->close();

                // INSERT ORDER ITEMS AND DEDUCT STOCK
                foreach ($cart_items as $item) {

                    $product_id = (int)$item['product_id'];
                    $quantity = (int)$item['quantity'];
                    $unit_price = (float)$item['price'];
                    $item_subtotal = (float)$item['subtotal'];

                    $stmt = $conn->prepare("
                        INSERT INTO transaction_items
                        (
                            transaction_id,
                            product_id,
                            quantity,
                            unit_price,
                            subtotal
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "iiidd",
                        $transaction_id,
                        $product_id,
                        $quantity,
                        $unit_price,
                        $item_subtotal
                    );

                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conn->prepare("
                        UPDATE products
                        SET stock = stock - ?
                        WHERE product_id = ?
                        AND stock >= ?
                    ");

                    $stmt->bind_param(
                        "iii",
                        $quantity,
                        $product_id,
                        $quantity
                    );

                    $stmt->execute();

                    if ($stmt->affected_rows !== 1) {
                        throw new Exception("Stock update failed.");
                    }

                    $stmt->close();
                }

                // =====================================
                // NORMAL LOYALTY POINTS
                // RM1 = 1 POINT
                // =====================================

                $pointsEarned = (int)floor($total_amount);

                if ($pointsEarned > 0) {

                    $activityType = 'earned';

                    $description = 'Earned from order ' . $orderNumber;

                    $stmt = $conn->prepare("
                        INSERT INTO points_history
                        (
                            user_id,
                            transaction_id,
                            points,
                            activity_type,
                            description
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "iiiss",
                        $customer_id,
                        $transaction_id,
                        $pointsEarned,
                        $activityType,
                        $description
                    );

                    $stmt->execute();
                    $stmt->close();
                }

                // =====================================
                // =====================================
                // SWEETQUEST INDIVIDUAL CHALLENGES
                // =====================================

                $stmt = $conn->prepare("
                    SELECT challenge_id, challenge_name, target_value, bonus_points
                    FROM challenges
                    WHERE status = 'active'
                      AND challenge_type = 'individual'
                      AND (start_date IS NULL OR start_date <= CURDATE())
                      AND (end_date IS NULL OR end_date >= CURDATE())
                    FOR UPDATE
                ");
                $stmt->execute();
                $individualChallenges = $stmt->get_result();

                while ($challenge = $individualChallenges->fetch_assoc()) {
                    $challenge_id = (int)$challenge['challenge_id'];
                    $challengeName = trim($challenge['challenge_name']);
                    $challengeNameLower = strtolower($challengeName);
                    $target = (int)$challenge['target_value'];
                    $bonus = (int)$challenge['bonus_points'];
                    $matchingQuantity = 0;

                    foreach ($cart_items as $item) {
                        $productName = strtolower($item['product_name']);
                        $categoryID = (int)$item['category_id'];
                        $quantity = (int)$item['quantity'];

                        if ($challengeNameLower === 'bread collector' && in_array($categoryID, [1, 2], true)) {
                            $matchingQuantity += $quantity;
                        } elseif ($challengeNameLower === 'coffee addict' && $categoryID === 5) {
                            $matchingQuantity += $quantity;
                        } elseif ($challengeNameLower === 'croissant lover' && strpos($productName, 'croissant') !== false) {
                            $matchingQuantity += $quantity;
                        }
                    }

                    if ($matchingQuantity <= 0 || $target <= 0) continue;

                    $progressStmt = $conn->prepare("
                        SELECT progress_id, current_progress, completed
                        FROM challenge_progress
                        WHERE user_id = ? AND challenge_id = ?
                        LIMIT 1 FOR UPDATE
                    ");
                    $progressStmt->bind_param("ii", $customer_id, $challenge_id);
                    $progressStmt->execute();
                    $progressRow = $progressStmt->get_result()->fetch_assoc();
                    $progressStmt->close();

                    if ($progressRow && (int)$progressRow['completed'] === 1) continue;

                    $oldProgress = $progressRow ? (int)$progressRow['current_progress'] : 0;
                    $newProgress = min($target, $oldProgress + $matchingQuantity);
                    $isCompleted = ($newProgress >= $target) ? 1 : 0;

                    if ($progressRow) {
                        $progress_id = (int)$progressRow['progress_id'];
                        $updateStmt = $conn->prepare("
                            UPDATE challenge_progress
                            SET current_progress = ?, completed = ?
                            WHERE progress_id = ?
                        ");
                        $updateStmt->bind_param("iii", $newProgress, $isCompleted, $progress_id);
                        $updateStmt->execute();
                        $updateStmt->close();
                    } else {
                        $insertStmt = $conn->prepare("
                            INSERT INTO challenge_progress (user_id, challenge_id, current_progress, completed)
                            VALUES (?, ?, ?, ?)
                        ");
                        $insertStmt->bind_param("iiii", $customer_id, $challenge_id, $newProgress, $isCompleted);
                        $insertStmt->execute();
                        $insertStmt->close();
                    }

                    if ($isCompleted && $bonus > 0) {
                        $activityType = 'challenge_bonus';
                        $description = 'Completed ' . $challengeName . ' challenge';
                        $bonusStmt = $conn->prepare("
                            INSERT INTO points_history (user_id, transaction_id, points, activity_type, description)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $bonusStmt->bind_param("iiiss", $customer_id, $transaction_id, $bonus, $activityType, $description);
                        $bonusStmt->execute();
                        $bonusStmt->close();

                        $challengeBonusEarned += $bonus;
                        $challengeNamesCompleted[] = $challengeName;
                    }
                }
                $stmt->close();

                // =====================================
                // SWEETQUEST SQUAD CHALLENGES
                // Each member's qualifying purchase adds to shared squad progress.
                // When completed, every squad member receives the full bonus once.
                // =====================================

                $membershipStmt = $conn->prepare("
                    SELECT squad_id
                    FROM squad_members
                    WHERE user_id = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $membershipStmt->bind_param("i", $customer_id);
                $membershipStmt->execute();
                $membershipRow = $membershipStmt->get_result()->fetch_assoc();
                $membershipStmt->close();

                if ($membershipRow) {
                    $squad_id = (int)$membershipRow['squad_id'];

                    $stmt = $conn->prepare("
                        SELECT challenge_id, challenge_name, target_value, bonus_points
                        FROM challenges
                        WHERE status = 'active'
                          AND challenge_type = 'squad'
                          AND (start_date IS NULL OR start_date <= CURDATE())
                          AND (end_date IS NULL OR end_date >= CURDATE())
                        FOR UPDATE
                    ");
                    $stmt->execute();
                    $squadChallenges = $stmt->get_result();

                    while ($challenge = $squadChallenges->fetch_assoc()) {
                        $challenge_id = (int)$challenge['challenge_id'];
                        $challengeName = trim($challenge['challenge_name']);
                        $challengeNameLower = strtolower($challengeName);
                        $target = (int)$challenge['target_value'];
                        $bonus = (int)$challenge['bonus_points'];
                        $matchingQuantity = 0;

                        foreach ($cart_items as $item) {
                            $categoryID = (int)$item['category_id'];
                            $quantity = (int)$item['quantity'];

                            // COFFEE CREW: Purchase 8 beverages together.
                            if (
                                $challengeNameLower === 'coffee crew' &&
                                $categoryID === 5
                            ) {
                                $matchingQuantity += $quantity;
                            }
                            // BREAKFAST BUDDIES: Purchase 20 bakery products.
                            elseif (
                                $challengeNameLower === 'breakfast buddies' &&
                                in_array($categoryID, [1, 2, 3, 4], true)
                            ) {
                                $matchingQuantity += $quantity;
                            }
                            // PASTRY PARTY: Purchase 15 pastries.
                            elseif (
                                $challengeNameLower === 'pastry party' &&
                                $categoryID === 2
                            ) {
                                $matchingQuantity += $quantity;
                            }
                        }

                        if ($matchingQuantity <= 0 || $target <= 0) continue;

                        $progressStmt = $conn->prepare("
                            SELECT progress_id, current_progress, completed
                            FROM squad_challenge_progress
                            WHERE squad_id = ? AND challenge_id = ?
                            LIMIT 1
                            FOR UPDATE
                        ");
                        $progressStmt->bind_param("ii", $squad_id, $challenge_id);
                        $progressStmt->execute();
                        $progressRow = $progressStmt->get_result()->fetch_assoc();
                        $progressStmt->close();

                        if ($progressRow && (int)$progressRow['completed'] === 1) continue;

                        $oldProgress = $progressRow ? (int)$progressRow['current_progress'] : 0;
                        $newProgress = min($target, $oldProgress + $matchingQuantity);
                        $isCompleted = ($newProgress >= $target) ? 1 : 0;

                        if ($progressRow) {
                            $progress_id = (int)$progressRow['progress_id'];
                            $updateStmt = $conn->prepare("
                                UPDATE squad_challenge_progress
                                SET current_progress = ?, completed = ?
                                WHERE progress_id = ?
                            ");
                            $updateStmt->bind_param("iii", $newProgress, $isCompleted, $progress_id);
                            $updateStmt->execute();
                            $updateStmt->close();
                        } else {
                            $insertStmt = $conn->prepare("
                                INSERT INTO squad_challenge_progress
                                    (squad_id, challenge_id, current_progress, completed)
                                VALUES (?, ?, ?, ?)
                            ");
                            $insertStmt->bind_param("iiii", $squad_id, $challenge_id, $newProgress, $isCompleted);
                            $insertStmt->execute();
                            $insertStmt->close();
                        }

                        if ($isCompleted) {

                            // Give the normal squad challenge bonus to every member.
                            if ($bonus > 0) {
                                $activityType = 'challenge_bonus';
                                $description = 'Squad completed ' . $challengeName . ' challenge';

                                $membersStmt = $conn->prepare("
                                    SELECT user_id
                                    FROM squad_members
                                    WHERE squad_id = ?
                                    FOR UPDATE
                                ");
                                $membersStmt->bind_param("i", $squad_id);
                                $membersStmt->execute();
                                $squadMembers = $membersStmt->get_result();

                                while ($squadMember = $squadMembers->fetch_assoc()) {
                                    $memberUserId = (int)$squadMember['user_id'];

                                    $bonusStmt = $conn->prepare("
                                        INSERT INTO points_history
                                            (user_id, transaction_id, points, activity_type, description)
                                        VALUES (?, ?, ?, ?, ?)
                                    ");
                                    $bonusStmt->bind_param(
                                        "iiiss",
                                        $memberUserId,
                                        $transaction_id,
                                        $bonus,
                                        $activityType,
                                        $description
                                    );
                                    $bonusStmt->execute();
                                    $bonusStmt->close();

                                    if ($memberUserId === $customer_id) {
                                        $challengeBonusEarned += $bonus;
                                    }
                                }
                                $membersStmt->close();
                            }

                            // MYSTERY SQUAD REWARD: choose a random points prize.
                            $mysteryRewards = [
                                ['type' => 'points', 'value' => 50,  'label' => '50 Mystery SweetQuest Points'],
                                ['type' => 'points', 'value' => 100, 'label' => '100 Mystery SweetQuest Points'],
                                ['type' => 'points', 'value' => 150, 'label' => '150 Mystery SweetQuest Points'],
                                ['type' => 'points', 'value' => 200, 'label' => '200 Mystery SweetQuest Points']
                            ];

                            $selectedReward = $mysteryRewards[
                                random_int(0, count($mysteryRewards) - 1)
                            ];

                            $rewardType = $selectedReward['type'];
                            $rewardValue = (int)$selectedReward['value'];
                            $rewardLabel = $selectedReward['label'];

                            // Unique squad/challenge key prevents a duplicate mystery award.
                            $rewardStmt = $conn->prepare("
                                INSERT IGNORE INTO squad_mystery_rewards
                                    (squad_id, challenge_id, reward_type, reward_value, reward_label)
                                VALUES (?, ?, ?, ?, ?)
                            ");
                            $rewardStmt->bind_param(
                                "iisis",
                                $squad_id,
                                $challenge_id,
                                $rewardType,
                                $rewardValue,
                                $rewardLabel
                            );
                            $rewardStmt->execute();
                            $rewardWasAdded = ($rewardStmt->affected_rows === 1);
                            $rewardStmt->close();

                            if ($rewardWasAdded) {
                                $activityType = 'challenge_bonus';
                                $description = 'Mystery Squad Reward: ' . $rewardLabel;

                                $mysteryMembersStmt = $conn->prepare("
                                    SELECT user_id
                                    FROM squad_members
                                    WHERE squad_id = ?
                                    FOR UPDATE
                                ");
                                $mysteryMembersStmt->bind_param("i", $squad_id);
                                $mysteryMembersStmt->execute();
                                $mysteryMembers = $mysteryMembersStmt->get_result();

                                while ($member = $mysteryMembers->fetch_assoc()) {
                                    $memberId = (int)$member['user_id'];

                                    $mysteryPointsStmt = $conn->prepare("
                                        INSERT INTO points_history
                                            (user_id, transaction_id, points, activity_type, description)
                                        VALUES (?, ?, ?, ?, ?)
                                    ");
                                    $mysteryPointsStmt->bind_param(
                                        "iiiss",
                                        $memberId,
                                        $transaction_id,
                                        $rewardValue,
                                        $activityType,
                                        $description
                                    );
                                    $mysteryPointsStmt->execute();
                                    $mysteryPointsStmt->close();

                                    if ($memberId === $customer_id) {
                                        $challengeBonusEarned += $rewardValue;
                                        $mysteryRewardsEarned[] = $rewardLabel;
                                    }
                                }
                                $mysteryMembersStmt->close();

                                $challengeNamesCompleted[] = 'Squad: ' . $challengeName;
                            }
                        }
                    }
                    $stmt->close();
                }
                // AUTOMATIC BADGE AWARDING SYSTEM
                // =====================================
                // Badges are awarded only after a successful order is created.
                // customer_badges must have UNIQUE(user_id, badge_id).

                $eligibleBadges = [];

                // FIRST BITE: at least one completed purchase.
                $badgeStmt = $conn->prepare("
                    SELECT COUNT(*) AS total_orders
                    FROM transactions
                    WHERE customer_id = ?
                    AND status = 'completed'
                ");
                $badgeStmt->bind_param("i", $customer_id);
                $badgeStmt->execute();
                $orderCount = (int)$badgeStmt->get_result()->fetch_assoc()['total_orders'];
                $badgeStmt->close();

                if ($orderCount >= 1) {
                    $eligibleBadges[] = 'First Bite';
                }

                // PASTRY EXPLORER: completed purchases from 3 categories.
                $badgeStmt = $conn->prepare("
                    SELECT COUNT(DISTINCT p.category_id) AS category_count
                    FROM transactions t
                    INNER JOIN transaction_items ti
                        ON ti.transaction_id = t.transaction_id
                    INNER JOIN products p
                        ON p.product_id = ti.product_id
                    WHERE t.customer_id = ?
                    AND t.status = 'completed'
                ");
                $badgeStmt->bind_param("i", $customer_id);
                $badgeStmt->execute();
                $categoryCount = (int)$badgeStmt->get_result()->fetch_assoc()['category_count'];
                $badgeStmt->close();

                if ($categoryCount >= 3) {
                    $eligibleBadges[] = 'Pastry Explorer';
                }

                // CAKE LOVER: purchase at least 3 units from Cakes (category_id = 3).
                $cakeCategoryID = 3;
                $badgeStmt = $conn->prepare("
                    SELECT COALESCE(SUM(ti.quantity), 0) AS cake_quantity
                    FROM transactions t
                    INNER JOIN transaction_items ti
                        ON ti.transaction_id = t.transaction_id
                    INNER JOIN products p
                        ON p.product_id = ti.product_id
                    WHERE t.customer_id = ?
                    AND t.status = 'completed'
                    AND p.category_id = ?
                ");
                $badgeStmt->bind_param("ii", $customer_id, $cakeCategoryID);
                $badgeStmt->execute();
                $cakeQuantity = (int)$badgeStmt->get_result()->fetch_assoc()['cake_quantity'];
                $badgeStmt->close();

                if ($cakeQuantity >= 3) {
                    $eligibleBadges[] = 'Cake Lover';
                }

                // SEASONAL EXPLORER: complete a challenge whose name contains "seasonal".
                $badgeStmt = $conn->prepare("
                    SELECT COUNT(*) AS seasonal_completed
                    FROM challenge_progress cp
                    INNER JOIN challenges c
                        ON c.challenge_id = cp.challenge_id
                    WHERE cp.user_id = ?
                    AND cp.completed = 1
                    AND LOWER(c.challenge_name) LIKE '%seasonal%'
                ");
                $badgeStmt->bind_param("i", $customer_id);
                $badgeStmt->execute();
                $seasonalCount = (int)$badgeStmt->get_result()->fetch_assoc()['seasonal_completed'];
                $badgeStmt->close();

                if ($seasonalCount > 0) {
                    $eligibleBadges[] = 'Seasonal Explorer';
                }

                // SWEET SQUAD is intentionally not awarded here because
                // this project does not yet have group-challenge completion logic.

                // Insert eligible badges. INSERT IGNORE prevents duplicate awards
                // when customer_badges has UNIQUE(user_id, badge_id).
                foreach ($eligibleBadges as $badgeName) {

                    $badgeStmt = $conn->prepare("
                        SELECT badge_id
                        FROM badges
                        WHERE badge_name = ?
                        LIMIT 1
                    ");
                    $badgeStmt->bind_param("s", $badgeName);
                    $badgeStmt->execute();
                    $badgeRow = $badgeStmt->get_result()->fetch_assoc();
                    $badgeStmt->close();

                    if ($badgeRow) {
                        $badgeID = (int)$badgeRow['badge_id'];

                        $awardStmt = $conn->prepare("
                            INSERT IGNORE INTO customer_badges (user_id, badge_id)
                            VALUES (?, ?)
                        ");
                        $awardStmt->bind_param("ii", $customer_id, $badgeID);
                        $awardStmt->execute();

                        if ($awardStmt->affected_rows === 1) {
                            $badgesEarnedThisOrder[] = $badgeName;
                        }

                        $awardStmt->close();
                    }
                }

                // SAVE TRANSACTION
                $conn->commit();

                // CLEAR CART
                $_SESSION['cart'] = [];

                // SAVE SUCCESS INFORMATION
                $_SESSION['last_order_number'] = $orderNumber;

                $_SESSION['last_order_points'] = $pointsEarned;

                $_SESSION['last_challenge_bonus'] =
                    $challengeBonusEarned;

                $_SESSION['last_challenge_names'] =
                    $challengeNamesCompleted;

                $_SESSION['last_mystery_rewards'] = $mysteryRewardsEarned;

                $_SESSION['last_badges_earned'] = $badgesEarnedThisOrder;

                header("Location: checkout.php?success=1");
                exit();

            } catch (Throwable $e) {

                $conn->rollback();

                $message = $e->getMessage();
            }
        }
    }
}

// =====================================
// SUCCESS PAGE INFORMATION
// =====================================

if (
    isset($_GET['success']) &&
    isset($_SESSION['last_order_number'])
) {

    $success = true;

    $orderNumber = $_SESSION['last_order_number'];

    $pointsEarned = (int)(
        $_SESSION['last_order_points'] ?? 0
    );

    $challengeBonusEarned = (int)(
        $_SESSION['last_challenge_bonus'] ?? 0
    );

    $challengeNamesCompleted =
        $_SESSION['last_challenge_names'] ?? [];

    if (!is_array($challengeNamesCompleted)) {
        $challengeNamesCompleted = [];
    }

    $mysteryRewardsEarned = $_SESSION['last_mystery_rewards'] ?? [];
    if (!is_array($mysteryRewardsEarned)) {
        $mysteryRewardsEarned = [];
    }

    $badgesEarnedThisOrder = $_SESSION['last_badges_earned'] ?? [];
    if (!is_array($badgesEarnedThisOrder)) {
        $badgesEarnedThisOrder = [];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout | Paris Baguette</title>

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

/* NAVIGATION BAR - MATCHES THE MAIN WEBSITE HEADER */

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

/* PAGE */

.container {
    max-width: 1150px;
    margin: 55px auto;
    padding: 20px;
}

h1 {
    font-size: 36px;
    font-weight: 700;
}

.subtitle {
    color: #777;
    margin-bottom: 35px;
    font-size: 14px;
}

/* CHECKOUT */

.checkout-layout {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 25px;
    align-items: start;
}

.checkout-box {
    background: white;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.04);
}

.checkout-box h2 {
    font-size: 21px;
    font-weight: 700;
    margin-bottom: 25px;
}

/* FORM */

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 13px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
}

.form-group textarea {
    height: 110px;
    resize: vertical;
}

/* SUMMARY */

.order-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

.order-item p {
    color: #777;
    margin-top: 5px;
}

.order-total {
    display: flex;
    justify-content: space-between;
    font-size: 20px;
    font-weight: 700;
    margin-top: 25px;
}

/* BUTTON */

.place-order-btn {
    width: 100%;
    padding: 15px;
    background: #203963;
    color: white;
    border: none;
    border-radius: 6px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 25px;
    transition: 0.3s;
}

.place-order-btn:hover {
    background: #C7A56A;
}

/* MESSAGE */

.error-message {
    background: #FCE8E8;
    color: #B52B2B;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
    font-size: 13px;
}

/* SUCCESS */

.success-box {
    max-width: 700px;
    margin: 50px auto;
    padding: 45px;
    text-align: center;
    background: white;
    border-radius: 14px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.05);
}

.success-box h1 {
    margin-bottom: 15px;
}

.success-box p {
    color: #777;
    line-height: 1.8;
    margin-bottom: 12px;
}

.order-number {
    color: #B18A51;
    font-weight: 700;
    font-size: 18px;
    margin: 20px 0;
}

.points-earned {
    color: #203963 !important;
    font-weight: 600;
    margin-top: 20px;
}

.bonus-earned {
    color: #B18A51 !important;
    font-size: 20px;
    font-weight: 700;
}

.mystery-reward-box {
    margin: 25px auto;
    padding: 25px;
    max-width: 520px;
    background: #FBF6EA;
    border: 1px solid #D6B77B;
    border-radius: 14px;
}

.mystery-icon {
    font-size: 42px;
    margin-bottom: 8px;
}

.mystery-reward-box h2 {
    color: #203963;
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 10px;
}

.mystery-reward-box p {
    color: #6F6A60;
    font-size: 13px;
}

.mystery-reward-value {
    display: inline-block;
    margin: 10px 0;
    padding: 12px 20px;
    background: #203963;
    color: #FFFFFF;
    border-radius: 8px;
    font-size: 18px;
    font-weight: 700;
}

.mystery-reward-box .mystery-note {
    margin: 10px 0 0;
    font-weight: 600;
    color: #267342;
}

.btn-custom {
    display: inline-block;
    padding: 13px 23px;
    background: #203963;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    margin: 10px 5px 0;
    font-size: 13px;
}

.btn-custom:hover {
    background: #C7A56A;
    color: white;
}

/* FOOTER */

footer {
    background: #203963;
    color: white;
    padding: 35px 10%;
    text-align: center;
}

footer h4 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 12px;
}

footer p {
    font-size: 12px;
    color: #D5DCE7;
    margin-bottom: 8px;
}

/* RESPONSIVE */

@media(max-width: 991px) {

    .navbar {
        padding: 15px 5%;
    }

    .checkout-layout {
        grid-template-columns: 1fr;
    }

    .navbar-nav {
        align-items: flex-start;
    }

}

@media(max-width: 768px) {

    .navbar-brand {
        font-size: 20px;
    }

    .container {
        margin: 30px auto;
    }

    .checkout-box {
        padding: 22px;
    }

    .success-box {
        margin: 25px 10px;
        padding: 25px;
    }

}

</style>

</head>

<body>

<!-- NAVIGATION BAR - SAME AS OTHER CUSTOMER PAGES -->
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
                    <a class="nav-link cart-link active" href="cart.php">
                        Cart <span class="cart-badge"><?= (int)array_sum($_SESSION['cart'] ?? []) ?></span>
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

<div class="container">

<?php if ($success): ?>

    <!-- ORDER SUCCESS -->

    <div class="success-box">

        <h1>Thank You!</h1>

        <p>Your order has been successfully placed.</p>

        <p>Thank you for choosing Paris Baguette.</p>

        <div class="order-number">
            Order Number: <?= htmlspecialchars($orderNumber) ?>
        </div>

        <p class="points-earned">
            You earned <?= number_format($pointsEarned) ?>
            SweetQuest Points!
        </p>

        <p style="font-size:13px;">
            Earn 1 point for every RM1 spent.
        </p>

        <?php if (!empty($badgesEarnedThisOrder)): ?>

            <p style="color:#267342;font-weight:700;margin-top:20px;">
                New badge<?= count($badgesEarnedThisOrder) > 1 ? 's' : '' ?> unlocked!
            </p>

            <p style="font-weight:600;color:#B18A51;">
                <?= htmlspecialchars(implode(', ', $badgesEarnedThisOrder)) ?>
            </p>

        <?php endif; ?>

        <?php if (!empty($mysteryRewardsEarned)): ?>

            <div class="mystery-reward-box">
                <div class="mystery-icon">🎁</div>
                <h2>Mystery Squad Reward!</h2>
                <p>Your squad completed the challenge and unlocked a surprise reward.</p>
                <?php foreach ($mysteryRewardsEarned as $mysteryReward): ?>
                    <div class="mystery-reward-value">
                        <?= htmlspecialchars($mysteryReward) ?>
                    </div>
                <?php endforeach; ?>
                <p class="mystery-note">All members of your squad received this reward!</p>
            </div>

        <?php endif; ?>

        <?php if ($challengeBonusEarned > 0): ?>

            <p style="color:#267342;font-weight:700;margin-top:20px;">
                Congratulations! You completed a challenge!
            </p>

            <p class="bonus-earned">
                +<?= number_format($challengeBonusEarned) ?>
                Bonus SweetQuest Points!
            </p>

            <p style="font-size:13px;">
                <?= htmlspecialchars(implode(', ', $challengeNamesCompleted)) ?>
                Completed!
            </p>

        <?php endif; ?>

        <a href="products.php" class="btn-custom">
            Continue Shopping
        </a>

        <a href="challenges_customer.php" class="btn-custom">
            View Challenges
        </a>

    </div>

<?php else: ?>

    <h1>Checkout</h1>

    <p class="subtitle">
        Complete your information to place your order.
    </p>

    <?php if ($message): ?>

        <div class="error-message">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($cart_items)): ?>

    <form method="POST" action="checkout.php">

        <div class="checkout-layout">

            <!-- DELIVERY INFORMATION -->

            <div class="checkout-box">

                <h2>Delivery Information</h2>

                <div class="form-group">

                    <label>Full Name *</label>

                    <input
                        type="text"
                        name="delivery_name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars(
                            $_POST['delivery_name'] ??
                            $_SESSION['full_name'] ?? ''
                        ) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Phone Number *</label>

                    <input
                        type="tel"
                        name="delivery_phone"
                        placeholder="Enter your phone number"
                        value="<?= htmlspecialchars(
                            $_POST['delivery_phone'] ?? ''
                        ) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Delivery Address *</label>

                    <textarea
                        name="delivery_address"
                        placeholder="Enter your complete delivery address"
                        required
                    ><?= htmlspecialchars(
                        $_POST['delivery_address'] ?? ''
                    ) ?></textarea>

                </div>

                <h2>Payment Method</h2>

                <div class="form-group">

                    <label>Select Payment Method *</label>

                    <select name="payment_method" required>

                        <option value="">
                            Choose payment method
                        </option>

                        <option value="Cash on Delivery">
                            Cash on Delivery
                        </option>

                        <option value="Online Banking">
                            Online Banking
                        </option>

                        <option value="Debit/Credit Card">
                            Debit/Credit Card
                        </option>

                    </select>

                </div>

            </div>

            <!-- ORDER SUMMARY -->

            <div class="checkout-box">

                <h2>Order Summary</h2>

                <?php foreach ($cart_items as $item): ?>

                    <div class="order-item">

                        <div>

                            <strong>
                                <?= htmlspecialchars($item['product_name']) ?>
                            </strong>

                            <p>
                                Quantity: <?= (int)$item['quantity'] ?>
                            </p>

                        </div>

                        <span>
                            RM <?= number_format($item['subtotal'], 2) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

                <div class="order-total">

                    <span>Total</span>

                    <span>
                        RM <?= number_format($total, 2) ?>
                    </span>

                </div>

                <button
                    type="submit"
                    name="place_order"
                    class="place-order-btn"
                >
                    Place Order
                </button>

            </div>

        </div>

    </form>

    <?php else: ?>

        <div class="checkout-box">

            <h2>Your cart is empty.</h2>

            <a href="products.php" class="btn-custom">
                Explore Products
            </a>

        </div>

    <?php endif; ?>

<?php endif; ?>

</div>

<!-- FOOTER -->

<footer>

    <h4>PARIS BAGUETTE</h4>

    <p>A Little Taste of Happiness.</p>

    <p>
        © 2026 Paris Baguette Malaysia. All Rights Reserved.
    </p>

    <p>
        PB SweetQuest | Bakery Experience Beyond Rewards
    </p>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
