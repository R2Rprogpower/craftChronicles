import { useEffect, useRef, useState } from 'react';
import { createGame } from './game/createGame';
import { loadSettings, saveSettings } from './game/storage';

const EMPTY_HUD = {
    floor: 1,
    score: 0,
    combo: 0,
    health: 100,
    stamina: 100,
    rage: 0,
    seed: 0,
    exitOpen: false,
};

const ARROW_LABELS = {
    ArrowUp: '↑',
    ArrowDown: '↓',
    ArrowLeft: '←',
    ArrowRight: '→',
};

function BirthdayModal({ onClose }) {
    const closeRef = useRef(null);

    useEffect(() => {
        closeRef.current?.focus();
        const onKey = (event) => {
            if (event.key === 'Escape' || event.key === 'Enter') onClose();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [onClose]);

    return (
        <div className="pv-modal-backdrop" role="presentation">
            <section className="pv-birthday" role="dialog" aria-modal="true" aria-labelledby="birthday-title">
                <div className="pv-confetti" aria-hidden="true">✦ ★ ✦</div>
                <p className="pv-kicker">ПЕРСОНАЛЬНОЕ СООБЩЕНИЕ</p>
                <h1 id="birthday-title">Паша Ворона,<br />с днём рождения!</h1>
                <p>Я тебя очень люблю. Спасибо, что ты есть.</p>
                <p>Живи долго и счастливо!</p>
                <button ref={closeRef} className="pv-primary" type="button" onClick={onClose}>
                    Спасибо ❤️
                </button>
            </section>
        </div>
    );
}

function MainMenu({ settings, keyboardEnabled, onStart, onToggleSound, onToggleGore }) {
    useEffect(() => {
        if (!keyboardEnabled) return undefined;
        const onKey = (event) => {
            if (event.key === 'Enter') onStart();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [keyboardEnabled, onStart]);

    return (
        <main className="pv-menu">
            <div className="pv-city" aria-hidden="true">
                <span className="pv-building building-a" />
                <span className="pv-building building-b" />
                <span className="pv-building building-c" />
                <span className="pv-drone">◆</span>
            </div>
            <section className="pv-menu-card">
                <p className="pv-kicker">ХАРЬКОВ · ГДЕ-ТО ПОСЛЕ ПОЛУНОЧИ</p>
                <h1>ПАША<br /><span>ВОРОНА</span></h1>
                <p className="pv-subtitle">ЧЕМПИОН ПОДЪЕЗДА</p>
                <div className="pv-story">
                    <div className="pv-monitor" aria-hidden="true"><span>DEFEND<br />ANCIENT</span></div>
                    <p>
                        Паша почти выиграл катку. Но сверху опять сверлят, поют и двигают
                        табуретки. Настало время подняться и попросить потише.
                    </p>
                </div>
                <button className="pv-primary pv-start" type="button" onClick={onStart}>
                    ПОДНЯТЬСЯ К СОСЕДЯМ
                </button>
                <div className="pv-menu-options">
                    <button type="button" onClick={onToggleSound} aria-pressed={settings.musicEnabled && settings.effectsEnabled}>
                        {settings.musicEnabled && settings.effectsEnabled ? 'ЗВУК: ВКЛ' : 'ЗВУК: ВЫКЛ'}
                    </button>
                    <button type="button" onClick={onToggleGore} aria-pressed={settings.reducedGore}>
                        {settings.reducedGore ? 'КРОВЬ: МЕНЬШЕ' : 'КРОВЬ: МНОГО'}
                    </button>
                </div>
                <p className="pv-warning">Игра содержит стилизованное насилие и кровь.</p>
            </section>
            <aside className="pv-controls" aria-label="Управление">
                <h2>Управление</h2>
                <p><kbd>←</kbd><kbd>↑</kbd><kbd>↓</kbd><kbd>→</kbd><span>движение</span></p>
                <p><kbd>Q</kbd><span>джеб</span></p>
                <p><kbd>W</kbd><span>хук</span></p>
                <p><kbd>E</kbd><span>апперкот</span></p>
                <p><kbd>R</kbd><span>чемпионский раунд</span></p>
            </aside>
        </main>
    );
}

function Meter({ label, value, color }) {
    return (
        <div className="pv-meter">
            <span>{label}</span>
            <i><b style={{ width: `${Math.max(0, Math.min(100, value))}%`, background: color }} /></i>
            <strong>{Math.round(value)}</strong>
        </div>
    );
}

function Hud({ hud, soundEnabled, onToggleSound }) {
    return (
        <div className="pv-hud" aria-live="polite">
            <div className="pv-hud-left">
                <Meter label="ЗДОРОВЬЕ" value={hud.health} color="#d83a4e" />
                <Meter label="ВЫНОСЛИВОСТЬ" value={hud.stamina} color="#48b98b" />
                <Meter label="ЯРОСТЬ R" value={hud.rage} color="#e3bd43" />
            </div>
            <div className="pv-hud-center">
                <strong>ЭТАЖ {hud.floor}</strong>
                <span>{hud.exitOpen ? 'ЛЕСТНИЦА ОТКРЫТА' : 'СОСЕДИ ШУМЯТ'}</span>
            </div>
            <div className="pv-hud-right">
                <strong>{hud.score.toLocaleString('ru-RU')}</strong>
                <span>{hud.combo > 1 ? `СЕРИЯ ×${hud.combo}` : 'ОЧКИ'}</span>
                <button type="button" onClick={onToggleSound} aria-label={soundEnabled ? 'Выключить звук' : 'Включить звук'}>
                    {soundEnabled ? '♪' : '×'}
                </button>
            </div>
        </div>
    );
}

function QteOverlay({ qte }) {
    if (!qte) return null;
    return (
        <section className="pv-qte" aria-live="assertive" style={{ '--qte-color': qte.event.color }}>
            <p>{qte.event.hint}</p>
            <h2>{qte.event.label}</h2>
            <div className="pv-qte-keys">
                {qte.keys.map((key, index) => (
                    <kbd key={`${key}-${index}`} className={index < qte.index ? 'done' : index === qte.index ? 'current' : ''}>
                        {ARROW_LABELS[key]}
                    </kbd>
                ))}
            </div>
            <div className="pv-qte-time"><i style={{ width: `${Math.min(100, qte.remaining / 4.2 * 100)}%` }} /></div>
        </section>
    );
}

function GameOver({ result, bestFloor, bestScore, onRestart, onMenu }) {
    useEffect(() => {
        if (!result) return undefined;
        const onKey = (event) => {
            if (event.key === 'Enter') onRestart();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [onRestart, result]);

    if (!result) return null;
    return (
        <section className="pv-overlay pv-game-over" role="dialog" aria-modal="true" aria-labelledby="game-over-title">
            <p className="pv-kicker">ТИШИНЫ НЕ БУДЕТ</p>
            <h2 id="game-over-title">ПАША УПАЛ</h2>
            <p className="pv-cause">{result.cause}</p>
            <dl>
                <div><dt>Этаж</dt><dd>{result.floor}</dd></div>
                <div><dt>Очки</dt><dd>{result.score.toLocaleString('ru-RU')}</dd></div>
                <div><dt>Лучшая серия</dt><dd>×{result.bestCombo}</dd></div>
                <div><dt>Время</dt><dd>{result.time} сек.</dd></div>
                <div><dt>Рекорд</dt><dd>{Math.max(bestFloor, result.floor)} / {Math.max(bestScore, result.score).toLocaleString('ru-RU')}</dd></div>
            </dl>
            <p className="pv-seed">SEED {result.seed}</p>
            <div className="pv-overlay-actions">
                <button className="pv-primary" type="button" onClick={onRestart}>ЕЩЁ РАЗ</button>
                <button type="button" onClick={onMenu}>В МЕНЮ</button>
            </div>
        </section>
    );
}

export default function App() {
    const [showBirthday, setShowBirthday] = useState(true);
    const [phase, setPhase] = useState('menu');
    const [settings, setSettings] = useState(() => loadSettings());
    const [hud, setHud] = useState(EMPTY_HUD);
    const [paused, setPaused] = useState(false);
    const [qte, setQte] = useState(null);
    const [gameOver, setGameOver] = useState(null);
    const canvasRef = useRef(null);
    const controllerRef = useRef(null);

    const soundEnabled = settings.musicEnabled && settings.effectsEnabled;

    useEffect(() => {
        if (phase !== 'game' || !canvasRef.current) return undefined;
        const controller = createGame({
            canvas: canvasRef.current,
            settings,
            onHud: setHud,
            onGameOver: (result) => {
                setGameOver(result);
                if (result) {
                    setSettings((current) => saveSettings({
                        ...current,
                        bestFloor: Math.max(current.bestFloor, result.floor),
                        bestScore: Math.max(current.bestScore, result.score),
                    }));
                }
            },
            onPauseChange: setPaused,
            onQte: setQte,
        });
        controllerRef.current = controller;
        return () => {
            controller.destroy();
            controllerRef.current = null;
        };
        // Game settings are captured at the beginning of a run intentionally.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [phase]);

    function toggleSound() {
        setSettings((current) => {
            const enabled = !(current.musicEnabled && current.effectsEnabled);
            const next = saveSettings({ ...current, musicEnabled: enabled, effectsEnabled: enabled });
            controllerRef.current?.setSoundEnabled(enabled);
            return next;
        });
    }

    function toggleGore() {
        setSettings((current) => saveSettings({ ...current, reducedGore: !current.reducedGore }));
    }

    function startGame() {
        setGameOver(null);
        setHud(EMPTY_HUD);
        setPhase('game');
    }

    function returnToMenu() {
        setGameOver(null);
        setQte(null);
        setPaused(false);
        setPhase('menu');
    }

    return (
        <div className="pv-app">
            {phase === 'menu' ? (
                <MainMenu
                    settings={settings}
                    keyboardEnabled={!showBirthday}
                    onStart={startGame}
                    onToggleSound={toggleSound}
                    onToggleGore={toggleGore}
                />
            ) : (
                <main className="pv-game-page">
                    <canvas ref={canvasRef} className="pv-canvas" aria-label="Игровое поле: Паша Ворона поднимается по этажам" />
                    <Hud hud={hud} soundEnabled={soundEnabled} onToggleSound={toggleSound} />
                    <div className="pv-ability-bar" aria-label="Приёмы">
                        <span><kbd>Q</kbd> Джеб</span>
                        <span><kbd>W</kbd> Хук</span>
                        <span><kbd>E</kbd> Апперкот</span>
                        <span className={hud.rage >= 100 ? 'ready' : ''}><kbd>R</kbd> Чемпионский раунд</span>
                    </div>
                    <QteOverlay qte={qte} />
                    {paused && !gameOver && (
                        <section className="pv-overlay pv-pause" role="dialog" aria-modal="true" aria-label="Пауза">
                            <p className="pv-kicker">СОСЕДИ ПОДОЖДУТ</p>
                            <h2>ПАУЗА</h2>
                            <button className="pv-primary" type="button" onClick={() => controllerRef.current?.setPaused(false)}>
                                ПРОДОЛЖИТЬ
                            </button>
                            <button type="button" onClick={returnToMenu}>В МЕНЮ</button>
                        </section>
                    )}
                    <GameOver
                        result={gameOver}
                        bestFloor={settings.bestFloor}
                        bestScore={settings.bestScore}
                        onRestart={() => controllerRef.current?.restart()}
                        onMenu={returnToMenu}
                    />
                </main>
            )}
            {showBirthday && <BirthdayModal onClose={() => setShowBirthday(false)} />}
        </div>
    );
}
