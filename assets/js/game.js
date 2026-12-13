/**
 * Neon Cipher Grid — Core Game Engine
 * Manages state machine, grid generation, scan/decrypt phases, power nodes,
 * keyboard controls, scoring math, and PHP REST API synchronization.
 */
(() => {
    const boot = window.GAME_BOOT || {};
    const DIFFICULTIES = boot.difficulties || {};
    const CSRF_TOKEN = boot.csrfToken || '';

    const POWER_TYPES = [
        { id: 'time', glyph: '+4s', label: 'Overclock (+4s Timer)' },
        { id: 'shield', glyph: '+1S', label: 'Aegis Restore (+1 Shield)' },
        { id: 'surge', glyph: '+250', label: 'Data Surge (+250 Pts)' },
    ];

    const els = {
        callsignInput: document.getElementById('callsignInput'),
        saveCallsignBtn: document.getElementById('saveCallsignBtn'),
        headerCallsign: document.getElementById('headerCallsign'),
        diffButtons: Array.from(document.querySelectorAll('.diff-btn')),
        soundToggleBtn: document.getElementById('soundToggleBtn'),
        pauseBtn: document.getElementById('pauseBtn'),
        hudScore: document.getElementById('hudScore'),
        hudLevel: document.getElementById('hudLevel'),
        hudCombo: document.getElementById('hudCombo'),
        hudShields: document.getElementById('hudShields'),
        phaseBadge: document.getElementById('phaseBadge'),
        phasePrompt: document.getElementById('phasePrompt'),
        timerReadout: document.getElementById('timerReadout'),
        timerFill: document.getElementById('timerFill'),
        cipherGrid: document.getElementById('cipherGrid'),
        startOverlay: document.getElementById('startOverlay'),
        pauseOverlay: document.getElementById('pauseOverlay'),
        gameOverOverlay: document.getElementById('gameOverOverlay'),
        startGameBtn: document.getElementById('startGameBtn'),
        resumeGameBtn: document.getElementById('resumeGameBtn'),
        restartFromPauseBtn: document.getElementById('restartFromPauseBtn'),
        playAgainBtn: document.getElementById('playAgainBtn'),
        pulsePeekBtn: document.getElementById('pulsePeekBtn'),
        pulseCount: document.getElementById('pulseCount'),
        seqProgress: document.getElementById('seqProgress'),
        hudAccuracy: document.getElementById('hudAccuracy'),
        eventLog: document.getElementById('eventLog'),
        miniLeaderboard: document.getElementById('miniLeaderboard'),
        overScore: document.getElementById('overScore'),
        overLevel: document.getElementById('overLevel'),
        overAccuracy: document.getElementById('overAccuracy'),
        overCombo: document.getElementById('overCombo'),
        overBadge: document.getElementById('overBadge'),
        serverSyncBanner: document.getElementById('serverSyncBanner'),
    };

    const audio = new window.CipherAudio(Boolean(boot.profile?.muted));

    const state = {
        phase: 'idle', // idle | scanning | decrypting | paused | gameover
        pausedFrom: null,
        difficulty: boot.profile?.difficulty || 'operative',
        callsign: boot.profile?.callsign || 'Agent',
        score: 0,
        level: 1,
        wavesCleared: 0,
        shields: 3,
        maxShields: 4,
        combo: 1.0,
        maxCombo: 1.0,
        pulseCharges: 1,
        gridSize: 3,
        sequence: [],
        traps: new Set(),
        powerNode: null, // { index, type }
        nextStep: 0,
        correctClicks: 0,
        totalClicks: 0,
        timeLeft: 20,
        waveDuration: 20,
        focusedCell: 0,
        timerHandle: null,
        scanTimers: [],
        lastTickTs: 0,
    };

    function getDiffConfig() {
        return DIFFICULTIES[state.difficulty] || DIFFICULTIES.operative;
    }

    function addLog(message, tone = 'info') {
        const li = document.createElement('li');
        li.className = `log-${tone}`;
        li.innerHTML = message;
        els.eventLog.prepend(li);
        while (els.eventLog.children.length > 9) {
            els.eventLog.removeChild(els.eventLog.lastElementChild);
        }
    }

    function setOverlay(name) {
        const map = {
            start: els.startOverlay,
            pause: els.pauseOverlay,
            gameover: els.gameOverOverlay,
        };
        Object.entries(map).forEach(([key, node]) => {
            const show = key === name;
            node.hidden = !show;
            node.classList.toggle('is-visible', show);
        });
    }

    function computeAccuracy() {
        if (state.totalClicks === 0) return 100.0;
        return Math.round((state.correctClicks / state.totalClicks) * 1000) / 10;
    }

    function updateHud() {
        const cfg = getDiffConfig();
        els.hudScore.textContent = state.score.toLocaleString();
        const isSurge = state.level % 3 === 0;
        els.hudLevel.textContent = isSurge ? `LVL ${state.level} ⚡` : `LVL ${state.level}`;
        els.hudCombo.textContent = `${state.combo.toFixed(2)}×`;
        els.pulseCount.textContent = String(state.pulseCharges);
        els.pulsePeekBtn.disabled = !(state.phase === 'decrypting' && state.pulseCharges > 0);
        els.pauseBtn.disabled = !(state.phase === 'scanning' || state.phase === 'decrypting');

        els.seqProgress.textContent = `${state.nextStep} / ${state.sequence.length}`;
        els.hudAccuracy.textContent = `${computeAccuracy().toFixed(1)}%`;

        els.hudShields.innerHTML = '';
        for (let i = 0; i < cfg.shields + 1; i++) {
            const pip = document.createElement('span');
            pip.className = 'shield-pip';
            if (i < state.shields) {
                pip.classList.add('is-active');
            } else if (i >= cfg.shields && state.shields <= cfg.shields) {
                continue;
            }
            els.hudShields.appendChild(pip);
        }

        const pct = state.waveDuration > 0 ? Math.max(0, (state.timeLeft / state.waveDuration) * 100) : 0;
        els.timerFill.style.width = `${pct}%`;
        els.timerFill.classList.toggle('is-danger', pct <= 28);
        els.timerReadout.textContent = `${Math.max(0, state.timeLeft).toFixed(1)}s`;
    }

    function setPhaseBanner(badgeText, badgeClass, promptText) {
        els.phaseBadge.textContent = badgeText;
        els.phaseBadge.className = `phase-pill ${badgeClass}`;
        els.phasePrompt.textContent = promptText;
    }

    function clearAsyncTimers() {
        if (state.timerHandle) {
            cancelAnimationFrame(state.timerHandle);
            state.timerHandle = null;
        }
        state.scanTimers.forEach((id) => clearTimeout(id));
        state.scanTimers = [];
    }

    function computeGridSize(level) {
        if (level <= 2) return 3;
        if (level <= 5) return 4;
        if (level <= 9) return 5;
        return 6;
    }

    function shuffle(arr) {
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
        return arr;
    }

    function renderGridCells() {
        const total = state.gridSize * state.gridSize;
        els.cipherGrid.innerHTML = '';
        els.cipherGrid.className = `cipher-grid grid-${state.gridSize}`;

        for (let i = 0; i < total; i++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cipher-node';
            btn.dataset.index = String(i);
            btn.setAttribute('aria-label', `Grid node ${i + 1}`);
            btn.innerHTML = '<span class="node-core"></span><span class="node-label"></span>';
            btn.addEventListener('click', () => handleNodeClick(i));
            els.cipherGrid.appendChild(btn);
        }
        state.focusedCell = 0;
        highlightFocusCell();
    }

    function getNodeEl(index) {
        return els.cipherGrid.querySelector(`.cipher-node[data-index="${index}"]`);
    }

    function highlightFocusCell() {
        els.cipherGrid.querySelectorAll('.cipher-node').forEach((n) => n.classList.remove('is-kbd-focus'));
        const target = getNodeEl(state.focusedCell);
        if (target) target.classList.add('is-kbd-focus');
    }

    function generateWave() {
        const cfg = getDiffConfig();
        state.gridSize = computeGridSize(state.level);
        const totalCells = state.gridSize * state.gridSize;

        const seqLen = Math.min(totalCells - 2, cfg.startLength + Math.floor((state.level - 1) * 0.85));
        const pool = shuffle(Array.from({ length: totalCells }, (_, i) => i));

        state.sequence = pool.slice(0, seqLen);
        state.nextStep = 0;
        state.traps = new Set();
        state.powerNode = null;

        let cursor = seqLen;
        const maxTraps = Math.max(1, Math.floor((totalCells - seqLen) * cfg.trapChance));
        for (let t = 0; t < maxTraps && cursor < pool.length; t++) {
            state.traps.add(pool[cursor++]);
        }

        if (cursor < pool.length && Math.random() < cfg.powerChance + (state.level % 2 === 0 ? 0.15 : 0)) {
            const pType = POWER_TYPES[Math.floor(Math.random() * POWER_TYPES.length)];
            state.powerNode = { index: pool[cursor++], type: pType, collected: false };
        }

        state.waveDuration = Math.max(10, cfg.waveSeconds - Math.floor((state.level - 1) * 0.45) + Math.floor(seqLen * 0.4));
        state.timeLeft = state.waveDuration;

        renderGridCells();
        startScanPhase();
    }

    function startScanPhase() {
        clearAsyncTimers();
        state.phase = 'scanning';
        const cfg = getDiffConfig();
        const stepMs = Math.max(360, cfg.scanMsBase - (state.level - 1) * 28);

        const isSurge = state.level % 3 === 0;
        setPhaseBanner(
            isSurge ? 'SURGE SCAN' : 'SCANNING',
            'phase-scan',
            isSurge
                ? `Vault Surge Wave ${state.level}! Memorize ${state.sequence.length} nodes (+50% wave bonus).`
                : `Memorize sequence of ${state.sequence.length} nodes and avoid red Firewall Traps.`
        );
        updateHud();

        // Reveal traps & power node briefly at the start of the scan
        state.traps.forEach((idx) => {
            const el = getNodeEl(idx);
            if (el) {
                el.classList.add('is-trap-preview');
                el.querySelector('.node-label').textContent = '!';
            }
        });

        if (state.powerNode) {
            const pEl = getNodeEl(state.powerNode.index);
            if (pEl) {
                pEl.classList.add('is-power-preview');
                pEl.querySelector('.node-label').textContent = state.powerNode.type.glyph;
            }
        }

        state.sequence.forEach((cellIdx, order) => {
            const tId = setTimeout(() => {
                if (state.phase !== 'scanning') return;
                const el = getNodeEl(cellIdx);
                if (el) {
                    el.classList.add('is-scan-active');
                    el.querySelector('.node-label').textContent = String(order + 1);
                    audio.playScanTick(order);
                }
            }, 350 + order * stepMs);
            state.scanTimers.push(tId);
        });

        const totalScanTime = 350 + state.sequence.length * stepMs + 650;
        const endId = setTimeout(() => {
            if (state.phase !== 'scanning') return;
            beginDecryptPhase();
        }, totalScanTime);
        state.scanTimers.push(endId);
    }

    function concealGridForDecrypt() {
        els.cipherGrid.querySelectorAll('.cipher-node').forEach((el) => {
            const idx = Number(el.dataset.index);
            el.classList.remove('is-scan-active', 'is-trap-preview');
            if (!el.classList.contains('is-decrypted')) {
                el.querySelector('.node-label').textContent = '';
            }
            if (state.powerNode && !state.powerNode.collected && state.powerNode.index === idx) {
                el.classList.add('is-power-live');
                el.querySelector('.node-label').textContent = state.powerNode.type.glyph;
            } else {
                el.classList.remove('is-power-preview', 'is-power-live');
            }
        });
    }

    function beginDecryptPhase() {
        state.phase = 'decrypting';
        concealGridForDecrypt();
        setPhaseBanner(
            'DECRYPTING',
            'phase-decrypt',
            `Click nodes 1 → ${state.sequence.length} in exact order before timer expires!`
        );
        updateHud();
        startWaveTimer();
    }

    function startWaveTimer() {
        state.lastTickTs = performance.now();
        const tick = (now) => {
            if (state.phase !== 'decrypting') return;
            const dt = (now - state.lastTickTs) / 1000;
            state.lastTickTs = now;
            state.timeLeft -= dt;

            if (state.timeLeft <= 0) {
                state.timeLeft = 0;
                updateHud();
                handleWaveTimeout();
                return;
            }
            updateHud();
            state.timerHandle = requestAnimationFrame(tick);
        };
        state.timerHandle = requestAnimationFrame(tick);
    }

    function handleNodeClick(index) {
        if (state.phase !== 'decrypting') return;
        const el = getNodeEl(index);
        if (!el || el.classList.contains('is-decrypted')) return;

        // Power Node pickup (optional, does not count against sequence)
        if (state.powerNode && !state.powerNode.collected && state.powerNode.index === index) {
            state.powerNode.collected = true;
            el.classList.remove('is-power-live', 'is-power-preview');
            el.classList.add('is-power-used');
            el.querySelector('.node-label').textContent = '✓';
            applyPowerNode(state.powerNode.type);
            updateHud();
            return;
        }

        state.totalClicks += 1;
        const expectedIndex = state.sequence[state.nextStep];

        if (index === expectedIndex) {
            state.correctClicks += 1;
            state.nextStep += 1;
            const cfg = getDiffConfig();
            const earned = Math.round(100 * state.level * state.combo * cfg.scoreMultiplier);
            state.score += earned;
            state.combo = Math.min(5.0, Math.round((state.combo + 0.25) * 100) / 100);
            if (state.combo > state.maxCombo) state.maxCombo = state.combo;

            el.classList.add('is-decrypted');
            el.querySelector('.node-label').textContent = String(state.nextStep);
            audio.playDecryptHit(state.nextStep);

            if (state.nextStep >= state.sequence.length) {
                completeWave();
            } else {
                updateHud();
            }
            return;
        }

        // Wrong node or Firewall Trap
        const isTrap = state.traps.has(index);
        state.combo = 1.0;
        state.shields -= 1;
        audio.playError();

        el.classList.add(isTrap ? 'is-trap-triggered' : 'is-wrong-flash');
        el.querySelector('.node-label').textContent = isTrap ? 'TRAP' : '✕';
        setTimeout(() => {
            if (el.classList.contains('is-wrong-flash')) {
                el.classList.remove('is-wrong-flash');
                el.querySelector('.node-label').textContent = '';
            }
        }, 550);

        addLog(
            isTrap
                ? `Firewall Trap triggered on Level ${state.level}! (-1 Shield, Combo reset)`
                : `Sequence mismatch on Level ${state.level}. (-1 Shield, Combo reset)`,
            'danger'
        );

        if (state.shields <= 0) {
            triggerGameOver('Integrity shields depleted.');
        } else {
            updateHud();
        }
    }

    function applyPowerNode(pType) {
        audio.playPowerUp();
        if (pType.id === 'time') {
            state.timeLeft = Math.min(state.waveDuration + 6, state.timeLeft + 4);
            addLog(`Power Node: <strong>Overclock</strong> (+4.0s added to timer).`, 'good');
        } else if (pType.id === 'shield') {
            const cap = getDiffConfig().shields + 1;
            if (state.shields < cap) {
                state.shields += 1;
                addLog(`Power Node: <strong>Aegis Restore</strong> (+1 Integrity Shield).`, 'good');
            } else {
                state.score += 150;
                addLog(`Shields full — Aegis converted to <strong>+150 Bonus Pts</strong>.`, 'good');
            }
        } else if (pType.id === 'surge') {
            state.score += 250;
            addLog(`Power Node: <strong>Data Surge</strong> (+250 Bonus Pts).`, 'good');
        }
    }

    function completeWave() {
        clearAsyncTimers();
        const cfg = getDiffConfig();
        const isSurge = state.level % 3 === 0;
        let timeBonus = Math.round(state.timeLeft * 25 * cfg.scoreMultiplier);
        if (isSurge) {
            timeBonus = Math.round(timeBonus * 1.5);
        }
        state.score += timeBonus;
        state.wavesCleared += 1;

        if (state.wavesCleared % 3 === 0) {
            state.pulseCharges += 1;
            addLog(`Vault Surge cleared! Earned <strong>+1 Pulse Peek</strong> charge &amp; +${timeBonus} time bonus.`, 'good');
        } else {
            addLog(`Wave ${state.level} decrypted (+${timeBonus} time bonus).`, 'good');
        }

        audio.playWaveClear();
        state.level += 1;
        setPhaseBanner('VAULT BREACHED', 'phase-clear', `Advancing to Level ${state.level}...`);
        updateHud();

        const nextTimer = setTimeout(() => {
            if (state.phase !== 'gameover') {
                generateWave();
            }
        }, 900);
        state.scanTimers.push(nextTimer);
    }

    function handleWaveTimeout() {
        clearAsyncTimers();
        state.shields -= 1;
        state.combo = 1.0;
        audio.playError();
        addLog(`Timer expired on Level ${state.level}! (-1 Shield, re-scanning wave)`, 'danger');

        if (state.shields <= 0) {
            triggerGameOver('Wave timer expired with zero shields remaining.');
            return;
        }
        startScanPhase();
    }

    function usePulsePeek() {
        if (state.phase !== 'decrypting' || state.pulseCharges <= 0) return;
        state.pulseCharges -= 1;
        audio.playPulse();
        addLog(`Activated <strong>Pulse Peek</strong> — remaining nodes revealed for 1.2s.`, 'info');

        for (let step = state.nextStep; step < state.sequence.length; step++) {
            const idx = state.sequence[step];
            const el = getNodeEl(idx);
            if (el) {
                el.classList.add('is-pulse-reveal');
                el.querySelector('.node-label').textContent = String(step + 1);
            }
        }
        updateHud();

        const hideId = setTimeout(() => {
            for (let step = state.nextStep; step < state.sequence.length; step++) {
                const idx = state.sequence[step];
                const el = getNodeEl(idx);
                if (el && !el.classList.contains('is-decrypted')) {
                    el.classList.remove('is-pulse-reveal');
                    el.querySelector('.node-label').textContent = '';
                }
            }
        }, 1200);
        state.scanTimers.push(hideId);
    }

    function startNewGame() {
        clearAsyncTimers();
        const cfg = getDiffConfig();
        state.score = 0;
        state.level = 1;
        state.wavesCleared = 0;
        state.shields = cfg.shields;
        state.combo = 1.0;
        state.maxCombo = 1.0;
        state.pulseCharges = 1;
        state.correctClicks = 0;
        state.totalClicks = 0;

        setOverlay(null);
        addLog(`Breach initialized under <strong>${cfg.label}</strong> protocol.`, 'info');
        generateWave();
    }

    function togglePause() {
        if (state.phase === 'scanning' || state.phase === 'decrypting') {
            state.pausedFrom = state.phase;
            clearAsyncTimers();
            state.phase = 'paused';
            setPhaseBanner('PAUSED', 'phase-idle', 'Simulation suspended.');
            setOverlay('pause');
            updateHud();
        } else if (state.phase === 'paused') {
            setOverlay(null);
            if (state.pausedFrom === 'scanning') {
                startScanPhase();
            } else {
                state.phase = 'decrypting';
                setPhaseBanner('DECRYPTING', 'phase-decrypt', `Click nodes 1 → ${state.sequence.length} in exact order!`);
                startWaveTimer();
                updateHud();
            }
        }
    }

    async function triggerGameOver(reason) {
        clearAsyncTimers();
        state.phase = 'gameover';
        audio.playGameOver();
        setPhaseBanner('TERMINATED', 'phase-danger', reason);

        const accuracy = computeAccuracy();
        els.overScore.textContent = state.score.toLocaleString();
        els.overLevel.textContent = String(state.level);
        els.overAccuracy.textContent = `${accuracy.toFixed(1)}%`;
        els.overCombo.textContent = `${state.maxCombo.toFixed(2)}×`;
        els.overBadge.textContent = 'SYNCING TELEMETRY...';
        els.serverSyncBanner.textContent = 'Submitting score to PHP backend...';
        els.serverSyncBanner.className = 'sync-banner';

        setOverlay('gameover');
        updateHud();

        try {
            const res = await fetch('api/score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: CSRF_TOKEN,
                    callsign: state.callsign,
                    difficulty: state.difficulty,
                    score: state.score,
                    level: state.level,
                    waves: state.wavesCleared,
                    accuracy,
                    max_combo: state.maxCombo,
                }),
            });
            const data = await res.json();
            if (data.ok) {
                els.overBadge.textContent = data.badge?.title?.toUpperCase() || 'RUN RECORDED';
                const pbNote = data.is_personal_best ? ' • NEW PERSONAL BEST!' : '';
                els.serverSyncBanner.textContent = `Saved to PHP Leaderboard — Global Rank #${data.rank} of ${data.total_entries}${pbNote}`;
                els.serverSyncBanner.classList.add('is-success');
                refreshMiniLeaderboard(data.top_scores || []);
                if (data.profile) {
                    const bestEl = document.querySelector('.agent-best');
                    if (bestEl) bestEl.textContent = `PB ${Number(data.profile.best_score).toLocaleString()}`;
                }
            } else {
                els.serverSyncBanner.textContent = data.error || 'Could not save score.';
                els.serverSyncBanner.classList.add('is-error');
            }
        } catch (err) {
            els.serverSyncBanner.textContent = 'Network error syncing with PHP API.';
            els.serverSyncBanner.classList.add('is-error');
        }
    }

    function refreshMiniLeaderboard(scores) {
        if (!Array.isArray(scores) || !scores.length) return;
        els.miniLeaderboard.innerHTML = '';
        scores.slice(0, 6).forEach((row, idx) => {
            const li = document.createElement('li');
            li.innerHTML = `
                <span class="lb-rank">#${idx + 1}</span>
                <span class="lb-name"></span>
                <span class="diff-dot diff-${row.difficulty}"></span>
                <strong class="lb-score mono-num">${Number(row.score).toLocaleString()}</strong>
            `;
            li.querySelector('.lb-name').textContent = row.callsign;
            els.miniLeaderboard.appendChild(li);
        });
    }

    async function syncProfile(partial) {
        try {
            const res = await fetch('api/profile.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf_token: CSRF_TOKEN, ...partial }),
            });
            const data = await res.json();
            if (data.ok && data.profile) {
                state.callsign = data.profile.callsign;
                els.callsignInput.value = data.profile.callsign;
                els.headerCallsign.textContent = data.profile.callsign;
            }
        } catch (_) {
            // Silent fallback if offline
        }
    }

    // Event Bindings
    els.startGameBtn.addEventListener('click', startNewGame);
    els.playAgainBtn.addEventListener('click', startNewGame);
    els.pauseBtn.addEventListener('click', togglePause);
    els.resumeGameBtn.addEventListener('click', togglePause);
    els.restartFromPauseBtn.addEventListener('click', startNewGame);
    els.pulsePeekBtn.addEventListener('click', usePulsePeek);

    els.saveCallsignBtn.addEventListener('click', () => {
        const val = els.callsignInput.value.trim();
        if (!val) return;
        syncProfile({ callsign: val }).then(() => {
            addLog(`Operative callsign updated to <strong>${els.callsignInput.value}</strong>.`, 'info');
        });
    });

    els.diffButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (state.phase === 'scanning' || state.phase === 'decrypting') {
                addLog('Pause or finish the current breach before switching protocol.', 'info');
                return;
            }
            const nextDiff = btn.dataset.difficulty;
            if (!DIFFICULTIES[nextDiff]) return;
            state.difficulty = nextDiff;
            els.diffButtons.forEach((b) => b.classList.toggle('is-selected', b === btn));
            syncProfile({ difficulty: nextDiff });
            updateHud();
            addLog(`Protocol switched to <strong>${DIFFICULTIES[nextDiff].label}</strong>.`, 'info');
        });
    });

    els.soundToggleBtn.addEventListener('click', () => {
        const nextMuted = !audio.muted;
        audio.setMuted(nextMuted);
        els.soundToggleBtn.textContent = nextMuted ? 'Audio: OFF' : 'Audio: ON';
        els.soundToggleBtn.setAttribute('aria-pressed', String(nextMuted));
        syncProfile({ muted: nextMuted });
    });

    document.addEventListener('keydown', (ev) => {
        if (document.activeElement === els.callsignInput) return;

        if (ev.key === 'p' || ev.key === 'P') {
            if (state.phase === 'scanning' || state.phase === 'decrypting' || state.phase === 'paused') {
                ev.preventDefault();
                togglePause();
            }
            return;
        }

        if (ev.code === 'Space' && state.phase === 'decrypting') {
            ev.preventDefault();
            usePulsePeek();
            return;
        }

        if (state.phase !== 'decrypting') return;
        const size = state.gridSize;
        const total = size * size;

        if (ev.key === 'ArrowRight') {
            ev.preventDefault();
            state.focusedCell = (state.focusedCell + 1) % total;
            highlightFocusCell();
        } else if (ev.key === 'ArrowLeft') {
            ev.preventDefault();
            state.focusedCell = (state.focusedCell - 1 + total) % total;
            highlightFocusCell();
        } else if (ev.key === 'ArrowDown') {
            ev.preventDefault();
            state.focusedCell = (state.focusedCell + size) % total;
            highlightFocusCell();
        } else if (ev.key === 'ArrowUp') {
            ev.preventDefault();
            state.focusedCell = (state.focusedCell - size + total) % total;
            highlightFocusCell();
        } else if (ev.key === 'Enter') {
            ev.preventDefault();
            handleNodeClick(state.focusedCell);
        } else if (size === 3 && /^[1-9]$/.test(ev.key)) {
            handleNodeClick(Number(ev.key) - 1);
        }
    });

    // Initial standby render
    renderGridCells();
    updateHud();
})();
