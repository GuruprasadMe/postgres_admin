<?php
$pageTitle = 'Export';
$activeNav = 'export';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';


$activeDatabase = getActiveDatabase();
$activeSchema = getActiveSchema();

if (!$auth->isLoggedIn()) {
    redirect('/phppgadmin/pages/dashboard.php');
}

$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$tableName = $_GET['table'] ?? '';
$error = '';

// Handle export
if (isPost()) {
    $exportFormat = $_POST['format'] ?? 'sql';
    $exportTables = $_POST['tables'] ?? [];
    $includeStructure = !empty($_POST['include_structure']);
    $includeData = !empty($_POST['include_data']);

    if (empty($exportTables)) {
        $error = 'Please select at least one table.';
    } else {
        try {
            $output = '';
            $filename = ($activeDatabase ?? 'export') . '_' . date('Y-m-d_His');

            if ($exportFormat === 'sql') {
                $output .= "-- PgsqlMyAdmin SQL Export\n";
                $output .= "-- Database: " . ($activeDatabase ?? 'unknown') . "\n";
                $output .= "-- Date: " . date('Y-m-d H:i:s') . "\n";
                $output .= "-- Server: PostgreSQL\n\n";
                $output .= "SET client_encoding = 'UTF8';\n";
                $output .= "SET standard_conforming_strings = on;\n\n";

                foreach ($exportTables as $tbl) {
                    $qualifiedTable = $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tbl);

                    if ($includeStructure) {
                        // Get CREATE TABLE statement
                        $cols = $pg->getColumns($tbl, $activeSchema);
                        $output .= "-- Table: $tbl\n";
                        $output .= "DROP TABLE IF EXISTS $qualifiedTable CASCADE;\n";
                        $output .= "CREATE TABLE $qualifiedTable (\n";

                        $colDefs = [];
                        foreach ($cols as $col) {
                            $def = "    " . $pg->quoteIdentifier($col['name']) . " " . $col['udt_type'];
                            if ($col['max_length']) $def .= "(" . $col['max_length'] . ")";
                            if ($col['is_nullable'] === 'NO') $def .= " NOT NULL";
                            if ($col['default_value']) $def .= " DEFAULT " . $col['default_value'];
                            $colDefs[] = $def;
                        }

                        // Add primary key constraint
                        $pks = array_filter($cols, fn($c) => $c['is_primary_key'] === 'YES');
                        if (!empty($pks)) {
                            $pkNames = array_map(fn($c) => $pg->quoteIdentifier($c['name']), $pks);
                            $colDefs[] = "    PRIMARY KEY (" . implode(', ', $pkNames) . ")";
                        }

                        $output .= implode(",\n", $colDefs) . "\n);\n\n";
                    }

                    if ($includeData) {
                        $rows = $pg->fetchAll("SELECT * FROM $qualifiedTable");
                        if (!empty($rows)) {
                            $output .= "-- Data for table: $tbl\n";
                            foreach ($rows as $row) {
                                $values = [];
                                foreach ($row as $val) {
                                    if ($val === null) {
                                        $values[] = 'NULL';
                                    } else {
                                        $values[] = $pg->getPdo()->quote($val);
                                    }
                                }
                                $colNames = array_map(fn($k) => $pg->quoteIdentifier($k), array_keys($row));
                                $output .= "INSERT INTO $qualifiedTable (" . implode(', ', $colNames) . ") VALUES (" . implode(', ', $values) . ");\n";
                            }
                            $output .= "\n";
                        }
                    }
                }

                $filename .= '.sql';
                header('Content-Type: application/sql');
            } else {
                // CSV export (single table only)
                $tbl = $exportTables[0];
                $qualifiedTable = $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tbl);
                $rows = $pg->fetchAll("SELECT * FROM $qualifiedTable");

                if (!empty($rows)) {
                    $output = implode(',', array_map(fn($k) => '"' . str_replace('"', '""', $k) . '"', array_keys($rows[0]))) . "\n";
                    foreach ($rows as $row) {
                        $vals = array_map(function($v) {
                            if ($v === null) return '';
                            return '"' . str_replace('"', '""', $v) . '"';
                        }, $row);
                        $output .= implode(',', $vals) . "\n";
                    }
                }

                $filename = $tbl . '_' . date('Y-m-d_His') . '.csv';
                header('Content-Type: text/csv');
            }

            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($output));
            echo $output;
            exit;
        } catch (PDOException $e) {
            $error = 'Export failed: ' . $e->getMessage();
        }
    }
}

// Get tables
try {
    $tables = $pg->getTables($activeSchema);
} catch (Exception $e) {
    $tables = [];
    $error = $e->getMessage();
}

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title">
    <h5 class="mb-0"><i class="bi bi-download me-2"></i>Export</h5>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>

<div class="card mt-3">
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>

            <!-- Table Selection -->
            <div class="mb-4">
                <h6><i class="bi bi-table me-2"></i>Tables to Export</h6>
                <div class="mb-2">
                    <button type="button" class="btn btn-outline-secondary btn-xs" id="selectAllExport">Select All</button>
                    <button type="button" class="btn btn-outline-secondary btn-xs" id="deselectAllExport">Deselect All</button>
                </div>
                <div class="row g-2">
                    <?php foreach ($tables as $tbl): ?>
                    <div class="col-md-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input export-table-cb" name="tables[]"
                                   value="<?= e($tbl['name']) ?>" id="exp_<?= e($tbl['name']) ?>"
                                   <?= ($tableName === $tbl['name'] || !$tableName) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="exp_<?= e($tbl['name']) ?>">
                                <?= e($tbl['name']) ?>
                                <small class="text-muted">(~<?= number_format($tbl['row_estimate']) ?>)</small>
                            </label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Options -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <h6><i class="bi bi-gear me-2"></i>Format</h6>
                    <div class="form-check">
                        <input type="radio" class="form-check-input" name="format" value="sql" id="fmt_sql" checked>
                        <label class="form-check-label" for="fmt_sql">SQL</label>
                    </div>
                    <div class="form-check">
                        <input type="radio" class="form-check-input" name="format" value="csv" id="fmt_csv">
                        <label class="form-check-label" for="fmt_csv">CSV (single table)</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <h6><i class="bi bi-sliders me-2"></i>Include</h6>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="include_structure" id="inc_struct" checked>
                        <label class="form-check-label" for="inc_struct">Table Structure</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="include_data" id="inc_data" checked>
                        <label class="form-check-label" for="inc_data">Table Data</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-download me-1"></i> Export
            </button>
        </form>
    </div>
</div>

<script>
document.getElementById('selectAllExport')?.addEventListener('click', () => {
    document.querySelectorAll('.export-table-cb').forEach(cb => cb.checked = true);
});
document.getElementById('deselectAllExport')?.addEventListener('click', () => {
    document.querySelectorAll('.export-table-cb').forEach(cb => cb.checked = false);
});
</script>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
