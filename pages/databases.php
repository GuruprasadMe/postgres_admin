<?php
$pageTitle = 'Databases';
$activeNav = 'databases';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';


if (!$auth->isLoggedIn()) {
    flash('warning', 'Please select a server first.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect to PostgreSQL server.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$success = '';

// Handle create/drop database
if (isPost()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $dbName = trim($_POST['db_name'] ?? '');
        $encoding = $_POST['encoding'] ?? 'UTF8';
        $owner = trim($_POST['owner'] ?? '');
        $template = $_POST['template'] ?? 'template0';

        if (empty($dbName) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $dbName)) {
            $error = 'Invalid database name. Use only letters, numbers, and underscores.';
        } else {
            try {
                $sql = "CREATE DATABASE " . $pg->quoteIdentifier($dbName);
                $sql .= " ENCODING " . $pg->getPdo()->quote($encoding);
                if ($template) $sql .= " TEMPLATE " . $pg->quoteIdentifier($template);
                if ($owner) $sql .= " OWNER " . $pg->quoteIdentifier($owner);

                $pg->query($sql);
                $success = "Database '$dbName' created successfully!";
            } catch (PDOException $e) {
                $error = 'Failed to create database: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'drop') {
        $dbName = $_POST['db_name'] ?? '';
        if ($dbName && $dbName !== 'postgres' && $dbName !== 'template0' && $dbName !== 'template1') {
            try {
                // Terminate connections first
                $pg->query(
                    "SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = ? AND pid != pg_backend_pid()",
                    [$dbName]
                );
                $pg->query("DROP DATABASE " . $pg->quoteIdentifier($dbName));
                $success = "Database '$dbName' dropped successfully!";

                if (getActiveDatabase() === $dbName) {
                    unset($_SESSION['active_database']);
                }
            } catch (PDOException $e) {
                $error = 'Failed to drop database: ' . $e->getMessage();
            }
        }
    }
}

try {
    $databases = $pg->getDatabases();
    $roles = $pg->fetchAll("SELECT rolname FROM pg_roles WHERE rolcanlogin = true ORDER BY rolname");
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    $databases = [];
    $roles = [];
}

$totalSize = array_sum(array_column($databases, 'size_bytes'));

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center">
    <h5 class="mb-0">
        <i class="bi bi-database me-2"></i>Databases
        <span class="badge bg-secondary ms-2"><?= count($databases) ?></span>
        <small class="text-muted fw-normal ms-2">Total: <?= formatBytes($totalSize) ?></small>
    </h5>
    <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#createDbForm">
        <i class="bi bi-plus-circle me-1"></i> Create Database
    </button>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<!-- Create Database Form -->
<div class="collapse mt-3" id="createDbForm">
    <div class="card">
        <div class="card-header bg-light">
            <h6 class="mb-0">Create New Database</h6>
        </div>
        <div class="card-body">
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Database Name *</label>
                        <input type="text" class="form-control form-control-sm" name="db_name"
                               pattern="[a-zA-Z_][a-zA-Z0-9_]*" required placeholder="my_database">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Encoding</label>
                        <select class="form-select form-select-sm" name="encoding">
                            <option value="UTF8" selected>UTF8</option>
                            <option value="LATIN1">LATIN1</option>
                            <option value="SQL_ASCII">SQL_ASCII</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Owner</label>
                        <select class="form-select form-select-sm" name="owner">
                            <option value="">Default</option>
                            <?php foreach ($roles as $role): ?>
                            <option value="<?= e($role['rolname']) ?>"><?= e($role['rolname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Template</label>
                        <select class="form-select form-select-sm" name="template">
                            <option value="template0">template0</option>
                            <option value="template1">template1</option>
                        </select>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Create
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Databases Table -->
<div class="card mt-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 data-table">
                <thead>
                    <tr>
                        <th>Database</th>
                        <th>Owner</th>
                        <th>Encoding</th>
                        <th>Collation</th>
                        <th class="text-end">Size</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($databases as $database): ?>
                    <tr>
                        <td>
                            <?php if ($database['can_connect']): ?>
                            <a href="/phppgadmin/pages/tables.php?db=<?= urlencode($database['name']) ?>" class="fw-semibold">
                                <i class="bi bi-database me-1"></i><?= e($database['name']) ?>
                            </a>
                            <?php else: ?>
                            <span class="text-muted">
                                <i class="bi bi-database me-1"></i><?= e($database['name']) ?>
                                <i class="bi bi-lock-fill ms-1" title="No connect privilege"></i>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($database['owner']) ?></td>
                        <td><span class="badge bg-light text-dark"><?= e($database['encoding']) ?></span></td>
                        <td class="small text-muted"><?= e($database['collation']) ?></td>
                        <td class="text-end">
                            <?= formatBytes($database['size_bytes']) ?>
                            <div class="progress mt-1" style="height: 3px; width: 60px; float: right;">
                                <div class="progress-bar" style="width: <?= $totalSize > 0 ? round($database['size_bytes'] / $totalSize * 100) : 0 ?>%"></div>
                            </div>
                        </td>
                        <td class="text-end">
                            <?php if ($database['can_connect']): ?>
                            <a href="/phppgadmin/pages/tables.php?db=<?= urlencode($database['name']) ?>"
                               class="btn btn-outline-primary btn-xs" title="Browse">
                                <i class="bi bi-folder2-open"></i>
                            </a>
                            <a href="/phppgadmin/pages/sql.php?db=<?= urlencode($database['name']) ?>"
                               class="btn btn-outline-success btn-xs" title="SQL">
                                <i class="bi bi-terminal"></i>
                            </a>
                            <?php if (!in_array($database['name'], ['postgres', 'template0', 'template1'])): ?>
                            <form method="POST" class="d-inline"
                                  onsubmit="return confirm('DROP DATABASE <?= e($database['name']) ?>? This cannot be undone!')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="drop">
                                <input type="hidden" name="db_name" value="<?= e($database['name']) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-xs" title="Drop">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
