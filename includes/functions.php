<?php
/**
 * Utility Functions
 */

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function csrfField(): string
{
    $token = $_SESSION['csrf_token'] ?? '';
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

function validateCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function getFlashMessages(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

function renderFlashMessages(): string
{
    $html = '';
    foreach (getFlashMessages() as $msg) {
        $type = e($msg['type']);
        $message = e($msg['message']);
        $html .= "<div class=\"alert alert-{$type} alert-dismissible fade show\" role=\"alert\">
            {$message}
            <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
        </div>";
    }
    return $html;
}

function formatBytes(int $bytes, int $precision = 2): string
{
    if ($bytes <= 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $pow = floor(log($bytes) / log(1024));
    $pow = min($pow, count($units) - 1);
    return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
}

function truncateText(string $text, int $maxLength = 200): string
{
    if (mb_strlen($text) <= $maxLength) return $text;
    return mb_substr($text, 0, $maxLength) . '...';
}

function paginate(int $totalRows, int $currentPage, int $perPage): array
{
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total_rows'   => $totalRows,
        'total_pages'  => $totalPages,
        'current_page' => $currentPage,
        'per_page'     => $perPage,
        'offset'       => $offset,
        'has_prev'     => $currentPage > 1,
        'has_next'     => $currentPage < $totalPages,
    ];
}

function renderPagination(array $pagination, string $baseUrl): string
{
    if ($pagination['total_pages'] <= 1) return '';

    $html = '<nav><ul class="pagination pagination-sm mb-0">';

    // Previous
    if ($pagination['has_prev']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=' . ($pagination['current_page'] - 1) . '">&laquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    // Page numbers
    $start = max(1, $pagination['current_page'] - 3);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 3);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=1">1</a></li>';
        if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pagination['current_page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($baseUrl) . '&page=' . $i . '">' . $i . '</a></li>';
    }

    if ($end < $pagination['total_pages']) {
        if ($end < $pagination['total_pages'] - 1) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=' . $pagination['total_pages'] . '">' . $pagination['total_pages'] . '</a></li>';
    }

    // Next
    if ($pagination['has_next']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl) . '&page=' . ($pagination['current_page'] + 1) . '">&raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

function getActiveDatabase(): ?string
{
    return $_SESSION['active_database'] ?? null;
}

function setActiveDatabase(string $db): void
{
    $_SESSION['active_database'] = $db;
}

function getActiveSchema(): string
{
    return $_SESSION['active_schema'] ?? 'public';
}

function setActiveSchema(string $schema): void
{
    $_SESSION['active_schema'] = $schema;
}

function getPgConnection(): ?PgConnection
{
    if (empty($_SESSION['pg_user']) || !isset($_SESSION['pg_pass'])) {
        return null;
    }

    $host = $_SESSION['pg_host'] ?? 'localhost';
    $port = (int) ($_SESSION['pg_port'] ?? 5432);

    $pg = new PgConnection($host, $port, $_SESSION['pg_user'], $_SESSION['pg_pass']);

    $activeDb = getActiveDatabase();
    if ($activeDb) {
        $pg->connect($activeDb);
    } else {
        $pg->connect();
    }

    return $pg;
}

function buildQueryString(array $params, array $override = []): string
{
    $merged = array_merge($params, $override);
    return http_build_query($merged);
}

function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function getRowsPerPage(): int
{
    return (int) ($_SESSION['settings']['rows_per_page'] ?? ROWS_PER_PAGE);
}
