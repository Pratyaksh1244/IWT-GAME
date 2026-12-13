<?php
/**
 * Shared HTML5 header & navigation bar.
 * Expects $pageTitle (string) and $activeNav ('play'|'rules'|'leaderboard'|'report').
 */
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? 'play';
$profile = getPlayerProfile();
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Neon Cipher Grid — An interactive cyber-logic memory & decryption browser game built with HTML5, CSS3, JavaScript, and PHP.">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23060913'/%3E%3Crect x='9' y='9' width='14' height='14' rx='3' transform='rotate(45 16 16)' fill='%2322d3ee'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-page="<?= e($activeNav) ?>">
    <div class="bg-grid" aria-hidden="true"></div>
    <div class="bg-glow bg-glow-1" aria-hidden="true"></div>
    <div class="bg-glow bg-glow-2" aria-hidden="true"></div>

    <header class="site-header no-print">
        <div class="container header-inner">
            <a href="index.php" class="brand" aria-label="Neon Cipher Grid Home">
                <span class="brand-emblem" aria-hidden="true">
                    <span class="emblem-core"></span>
                </span>
                <span class="brand-text">
                    <span class="brand-title">NEON CIPHER GRID</span>
                    <span class="brand-sub">AEGIS PROTOCOL v<?= e(APP_VERSION) ?></span>
                </span>
            </a>

            <nav class="main-nav" aria-label="Primary Navigation">
                <a href="index.php" class="nav-link <?= $activeNav === 'play' ? 'is-active' : '' ?>">Play Arena</a>
                <a href="rules.php" class="nav-link <?= $activeNav === 'rules' ? 'is-active' : '' ?>">Rules &amp; Scoring</a>
                <a href="leaderboard.php" class="nav-link <?= $activeNav === 'leaderboard' ? 'is-active' : '' ?>">Leaderboard</a>
                <a href="report.php" class="nav-link <?= $activeNav === 'report' ? 'is-active' : '' ?>">Assignment Report</a>
            </nav>

            <div class="header-agent-pill" title="Active PHP Session Operative">
                <span class="status-dot"></span>
                <span class="agent-label">AGENT:</span>
                <strong id="headerCallsign"><?= e($profile['callsign']) ?></strong>
                <span class="agent-best">PB <?= number_format((int) $profile['best_score']) ?></span>
            </div>
        </div>
    </header>
