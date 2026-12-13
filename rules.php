<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Rules & Scoring';
$activeNav = 'rules';
require __DIR__ . '/includes/header.php';
?>

<main class="container page-main">
    <section class="page-hero glass-panel">
        <div class="hero-badge">OPERATIONAL MANUAL</div>
        <h1>Concept, Game Rules &amp; Scoring Matrix</h1>
        <p class="hero-lead">
            <strong>Neon Cipher Grid</strong> is an original cyber-tactical memory and pattern-decoding game.
            Memorize the encrypted node sequence during the Scan Phase, avoid Firewall Traps, harness tactical Power Nodes,
            and decrypt the vault before the security timer hits zero.
        </p>
        <div class="hero-actions">
            <a href="index.php" class="btn btn-primary">Launch Play Arena</a>
            <a href="leaderboard.php" class="btn btn-ghost">View Hall of Fame</a>
        </div>
    </section>

    <section class="rules-grid">
        <article class="glass-panel rule-card">
            <div class="rule-step">01</div>
            <h2>Game Objective</h2>
            <p>
                Breach as many Aegis Vault waves as possible while maximizing your decryption score.
                Each wave scales in grid size (from <code>3&times;3</code> up to <code>6&times;6</code>) and sequence length.
                Survive until your Integrity Shields are depleted, then submit your telemetry to the PHP Leaderboard.
            </p>
        </article>

        <article class="glass-panel rule-card">
            <div class="rule-step">02</div>
            <h2>Two-Phase Loop</h2>
            <ul class="clean-list">
                <li><strong>Scan Phase:</strong> Numbered cyan cipher nodes illuminate sequentially on the grid alongside red Firewall Traps and special Power Nodes.</li>
                <li><strong>Decrypt Phase:</strong> Click (or navigate via Arrow Keys + Enter) the cipher nodes in exact ascending order (<code>1 &rarr; 2 &rarr; 3...</code>) before the wave timer expires.</li>
                <li><strong>Surge Waves:</strong> Every 3rd wave triggers a high-stakes Vault Surge with an automatic <strong>+50% Wave Bonus</strong>.</li>
            </ul>
        </article>

        <article class="glass-panel rule-card">
            <div class="rule-step">03</div>
            <h2>Node Types &amp; Abilities</h2>
            <div class="node-legend">
                <div class="legend-item">
                    <span class="legend-swatch swatch-cipher">1</span>
                    <div>
                        <strong>Cipher Node</strong>
                        <p>Required sequence target. Decrypt in exact numeric order.</p>
                    </div>
                </div>
                <div class="legend-item">
                    <span class="legend-swatch swatch-trap">!</span>
                    <div>
                        <strong>Firewall Trap</strong>
                        <p>Corrupted decoy node. Clicking it costs 1 Shield &amp; resets combo.</p>
                    </div>
                </div>
                <div class="legend-item">
                    <span class="legend-swatch swatch-power">+</span>
                    <div>
                        <strong>Tactical Power Node</strong>
                        <p>Optional bonus tile: <em>Overclock</em> (+4s timer), <em>Aegis</em> (+1 Shield), or <em>Surge</em> (+250 pts).</p>
                    </div>
                </div>
                <div class="legend-item">
                    <span class="legend-swatch swatch-pulse">P</span>
                    <div>
                        <strong>Pulse Peek Ability</strong>
                        <p>Press <strong>Pulse Peek</strong> (or <code>Space</code>) to re-flash remaining cipher nodes for 1.2s.</p>
                    </div>
                </div>
            </div>
        </article>

        <article class="glass-panel rule-card">
            <div class="rule-step">04</div>
            <h2>Scoring Formula</h2>
            <div class="formula-box">
                <code>Node Points = 100 &times; Level &times; Combo(1.0x&ndash;5.0x) &times; Difficulty</code>
                <code>Wave Clear = Remaining Seconds &times; 25 &times; Difficulty</code>
                <code>Surge Wave = +50% Bonus on Wave Clear</code>
            </div>
            <ul class="clean-list">
                <li><strong>Combo Multiplier:</strong> Starts at <code>1.0x</code> and grows by <code>+0.25x</code> per consecutive accurate click (max <code>5.0x</code>).</li>
                <li><strong>Penalties:</strong> Wrong node, Firewall Trap, or timer timeout costs <strong>1 Integrity Shield</strong> and resets combo to <code>1.0x</code>.</li>
                <li><strong>Rank Badges:</strong> Earn titles from <em>Signal Initiate</em> up to <em>Quantum Architect</em> (12,000+ pts).</li>
            </ul>
        </article>
    </section>

    <section class="glass-panel matrix-section">
        <div class="section-head">
            <h2>Difficulty Protocol Matrix</h2>
            <span class="badge-pill">Served dynamically by PHP</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Protocol</th>
                        <th>Role</th>
                        <th>Starting Shields</th>
                        <th>Wave Timer</th>
                        <th>Start Sequence</th>
                        <th>Trap Density</th>
                        <th>Score Multiplier</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (DIFFICULTIES as $key => $cfg): ?>
                        <tr>
                            <td>
                                <span class="diff-pill diff-<?= e($key) ?>"><?= e($cfg['label']) ?></span>
                            </td>
                            <td><?= e($cfg['subtitle']) ?></td>
                            <td><?= (int) $cfg['shields'] ?> Shields</td>
                            <td><?= (int) $cfg['waveSeconds'] ?>s</td>
                            <td><?= (int) $cfg['startLength'] ?> Nodes</td>
                            <td><?= (int) round($cfg['trapChance'] * 100) ?>%</td>
                            <td><strong><?= number_format((float) $cfg['scoreMultiplier'], 2) ?>&times;</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
