<?php
/**
 * Authentication via direct PostgreSQL credentials (phpMyAdmin-style).
 * No app-level user accounts — login with your PostgreSQL username/password.
 */
class Auth
{
    public function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => SESSION_SECURE,
                'httponly'  => SESSION_HTTPONLY,
                'samesite' => 'Strict',
            ]);
            session_start();
        }
    }

    /**
     * Attempt login by connecting to PostgreSQL with provided credentials.
     */
    public function login(string $host, int $port, string $username, string $password): array
    {
        try {
            $dsn = sprintf('pgsql:host=%s;port=%d;dbname=postgres', $host, $port);
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            // Connection successful — store credentials in session
            session_regenerate_id(true);

            $_SESSION['pg_host']     = $host;
            $_SESSION['pg_port']     = $port;
            $_SESSION['pg_user']     = $username;
            $_SESSION['pg_pass']     = $password;
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf_token']  = bin2hex(random_bytes(32));

            $pdo = null; // close test connection
            return ['success' => true];

        } catch (PDOException $e) {
            $msg = $e->getMessage();
            if (stripos($msg, 'password authentication failed') !== false) {
                return ['success' => false, 'message' => 'Invalid username or password.'];
            }
            if (stripos($msg, 'Connection refused') !== false || stripos($msg, 'could not connect') !== false) {
                return ['success' => false, 'message' => 'Cannot connect to PostgreSQL server at ' . $host . ':' . $port];
            }
            return ['success' => false, 'message' => 'Connection failed: ' . $msg];
        }
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        session_destroy();
    }

    public function isLoggedIn(): bool
    {
        return isset($_SESSION['pg_user']) && isset($_SESSION['pg_pass']);
    }

    public function checkSessionTimeout(): bool
    {
        if (!$this->isLoggedIn()) {
            return false;
        }

        if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }

        $_SESSION['last_activity'] = time();
        return true;
    }

    public function requireAuth(): void
    {
        if (!$this->isLoggedIn() || !$this->checkSessionTimeout()) {
            header('Location: /phppgadmin/pages/login.php?timeout=1');
            exit;
        }
    }

    public function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public function validateCsrfToken(string $token): bool
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public function getSessionTimeRemaining(): int
    {
        $elapsed = time() - ($_SESSION['last_activity'] ?? time());
        return max(0, SESSION_TIMEOUT - $elapsed);
    }

    public function getUsername(): ?string
    {
        return $_SESSION['pg_user'] ?? null;
    }

    public function getPgHost(): string
    {
        return $_SESSION['pg_host'] ?? 'localhost';
    }

    public function getPgPort(): int
    {
        return (int) ($_SESSION['pg_port'] ?? 5432);
    }
}
