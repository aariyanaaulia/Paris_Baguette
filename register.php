
<?php
session_start();
require_once 'db.php';

$message = "";
$messageType = "";

// Cart quantity
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$cartCount = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartCount += is_array($item)
        ? (int)($item['quantity'] ?? $item['qty'] ?? 0)
        : (int)$item;
}

// Login information
$isLoggedIn = isset($_SESSION['user_id']);
$customerName = $_SESSION['full_name'] ?? '';

// Process registration
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate required fields
    if ($full_name == "" || $email == "" || $password == "") {

        $message = "Please fill in all required fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $messageType = "error";

    } else {

        // Check whether email already exists
        $check = $conn->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "This email is already registered.";
            $messageType = "error";

        } else {

            // Securely hash password
            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Insert new customer
            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, password, phone, role)
                VALUES (?, ?, ?, ?, 'customer')"
            );

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $hashed_password,
                $phone
            );

            if ($stmt->execute()) {

                $message = "Registration successful! You can now log in.";
                $messageType = "success";

            } else {

                $message = "Registration failed. Please try again.";
                $messageType = "error";

            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register | Paris Baguette</title>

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

/* SHARED CUSTOMER NAVIGATION */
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
.navbar-brand:hover { color: #D6B77B !important; }
.navbar-collapse { align-items: center; }
.navbar-nav { align-items: center; gap: 5px; }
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
.navbar .nav-link.active { color: #D6B77B !important; }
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
.cart-link { display: inline-flex; align-items: center; gap: 7px; }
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
.account-toggle::after { margin-left: 8px; vertical-align: 0.15em; }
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
.account-menu .dropdown-divider { margin: 5px 0; }
.navbar-toggler { border: 1px solid rgba(255,255,255,0.65); padding: 7px 10px; }
.navbar-toggler:focus { box-shadow: 0 0 0 0.15rem rgba(214,183,123,0.35); }
.navbar-toggler-icon { filter: brightness(0) invert(1); }

@media (max-width: 1199px) {
    .navbar { padding-left: 4%; padding-right: 4%; }
    .navbar-brand { font-size: 23px; }
    .navbar .nav-link {
        font-size: 13px;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
}
@media (max-width: 991px) {
    .navbar { min-height: 78px; padding: 12px 5%; }
    .navbar-collapse {
        margin-top: 14px;
        padding: 12px 0 5px;
        border-top: 1px solid rgba(255,255,255,0.15);
    }
    .navbar-nav { align-items: stretch; gap: 2px; }
    .navbar .nav-link { display: block; padding: 10px 4px !important; }
    .navbar .nav-link.active::after { display: none; }
    .account-toggle {
        margin: 5px 0 0 !important;
        display: inline-block !important;
        width: fit-content;
    }
    .account-menu { margin-top: 5px !important; }
}
@media (max-width: 768px) { .navbar-brand { font-size: 21px; } }

/* REGISTER SECTION */

.register-section {
    min-height: 750px;
    padding: 65px 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: linear-gradient(110deg, #F8F6F1, #EEE5D5);
}

.register-box {
    background: white;
    width: 100%;
    max-width: 520px;
    padding: 40px;
    border-radius: 14px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.06);
}

/* HEADING */

.section-label {
    color: #B18A51;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 3px;
    text-align: center;
    margin-bottom: 12px;
}

.register-box h1 {
    text-align: center;
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #777777;
    font-size: 13px;
    margin-bottom: 30px;
}

/* FORM */

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    height: 48px;
    padding: 12px 15px;
    border: 1px solid #DDDDDD;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    background: white;
}

.form-group input:focus {
    border-color: #203963;
}

/* PASSWORD SHOW/HIDE */

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 50px;
}

.toggle-password {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    cursor: pointer;
    color: #777777;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 5px;
    transition: 0.3s;
}

.toggle-password:hover {
    color: #203963;
}

.toggle-password svg {
    width: 21px;
    height: 21px;
    stroke: currentColor;
    fill: none;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* REGISTER BUTTON */

.register-btn {
    width: 100%;
    height: 50px;
    background: #203963;
    color: white;
    border: none;
    border-radius: 6px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.register-btn:hover {
    background: #C7A56A;
}

/* SUCCESS AND ERROR MESSAGE */

.message {
    padding: 13px;
    border-radius: 6px;
    font-size: 13px;
    text-align: center;
    margin-bottom: 20px;
}

.success {
    background: #E4F4E7;
    color: #287443;
}

.error {
    background: #FCE8E8;
    color: #B52B2B;
}

/* LOGIN LINK */

.login-link {
    text-align: center;
    font-size: 13px;
    color: #777777;
    margin-top: 25px;
}

.login-link a {
    color: #203963;
    font-weight: 600;
    text-decoration: none;
}

.login-link a:hover {
    color: #C7A56A;
}

/* FOOTER */

footer {
    background: #203963;
    color: white;
    text-align: center;
    padding: 30px 10%;
}

footer h4 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 10px;
}

footer p {
    color: #D5DCE7;
    font-size: 12px;
    margin-bottom: 5px;
}

/* RESPONSIVE DESIGN */

@media (max-width: 991px) {

    .navbar {
        height: auto;
        min-height: 100px;
        padding: 15px 5%;
    }

    .navbar .container-fluid {
        height: auto;
        flex-wrap: wrap;
    }

    .navbar-collapse {
        flex-basis: 100%;
    }

    .nav-link {
        margin-left: 0;
        padding: 10px 0;
    }
}

@media (max-width: 600px) {

    .navbar-brand {
        font-size: 19px;
    }

    .register-section {
        padding: 40px 15px;
    }

    .register-box {
        padding: 25px;
    }

    .register-box h1 {
        font-size: 26px;
    }
}

</style>

</head>

<body>

<!-- NAVIGATION BAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">PARIS BAGUETTE</a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMenu"
                aria-controls="navbarMenu" aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="about.php">About Us</a></li>
                <li class="nav-item"><a class="nav-link" href="products.php">Products</a></li>
                <li class="nav-item"><a class="nav-link" href="challenges_customer.php">Challenges</a></li>
                <li class="nav-item">
                    <a class="nav-link cart-link" href="cart.php">
                        Cart <span class="cart-badge"><?= (int)$cartCount ?></span>
                    </a>
                </li>
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle account-toggle" href="#"
                           id="accountDropdown" role="button" data-bs-toggle="dropdown"
                           aria-expanded="false">My Account</a>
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
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>


<!-- REGISTRATION SECTION -->

<section class="register-section">

    <div class="register-box">

        <div class="section-label">
            JOIN OUR COMMUNITY
        </div>

        <h1>Create Account</h1>

        <p class="subtitle">
            Register and enjoy your Paris Baguette experience.
        </p>


        <!-- SUCCESS OR ERROR MESSAGE -->

        <?php if ($message != ""): ?>

            <div class="message <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>">

                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>

                <?php if ($messageType === 'success'): ?>

                    <br><br>

                    <a href="login.php"
                       style="color:#203963; font-weight:600; text-decoration:none;">

                        Login Here

                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>


        <!-- REGISTRATION FORM -->

        <form method="POST" action="register.php">

            <!-- FULL NAME -->

            <div class="form-group">

                <label>Full Name *</label>

                <input
                    type="text"
                    name="full_name"
                    placeholder="Enter your full name"
                    value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="100"
                    required>

            </div>


            <!-- EMAIL -->

            <div class="form-group">

                <label>Email Address *</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter your email address"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="100"
                    required>

            </div>


            <!-- PHONE -->

            <div class="form-group">

                <label>Phone Number</label>

                <input
                    type="tel"
                    name="phone"
                    placeholder="Enter your phone number"
                    value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="20">

            </div>


            <!-- PASSWORD -->

            <div class="form-group">

                <label>Password *</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Create a password (minimum 8 characters)"
                        minlength="8"
                        required>

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('password', this)"
                        aria-label="Show password">

                        <svg viewBox="0 0 24 24">

                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>

                            <circle cx="12" cy="12" r="3"/>

                        </svg>

                    </button>

                </div>

            </div>


            <!-- CONFIRM PASSWORD -->

            <div class="form-group">

                <label>Confirm Password *</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        name="confirm_password"
                        id="confirm_password"
                        placeholder="Re-enter your password"
                        minlength="8"
                        required>

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('confirm_password', this)"
                        aria-label="Show confirm password">

                        <svg viewBox="0 0 24 24">

                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>

                            <circle cx="12" cy="12" r="3"/>

                        </svg>

                    </button>

                </div>

            </div>


            <!-- CREATE ACCOUNT BUTTON -->

            <button type="submit" class="register-btn">
                Create Account
            </button>

        </form>


        <!-- LOGIN LINK -->

        <div class="login-link">

            Already have an account?

            <a href="login.php">Login Here</a>

        </div>

    </div>

</section>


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


<!-- BOOTSTRAP JAVASCRIPT -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- SHOW/HIDE PASSWORD SCRIPT -->

<script>

function togglePassword(inputId, button) {

    const input = document.getElementById(inputId);

    if (input.type === "password") {

        input.type = "text";

        button.innerHTML = `
            <svg viewBox="0 0 24 24">
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3 3.8"/>
                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.1 0 2.1-.2 3-.5"/>
            </svg>
        `;

        button.setAttribute("aria-label", "Hide password");

    } else {

        input.type = "password";

        button.innerHTML = `
            <svg viewBox="0 0 24 24">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        `;

        button.setAttribute("aria-label", "Show password");

    }

}

</script>

</body>
</html>

<?php
$conn->close();
?>
