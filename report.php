<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$livePlayUrl = 'https://iwt-game.vercel.app/index.php';
$githubRepoUrl = 'https://github.com/Pratyaksh1244/IWT-GAME';

$screenshotCatalog = [
    [
        'file' => 'assets/screenshots/01-arena-start.png',
        'caption' => 'Interface 1: Play Arena — Briefing Overlay, Difficulty Protocols & HUD',
    ],
    [
        'file' => 'assets/screenshots/02-scan-phase.png',
        'caption' => 'Interface 2: Active Gameplay — Scan Phase (Cipher Sequence, Traps & Power Node)',
    ],
    [
        'file' => 'assets/screenshots/03-decrypt-phase.png',
        'caption' => 'Interface 3: Active Gameplay — Decrypt Phase, Live Timer, Combo & Event Log',
    ],
    [
        'file' => 'assets/screenshots/04-gameover-sync.png',
        'caption' => 'Interface 4: Game Over Telemetry & Real-Time PHP Leaderboard Sync',
    ],
    [
        'file' => 'assets/screenshots/05-rules-scoring.png',
        'caption' => 'Interface 5: Rules, Node Legend & Difficulty Protocol Matrix (rules.php)',
    ],
    [
        'file' => 'assets/screenshots/06-leaderboard.png',
        'caption' => 'Interface 6: Global PHP Hall of Fame & Filterable Telemetry (leaderboard.php)',
    ],
];

$codeFiles = [
    'includes/bootstrap.php' => __DIR__ . '/includes/bootstrap.php',
    'api/score.php' => __DIR__ . '/api/score.php',
    'api/profile.php' => __DIR__ . '/api/profile.php',
    'index.php' => __DIR__ . '/index.php',
    'assets/js/game.js' => __DIR__ . '/assets/js/game.js',
    'assets/js/audio.js' => __DIR__ . '/assets/js/audio.js',
    'assets/css/style.css' => __DIR__ . '/assets/css/style.css',
];

$pageTitle = 'Assignment Report';
$activeNav = 'report';
require __DIR__ . '/includes/header.php';
?>

<main class="container page-main">
    <div class="glass-panel report-toolbar no-print">
        <div>
            <strong>Assignment 2 Print-Ready Report</strong>
            <p style="margin: 0; font-size: 0.84rem; color: var(--text-secondary);">
                Fill in your Student Name, Roll Number &amp; Institution below, then click <em>Print / Save as PDF</em> for your stick-file submission.
            </p>
        </div>
        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
            <a href="index.php" class="btn btn-ghost">Back to Game</a>
        </div>
    </div>

    <article class="report-sheet">
        <header class="report-cover">
            <div class="report-kicker">Internet &amp; Web Technologies (IWT) &mdash; Assignment 2</div>
            <h1>Design and Develop a Digital Game Using Web Technologies</h1>
            <p style="margin: 0; color: #475569;">
                Original Browser-Based Interactive Game: <strong>Neon Cipher Grid (Aegis Protocol)</strong>
            </p>

            <div class="report-meta-grid">
                <div class="meta-field">
                    <label for="studentName">Student Name</label>
                    <input id="studentName" type="text" placeholder="Enter Your Full Name">
                </div>
                <div class="meta-field">
                    <label for="rollNo">Roll Number / Enrollment ID</label>
                    <input id="rollNo" type="text" placeholder="Enter Roll / Reg. No.">
                </div>
                <div class="meta-field">
                    <label for="courseName">Course / Branch &amp; Semester</label>
                    <input id="courseName" type="text" value="B.Tech / IWT Lab">
                </div>
                <div class="meta-field">
                    <label for="subDate">Date of Submission</label>
                    <input id="subDate" type="text" value="16 / 12 / 2026">
                </div>
            </div>
        </header>

        <section class="report-section">
            <h2>1. Problem Statement &amp; Technologies Used</h2>
            <p>
                <strong>Problem Statement:</strong> To design and develop an original, interactive browser-based digital game
                using HTML5, CSS3, JavaScript, and PHP featuring an attractive user interface, interactive gameplay,
                scoring functionality, and clear game rules.
            </p>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Layer</th>
                        <th>Technology</th>
                        <th>Role in Neon Cipher Grid</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Structure &amp; Semantics</td>
                        <td><strong>HTML5</strong></td>
                        <td>Semantic layout (<code>&lt;header&gt;</code>, <code>&lt;main&gt;</code>, <code>&lt;section&gt;</code>, <code>&lt;aside&gt;</code>), ARIA progress bars, and dynamic grid stage.</td>
                    </tr>
                    <tr>
                        <td>Visual Design &amp; Print</td>
                        <td><strong>CSS3</strong></td>
                        <td>Cyber-glassmorphism theme, CSS Grid responsive board (3&times;3 to 6&times;6), glow animations, and print-ready <code>@media print</code> report styling.</td>
                    </tr>
                    <tr>
                        <td>Gameplay &amp; Audio Engine</td>
                        <td><strong>JavaScript (ES6+)</strong></td>
                        <td>Two-phase state machine (Scan &amp; Decrypt), wave scaling, traps, power nodes, keyboard navigation, Web Audio API synthesizer, and Fetch API sync.</td>
                    </tr>
                    <tr>
                        <td>Server Logic &amp; Persistence</td>
                        <td><strong>PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?></strong></td>
                        <td>Session callsign tracking, CSRF token validation, difficulty config injection, REST JSON APIs (<code>api/score.php</code>, <code>api/profile.php</code>), and file-locked JSON leaderboard storage.</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="report-section">
            <h2>2. Concept and Objective of the Game</h2>
            <p>
                <strong>Concept:</strong> <em>Neon Cipher Grid</em> is an original cyber-tactical memory and pattern-decryption
                game set inside a simulated security console ("Aegis Vaults"). In each wave, a neural grid illuminates a
                numbered sequence of encrypted Cipher Nodes alongside corrupted Firewall Traps and tactical Power Nodes.
                Once the scan fades, the player races against a countdown timer to reconstruct the exact sequence.
            </p>
            <p>
                <strong>Objective:</strong> Breach as many escalating security levels as possible before losing all
                Integrity Shields, sustain high Combo Multipliers for maximum points, unlock higher rank badges
                (<em>Signal Initiate</em> to <em>Quantum Architect</em>), and compete on the persistent PHP Hall of Fame.
            </p>
        </section>

        <section class="report-section">
            <h2>3. How to Play &amp; Game Rules</h2>
            <ol>
                <li><strong>Select Callsign &amp; Protocol:</strong> Enter an operative callsign (persisted in PHP <code>$_SESSION</code>) and choose <em>Cadet</em> (4 shields), <em>Operative</em> (3 shields), or <em>Overdrive</em> (2 shields).</li>
                <li><strong>Scan Phase:</strong> Watch the grid carefully as numbered cyan Cipher Nodes (<code>1, 2, 3&hellip;</code>), red Firewall Traps (<code>!</code>), and amber Power Nodes flash briefly.</li>
                <li><strong>Decrypt Phase:</strong> Click nodes in exact ascending order (<code>1 &rarr; N</code>) using the mouse, or use <strong>Arrow Keys + Enter</strong> (or keys <code>1&ndash;9</code> on 3&times;3 grids).</li>
                <li><strong>Avoid Firewall Traps &amp; Mismatches:</strong> Clicking a wrong node or a Firewall Trap deducts <strong>1 Integrity Shield</strong> and resets the Combo Multiplier to <code>1.00&times;</code>.</li>
                <li><strong>Use Tactical Power Nodes &amp; Pulse Peek:</strong> Click amber Power Nodes anytime during decryption for <em>Overclock</em> (+4s timer), <em>Aegis Restore</em> (+1 Shield), or <em>Data Surge</em> (+250 pts). Press <strong>Pulse Peek</strong> (or <code>Space</code>) to re-flash remaining nodes for 1.2s; earn +1 Pulse charge every 3 cleared waves.</li>
                <li><strong>Grid Scaling &amp; Surge Waves:</strong> Grids expand from <code>3&times;3</code> (Levels 1&ndash;2) &rarr; <code>4&times;4</code> (Levels 3&ndash;5) &rarr; <code>5&times;5</code> (Levels 6&ndash;9) &rarr; <code>6&times;6</code> (Level 10+). Every 3rd wave is a <strong>Surge Wave</strong> awarding +50% time bonus.</li>
            </ol>
        </section>

        <section class="report-section">
            <h2>4. Scoring System</h2>
            <ul>
                <li><strong>Correct Node Decrypt:</strong> <code>100 &times; Level &times; Combo(1.00&times;&ndash;5.00&times;) &times; Difficulty Multiplier</code></li>
                <li><strong>Combo Growth:</strong> Increases by <code>+0.25&times;</code> per consecutive accurate click (capped at <code>5.00&times;</code>).</li>
                <li><strong>Wave Clear Time Bonus:</strong> <code>Remaining Seconds &times; 25 &times; Difficulty Multiplier</code> (multiplied by <code>1.5&times;</code> on Surge Waves).</li>
                <li><strong>Difficulty Multipliers:</strong> Cadet = <code>1.00&times;</code>, Operative = <code>1.35&times;</code>, Overdrive = <code>1.80&times;</code>.</li>
                <li><strong>Server Validation:</strong> At Game Over, <code>api/score.php</code> verifies the CSRF token, applies plausibility bounds, assigns a global rank &amp; badge, and stores the run in <code>data/scores.json</code>.</li>
            </ul>
        </section>

        <section class="report-section">
            <h2>5. Clickable Link to Play the Game</h2>
            <div class="report-link-box">
                <p style="margin: 0 0 0.5rem;">
                    <strong>Live Public Play Link (Deployed on Vercel — Works on Any Browser):</strong><br>
                    <a href="<?= e($livePlayUrl) ?>" target="_blank" rel="noopener"><?= e($livePlayUrl) ?></a>
                </p>
                <p style="margin: 0 0 0.5rem;">
                    <strong>Source Code Repository (GitHub):</strong><br>
                    <a href="<?= e($githubRepoUrl) ?>" target="_blank" rel="noopener"><?= e($githubRepoUrl) ?></a>
                </p>
                <p style="margin: 0; font-size: 0.84rem; color: #334155;">
                    <strong>Local Development Launch:</strong> Run <code>php -S localhost:8000</code> inside the project folder
                    and open <code>http://localhost:8000/index.php</code> (or host via XAMPP in <code>htdocs</code>).
                </p>
            </div>
        </section>

        <section class="report-section">
            <h2>6. Interface Screenshots</h2>
            <p>Below are live screenshots captured from each interface of the running PHP web application:</p>
            <div class="screenshot-grid">
                <?php foreach ($screenshotCatalog as $shot): ?>
                    <?php if (file_exists(__DIR__ . '/' . $shot['file'])): ?>
                        <figure class="shot-card">
                            <img src="<?= e($shot['file']) ?>" alt="<?= e($shot['caption']) ?>">
                            <figcaption><?= e($shot['caption']) ?></figcaption>
                        </figure>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="report-section">
            <h2>7. Source Code</h2>
            <p>Complete core source code of the PHP backend, HTML5 interface, JavaScript game engine, and CSS3 styling:</p>
            <?php foreach ($codeFiles as $label => $path): ?>
                <?php if (is_file($path)): ?>
                    <div class="code-block-wrap">
                        <div class="code-block-title"><?= e($label) ?></div>
                        <pre class="code-block"><code><?= e((string) file_get_contents($path)) ?></code></pre>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </section>
    </article>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
