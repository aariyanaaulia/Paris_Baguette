
<?php
session_start();
require_once 'db.php';

$message = "";

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Cart quantity
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cartCount = array_sum($_SESSION['cart']);

// Process login
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email == "" || $password == "") {

        $message = "Please enter your email and password.";

    } else {

        // Find registered user
        $stmt = $conn->prepare(
            "SELECT user_id, full_name, email, password, role
             FROM users
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $user['password'])) {

                // Regenerate session ID
                session_regenerate_id(true);

                // Store user information
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Redirect after login
                header("Location: index.php");
                exit();

            } else {

                $message = "Incorrect email or password.";

            }

        } else {

            $message = "Incorrect email or password.";

        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Paris Baguette</title>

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

/* NAVIGATION BAR - SAME AS OTHER PAGES */

.navbar {
    background-color: #203963;
    height: 112px;
    padding: 0 8%;
}

.navbar .container-fluid {
    height: 100%;
    display: flex;
    align-items: center;
}

.navbar-brand {
    color: #FFFFFF !important;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-decoration: none;
    line-height: 1;
    margin: 0;
}

.navbar-brand:hover {
    color: #C7A56A !important;
}

.nav-link {
    color: #FFFFFF !important;
    font-size: 15px;
    font-weight: 500;
    margin-left: 20px;
    transition: 0.3s;
    text-decoration: none;
}

.nav-link:hover,
.nav-link.active {
    color: #C7A56A !important;
}

.navbar-toggler {
    border: 1px solid #FFFFFF;
}

.navbar-toggler-icon {
    filter: brightness(0) invert(1);
}

.cart-badge {
    background: #C7A56A;
    color: white;
    padding: 3px 8px;
    border-radius: 50%;
    font-size: 11px;
    margin-left: 4px;
}

/* LOGIN SECTION */

.login-section {
    min-height: 750px;
    padding: 65px 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(110deg, #F8F6F1, #EEE5D5);
}

.login-box {
    background: white;
    width: 100%;
    max-width: 480px;
    padding: 45px;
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

.login-box h1 {
    text-align: center;
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #777;
    font-size: 13px;
    margin-bottom: 35px;
}

/* FORM */

.form-group {
    margin-bottom: 22px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    height: 50px;
    padding: 12px 15px;
    border: 1px solid #DDD;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.form-group input:focus {
    border-color: #203963;
}

/* PASSWORD */

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 50px;
}

.toggle-password {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    cursor: pointer;
    color: #777;
    display: flex;
    align-items: center;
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

/* LOGIN BUTTON */

.login-btn {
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

.login-btn:hover {
    background: #C7A56A;
}

/* ERROR MESSAGE */

.error-message {
    background: #FCE8E8;
    color: #B52B2B;
    padding: 13px;
    border-radius: 6px;
    font-size: 13px;
    text-align: center;
    margin-bottom: 20px;
}

/* REGISTER LINK */

.register-link {
    text-align: center;
    font-size: 13px;
    color: #777;
    margin-top: 25px;
}

.register-link a {
    color: #203963;
    font-weight: 600;
    text-decoration: none;
}

.register-link a:hover {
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

/* RESPONSIVE */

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

    .login-box {
        padding: 28px;
    }

    .login-box h1 {
        font-size: 27px;
    }

    .login-section {
        padding: 45px 20px;
    }
}

</style>

</head>

<body>

<!-- NAVIGATION BAR -->

<nav class="navbar navbar-expand-lg">

    <div class="container-fluid">

        <a class="navbar-brand" href="index.php">
            PARIS BAGUETTE
        </a>

        <button class="navbar-toggler"
                type="button"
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
                    <a class="nav-link" href="index.php">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="about.php">
                        About Us
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="products.php">
                        Products
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="cart.php">
                        Cart
                        <span class="cart-badge">
                            <?= $cartCount ?>
                        </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="login.php">
                        Login
                    </a>
                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- LOGIN SECTION -->

<section class="login-section">

    <div class="login-box">

        <div class="section-label">
            WELCOME BACK
        </div>

        <h1>Login</h1>

        <p class="subtitle">
            Sign in to continue your Paris Baguette experience.
        </p>


        <!-- ERROR MESSAGE -->

        <?php if ($message != ""): ?>

            <div class="error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>


        <!-- LOGIN FORM -->

        <form method="POST" action="login.php">

            <div class="form-group">

                <label>Email Address *</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter your email address"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    required>

            </div>


            <div class="form-group">

                <label>Password *</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        required>

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                        aria-label="Show password">

                        <svg id="eyeIcon" viewBox="0 0 24 24">

                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>

                            <circle cx="12" cy="12" r="3"/>

                        </svg>

                    </button>

                </div>

            </div>


            <button type="submit" class="login-btn">
                Login
            </button>

        </form>


        <div class="register-link">

            Don't have an account?

            <a href="register.php">Create Account</a>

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


<!-- SHOW/HIDE PASSWORD -->

<script>

function togglePassword() {

    const password = document.getElementById("password");
    const eyeIcon = document.getElementById("eyeIcon");

    if (password.type === "password") {

        password.type = "text";

        eyeIcon.innerHTML = `
            <path d="M3 3l18 18"/>
            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
            <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3 3.8"/>
            <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.1 0 2.1-.2 3-.5"/>
        `;

    } else {

        password.type = "password";

        eyeIcon.innerHTML = `
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
            <circle cx="12" cy="12" r="3"/>
        `;

    }

}

</script>

</body>

</html>

<?php
$conn->close();
?>
