
<?php
session_start();

// If already logged in, go directly to dashboard.
if (isset($_SESSION['username'])) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Bakery POS</title>

<style>

/* GENERAL */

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

/* LOGIN CONTAINER */

.login-container {
    width: 100%;
    max-width: 950px;
    min-height: 560px;
    background: #ffffff;
    border-radius: 24px;
    overflow: hidden;
    display: grid;
    grid-template-columns: 1fr 1fr;
    box-shadow: 0 20px 60px rgba(80, 54, 41, 0.15);
    animation: appear .6s ease;
}

/* LEFT BRAND PANEL */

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
    display: block;
    color: #f0c99e;
    font-size: 20px;
    letter-spacing: 2px;
    margin-top: 7px;
}

.brand-description {
    color: #ead8c8;
    line-height: 1.8;
    font-size: 14px;
    max-width: 330px;
}

.brand-decoration {
    margin-top: 55px;
    font-size: 100px;
    text-align: center;
    filter: drop-shadow(0 12px 15px rgba(0,0,0,.15));
}

.brand-footer {
    font-size: 12px;
    color: #d9c1ad;
}

/* RIGHT LOGIN PANEL */

.login-panel {
    padding: 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-heading {
    margin-bottom: 35px;
}

.small-title {
    color: #a47b5c;
    font-size: 11px;
    font-weight: bold;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.login-heading h2 {
    color: #503629;
    font-size: 30px;
    margin-bottom: 10px;
}

.login-heading p {
    color: #918174;
    font-size: 14px;
    line-height: 1.6;
}

/* LOGIN ERROR */

.login-error {
    background: #fff0ed;
    color: #a52b22;
    border: 1px solid #f4d0c9;
    padding: 12px 15px;
    border-radius: 9px;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.5;
}

/* FORM */

.form-group {
    margin-bottom: 22px;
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
    height: 50px;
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

/* PASSWORD TOGGLE */

.password-toggle {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    width: 25px;
    height: 25px;
    padding: 0;
    border: none;
    background: transparent;
    color: #947967;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.password-toggle:hover {
    color: #503629;
}

.password-toggle svg {
    width: 21px;
    height: 21px;
}

/* LOGIN BUTTON */

.login-btn {
    width: 100%;
    height: 51px;
    margin-top: 8px;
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

.login-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(80,54,41,.22);
}

/* SIGNUP LINK */

.signup-link {
    text-align: center;
    margin-top: 27px;
    color: #968679;
    font-size: 13px;
}

.signup-link a {
    color: #80543f;
    text-decoration: none;
    font-weight: bold;
}

.signup-link a:hover {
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

@media (max-width: 700px) {

    body {
        padding: 15px;
    }

    .login-container {
        max-width: 480px;
        grid-template-columns: 1fr;
    }

    .brand-panel {
        min-height: 220px;
        padding: 30px;
    }

    .brand-decoration {
        display: none;
    }

    .brand-footer {
        margin-top: 25px;
    }

    .brand-panel h1 {
        font-size: 27px;
    }

    .login-panel {
        padding: 35px 30px;
    }
}

@media (max-width: 480px) {

    .login-panel {
        padding: 30px 22px;
    }

    .login-heading h2 {
        font-size: 26px;
    }

}

</style>

</head>

<body>

<div class="login-container">

    <!-- LEFT BRAND PANEL -->

    <div class="brand-panel">

        <div class="brand-content">

            <div class="brand-logo">🥐</div>

            <h1>
                BAKERY
                <span>POINT OF SALE</span>
            </h1>

            <p class="brand-description">
                Manage your bakery business with ease.
                Monitor products, track inventory, process sales,
                and keep your bakery operations organized in one place.
            </p>

            <div class="brand-decoration">🍞</div>

        </div>

        <div class="brand-footer">
            © 2026 Bakery POS. All Rights Reserved.
        </div>

    </div>

    <!-- RIGHT LOGIN PANEL -->

    <div class="login-panel">

        <div class="login-heading">

            <div class="small-title">
                WELCOME BACK
            </div>

            <h2>Sign In</h2>

            <p>
                Enter your account credentials to access your Bakery POS dashboard.
            </p>

        </div>

        <!-- LOGIN ERROR MESSAGE -->

        <?php if (!empty($_SESSION['login_error'])): ?>

            <div class="login-error">
                <?= htmlspecialchars($_SESSION['login_error']) ?>
            </div>

            <?php unset($_SESSION['login_error']); ?>

        <?php endif; ?>

        <!-- LOGIN FORM -->

        <form action="login.php" method="POST">

            <div class="form-group">

                <label for="username">Username</label>

                <div class="input-wrapper">

                    <input
                        type="text"
                        name="username"
                        id="username"
                        placeholder="Enter your username"
                        required
                        autocomplete="username"
                    >

                </div>

            </div>

            <div class="form-group">

                <label for="login_password">Password</label>

                <div class="input-wrapper">

                    <input
                        type="password"
                        name="password"
                        id="login_password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="passwordToggle"
                        aria-label="Show password"
                        aria-pressed="false"
                        title="Show password"
                    >

                        <svg id="eyeIcon"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">

                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                            <circle cx="12" cy="12" r="3"/>

                        </svg>

                    </button>

                </div>

            </div>

            <button type="submit" class="login-btn">
                LOGIN TO BAKERY POS →
            </button>

        </form>

        <p class="signup-link">
            Don't have an account?
            <a href="signup.php">Create Account</a>
        </p>

    </div>

</div>

<script>

// PASSWORD SHOW / HIDE

const passwordInput = document.getElementById("login_password");
const passwordToggle = document.getElementById("passwordToggle");
const eyeIcon = document.getElementById("eyeIcon");

passwordToggle.addEventListener("click", function() {

    const isPassword = passwordInput.type === "password";

    passwordInput.type = isPassword ? "text" : "password";

    if (isPassword) {

        eyeIcon.innerHTML = `
            <path d="M3 3l18 18"/>
            <path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7s-3.6 7-10 7c-1.3 0-2.5-.3-3.6-.8"/>
            <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.6-.8"/>
            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
        `;

        passwordToggle.setAttribute("aria-label", "Hide password");
        passwordToggle.setAttribute("title", "Hide password");
        passwordToggle.setAttribute("aria-pressed", "true");

    } else {

        eyeIcon.innerHTML = `
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
            <circle cx="12" cy="12" r="3"/>
        `;

        passwordToggle.setAttribute("aria-label", "Show password");
        passwordToggle.setAttribute("title", "Show password");
        passwordToggle.setAttribute("aria-pressed", "false");

    }

});

</script>

</body>
</html>
