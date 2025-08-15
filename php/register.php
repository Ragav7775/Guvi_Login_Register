<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

function env($k, $d = null) { $v = getenv($k); return $v === false ? $d : $v; }

$host = env('DB_HOST', '127.0.0.1');
$db   = env('DB_NAME', 'guvi_demo');
$user = env('DB_USER', 'guvi_user');
$pass = env('DB_PASS', 'guvi_pass');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    exit;
}

// Handle GET
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['db_status' => 'connected']);
    exit;
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];

    if (!isset($in['email'], $in['name'], $in['password'])) {
        echo json_encode([
            'error' => 'Invalid payload',
            'received' => file_get_contents('php://input')
        ]);
        exit;
    }

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO users (email, username, password_hash) 
             VALUES (:email, :username, :password_hash)"
        );

        $stmt->execute([
            ':email' => strtolower($in['email']),
            ':username' => $in['name'], // map 'name' to 'username'
            ':password_hash' => password_hash($in['password'], PASSWORD_BCRYPT)
        ]);

        echo json_encode(['ok' => true]);
        exit;

    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (strpos($msg, 'uq_users_username') !== false) {
            $error = 'Username already exists';
        } elseif (strpos($msg, 'uq_users_email') !== false) {
            $error = 'Email already registered';
        } else {
            $error = 'Registration failed';
        }

        http_response_code(400);
        echo json_encode(['error' => $error]);
        exit;
    }
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
