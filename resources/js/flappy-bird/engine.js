import { WORLD } from './config';

const BIRD_RADIUS = 19;
const PIPE_WIDTH = 72;
const DOME_WIDTH = 116;
const DOME_HEIGHT = 40;
const PIPE_SPACING = 300;

function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
}

function circleIntersectsRect(cx, cy, radius, x, y, width, height) {
    const nearestX = clamp(cx, x, x + width);
    const nearestY = clamp(cy, y, y + height);
    return ((cx - nearestX) ** 2) + ((cy - nearestY) ** 2) <= radius ** 2;
}

function circleIntersectsEllipse(cx, cy, radius, ex, ey, rx, ry) {
    const dx = cx - ex;
    const dy = cy - ey;
    const expandedRx = rx + radius;
    const expandedRy = ry + radius;
    return ((dx * dx) / (expandedRx * expandedRx)) + ((dy * dy) / (expandedRy * expandedRy)) <= 1;
}

export class FlappyEngine {
    constructor({ onScore, onGameOver }) {
        this.onScore = onScore;
        this.onGameOver = onGameOver;
        this.reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
        this.reset();
    }

    reset() {
        this.bird = { x: WORLD.birdX, y: WORLD.height / 2, velocity: 0, rotation: 0 };
        this.obstacles = [];
        this.score = 0;
        this.elapsed = 0;
        this.spawnTimer = 0.7;
        this.gameOver = false;
        this.particles = [];
    }

    flap() {
        if (this.gameOver) return;
        this.bird.velocity = -430;
        this.spawnParticles();
    }

    spawnParticles() {
        if (this.reducedMotion) return;
        for (let index = 0; index < 5; index += 1) {
            this.particles.push({
                x: this.bird.x - 18,
                y: this.bird.y + (Math.random() - 0.5) * 12,
                vx: -80 - Math.random() * 100,
                vy: (Math.random() - 0.5) * 70,
                life: 0.45,
            });
        }
    }

    spawnObstacle() {
        const gap = Math.max(152, 196 - Math.min(this.score, 18) * 2);
        const margin = 105;
        const gapY = margin + gap / 2 + Math.random() * (WORLD.height - (margin * 2) - gap);
        this.obstacles.push({ x: WORLD.width + DOME_WIDTH, gapY, gap, passed: false });
    }

    update(deltaSeconds) {
        if (this.gameOver) return;
        const dt = Math.min(deltaSeconds, 0.034);
        this.elapsed += dt;
        const speed = 205 + Math.min(this.score, 25) * 4;

        this.bird.velocity += 1320 * dt;
        this.bird.y += this.bird.velocity * dt;
        this.bird.rotation = clamp(this.bird.velocity / 700, -0.55, 1.05);

        this.spawnTimer -= dt;
        if (this.spawnTimer <= 0) {
            this.spawnObstacle();
            this.spawnTimer = PIPE_SPACING / speed;
        }

        for (const obstacle of this.obstacles) {
            obstacle.x -= speed * dt;
            if (!obstacle.passed && obstacle.x + DOME_WIDTH / 2 < this.bird.x) {
                obstacle.passed = true;
                this.score += 1;
                this.onScore(this.score);
            }
        }
        this.obstacles = this.obstacles.filter((obstacle) => obstacle.x > -DOME_WIDTH);

        for (const particle of this.particles) {
            particle.x += particle.vx * dt;
            particle.y += particle.vy * dt;
            particle.life -= dt;
        }
        this.particles = this.particles.filter((particle) => particle.life > 0);

        if (this.bird.y - BIRD_RADIUS <= 0 || this.bird.y + BIRD_RADIUS >= WORLD.height || this.hasCollision()) {
            this.gameOver = true;
            this.onGameOver(this.score);
        }
    }

    hasCollision() {
        return this.obstacles.some((obstacle) => {
            const gapTop = obstacle.gapY - obstacle.gap / 2;
            const gapBottom = obstacle.gapY + obstacle.gap / 2;
            const stemX = obstacle.x - PIPE_WIDTH / 2;
            const domeX = obstacle.x;

            const topStem = circleIntersectsRect(
                this.bird.x,
                this.bird.y,
                BIRD_RADIUS,
                stemX,
                0,
                PIPE_WIDTH,
                Math.max(0, gapTop - DOME_HEIGHT),
            );
            const bottomStem = circleIntersectsRect(
                this.bird.x,
                this.bird.y,
                BIRD_RADIUS,
                stemX,
                gapBottom + DOME_HEIGHT,
                PIPE_WIDTH,
                Math.max(0, WORLD.height - gapBottom - DOME_HEIGHT),
            );
            const topDome = this.bird.y >= gapTop - DOME_HEIGHT - BIRD_RADIUS
                && circleIntersectsEllipse(this.bird.x, this.bird.y, BIRD_RADIUS, domeX, gapTop - DOME_HEIGHT, DOME_WIDTH / 2, DOME_HEIGHT);
            const bottomDome = this.bird.y <= gapBottom + DOME_HEIGHT + BIRD_RADIUS
                && circleIntersectsEllipse(this.bird.x, this.bird.y, BIRD_RADIUS, domeX, gapBottom + DOME_HEIGHT, DOME_WIDTH / 2, DOME_HEIGHT);

            return topStem || bottomStem || topDome || bottomDome;
        });
    }

    draw(context, bird, phase) {
        this.drawSky(context);
        this.drawRainbow(context);
        this.drawClouds(context);
        for (const obstacle of this.obstacles) this.drawObstacle(context, obstacle);
        this.drawParticles(context, bird.color);

        const idleOffset = phase === 'playing' || this.gameOver ? 0 : Math.sin(this.elapsed * 3) * 7;
        this.drawBird(context, bird, this.bird.x, this.bird.y + idleOffset, this.bird.rotation);
        this.drawFrame(context);
    }

    drawSky(context) {
        const gradient = context.createLinearGradient(0, 0, 0, WORLD.height);
        gradient.addColorStop(0, '#65cfff');
        gradient.addColorStop(0.68, '#c7f1ff');
        gradient.addColorStop(1, '#fff2bd');
        context.fillStyle = gradient;
        context.fillRect(0, 0, WORLD.width, WORLD.height);
    }

    drawRainbow(context) {
        const centerX = WORLD.width * 0.56;
        const centerY = WORLD.height * 0.89;
        const colors = ['#ff5370', '#ff9f43', '#ffe66d', '#36d399', '#45a9ff', '#7c5cff'];
        colors.forEach((color, index) => {
            context.beginPath();
            context.arc(centerX, centerY, 430 - index * 22, Math.PI, Math.PI * 2);
            context.strokeStyle = color;
            context.globalAlpha = 0.78;
            context.lineWidth = 24;
            context.stroke();
        });
        context.globalAlpha = 1;
    }

    drawClouds(context) {
        const drift = this.reducedMotion ? 0 : (this.elapsed * 13) % (WORLD.width + 260);
        const clouds = [
            { x: 130 - drift * 0.35, y: 120, scale: 1.15 },
            { x: 600 - drift * 0.2, y: 190, scale: 0.78 },
            { x: 980 - drift * 0.35, y: 95, scale: 0.95 },
        ];
        for (const cloud of clouds) {
            let x = cloud.x;
            while (x < -180) x += WORLD.width + 300;
            context.fillStyle = 'rgba(255,255,255,.72)';
            context.beginPath();
            context.arc(x, cloud.y, 34 * cloud.scale, 0, Math.PI * 2);
            context.arc(x + 44 * cloud.scale, cloud.y - 12 * cloud.scale, 42 * cloud.scale, 0, Math.PI * 2);
            context.arc(x + 88 * cloud.scale, cloud.y, 31 * cloud.scale, 0, Math.PI * 2);
            context.fill();
        }
    }

    drawObstacle(context, obstacle) {
        const gapTop = obstacle.gapY - obstacle.gap / 2;
        const gapBottom = obstacle.gapY + obstacle.gap / 2;
        const x = obstacle.x;
        const gradient = context.createLinearGradient(x - DOME_WIDTH / 2, 0, x + DOME_WIDTH / 2, 0);
        gradient.addColorStop(0, '#5b2c83');
        gradient.addColorStop(0.5, '#b86dea');
        gradient.addColorStop(1, '#572777');
        context.fillStyle = gradient;
        context.strokeStyle = '#321444';
        context.lineWidth = 4;

        context.fillRect(x - PIPE_WIDTH / 2, 0, PIPE_WIDTH, Math.max(0, gapTop - DOME_HEIGHT));
        context.strokeRect(x - PIPE_WIDTH / 2, -4, PIPE_WIDTH, Math.max(0, gapTop - DOME_HEIGHT + 4));
        context.beginPath();
        context.ellipse(x, gapTop - DOME_HEIGHT, DOME_WIDTH / 2, DOME_HEIGHT, 0, 0, Math.PI);
        context.lineTo(x + DOME_WIDTH / 2, gapTop - DOME_HEIGHT);
        context.closePath();
        context.fill();
        context.stroke();

        context.fillRect(x - PIPE_WIDTH / 2, gapBottom + DOME_HEIGHT, PIPE_WIDTH, WORLD.height - gapBottom - DOME_HEIGHT);
        context.strokeRect(x - PIPE_WIDTH / 2, gapBottom + DOME_HEIGHT, PIPE_WIDTH, WORLD.height - gapBottom - DOME_HEIGHT + 4);
        context.beginPath();
        context.ellipse(x, gapBottom + DOME_HEIGHT, DOME_WIDTH / 2, DOME_HEIGHT, 0, Math.PI, Math.PI * 2);
        context.closePath();
        context.fill();
        context.stroke();
    }

    drawBird(context, bird, x, y, rotation) {
        context.save();
        context.translate(x, y);
        context.rotate(rotation);

        context.fillStyle = 'rgba(37,20,64,.22)';
        context.beginPath();
        context.ellipse(3, 8, 31, 23, 0, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = bird.color;
        context.strokeStyle = '#2d173b';
        context.lineWidth = 4;
        context.beginPath();
        context.ellipse(0, 0, 30, 24, 0, 0, Math.PI * 2);
        context.fill();
        context.stroke();

        const wingLift = Math.sin(this.elapsed * 18) * 7;
        context.fillStyle = bird.accent;
        context.beginPath();
        context.ellipse(-12, 7 + wingLift * 0.25, 17, 10, -0.35, 0, Math.PI * 2);
        context.fill();
        context.stroke();

        context.fillStyle = '#fff';
        context.beginPath();
        context.arc(14, -7, 8, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = '#251532';
        context.beginPath();
        context.arc(17, -7, 3.5, 0, Math.PI * 2);
        context.fill();

        context.fillStyle = '#ffd166';
        context.beginPath();
        context.moveTo(25, -1);
        context.lineTo(43, 5);
        context.lineTo(25, 10);
        context.closePath();
        context.fill();
        context.stroke();

        context.fillStyle = '#fff';
        context.font = '800 13px system-ui, sans-serif';
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillText(bird.symbol, -1, -1);
        context.restore();
    }

    drawParticles(context, color) {
        context.fillStyle = color;
        for (const particle of this.particles) {
            context.globalAlpha = clamp(particle.life / 0.45, 0, 1);
            context.beginPath();
            context.arc(particle.x, particle.y, 4, 0, Math.PI * 2);
            context.fill();
        }
        context.globalAlpha = 1;
    }

    drawFrame(context) {
        const gradient = context.createLinearGradient(0, 0, WORLD.width, 0);
        gradient.addColorStop(0, '#ff4f87');
        gradient.addColorStop(0.5, '#ffe66d');
        gradient.addColorStop(1, '#7c5cff');
        context.strokeStyle = gradient;
        context.lineWidth = 12;
        context.strokeRect(6, 6, WORLD.width - 12, WORLD.height - 12);
    }
}

export const collisionHelpers = { circleIntersectsRect, circleIntersectsEllipse };
