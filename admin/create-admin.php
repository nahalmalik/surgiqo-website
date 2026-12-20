
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/registration-config.php';
$csrfToken = adminCsrfToken();

$message = '';
$messageType = '';
$adminCount = 0;
$registrationComplete = false;

try {
    $pdo = Database::connect();

    $adminCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM admins"
    )->fetchColumn();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if ($adminCount >= MAX_ADMIN_ACCOUNTS) {
            throw new RuntimeException(
                'The maximum limit of 3 administrator accounts has been reached.'
            );
        }

        if (!verifyAdminCsrf()) {
            throw new RuntimeException(
                'Invalid request. Please refresh and try again.'
            );
        }

        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $accessCode = $_POST['access_code'] ?? '';

        if (!hash_equals(ADMIN_REGISTRATION_CODE, $accessCode)) {
            throw new RuntimeException('Invalid registration access code.');
        }

        if (
            $name === '' ||
            $username === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new RuntimeException('Please enter valid account details.');
        }

        if (strlen($password) < 8) {
            throw new RuntimeException(
                'Password must contain at least 8 characters.'
            );
        }

        $check = $pdo->prepare(
            "SELECT id FROM admins WHERE username = ? OR email = ? LIMIT 1"
        );
        $check->execute([$username, $email]);

        if ($check->fetch()) {
            throw new RuntimeException(
                'This username or email is already registered.'
            );
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "INSERT INTO admins (name, username, email, password_hash)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([$name, $username, $email, $hash]);

        $adminCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM admins"
        )->fetchColumn();

        $message = 'Administrator account created successfully. You can now log in.';
        $messageType = 'success';
        $registrationComplete = true;
    }

} catch (RuntimeException $e) {
    $message = $e->getMessage();
    $messageType = 'error';

} catch (Throwable $e) {
    error_log($e->getMessage());
    $message = 'Unable to create the account. Please try again.';
    $messageType = 'error';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Create Administrator | SurgiQo</title>

    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<div class="auth-wrapper">

    <div class="auth-brand">
        <img src="../assets/images/surgiqo-logo.png" alt="SurgiQo">
        <p>Administration Portal</p>
    </div>

    <div class="auth-card">

        <div class="auth-heading">
            <h1>Create Administrator</h1>
            <p>Register an administrator account to access the SurgiQo dashboard.</p>
        </div>

        <div class="auth-message">
            Accounts registered:
            <strong><?= $adminCount ?> / <?= MAX_ADMIN_ACCOUNTS ?></strong>
        </div>

        <?php if ($message): ?>
            <div class="auth-message <?= $messageType === 'success' ? 'auth-success' : 'auth-error' ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($registrationComplete): ?>

            <a href="login.php" class="auth-button" style="display:flex;align-items:center;justify-content:center;text-decoration:none;">
                Go to Login
            </a>

        <?php elseif ($adminCount < MAX_ADMIN_ACCOUNTS): ?>

            <form method="POST" class="auth-form">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name"
                        placeholder="Enter full name" required>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                        placeholder="Choose a username" autocomplete="username" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                        placeholder="Enter email address" autocomplete="email" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                        placeholder="Minimum 8 characters"
                        minlength="8" autocomplete="new-password" required>
                </div>

                <div class="form-group">
                    <label for="access_code">Registration Access Code</label>
                    <input type="password" id="access_code" name="access_code"
                        placeholder="Enter access code"
                        autocomplete="off" required>
                </div>

                <button type="submit" class="auth-button">
                    Create Administrator Account
                </button>

            </form>

        <?php else: ?>

            <div class="auth-message auth-error">
                The maximum limit of 3 administrator accounts has been reached.
                Registration is now closed.
            </div>

        <?php endif; ?>

        <div style="text-align:center;margin-top:22px;">
            <a href="login.php" style="color:#8F3049;font-size:13px;font-weight:600;text-decoration:none;">
                Back to Login
            </a>
        </div>

    </div>

    <div class="auth-footer">
        © <?= date('Y') ?> <span>SurgiQo</span>. All Rights Reserved.
    </div>

</div>

</body>
</html>
