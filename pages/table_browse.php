<?php
$pageTitle = 'Browse Table';
$activeNav = 'tables';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

$tableName = $_GET['table'] ?? '';
$activeDatabase = getActiveDatabase();
$activeSchema = getActiveSchema();

if (!$tableName || !$activeDatabase || !$auth->isLoggedIn()) {
    redirect('/phppgadmin/pages/tables.php');
}

$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect to PostgreSQL server.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$success = '';

// Handle row operations
if (isPost()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete_row') {
        $conditions = $_POST['pk_conditions'] ?? '';
        if ($conditions) {
            try {
                $sql = "DELETE FROM " . $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName)
                     . " WHERE " . $conditions;
                $pg->query($sql);
                $success = 'Row deleted successfully!';
            } catch (PDOException $e) {
                $error = 'Delete failed: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'edit_row') {
        $updates = $_POST['updates'] ?? [];
        $conditions = $_POST['pk_conditions'] ?? '';
        if (!empty($updates) && $conditions) {
            try {
                $setParts = [];
                $params = [];
                foreach ($updates as $col => $val) {
                    $setParts[] = $pg->quoteIdentifier($col) . " = ?";
                    $params[] = $val === '' ? null : $val;
                }
                $sql = "UPDATE " . $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName)
                     . " SET " . implode(', ', $setParts)
                     . " WHERE " . $conditions;
                $pg->query($sql, $params);
                $success = 'Row updated successfully!';
            } catch (PDOException $e) {
                $error = 'Update failed: ' . $e->getMessage();
            }
        }
    }
}

// Get columns
$columns = $pg->getColumns($tableName, $activeSchema);
$primaryKeys = array_column(array_filter($columns, fn($c) => $c['is_primary_key'] === 'YES'), 'name');

// Pagination
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = getRowsPerPage();
$sortCol = $_GET['sort'] ?? '';
$sortDir = strtoupper($_GET['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

$qualifiedTable = $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName);

// Get total count
$totalRows = $pg->getTableRowCount($tableName, $activeSchema);
$pagination = paginate($totalRows, $page, $perPage);

// Build query
$sql = "SELECT * FROM $qualifiedTable";
if ($sortCol && in_array($sortCol, array_column($columns, 'name'))) {
    $sql .= " ORDER BY " . $pg->quoteIdentifier($sortCol) . " $sortDir";
}
$sql .= " LIMIT $perPage OFFSET {$pagination['offset']}";

try {
    $rows = $pg->fetchAll($sql);
} catch (Exception $e) {
    $error = $e->getMessage();
    $rows = [];
}

$baseUrl = "?table=" . urlencode($tableName);

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0">
        <i class="bi bi-table me-2"></i><?= e($tableName) ?>
        <small class="text-muted fw-normal">(<?= number_format($totalRows) ?> rows)</small>
    </h5>
    <div class="btn-group btn-group-sm">
        <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($tableName) ?>" class="btn btn-primary active">
            <i class="bi bi-eye me-1"></i> Browse
        </a>
        <a href="/phppgadmin/pages/table_structure.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-columns-gap me-1"></i> Structure
        </a>
        <a href="/phppgadmin/pages/sql.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-terminal me-1"></i> SQL
        </a>
        <a href="/phppgadmin/pages/table_search.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-search me-1"></i> Search
        </a>
        <a href="/phppgadmin/pages/table_insert.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-plus-lg me-1"></i> Insert
        </a>
        <a href="/phppgadmin/pages/export.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-download me-1"></i> Export
        </a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<!-- Pagination top -->
<div class="d-flex justify-content-between align-items-center mt-3">
    <div class="small text-muted">
        Showing <?= $pagination['offset'] + 1 ?>-<?= min($pagination['offset'] + $perPage, $totalRows) ?>
        of <?= number_format($totalRows) ?> rows
    </div>
    <?= renderPagination($pagination, $baseUrl . ($sortCol ? "&sort=" . urlencode($sortCol) . "&dir=$sortDir" : '')) ?>
</div>

<!-- Data Table -->
<div class="card mt-2">
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
        <div class="text-center py-4 text-muted">
            <i class="bi bi-inbox display-6"></i>
            <p class="mt-2">No data found</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm table-bordered mb-0 data-table font-mono">
                <thead class="sticky-top">
                    <tr>
                        <th class="text-center" style="width: 60px;">Actions</th>
                        <?php foreach ($columns as $col): ?>
                        <th class="<?= $col['is_primary_key'] === 'YES' ? 'bg-warning-subtle' : '' ?>">
                            <a href="<?= e($baseUrl) ?>&sort=<?= urlencode($col['name']) ?>&dir=<?= ($sortCol === $col['name'] && $sortDir === 'ASC') ? 'DESC' : 'ASC' ?>"
                               class="text-decoration-none text-dark d-flex align-items-center">
                                <?php if ($col['is_primary_key'] === 'YES'): ?>
                                <i class="bi bi-key-fill text-warning me-1" title="Primary Key"></i>
                                <?php endif; ?>
                                <?= e($col['name']) ?>
                                <?php if ($sortCol === $col['name']): ?>
                                <i class="bi bi-arrow-<?= $sortDir === 'ASC' ? 'up' : 'down' ?> ms-1"></i>
                                <?php endif; ?>
                            </a>
                            <small class="d-block text-muted fw-normal"><?= e($col['udt_type']) ?></small>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row):
                        // Build PK conditions for this row
                        $pkConds = [];
                        if (!empty($primaryKeys)) {
                            foreach ($primaryKeys as $pk) {
                                $val = $row[$pk] ?? '';
                                $pkConds[] = $pg->quoteIdentifier($pk) . " = " . $pg->getPdo()->quote($val);
                            }
                        }
                        $pkCondStr = implode(' AND ', $pkConds);
                    ?>
                    <tr>
                        <td class="text-center text-nowrap">
                            <?php if (!empty($primaryKeys)): ?>
                            <a href="/phppgadmin/pages/table_insert.php?table=<?= urlencode($tableName) ?>&edit=1&where=<?= urlencode($pkCondStr) ?>"
                               class="btn btn-outline-primary btn-xs" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this row?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_row">
                                <input type="hidden" name="pk_conditions" value="<?= e($pkCondStr) ?>">
                                <button class="btn btn-outline-danger btn-xs" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <?php foreach ($columns as $col): ?>
                        <td class="<?= $row[$col['name']] === null ? 'text-muted fst-italic' : '' ?>">
                            <?php
                            $val = $row[$col['name']];
                            if ($val === null) {
                                echo '<em>NULL</em>';
                            } else {
                                echo e(truncateText((string) $val, MAX_TEXT_LENGTH));
                            }
                            ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pagination bottom -->
<div class="d-flex justify-content-end mt-2">
    <?= renderPagination($pagination, $baseUrl . ($sortCol ? "&sort=" . urlencode($sortCol) . "&dir=$sortDir" : '')) ?>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
