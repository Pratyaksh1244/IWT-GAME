/**
 * Procedural Web Audio API sound engine for Neon Cipher Grid.
 * Produces crisp futuristic UI & game feedback without external audio files.
 */
class CipherAudio {
    constructor(muted = false) {
        this.muted = Boolean(muted);
        this.ctx = null;
    }

    ensureContext() {
        if (this.muted) return null;
        if (!this.ctx) {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return null;
            this.ctx = new AudioCtx();
        }
        if (this.ctx.state === 'suspended') {
            this.ctx.resume().catch(() => {});
        }
        return this.ctx;
    }

    setMuted(flag) {
        this.muted = Boolean(flag);
    }

    tone(freq, duration = 0.09, type = 'sine', gainVal = 0.12, delay = 0) {
        const ctx = this.ensureContext();
        if (!ctx) return;

        const now = ctx.currentTime + delay;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = type;
        osc.frequency.setValueAtTime(freq, now);

        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(gainVal, now + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start(now);
        osc.stop(now + duration + 0.02);
    }

    playScanTick(stepIndex) {
        const scale = [440, 493.88, 554.37, 659.25, 739.99, 880, 987.77, 1108.73];
        const freq = scale[stepIndex % scale.length];
        this.tone(freq, 0.11, 'triangle', 0.1);
    }

    playDecryptHit(comboStep) {
        const base = 520 + Math.min(comboStep, 10) * 45;
        this.tone(base, 0.1, 'sine', 0.13);
        this.tone(base * 1.5, 0.08, 'triangle', 0.06, 0.03);
    }

    playPowerUp() {
        this.tone(587.33, 0.09, 'triangle', 0.12, 0);
        this.tone(783.99, 0.09, 'triangle', 0.12, 0.07);
        this.tone(1046.5, 0.16, 'sine', 0.14, 0.14);
    }

    playWaveClear() {
        [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => {
            this.tone(f, 0.14, 'triangle', 0.11, i * 0.07);
        });
    }

    playError() {
        this.tone(175, 0.18, 'sawtooth', 0.12, 0);
        this.tone(130, 0.22, 'sawtooth', 0.12, 0.09);
    }

    playPulse() {
        this.tone(880, 0.08, 'sine', 0.1, 0);
        this.tone(1320, 0.14, 'sine', 0.09, 0.06);
    }

    playGameOver() {
        [392, 349.23, 311.13, 261.63].forEach((f, i) => {
            this.tone(f, 0.24, 'sawtooth', 0.09, i * 0.12);
        });
    }
}

window.CipherAudio = CipherAudio;
