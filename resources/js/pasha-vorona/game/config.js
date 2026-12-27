export const GAME_WIDTH = 960;
export const GAME_HEIGHT = 540;
export const WALL = 34;

export const ATTACKS = Object.freeze({
    q: { name: 'Джеб', damage: 16, range: 72, arc: 1.1, cooldown: 0.2, stamina: 0, knockback: 28, stun: 0.18 },
    w: { name: 'Хук', damage: 28, range: 82, arc: 1.9, cooldown: 0.58, stamina: 18, knockback: 54, stun: 0.42 },
    e: { name: 'Апперкот', damage: 42, range: 76, arc: 0.95, cooldown: 1.05, stamina: 30, knockback: 76, stun: 1.05 },
});

export const ENEMY_ARCHETYPES = Object.freeze({
    noisy: {
        name: 'Шумный сосед', cost: 1, hp: 42, speed: 82, damage: 9, range: 44,
        windup: 0.55, recovery: 0.75, color: [229, 96, 93], unlock: 1,
    },
    stool: {
        name: 'Сосед с табуреткой', cost: 2, hp: 68, speed: 66, damage: 18, range: 70,
        windup: 0.82, recovery: 1.05, color: [231, 163, 76], unlock: 2,
    },
    repair: {
        name: 'Любитель ремонта', cost: 3, hp: 54, speed: 62, damage: 12, range: 230,
        windup: 0.92, recovery: 1.2, color: [104, 174, 210], unlock: 3, ranged: true,
    },
    karaoke: {
        name: 'Караоке-сосед', cost: 3, hp: 58, speed: 74, damage: 14, range: 180,
        windup: 0.7, recovery: 1.35, color: [190, 101, 210], unlock: 4, ranged: true,
    },
    armored: {
        name: 'Бронированный сосед', cost: 4, hp: 112, speed: 50, damage: 22, range: 56,
        windup: 0.9, recovery: 1.1, color: [112, 122, 133], unlock: 5, armored: true,
    },
    chairman: {
        name: 'Председатель подъезда', cost: 6, hp: 158, speed: 76, damage: 26, range: 72,
        windup: 0.65, recovery: 0.82, color: [218, 62, 110], unlock: 7, elite: true,
    },
    kuzub: {
        name: 'КУЗУБ', cost: 0, hp: 420, speed: 62, damage: 28, range: 78,
        windup: 0.82, recovery: 0.92, color: [151, 39, 62], unlock: 5, boss: true,
    },
});

export const QTE_EVENTS = Object.freeze([
    { id: 'alarm', label: 'ВОЗДУШНАЯ ТРЕВОГА', hint: 'Отойди от окна', color: '#e8b84a' },
    { id: 'drone', label: 'ДРОН ЗА ОКНОМ', hint: 'Не стой на месте', color: '#db5969' },
    { id: 'shockwave', label: 'УДАРНАЯ ВОЛНА', hint: 'Удержи равновесие', color: '#78b9d9' },
    { id: 'blackout', label: 'ОТКЛЮЧЕНИЕ СВЕТА', hint: 'Двигайся по памяти', color: '#9e8ac7' },
]);

export const STORAGE_KEY = 'pashaVorona:v1';
