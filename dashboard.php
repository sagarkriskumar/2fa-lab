<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();

define('SESSION_TIMEOUT', 1800);

if (!isset($_SESSION['authenticated']) || !$_SESSION['authenticated']) {
    header('Location: login.php');
    exit;
}

if (time() - $_SESSION['last_active'] > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    header('Location: login.php?reason=timeout');
    exit;
}

$_SESSION['last_active'] = time();
$username = htmlspecialchars($_SESSION['username']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
</head>
<body>

<h1>IS351 2FA Lab Dashboard</h1>

<h2>Welcome, <?= $username ?>!</h2>

<p style="color:green;"><strong>2FA Verified</strong></p>

<p>You have successfully logged in using Two-Factor Authentication.</p>

<ul>
    <li>Factor 1: Username and password</li>
    <li>Factor 2: OTP sent by email</li>
</ul>

<a href="logout.php">Logout</a>

</body>
</html>