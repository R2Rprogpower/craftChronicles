function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
}

export function efficiencyGrade(value) {
    if (value >= 90) return { grade: 'S', label: 'ИДЕАЛЬНО' };
    if (value >= 75) return { grade: 'A', label: 'ЧИСТАЯ РАБОТА' };
    if (value >= 60) return { grade: 'B', label: 'УВЕРЕННО' };
    if (value >= 40) return { grade: 'C', label: 'С ТРУДОМ' };
    return { grade: 'D', label: 'ШУМНО, НО ГОТОВО' };
}

export function summarizeFloor({
    floor,
    time,
    attacks,
    successfulAttacks,
    damageTaken,
    floorScore,
    totalScore,
}) {
    const roundedTime = Math.max(0.1, Math.round(time * 10) / 10);
    const accuracy = attacks > 0 ? Math.round(clamp(successfulAttacks / attacks, 0, 1) * 100) : 0;
    const targetTime = 15 + floor * 1.5;
    const speed = Math.round(clamp(100 - Math.max(0, roundedTime - targetTime) * 3.5, 0, 100));
    const survival = Math.round(clamp(100 - damageTaken * 2, 0, 100));
    const efficiency = Math.round(accuracy * 0.45 + speed * 0.35 + survival * 0.2);

    return {
        floor,
        time: roundedTime,
        attacks,
        successfulAttacks,
        accuracy,
        damageTaken: Math.round(damageTaken),
        speed,
        survival,
        efficiency,
        ...efficiencyGrade(efficiency),
        floorScore,
        totalScore,
    };
}
