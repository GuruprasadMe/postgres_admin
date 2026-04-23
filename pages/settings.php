<?php
$pageTitle = 'Settings';
$activeNav = 'settings';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

$success = '';

// Handle form submissions
if (isPost()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings') {
        $rowsPerPage = max(10, min(500, (int) ($_POST['rows_per_page'] ?? 25)));

        $_SESSION['settings'] = [
            'rows_per_page' => $rowsPerPage,
        ];
        $success = 'Settings saved for this session.';
    }
}

$currentSettings = $_SESSION['settings'] ?? [
    'rows_per_page' => ROWS_PER_PAGE,
];

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title">
    <h5 class="mb-0"><i class="bi bi-gear me-2"></i>Settings</h5>
</div>

<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<!-- Connection Info -->
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Connection Details</h6>
    </div>
    <div class="card-body">
        <table class="table table-sm table-bordered mb-0" style="max-width: 400px;">
            <tr><th class="bg-light w-50">Server</th><td><?= e($auth->getPgHost()) ?>:<?= $auth->getPgPort() ?></td></tr>
            <tr><th class="bg-light">Username</th><td><?= e($auth->getUsername()) ?></td></tr>
        </table>
    </div>
</div>

<!-- Session Preferences -->
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="bi bi-sliders me-2"></i>Session Preferences</h6>
    </div>
    <div class="card-body">
        <form method="POST" style="max-width: 300px;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_settings">

            <div class="mb-3">
                <label class="form-label small fw-semibold">Rows per Page</label>
                <select class="form-select form-select-sm" name="rows_per_page">
                    <?php foreach ([10, 25, 50, 100, 200, 500] as $n): ?>
                    <option value="<?= $n ?>" <?= ($currentSettings['rows_per_page'] ?? 25) == $n ? 'selected' : '' ?>>
                        <?= $n ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-check-circle me-1"></i> Save
            </button>
        </form>
    </div>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
