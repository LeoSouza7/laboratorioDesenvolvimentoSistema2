<?php
/**
 * KLOP — PDO connection to the `controle` database (XAMPP defaults).
 */

declare(strict_types=1);

const DB_HOST    = '127.0.0.1';
const DB_PORT    = 3306;
const DB_NAME    = 'controle';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Shared PDO options used by the application and by the seed script.
 */
function db_options(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
}

/**
 * Returns a single (lazy) PDO instance connected to `controle`.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, db_options());
    } catch (PDOException $exception) {
        // Never leak connection details to the browser
        error_log('[KLOP] Database connection failed: ' . $exception->getMessage());
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Erro de conexão | KLOP</title></head>'
           . '<body style="font-family:system-ui,sans-serif;background:#E9F1FA;color:#0F172A;padding:2rem">'
           . '<h1 style="font-size:1.5rem">Não foi possível conectar ao banco de dados.</h1>'
           . '<p>Verifique se o MySQL está ativo no XAMPP e se o banco <strong>controle</strong> foi criado '
           . '(execute <code>database/seed.php</code>).</p></body></html>';
        exit;
    }

    return $pdo;
}
