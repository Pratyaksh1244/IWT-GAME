<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $difficulty = (string) ($_GET['difficulty'] ?? 'all');
    $search = (string) ($_GET['q'] ?? '');
    $limit = max(1, min(50, (int) ($_GET['limit'] ?? 15)));

    $allScores = loadScores();
    $filtered = filterScores($allScores, $difficulty, $search);
    $summary = computeScoreSummary($filtered);

    echo json_encode([
        'ok' => true,
        'summary' => $summary,
        'scores' => array_slice($filtered, 0, $limit),
    ]);
    exit;
}

if ($method === 'POST') {
    $rawBody = file_get_contents('php://input');
    $payload = json_decode($rawBody ?: '', true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
        exit;
    }

    if (!verifyCsrfToken($payload['csrf_token'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid or expired security token.']);
        exit;
    }

    $difficulty = strtolower(trim((string) ($payload['difficulty'] ?? 'operative')));
    if (!isset(DIFFICULTIES[$difficulty])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Unsupported difficulty mode.']);
        exit;
    }

    $callsign = sanitizeCallsign((string) ($payload['callsign'] ?? getPlayerProfile()['callsign']));
    $score = max(0, (int) ($payload['score'] ?? 0));
    $level = max(1, min(100, (int) ($payload['level'] ?? 1)));
    $waves = max(0, min(100, (int) ($payload['waves'] ?? 0)));
    $accuracy = max(0.0, min(100.0, round((float) ($payload['accuracy'] ?? 0), 1)));
    $maxCombo = max(1.0, min(5.0, round((float) ($payload['max_combo'] ?? 1.0), 1)));

    // Server-side plausibility cap based on cleared waves & difficulty multiplier
    $mult = DIFFICULTIES[$difficulty]['scoreMultiplier'];
    $maxPlausibleScore = (int) ceil(($waves + 1) * 4500 * $mult + 1500);
    if ($score > $maxPlausibleScore) {
        $score = $maxPlausibleScore;
    }

    $entry = [
        'id' => 'run-' . bin2hex(random_bytes(6)),
        'callsign' => $callsign,
        'difficulty' => $difficulty,
        'score' => $score,
        'level' => $level,
        'waves' => $waves,
        'accuracy' => $accuracy,
        'max_combo' => $maxCombo,
        'created_at' => date('c'),
    ];

    $result = saveScoreEntry($entry);
    $badge = getBadgeForScore($score);

    // Update PHP session telemetry
    $profile = getPlayerProfile();
    $profile['callsign'] = $callsign;
    $profile['difficulty'] = $difficulty;
    $profile['games_played'] = (int) $profile['games_played'] + 1;
    $isPersonalBest = $score > (int) $profile['best_score'];
    if ($isPersonalBest) {
        $profile['best_score'] = $score;
    }
    if ($level > (int) $profile['best_level']) {
        $profile['best_level'] = $level;
    }
    savePlayerProfile($profile);

    $topScores = array_slice(loadScores(), 0, 8);

    echo json_encode([
        'ok' => true,
        'entry' => $entry,
        'rank' => $result['rank'],
        'total_entries' => $result['total'],
        'badge' => $badge,
        'is_personal_best' => $isPersonalBest,
        'profile' => $profile,
        'top_scores' => $topScores,
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
