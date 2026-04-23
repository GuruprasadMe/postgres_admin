<?php
$pageTitle = 'Insert / Edit';
$activeNav = 'tables';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

$tableName = $_GET['table'] ?? '';
$activeDatabase = getActiveDatabase();
$activeSchema = getActiveSchema();
$isEdit = isset($_GET['edit']);
$whereClause = $_GET['where'] ?? '';

if (!$tableName || !$activeDatabase || !$auth->isLoggedIn()) {
    redirect('/phppgadmin/pages/tables.php');
}

$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$columns = $pg->getColumns($tableName, $activeSchema);
$error = '';
$success = '';

// Load existing row data for edit
$rowData = null;
if ($isEdit && $whereClause) {
    try {
        $sql = "SELECT * FROM " . $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName)
             . " WHERE $whereClause LIMIT 1";
        $rowData = $pg->fetchOne($sql);
    } catch (Exception $e) {
        $error = 'Could not load row: ' . $e->getMessage();
    }
}

// Handle insert/update
if (isPost()) {
    $action = $_POST['action'] ?? 'insert';
    $values = $_POST['values'] ?? [];
    $nullFields = $_POST['null_fields'] ?? [];

    try {
        $qualifiedTable = $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName);

        if ($action === 'update' && $whereClause) {
            $setParts = [];
            $params = [];
            foreach ($columns as $col) {
                $colName = $col['name'];
                if (in_array($colName, $nullFields)) {
                    $setParts[] = $pg->quoteIdentifier($colName) . " = NULL";
                } elseif (isset($values[$colName])) {
                    $setParts[] = $pg->quoteIdentifier($colName) . " = ?";
                    $params[] = $values[$colName];
                }
            }
            $sql = "UPDATE $qualifiedTable SET " . implode(', ', $setParts) . " WHERE $whereClause";
            $pg->query($sql, $params);
            $success = 'Row updated successfully!';
        } else {
            $colNames = [];
            $placeholders = [];
            $params = [];
            foreach ($columns as $col) {
                $colName = $col['name'];
                // Skip serial/auto-increment columns if not provided
                if (in_array($col['udt_type'], ['serial', 'bigserial', 'smallserial'])
                    && (!isset($values[$colName]) || $values[$colName] === '')) {
                    continue;
                }
                if (in_array($colName, $nullFields)) {
                    $colNames[] = $pg->quoteIdentifier($colName);
                    $placeholders[] = 'NULL';
                } elseif (isset($values[$colName]) && $values[$colName] !== '') {
                    $colNames[] = $pg->quoteIdentifier($colName);
                    $placeholders[] = '?';
                    $params[] = $values[$colName];
                }
            }

            if (!empty($colNames)) {
                $sql = "INSERT INTO $qualifiedTable (" . implode(', ', $colNames) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $pg->query($sql, $params);
                $success = 'Row inserted successfully!';

                if (!empty($_POST['insert_another'])) {
                    // Reset for another insert
                } else {
                    redirect("/phppgadmin/pages/table_browse.php?table=" . urlencode($tableName));
                }
            } else {
                $error = 'No data provided.';
            }
        }
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0">
        <i class="bi bi-<?= $isEdit ? 'pencil' : 'plus-lg' ?> me-2"></i>
        <?= $isEdit ? 'Edit' : 'Insert' ?> - <?= e($tableName) ?>
    </h5>
    <div class="btn-group btn-group-sm">
        <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-eye me-1"></i> Browse
        </a>
        <a href="/phppgadmin/pages/table_structure.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-columns-gap me-1"></i> Structure
        </a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<div class="card mt-3">
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'insert' ?>">

            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                        <tr>
                            <th style="width: 180px;">Column</th>
                            <th style="width: 120px;">Type</th>
                            <th>Value</th>
                            <th style="width: 60px;" class="text-center">NULL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($columns as $col):
                            $colName = $col['name'];
                            $isSerial = in_array($col['udt_type'], ['serial', 'bigserial', 'smallserial']);
                            $currentVal = $rowData[$colName] ?? '';
                            $isNullable = $col['is_nullable'] === 'YES';
                        ?>
                        <tr class="<?= $isSerial ? 'table-light' : '' ?>">
                            <td>
                                <?php if ($col['is_primary_key'] === 'YES'): ?>
                                <i class="bi bi-key-fill text-warning me-1"></i>
                                <?php endif; ?>
                                <strong><?= e($colName) ?></strong>
                                <?php if ($col['is_nullable'] !== 'YES'): ?>
                                <span class="text-danger">*</span>
                                <?php endif; ?>
                            </td>
                            <td><code class="small"><?= e($col['udt_type']) ?><?= $col['max_length'] ? '(' . $col['max_length'] . ')' : '' ?></code></td>
                            <td>
                                <?php if (in_array($col['udt_type'], ['text', 'json', 'jsonb', 'xml'])): ?>
                                <textarea class="form-control form-control-sm font-mono" name="values[<?= e($colName) ?>]"
                                          rows="3" id="field_<?= e($colName) ?>"><?= e((string)$currentVal) ?></textarea>
                                <?php elseif ($col['udt_type'] === 'bool'): ?>
                                <select class="form-select form-select-sm" name="values[<?= e($colName) ?>]" id="field_<?= e($colName) ?>">
                                    <option value="">--</option>
                                    <option value="true" <?= $currentVal === 't' || $currentVal === 'true' ? 'selected' : '' ?>>TRUE</option>
                                    <option value="false" <?= $currentVal === 'f' || $currentVal === 'false' ? 'selected' : '' ?>>FALSE</option>
                                </select>
                                <?php elseif (in_array($col['udt_type'], ['date'])): ?>
                                <input type="date" class="form-control form-control-sm" name="values[<?= e($colName) ?>]"
                                       value="<?= e((string)$currentVal) ?>" id="field_<?= e($colName) ?>">
                                <?php elseif (in_array($col['udt_type'], ['timestamp', 'timestamptz'])): ?>
                                <input type="datetime-local" class="form-control form-control-sm" name="values[<?= e($colName) ?>]"
                                       value="<?= e(str_replace(' ', 'T', substr((string)$currentVal, 0, 19))) ?>" id="field_<?= e($colName) ?>">
                                <?php else: ?>
                                <input type="text" class="form-control form-control-sm font-mono" name="values[<?= e($colName) ?>]"
                                       value="<?= e((string)$currentVal) ?>"
                                       placeholder="<?= $isSerial ? 'Auto-generated' : e($col['default_value'] ?? '') ?>"
                                       id="field_<?= e($colName) ?>">
                                <?php endif; ?>

                                <?php if ($col['default_value']): ?>
                                <small class="text-muted">Default: <?= e($col['default_value']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($isNullable): ?>
                                <input type="checkbox" name="null_fields[]" value="<?= e($colName) ?>"
                                       class="null-checkbox" data-field="field_<?= e($colName) ?>"
                                       <?= ($isEdit && $currentVal === null) ? 'checked' : '' ?>>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-circle me-1"></i> <?= $isEdit ? 'Save Changes' : 'Insert Row' ?>
                </button>
                <?php if (!$isEdit): ?>
                <button type="submit" name="insert_another" value="1" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Insert & Add Another
                </button>
                <?php endif; ?>
                <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-secondary btn-sm">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.null-checkbox').forEach(cb => {
    const field = document.getElementById(cb.dataset.field);
    if (field) {
        cb.addEventListener('change', () => {
            field.disabled = cb.checked;
            if (cb.checked) field.value = '';
        });
        if (cb.checked) field.disabled = true;
    }
});
</script>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
