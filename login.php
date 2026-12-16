
<?php

session_start();
require_once "config.php";

// Only accept POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

// Get submitted credentials.
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validate empty fields.
if ($username === '' || $password === '') {
    $_SESSION['login_error'] = "Please enter your username and password.";
    header("Location: index.php");
    exit();
}

// Find account using a prepared statement.
$stmt = mysqli_prepare(
    $conn,
    "SELECT user_id, username, password, role
     FROM users
     WHERE username = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Use the same message for unknown usernames and incorrect passwords.
if (!$user) {
    $_SESSION['login_error'] = "Invalid username or password.";
    header("Location: index.php");
    exit();
}

// Verify password.
$passwordCorrect = password_verify($password, $user['password']);

// Temporarily support old plain-text passwords.
$legacyPassword = false;

if (!$passwordCorrect && hash_equals((string)$user['password'], $password)) {
    $passwordCorrect = true;
    $legacyPassword = true;
}

if (!$passwordCorrect) {
    $_SESSION['login_error'] = "Invalid username or password.";
    header("Location: index.php");
    exit();
}

// Upgrade old plain-text passwords and outdated password hashes.
if (
    $legacyPassword ||
    password_needs_rehash($user['password'], PASSWORD_DEFAULT)
) {

    $newHash = password_hash($password, PASSWORD_DEFAULT);

    $update = mysqli_prepare(
        $conn,
        "UPDATE users SET password = ? WHERE user_id = ?"
    );

    mysqli_stmt_bind_param(
        $update,
        "si",
        $newHash,
        $user['user_id']
    );

    mysqli_stmt_execute($update);
    mysqli_stmt_close($update);
}

// Prevent session fixation.
session_regenerate_id(true);

// Store authenticated user information.
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];

// Clear any previous login error.
unset($_SESSION['login_error']);

// Redirect to dashboard.
header("Location: dashboard.php");
exit();

?>
