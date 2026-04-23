<?php
$pageTitle = 'Import';
$activeNav = 'import';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';


$activeDatabase = getActiveDatabase();

if (!$auth->isLoggedIn()) {
    redirect('/phppgadmin/pages/dashboard.php');
}

$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$success = '';
$queryCount = 0;

// Handle import
if (isPost() && isset($_FILES['sql_file'])) {
    $file = $_FILES['sql_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'File upload failed. Error code: ' . $file['error'];
    } elseif ($file['size'] === 0) {
        $error = 'File is empty.';
    } elseif ($file['size'] > 50 * 1024 * 1024) {
        $error = 'File is too large. Maximum: 50MB.';
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['sql', 'pgsql'])) {
            $error = 'Invalid file type. Only .sql files are allowed.';
        } else {
            try {
                $content = file_get_contents($file['tmp_name']);
                $content = preg_replace('/\/\*.*?\*\//s', '', $content); // Remove block comments
                $content = preg_replace('/--[^\n]*/', '', $content);     // Remove line comments

                // Split by semicolons (simple approach)
                $queries = array_filter(
                    array_map('trim', preg_split('/;\s*$/m', $content)),
                    fn($q) => !empty($q)
                );

                $pdo = $pg->getPdo();
                $pdo->beginTransaction();
                $errors = [];

                foreach ($queries as $query) {
                    if (empty(trim($query))) continue;
                    try {
                        $pdo->exec($query);
                        $queryCount++;
                    } catch (PDOException $e) {
                        $errors[] = "Query failed: " . substr($query, 0, 100) . "... Error: " . $e->getMessage();
                        if (!empty($_POST['stop_on_error'])) {
                            $pdo->rollBack();
                            $error = implode("\n", $errors);
                            break 2; // exit both loops
                        }
                    }
                }

                if (empty($errors) || empty($_POST['stop_on_error'])) {
                    $pdo->commit();
                    $success = "Import completed! Executed $queryCount queries successfully.";
                    if (!empty($errors)) {
                        $success .= " (" . count($errors) . " queries had errors)";
                    }
                }
            } catch (Exception $e) {
                $error = 'Import failed: ' . $e->getMessage();
            }
        }
    }
}

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title">
    <h5 class="mb-0">
        <i class="bi bi-upload me-2"></i>Import
        <?php if ($activeDatabase): ?>
        <small class="text-muted fw-normal">into <?= e($activeDatabase) ?></small>
        <?php endif; ?>
    </h5>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= nl2br(e($error)) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<div class="card mt-3">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>

            <div class="mb-4">
                <h6><i class="bi bi-file-earmark-code me-2"></i>SQL File</h6>
                <input type="file" class="form-control form-control-sm" name="sql_file" accept=".sql,.pgsql" required>
                <small class="text-muted">Maximum file size: 50MB. Only .sql files are supported.</small>
            </div>

            <div class="mb-4">
                <h6><i class="bi bi-gear me-2"></i>Options</h6>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" name="stop_on_error" id="stopOnError" checked>
                    <label class="form-check-label" for="stopOnError">
                        Stop on error (rollback all changes on failure)
                    </label>
                </div>
            </div>

            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <strong>Warning:</strong> Importing SQL files will execute the queries directly on the selected database.
                Make sure you trust the source of the SQL file and have a backup before proceeding.
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-upload me-1"></i> Import
            </button>
        </form>
    </div>
</div>

<!-- Direct SQL Input -->
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="bi bi-terminal me-2"></i>Or paste SQL directly</h6>
    </div>
    <div class="card-body">
        <p class="text-muted small">For pasting SQL directly, use the <a href="/phppgadmin/pages/sql.php">SQL Editor</a>.</p>
    </div>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
