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
import { generateFloor } from './generator.js';
import { createRng } from './rng.js';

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
    return {
        id: `${entry.type}-${index}`,
        type: entry.type,
        x: entry.x,
        y: entry.y,
        hp: Math.round(type.hp * difficulty.hpMultiplier),
        maxHp: Math.round(type.hp * difficulty.hpMultiplier),
        speed: type.speed * difficulty.speedMultiplier,
        damage: Math.round(type.damage * difficulty.damageMultiplier),
        cooldown: 0.4 + index * 0.08,
        windup: 0,
        stun: 0,
        flash: 0,
        dead: false,
        facing: { x: 0, y: 1 },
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
    const audio = createAudioEngine({ enabled: settings.musicEnabled && settings.effectsEnabled });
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

    function clearQteTimer() {
        if (qteTimer !== null) window.clearTimeout(qteTimer);
        qteTimer = null;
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
        blackout = 0;
        message = `ЭТАЖ ${floor} · ${rng.pick(['КАРАОКЕ ПОСЛЕ ПОЛУНОЧИ', 'РЕМОНТ БЕЗ ВЫХОДНЫХ', 'СНОВА ШУМЯТ', 'ТИШИНА ОТМЕНЯЕТСЯ'])}`;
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
        clearQteTimer();
        pressed.clear();
        startFloor(1, false);
        audio.unlock();
        onGameOver(null);
        onPauseChange(false);
    }

    function emitHud(force = false) {
        if (!force && hudTimer > 0) return;
        hudTimer = 0.08;
        onHud({
            floor,
            score,
            combo,
            bestCombo,
            health: Math.max(0, Math.round(player.health)),
            stamina: Math.round(player.stamina),
            rage: Math.round(player.rage),
            seed: floorData.seed,
            exitOpen,
        });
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
        pressed.clear();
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

    function hitEnemy(enemy, attack, direction) {
        if (enemy.dead) return;
        let damage = attack.damage;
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
        score += Math.round(damage * (1 + Math.min(combo, 20) * 0.05));
        spawnBlood(enemy.x, enemy.y, attack.damage > 30 ? 16 : 9);
        audio.effect('hit');
        if (enemy.hp <= 0) {
            enemy.dead = true;
            score += 100 + floor * 15;
            spawnBlood(enemy.x, enemy.y, 20);
        }
    }

    function performAttack(key) {
        if (paused || gameOver || qte) return;
        if (key === 'r') {
            if (player.rage < 100 || player.cooldowns.r > 0) return;
            player.rage = 0;
            player.cooldowns.r = 1.5;
            player.invulnerable = 0.65;
            shake = 16;
            enemies.forEach((enemy) => {
                if (!enemy.dead && distance(player, enemy) <= 165) {
                    hitEnemy(enemy, { name: 'Чемпионский раунд', damage: 72, knockback: 95, stun: 1.5 }, normalized(enemy.x - player.x, enemy.y - player.y));
                }
            });
            for (let i = 0; i < 32; i += 1) spawnBlood(player.x, player.y, 1, [232, 196, 62]);
            audio.effect('ultimate');
            message = 'ЧЕМПИОНСКИЙ РАУНД';
            messageTimer = 1.1;
            emitHud(true);
            return;
        }

        const attack = ATTACKS[key];
        if (!attack || player.cooldowns[key] > 0 || player.stamina < attack.stamina) return;
        player.cooldowns[key] = attack.cooldown;
        player.stamina -= attack.stamina;
        const direction = player.facing;
        enemies.forEach((enemy) => {
            if (enemy.dead) return;
            const delta = normalized(enemy.x - player.x, enemy.y - player.y);
            if (distance(player, enemy) <= attack.range && vectorAngleDifference(direction, delta) <= attack.arc / 2) {
                hitEnemy(enemy, attack, direction);
            }
        });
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

    function handleKeyDown(event) {
        const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
        const gameKeys = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'q', 'w', 'e', 'r', 'Escape'];
        if (gameKeys.includes(key)) event.preventDefault();
        if (gameKeys.includes(key)) audio.unlock();

        if (key === 'Escape' && !gameOver) {
            paused = !paused;
            pressed.clear();
            onPauseChange(paused);
            return;
        }
        if (gameOver || paused) return;

        if (qte && key.startsWith('Arrow')) {
            if (key === qte.keys[qte.index]) {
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

        pressed.add(key);
        if (['q', 'w', 'e', 'r'].includes(key) && !event.repeat) performAttack(key);
    }

    function handleKeyUp(event) {
        const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
        pressed.delete(key);
    }

    function handleVisibility() {
        if (document.hidden && !gameOver) {
            paused = true;
            pressed.clear();
            onPauseChange(true);
        }
    }

    function updatePlayer(dt) {
        const dx = (pressed.has('ArrowRight') ? 1 : 0) - (pressed.has('ArrowLeft') ? 1 : 0);
        const dy = (pressed.has('ArrowDown') ? 1 : 0) - (pressed.has('ArrowUp') ? 1 : 0);
        if (dx || dy) {
            const direction = normalized(dx, dy);
            player.facing = direction;
            moveEntity(player, direction.x, direction.y, 178, dt, floorData.obstacles, PLAYER_RADIUS);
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
        if (paused || gameOver) return;
        elapsed += dt;
        hudTimer -= dt;
        messageTimer = Math.max(0, messageTimer - dt);
        shake = Math.max(0, shake - dt * 38);
        blackout = Math.max(0, blackout - dt);
        comboTimer -= dt;
        if (comboTimer <= 0) combo = 0;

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
        }

        if (exitOpen && player.y < WALL + 58 && Math.abs(player.x - GAME_WIDTH / 2) < 70) {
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
        k.drawRect({ pos: k.vec2(0, 0), width: GAME_WIDTH, height: GAME_HEIGHT, color: k.rgb(12, 10, 17) });
        for (let x = WALL; x < GAME_WIDTH - WALL; x += 48) {
            for (let y = WALL; y < GAME_HEIGHT - WALL; y += 48) {
                const alternate = ((x / 48 + y / 48) % 2) > 1;
                k.drawRect({
                    pos: k.vec2(x + offsetX, y + offsetY), width: 47, height: 47,
                    color: alternate ? k.rgb(35, 30, 39) : k.rgb(31, 27, 35),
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

    function drawFighter(entity, bodyColor, isPlayer = false) {
        const x = entity.x;
        const y = entity.y;
        const facing = entity.facing ?? { x: 0, y: 1 };
        const flash = entity.flash > 0;
        const color = flash ? k.rgb(255, 245, 220) : bodyColor;
        k.drawCircle({ pos: k.vec2(x, y + 6), radius: isPlayer ? 18 : 16, color });
        k.drawCircle({ pos: k.vec2(x, y - 13), radius: isPlayer ? 11 : 10, color: isPlayer ? k.rgb(215, 169, 122) : bodyColor });
        k.drawCircle({ pos: k.vec2(x - 17 + facing.x * 5, y + facing.y * 5), radius: 7, color: isPlayer ? k.rgb(191, 35, 49) : color });
        k.drawCircle({ pos: k.vec2(x + 17 + facing.x * 5, y + facing.y * 5), radius: 7, color: isPlayer ? k.rgb(191, 35, 49) : color });
        k.drawLine({ p1: k.vec2(x, y - 2), p2: k.vec2(x + facing.x * 20, y - 2 + facing.y * 20), width: 3, color: k.rgb(241, 223, 156) });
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
            if (enemy.windup > 0) {
                k.drawCircle({
                    pos: k.vec2(enemy.x + offsetX, enemy.y + offsetY),
                    radius: type.range, fill: false, outline: { width: 3, color: k.rgb(245, 184, 75) },
                });
            }
            drawFighter({ ...enemy, x: enemy.x + offsetX, y: enemy.y + offsetY }, rgb(k, type.color));
            const hpWidth = 34 * clamp(enemy.hp / enemy.maxHp, 0, 1);
            k.drawRect({ pos: k.vec2(enemy.x - 17 + offsetX, enemy.y - 34 + offsetY), width: 34, height: 4, color: k.rgb(48, 30, 36) });
            k.drawRect({ pos: k.vec2(enemy.x - 17 + offsetX, enemy.y - 34 + offsetY), width: hpWidth, height: 4, color: k.rgb(215, 69, 77) });
        });

        drawFighter({ ...player, x: player.x + offsetX, y: player.y + offsetY }, k.rgb(215, 169, 122), true);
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
            if (gameOver) return;
            paused = value;
            pressed.clear();
            onPauseChange(paused);
        },
        setSoundEnabled(value) {
            audio.setEnabled(value);
            if (value) audio.unlock();
        },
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
