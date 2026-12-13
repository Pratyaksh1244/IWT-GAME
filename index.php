<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$profile = getPlayerProfile();
$csrfToken = getCsrfToken();
$topScores = array_slice(loadScores(), 0, 6);

$pageTitle = 'Play Arena';
$activeNav = 'play';
require __DIR__ . '/includes/header.php';
?>

<main class="container arena-layout">
    <!-- Left / Primary Game Console -->
    <section class="arena-console glass-panel" aria-label="Neon Cipher Grid Game Console">
        <div class="console-topbar">
            <div class="callsign-editor">
                <label for="callsignInput" class="sr-only">Operative Callsign</label>
                <span class="input-tag">CALLSIGN</span>
                <input type="text"
                       id="callsignInput"
                       class="callsign-input"
                       maxlength="18"
                       value="<?= e($profile['callsign']) ?>"
                       placeholder="Agent Name">
                <button type="button" id="saveCallsignBtn" class="btn btn-ghost btn-xs">Save</button>
            </div>

            <div class="console-controls">
                <div class="difficulty-pills" role="group" aria-label="Select Difficulty">
                    <?php foreach (DIFFICULTIES as $key => $cfg): ?>
                        <button type="button"
                                class="diff-btn <?= $profile['difficulty'] === $key ? 'is-selected' : '' ?>"
                                data-difficulty="<?= e($key) ?>">
                            <?= e($cfg['label']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="soundToggleBtn" class="btn btn-ghost btn-xs" aria-pressed="<?= $profile['muted'] ? 'true' : 'false' ?>">
                    <?= $profile['muted'] ? 'Audio: OFF' : 'Audio: ON' ?>
                </button>
                <button type="button" id="pauseBtn" class="btn btn-ghost btn-xs" disabled>Pause</button>
            </div>
        </div>

        <!-- Live Telemetry HUD -->
        <div class="hud-grid">
            <div class="hud-card">
                <span class="hud-label">SCORE</span>
                <strong id="hudScore" class="hud-value mono-num">0</strong>
            </div>
            <div class="hud-card">
                <span class="hud-label">LEVEL / WAVE</span>
                <strong id="hudLevel" class="hud-value mono-num">LVL 1</strong>
            </div>
            <div class="hud-card">
                <span class="hud-label">COMBO</span>
                <strong id="hudCombo" class="hud-value mono-num accent-cyan">1.00&times;</strong>
            </div>
            <div class="hud-card">
                <span class="hud-label">INTEGRITY</span>
                <div id="hudShields" class="shield-row" aria-label="Remaining Shields"></div>
            </div>
        </div>

        <!-- Phase Status + Timer Progress -->
        <div class="phase-bar">
            <div class="phase-info">
                <span id="phaseBadge" class="phase-pill phase-idle">STANDBY</span>
                <span id="phasePrompt" class="phase-text">Select a protocol and initialize the breach sequence.</span>
            </div>
            <div class="timer-readout mono-num" id="timerReadout">00.0s</div>
        </div>
        <div class="timer-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100" aria-label="Wave Timer">
            <div id="timerFill" class="timer-fill"></div>
        </div>

        <!-- Interactive Cipher Grid Stage -->
        <div class="grid-stage-wrap">
            <div id="cipherGrid" class="cipher-grid grid-3" role="grid" aria-label="Cipher Decryption Grid"></div>

            <!-- Start / Briefing Overlay -->
            <div id="startOverlay" class="stage-overlay is-visible">
                <div class="overlay-card">
                    <span class="hero-badge">AEGIS VAULT BREACH</span>
                    <h2>Ready to Decrypt?</h2>
                    <p>
                        Memorize the glowing <strong>Cipher Sequence</strong> (1, 2, 3&hellip;) during the Scan Phase,
                        dodge red <strong>Firewall Traps</strong>, grab glowing <strong>Power Nodes</strong>, and click nodes in exact order.
                    </p>
                    <div class="overlay-mini-rules">
                        <span><strong>Keys:</strong> Mouse or Arrows + Enter</span>
                        <span><strong>Pulse Peek:</strong> Spacebar</span>
                        <span><strong>Pause:</strong> P</span>
                    </div>
                    <button type="button" id="startGameBtn" class="btn btn-primary btn-lg">Initialize Breach</button>
                </div>
            </div>

            <!-- Pause Overlay -->
            <div id="pauseOverlay" class="stage-overlay" hidden>
                <div class="overlay-card">
                    <span class="hero-badge">SIMULATION SUSPENDED</span>
                    <h2>Protocol Paused</h2>
                    <p>Neural link held steady. Resume when ready or restart with a different difficulty.</p>
                    <div class="overlay-actions">
                        <button type="button" id="resumeGameBtn" class="btn btn-primary">Resume Breach</button>
                        <button type="button" id="restartFromPauseBtn" class="btn btn-ghost">Abort &amp; Restart</button>
                    </div>
                </div>
            </div>

            <!-- Game Over Overlay -->
            <div id="gameOverOverlay" class="stage-overlay" hidden>
                <div class="overlay-card gameover-card">
                    <span id="overBadge" class="hero-badge">CONNECTION TERMINATED</span>
                    <h2>Breach Complete</h2>
                    <div class="over-stats">
                        <div class="over-stat">
                            <span>Final Score</span>
                            <strong id="overScore" class="mono-num">0</strong>
                        </div>
                        <div class="over-stat">
                            <span>Level Reached</span>
                            <strong id="overLevel" class="mono-num">1</strong>
                        </div>
                        <div class="over-stat">
                            <span>Accuracy</span>
                            <strong id="overAccuracy" class="mono-num">0%</strong>
                        </div>
                        <div class="over-stat">
                            <span>Peak Combo</span>
                            <strong id="overCombo" class="mono-num">1.00&times;</strong>
                        </div>
                    </div>
                    <div id="serverSyncBanner" class="sync-banner">Syncing run to PHP Leaderboard...</div>
                    <div class="overlay-actions">
                        <button type="button" id="playAgainBtn" class="btn btn-primary">Run Again</button>
                        <a href="leaderboard.php" class="btn btn-ghost">Full Leaderboard</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tactical Action Bar -->
        <div class="action-bar">
            <button type="button" id="pulsePeekBtn" class="btn btn-accent" disabled>
                Pulse Peek <span id="pulseCount" class="count-chip">1</span>
            </button>
            <div class="progress-chips">
                <span>Sequence Progress: <strong id="seqProgress" class="mono-num">0 / 0</strong></span>
                <span>Accuracy: <strong id="hudAccuracy" class="mono-num">100%</strong></span>
            </div>
        </div>
    </section>

    <!-- Right Sidebar: Live Feed & PHP Leaderboard -->
    <aside class="arena-sidebar">
        <section class="glass-panel side-panel">
            <div class="section-head">
                <h2>Tactical Event Log</h2>
                <span class="live-tag">LIVE</span>
            </div>
            <ul id="eventLog" class="event-log" aria-live="polite">
                <li class="log-info">System ready. PHP session active for <strong><?= e($profile['callsign']) ?></strong>.</li>
            </ul>
        </section>

        <section class="glass-panel side-panel">
            <div class="section-head">
                <h2>Top Operatives</h2>
                <a href="leaderboard.php" class="text-link">View All &rarr;</a>
            </div>
            <ol id="miniLeaderboard" class="mini-leaderboard">
                <?php foreach ($topScores as $idx => $row): ?>
                    <li>
                        <span class="lb-rank">#<?= $idx + 1 ?></span>
                        <span class="lb-name"><?= e((string) $row['callsign']) ?></span>
                        <span class="diff-dot diff-<?= e((string) $row['difficulty']) ?>" title="<?= e((string) $row['difficulty']) ?>"></span>
                        <strong class="lb-score mono-num"><?= number_format((int) $row['score']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="glass-panel side-panel">
            <div class="section-head">
                <h2>Quick Rules</h2>
                <a href="rules.php" class="text-link">Full Manual &rarr;</a>
            </div>
            <ul class="mini-rules">
                <li><span class="dot dot-cyan"></span> Click Cyan Cipher nodes in order <code>1 &rarr; N</code>.</li>
                <li><span class="dot dot-red"></span> Avoid Red Firewall Traps (<code>-1 Shield</code>).</li>
                <li><span class="dot dot-amber"></span> Grab Amber/Green Power nodes for time, shield, or +250 pts.</li>
                <li><span class="dot dot-purple"></span> Every 3rd wave is a <strong>+50% Surge Wave</strong>.</li>
            </ul>
        </section>
    </aside>
</main>

<script>
    window.GAME_BOOT = <?= json_encode([
        'csrfToken' => $csrfToken,
        'profile' => $profile,
        'difficulties' => DIFFICULTIES,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="assets/js/audio.js"></script>
<script src="assets/js/game.js"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
