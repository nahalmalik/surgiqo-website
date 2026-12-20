```php
<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyAdminCsrf()) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        try {
            $pdo = Database::connect();

            $stmt = $pdo->prepare(
                "SELECT id, name, username, password_hash
                 FROM admins
                 WHERE username = ? OR email = ?
                 LIMIT 1"
            );

            $stmt->execute([$username, $username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_username'] = $admin['username'];

                unset($_SESSION['admin_csrf']);

                header('Location: index.php');
                exit;
            }

            $error = 'Invalid username or password.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Unable to process login. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | SurgiQo</title>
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
            <h1>Welcome Back</h1>
            <p>Sign in to manage your SurgiQo website and products.</p>
        </div>

        <?php if ($error): ?>
            <div class="auth-message auth-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="username">Username or Email</label>
                <input type="text" id="username" name="username"
                    placeholder="Enter your username or email"
                    autocomplete="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password" required>
            </div>

                        <button type="submit" class="auth-button">Sign In to Dashboard</button>
        </form>

        <a href="create-admin.php" class="auth-link">
            Create Administrator Account
        </a>
        
    </div>

    <div class="auth-footer">
        © <?= date('Y') ?> <span>SurgiQo</span>. All Rights Reserved.
    </div>

</div>

</body>
</html>
```