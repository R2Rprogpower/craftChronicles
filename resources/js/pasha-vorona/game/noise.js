export function createNoiseState() {
    return { value: 0, triggered: false, max: 0 };
}

export function addComboNoise(state, combo, attack = 'q') {
    const attackNoise = { q: 2, w: 5, e: 7, r: 16, f: 24 }[attack] ?? 2;
    const gain = attackNoise + Math.max(0, combo - 2) * 1.5;
    const value = Math.min(100, state.value + gain);
    return { ...state, value, max: Math.max(state.max, value) };
}

export function decayNoise(state, dt, comboActive) {
    if (comboActive) return state;
    return { ...state, value: Math.max(0, state.value - dt * 4) };
}

export function noiseLabel(value) {
    if (value >= 100) return 'ВСЕ ПРОСНУЛИСЬ';
    if (value >= 70) return 'ДОМ ГУДИТ';
    if (value >= 40) return 'СОСЕДИ ПРИСЛУШИВАЮТСЯ';
    return 'ТЕРПИМО';
}
