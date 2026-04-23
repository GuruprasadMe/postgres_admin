<?php
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/includes/functions.php';

$auth = new Auth();
$auth->startSession();

// Already logged in?
if ($auth->isLoggedIn() && $auth->checkSessionTimeout()) {
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$timeout = isset($_GET['timeout']);

if (isPost()) {
    $host     = trim($_POST['host'] ?? 'localhost');
    $port     = (int) ($_POST['port'] ?? 5432);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username)) {
        $error = 'Please enter a PostgreSQL username.';
    } elseif ($port < 1 || $port > 65535) {
        $error = 'Invalid port number.';
    } else {
        $result = $auth->login($host, $port, $username, $password);
        if ($result['success']) {
            redirect('/phppgadmin/pages/dashboard.php');
        } else {
            $error = $result['message'];
        }
    }
}

$csrfToken = $auth->generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PgsqlMyAdmin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="/phppgadmin/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">

<div class="login-container">
    <div class="login-card">
        <div class="login-header text-center">
            <div class="login-logo">
                <i class="bi bi-database-fill"></i>
            </div>
            <h4 class="fw-bold mt-3">PgsqlMyAdmin</h4>
            <p class="text-muted small">Login with your PostgreSQL credentials</p>
        </div>

        <?php if ($timeout): ?>
        <div class="alert alert-warning alert-sm">
            <i class="bi bi-clock me-1"></i> Your session has expired. Please log in again.
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger alert-sm">
            <i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="row g-2 mb-3">
                <div class="col-8">
                    <label for="host" class="form-label small fw-semibold">Server Host</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-server"></i></span>
                        <input type="text" class="form-control" id="host" name="host"
                               value="<?= e($_POST['host'] ?? 'localhost') ?>"
                               placeholder="localhost">
                    </div>
                </div>
                <div class="col-4">
                    <label for="port" class="form-label small fw-semibold">Port</label>
                    <input type="number" class="form-control" id="port" name="port"
                           value="<?= e($_POST['port'] ?? '5432') ?>"
                           placeholder="5432" min="1" max="65535">
                </div>
            </div>

            <div class="mb-3">
                <label for="username" class="form-label small fw-semibold">PostgreSQL Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="username" name="username"
                           value="<?= e($_POST['username'] ?? '') ?>"
                           placeholder="e.g. postgres" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Leave blank if trust auth">
                    <button class="btn btn-outline-secondary" type="button" id="toggle-password" title="Show/Hide">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Log In
            </button>
        </form>

        <div class="text-center mt-3">
            <small class="text-muted">v<?= APP_VERSION ?></small>
        </div>
    </div>
</div>

<script>
document.getElementById('toggle-password')?.addEventListener('click', function() {
    const input = document.getElementById('password');
    const icon = this.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
</script>

</body>
</html>
