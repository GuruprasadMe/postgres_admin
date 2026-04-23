<?php
/**
 * AJAX endpoint for SQL query execution
 */
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

header('Content-Type: application/json');

if (!isPost()) {
    jsonResponse(['error' => 'POST required'], 405);
}

$sql = trim($_POST['sql'] ?? '');
if (empty($sql)) {
    jsonResponse(['error' => 'No query provided'], 400);
}

$pg = getPgConnection();
if (!$pg) {
    jsonResponse(['error' => 'Not connected to PostgreSQL'], 400);
}

$startTime = microtime(true);

try {
    $stmt = $pg->query($sql);
    $executionTime = round((microtime(true) - $startTime) * 1000, 2);

    $isSelect = preg_match('/^\s*(SELECT|SHOW|EXPLAIN|DESCRIBE|WITH|TABLE)\b/i', $sql);

    if ($isSelect) {
        $rows = $stmt->fetchAll();
        $columns = !empty($rows) ? array_keys($rows[0]) : [];

        jsonResponse([
            'success' => true,
            'type'    => 'select',
            'columns' => $columns,
            'rows'    => $rows,
            'count'   => count($rows),
            'time_ms' => $executionTime,
        ]);
    } else {
        jsonResponse([
            'success'       => true,
            'type'          => 'execute',
            'affected_rows' => $stmt->rowCount(),
            'time_ms'       => $executionTime,
        ]);
    }
} catch (PDOException $e) {
    $executionTime = round((microtime(true) - $startTime) * 1000, 2);
    jsonResponse([
        'success' => false,
        'error'   => $e->getMessage(),
        'time_ms' => $executionTime,
    ], 400);
}
