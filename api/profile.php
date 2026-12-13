<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    echo json_encode([
        'ok' => true,
        'profile' => getPlayerProfile(),
    ]);
    exit;
}

if ($method === 'POST') {
    $payload = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
        exit;
    }

    if (!verifyCsrfToken($payload['csrf_token'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid security token.']);
        exit;
    }

    $profile = getPlayerProfile();
    if (isset($payload['callsign'])) {
        $profile['callsign'] = sanitizeCallsign((string) $payload['callsign']);
    }
    if (isset($payload['difficulty']) && isset(DIFFICULTIES[$payload['difficulty']])) {
        $profile['difficulty'] = (string) $payload['difficulty'];
    }
    if (isset($payload['muted'])) {
        $profile['muted'] = (bool) $payload['muted'];
    }

    savePlayerProfile($profile);

    echo json_encode([
        'ok' => true,
        'profile' => $profile,
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
