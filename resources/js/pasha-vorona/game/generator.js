import { ENEMY_ARCHETYPES, GAME_HEIGHT, GAME_WIDTH, WALL } from './config.js';
import { bossEncounter } from './bosses.js';
import { difficultyForFloor } from './difficulty.js';
import { createRng, floorSeed } from './rng.js';

const ROOM_TEMPLATES = [
    [],
    [{ x: 430, y: 145, w: 100, h: 92 }],
    [{ x: 250, y: 250, w: 120, h: 46 }, { x: 590, y: 250, w: 120, h: 46 }],
    [{ x: 210, y: 150, w: 70, h: 150 }, { x: 680, y: 240, w: 70, h: 150 }],
    [{ x: 420, y: 118, w: 120, h: 60 }, { x: 420, y: 360, w: 120, h: 60 }],
    [{ x: 260, y: 150, w: 72, h: 72 }, { x: 628, y: 150, w: 72, h: 72 }, { x: 444, y: 325, w: 72, h: 72 }],
    [{ x: 180, y: 260, w: 190, h: 48 }, { x: 590, y: 260, w: 190, h: 48 }],
    [{ x: 360, y: 135, w: 52, h: 120 }, { x: 548, y: 285, w: 52, h: 120 }],
];

const SPAWN_POINTS = [
    { x: 115, y: 115 }, { x: 480, y: 95 }, { x: 845, y: 115 },
    { x: 125, y: 270 }, { x: 835, y: 270 },
    { x: 120, y: 430 }, { x: 330, y: 420 }, { x: 630, y: 420 }, { x: 840, y: 430 },
];

function pointInsideObstacle(point, obstacle, padding = 28) {
    return point.x >= obstacle.x - padding
        && point.x <= obstacle.x + obstacle.w + padding
        && point.y >= obstacle.y - padding
        && point.y <= obstacle.y + obstacle.h + padding;
}

function distance(a, b) {
    return Math.hypot(a.x - b.x, a.y - b.y);
}

export function generateFloor(runSeed, floor) {
    const seed = floorSeed(runSeed, floor);
    const rng = createRng(seed);
    const difficulty = difficultyForFloor(floor);
    const obstacles = ROOM_TEMPLATES[rng.int(0, ROOM_TEMPLATES.length - 1)].map((item) => ({ ...item }));
    const playerSpawn = { x: GAME_WIDTH / 2, y: GAME_HEIGHT - WALL - 48 };
    const exit = { x: GAME_WIDTH / 2 - 44, y: WALL, w: 88, h: 26 };
    const availableSpawns = SPAWN_POINTS
        .filter((point) => distance(point, playerSpawn) >= 190)
        .filter((point) => obstacles.every((obstacle) => !pointInsideObstacle(point, obstacle)))
        .sort(() => rng.next() - 0.5);
    const encounter = bossEncounter(floor, [
        { x: GAME_WIDTH / 2, y: 165 },
        { x: 180, y: 180 },
        { x: GAME_WIDTH - 180, y: 180 },
    ]);
    if (encounter) {
        return {
            seed,
            floor,
            difficulty,
            obstacles: [],
            enemies: encounter.enemies,
            boss: encounter.boss,
            playerSpawn,
            exit,
            spentBudget: 0,
        };
    }
    const unlocked = Object.entries(ENEMY_ARCHETYPES)
        .filter(([, type]) => type.unlock <= floor)
        .filter(([key]) => key !== 'kuzub')
        .filter(([key]) => key !== 'chairman' || rng.next() < difficulty.eliteChance);

    let budget = difficulty.budget;
    const enemies = [];

    while (budget > 0 && enemies.length < difficulty.maxEnemies && availableSpawns.length > 0) {
        const affordable = unlocked.filter(([, type]) => type.cost <= budget);
        if (affordable.length === 0) break;

        const [type] = rng.pick(affordable);
        const spawn = availableSpawns.shift();
        enemies.push({ type, x: spawn.x, y: spawn.y });
        budget -= ENEMY_ARCHETYPES[type].cost;
    }

    if (enemies.length === 0) {
        const fallback = availableSpawns.shift() ?? SPAWN_POINTS[0];
        enemies.push({ type: 'noisy', x: fallback.x, y: fallback.y });
    }

    return {
        seed,
        floor,
        difficulty,
        obstacles,
        enemies,
        boss: null,
        playerSpawn,
        exit,
        spentBudget: enemies.reduce((sum, enemy) => sum + ENEMY_ARCHETYPES[enemy.type].cost, 0),
    };
}

export function floorIsValid(data) {
    const insideBounds = (point) => point.x > WALL && point.x < GAME_WIDTH - WALL
        && point.y > WALL && point.y < GAME_HEIGHT - WALL;

    return insideBounds(data.playerSpawn)
        && data.enemies.every((enemy) => insideBounds(enemy))
        && data.enemies.every((enemy) => Math.hypot(
            enemy.x - data.playerSpawn.x,
            enemy.y - data.playerSpawn.y,
        ) >= 170)
        && data.enemies.every((enemy) => data.obstacles.every(
            (obstacle) => !pointInsideObstacle(enemy, obstacle),
        ))
        && data.spentBudget <= data.difficulty.budget;
}
