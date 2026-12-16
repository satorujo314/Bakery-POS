
<?php
include("config.php");

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($username === '' || $password === '' || $confirm_password === '') {

        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (strlen($username) < 3 || strlen($username) > 50) {

        $message = "Username must be between 3 and 50 characters.";
        $messageType = "error";

    } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {

        $message = "Username may only contain letters, numbers, dots, underscores, and hyphens.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $messageType = "error";

    } elseif (
        strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password)
    ) {

        $message = "Password must have at least 8 characters, one uppercase letter, one lowercase letter, and one number.";
        $messageType = "error";

    } else {

        $check = mysqli_prepare(
            $conn,
            "SELECT user_id FROM users WHERE username = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($check, "s", $username);
        mysqli_stmt_execute($check);

        $result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result) > 0) {

            $message = "Username already exists.";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "cashier";

            $insert = mysqli_prepare(
                $conn,
                "INSERT INTO users (username, password, role)
                 VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $insert,
                "sss",
                $username,
                $hashedPassword,
                $role
            );

            if (mysqli_stmt_execute($insert)) {

                mysqli_stmt_close($insert);
                mysqli_stmt_close($check);

                echo "<script>
                    alert('Account created successfully!');
                    window.location='index.php';
                </script>";
                exit();

            } else {

                $message = "Registration failed. Please try again.";
                $messageType = "error";
            }

            mysqli_stmt_close($insert);
        }

        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Create Account | Bakery POS</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    min-height: 100vh;
    background:
        radial-gradient(circle at top left, #f5e3cf, transparent 38%),
        linear-gradient(135deg, #faf6f0, #f0dfcf);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
    color: #463126;
}

/* MAIN CONTAINER */

.signup-wrapper {
    width: 100%;
    max-width: 1000px;
    min-height: 610px;
    background: #ffffff;
    border-radius: 24px;
    overflow: hidden;
    display: grid;
    grid-template-columns: 1fr 1fr;
    box-shadow: 0 20px 60px rgba(80, 54, 41, 0.15);
    animation: appear .6s ease;
}

/* LEFT PANEL */

.brand-panel {
    background: linear-gradient(150deg, #503629, #80543f);
    color: #fff8ef;
    padding: 55px 45px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

.brand-panel::before {
    content: "";
    position: absolute;
    width: 300px;
    height: 300px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
    right: -130px;
    top: 100px;
}

.brand-panel::after {
    content: "";
    position: absolute;
    width: 230px;
    height: 230px;
    border: 1px solid rgba(255,255,255,.10);
    border-radius: 50%;
    left: -120px;
    bottom: -90px;
}

.brand-content,
.brand-footer {
    position: relative;
    z-index: 1;
}

.brand-logo {
    width: 65px;
    height: 65px;
    background: rgba(255,255,255,.13);
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 18px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 35px;
    margin-bottom: 30px;
}

.brand-panel h1 {
    font-size: 32px;
    margin-bottom: 12px;
    letter-spacing: -.5px;
}

.brand-panel h1 span {
    color: #f0c99e;
}

.brand-description {
    color: #ead8c8;
    line-height: 1.8;
    font-size: 14px;
    max-width: 330px;
}

.brand-decoration {
    margin-top: 65px;
    font-size: 105px;
    text-align: center;
    filter: drop-shadow(0 12px 15px rgba(0,0,0,.15));
}

.brand-footer {
    font-size: 12px;
    color: #d9c1ad;
}

/* RIGHT PANEL */

.form-panel {
    padding: 55px 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.form-heading {
    margin-bottom: 30px;
}

.form-heading .small-title {
    color: #a47b5c;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.form-heading h2 {
    color: #503629;
    font-size: 29px;
    margin-bottom: 10px;
}

.form-heading p {
    color: #918174;
    font-size: 14px;
    line-height: 1.6;
}

/* MESSAGE */

.message {
    padding: 13px 15px;
    margin-bottom: 20px;
    border-radius: 9px;
    font-size: 13px;
    line-height: 1.5;
}

.message.error {
    background: #fff0ed;
    border: 1px solid #f4d0c9;
    color: #a52b22;
}

/* FORM */

.form-group {
    margin-bottom: 19px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    color: #604637;
    margin-bottom: 9px;
}

.input-wrapper {
    position: relative;
}

.input-wrapper input {
    width: 100%;
    height: 49px;
    padding: 0 45px 0 15px;
    border: 1px solid #e8ddd3;
    background: #fdfbf8;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
    color: #463126;
    transition: .25s;
}

.input-wrapper input:focus {
    border-color: #80543f;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(128,84,63,.10);
}

.input-wrapper input::placeholder {
    color: #b5a69a;
}

/* PASSWORD VISIBILITY */

.toggle-password {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    width: 25px;
    height: 25px;
    padding: 0;
    margin: 0;
    border: none;
    background: transparent;
    color: #947967;
    cursor: pointer;
    display: flex;
    justify-content: center;
    align-items: center;
}

.toggle-password:hover {
    background: transparent;
    color: #503629;
}

.toggle-password svg {
    width: 21px;
    height: 21px;
}

/* PASSWORD REQUIREMENTS */

.password-hint {
    margin-top: 8px;
    color: #968679;
    font-size: 11px;
    line-height: 1.6;
}

/* CREATE ACCOUNT BUTTON */

.create-btn {
    width: 100%;
    height: 50px;
    margin-top: 9px;
    border: none;
    border-radius: 9px;
    background: linear-gradient(135deg, #503629, #80543f);
    color: #ffffff;
    font-size: 14px;
    font-weight: bold;
    letter-spacing: .3px;
    cursor: pointer;
    transition: .25s;
}

.create-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(80,54,41,.22);
}

/* LOGIN LINK */

.login-link {
    text-align: center;
    margin-top: 25px;
    color: #968679;
    font-size: 13px;
}

.login-link a {
    color: #80543f;
    text-decoration: none;
    font-weight: bold;
}

.login-link a:hover {
    text-decoration: underline;
}

/* ANIMATION */

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(15px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media (max-width: 800px) {

    .signup-wrapper {
        max-width: 480px;
        grid-template-columns: 1fr;
    }

    .brand-panel {
        padding: 30px;
        min-height: 230px;
    }

    .brand-decoration {
        display: none;
    }

    .brand-footer {
        margin-top: 25px;
    }

    .brand-panel h1 {
        font-size: 26px;
    }

    .form-panel {
        padding: 35px 30px;
    }
}

@media (max-width: 480px) {

    body {
        padding: 12px;
    }

    .form-panel {
        padding: 30px 22px;
    }

    .form-heading h2 {
        font-size: 25px;
    }
}

</style>

</head>

<body>

<div class="signup-wrapper">

    <!-- LEFT BRAND PANEL -->

    <div class="brand-panel">

        <div class="brand-content">

            <div class="brand-logo">🥐</div>

            <h1 class="brand-title">
                BAKERY
                <span>POINT OF SALE</span>
            </h1>

            <p class="brand-description">
                Fresh beginnings start here.
                Create your cashier account and become
                part of our bakery management system.
            </p>

            <div class="brand-decoration">🍞</div>

        </div>

        <div class="brand-footer">
            © 2026 Bakery POS. All Rights Reserved.
        </div>

    </div>

    <!-- SIGNUP FORM -->

    <div class="form-panel">

        <div class="form-heading">

            <div class="small-title">WELCOME TO BAKERY POS</div>

            <h2>Create Account</h2>

            <p>
                Enter your details below to create your cashier account.
            </p>

        </div>

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="form-group">

                <label for="username">Username</label>

                <div class="input-wrapper">
                    <input
                        type="text"
                        name="username"
                        id="username"
                        placeholder="Enter your username"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        minlength="3"
                        maxlength="50"
                        required
                        autocomplete="username"
                    >
                </div>

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <div class="input-wrapper">

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-target="password"
                        aria-label="Show password"
                        title="Show password"
                        aria-pressed="false"
                    >
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                </div>

                <p class="password-hint">
                    At least 8 characters, including uppercase, lowercase, and a number.
                </p>

            </div>

            <div class="form-group">

                <label for="confirm_password">Confirm Password</label>

                <div class="input-wrapper">

                    <input
                        type="password"
                        name="confirm_password"
                        id="confirm_password"
                        placeholder="Confirm your password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-target="confirm_password"
                        aria-label="Show confirm password"
                        title="Show confirm password"
                        aria-pressed="false"
                    >
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                </div>

            </div>

            <button type="submit" class="create-btn">
                Create Account →
            </button>

        </form>

        <p class="login-link">
            Already have an account?
            <a href="index.php">Login here</a>
        </p>

    </div>

</div>

<script>

document.querySelectorAll('.toggle-password').forEach(function(button) {

    button.addEventListener('click', function() {

        const input = document.getElementById(this.dataset.target);

        const showing = input.type === 'text';

        input.type = showing ? 'password' : 'text';

        this.innerHTML = showing
            ? `<svg viewBox="0 0 24 24" fill="none"
                   stroke="currentColor" stroke-width="2"
                   stroke-linecap="round" stroke-linejoin="round">
                   <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                   <circle cx="12" cy="12" r="3"/>
               </svg>`
            : `<svg viewBox="0 0 24 24" fill="none"
                   stroke="currentColor" stroke-width="2"
                   stroke-linecap="round" stroke-linejoin="round">
                   <path d="M3 3l18 18"/>
                   <path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7s-3.6 7-10 7c-1.3 0-2.5-.3-3.6-.8"/>
                   <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.6-.8"/>
                   <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
               </svg>`;

        const label = this.dataset.target === 'password'
            ? ' password'
            : ' confirm password';

        this.setAttribute(
            'aria-label',
            (showing ? 'Show' : 'Hide') + label
        );

        this.setAttribute(
            'title',
            (showing ? 'Show' : 'Hide') + label
        );

        this.setAttribute(
            'aria-pressed',
            String(!showing)
        );

    });

});

</script>

</body>
</html>
