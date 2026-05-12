<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();

date_default_timezone_set('Pacific/Fiji');

if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config/db.php';
require_once 'config/mail.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, email, password FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $pdo->prepare('DELETE FROM otp_tokens WHERE user_id = ?')->execute([$user['id']]);

            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otpHash = hash('sha256', $otp);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 minutes'));

            $stmt = $pdo->prepare('INSERT INTO otp_tokens (user_id, otp_hash, expires_at) VALUES (?, ?, ?)');
            $stmt->execute([$user['id'], $otpHash, $expiresAt]);

            if (sendOtpEmail($user['email'], $user['username'], $otp)) {
                $_SESSION['2fa_user_id'] = $user['id'];
                $_SESSION['2fa_username'] = $user['username'];
                $_SESSION['2fa_email'] = $user['email'];

                header('Location: verify_otp.php');
                exit;
            } else {
                $error = 'Failed to send verification email. Please try again.';
            }
        } else {
            $error = 'Invalid username or password.';
            usleep(500000);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - 2FA Lab</title>
</head>
<body>
    <h2>IS351 Lab Login</h2>

    <?php if ($error): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Username:</label><br>
        <input type="text" name="username" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Continue</button>
    </form>
</body>
</html>