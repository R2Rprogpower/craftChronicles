export const WORLD = Object.freeze({
    width: 960,
    height: 640,
    birdX: 220,
});

export const BIRDS = Object.freeze([
    { id: 'vadim', name: 'Vadim', color: '#ff4f87', accent: '#ffd6e5', symbol: 'V' },
    { id: 'adon', name: 'Adon', color: '#7c5cff', accent: '#ddd5ff', symbol: 'A' },
    { id: 'molodoy', name: 'Молодой', color: '#20c997', accent: '#c9fff0', symbol: 'М' },
    { id: 'uncle', name: 'Дядя Говно', color: '#ff9f1c', accent: '#ffe4b9', symbol: 'Д' },
    { id: 'bulsfarn', name: 'Булсфарн', color: '#168cff', accent: '#cde8ff', symbol: 'Б' },
]);

export const STORAGE_KEYS = Object.freeze({
    bird: 'craft-flappy-selected-bird',
    best: 'craft-flappy-best-score',
    muted: 'craft-flappy-muted',
});
