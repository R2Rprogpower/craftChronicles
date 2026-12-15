import { useCallback, useEffect, useRef, useState } from 'react';
import { GameAudio } from './audio';
import { BIRDS, WORLD } from './config';
import { FlappyEngine } from './engine';
import { PoemModal } from './PoemModal';
import {
    loadBestScore,
    loadMuted,
    loadSelectedBird,
    saveBestScore,
    saveMuted,
    saveSelectedBird,
} from './storage';

export default function App() {
    const canvasRef = useRef(null);
    const engineRef = useRef(null);
    const audioRef = useRef(null);
    const phaseRef = useRef('select');
    const poemButtonRef = useRef(null);
    const [bird, setBird] = useState(loadSelectedBird);
    const [phase, setPhase] = useState('select');
    const [score, setScore] = useState(0);
    const [best, setBest] = useState(loadBestScore);
    const [muted, setMuted] = useState(loadMuted);
    const [poemOpen, setPoemOpen] = useState(false);

    useEffect(() => {
        phaseRef.current = phase;
    }, [phase]);

    useEffect(() => {
        const gameAudio = new GameAudio();
        gameAudio.setMuted(muted);
        audioRef.current = gameAudio;
        return () => gameAudio.destroy();
    }, []);

    useEffect(() => {
        audioRef.current?.setMuted(muted);
        saveMuted(muted);
    }, [muted]);

    const handleScore = useCallback((nextScore) => {
        setScore(nextScore);
        audioRef.current?.effect('score');
    }, []);

    const handleGameOver = useCallback((finalScore) => {
        setPhase('gameover');
        audioRef.current?.effect('hit');
        setBest((currentBest) => {
            const nextBest = Math.max(currentBest, finalScore);
            saveBestScore(nextBest);
            return nextBest;
        });
    }, []);

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return undefined;
        const context = canvas.getContext('2d');
        const engine = new FlappyEngine({ onScore: handleScore, onGameOver: handleGameOver });
        engineRef.current = engine;
        let animationFrame = 0;
        let previousTime = performance.now();

        const frame = (time) => {
            const delta = Math.min((time - previousTime) / 1000, 0.05);
            previousTime = time;
            engine.elapsed += phaseRef.current === 'playing' ? 0 : delta;
            if (phaseRef.current === 'playing') engine.update(delta);
            context.clearRect(0, 0, WORLD.width, WORLD.height);
            engine.draw(context, bird, phaseRef.current);
            animationFrame = requestAnimationFrame(frame);
        };

        animationFrame = requestAnimationFrame(frame);
        return () => {
            cancelAnimationFrame(animationFrame);
            engineRef.current = null;
        };
    }, [bird, handleGameOver, handleScore]);

    const unlockAudio = useCallback(() => {
        void audioRef.current?.unlock();
    }, []);

    const startGame = useCallback(() => {
        unlockAudio();
        engineRef.current?.reset();
        setScore(0);
        setPhase('ready');
    }, [unlockAudio]);

    const flap = useCallback(() => {
        if (poemOpen || phaseRef.current === 'select' || phaseRef.current === 'paused' || phaseRef.current === 'gameover') return;
        unlockAudio();
        if (phaseRef.current === 'ready') setPhase('playing');
        engineRef.current?.flap();
        audioRef.current?.effect('flap');
    }, [poemOpen, unlockAudio]);

    const togglePause = useCallback(() => {
        setPhase((current) => (current === 'playing' ? 'paused' : current === 'paused' ? 'playing' : current));
    }, []);

    useEffect(() => {
        const onKeyDown = (event) => {
            if (event.code === 'Space' || event.code === 'ArrowUp') {
                event.preventDefault();
                flap();
            }
            if (event.code === 'KeyP' && (phaseRef.current === 'playing' || phaseRef.current === 'paused')) togglePause();
        };
        const onVisibilityChange = () => {
            if (document.hidden && phaseRef.current === 'playing') setPhase('paused');
        };
        window.addEventListener('keydown', onKeyDown, { passive: false });
        document.addEventListener('visibilitychange', onVisibilityChange);
        return () => {
            window.removeEventListener('keydown', onKeyDown);
            document.removeEventListener('visibilitychange', onVisibilityChange);
        };
    }, [flap, togglePause]);

    const selectBird = (selectedBird) => {
        setBird(selectedBird);
        saveSelectedBird(selectedBird.id);
    };

    const closePoem = useCallback(() => {
        setPoemOpen(false);
        window.requestAnimationFrame(() => poemButtonRef.current?.focus());
    }, []);

    const phaseTitle = {
        ready: 'Приготовься!',
        paused: 'Пауза',
        gameover: 'Полёт окончен',
    }[phase];

    return (
        <main className="game-page">
            <header className="game-header">
                <div>
                    <span className="eyebrow">Craft Chronicles представляет</span>
                    <h1>Пять птиц: радужный полёт</h1>
                </div>
                <nav className="header-actions" aria-label="Игровые действия">
                    <button ref={poemButtonRef} type="button" className="soft-button" onClick={() => setPoemOpen(true)}>
                        Стих о птицах
                    </button>
                    <button type="button" className="icon-button" onClick={() => { unlockAudio(); setMuted((value) => !value); }} aria-label={muted ? 'Включить музыку' : 'Выключить музыку'}>
                        {muted ? '🔇' : '♫'}
                    </button>
                </nav>
            </header>

            <section className="game-shell" aria-label="Игровое поле">
                <canvas
                    ref={canvasRef}
                    width={WORLD.width}
                    height={WORLD.height}
                    onPointerDown={flap}
                    aria-label="Радужное небо с птицей и препятствиями"
                />

                {phase !== 'select' && (
                    <div className="scoreboard" aria-live="polite">
                        <span>Счёт <strong>{score}</strong></span>
                        <span>Рекорд <strong>{best}</strong></span>
                    </div>
                )}

                {(phase === 'playing' || phase === 'paused') && (
                    <button type="button" className="pause-button" onClick={(event) => { event.stopPropagation(); togglePause(); }}>
                        {phase === 'paused' ? 'Продолжить' : 'Пауза'}
                    </button>
                )}

                {phase === 'select' && (
                    <div className="game-panel selection-panel">
                        <span className="eyebrow">Выбери героя</span>
                        <h2>Кто сегодня покоряет радугу?</h2>
                        <div className="bird-grid">
                            {BIRDS.map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    className={`bird-card ${bird.id === item.id ? 'is-selected' : ''}`}
                                    style={{ '--bird-color': item.color, '--bird-accent': item.accent }}
                                    onClick={() => selectBird(item)}
                                    aria-pressed={bird.id === item.id}
                                >
                                    <span className="bird-avatar" aria-hidden="true">{item.symbol}</span>
                                    <strong>{item.name}</strong>
                                </button>
                            ))}
                        </div>
                        <button type="button" className="primary-button" onClick={startGame}>Лететь за {bird.name}</button>
                    </div>
                )}

                {phaseTitle && (
                    <div className="game-panel compact-panel">
                        <span className="eyebrow">{bird.name}</span>
                        <h2>{phaseTitle}</h2>
                        {phase === 'ready' && <p>Нажми пробел, стрелку вверх или коснись неба.</p>}
                        {phase === 'paused' && <button type="button" className="primary-button" onClick={togglePause}>Продолжить</button>}
                        {phase === 'gameover' && (
                            <>
                                <p>Счёт: <strong>{score}</strong> · рекорд: <strong>{best}</strong></p>
                                <div className="panel-actions">
                                    <button type="button" className="primary-button" onClick={startGame}>Ещё раз</button>
                                    <button type="button" className="soft-button" onClick={() => setPhase('select')}>Сменить птицу</button>
                                </div>
                            </>
                        )}
                    </div>
                )}
            </section>

            <p className="controls-hint">Пробел / ↑ / тап — взмах · P — пауза</p>
            {poemOpen && <PoemModal onClose={closePoem} />}
        </main>
    );
}
