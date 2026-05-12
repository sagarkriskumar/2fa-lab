<?php

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

date_default_timezone_set('Pacific/Fiji');

if (!isset($_SESSION['2fa_user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/db.php';

define('MAX_OTP_ATTEMPTS', 5);

$error = '';
$userId = $_SESSION['2fa_user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted = trim($_POST['otp'] ?? '');

    $now = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare(
        'SELECT id, otp_hash, attempts
         FROM otp_tokens
         WHERE user_id = ?
         AND expires_at > ?
         ORDER BY created_at DESC
         LIMIT 1'
    );

    $stmt->execute([$userId, $now]);

    $token = $stmt->fetch();

    if (!$token) {

        $error = 'OTP expired.';

    } elseif ($token['attempts'] >= MAX_OTP_ATTEMPTS) {

        $error = 'Too many failed attempts.';

    } else {

        $submittedHash = hash('sha256', $submitted);

        if (hash_equals($token['otp_hash'], $submittedHash)) {

            $pdo->prepare(
                'DELETE FROM otp_tokens WHERE id = ?'
            )->execute([$token['id']]);

            session_regenerate_id(true);

            $_SESSION['authenticated'] = true;
            $_SESSION['username'] = $_SESSION['2fa_username'];
            $_SESSION['last_active'] = time();

            unset($_SESSION['2fa_user_id']);
            unset($_SESSION['2fa_username']);
            unset($_SESSION['2fa_email']);

            header('Location: dashboard.php');
            exit;

        } else {

            $pdo->prepare(
                'UPDATE otp_tokens
                 SET attempts = attempts + 1
                 WHERE id = ?'
            )->execute([$token['id']]);

            $remaining = MAX_OTP_ATTEMPTS - ($token['attempts'] + 1);

if ($remaining <= 0) {
    $error = 'Too many failed attempts.';
} else {
    $error = 'Incorrect OTP. ' . $remaining . ' attempt(s) remaining.';
}
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify OTP</title>
</head>
<body>

<h2>Enter OTP</h2>

<?php if ($error): ?>
    <p style="color:red;"><?= $error ?></p>
<?php endif; ?>

<form method="POST">

    <input type="text" name="otp" maxlength="6" required>

    <button type="submit">Verify</button>

</form>

</body>
</html>