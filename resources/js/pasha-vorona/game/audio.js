export function createAudioEngine({ enabled = true, playlist = [], onTrackChange = () => {} } = {}) {
    let context = null;
    let muted = !enabled;
    let trackIndex = 0;
    let music = null;

    function ensureContext() {
        if (!context) {
            const AudioContext = window.AudioContext ?? window.webkitAudioContext;
            if (AudioContext) context = new AudioContext();
        }
        if (context?.state === 'suspended') context.resume();
        return context;
    }

    function tone(frequency, duration = 0.08, volume = 0.04, type = 'square', slide = 0) {
        if (muted) return;
        const ctx = ensureContext();
        if (!ctx) return;
        const now = ctx.currentTime;
        const oscillator = ctx.createOscillator();
        const gain = ctx.createGain();
        oscillator.type = type;
        oscillator.frequency.setValueAtTime(frequency, now);
        oscillator.frequency.linearRampToValueAtTime(Math.max(30, frequency + slide), now + duration);
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(volume, now + 0.008);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
        oscillator.connect(gain).connect(ctx.destination);
        oscillator.start(now);
        oscillator.stop(now + duration + 0.02);
    }

    function effect(name) {
        const effects = {
            jab: () => tone(150, 0.055, 0.035, 'square', -60),
            hook: () => tone(105, 0.095, 0.055, 'sawtooth', -55),
            uppercut: () => tone(82, 0.15, 0.06, 'sawtooth', 180),
            ultimate: () => {
                tone(62, 0.45, 0.075, 'sawtooth', 210);
                window.setTimeout(() => tone(210, 0.24, 0.05, 'square', -90), 90);
            },
            hit: () => tone(72, 0.07, 0.045, 'triangle', -25),
            hurt: () => tone(52, 0.18, 0.06, 'sawtooth', -18),
            floor: () => tone(330, 0.18, 0.045, 'square', 190),
            qte: () => tone(740, 0.12, 0.035, 'square', -180),
            success: () => {
                tone(440, 0.09, 0.035, 'square', 80);
                window.setTimeout(() => tone(660, 0.13, 0.035, 'square', 100), 80);
            },
            fail: () => tone(110, 0.35, 0.055, 'sawtooth', -70),
        };
        effects[name]?.();
    }

    function selectTrack(index) {
        if (!playlist.length) return;
        trackIndex = (index + playlist.length) % playlist.length;
        if (!music) {
            music = new Audio();
            music.preload = 'metadata';
            music.volume = 0.36;
            music.addEventListener('ended', () => {
                selectTrack(trackIndex + 1);
                playMusic();
            });
        }
        music.src = playlist[trackIndex].src;
        onTrackChange(playlist[trackIndex]);
    }

    function playMusic() {
        if (muted || !playlist.length) return;
        if (!music?.src) selectTrack(trackIndex);
        music?.play().catch(() => {});
    }

    function pauseMusic() {
        music?.pause();
    }

    selectTrack(0);

    return {
        unlock() {
            ensureContext();
            playMusic();
        },
        effect,
        setEnabled(value) {
            muted = !value;
            if (muted) pauseMusic(); else playMusic();
        },
        nextTrack() {
            if (!playlist.length) return;
            selectTrack(trackIndex + 1);
            playMusic();
        },
        destroy() {
            pauseMusic();
            if (music) {
                music.removeAttribute('src');
                music.load();
            }
            music = null;
            context?.close();
            context = null;
        },
    };
}
