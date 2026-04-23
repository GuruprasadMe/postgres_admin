<?php
$pageTitle = 'SQL Editor';
$activeNav = 'sql';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

$activeDatabase = getActiveDatabase();


if (!$auth->isLoggedIn()) {
    redirect('/phppgadmin/pages/dashboard.php');
}

// Switch database if specified
if (isset($_GET['db'])) {
    setActiveDatabase($_GET['db']);
    $activeDatabase = $_GET['db'];
}

$tableName = $_GET['table'] ?? '';
$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$results = null;
$affectedRows = 0;
$executionTime = 0;
$queryText = '';

// Pre-fill SQL for table
if ($tableName) {
    $queryText = "SELECT * FROM " . $pg->quoteIdentifier(getActiveSchema()) . "." . $pg->quoteIdentifier($tableName) . " LIMIT 100;";
}

// Execute query
if (isPost()) {
    $queryText = trim($_POST['sql_query'] ?? '');
    if (!empty($queryText)) {
        $startTime = microtime(true);
        try {
            $stmt = $pg->query($queryText);
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);

            // Check if it's a SELECT/SHOW/EXPLAIN query
            $isSelect = preg_match('/^\s*(SELECT|SHOW|EXPLAIN|DESCRIBE|WITH|TABLE)\b/i', $queryText);

            if ($isSelect) {
                $results = $stmt->fetchAll();
                $affectedRows = count($results);
            } else {
                $affectedRows = $stmt->rowCount();
                $results = []; // empty but not null to distinguish from no-query state
            }

            // Query executed successfully
        } catch (PDOException $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $error = $e->getMessage();

            // Query failed
        }
    }
}

// Query history disabled in direct-auth mode
$queryHistory = [];

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0">
        <i class="bi bi-terminal me-2"></i>SQL Editor
        <?php if ($activeDatabase): ?>
        <small class="text-muted fw-normal">on <?= e($activeDatabase) ?></small>
        <?php endif; ?>
    </h5>
    <?php if ($tableName): ?>
    <div class="btn-group btn-group-sm">
        <a href="/phppgadmin/pages/table_browse.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-eye me-1"></i> Browse
        </a>
        <a href="/phppgadmin/pages/table_structure.php?table=<?= urlencode($tableName) ?>" class="btn btn-outline-primary">
            <i class="bi bi-columns-gap me-1"></i> Structure
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- SQL Editor -->
<div class="card mt-3">
    <div class="card-body p-0">
        <form method="POST" id="sqlForm">
            <?= csrfField() ?>
            <div class="sql-editor-wrapper">
                <textarea id="sql-editor" name="sql_query" class="d-none"><?= e($queryText) ?></textarea>
            </div>
            <div class="d-flex justify-content-between align-items-center p-2 bg-light border-top">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-play-fill me-1"></i> Execute (Ctrl+Enter)
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="clearSql">
                        <i class="bi bi-x-circle me-1"></i> Clear
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm" id="formatSql">
                        <i class="bi bi-braces me-1"></i> Format
                    </button>
                </div>
                <?php if ($executionTime > 0): ?>
                <small class="text-muted">
                    <i class="bi bi-clock me-1"></i> <?= $executionTime ?> ms
                    | <?= number_format($affectedRows) ?> <?= $results !== null && !empty($results) ? 'rows' : 'affected' ?>
                </small>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3">
    <i class="bi bi-exclamation-circle me-1"></i>
    <strong>Error:</strong> <?= e($error) ?>
</div>
<?php endif; ?>

<?php if ($results !== null): ?>
<!-- Query Results -->
<div class="card mt-3">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="bi bi-table me-2"></i>Results
            <span class="badge bg-secondary"><?= number_format($affectedRows) ?></span>
        </h6>
        <?php if (!empty($results)): ?>
        <div>
            <button class="btn btn-outline-secondary btn-xs" id="copyResults" title="Copy as CSV">
                <i class="bi bi-clipboard me-1"></i> Copy
            </button>
        </div>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($results) && $affectedRows >= 0): ?>
        <div class="text-center py-3 text-muted">
            <?php if (preg_match('/^\s*(SELECT|SHOW|EXPLAIN|WITH|TABLE)\b/i', $queryText)): ?>
            No rows returned.
            <?php else: ?>
            Query executed successfully. <?= number_format($affectedRows) ?> row(s) affected.
            <?php endif; ?>
        </div>
        <?php elseif (!empty($results)): ?>
        <div class="table-responsive" style="max-height: 500px;">
            <table class="table table-hover table-sm table-bordered mb-0 data-table font-mono" id="resultsTable">
                <thead class="sticky-top">
                    <tr>
                        <th class="text-muted">#</th>
                        <?php foreach (array_keys($results[0]) as $colName): ?>
                        <th><?= e($colName) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $i => $row): ?>
                    <tr>
                        <td class="text-muted"><?= $i + 1 ?></td>
                        <?php foreach ($row as $val): ?>
                        <td class="<?= $val === null ? 'text-muted fst-italic' : '' ?>">
                            <?= $val === null ? '<em>NULL</em>' : e(truncateText((string) $val, MAX_TEXT_LENGTH)) ?>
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

<!-- Query History -->
<?php if (!empty($queryHistory)): ?>
<div class="card mt-3">
    <div class="card-header bg-light">
        <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Queries</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 300px;">
            <table class="table table-hover table-sm mb-0">
                <thead class="sticky-top">
                    <tr>
                        <th>Query</th>
                        <th>Time</th>
                        <th>Rows</th>
                        <th>Status</th>
                        <th>When</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($queryHistory as $qh): ?>
                    <tr class="<?= $qh['is_error'] ? 'table-danger' : '' ?> query-history-row"
                        data-query="<?= e($qh['query_text']) ?>">
                        <td class="small font-mono"><?= e(truncateText($qh['query_text'], 80)) ?></td>
                        <td class="small"><?= $qh['execution_time_ms'] ?> ms</td>
                        <td class="small"><?= $qh['row_count'] ?? '-' ?></td>
                        <td>
                            <?= $qh['is_error']
                                ? '<span class="badge bg-danger">Error</span>'
                                : '<span class="badge bg-success">OK</span>' ?>
                        </td>
                        <td class="small text-muted"><?= e($qh['executed_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
