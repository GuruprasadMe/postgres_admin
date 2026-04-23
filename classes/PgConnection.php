<?php
/**
 * PostgreSQL Connection Manager
 * Connects using credentials stored in the session (direct auth).
 */
class PgConnection
{
    private ?PDO $pdo = null;
    private string $host;
    private int $port;
    private string $username;
    private string $password;
    private string $currentDatabase;

    public function __construct(string $host, int $port, string $username, string $password)
    {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
    }

    public function connect(?string $database = null): PDO
    {
        $dbName = $database ?? $this->currentDatabase ?? 'postgres';

        // Reuse connection if same database
        if ($this->pdo !== null && $dbName === $this->currentDatabase) {
            return $this->pdo;
        }

        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $this->host, $this->port, $dbName);

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        $this->currentDatabase = $dbName;
        return $this->pdo;
    }

    public function disconnect(): void
    {
        $this->pdo = null;
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $pdo = $this->connect();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function fetchColumn(string $sql, array $params = [], int $column = 0)
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn($column);
    }

    // ---- PostgreSQL Information Queries ----

    public function getDatabases(): array
    {
        return $this->fetchAll(
            "SELECT d.datname AS name,
                    pg_catalog.pg_get_userbyid(d.datdba) AS owner,
                    pg_catalog.pg_encoding_to_char(d.encoding) AS encoding,
                    d.datcollate AS collation,
                    pg_catalog.pg_database_size(d.datname) AS size_bytes,
                    CASE WHEN pg_catalog.has_database_privilege(d.datname, 'CONNECT') THEN true ELSE false END AS can_connect
             FROM pg_catalog.pg_database d
             WHERE d.datallowconn = true
             ORDER BY d.datname"
        );
    }

    public function getSchemas(): array
    {
        return $this->fetchAll(
            "SELECT schema_name FROM information_schema.schemata
             WHERE schema_name NOT IN ('pg_toast', 'pg_catalog', 'information_schema')
             ORDER BY schema_name"
        );
    }

    public function getTables(string $schema = 'public'): array
    {
        return $this->fetchAll(
            "SELECT t.tablename AS name,
                    pg_catalog.pg_table_size(quote_ident(t.schemaname) || '.' || quote_ident(t.tablename)) AS size_bytes,
                    COALESCE(s.n_live_tup, 0) AS row_estimate,
                    obj_description((quote_ident(t.schemaname) || '.' || quote_ident(t.tablename))::regclass) AS comment
             FROM pg_catalog.pg_tables t
             LEFT JOIN pg_stat_user_tables s ON s.relname = t.tablename AND s.schemaname = t.schemaname
             WHERE t.schemaname = ?
             ORDER BY t.tablename",
            [$schema]
        );
    }

    public function getViews(string $schema = 'public'): array
    {
        return $this->fetchAll(
            "SELECT viewname AS name,
                    viewowner AS owner,
                    obj_description((quote_ident(schemaname) || '.' || quote_ident(viewname))::regclass) AS comment
             FROM pg_catalog.pg_views
             WHERE schemaname = ?
             ORDER BY viewname",
            [$schema]
        );
    }

    public function getColumns(string $table, string $schema = 'public'): array
    {
        return $this->fetchAll(
            "SELECT c.column_name AS name,
                    c.data_type AS type,
                    c.udt_name AS udt_type,
                    c.character_maximum_length AS max_length,
                    c.numeric_precision,
                    c.numeric_scale,
                    c.is_nullable,
                    c.column_default AS default_value,
                    c.ordinal_position,
                    col_description((quote_ident(c.table_schema) || '.' || quote_ident(c.table_name))::regclass, c.ordinal_position) AS comment,
                    CASE WHEN pk.column_name IS NOT NULL THEN 'YES' ELSE 'NO' END AS is_primary_key
             FROM information_schema.columns c
             LEFT JOIN (
                 SELECT ku.column_name
                 FROM information_schema.table_constraints tc
                 JOIN information_schema.key_column_usage ku
                     ON tc.constraint_name = ku.constraint_name AND tc.table_schema = ku.table_schema
                 WHERE tc.constraint_type = 'PRIMARY KEY'
                     AND tc.table_name = ? AND tc.table_schema = ?
             ) pk ON pk.column_name = c.column_name
             WHERE c.table_name = ? AND c.table_schema = ?
             ORDER BY c.ordinal_position",
            [$table, $schema, $table, $schema]
        );
    }

    public function getIndexes(string $table, string $schema = 'public'): array
    {
        return $this->fetchAll(
            "SELECT i.relname AS index_name,
                    ix.indisunique AS is_unique,
                    ix.indisprimary AS is_primary,
                    array_to_string(array_agg(a.attname ORDER BY array_position(ix.indkey, a.attnum)), ', ') AS columns,
                    am.amname AS index_type
             FROM pg_class t
             JOIN pg_index ix ON t.oid = ix.indrelid
             JOIN pg_class i ON i.oid = ix.indexrelid
             JOIN pg_am am ON i.relam = am.oid
             JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY(ix.indkey)
             JOIN pg_namespace n ON n.oid = t.relnamespace
             WHERE t.relname = ? AND n.nspname = ?
             GROUP BY i.relname, ix.indisunique, ix.indisprimary, am.amname
             ORDER BY i.relname",
            [$table, $schema]
        );
    }

    public function getConstraints(string $table, string $schema = 'public'): array
    {
        return $this->fetchAll(
            "SELECT tc.constraint_name,
                    tc.constraint_type,
                    string_agg(kcu.column_name, ', ' ORDER BY kcu.ordinal_position) AS columns,
                    ccu.table_schema AS foreign_schema,
                    ccu.table_name AS foreign_table,
                    ccu.column_name AS foreign_column
             FROM information_schema.table_constraints tc
             JOIN information_schema.key_column_usage kcu
                 ON tc.constraint_name = kcu.constraint_name AND tc.table_schema = kcu.table_schema
             LEFT JOIN information_schema.constraint_column_usage ccu
                 ON tc.constraint_name = ccu.constraint_name AND tc.table_schema = ccu.table_schema
                 AND tc.constraint_type = 'FOREIGN KEY'
             WHERE tc.table_name = ? AND tc.table_schema = ?
             GROUP BY tc.constraint_name, tc.constraint_type, ccu.table_schema, ccu.table_name, ccu.column_name
             ORDER BY tc.constraint_type, tc.constraint_name",
            [$table, $schema]
        );
    }

    public function getFunctions(string $schema = 'public'): array
    {
        return $this->fetchAll(
            "SELECT p.proname AS name,
                    pg_catalog.pg_get_function_result(p.oid) AS return_type,
                    pg_catalog.pg_get_function_arguments(p.oid) AS arguments,
                    CASE p.prokind
                        WHEN 'f' THEN 'function'
                        WHEN 'p' THEN 'procedure'
                        WHEN 'a' THEN 'aggregate'
                        WHEN 'w' THEN 'window'
                    END AS kind
             FROM pg_catalog.pg_proc p
             JOIN pg_catalog.pg_namespace n ON n.oid = p.pronamespace
             WHERE n.nspname = ?
             ORDER BY p.proname",
            [$schema]
        );
    }

    public function getSequences(string $schema = 'public'): array
    {
        return $this->fetchAll(
            "SELECT sequence_name AS name,
                    data_type,
                    start_value,
                    minimum_value,
                    maximum_value,
                    increment
             FROM information_schema.sequences
             WHERE sequence_schema = ?
             ORDER BY sequence_name",
            [$schema]
        );
    }

    public function getServerVersion(): string
    {
        return $this->fetchColumn("SELECT version()");
    }

    public function getServerInfo(): array
    {
        $version = $this->fetchOne("SELECT version() AS version, current_database() AS current_db, current_user AS current_user, inet_server_addr() AS server_addr");
        $uptime = $this->fetchOne("SELECT date_trunc('second', current_timestamp - pg_postmaster_start_time()) AS uptime");
        $connections = $this->fetchOne("SELECT count(*) AS active FROM pg_stat_activity WHERE state = 'active'");
        $dbSize = $this->fetchOne("SELECT pg_size_pretty(pg_database_size(current_database())) AS size");

        return array_merge($version ?? [], $uptime ?? [], $connections ?? [], $dbSize ?? []);
    }

    public function getTableRowCount(string $table, string $schema = 'public'): int
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS cnt FROM " . $this->quoteIdentifier($schema) . "." . $this->quoteIdentifier($table)
        );
        return (int) ($result['cnt'] ?? 0);
    }

    public function quoteIdentifier(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    public function getPdo(): PDO
    {
        return $this->connect();
    }
}
