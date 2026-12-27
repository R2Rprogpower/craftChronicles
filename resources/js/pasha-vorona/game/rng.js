export function normalizeSeed(value) {
    const numeric = Number(value);
    return (Number.isFinite(numeric) ? numeric : 1) >>> 0 || 1;
}

export function createRng(seed) {
    let state = normalizeSeed(seed);

    return {
        next() {
            state = (Math.imul(state, 1664525) + 1013904223) >>> 0;
            return state / 0x100000000;
        },
        int(min, max) {
            return Math.floor(this.next() * (max - min + 1)) + min;
        },
        pick(items) {
            return items[this.int(0, items.length - 1)];
        },
        get state() {
            return state;
        },
    };
}

export function floorSeed(runSeed, floor) {
    return normalizeSeed(runSeed ^ Math.imul(floor + 17, 2654435761));
}
