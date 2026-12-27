import kaplay from 'kaplay';
import {
    ATTACKS,
    ENEMY_ARCHETYPES,
    GAME_HEIGHT,
    GAME_WIDTH,
    QTE_EVENTS,
    WALL,
} from './config.js';
import { createAudioEngine } from './audio.js';
import { getCodeChallenge, validateCodeChallenge } from './codeChallenge.js';
import { summarizeFloor } from './floorSummary.js';
import { generateFloor } from './generator.js';
import { MUSIC_PLAYLIST } from './music.js';
import { createRng } from './rng.js';
import { advanceVoiceMessage } from './voiceMessage.js';
import { bossForFloor } from './bosses.js';
import { dotaMatchState } from './dotaMatch.js';
import { addComboNoise, createNoiseState, decayNoise, noiseLabel } from './noise.js';
import {
    activateSpecialAbility,
    createSpecialAbilities,
    specialAbilityModifiers,
    tickSpecialAbilities,
} from './specialAbilities.js';

const PLAYER_RADIUS = 18;
const ENEMY_RADIUS = 17;

function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
}

function distance(a, b) {
    return Math.hypot(a.x - b.x, a.y - b.y);
}

function normalized(dx, dy) {
    const length = Math.hypot(dx, dy) || 1;
    return { x: dx / length, y: dy / length };
}

function circleHitsRect(x, y, radius, rect) {
    const nearestX = clamp(x, rect.x, rect.x + rect.w);
    const nearestY = clamp(y, rect.y, rect.y + rect.h);
    return Math.hypot(x - nearestX, y - nearestY) < radius;
}

function canOccupy(x, y, radius, obstacles) {
    if (x - radius < WALL || x + radius > GAME_WIDTH - WALL) return false;
    if (y - radius < WALL || y + radius > GAME_HEIGHT - WALL) return false;
    return obstacles.every((rect) => !circleHitsRect(x, y, radius, rect));
}

function moveEntity(entity, dx, dy, speed, dt, obstacles, radius = ENEMY_RADIUS) {
    const x = entity.x + dx * speed * dt;
    if (canOccupy(x, entity.y, radius, obstacles)) entity.x = x;
    const y = entity.y + dy * speed * dt;
    if (canOccupy(entity.x, y, radius, obstacles)) entity.y = y;
}

function vectorAngleDifference(a, b) {
    const dot = clamp(a.x * b.x + a.y * b.y, -1, 1);
    return Math.acos(dot);
}

function makeEnemy(entry, difficulty, index) {
    const type = ENEMY_ARCHETYPES[entry.type];
    const boss = entry.type === 'kuzub' ? bossForFloor(entry.bossStage * 5) : null;
    const hp = boss ? boss.hp : Math.round(type.hp * difficulty.hpMultiplier);
    return {
        id: `${entry.type}-${index}`,
        type: entry.type,
        x: entry.x,
        y: entry.y,
        hp,
        maxHp: hp,
        speed: type.speed * (boss?.speedMultiplier ?? difficulty.speedMultiplier),
        damage: Math.round(type.damage * (boss?.damageMultiplier ?? difficulty.damageMultiplier)),
        cooldown: 0.4 + index * 0.08,
        windup: 0,
        stun: 0,
        flash: 0,
        dead: false,
        facing: { x: 0, y: 1 },
        boss,
    };
}

function rgb(k, values) {
    return k.rgb(values[0], values[1], values[2]);
}

export function createGame({
    canvas,
    settings,
    onHud,
    onGameOver,
    onPauseChange,
    onQte,
    onInputChange = () => {},
    onCombatFeedback = () => {},
    onTrackChange = () => {},
    onFloorComplete = () => {},
    onVoiceMessageChange = () => {},
    onCodeChallenge = () => {},
    onSpecialAbilitiesChange = () => {},
    onBossChange = () => {},
    onVictory = () => {},
}) {
    const k = kaplay({
        canvas,
        width: GAME_WIDTH,
        height: GAME_HEIGHT,
        stretch: true,
        letterbox: true,
        crisp: true,
        pixelDensity: 1,
        background: '#0a0810',
        global: false,
        debug: false,
        loadingScreen: false,
    });
    const audio = createAudioEngine({
        enabled: settings.musicEnabled && settings.effectsEnabled,
        playlist: MUSIC_PLAYLIST,
        onTrackChange,
    });
    const runSeed = (Date.now() ^ Math.floor(Math.random() * 0xffffffff)) >>> 0 || 1;
    const rng = createRng(runSeed);
    const pressed = new Set();
    let floorData;
    let player;
    let enemies;
    let projectiles;
    let particles;
    let decals;
    let floor = 1;
    let score = 0;
    let combo = 0;
    let bestCombo = 0;
    let comboTimer = 0;
    let elapsed = 0;
    let paused = false;
    let gameOver = false;
    let exitOpen = false;
    let qte = null;
    let shake = 0;
    let blackout = 0;
    let hudTimer = 0;
    let message = 'ЭТАЖ 1 · СДЕЛАЙ ПОТИШЕ';
    let messageTimer = 2.2;
    let qteTimer = null;
    let attackPreview = null;
    let floorStats = null;
    let floorSummaryOpen = false;
    let voiceMessagePrompt = false;
    let voiceMessageAvailable = false;
    let voiceMessageUnlockFloor = null;
    let codeChallengeOpen = false;
    let currentCodeChallenge = null;
    let pendingFloorSummary = null;
    let specialAbilities = createSpecialAbilities();
    let noise = createNoiseState();
    let victory = false;
    let bossesDefeated = 0;
    let voiceMessagesUsed = 0;
    let codeChallengesSolved = 0;

    function notifyInput() {
        onInputChange(Array.from(pressed));
    }

    function clearPressed() {
        pressed.clear();
        notifyInput();
    }

    function combatFeedback(text, tone = 'warning') {
        onCombatFeedback({ text, tone, id: `${Date.now()}-${Math.random()}` });
    }

    function clearQteTimer() {
        if (qteTimer !== null) window.clearTimeout(qteTimer);
        qteTimer = null;
    }

    function emitVoiceMessageState() {
        onVoiceMessageChange(voiceMessageAvailable ? {
            available: true,
            prompt: voiceMessagePrompt,
            unlockedFloor: voiceMessageUnlockFloor,
        } : null);
    }

    function emitSpecialAbilities() {
        onSpecialAbilitiesChange({ ...specialAbilities });
    }

    function currentBoss() {
        return enemies?.find((enemy) => enemy.boss && !enemy.dead) ?? null;
    }

    function startFloor(nextFloor, keepHealth = true) {
        clearQteTimer();
        floor = nextFloor;
        floorData = generateFloor(runSeed, floor);
        const spawn = floorData.playerSpawn;
        player = {
            x: spawn.x,
            y: spawn.y,
            health: keepHealth && player ? Math.min(100, player.health + 10) : 100,
            stamina: 100,
            rage: keepHealth && player ? player.rage : 0,
            facing: { x: 0, y: -1 },
            cooldowns: { q: 0, w: 0, e: 0, r: 0 },
            invulnerable: 0,
            flash: 0,
        };
        enemies = floorData.enemies.map((enemy, index) => makeEnemy(enemy, floorData.difficulty, index));
        projectiles = [];
        particles = [];
        decals = [];
        exitOpen = false;
        qte = null;
        onQte(null);
        onFloorComplete(null);
        floorSummaryOpen = false;
        codeChallengeOpen = false;
        currentCodeChallenge = null;
        pendingFloorSummary = null;
        noise = { ...noise, value: Math.max(0, noise.value - 20), triggered: false };
        onCodeChallenge(null);
        const voiceMessageState = advanceVoiceMessage({
            available: voiceMessageAvailable,
            unlockedFloor: voiceMessageUnlockFloor,
        }, nextFloor);
        voiceMessagePrompt = voiceMessageState.prompt;
        voiceMessageAvailable = voiceMessageState.available;
        voiceMessageUnlockFloor = voiceMessageState.unlockedFloor;
        emitVoiceMessageState();
        if (voiceMessagePrompt) clearPressed();
        emitSpecialAbilities();
        onBossChange(floorData.boss ? { ...floorData.boss, hp: floorData.boss.hp, maxHp: floorData.boss.hp } : null);
        blackout = 0;
        floorStats = {
            startedAt: elapsed,
            scoreAtStart: score,
            attacks: 0,
            successfulAttacks: 0,
            damageTaken: 0,
        };
        message = floorData.boss?.label ?? `ЭТАЖ ${floor} · ${rng.pick(['КАРАОКЕ ПОСЛЕ ПОЛУНОЧИ', 'РЕМОНТ БЕЗ ВЫХОДНЫХ', 'СНОВА ШУМЯТ', 'ТИШИНА ОТМЕНЯЕТСЯ'])}`;
        messageTimer = 2;
        emitHud(true);
    }

    function restart() {
        floor = 1;
        score = 0;
        combo = 0;
        bestCombo = 0;
        elapsed = 0;
        gameOver = false;
        paused = false;
        qte = null;
        voiceMessagePrompt = false;
        voiceMessageAvailable = false;
        voiceMessageUnlockFloor = null;
        specialAbilities = createSpecialAbilities();
        noise = createNoiseState();
        victory = false;
        bossesDefeated = 0;
        voiceMessagesUsed = 0;
        codeChallengesSolved = 0;
        onVoiceMessageChange(null);
        onSpecialAbilitiesChange({ ...specialAbilities });
        onBossChange(null);
        onVictory(null);
        onCodeChallenge(null);
        clearQteTimer();
        clearPressed();
        startFloor(1, false);
        audio.unlock();
        onGameOver(null);
        onPauseChange(false);
    }

    function emitHud(force = false) {
        if (!force && hudTimer > 0) return;
        hudTimer = 0.08;
        const boss = currentBoss();
        onHud({
            floor,
            score,
            combo,
            bestCombo,
            health: Math.max(0, Math.round(player.health)),
            stamina: Math.round(player.stamina),
            rage: Math.round(player.rage),
            cooldowns: { ...player.cooldowns },
            seed: floorData.seed,
            exitOpen,
            noise: Math.round(noise.value),
            noiseLabel: noiseLabel(noise.value),
            specialAbilities: { ...specialAbilities },
            dotaMatch: dotaMatchState(floor, elapsed),
            boss: boss ? { name: boss.boss.name, hp: Math.max(0, boss.hp), maxHp: boss.maxHp, stage: boss.boss.stage } : null,
        });
        if (boss) onBossChange({ name: boss.boss.name, hp: Math.max(0, boss.hp), maxHp: boss.maxHp, stage: boss.boss.stage });
    }

    function spawnBlood(x, y, amount = 8, color = [178, 28, 47]) {
        const count = settings.reducedGore ? Math.ceil(amount / 4) : amount;
        for (let i = 0; i < count; i += 1) {
            const angle = rng.next() * Math.PI * 2;
            const speed = 40 + rng.next() * 150;
            particles.push({
                x, y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed,
                life: 0.25 + rng.next() * 0.45,
                maxLife: 0.7,
                size: 2 + rng.next() * 4,
                color,
            });
        }
        if (!settings.reducedGore && decals.length < 50) {
            decals.push({ x: x + rng.int(-12, 12), y: y + rng.int(-12, 12), radius: rng.int(4, 11) });
        }
    }

    function damagePlayer(amount, source) {
        if (player.invulnerable > 0 || gameOver) return;
        floorStats.damageTaken += Math.min(player.health, amount);
        player.health -= amount;
        player.rage = clamp(player.rage + amount * 1.9, 0, 100);
        player.invulnerable = 0.5;
        player.flash = 0.18;
        combo = 0;
        shake = Math.max(shake, 8);
        spawnBlood(player.x, player.y, 10, [205, 35, 52]);
        audio.effect('hurt');
        if (player.health <= 0) finishRun(source);
    }

    function finishRun(cause = 'Соседи оказались громче') {
        gameOver = true;
        paused = false;
        voiceMessagePrompt = false;
        onVoiceMessageChange(null);
        codeChallengeOpen = false;
        onCodeChallenge(null);
        clearPressed();
        onPauseChange(false);
        onGameOver({
            floor,
            score,
            bestCombo,
            time: Math.round(elapsed),
            cause,
            seed: floorData.seed,
        });
        emitHud(true);
    }

    function finishVictory(summary) {
        victory = true;
        paused = false;
        clearPressed();
        onPauseChange(false);
        onBossChange(null);
        onVictory({
            floor: 15,
            score,
            time: Math.round(elapsed),
            bestCombo,
            maxNoise: Math.round(noise.max),
            bossesDefeated,
            voiceMessagesUsed,
            codeChallengesSolved,
            abilitiesUsed: Object.values(specialAbilities).filter((ability) => ability.used).length,
            dotaMatch: dotaMatchState(15, elapsed),
            efficiency: summary.efficiency,
            grade: summary.grade,
        });
        emitHud(true);
    }

    function hitEnemy(enemy, attack, direction) {
        if (enemy.dead) return;
        const modifiers = specialAbilityModifiers(specialAbilities);
        let damage = attack.damage * modifiers.damage;
        if (ENEMY_ARCHETYPES[enemy.type].armored && attack.name === 'Джеб') damage *= 0.35;
        enemy.hp -= damage;
        enemy.stun = Math.max(enemy.stun, attack.stun);
        enemy.flash = 0.15;
        enemy.x += direction.x * attack.knockback;
        enemy.y += direction.y * attack.knockback;
        player.rage = clamp(player.rage + damage * 0.7, 0, 100);
        combo += 1;
        bestCombo = Math.max(bestCombo, combo);
        comboTimer = 2.2;
        noise = addComboNoise(noise, combo, attack.key ?? 'q');
        score += Math.round(damage * (1 + Math.min(combo, 20) * 0.05));
        spawnBlood(enemy.x, enemy.y, attack.damage > 30 ? 16 : 9);
        audio.effect('hit');
        if (enemy.hp <= 0) {
            enemy.dead = true;
            if (enemy.boss) bossesDefeated += 1;
            score += 100 + floor * 15;
            spawnBlood(enemy.x, enemy.y, 20);
        }
    }

    function performAttack(key) {
        if (paused || gameOver || qte) return;
        if (key === 'r') {
            if (player.cooldowns.r > 0) {
                combatFeedback(`R: ПЕРЕЗАРЯДКА ${player.cooldowns.r.toFixed(1)} С`);
                return;
            }
            if (player.rage < 100) {
                combatFeedback(`ЯРОСТЬ: ${Math.round(player.rage)}/100`);
                return;
            }
            player.rage = 0;
            player.cooldowns.r = 1.5;
            floorStats.attacks += 1;
            player.invulnerable = 0.65;
            shake = 16;
            let hits = 0;
            enemies.forEach((enemy) => {
                if (!enemy.dead && distance(player, enemy) <= 165) {
                    hits += 1;
                    hitEnemy(enemy, { key: 'r', name: 'Чемпионский раунд', damage: 72, knockback: 95, stun: 1.5 }, normalized(enemy.x - player.x, enemy.y - player.y));
                }
            });
            if (hits > 0) floorStats.successfulAttacks += 1;
            for (let i = 0; i < 32; i += 1) spawnBlood(player.x, player.y, 1, [232, 196, 62]);
            audio.effect('ultimate');
            message = 'ЧЕМПИОНСКИЙ РАУНД';
            messageTimer = 1.1;
            combatFeedback(hits ? `УЛЬТИМЕЙТ: ${hits} ЦЕЛЕЙ` : 'УЛЬТИМЕЙТ: НИКОГО РЯДОМ', hits ? 'hit' : 'miss');
            emitHud(true);
            return;
        }

        const attack = ATTACKS[key];
        if (!attack) return;
        if (player.cooldowns[key] > 0) {
            combatFeedback(`${key.toUpperCase()}: ПЕРЕЗАРЯДКА ${player.cooldowns[key].toFixed(1)} С`);
            return;
        }
        if (player.stamina < attack.stamina) {
            combatFeedback(`НЕТ ВЫНОСЛИВОСТИ · НУЖНО ${attack.stamina}`);
            return;
        }
        player.cooldowns[key] = attack.cooldown;
        player.stamina -= attack.stamina;
        floorStats.attacks += 1;
        const direction = player.facing;
        const alive = enemies.filter((enemy) => !enemy.dead);
        const inRange = alive.filter((enemy) => distance(player, enemy) <= attack.range);
        const hits = inRange.filter((enemy) => {
            const delta = normalized(enemy.x - player.x, enemy.y - player.y);
            return vectorAngleDifference(direction, delta) <= attack.arc / 2;
        });
        const armoredHits = hits.filter((enemy) => ENEMY_ARCHETYPES[enemy.type].armored && key === 'q').length;
        hits.forEach((enemy) => hitEnemy(enemy, { ...attack, key }, direction));
        if (hits.length > 0) floorStats.successfulAttacks += 1;
        attackPreview = { direction: { ...direction }, range: attack.range, arc: attack.arc, remaining: 0.18 };
        if (hits.length) {
            combatFeedback(
                armoredHits ? 'БРОНЯ: ДЖЕБ НАНОСИТ 35% УРОНА' : `ПОПАДАНИЕ ×${hits.length}`,
                armoredHits ? 'armor' : 'hit',
            );
        } else if (inRange.length) {
            combatFeedback('ВРАГ НЕ ПЕРЕД ПАШЕЙ · ПОВЕРНИСЬ СТРЕЛКАМИ', 'miss');
        } else {
            combatFeedback(`СЛИШКОМ ДАЛЕКО · ДАЛЬНОСТЬ ${attack.range}`, 'miss');
        }
        audio.effect(key === 'q' ? 'jab' : key === 'w' ? 'hook' : 'uppercut');
        emitHud(true);
    }

    function triggerQte() {
        if (qte || gameOver || paused) return;
        const event = rng.pick(QTE_EVENTS);
        const keys = Array.from({ length: floor >= 9 ? 5 : 3 }, () => rng.pick(['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight']));
        qte = { event, keys, index: 0, remaining: floor >= 9 ? 3.2 : 4.2 };
        onQte({ ...qte });
        audio.effect('qte');
        if (event.id === 'blackout') blackout = 5;
    }

    function resolveQte(success) {
        if (!qte) return;
        if (success) {
            score += 250 + floor * 20;
            audio.effect('success');
            message = 'УСПЕЛ. ДАЛЬШЕ.';
        } else {
            audio.effect('fail');
            damagePlayer(22 + Math.min(18, floor), 'Не пережил тревогу в подъезде');
            message = 'ДОМ КАЧНУЛО';
        }
        messageTimer = 1.4;
        qte = null;
        onQte(null);
    }

    function continueAfterFloor() {
        if (!floorSummaryOpen) return;
        floorSummaryOpen = false;
        onFloorComplete(null);
        combatFeedback('ЛЕСТНИЦА ОТКРЫТА · ИДИ НАВЕРХ', 'hit');
    }

    function openFloorSummary(summary) {
        floorSummaryOpen = true;
        clearPressed();
        onFloorComplete(summary);
    }

    function submitCodeChallenge(source) {
        if (!codeChallengeOpen || !currentCodeChallenge) {
            return { valid: false, error: 'Сейчас нет кода для проверки.' };
        }
        const result = validateCodeChallenge(currentCodeChallenge, source);
        if (!result.valid) return result;

        codeChallengeOpen = false;
        codeChallengesSolved += 1;
        currentCodeChallenge = null;
        onCodeChallenge(null);
        openFloorSummary(pendingFloorSummary);
        pendingFloorSummary = null;
        combatFeedback('КОД ИСПРАВЛЕН · ЭТАЖ ЗАСЧИТАН', 'hit');
        return result;
    }

    function useVoiceMessage() {
        if (!voiceMessageAvailable || gameOver) return;
        const targets = enemies.filter((enemy) => !enemy.dead);
        voiceMessagePrompt = false;
        voiceMessageAvailable = false;
        voiceMessagesUsed += 1;
        noise = addComboNoise(noise, Math.max(combo, 6), 'f');
        emitVoiceMessageState();
        floorStats.attacks += 1;
        if (targets.length) floorStats.successfulAttacks += 1;
        targets.forEach((enemy) => {
            if (enemy.boss) bossesDefeated += 1;
            enemy.dead = true;
            enemy.hp = 0;
            score += 180 + floor * 25;
            spawnBlood(enemy.x, enemy.y, 22, [232, 196, 62]);
        });
        player.rage = 100;
        shake = 18;
        audio.effect('ultimate');
        message = 'ГОЛОСОВУХА ЗАПИСАНА · СОСЕДИ УСЛЫШАЛИ ВСЁ';
        messageTimer = 2;
        combatFeedback(`ГОЛОСОВУХА: ${targets.length} СОСЕДЕЙ ВЫНЕСЕНО`, 'hit');
        emitHud(true);
    }

    function useSpecialAbility(key) {
        if (paused || gameOver || victory || qte || floorSummaryOpen || codeChallengeOpen || voiceMessagePrompt) return;
        const result = activateSpecialAbility(specialAbilities, key, player.health, 100);
        if (!result.activated) {
            if (result.reason === 'full-health') combatFeedback('ЗДОРОВЬЕ И ТАК ПОЛНОЕ', 'miss');
            else if (result.reason === 'used') combatFeedback('ЭТА СПОСОБНОСТЬ УЖЕ ИСПОЛЬЗОВАНА', 'miss');
            return;
        }
        specialAbilities = result.state;
        player.health = result.health;
        emitSpecialAbilities();
        audio.effect(result.ability.id === 'thanksDear' || result.ability.id === 'footballTrip' ? 'success' : 'ultimate');
        message = result.ability.name.toUpperCase();
        messageTimer = 2;
        combatFeedback(`${result.ability.name.toUpperCase()} · СПОСОБНОСТЬ ПРИМЕНЕНА`, 'hit');
        emitHud(true);
    }

    function saveVoiceMessageForLater() {
        if (!voiceMessagePrompt || !voiceMessageAvailable) return;
        voiceMessagePrompt = false;
        emitVoiceMessageState();
        combatFeedback('ГОЛОСОВУХА СОХРАНЕНА · НАЖМИ F, КОГДА ПОНАДОБИТСЯ', 'hit');
    }

    function pressControl(key) {
        const normalizedKey = key.length === 1 ? key.toLowerCase() : key;
        audio.unlock();
        if (floorSummaryOpen) {
            if (normalizedKey === 'Enter') continueAfterFloor();
            return;
        }

        if (codeChallengeOpen) return;

        if (normalizedKey === 'f' && voiceMessageAvailable) {
            useVoiceMessage();
            return;
        }

        if (['1', '2', '3', '4'].includes(normalizedKey)) {
            useSpecialAbility(normalizedKey);
            return;
        }

        if (voiceMessagePrompt) {
            return;
        }

        if (normalizedKey === 'Escape' && !gameOver) {
            paused = !paused;
            clearPressed();
            onPauseChange(paused);
            return;
        }
        if (gameOver || paused) return;

        if (qte && normalizedKey.startsWith('Arrow')) {
            if (normalizedKey === qte.keys[qte.index]) {
                qte.index += 1;
                onQte({ ...qte });
                audio.effect('qte');
                if (qte.index >= qte.keys.length) resolveQte(true);
            } else {
                qte.remaining = Math.max(0.4, qte.remaining - 0.75);
                onQte({ ...qte });
            }
            return;
        }

        const wasPressed = pressed.has(normalizedKey);
        pressed.add(normalizedKey);
        notifyInput();
        if (['q', 'w', 'e', 'r'].includes(normalizedKey) && !wasPressed) performAttack(normalizedKey);
    }

    function releaseControl(key) {
        const normalizedKey = key.length === 1 ? key.toLowerCase() : key;
        pressed.delete(normalizedKey);
        notifyInput();
    }

    function handleKeyDown(event) {
        if (event.target instanceof HTMLInputElement || event.target instanceof HTMLTextAreaElement || event.target?.isContentEditable) return;
        const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
        const gameKeys = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'q', 'w', 'e', 'r', 'f', '1', '2', '3', '4', 'Escape', 'Enter'];
        if (gameKeys.includes(key)) event.preventDefault();
        if (event.repeat) return;
        pressControl(key);
    }

    function handleKeyUp(event) {
        if (event.target instanceof HTMLInputElement || event.target instanceof HTMLTextAreaElement || event.target?.isContentEditable) return;
        releaseControl(event.key);
    }

    function handleVisibility() {
        if (document.hidden && !gameOver) {
            paused = true;
            clearPressed();
            onPauseChange(true);
        }
    }

    function updatePlayer(dt) {
        const dx = (pressed.has('ArrowRight') ? 1 : 0) - (pressed.has('ArrowLeft') ? 1 : 0);
        const dy = (pressed.has('ArrowDown') ? 1 : 0) - (pressed.has('ArrowUp') ? 1 : 0);
        if (dx || dy) {
            const direction = normalized(dx, dy);
            player.facing = direction;
            const modifiers = specialAbilityModifiers(specialAbilities);
            moveEntity(player, direction.x, direction.y, 178 * modifiers.speed, dt, floorData.obstacles, PLAYER_RADIUS);
        }
        player.stamina = clamp(player.stamina + 32 * dt, 0, 100);
        player.invulnerable = Math.max(0, player.invulnerable - dt);
        player.flash = Math.max(0, player.flash - dt);
        Object.keys(player.cooldowns).forEach((key) => {
            player.cooldowns[key] = Math.max(0, player.cooldowns[key] - dt);
        });
    }

    function updateEnemies(dt) {
        enemies.forEach((enemy) => {
            if (enemy.dead) return;
            const type = ENEMY_ARCHETYPES[enemy.type];
            enemy.flash = Math.max(0, enemy.flash - dt);
            enemy.cooldown = Math.max(0, enemy.cooldown - dt);
            enemy.stun = Math.max(0, enemy.stun - dt);
            if (enemy.stun > 0) return;
            const deltaX = player.x - enemy.x;
            const deltaY = player.y - enemy.y;
            const direction = normalized(deltaX, deltaY);
            enemy.facing = direction;
            const dist = Math.hypot(deltaX, deltaY);

            if (enemy.windup > 0) {
                enemy.windup -= dt;
                if (enemy.windup <= 0) {
                    if (type.ranged) {
                        projectiles.push({
                            x: enemy.x,
                            y: enemy.y,
                            vx: direction.x * (type.elite ? 260 : 210),
                            vy: direction.y * (type.elite ? 260 : 210),
                            damage: enemy.damage,
                            life: 2.2,
                            color: type.color,
                        });
                    } else if (distance(player, enemy) <= type.range + 16) {
                        damagePlayer(enemy.damage, `${type.name} оказался убедительнее`);
                    }
                    enemy.cooldown = type.recovery;
                }
                return;
            }

            const desiredRange = type.ranged ? type.range * 0.72 : type.range;
            if (dist <= desiredRange && enemy.cooldown <= 0) {
                enemy.windup = type.windup;
                return;
            }
            if (dist > desiredRange * (type.ranged ? 0.8 : 0.65)) {
                moveEntity(enemy, direction.x, direction.y, enemy.speed, dt, floorData.obstacles);
            }
        });

        for (let i = 0; i < enemies.length; i += 1) {
            const a = enemies[i];
            if (a.dead) continue;
            for (let j = i + 1; j < enemies.length; j += 1) {
                const b = enemies[j];
                if (b.dead) continue;
                const dist = distance(a, b);
                if (dist > 0 && dist < ENEMY_RADIUS * 1.75) {
                    const dir = normalized(a.x - b.x, a.y - b.y);
                    a.x += dir.x * 0.7;
                    a.y += dir.y * 0.7;
                    b.x -= dir.x * 0.7;
                    b.y -= dir.y * 0.7;
                }
            }
        }
    }

    function updateProjectiles(dt) {
        projectiles.forEach((projectile) => {
            projectile.x += projectile.vx * dt;
            projectile.y += projectile.vy * dt;
            projectile.life -= dt;
            if (distance(projectile, player) < 24) {
                projectile.life = 0;
                damagePlayer(projectile.damage, 'Ремонт прилетел прямо в голову');
            }
            if (!canOccupy(projectile.x, projectile.y, 5, floorData.obstacles)) projectile.life = 0;
        });
        projectiles = projectiles.filter((projectile) => projectile.life > 0);
    }

    function updateParticles(dt) {
        particles.forEach((particle) => {
            particle.x += particle.vx * dt;
            particle.y += particle.vy * dt;
            particle.vx *= 0.92;
            particle.vy *= 0.92;
            particle.life -= dt;
        });
        particles = particles.filter((particle) => particle.life > 0).slice(-180);
    }

    function update(dt) {
        if (paused || gameOver || victory) return;
        if (codeChallengeOpen) {
            emitHud();
            return;
        }
        if (voiceMessagePrompt) {
            emitHud();
            return;
        }
        if (floorSummaryOpen) {
            emitHud();
            return;
        }
        elapsed += dt;
        hudTimer -= dt;
        messageTimer = Math.max(0, messageTimer - dt);
        shake = Math.max(0, shake - dt * 38);
        blackout = Math.max(0, blackout - dt);
        if (attackPreview) {
            attackPreview.remaining -= dt;
            if (attackPreview.remaining <= 0) attackPreview = null;
        }
        comboTimer -= dt;
        if (comboTimer <= 0) combo = 0;
        specialAbilities = tickSpecialAbilities(specialAbilities, dt);
        noise = decayNoise(noise, dt, comboTimer > 0 && combo > 0);

        if (noise.value >= 100 && !noise.triggered) {
            noise = { ...noise, value: 65, triggered: true };
            const boss = currentBoss();
            if (floorData.boss && boss) {
                boss.speed *= 1.12;
                boss.damage = Math.round(boss.damage * 1.1);
                message = 'ШУМ РАЗОЗЛИЛ КУЗУБА';
            } else if (!floorData.boss) {
                const spawn = { x: GAME_WIDTH / 2, y: WALL + 78 };
                enemies.push(makeEnemy({ type: 'noisy', ...spawn }, floorData.difficulty, enemies.length));
                message = 'ВСЕ ПРОСНУЛИСЬ · ПРИШЁЛ ЕЩЁ ОДИН';
            }
            messageTimer = 2;
            audio.effect('qte');
        }

        if (qte) {
            qte.remaining -= dt;
            onQte({ ...qte });
            if (qte.remaining <= 0) resolveQte(false);
            updateParticles(dt);
            emitHud();
            return;
        }

        updatePlayer(dt);
        updateEnemies(dt);
        updateProjectiles(dt);
        updateParticles(dt);

        if (!exitOpen && enemies.every((enemy) => enemy.dead)) {
            exitOpen = true;
            score += 500 + floor * 50;
            audio.effect('floor');
            message = 'ЭТАЖ ЗАЧИЩЕН · НАВЕРХ';
            messageTimer = 1.8;
            const summary = summarizeFloor({
                floor,
                time: elapsed - floorStats.startedAt,
                attacks: floorStats.attacks,
                successfulAttacks: floorStats.successfulAttacks,
                damageTaken: floorStats.damageTaken,
                floorScore: score - floorStats.scoreAtStart,
                totalScore: score,
            });
            if (floor === 15 && floorData.boss) {
                finishVictory(summary);
                return;
            }
            const challenge = getCodeChallenge(floor);
            if (challenge) {
                codeChallengeOpen = true;
                currentCodeChallenge = challenge;
                pendingFloorSummary = summary;
                clearPressed();
                onCodeChallenge({
                    floor,
                    id: challenge.id,
                    title: challenge.title,
                    hint: challenge.hint,
                    brokenCode: challenge.brokenCode,
                });
            } else {
                openFloorSummary(summary);
            }
            emitHud(true);
            return;
        }

        if (exitOpen && floor < 15 && player.y < WALL + 58 && Math.abs(player.x - GAME_WIDTH / 2) < 70) {
            const shouldQte = rng.next() < floorData.difficulty.qteChance;
            startFloor(floor + 1, true);
            if (shouldQte) {
                qteTimer = window.setTimeout(() => {
                    qteTimer = null;
                    triggerQte();
                }, 280);
            }
        }
        emitHud();
    }

    function drawBackground(offsetX, offsetY) {
        const modifiers = specialAbilityModifiers(specialAbilities);
        const rainbowBase = (offset = 0) => {
            const phase = elapsed * 3 + offset;
            return k.rgb(
                Math.round(120 + Math.sin(phase) * 90),
                Math.round(120 + Math.sin(phase + 2.1) * 90),
                Math.round(120 + Math.sin(phase + 4.2) * 90),
            );
        };
        k.drawRect({ pos: k.vec2(0, 0), width: GAME_WIDTH, height: GAME_HEIGHT, color: modifiers.rainbow ? rainbowBase() : k.rgb(12, 10, 17) });
        for (let x = WALL; x < GAME_WIDTH - WALL; x += 48) {
            for (let y = WALL; y < GAME_HEIGHT - WALL; y += 48) {
                const alternate = ((x / 48 + y / 48) % 2) > 1;
                k.drawRect({
                    pos: k.vec2(x + offsetX, y + offsetY), width: 47, height: 47,
                    color: modifiers.rainbow ? rainbowBase((x + y) / 95) : alternate ? k.rgb(35, 30, 39) : k.rgb(31, 27, 35),
                    opacity: modifiers.rainbow ? 0.7 : 1,
                });
            }
        }
        k.drawRect({ pos: k.vec2(0, 0), width: GAME_WIDTH, height: WALL, color: k.rgb(53, 47, 58) });
        k.drawRect({ pos: k.vec2(0, GAME_HEIGHT - WALL), width: GAME_WIDTH, height: WALL, color: k.rgb(53, 47, 58) });
        k.drawRect({ pos: k.vec2(0, 0), width: WALL, height: GAME_HEIGHT, color: k.rgb(53, 47, 58) });
        k.drawRect({ pos: k.vec2(GAME_WIDTH - WALL, 0), width: WALL, height: GAME_HEIGHT, color: k.rgb(53, 47, 58) });

        const exitColor = exitOpen ? k.rgb(96, 219, 151) : k.rgb(103, 67, 77);
        k.drawRect({ pos: k.vec2(floorData.exit.x, floorData.exit.y), width: floorData.exit.w, height: floorData.exit.h, color: exitColor });
        k.drawLine({ p1: k.vec2(GAME_WIDTH / 2 - 28, 8), p2: k.vec2(GAME_WIDTH / 2 + 28, 8), width: 4, color: k.rgb(232, 211, 117) });

        floorData.obstacles.forEach((rect, index) => {
            const colors = [k.rgb(83, 62, 49), k.rgb(61, 72, 76), k.rgb(84, 52, 66)];
            k.drawRect({ pos: k.vec2(rect.x + offsetX, rect.y + offsetY), width: rect.w, height: rect.h, color: colors[index % colors.length] });
            k.drawRect({ pos: k.vec2(rect.x + 5 + offsetX, rect.y + 5 + offsetY), width: rect.w - 10, height: 7, color: k.rgb(127, 104, 78) });
        });
        decals.forEach((decal) => {
            k.drawCircle({ pos: k.vec2(decal.x + offsetX, decal.y + offsetY), radius: decal.radius, color: k.rgb(112, 20, 37), opacity: 0.68 });
        });
    }

    function drawFighter(entity, bodyColor, isPlayer = false, scale = 1) {
        const x = entity.x;
        const y = entity.y;
        const facing = entity.facing ?? { x: 0, y: 1 };
        const flash = entity.flash > 0;
        const color = flash ? k.rgb(255, 245, 220) : bodyColor;
        k.drawCircle({ pos: k.vec2(x, y + 6 * scale), radius: (isPlayer ? 18 : 16) * scale, color });
        k.drawCircle({ pos: k.vec2(x, y - 13 * scale), radius: (isPlayer ? 11 : 10) * scale, color: isPlayer ? bodyColor : color });
        k.drawCircle({ pos: k.vec2(x - 17 * scale + facing.x * 5, y + facing.y * 5), radius: 7 * scale, color: isPlayer ? k.rgb(191, 35, 49) : color });
        k.drawCircle({ pos: k.vec2(x + 17 * scale + facing.x * 5, y + facing.y * 5), radius: 7 * scale, color: isPlayer ? k.rgb(191, 35, 49) : color });
        k.drawLine({ p1: k.vec2(x, y - 2), p2: k.vec2(x + facing.x * 20 * scale, y - 2 + facing.y * 20 * scale), width: 3 * scale, color: k.rgb(241, 223, 156) });
        if (isPlayer) {
            k.drawRect({ pos: k.vec2(x - 13, y + 10), width: 26, height: 9, color: k.rgb(37, 43, 63) });
        }
    }

    function draw() {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const offsetX = reducedMotion ? 0 : (Math.random() - 0.5) * shake;
        const offsetY = reducedMotion ? 0 : (Math.random() - 0.5) * shake;
        drawBackground(offsetX, offsetY);

        projectiles.forEach((projectile) => {
            k.drawCircle({ pos: k.vec2(projectile.x + offsetX, projectile.y + offsetY), radius: 7, color: rgb(k, projectile.color) });
            k.drawLine({
                p1: k.vec2(projectile.x + offsetX, projectile.y + offsetY),
                p2: k.vec2(projectile.x - projectile.vx * 0.07 + offsetX, projectile.y - projectile.vy * 0.07 + offsetY),
                width: 3, color: rgb(k, projectile.color),
            });
        });

        enemies.forEach((enemy) => {
            if (enemy.dead) {
                k.drawEllipse({ pos: k.vec2(enemy.x + offsetX, enemy.y + offsetY), radiusX: 22, radiusY: 10, color: k.rgb(74, 33, 43), opacity: 0.82 });
                return;
            }
            const type = ENEMY_ARCHETYPES[enemy.type];
            const modifiers = specialAbilityModifiers(specialAbilities);
            if (enemy.windup > 0) {
                k.drawCircle({
                    pos: k.vec2(enemy.x + offsetX, enemy.y + offsetY),
                    radius: type.range, fill: false, outline: { width: 3, color: k.rgb(245, 184, 75) },
                });
            }
            const enemyColor = modifiers.rainbow
                ? k.rgb(210, 80 + ((enemy.id.length * 23) % 150), 190)
                : rgb(k, type.color);
            const scale = enemy.boss?.scale ?? 1;
            drawFighter({ ...enemy, x: enemy.x + offsetX, y: enemy.y + offsetY }, enemyColor, false, scale);
            const barWidth = enemy.boss ? 62 : 34;
            const hpWidth = barWidth * clamp(enemy.hp / enemy.maxHp, 0, 1);
            const barY = enemy.y - (enemy.boss ? 57 : 34) + offsetY;
            k.drawRect({ pos: k.vec2(enemy.x - barWidth / 2 + offsetX, barY), width: barWidth, height: enemy.boss ? 6 : 4, color: k.rgb(48, 30, 36) });
            k.drawRect({ pos: k.vec2(enemy.x - barWidth / 2 + offsetX, barY), width: hpWidth, height: enemy.boss ? 6 : 4, color: k.rgb(215, 69, 77) });
            if (enemy.boss) {
                k.drawText({ text: 'КУЗУБ', pos: k.vec2(enemy.x + offsetX, barY - 17), size: 15, anchor: 'center', color: k.rgb(255, 224, 151), outline: { width: 4, color: k.rgb(20, 8, 14) } });
            }
        });

        const playerModifiers = specialAbilityModifiers(specialAbilities);
        drawFighter(
            { ...player, x: player.x + offsetX, y: player.y + offsetY },
            playerModifiers.spicy ? k.rgb(238, 57, 52) : k.rgb(215, 169, 122),
            true,
        );
        if (attackPreview) {
            const angle = Math.atan2(attackPreview.direction.y, attackPreview.direction.x);
            const halfArc = attackPreview.arc / 2;
            const alpha = clamp(attackPreview.remaining / 0.18, 0, 1);
            [-halfArc, halfArc].forEach((offset) => {
                k.drawLine({
                    p1: k.vec2(player.x + offsetX, player.y + offsetY),
                    p2: k.vec2(
                        player.x + Math.cos(angle + offset) * attackPreview.range + offsetX,
                        player.y + Math.sin(angle + offset) * attackPreview.range + offsetY,
                    ),
                    width: 3,
                    color: k.rgb(244, 202, 83),
                    opacity: alpha,
                });
            });
        }
        particles.forEach((particle) => {
            k.drawCircle({
                pos: k.vec2(particle.x + offsetX, particle.y + offsetY),
                radius: particle.size,
                color: rgb(k, particle.color),
                opacity: clamp(particle.life / particle.maxLife, 0, 1),
            });
        });

        if (blackout > 0) {
            const pulse = 0.76 + Math.sin(elapsed * 8) * 0.08;
            k.drawRect({ pos: k.vec2(0, 0), width: GAME_WIDTH, height: GAME_HEIGHT, color: k.rgb(0, 0, 0), opacity: pulse });
            k.drawCircle({ pos: k.vec2(player.x, player.y), radius: 96, color: k.rgb(48, 55, 64), opacity: 0.3 });
        }

        if (messageTimer > 0) {
            k.drawText({
                text: message,
                pos: k.vec2(GAME_WIDTH / 2, 58),
                size: 24,
                anchor: 'center',
                color: k.rgb(242, 221, 164),
                outline: { width: 5, color: k.rgb(16, 12, 20) },
            });
        }
    }

    window.addEventListener('keydown', handleKeyDown, { passive: false });
    window.addEventListener('keyup', handleKeyUp);
    document.addEventListener('visibilitychange', handleVisibility);
    k.onUpdate(() => update(Math.min(k.dt(), 0.05)));
    k.onDraw(draw);
    startFloor(1, false);

    return {
        restart,
        setPaused(value) {
            if (gameOver || victory) return;
            paused = value;
            clearPressed();
            onPauseChange(paused);
        },
        setSoundEnabled(value) {
            audio.setEnabled(value);
            if (value) audio.unlock();
        },
        nextTrack() {
            audio.nextTrack();
        },
        pressControl,
        releaseControl,
        useSpecialAbility,
        useVoiceMessage,
        saveVoiceMessageForLater,
        submitCodeChallenge,
        continueAfterFloor,
        destroy() {
            clearQteTimer();
            window.removeEventListener('keydown', handleKeyDown);
            window.removeEventListener('keyup', handleKeyUp);
            document.removeEventListener('visibilitychange', handleVisibility);
            audio.destroy();
            k.quit();
        },
    };
}
