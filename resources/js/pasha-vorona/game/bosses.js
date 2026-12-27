export const BOSS_FLOORS = Object.freeze([5, 10, 15]);

const STAGES = Object.freeze({
    5: { stage: 1, hp: 420, damageMultiplier: 1, speedMultiplier: 1, label: 'КУЗУБ ПРИШЁЛ ПОГОВОРИТЬ' },
    10: { stage: 2, hp: 700, damageMultiplier: 1.25, speedMultiplier: 1.1, label: 'КУЗУБ ВЕРНУЛСЯ' },
    15: { stage: 3, hp: 1050, damageMultiplier: 1.5, speedMultiplier: 1.18, label: 'ПОСЛЕДНИЙ АРГУМЕНТ' },
});

export function bossForFloor(floor) {
    const config = STAGES[floor];
    return config ? { floor, name: 'КУЗУБ', scale: 1.65, ...config } : null;
}

export function isBossFloor(floor) {
    return BOSS_FLOORS.includes(floor);
}

export function bossEncounter(floor, spawnPoints) {
    const boss = bossForFloor(floor);
    if (!boss) return null;

    const enemies = [{ type: 'kuzub', x: spawnPoints[0].x, y: spawnPoints[0].y, bossStage: boss.stage }];
    if (floor >= 10) {
        enemies.push({ type: 'noisy', x: spawnPoints[1].x, y: spawnPoints[1].y });
        enemies.push({ type: floor === 15 ? 'stool' : 'noisy', x: spawnPoints[2].x, y: spawnPoints[2].y });
    }
    return { boss, enemies };
}
