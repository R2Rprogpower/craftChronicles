const MESSAGES = Object.freeze([
    'Паша, ты где?',
    'У нас трон, если что',
    'Он реально пошёл к соседям',
    'Паша, возвращайся, мы всё простим',
    'Ладно, добей хотя бы Кузуба',
]);

export function dotaMatchState(floor, elapsed = 0) {
    const phase = Math.min(4, Math.floor((Math.max(1, floor) - 1) / 3));
    const timePressure = Math.floor(elapsed / 45);
    return {
        phase,
        throneHealth: Math.max(5, 100 - (floor - 1) * 6 - timePressure * 2),
        message: MESSAGES[phase],
        elapsed: Math.floor(elapsed),
    };
}
