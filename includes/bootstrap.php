<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'Neon Cipher Grid');
define('APP_VERSION', '1.0.0');
define('DATA_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data');
define('SCORES_FILE', DATA_DIR . DIRECTORY_SEPARATOR . 'scores.json');

/**
 * Authoritative game difficulty configuration shared across PHP views and JS engine.
 */
const DIFFICULTIES = [
    'cadet' => [
        'label' => 'Cadet',
        'subtitle' => 'Training Protocol',
        'shields' => 4,
        'scanMsBase' => 1150,
        'waveSeconds' => 24,
        'scoreMultiplier' => 1.0,
        'trapChance' => 0.12,
        'powerChance' => 0.25,
        'startLength' => 3,
        'accent' => '#22d3ee',
    ],
    'operative' => [
        'label' => 'Operative',
        'subtitle' => 'Standard Breach',
        'shields' => 3,
        'scanMsBase' => 880,
        'waveSeconds' => 20,
        'scoreMultiplier' => 1.35,
        'trapChance' => 0.28,
        'powerChance' => 0.22,
        'startLength' => 4,
        'accent' => '#a855f7',
    ],
    'overdrive' => [
        'label' => 'Overdrive',
        'subtitle' => 'Zero-Margin Vault',
        'shields' => 2,
        'scanMsBase' => 660,
        'waveSeconds' => 16,
        'scoreMultiplier' => 1.8,
        'trapChance' => 0.42,
        'powerChance' => 0.18,
        'startLength' => 4,
        'accent' => '#f43f5e',
    ],
];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getAppSecret(): string
{
    $env = getenv('APP_SECRET');
    return (is_string($env) && $env !== '') ? $env : 'ncg-aegis-protocol-secret-2026';
}

function getCsrfToken(): string
{
    if (!empty($_SESSION['csrf_token'])) {
        return $_SESSION['csrf_token'];
    }
    $ts = (string) time();
    $nonce = bin2hex(random_bytes(12));
    $sig = hash_hmac('sha256', $ts . '.' . $nonce, getAppSecret());
    $token = $ts . '.' . $nonce . '.' . $sig;
    $_SESSION['csrf_token'] = $token;
    return $token;
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($token)) {
        return false;
    }
    if (!empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        return true;
    }
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }
    [$ts, $nonce, $sig] = $parts;
    if (!ctype_digit($ts) || abs(time() - (int) $ts) > 86400) {
        return false;
    }
    $expected = hash_hmac('sha256', $ts . '.' . $nonce, getAppSecret());
    return hash_equals($expected, $sig);
}

function getPlayerProfile(): array
{
    if (!empty($_SESSION['player']) && is_array($_SESSION['player'])) {
        return $_SESSION['player'];
    }

    if (!empty($_COOKIE['ncg_profile'])) {
        $parts = explode('.', (string) $_COOKIE['ncg_profile'], 2);
        if (count($parts) === 2) {
            [$b64, $sig] = $parts;
            $expected = hash_hmac('sha256', $b64, getAppSecret());
            if (hash_equals($expected, $sig)) {
                $decoded = json_decode((string) base64_decode($b64, true), true);
                if (is_array($decoded) && isset($decoded['callsign'])) {
                    $_SESSION['player'] = $decoded;
                    return $decoded;
                }
            }
        }
    }

    $default = [
        'callsign' => 'Cipher_' . random_int(100, 999),
        'difficulty' => 'operative',
        'muted' => false,
        'games_played' => 0,
        'best_score' => 0,
        'best_level' => 0,
    ];
    $_SESSION['player'] = $default;
    return $default;
}

function savePlayerProfile(array $profile): void
{
    $_SESSION['player'] = $profile;
    if (!headers_sent()) {
        $b64 = base64_encode((string) json_encode($profile));
        $sig = hash_hmac('sha256', $b64, getAppSecret());
        setcookie('ncg_profile', $b64 . '.' . $sig, [
            'expires' => time() + 86400 * 30,
            'path' => '/',
            'samesite' => 'Lax',
            'httponly' => true,
        ]);
    }
}

function getActiveScoresFile(): string
{
    if (file_exists(SCORES_FILE) && is_writable(SCORES_FILE)) {
        return SCORES_FILE;
    }
    if (!file_exists(SCORES_FILE) && is_dir(DATA_DIR) && is_writable(DATA_DIR)) {
        return SCORES_FILE;
    }
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ncg_scores.json';
}

function sanitizeCallsign(string $raw): string
{
    $clean = preg_replace('/[^A-Za-z0-9 _\-]/', '', trim($raw)) ?? '';
    $clean = preg_replace('/\s+/', ' ', $clean) ?? '';
    $clean = substr($clean, 0, 18);
    return $clean !== '' ? $clean : 'Agent_' . random_int(100, 999);
}

function ensureScoresStore(): string
{
    $targetFile = getActiveScoresFile();
    if ($targetFile === SCORES_FILE && !is_dir(DATA_DIR)) {
        @mkdir(DATA_DIR, 0775, true);
    }

    if (!file_exists($targetFile)) {
        if ($targetFile !== SCORES_FILE && file_exists(SCORES_FILE)) {
            @copy(SCORES_FILE, $targetFile);
            if (file_exists($targetFile)) {
                return $targetFile;
            }
        }
        $seed = [
            [
                'id' => 'seed-1',
                'callsign' => 'AegisZero',
                'difficulty' => 'overdrive',
                'score' => 14850,
                'level' => 11,
                'waves' => 10,
                'accuracy' => 96.4,
                'max_combo' => 4.5,
                'created_at' => '2026-12-10T18:20:00+05:30',
            ],
            [
                'id' => 'seed-2',
                'callsign' => 'NovaPulse',
                'difficulty' => 'operative',
                'score' => 11240,
                'level' => 9,
                'waves' => 8,
                'accuracy' => 93.8,
                'max_combo' => 4.0,
                'created_at' => '2026-12-11T14:05:00+05:30',
            ],
            [
                'id' => 'seed-3',
                'callsign' => 'ByteSpecter',
                'difficulty' => 'overdrive',
                'score' => 9680,
                'level' => 8,
                'waves' => 7,
                'accuracy' => 91.2,
                'max_combo' => 3.5,
                'created_at' => '2026-12-11T21:30:00+05:30',
            ],
            [
                'id' => 'seed-4',
                'callsign' => 'Kestrel_07',
                'difficulty' => 'operative',
                'score' => 7840,
                'level' => 7,
                'waves' => 6,
                'accuracy' => 89.5,
                'max_combo' => 3.0,
                'created_at' => '2026-12-12T10:15:00+05:30',
            ],
            [
                'id' => 'seed-5',
                'callsign' => 'VortexHex',
                'difficulty' => 'cadet',
                'score' => 5420,
                'level' => 6,
                'waves' => 5,
                'accuracy' => 94.0,
                'max_combo' => 2.8,
                'created_at' => '2026-12-12T19:45:00+05:30',
            ],
        ];
        file_put_contents($targetFile, json_encode($seed, JSON_PRETTY_PRINT), LOCK_EX);
    }

    return $targetFile;
}

function loadScores(): array
{
    $storeFile = ensureScoresStore();
    $fp = fopen($storeFile, 'rb');
    if ($fp === false) {
        return [];
    }
    flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $data = json_decode($raw ?: '[]', true);
    if (!is_array($data)) {
        return [];
    }

    usort($data, static function (array $a, array $b): int {
        return ($b['score'] <=> $a['score']) ?: ($b['level'] <=> $a['level']);
    });

    return $data;
}

function saveScoreEntry(array $entry): array
{
    $storeFile = ensureScoresStore();
    $fp = fopen($storeFile, 'c+b');
    if ($fp === false) {
        return ['saved' => false, 'rank' => null, 'total' => 0];
    }

    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $scores = json_decode($raw ?: '[]', true);
    if (!is_array($scores)) {
        $scores = [];
    }

    $scores[] = $entry;

    usort($scores, static function (array $a, array $b): int {
        return ($b['score'] <=> $a['score']) ?: ($b['level'] <=> $a['level']);
    });

    // Keep top 100 runs to bound file size cleanly
    $scores = array_slice($scores, 0, 100);

    rewind($fp);
    ftruncate($fp, 0);
    fwrite($fp, json_encode($scores, JSON_PRETTY_PRINT));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $rank = null;
    foreach ($scores as $index => $row) {
        if (($row['id'] ?? '') === $entry['id']) {
            $rank = $index + 1;
            break;
        }
    }

    return [
        'saved' => true,
        'rank' => $rank,
        'total' => count($scores),
    ];
}

function filterScores(array $scores, string $difficulty = 'all', string $search = ''): array
{
    $difficulty = strtolower(trim($difficulty));
    $search = strtolower(trim($search));

    return array_values(array_filter($scores, static function (array $row) use ($difficulty, $search): bool {
        if ($difficulty !== 'all' && isset(DIFFICULTIES[$difficulty])) {
            if (($row['difficulty'] ?? '') !== $difficulty) {
                return false;
            }
        }
        if ($search !== '') {
            $callsign = strtolower((string) ($row['callsign'] ?? ''));
            if (!str_contains($callsign, $search)) {
                return false;
            }
        }
        return true;
    }));
}

function computeScoreSummary(array $scores): array
{
    if (empty($scores)) {
        return [
            'total_runs' => 0,
            'top_score' => 0,
            'avg_accuracy' => 0.0,
            'highest_level' => 0,
        ];
    }

    $total = count($scores);
    $topScore = max(array_column($scores, 'score'));
    $highestLevel = max(array_column($scores, 'level'));
    $avgAccuracy = array_sum(array_column($scores, 'accuracy')) / $total;

    return [
        'total_runs' => $total,
        'top_score' => (int) $topScore,
        'avg_accuracy' => round($avgAccuracy, 1),
        'highest_level' => (int) $highestLevel,
    ];
}

function getBadgeForScore(int $score): array
{
    if ($score >= 12000) {
        return ['title' => 'Quantum Architect', 'tier' => 'tier-s'];
    }
    if ($score >= 8000) {
        return ['title' => 'Shadow Cryptographer', 'tier' => 'tier-a'];
    }
    if ($score >= 4000) {
        return ['title' => 'Vault Operative', 'tier' => 'tier-b'];
    }
    if ($score >= 1500) {
        return ['title' => 'Grid Runner', 'tier' => 'tier-c'];
    }
    return ['title' => 'Signal Initiate', 'tier' => 'tier-d'];
}
