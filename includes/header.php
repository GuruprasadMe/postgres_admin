<?php
$pageTitle = $pageTitle ?? 'PgsqlMyAdmin';
$activeNav = $activeNav ?? '';

$activeDatabase = getActiveDatabase();
$activeSchema = getActiveSchema();
$sessionTimeRemaining = $auth->isLoggedIn() ? $auth->getSessionTimeRemaining() : 0;

// Get all databases for sidebar tree
$sidebarDatabases = [];
$sidebarTables = [];
if ($auth->isLoggedIn()) {
    try {
        $pg = getPgConnection();
        if ($pg) {
            $sidebarDatabases = $pg->getDatabases();
            // Get tables for the active database
            if ($activeDatabase) {
                $pgDb = new PgConnection($auth->getPgHost(), $auth->getPgPort(), $_SESSION['pg_user'], $_SESSION['pg_pass']);
                $pgDb->connect($activeDatabase);
                $sidebarTables = $pgDb->getTables($activeSchema);
            }
        }
    } catch (Exception $e) {
        // Connection failed silently for sidebar
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - PgsqlMyAdmin</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- CodeMirror CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/codemirror.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.18/theme/dracula.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="/phppgadmin/assets/css/style.css" rel="stylesheet">

    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token'] ?? '') ?>">
    <meta name="session-timeout" content="<?= $sessionTimeRemaining ?>">
</head>
<body>

<?php if ($auth->isLoggedIn()): ?>
<!-- Top Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary-dark fixed-top px-3">
    <!-- Sidebar toggle (single button, always visible) -->
    <button class="btn btn-link text-white p-1 me-2" id="navbar-sidebar-toggle" title="Toggle Sidebar">
        <i class="bi bi-list" style="font-size:1.3rem;"></i>
    </button>

    <a class="navbar-brand d-flex align-items-center" href="/phppgadmin/pages/dashboard.php">
        <i class="bi bi-database-fill me-2"></i>
        <span class="fw-bold">PgsqlMyAdmin</span>
        <small class="text-muted ms-2 d-none d-md-inline">v<?= APP_VERSION ?></small>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarMain">
        <div class="navbar-nav me-auto">
            <li class="nav-item">
                <span class="nav-link text-light opacity-75">
                    <i class="bi bi-server me-1"></i>
                    <?= e($auth->getPgHost()) ?>:<?= $auth->getPgPort() ?>
                </span>
            </li>
            <?php if ($activeDatabase): ?>
            <li class="nav-item">
                <a class="nav-link" href="/phppgadmin/pages/tables.php">
                    <i class="bi bi-database me-1"></i> <?= e($activeDatabase) ?>
                </a>
            </li>
            <?php endif; ?>
        </div>

        <!-- Right nav -->
        <ul class="navbar-nav">
            <li class="nav-item d-flex align-items-center me-3">
                <small class="text-light opacity-75">
                    <i class="bi bi-clock me-1"></i>
                    <span id="session-timer"><?= gmdate('i:s', $sessionTimeRemaining) ?></span>
                </small>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="/phppgadmin/pages/sql.php" title="SQL Editor">
                    <i class="bi bi-terminal"></i>
                </a>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= e($auth->getUsername()) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="/phppgadmin/pages/databases.php"><i class="bi bi-database me-2"></i>Databases</a></li>
                    <li><a class="dropdown-item" href="/phppgadmin/pages/sql.php"><i class="bi bi-terminal me-2"></i>SQL Editor</a></li>
                    <li><a class="dropdown-item" href="/phppgadmin/pages/settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="/phppgadmin/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>

<!-- Main Layout -->
<div class="main-wrapper">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="d-flex justify-content-between align-items-center px-3 py-2">
                <a href="/phppgadmin/pages/databases.php" class="text-white text-decoration-none fw-semibold small text-uppercase">
                    <i class="bi bi-server me-1"></i> Databases
                </a>
                <span class="badge bg-secondary"><?= count($sidebarDatabases) ?></span>
            </div>
        </div>

        <?php if (!empty($sidebarDatabases)): ?>
        <ul class="sidebar-nav sidebar-tree">
            <?php foreach ($sidebarDatabases as $sdb):
                $isActive = ($activeDatabase === $sdb['name']);
                $isExpanded = $isActive;
            ?>
            <li class="sidebar-db-item">
                <!-- Database row -->
                <div class="sidebar-db-header <?= $isActive ? 'active' : '' ?>">
                    <a href="/phppgadmin/pages/tables.php?db=<?= urlencode($sdb['name']) ?>"
                       class="sidebar-db-toggle"
                       title="<?= e($sdb['name']) ?> (<?= formatBytes($sdb['size_bytes']) ?>)">
                        <i class="bi bi-chevron-right sidebar-chevron <?= $isExpanded ? 'expanded' : '' ?>"></i>
                        <i class="bi bi-database me-1 <?= $isActive ? 'text-info' : '' ?>"></i>
                        <span class="sidebar-db-name"><?= e($sdb['name']) ?></span>
                    </a>
                    <small class="sidebar-db-size"><?= formatBytes($sdb['size_bytes']) ?></small>
                </div>

                <!-- Tables under this database (only for active) -->
                <?php if ($isExpanded && !empty($sidebarTables)): ?>
                <ul class="sidebar-table-list">
                    <?php foreach ($sidebarTables as $stbl): ?>
                    <li>
                        <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($stbl['name']) ?>"
                           class="sidebar-table-link"
                           title="<?= e($stbl['name']) ?> (~<?= number_format($stbl['row_estimate']) ?> rows)">
                            <i class="bi bi-table me-1"></i>
                            <span><?= e($stbl['name']) ?></span>
                            <small class="ms-auto text-muted">~<?= number_format($stbl['row_estimate']) ?></small>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <div class="px-3 py-3 text-muted small text-center">
            No databases available
        </div>
        <?php endif; ?>
    </aside>

    <!-- Content Area -->
    <main class="content-area">
        <!-- Breadcrumb -->
        <div class="content-header">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="/phppgadmin/pages/dashboard.php">Home</a></li>
                    <?php if ($auth->isLoggedIn()): ?>
                    <li class="breadcrumb-item"><a href="/phppgadmin/pages/databases.php"><?= e($auth->getPgHost()) ?></a></li>
                    <?php endif; ?>
                    <?php if ($activeDatabase): ?>
                    <li class="breadcrumb-item"><a href="/phppgadmin/pages/tables.php"><?= e($activeDatabase) ?></a></li>
                    <?php endif; ?>
                </ol>
            </nav>
        </div>

        <?= renderFlashMessages() ?>

        <!-- Page Content Start -->
<?php endif; ?>
