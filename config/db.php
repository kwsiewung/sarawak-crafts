<?php

// SarawakMart Database Connection
// Supports local development and online hosting.

// On localhost, use XAMPP defaults if the private config is missing or points at a hosted database.
$configFile = __DIR__ . '/db.local.php';
$exampleFile = __DIR__ . '/db.example.php';
$config = is_file($configFile) ? require $configFile : null;
$isLocalRequest = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
    && preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?$/iD', $_SERVER['HTTP_HOST'] ?? '');

if ($isLocalRequest && !in_array($config['host'] ?? null, ['127.0.0.1', 'localhost', '::1'], true)) {
    $config = is_file($exampleFile) ? require $exampleFile : null;
}

if (!is_array($config)) {
    http_response_code(500);
    exit('Database configuration is missing.');
}

// Database configuration
$host = $config['host'];
$ports = $config['ports'];
$dbname = $config['dbname'];
$username = $config['username'];
$password = $config['password'];
$charset = $config['charset'] ?? 'utf8mb4';

// Initialize database connection
$pdo = null;

// Try each configured database port
foreach ($ports as $port) {

    try {

        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";

        $pdo = new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3
            ]
        );

        // Stop trying once the connection succeeds
        break;

    } catch (PDOException $e) {

        // Record error privately
        error_log(
            "SarawakMart database connection failed on port "
            . $port . ": " . $e->getMessage()
        );

        // Only try another port for connection errors
        $errorCode = (int) ($e->errorInfo[1] ?? 0);

        if (!in_array($errorCode, [2002, 2003], true)) {
            break;
        }
    }
}

// Handle unsuccessful database connection
if ($pdo === null) {
    http_response_code(500);
    exit('Database connection failed. Please contact the administrator.');
}
