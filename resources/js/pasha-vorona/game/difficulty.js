export function difficultyForFloor(floor) {
    const safeFloor = Math.max(1, Math.floor(floor));

    return {
        budget: Math.min(26, 2 + Math.floor(safeFloor * 1.35)),
        hpMultiplier: Math.min(2.15, 1 + Math.max(0, safeFloor - 3) * 0.055),
        speedMultiplier: Math.min(1.42, 1 + Math.max(0, safeFloor - 2) * 0.018),
        damageMultiplier: Math.min(1.8, 1 + Math.max(0, safeFloor - 4) * 0.035),
        maxEnemies: Math.min(10, 2 + Math.floor(safeFloor / 2)),
        qteChance: safeFloor < 4 ? 0 : Math.min(0.45, 0.12 + (safeFloor - 4) * 0.025),
        eliteChance: safeFloor < 7 ? 0 : Math.min(0.34, 0.08 + (safeFloor - 7) * 0.02),
    };
}
