import { STORAGE_KEY } from './config.js';

export const DEFAULT_SETTINGS = Object.freeze({
    bestFloor: 0,
    bestScore: 0,
    musicEnabled: true,
    effectsEnabled: true,
    reducedGore: false,
});

export function loadSettings(storage = window.localStorage) {
    try {
        const value = JSON.parse(storage.getItem(STORAGE_KEY) ?? '{}');
        return {
            ...DEFAULT_SETTINGS,
            bestFloor: Number.isFinite(value.bestFloor) ? Math.max(0, value.bestFloor) : 0,
            bestScore: Number.isFinite(value.bestScore) ? Math.max(0, value.bestScore) : 0,
            musicEnabled: value.musicEnabled !== false,
            effectsEnabled: value.effectsEnabled !== false,
            reducedGore: value.reducedGore === true,
        };
    } catch {
        return { ...DEFAULT_SETTINGS };
    }
}

export function saveSettings(next, storage = window.localStorage) {
    const value = { ...DEFAULT_SETTINGS, ...next };
    storage.setItem(STORAGE_KEY, JSON.stringify(value));
    return value;
}
