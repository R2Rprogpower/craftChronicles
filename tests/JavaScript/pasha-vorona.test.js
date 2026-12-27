import assert from 'node:assert/strict';
import test from 'node:test';
import { difficultyForFloor } from '../../resources/js/pasha-vorona/game/difficulty.js';
import { floorIsValid, generateFloor } from '../../resources/js/pasha-vorona/game/generator.js';
import { createRng, floorSeed } from '../../resources/js/pasha-vorona/game/rng.js';
import { DEFAULT_SETTINGS, loadSettings, saveSettings } from '../../resources/js/pasha-vorona/game/storage.js';

test('seeded RNG is deterministic', () => {
    const first = createRng(123456);
    const second = createRng(123456);
    const a = Array.from({ length: 20 }, () => first.next());
    const b = Array.from({ length: 20 }, () => second.next());

    assert.deepEqual(a, b);
    assert.notEqual(floorSeed(123456, 1), floorSeed(123456, 2));
});

test('difficulty grows but respects hard caps', () => {
    const early = difficultyForFloor(1);
    const late = difficultyForFloor(500);

    assert.ok(late.budget > early.budget);
    assert.equal(late.budget, 26);
    assert.equal(late.maxEnemies, 10);
    assert.equal(late.hpMultiplier, 2.15);
    assert.equal(late.speedMultiplier, 1.42);
    assert.equal(late.damageMultiplier, 1.8);
});

test('one thousand generated floors preserve generator invariants', () => {
    for (let floor = 1; floor <= 1000; floor += 1) {
        const generated = generateFloor(0xdecafbad, floor);
        assert.equal(floorIsValid(generated), true, `invalid floor ${floor} (seed ${generated.seed})`);
        assert.ok(generated.enemies.length >= 1);
        assert.ok(generated.enemies.length <= generated.difficulty.maxEnemies);
        assert.ok(generated.spentBudget <= generated.difficulty.budget);
    }
});

test('the same run seed and floor produce the same encounter', () => {
    assert.deepEqual(generateFloor(777, 12), generateFloor(777, 12));
});

test('settings recover from malformed storage and persist valid values', () => {
    const data = new Map();
    const storage = {
        getItem: (key) => data.get(key) ?? null,
        setItem: (key, value) => data.set(key, value),
    };

    data.set('pashaVorona:v1', '{broken');
    assert.deepEqual(loadSettings(storage), DEFAULT_SETTINGS);

    saveSettings({ bestFloor: 8, bestScore: 9100, reducedGore: true }, storage);
    assert.deepEqual(loadSettings(storage), {
        ...DEFAULT_SETTINGS,
        bestFloor: 8,
        bestScore: 9100,
        reducedGore: true,
    });
});
