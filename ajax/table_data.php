<?php
/**
 * AJAX endpoint for loading table data with pagination
 */
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

header('Content-Type: application/json');

$tableName = $_GET['table'] ?? '';
$schema = $_GET['schema'] ?? getActiveSchema();
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(500, (int) ($_GET['per_page'] ?? getRowsPerPage())));
$sortCol = $_GET['sort'] ?? '';
$sortDir = strtoupper($_GET['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

if (empty($tableName)) {
    jsonResponse(['error' => 'Table name required'], 400);
}

$pg = getPgConnection();
if (!$pg) {
    jsonResponse(['error' => 'Not connected'], 400);
}

try {
    $qualifiedTable = $pg->quoteIdentifier($schema) . "." . $pg->quoteIdentifier($tableName);

    // Get total count
    $totalRows = $pg->getTableRowCount($tableName, $schema);

    // Get columns for validation
    $columns = $pg->getColumns($tableName, $schema);
    $colNames = array_column($columns, 'name');

    // Build query
    $sql = "SELECT * FROM $qualifiedTable";
    if ($sortCol && in_array($sortCol, $colNames)) {
        $sql .= " ORDER BY " . $pg->quoteIdentifier($sortCol) . " $sortDir";
    }
    $offset = ($page - 1) * $perPage;
    $sql .= " LIMIT $perPage OFFSET $offset";

    $rows = $pg->fetchAll($sql);

    jsonResponse([
        'success'     => true,
        'columns'     => $colNames,
        'rows'        => $rows,
        'total_rows'  => $totalRows,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => (int) ceil($totalRows / $perPage),
    ]);
} catch (PDOException $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
