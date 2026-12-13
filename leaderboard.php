<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$difficulty = strtolower(trim((string) ($_GET['difficulty'] ?? 'all')));
if ($difficulty !== 'all' && !isset(DIFFICULTIES[$difficulty])) {
    $difficulty = 'all';
}
$search = trim((string) ($_GET['q'] ?? ''));

$allScores = loadScores();
$filtered = filterScores($allScores, $difficulty, $search);
$summary = computeScoreSummary($filtered);
$topThree = array_slice($filtered, 0, 3);

$pageTitle = 'Leaderboard';
$activeNav = 'leaderboard';
require __DIR__ . '/includes/header.php';
?>

<main class="container page-main">
    <section class="page-hero glass-panel">
        <div class="hero-badge">PHP PERSISTENT TELEMETRY</div>
        <h1>Global Cipher Hall of Fame</h1>
        <p class="hero-lead">
            Ranked runs stored server-side via PHP in <code>data/scores.json</code> with atomic file locking,
            server-side verification, and dynamic filtering.
        </p>

        <div class="telemetry-strip">
            <div class="telemetry-stat">
                <span class="t-label">Matching Runs</span>
                <strong class="t-val"><?= (int) $summary['total_runs'] ?></strong>
            </div>
            <div class="telemetry-stat">
                <span class="t-label">Highest Score</span>
                <strong class="t-val"><?= number_format((int) $summary['top_score']) ?></strong>
            </div>
            <div class="telemetry-stat">
                <span class="t-label">Deepest Level</span>
                <strong class="t-val">LVL <?= (int) $summary['highest_level'] ?></strong>
            </div>
            <div class="telemetry-stat">
                <span class="t-label">Mean Accuracy</span>
                <strong class="t-val"><?= number_format((float) $summary['avg_accuracy'], 1) ?>%</strong>
            </div>
        </div>
    </section>

    <section class="glass-panel filter-bar">
        <form method="GET" action="leaderboard.php" class="filter-form">
            <div class="filter-tabs" role="group" aria-label="Filter by difficulty">
                <a href="leaderboard.php?difficulty=all<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
                   class="filter-tab <?= $difficulty === 'all' ? 'is-active' : '' ?>">All Protocols</a>
                <?php foreach (DIFFICULTIES as $key => $cfg): ?>
                    <a href="leaderboard.php?difficulty=<?= e($key) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
                       class="filter-tab <?= $difficulty === $key ? 'is-active' : '' ?>"><?= e($cfg['label']) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="search-group">
                <input type="hidden" name="difficulty" value="<?= e($difficulty) ?>">
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search callsign..." aria-label="Search callsign" class="text-input">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <?php if ($search !== '' || $difficulty !== 'all'): ?>
                    <a href="leaderboard.php" class="btn btn-ghost btn-sm">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <?php if (!empty($topThree)): ?>
        <section class="podium-grid">
            <?php foreach ($topThree as $idx => $entry): ?>
                <?php $badge = getBadgeForScore((int) $entry['score']); ?>
                <article class="glass-panel podium-card podium-rank-<?= $idx + 1 ?>">
                    <div class="podium-medal">#<?= $idx + 1 ?></div>
                    <div class="podium-callsign"><?= e((string) $entry['callsign']) ?></div>
                    <div class="podium-score"><?= number_format((int) $entry['score']) ?> <span>PTS</span></div>
                    <div class="podium-meta">
                        <span class="diff-pill diff-<?= e((string) $entry['difficulty']) ?>">
                            <?= e(DIFFICULTIES[$entry['difficulty']]['label'] ?? ucfirst((string) $entry['difficulty'])) ?>
                        </span>
                        <span>LVL <?= (int) $entry['level'] ?></span>
                        <span><?= number_format((float) $entry['accuracy'], 1) ?>% ACC</span>
                    </div>
                    <div class="rank-badge <?= e($badge['tier']) ?>"><?= e($badge['title']) ?></div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="glass-panel matrix-section">
        <div class="section-head">
            <h2>Ranked Mission Logs</h2>
            <a href="index.php" class="btn btn-primary btn-sm">Play New Run</a>
        </div>

        <?php if (empty($filtered)): ?>
            <div class="empty-state">
                <p>No runs matched your current filter. Try resetting filters or setting a new record in the arena!</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Operative</th>
                            <th>Protocol</th>
                            <th>Score</th>
                            <th>Level</th>
                            <th>Waves</th>
                            <th>Max Combo</th>
                            <th>Accuracy</th>
                            <th>Rank Title</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filtered as $idx => $row): ?>
                            <?php $badge = getBadgeForScore((int) $row['score']); ?>
                            <tr>
                                <td><strong>#<?= $idx + 1 ?></strong></td>
                                <td><?= e((string) $row['callsign']) ?></td>
                                <td>
                                    <span class="diff-pill diff-<?= e((string) $row['difficulty']) ?>">
                                        <?= e(DIFFICULTIES[$row['difficulty']]['label'] ?? ucfirst((string) $row['difficulty'])) ?>
                                    </span>
                                </td>
                                <td class="mono-num"><strong><?= number_format((int) $row['score']) ?></strong></td>
                                <td class="mono-num">LVL <?= (int) $row['level'] ?></td>
                                <td class="mono-num"><?= (int) $row['waves'] ?></td>
                                <td class="mono-num"><?= number_format((float) $row['max_combo'], 2) ?>&times;</td>
                                <td class="mono-num"><?= number_format((float) $row['accuracy'], 1) ?>%</td>
                                <td><span class="rank-badge <?= e($badge['tier']) ?>"><?= e($badge['title']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
