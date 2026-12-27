export const SPECIAL_ABILITIES = Object.freeze([
    { key: '1', id: 'thanksDear', name: 'Спасибо, дорогая', description: 'Полностью восстанавливает здоровье. Один раз за забег.' },
    { key: '2', id: 'tea', name: 'Чай', description: 'Ускоряет движение на 25% на 20 секунд. Один раз за забег.' },
    { key: '3', id: 'spicyShawarma', name: 'Острая шава', description: 'Увеличивает урон на 40% на 20 секунд и делает Пашу красным. Один раз за забег.' },
    { key: '4', id: 'footballTrip', name: 'Поход на футбол', description: 'Восстанавливает 50% HP и включает радугу на 15 секунд. Один раз за забег.' },
]);

export function createSpecialAbilities() {
    return Object.fromEntries(SPECIAL_ABILITIES.map(({ id }) => [id, { used: false, remaining: 0 }]));
}

export function abilityByKey(key) {
    return SPECIAL_ABILITIES.find((ability) => ability.key === String(key)) ?? null;
}

export function activateSpecialAbility(state, key, health, maxHealth = 100) {
    const ability = abilityByKey(key);
    if (!ability) return { state, health, activated: false, reason: 'unknown' };
    if (state[ability.id]?.used) return { state, health, activated: false, reason: 'used', ability };
    if (ability.id === 'thanksDear' && health >= maxHealth) {
        return { state, health, activated: false, reason: 'full-health', ability };
    }

    const duration = ability.id === 'tea' || ability.id === 'spicyShawarma' ? 20 : ability.id === 'footballTrip' ? 15 : 0;
    const next = {
        ...state,
        [ability.id]: { used: true, remaining: duration },
    };
    const nextHealth = ability.id === 'thanksDear'
        ? maxHealth
        : ability.id === 'footballTrip'
            ? Math.min(maxHealth, health + maxHealth * 0.5)
            : health;
    return { state: next, health: nextHealth, activated: true, reason: null, ability };
}

export function tickSpecialAbilities(state, dt) {
    return Object.fromEntries(Object.entries(state).map(([id, value]) => [id, {
        ...value,
        remaining: Math.max(0, value.remaining - dt),
    }]));
}

export function specialAbilityModifiers(state) {
    return {
        speed: state.tea?.remaining > 0 ? 1.25 : 1,
        damage: state.spicyShawarma?.remaining > 0 ? 1.4 : 1,
        spicy: state.spicyShawarma?.remaining > 0,
        rainbow: state.footballTrip?.remaining > 0,
    };
}
