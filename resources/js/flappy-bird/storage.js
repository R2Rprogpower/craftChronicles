import { BIRDS, STORAGE_KEYS } from './config';

export function loadSelectedBird() {
    try {
        const id = window.localStorage.getItem(STORAGE_KEYS.bird);
        return BIRDS.find((bird) => bird.id === id) ?? BIRDS[0];
    } catch {
        return BIRDS[0];
    }
}

export function saveSelectedBird(id) {
    try {
        window.localStorage.setItem(STORAGE_KEYS.bird, id);
    } catch {
        // The game still works when storage is unavailable.
    }
}

export function loadBestScore() {
    try {
        const value = Number.parseInt(window.localStorage.getItem(STORAGE_KEYS.best) ?? '0', 10);
        return Number.isFinite(value) && value > 0 ? value : 0;
    } catch {
        return 0;
    }
}

export function saveBestScore(score) {
    try {
        window.localStorage.setItem(STORAGE_KEYS.best, String(score));
    } catch {
        // The game still works when storage is unavailable.
    }
}

export function loadMuted() {
    try {
        return window.localStorage.getItem(STORAGE_KEYS.muted) === 'true';
    } catch {
        return false;
    }
}

export function saveMuted(muted) {
    try {
        window.localStorage.setItem(STORAGE_KEYS.muted, String(muted));
    } catch {
        // The game still works when storage is unavailable.
    }
}
