<?php
$pageTitle = 'Tables';
$activeNav = 'tables';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';


if (!$auth->isLoggedIn()) {
    redirect('/phppgadmin/pages/dashboard.php');
}

// Set active database from query param
if (isset($_GET['db'])) {
    setActiveDatabase($_GET['db']);
}
$activeDatabase = getActiveDatabase();
if (!$activeDatabase) {
    redirect('/phppgadmin/pages/databases.php');
}

// Handle schema selection
if (isset($_GET['schema'])) {
    setActiveSchema($_GET['schema']);
}
$activeSchema = getActiveSchema();

$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect to PostgreSQL server.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$success = '';

// Handle table operations
if (isPost()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'drop_table') {
        $tableName = $_POST['table_name'] ?? '';
        try {
            $pg->query("DROP TABLE " . $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName) . " CASCADE");
            $success = "Table '$tableName' dropped successfully!";
        } catch (PDOException $e) {
            $error = 'Drop failed: ' . $e->getMessage();
        }
    } elseif ($action === 'truncate_table') {
        $tableName = $_POST['table_name'] ?? '';
        try {
            $pg->query("TRUNCATE TABLE " . $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName) . " CASCADE");
            $success = "Table '$tableName' truncated successfully!";
        } catch (PDOException $e) {
            $error = 'Truncate failed: ' . $e->getMessage();
        }
    } elseif ($action === 'create_table') {
        $tableName = trim($_POST['table_name'] ?? '');
        $columns = $_POST['columns'] ?? [];

        if (empty($tableName)) {
            $error = 'Table name is required.';
        } else {
            try {
                $colDefs = [];
                foreach ($columns as $col) {
                    if (empty($col['name'])) continue;
                    $def = $pg->quoteIdentifier($col['name']) . ' ' . $col['type'];
                    if (!empty($col['length'])) $def .= '(' . (int)$col['length'] . ')';
                    if (!empty($col['notnull'])) $def .= ' NOT NULL';
                    if (!empty($col['default'])) $def .= ' DEFAULT ' . $col['default'];
                    if (!empty($col['primary'])) $def .= ' PRIMARY KEY';
                    $colDefs[] = $def;
                }

                if (empty($colDefs)) {
                    $error = 'At least one column is required.';
                } else {
                    $sql = "CREATE TABLE " . $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName)
                         . " (\n" . implode(",\n", $colDefs) . "\n)";
                    $pg->query($sql);
                    $success = "Table '$tableName' created successfully!";
                }
            } catch (PDOException $e) {
                $error = 'Create failed: ' . $e->getMessage();
            }
        }
    }
}

try {
    $schemas = $pg->getSchemas();
    $tables = $pg->getTables($activeSchema);
    $views = $pg->getViews($activeSchema);
    $sequences = $pg->getSequences($activeSchema);
    $functions = $pg->getFunctions($activeSchema);
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
    $tables = [];
    $views = [];
    $schemas = [];
    $sequences = [];
    $functions = [];
}

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0">
        <i class="bi bi-database me-2"></i><?= e($activeDatabase) ?>
    </h5>
    <div class="d-flex gap-2 align-items-center">
        <!-- Schema Selector -->
        <select class="form-select form-select-sm" style="width: auto;"
                onchange="location.href='?db=<?= urlencode($activeDatabase) ?>&schema='+this.value">
            <?php foreach ($schemas as $s): ?>
            <option value="<?= e($s['schema_name']) ?>" <?= $s['schema_name'] === $activeSchema ? 'selected' : '' ?>>
                <?= e($s['schema_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#createTableForm">
            <i class="bi bi-plus-circle me-1"></i> Create Table
        </button>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<!-- Create Table Form -->
<div class="collapse mt-3" id="createTableForm">
    <div class="card">
        <div class="card-header bg-light">
            <h6 class="mb-0">Create New Table</h6>
        </div>
        <div class="card-body">
            <form method="POST" id="createTableFormEl">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_table">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Table Name *</label>
                    <input type="text" class="form-control form-control-sm" name="table_name" required style="max-width: 300px;">
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered" id="columnsTable">
                        <thead>
                            <tr>
                                <th>Column Name</th>
                                <th>Type</th>
                                <th>Length</th>
                                <th>Not Null</th>
                                <th>Default</th>
                                <th>Primary Key</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><input type="text" class="form-control form-control-sm" name="columns[0][name]" value="id"></td>
                                <td>
                                    <select class="form-select form-select-sm" name="columns[0][type]">
                                        <option value="SERIAL" selected>SERIAL</option>
                                        <option value="BIGSERIAL">BIGSERIAL</option>
                                        <option value="INTEGER">INTEGER</option>
                                        <option value="BIGINT">BIGINT</option>
                                        <option value="SMALLINT">SMALLINT</option>
                                        <option value="VARCHAR">VARCHAR</option>
                                        <option value="TEXT">TEXT</option>
                                        <option value="BOOLEAN">BOOLEAN</option>
                                        <option value="DATE">DATE</option>
                                        <option value="TIMESTAMP">TIMESTAMP</option>
                                        <option value="TIMESTAMPTZ">TIMESTAMPTZ</option>
                                        <option value="NUMERIC">NUMERIC</option>
                                        <option value="REAL">REAL</option>
                                        <option value="DOUBLE PRECISION">DOUBLE PRECISION</option>
                                        <option value="UUID">UUID</option>
                                        <option value="JSON">JSON</option>
                                        <option value="JSONB">JSONB</option>
                                        <option value="BYTEA">BYTEA</option>
                                        <option value="INET">INET</option>
                                        <option value="CIDR">CIDR</option>
                                        <option value="MACADDR">MACADDR</option>
                                    </select>
                                </td>
                                <td><input type="number" class="form-control form-control-sm" name="columns[0][length]" style="width: 80px;"></td>
                                <td class="text-center"><input type="checkbox" name="columns[0][notnull]" checked></td>
                                <td><input type="text" class="form-control form-control-sm" name="columns[0][default]" style="width: 120px;"></td>
                                <td class="text-center"><input type="checkbox" name="columns[0][primary]" checked></td>
                                <td><button type="button" class="btn btn-outline-danger btn-xs remove-column"><i class="bi bi-x"></i></button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="addColumn">
                    <i class="bi bi-plus me-1"></i> Add Column
                </button>
                <button type="submit" class="btn btn-primary btn-sm ms-2">
                    <i class="bi bi-check-circle me-1"></i> Create Table
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Navigation Tabs -->
<ul class="nav nav-tabs mt-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#tab-tables">
            <i class="bi bi-table me-1"></i> Tables <span class="badge bg-secondary"><?= count($tables) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tab-views">
            <i class="bi bi-eye me-1"></i> Views <span class="badge bg-secondary"><?= count($views) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tab-sequences">
            <i class="bi bi-sort-numeric-down me-1"></i> Sequences <span class="badge bg-secondary"><?= count($sequences) ?></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#tab-functions">
            <i class="bi bi-braces me-1"></i> Functions <span class="badge bg-secondary"><?= count($functions) ?></span>
        </a>
    </li>
</ul>

<div class="tab-content">
    <!-- Tables Tab -->
    <div class="tab-pane fade show active" id="tab-tables">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-body p-0">
                <?php if (empty($tables)): ?>
                <div class="text-center py-4 text-muted">No tables in schema "<?= e($activeSchema) ?>"</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0 data-table">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAllTables"></th>
                                <th>Table</th>
                                <th class="text-end">Rows (est.)</th>
                                <th class="text-end">Size</th>
                                <th>Comment</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tables as $table): ?>
                            <tr>
                                <td><input type="checkbox" class="table-checkbox" value="<?= e($table['name']) ?>"></td>
                                <td>
                                    <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($table['name']) ?>" class="fw-semibold">
                                        <i class="bi bi-table me-1"></i><?= e($table['name']) ?>
                                    </a>
                                </td>
                                <td class="text-end"><?= number_format($table['row_estimate']) ?></td>
                                <td class="text-end"><?= formatBytes($table['size_bytes']) ?></td>
                                <td class="small text-muted"><?= e(truncateText($table['comment'] ?? '', 50)) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($table['name']) ?>"
                                       class="btn btn-outline-primary btn-xs" title="Browse">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="/phppgadmin/pages/table_structure.php?table=<?= urlencode($table['name']) ?>"
                                       class="btn btn-outline-info btn-xs" title="Structure">
                                        <i class="bi bi-columns-gap"></i>
                                    </a>
                                    <a href="/phppgadmin/pages/sql.php?table=<?= urlencode($table['name']) ?>"
                                       class="btn btn-outline-success btn-xs" title="SQL">
                                        <i class="bi bi-terminal"></i>
                                    </a>
                                    <a href="/phppgadmin/pages/table_search.php?table=<?= urlencode($table['name']) ?>"
                                       class="btn btn-outline-warning btn-xs" title="Search">
                                        <i class="bi bi-search"></i>
                                    </a>
                                    <a href="/phppgadmin/pages/table_insert.php?table=<?= urlencode($table['name']) ?>"
                                       class="btn btn-outline-secondary btn-xs" title="Insert">
                                        <i class="bi bi-plus-lg"></i>
                                    </a>
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('TRUNCATE table <?= e($table['name']) ?>? This removes all data!')">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="truncate_table">
                                        <input type="hidden" name="table_name" value="<?= e($table['name']) ?>">
                                        <button class="btn btn-outline-warning btn-xs" title="Truncate"><i class="bi bi-eraser"></i></button>
                                    </form>
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('DROP table <?= e($table['name']) ?>? This cannot be undone!')">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="drop_table">
                                        <input type="hidden" name="table_name" value="<?= e($table['name']) ?>">
                                        <button class="btn btn-outline-danger btn-xs" title="Drop"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Views Tab -->
    <div class="tab-pane fade" id="tab-views">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-body p-0">
                <?php if (empty($views)): ?>
                <div class="text-center py-4 text-muted">No views in schema "<?= e($activeSchema) ?>"</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0 data-table">
                        <thead><tr><th>View</th><th>Owner</th><th>Comment</th></tr></thead>
                        <tbody>
                            <?php foreach ($views as $view): ?>
                            <tr>
                                <td><i class="bi bi-eye me-1"></i><?= e($view['name']) ?></td>
                                <td><?= e($view['owner']) ?></td>
                                <td class="small text-muted"><?= e($view['comment'] ?? '') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sequences Tab -->
    <div class="tab-pane fade" id="tab-sequences">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-body p-0">
                <?php if (empty($sequences)): ?>
                <div class="text-center py-4 text-muted">No sequences in schema "<?= e($activeSchema) ?>"</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0 data-table">
                        <thead><tr><th>Sequence</th><th>Type</th><th>Start</th><th>Min</th><th>Max</th><th>Increment</th></tr></thead>
                        <tbody>
                            <?php foreach ($sequences as $seq): ?>
                            <tr>
                                <td><i class="bi bi-sort-numeric-down me-1"></i><?= e($seq['name']) ?></td>
                                <td><?= e($seq['data_type']) ?></td>
                                <td><?= e($seq['start_value']) ?></td>
                                <td><?= e($seq['minimum_value']) ?></td>
                                <td><?= e($seq['maximum_value']) ?></td>
                                <td><?= e($seq['increment']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Functions Tab -->
    <div class="tab-pane fade" id="tab-functions">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-body p-0">
                <?php if (empty($functions)): ?>
                <div class="text-center py-4 text-muted">No functions in schema "<?= e($activeSchema) ?>"</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0 data-table">
                        <thead><tr><th>Name</th><th>Kind</th><th>Arguments</th><th>Returns</th></tr></thead>
                        <tbody>
                            <?php foreach ($functions as $fn): ?>
                            <tr>
                                <td><i class="bi bi-braces me-1"></i><?= e($fn['name']) ?></td>
                                <td><span class="badge bg-info"><?= e($fn['kind']) ?></span></td>
                                <td class="small"><?= e(truncateText($fn['arguments'], 80)) ?></td>
                                <td class="small"><?= e($fn['return_type']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
