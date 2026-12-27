import assert from 'node:assert/strict';
import test from 'node:test';
import { CODE_CHALLENGE_FLOORS, getCodeChallenge, validateCodeChallenge } from '../../resources/js/pasha-vorona/game/codeChallenge.js';
import { difficultyForFloor } from '../../resources/js/pasha-vorona/game/difficulty.js';
import { summarizeFloor } from '../../resources/js/pasha-vorona/game/floorSummary.js';
import { floorIsValid, generateFloor } from '../../resources/js/pasha-vorona/game/generator.js';
import { MUSIC_PLAYLIST } from '../../resources/js/pasha-vorona/game/music.js';
import { createRng, floorSeed } from '../../resources/js/pasha-vorona/game/rng.js';
import { DEFAULT_SETTINGS, loadSettings, saveSettings } from '../../resources/js/pasha-vorona/game/storage.js';
import { advanceVoiceMessage, VOICE_MESSAGE_UNLOCK_FLOORS } from '../../resources/js/pasha-vorona/game/voiceMessage.js';
import { BOSS_FLOORS, bossForFloor } from '../../resources/js/pasha-vorona/game/bosses.js';
import { dotaMatchState } from '../../resources/js/pasha-vorona/game/dotaMatch.js';
import { addComboNoise, createNoiseState, decayNoise, noiseLabel } from '../../resources/js/pasha-vorona/game/noise.js';
import {
    activateSpecialAbility,
    createSpecialAbilities,
    specialAbilityModifiers,
    tickSpecialAbilities,
} from '../../resources/js/pasha-vorona/game/specialAbilities.js';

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

test('music playlist contains five unique credited local tracks', () => {
    assert.equal(MUSIC_PLAYLIST.length, 5);
    assert.equal(new Set(MUSIC_PLAYLIST.map((track) => track.src)).size, 5);
    MUSIC_PLAYLIST.forEach((track) => {
        assert.match(track.src, /^\/audio\/pasha-vorona\/.+\.mp3$/);
        assert.equal(track.artist, 'Serge Quadrado');
        assert.match(track.license, /^CC BY-NC/);
        assert.match(track.source, /^https:\/\/archive\.org\//);
    });
});

test('floor summary rewards fast accurate damage-free play and preserves scores', () => {
    const perfect = summarizeFloor({
        floor: 3,
        time: 12.34,
        attacks: 10,
        successfulAttacks: 10,
        damageTaken: 0,
        floorScore: 1450,
        totalScore: 3920,
    });

    assert.equal(perfect.time, 12.3);
    assert.equal(perfect.accuracy, 100);
    assert.equal(perfect.efficiency, 100);
    assert.equal(perfect.grade, 'S');
    assert.equal(perfect.floorScore, 1450);
    assert.equal(perfect.totalScore, 3920);
});

test('floor summary clamps accuracy and gives a lower grade for an inefficient clear', () => {
    const rough = summarizeFloor({
        floor: 1,
        time: 60,
        attacks: 20,
        successfulAttacks: 5,
        damageTaken: 40,
        floorScore: 600,
        totalScore: 600,
    });

    assert.equal(rough.accuracy, 25);
    assert.equal(rough.speed, 0);
    assert.equal(rough.survival, 20);
    assert.equal(rough.grade, 'D');
});

test('voice message unlocks once per floor interval and can be carried forward', () => {
    assert.deepEqual(VOICE_MESSAGE_UNLOCK_FLOORS, [3, 9, 15]);

    const floorThree = advanceVoiceMessage(null, 3);
    assert.deepEqual(floorThree, { available: true, prompt: true, unlockedFloor: 3 });

    const savedUntilEight = advanceVoiceMessage(floorThree, 8);
    assert.deepEqual(savedUntilEight, { available: true, prompt: false, unlockedFloor: 3 });

    const spent = advanceVoiceMessage({ available: false, prompt: false, unlockedFloor: 3 }, 8);
    assert.deepEqual(spent, { available: false, prompt: false, unlockedFloor: 3 });

    const floorNine = advanceVoiceMessage(spent, 9);
    assert.deepEqual(floorNine, { available: true, prompt: true, unlockedFloor: 9 });

    const floorFifteen = advanceVoiceMessage({ available: false, prompt: false, unlockedFloor: 9 }, 15);
    assert.deepEqual(floorFifteen, { available: true, prompt: true, unlockedFloor: 15 });
});

test('PHP challenges appear on floors 2, 12 and 14 and accept only the repaired code', () => {
    assert.deepEqual(CODE_CHALLENGE_FLOORS, [2, 12, 14]);
    assert.equal(getCodeChallenge(3), null);

    CODE_CHALLENGE_FLOORS.forEach((floor) => {
        const challenge = getCodeChallenge(floor);
        assert.equal(validateCodeChallenge(challenge, challenge.brokenCode).valid, false);
        assert.equal(validateCodeChallenge(challenge, challenge.solution).valid, true);
        assert.equal(validateCodeChallenge(challenge, `  ${challenge.solution}\n`).valid, true);
    });
});

test('Kuzub appears on floors 5, 10 and 15 and becomes stronger', () => {
    assert.deepEqual(BOSS_FLOORS, [5, 10, 15]);
    assert.equal(bossForFloor(4), null);
    const bosses = BOSS_FLOORS.map(bossForFloor);
    assert.deepEqual(bosses.map((boss) => boss.name), ['КУЗУБ', 'КУЗУБ', 'КУЗУБ']);
    assert.ok(bosses[1].hp > bosses[0].hp);
    assert.ok(bosses[2].hp > bosses[1].hp);

    BOSS_FLOORS.forEach((floor) => {
        const generated = generateFloor(123, floor);
        assert.equal(generated.boss.name, 'КУЗУБ');
        assert.equal(generated.enemies[0].type, 'kuzub');
        assert.equal(floorIsValid(generated), true);
    });
});

test('all four special abilities start available and are one-use', () => {
    let state = createSpecialAbilities();
    assert.equal(Object.values(state).every((ability) => ability.used === false), true);

    const heal = activateSpecialAbility(state, '1', 35);
    assert.equal(heal.activated, true);
    assert.equal(heal.health, 100);
    state = heal.state;
    assert.equal(activateSpecialAbility(state, '1', 50).reason, 'used');

    const fullHealth = activateSpecialAbility(createSpecialAbilities(), '1', 100);
    assert.equal(fullHealth.activated, false);
    assert.equal(fullHealth.reason, 'full-health');

    const tea = activateSpecialAbility(state, '2', 100);
    state = tea.state;
    assert.equal(specialAbilityModifiers(state).speed, 1.25);
    state = tickSpecialAbilities(state, 20);
    assert.equal(specialAbilityModifiers(state).speed, 1);

    const shawarma = activateSpecialAbility(state, '3', 100);
    assert.equal(specialAbilityModifiers(shawarma.state).damage, 1.4);

    const football = activateSpecialAbility(shawarma.state, '4', 40);
    assert.equal(football.health, 90);
    assert.equal(specialAbilityModifiers(football.state).rainbow, true);
});

test('long combos create escalating noise which decays outside a combo', () => {
    let noise = createNoiseState();
    noise = addComboNoise(noise, 1, 'q');
    const early = noise.value;
    noise = addComboNoise(noise, 8, 'e');
    assert.ok(noise.value - early > early);
    assert.equal(noiseLabel(75), 'ДОМ ГУДИТ');
    const decayed = decayNoise(noise, 2, false);
    assert.ok(decayed.value < noise.value);
    assert.deepEqual(decayNoise(noise, 2, true), noise);
});

test('background Dota match deteriorates with floors and time', () => {
    const start = dotaMatchState(1, 0);
    const late = dotaMatchState(15, 300);
    assert.equal(start.message, 'Паша, ты где?');
    assert.ok(late.throneHealth < start.throneHealth);
    assert.equal(late.message, 'Ладно, добей хотя бы Кузуба');
});
