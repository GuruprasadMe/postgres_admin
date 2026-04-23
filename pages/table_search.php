<?php
$pageTitle = 'Search';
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

$columns = $pg->getColumns($tableName, $activeSchema);
$results = null;
$searchSql = '';
$error = '';
$totalFound = 0;

$operators = ['=', '!=', '>', '<', '>=', '<=', 'LIKE', 'NOT LIKE', 'ILIKE', 'IN', 'NOT IN', 'IS NULL', 'IS NOT NULL', 'BETWEEN'];

// Handle search
if (isPost()) {
    $searchCols = $_POST['search'] ?? [];
    $qualifiedTable = $pg->quoteIdentifier($activeSchema) . "." . $pg->quoteIdentifier($tableName);
    $conditions = [];
    $params = [];

    foreach ($searchCols as $colName => $search) {
        $operator = $search['operator'] ?? '=';
        $value = $search['value'] ?? '';

        if (empty($operator) || ($value === '' && !in_array($operator, ['IS NULL', 'IS NOT NULL']))) {
            continue;
        }

        $quotedCol = $pg->quoteIdentifier($colName);

        if ($operator === 'IS NULL') {
            $conditions[] = "$quotedCol IS NULL";
        } elseif ($operator === 'IS NOT NULL') {
            $conditions[] = "$quotedCol IS NOT NULL";
        } elseif ($operator === 'IN' || $operator === 'NOT IN') {
            $vals = array_map('trim', explode(',', $value));
            $placeholders = implode(',', array_fill(0, count($vals), '?'));
            $conditions[] = "$quotedCol $operator ($placeholders)";
            $params = array_merge($params, $vals);
        } elseif ($operator === 'BETWEEN') {
            $parts = array_map('trim', explode(',', $value));
            if (count($parts) === 2) {
                $conditions[] = "$quotedCol BETWEEN ? AND ?";
                $params[] = $parts[0];
                $params[] = $parts[1];
            }
        } else {
            $conditions[] = "$quotedCol $operator ?";
            $params[] = $value;
        }
    }

    if (!empty($conditions)) {
        try {
            $whereClause = implode(' AND ', $conditions);
            $searchSql = "SELECT * FROM $qualifiedTable WHERE $whereClause";

            // Count total
            $countSql = "SELECT COUNT(*) AS cnt FROM $qualifiedTable WHERE $whereClause";
            $totalFound = (int) $pg->fetchColumn($countSql, $params);

            // Fetch with limit
            $page = max(1, (int) ($_POST['page'] ?? 1));
            $perPage = getRowsPerPage();
            $offset = ($page - 1) * $perPage;

            $results = $pg->fetchAll($searchSql . " LIMIT $perPage OFFSET $offset", $params);
        } catch (PDOException $e) {
            $error = $e->getMessage();
        }
    }
}

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0">
        <i class="bi bi-search me-2"></i>Search - <?= e($tableName) ?>
    </h5>
    <div class="btn-group btn-group-sm">
        <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-eye me-1"></i> Browse
        </a>
        <a href="/phppgadmin/pages/table_structure.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-columns-gap me-1"></i> Structure
        </a>
        <a href="/phppgadmin/pages/table_search.php?table=<?= urlencode($tableName) ?>" class="btn btn-primary active">
            <i class="bi bi-search me-1"></i> Search
        </a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>

<!-- Search Form -->
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0">Search Criteria</h6>
    </div>
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Column</th>
                            <th>Type</th>
                            <th>Operator</th>
                            <th>Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($columns as $col): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($col['name']) ?></td>
                            <td><code class="small"><?= e($col['udt_type']) ?></code></td>
                            <td>
                                <select class="form-select form-select-sm" name="search[<?= e($col['name']) ?>][operator]" style="width: 130px;">
                                    <option value="">--</option>
                                    <?php foreach ($operators as $op): ?>
                                    <option value="<?= e($op) ?>"
                                        <?= ($_POST['search'][$col['name']]['operator'] ?? '') === $op ? 'selected' : '' ?>>
                                        <?= e($op) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm font-mono"
                                       name="search[<?= e($col['name']) ?>][value]"
                                       value="<?= e($_POST['search'][$col['name']]['value'] ?? '') ?>"
                                       placeholder="<?= in_array($col['udt_type'], ['int4', 'int8', 'int2', 'float4', 'float8', 'numeric']) ? 'number' : 'text' ?>">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i> Search
                </button>
                <a href="?table=<?= urlencode($tableName) ?>" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($results !== null): ?>
<!-- Results -->
<div class="card mt-3">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Results: <?= number_format($totalFound) ?> rows found</h6>
        <?php if ($searchSql): ?>
        <code class="small text-muted"><?= e(truncateText($searchSql, 120)) ?></code>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($results)): ?>
        <div class="text-center py-4 text-muted">No matching rows found.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm table-bordered mb-0 data-table font-mono">
                <thead>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                        <th><?= e($col['name']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                        <td class="<?= $row[$col['name']] === null ? 'text-muted fst-italic' : '' ?>">
                            <?= $row[$col['name']] === null ? '<em>NULL</em>' : e(truncateText((string)$row[$col['name']], MAX_TEXT_LENGTH)) ?>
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
<?php endif; ?>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
