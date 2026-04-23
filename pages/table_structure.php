<?php
$pageTitle = 'Table Structure';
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
    flash('danger', 'Could not connect.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$success = '';

// Handle structure modifications
if (isPost()) {
    $action = $_POST['action'] ?? '';
    $qualifiedTable = $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName);

    try {
        if ($action === 'add_column') {
            $colName = trim($_POST['col_name'] ?? '');
            $colType = $_POST['col_type'] ?? 'VARCHAR';
            $colLength = (int) ($_POST['col_length'] ?? 0);
            $colNotNull = !empty($_POST['col_notnull']);
            $colDefault = trim($_POST['col_default'] ?? '');

            $sql = "ALTER TABLE $qualifiedTable ADD COLUMN " . $pg->quoteIdentifier($colName) . " $colType";
            if ($colLength > 0) $sql .= "($colLength)";
            if ($colNotNull) $sql .= " NOT NULL";
            if ($colDefault !== '') $sql .= " DEFAULT $colDefault";

            $pg->query($sql);
            $success = "Column '$colName' added successfully!";
        } elseif ($action === 'drop_column') {
            $colName = $_POST['col_name'] ?? '';
            $pg->query("ALTER TABLE $qualifiedTable DROP COLUMN " . $pg->quoteIdentifier($colName) . " CASCADE");
            $success = "Column '$colName' dropped!";
        } elseif ($action === 'rename_column') {
            $oldName = $_POST['old_name'] ?? '';
            $newName = trim($_POST['new_name'] ?? '');
            $pg->query("ALTER TABLE $qualifiedTable RENAME COLUMN " . $pg->quoteIdentifier($oldName) . " TO " . $pg->quoteIdentifier($newName));
            $success = "Column renamed to '$newName'!";
        } elseif ($action === 'add_index') {
            $indexName = trim($_POST['index_name'] ?? '');
            $indexCols = $_POST['index_columns'] ?? '';
            $isUnique = !empty($_POST['is_unique']);

            $sql = "CREATE " . ($isUnique ? "UNIQUE " : "") . "INDEX " . $pg->quoteIdentifier($indexName)
                 . " ON $qualifiedTable ($indexCols)";
            $pg->query($sql);
            $success = "Index '$indexName' created!";
        } elseif ($action === 'drop_index') {
            $indexName = $_POST['index_name'] ?? '';
            $pg->query("DROP INDEX " . $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($indexName));
            $success = "Index '$indexName' dropped!";
        }
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

$columns = $pg->getColumns($tableName, $activeSchema);
$indexes = $pg->getIndexes($tableName, $activeSchema);
$constraints = $pg->getConstraints($tableName, $activeSchema);

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0">
        <i class="bi bi-columns-gap me-2"></i><?= e($tableName) ?> - Structure
    </h5>
    <div class="btn-group btn-group-sm">
        <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-eye me-1"></i> Browse
        </a>
        <a href="/phppgadmin/pages/table_structure.php?table=<?= urlencode($tableName) ?>" class="btn btn-primary active">
            <i class="bi bi-columns-gap me-1"></i> Structure
        </a>
        <a href="/phppgadmin/pages/sql.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-terminal me-1"></i> SQL
        </a>
        <a href="/phppgadmin/pages/table_insert.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-plus-lg me-1"></i> Insert
        </a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<!-- Columns -->
<div class="card mt-3">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-columns me-2"></i>Columns</h6>
        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addColumnForm">
            <i class="bi bi-plus me-1"></i> Add Column
        </button>
    </div>

    <!-- Add Column Form -->
    <div class="collapse" id="addColumnForm">
        <div class="card-body border-bottom bg-light">
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_column">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small">Name</label>
                        <input type="text" class="form-control form-control-sm" name="col_name" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Type</label>
                        <select class="form-select form-select-sm" name="col_type">
                            <?php foreach (['VARCHAR','TEXT','INTEGER','BIGINT','SMALLINT','SERIAL','BIGSERIAL','BOOLEAN','DATE','TIMESTAMP','TIMESTAMPTZ','NUMERIC','REAL','DOUBLE PRECISION','UUID','JSON','JSONB','BYTEA'] as $t): ?>
                            <option><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small">Length</label>
                        <input type="number" class="form-control form-control-sm" name="col_length">
                    </div>
                    <div class="col-md-1 text-center">
                        <label class="form-label small">Not Null</label>
                        <div><input type="checkbox" name="col_notnull"></div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Default</label>
                        <input type="text" class="form-control form-control-sm" name="col_default">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Add</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Length</th>
                        <th>Nullable</th>
                        <th>Default</th>
                        <th>Key</th>
                        <th>Comment</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($columns as $col): ?>
                    <tr>
                        <td class="text-muted"><?= $col['ordinal_position'] ?></td>
                        <td class="fw-semibold">
                            <?php if ($col['is_primary_key'] === 'YES'): ?>
                            <i class="bi bi-key-fill text-warning me-1"></i>
                            <?php endif; ?>
                            <?= e($col['name']) ?>
                        </td>
                        <td><code><?= e($col['udt_type']) ?></code></td>
                        <td><?= $col['max_length'] ? e($col['max_length']) : ($col['numeric_precision'] ? e($col['numeric_precision']) . ',' . e($col['numeric_scale']) : '-') ?></td>
                        <td>
                            <?php if ($col['is_nullable'] === 'YES'): ?>
                            <span class="badge bg-secondary">NULL</span>
                            <?php else: ?>
                            <span class="badge bg-danger">NOT NULL</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><code><?= e($col['default_value'] ?? '-') ?></code></td>
                        <td>
                            <?php if ($col['is_primary_key'] === 'YES'): ?>
                            <span class="badge bg-warning text-dark">PK</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= e($col['comment'] ?? '') ?></td>
                        <td class="text-end text-nowrap">
                            <form method="POST" class="d-inline"
                                  onsubmit="return confirm('Drop column <?= e($col['name']) ?>?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="drop_column">
                                <input type="hidden" name="col_name" value="<?= e($col['name']) ?>">
                                <button class="btn btn-outline-danger btn-xs"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Indexes -->
<div class="card mt-3">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-lightning me-2"></i>Indexes</h6>
        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addIndexForm">
            <i class="bi bi-plus me-1"></i> Add Index
        </button>
    </div>

    <div class="collapse" id="addIndexForm">
        <div class="card-body border-bottom bg-light">
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_index">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small">Index Name</label>
                        <input type="text" class="form-control form-control-sm" name="index_name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Columns (comma-separated)</label>
                        <input type="text" class="form-control form-control-sm" name="index_columns" required
                               placeholder="col1, col2">
                    </div>
                    <div class="col-md-2 text-center">
                        <label class="form-label small">Unique</label>
                        <div><input type="checkbox" name="is_unique"></div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Create</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 data-table">
                <thead><tr><th>Name</th><th>Columns</th><th>Type</th><th>Unique</th><th>Primary</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($indexes as $idx): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($idx['index_name']) ?></td>
                        <td><?= e($idx['columns']) ?></td>
                        <td><span class="badge bg-info"><?= e($idx['index_type']) ?></span></td>
                        <td><?= $idx['is_unique'] ? '<i class="bi bi-check-circle text-success"></i>' : '-' ?></td>
                        <td><?= $idx['is_primary'] ? '<i class="bi bi-key-fill text-warning"></i>' : '-' ?></td>
                        <td class="text-end">
                            <?php if (!$idx['is_primary']): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Drop index?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="drop_index">
                                <input type="hidden" name="index_name" value="<?= e($idx['index_name']) ?>">
                                <button class="btn btn-outline-danger btn-xs"><i class="bi bi-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Constraints -->
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="bi bi-link-45deg me-2"></i>Constraints</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 data-table">
                <thead><tr><th>Name</th><th>Type</th><th>Columns</th><th>References</th></tr></thead>
                <tbody>
                    <?php if (empty($constraints)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">No constraints</td></tr>
                    <?php else: ?>
                    <?php foreach ($constraints as $con): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($con['constraint_name']) ?></td>
                        <td>
                            <span class="badge bg-<?= match($con['constraint_type']) {
                                'PRIMARY KEY' => 'warning text-dark',
                                'FOREIGN KEY' => 'info',
                                'UNIQUE' => 'success',
                                'CHECK' => 'secondary',
                                default => 'dark'
                            } ?>"><?= e($con['constraint_type']) ?></span>
                        </td>
                        <td><?= e($con['columns']) ?></td>
                        <td>
                            <?php if ($con['constraint_type'] === 'FOREIGN KEY'): ?>
                            <?= e($con['foreign_schema']) ?>.<?= e($con['foreign_table']) ?>(<?= e($con['foreign_column']) ?>)
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
