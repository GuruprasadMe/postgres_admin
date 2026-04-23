<?php
/**
 * AJAX endpoint for SQL editor autocomplete suggestions
 */
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';

header('Content-Type: application/json');

$pg = getPgConnection();
if (!$pg) {
    jsonResponse(['error' => 'Not connected'], 400);
}

$activeSchema = getActiveSchema();

try {
    // Get tables
    $tables = $pg->fetchAll(
        "SELECT tablename AS name, 'table' AS type FROM pg_tables WHERE schemaname = ?
         UNION ALL
         SELECT viewname AS name, 'view' AS type FROM pg_views WHERE schemaname = ?
         ORDER BY name",
        [$activeSchema, $activeSchema]
    );

    // Get columns for all tables in schema
    $columns = $pg->fetchAll(
        "SELECT DISTINCT column_name AS name, table_name, data_type
         FROM information_schema.columns
         WHERE table_schema = ?
         ORDER BY column_name",
        [$activeSchema]
    );

    // Get functions
    $functions = $pg->fetchAll(
        "SELECT p.proname AS name
         FROM pg_proc p JOIN pg_namespace n ON p.pronamespace = n.oid
         WHERE n.nspname = ?
         ORDER BY p.proname LIMIT 100",
        [$activeSchema]
    );

    jsonResponse([
        'tables'    => $tables,
        'columns'   => $columns,
        'functions' => $functions,
    ]);
} catch (PDOException $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
