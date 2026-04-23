<?php
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

$serverInfo = null;
$pgError = null;

try {
    $pg = getPgConnection();
    if ($pg) {
        $serverInfo = $pg->getServerInfo();
    }
} catch (Exception $e) {
    $pgError = $e->getMessage();
}

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h5>
</div>

<?php if ($pgError): ?>
<div class="alert alert-danger mt-3">
    <i class="bi bi-exclamation-triangle me-1"></i>
    <strong>Connection Failed:</strong> <?= e($pgError) ?>
</div>

<?php else: ?>
<!-- Server Info Cards -->
<div class="row g-3 mt-2">
    <div class="col-md-6 col-lg-3">
        <div class="card info-card border-start border-primary border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Server</p>
                        <h6 class="mb-0"><?= e($serverInfo['current_db'] ?? 'N/A') ?></h6>
                    </div>
                    <div class="info-card-icon bg-primary-subtle text-primary">
                        <i class="bi bi-database-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card info-card border-start border-success border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Uptime</p>
                        <h6 class="mb-0"><?= e($serverInfo['uptime'] ?? 'N/A') ?></h6>
                    </div>
                    <div class="info-card-icon bg-success-subtle text-success">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card info-card border-start border-warning border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Active Connections</p>
                        <h6 class="mb-0"><?= e($serverInfo['active'] ?? '0') ?></h6>
                    </div>
                    <div class="info-card-icon bg-warning-subtle text-warning">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card info-card border-start border-info border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted small mb-1">Database Size</p>
                        <h6 class="mb-0"><?= e($serverInfo['size'] ?? 'N/A') ?></h6>
                    </div>
                    <div class="info-card-icon bg-info-subtle text-info">
                        <i class="bi bi-hdd-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Server Version -->
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Server Information</h6>
    </div>
    <div class="card-body">
        <table class="table table-sm table-bordered mb-0">
            <tbody>
                <tr>
                    <th class="w-25 bg-light">Version</th>
                    <td><?= e($serverInfo['version'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Current User</th>
                    <td><?= e($serverInfo['current_user'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Server Address</th>
                    <td><?= e($auth->getPgHost()) ?>:<?= $auth->getPgPort() ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Current Database</th>
                    <td><?= e($serverInfo['current_db'] ?? 'N/A') ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Quick Actions -->
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h6>
    </div>
    <div class="card-body">
        <div class="row g-2">
            <div class="col-auto">
                <a href="/phppgadmin/pages/databases.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-database me-1"></i> Databases
                </a>
            </div>
            <div class="col-auto">
                <a href="/phppgadmin/pages/sql.php" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-terminal me-1"></i> SQL Editor
                </a>
            </div>
            <div class="col-auto">
                <a href="/phppgadmin/pages/users.php" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-people me-1"></i> Users & Roles
                </a>
            </div>
            <div class="col-auto">
                <a href="/phppgadmin/pages/export.php" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-download me-1"></i> Export
                </a>
            </div>
            <div class="col-auto">
                <a href="/phppgadmin/pages/import.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-upload me-1"></i> Import
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
