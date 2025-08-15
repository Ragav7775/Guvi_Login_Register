<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Max-Age: 86400');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

function env($k, $d = null) {
    $v = getenv($k);
    return $v === false ? $d : $v;
}

// Parse JSON input
$in = json_decode(file_get_contents('php://input'), true);
if (!$in || !isset($in['email'], $in['password'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

try {
    // verify credentials in mysql
    $dsn = "mysql:host=" . env('DB_HOST') . ";dbname=" . env('DB_NAME') . ";charset=utf8mb4";
    $pdo = new PDO($dsn, env('DB_USER'), env('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    $stmt = $pdo->prepare("SELECT id, username, email, password_hash FROM users WHERE email = ?");
    $stmt->execute([strtolower($in['email'])]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($in['password'], $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        exit;
    }

    // create session in redis
    $sid = bin2hex(random_bytes(32));
    $ttl = intval(env('SESSION_TTL_SECONDS', '86400'));

    $redisUrl = parse_url(env('REDIS_URL'));
    if (class_exists('Redis')) {
        $redis = new Redis();
        $redis->connect($redisUrl['host'] ?? '127.0.0.1', $redisUrl['port'] ?? 6379);
        if (isset($redisUrl['pass'])) {
            $redis->auth($redisUrl['pass']);
        }

        // Use setex to store session with TTL
        if (method_exists($redis, 'setEx')) {
            $redis->setEx("sess:$sid", $ttl, (string) $user['id']);
        } else {
            $redis->set("sess:$sid", (string) $user['id'], $ttl);
        }
    } else {
        error_log("Redis extension not available - using fallback session");
    }

    echo json_encode([
        'sessionId' => $sid,
        'userId'    => intval($user['id']),
        'username'  => $user['username']
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    if (env('APP_ENV') === 'production') {
        echo json_encode(['error' => 'Server error']);
    } else {
        echo json_encode([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
}
