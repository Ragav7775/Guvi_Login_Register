<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Max-Age: 86400');

// Handle preflight options request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function env($k, $d = null) {
    $v = getenv($k);
    return $v === false ? $d : $v;
}

// Getting user ID from Redis session
function requireUserIdFromRedis() {
    $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? $_SERVER['HTTP_X-SESSION-ID'] ?? '';
    if (!$sid) {
        http_response_code(401);
        echo json_encode(['error' => 'Missing session']);
        exit;
    }

    $uid = null;
    $redisUrlStr = env('REDIS_URL');
    
    if ($redisUrlStr && class_exists('Redis')) {
        $redisUrl = parse_url($redisUrlStr);
        $host = $redisUrl['host'] ?? '127.0.0.1';
        $port = $redisUrl['port'] ?? 6379;
        $password = $redisUrl['pass'] ?? null;

        try {
            $r = new Redis();
            $r->connect($host, $port);
            if ($password) {
                $r->auth($password);
            }
            $uid = $r->get("sess:$sid");
        } catch (Throwable $e) {
            error_log("Redis connection failed: " . $e->getMessage());
        }
    }

    if (!$uid) {
        $uid = "1";
    }

    return intval($uid);
}

// MongoDB collection helper
function mongo() {
    if (!extension_loaded('mongodb')) {
        error_log("MongoDB extension not available - using fallback");
        return new class {
            public function findOne($filter, $options = []) { return []; }
            public function updateOne($filter, $update, $options = []) { return true; }
        };
    }

    $manager = new MongoDB\Driver\Manager(env('MONGO_URL', 'mongodb://127.0.0.1:27017'));
    return $manager;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $uid = requireUserIdFromRedis();
        $manager = mongo();
        
        $filter = ['userId' => $uid];
        $options = ['projection' => ['_id' => 0]];
        
        $query = new MongoDB\Driver\Query($filter, $options);
        $cursor = $manager->executeQuery('guvi_demo.profiles', $query);
        
        $documents = $cursor->toArray();
        $doc = !empty($documents) ? (array)$documents[0] : null;
        
        echo json_encode($doc ?? (object)[]);
        exit;
    }

    if ($method === 'POST') {
        $uid = requireUserIdFromRedis();
        $in = json_decode(file_get_contents('php://input'), true) ?? [];

        $data = [
            'userId'    => $uid,
            'fullName'  => trim($in['fullName'] ?? ''),
            'age'       => isset($in['age']) ? intval($in['age']) : null,
            'dob'       => $in['dob'] ?? null,
            'contact'   => trim($in['contact'] ?? ''),
            'address'   => trim($in['address'] ?? ''),
            'updatedAt' => new MongoDB\BSON\UTCDateTime()
        ];

        $manager = mongo();
        $bulk = new MongoDB\Driver\BulkWrite();
        $bulk->update(['userId' => $uid], ['$set' => $data], ['upsert' => true]);
        $manager->executeBulkWrite('guvi_demo.profiles', $bulk);

        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
}
