const NOTE_FREQUENCIES = Object.freeze({
    A4: 440.0,
    B4: 493.88,
    C5: 523.25,
    D5: 587.33,
    'D#5': 622.25,
    E5: 659.25,
});

// Public-domain melody, synthesized at runtime: no third-party recording is bundled.
const FUR_ELISE = Object.freeze([
    ['E5', 1], ['D#5', 1], ['E5', 1], ['D#5', 1], ['E5', 1], ['B4', 1], ['D5', 1], ['C5', 1],
    ['A4', 2], [null, 1], ['C5', 1], ['E5', 1], ['A4', 1], ['B4', 2], [null, 1], ['E5', 1],
    ['A4', 1], ['B4', 1], ['C5', 2], [null, 1], ['E5', 1], ['D#5', 1], ['E5', 1], ['D#5', 1],
    ['E5', 1], ['B4', 1], ['D5', 1], ['C5', 1], ['A4', 2], [null, 1], ['C5', 1], ['E5', 1],
    ['A4', 1], ['B4', 2], [null, 1], ['E5', 1], ['C5', 1], ['B4', 1], ['A4', 2], [null, 2],
]);

export class GameAudio {
    constructor() {
        this.context = null;
        this.master = null;
        this.muted = false;
        this.timer = null;
        this.noteIndex = 0;
        this.nextNoteAt = 0;
    }

    async unlock() {
        if (!this.context) {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return;

            this.context = new AudioContextClass();
            this.master = this.context.createGain();
            this.master.gain.value = this.muted ? 0 : 0.12;
            this.master.connect(this.context.destination);
        }

        if (this.context.state === 'suspended') {
            await this.context.resume();
        }

        if (!this.timer) this.startMusic();
    }

    setMuted(muted) {
        this.muted = muted;
        if (this.master && this.context) {
            this.master.gain.setTargetAtTime(muted ? 0 : 0.12, this.context.currentTime, 0.02);
        }
    }

    startMusic() {
        if (!this.context || this.timer) return;
        this.noteIndex = 0;
        this.nextNoteAt = this.context.currentTime + 0.05;
        this.scheduleMusic();
        this.timer = window.setInterval(() => this.scheduleMusic(), 120);
    }

    scheduleMusic() {
        if (!this.context || !this.master) return;

        const step = 0.14;
        while (this.nextNoteAt < this.context.currentTime + 0.5) {
            const [note, length] = FUR_ELISE[this.noteIndex];
            const duration = step * length;
            if (note) this.playTone(NOTE_FREQUENCIES[note], this.nextNoteAt, duration * 0.88, 0.055, 'square');
            this.nextNoteAt += duration;
            this.noteIndex = (this.noteIndex + 1) % FUR_ELISE.length;
        }
    }

    effect(kind) {
        if (!this.context || !this.master || this.muted) return;
        const now = this.context.currentTime;
        if (kind === 'flap') this.playTone(520, now, 0.06, 0.075, 'square', 720);
        if (kind === 'score') this.playTone(880, now, 0.09, 0.09, 'square', 1180);
        if (kind === 'hit') this.playTone(150, now, 0.22, 0.12, 'sawtooth', 70);
    }

    playTone(frequency, startAt, duration, volume, type, endFrequency = frequency) {
        const oscillator = this.context.createOscillator();
        const gain = this.context.createGain();
        oscillator.type = type;
        oscillator.frequency.setValueAtTime(frequency, startAt);
        oscillator.frequency.exponentialRampToValueAtTime(Math.max(30, endFrequency), startAt + duration);
        gain.gain.setValueAtTime(0.0001, startAt);
        gain.gain.exponentialRampToValueAtTime(volume, startAt + 0.01);
        gain.gain.exponentialRampToValueAtTime(0.0001, startAt + duration);
        oscillator.connect(gain);
        gain.connect(this.master);
        oscillator.start(startAt);
        oscillator.stop(startAt + duration + 0.02);
    }

    destroy() {
        if (this.timer) window.clearInterval(this.timer);
        this.timer = null;
        if (this.context) void this.context.close();
        this.context = null;
    }
}
