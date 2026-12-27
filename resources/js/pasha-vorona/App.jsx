import { useEffect, useRef, useState } from 'react';
import { createGame } from './game/createGame';
import { ATTACKS } from './game/config';
import { SPECIAL_ABILITIES } from './game/specialAbilities';
import { loadSettings, saveSettings } from './game/storage';

const EMPTY_HUD = {
    floor: 1,
    score: 0,
    combo: 0,
    health: 100,
    stamina: 100,
    rage: 0,
    cooldowns: { q: 0, w: 0, e: 0, r: 0 },
    seed: 0,
    exitOpen: false,
    noise: 0,
    noiseLabel: 'ТЕРПИМО',
    specialAbilities: {},
    dotaMatch: { throneHealth: 100, message: 'Паша, ты где?', elapsed: 0 },
    boss: null,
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

function TutorialModal({ onClose }) {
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
            <section className="pv-tutorial" role="dialog" aria-modal="true" aria-labelledby="tutorial-title">
                <p className="pv-kicker">ПЕРЕД ТЕМ, КАК ИДТИ К СОСЕДЯМ</p>
                <h1 id="tutorial-title">КАК ИГРАТЬ</h1>
                <p className="pv-tutorial-lead">
                    Зачищай этажи, поднимайся всё выше и набирай общий счёт. На 5-м, 10-м и 15-м
                    этажах тебя ждёт Кузуб. Победи его в третий раз — и в доме наконец станет тихо.
                </p>
                <div className="pv-tutorial-grid">
                    <article>
                        <h2>ДВИЖЕНИЕ</h2>
                        <p><b>Стрелки</b> на клавиатуре или крест слева на телефоне. Паша бьёт туда, куда смотрит.</p>
                    </article>
                    <article>
                        <h2>УДАРЫ</h2>
                        <p><b>Q</b> — джеб, <b>W</b> — хук, <b>E</b> — апперкот, <b>R</b> — ультимейт при 100 ярости.</p>
                    </article>
                    <article>
                        <h2>КАК ПРОЙТИ ЭТАЖ</h2>
                        <p>Победи всех соседей, посмотри оценку эффективности и иди в открытую лестницу наверху.</p>
                    </article>
                    <article>
                        <h2>ТРЕВОГИ И QTE</h2>
                        <p>Когда появится последовательность стрелок, быстро повтори её крестом или клавиатурой.</p>
                    </article>
                    <article>
                        <h2>ГОЛОСОВУХА</h2>
                        <p>На этажах 3, 9 и 15 появляется заряд <b>F</b>: примени сразу или сохрани, чтобы разом убрать всех врагов позже.</p>
                    </article>
                    <article>
                        <h2>ПОЧИНИ КОД</h2>
                        <p>После этажей 2, 12 и 14 исправь одну простую ошибку в PHP. Без верного ответа лестница не откроется.</p>
                    </article>
                    <article>
                        <h2>СПОСОБНОСТИ 1–4</h2>
                        <p>Все доступны сразу и каждая работает один раз: лечение, чай, острая шава и радужный футбол.</p>
                    </article>
                    <article>
                        <h2>ШУМ И DOTA</h2>
                        <p>Длинные комбо будят весь дом. А твоя катка тем временем продолжается без тебя.</p>
                    </article>
                </div>
                <p className="pv-tutorial-tip">Броню лучше пробивать W или E. Следи за выносливостью, здоровьем и яростью на панели.</p>
                <button ref={closeRef} className="pv-primary" type="button" onClick={onClose}>
                    ПОНЯЛ, В БОЙ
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
                    <div>
                        <h2>ФАБУЛА</h2>
                        <p>
                            Харьков. Ночь. Паша — чемпион по боксу и почти чемпион этой катки в Dota.
                            Но сверху снова караоке, дрель и табуретка, которую двигают с 1997 года.
                            Паша идёт договариваться кулаками. На 15-м этаже ждёт финальный Кузуб.
                        </p>
                    </div>
                </div>
                <section className="pv-rules" aria-labelledby="combat-rules-title">
                    <h2 id="combat-rules-title">КАК ДРАТЬСЯ</h2>
                    <ul>
                        <li>Стрелки двигают и поворачивают Пашу: удар идёт только вперёд.</li>
                        <li><b>Q</b> быстрый джеб без затрат; <b>W</b> широкий хук; <b>E</b> мощный апперкот.</li>
                        <li><b>R</b> бьёт всех рядом, когда ярость заполнена до 100.</li>
                        <li>Бронированный сосед получает от джеба 35% урона — бей хуком или апперкотом.</li>
                    </ul>
                </section>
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
                <p><kbd>1</kbd><kbd>2</kbd><kbd>3</kbd><kbd>4</kbd><span>одноразовые способности</span></p>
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

const ABILITIES = [
    { key: 'q', name: 'Джеб', cooldown: ATTACKS.q.cooldown, cost: 'БЕСПЛАТНО' },
    { key: 'w', name: 'Хук', cooldown: ATTACKS.w.cooldown, cost: `${ATTACKS.w.stamina} ВЫН` },
    { key: 'e', name: 'Апперкот', cooldown: ATTACKS.e.cooldown, cost: `${ATTACKS.e.stamina} ВЫН` },
    { key: 'r', name: 'Чемпион', cooldown: 1.5, cost: '100 ЯР' },
];

function Hud({ hud, pressedKeys, feedback, track, soundEnabled, onToggleSound, onNextTrack }) {
    const pressed = new Set(pressedKeys);
    return (
        <div className="pv-cockpit">
            <div className={`pv-combat-feedback ${feedback?.tone ?? ''}`} aria-live="assertive">
                {feedback?.text ?? 'ПОДОЙДИ И ПОВЕРНИСЬ К ВРАГУ'}
            </div>
            <div className="pv-hud" aria-label="Игровая панель">
                <div className="pv-movement" aria-label="Движение">
                    <kbd className={pressed.has('ArrowUp') ? 'active' : ''}>↑</kbd>
                    <kbd className={pressed.has('ArrowLeft') ? 'active' : ''}>←</kbd>
                    <kbd className={pressed.has('ArrowDown') ? 'active' : ''}>↓</kbd>
                    <kbd className={pressed.has('ArrowRight') ? 'active' : ''}>→</kbd>
                </div>
                <div className="pv-hero-status">
                    <div className="pv-portrait" aria-hidden="true"><span>ПВ</span></div>
                    <div className="pv-vitals">
                        <Meter label="ЗДОРОВЬЕ" value={hud.health} color="#d83a4e" />
                        <Meter label="ВЫНОСЛИВОСТЬ" value={hud.stamina} color="#48b98b" />
                        <Meter label="ЯРОСТЬ" value={hud.rage} color="#e3bd43" />
                    </div>
                </div>
                <div className="pv-abilities" aria-label="Приёмы">
                    {ABILITIES.map((ability) => {
                        const remaining = hud.cooldowns?.[ability.key] ?? 0;
                        const blocked = ability.key === 'r'
                            ? hud.rage < 100
                            : hud.stamina < (ATTACKS[ability.key]?.stamina ?? 0);
                        return (
                            <div
                                key={ability.key}
                                className={`pv-ability ${pressed.has(ability.key) ? 'active' : ''} ${blocked ? 'blocked' : ''} ${ability.key === 'r' && hud.rage >= 100 ? 'ready' : ''}`}
                            >
                                <kbd>{ability.key.toUpperCase()}</kbd>
                                <strong>{ability.name}</strong>
                                <small>{remaining > 0 ? `${remaining.toFixed(1)} с` : ability.cost}</small>
                                <i style={{ height: `${Math.min(100, remaining / ability.cooldown * 100)}%` }} />
                            </div>
                        );
                    })}
                </div>
                <div className="pv-match-status">
                    <strong>ЭТАЖ {hud.floor}</strong>
                    <span>{hud.exitOpen ? 'ЛЕСТНИЦА ОТКРЫТА' : hud.noiseLabel}</span>
                    <b>{hud.score.toLocaleString('ru-RU')} · {hud.combo > 1 ? `СЕРИЯ ×${hud.combo}` : 'ОЧКИ'}</b>
                </div>
                <div className="pv-music">
                    <span>СЕЙЧАС ИГРАЕТ</span>
                    <strong>{track ? `${track.artist} — ${track.title}` : 'Плейлист готов'}</strong>
                    <div>
                        <button type="button" onClick={onToggleSound} aria-label={soundEnabled ? 'Выключить звук' : 'Включить звук'}>{soundEnabled ? '♪' : '×'}</button>
                        <button type="button" onClick={onNextTrack} aria-label="Следующая песня">»</button>
                    </div>
                </div>
            </div>
        </div>
    );
}

function BossBar({ boss }) {
    if (!boss) return null;
    const percent = Math.max(0, Math.min(100, boss.hp / boss.maxHp * 100));
    return (
        <section className="pv-boss-bar" aria-label={`Здоровье босса ${boss.name}`}>
            <div><span>{boss.name}</span><b>ФАЗА {boss.stage}</b></div>
            <i><b style={{ width: `${percent}%` }} /></i>
            <strong>{Math.ceil(boss.hp)} / {boss.maxHp}</strong>
        </section>
    );
}

function RunStatus({ hud }) {
    const dota = hud.dotaMatch ?? EMPTY_HUD.dotaMatch;
    return (
        <aside className="pv-run-status" aria-label="Шум и состояние фоновой катки">
            <div className="pv-noise-meter">
                <span>ШУМ ДОМА · {hud.noiseLabel}</span>
                <i><b style={{ width: `${Math.max(0, Math.min(100, hud.noise ?? 0))}%` }} /></i>
            </div>
            <div className="pv-dota-status">
                <span>КАТКА БЕЗ ПАШИ</span>
                <i><b style={{ width: `${dota.throneHealth}%` }} /></i>
                <strong>ТРОН {dota.throneHealth}% · «{dota.message}»</strong>
            </div>
        </aside>
    );
}

function SpecialAbilityBar({ state, onUse }) {
    return (
        <div className="pv-special-abilities" aria-label="Одноразовые способности">
            {SPECIAL_ABILITIES.map((ability) => {
                const status = state?.[ability.id] ?? { used: false, remaining: 0 };
                return (
                    <button
                        key={ability.key}
                        type="button"
                        className={`${status.used ? 'used' : ''} ${status.remaining > 0 ? 'active' : ''}`}
                        onClick={() => onUse(ability.key)}
                        disabled={status.used && status.remaining <= 0}
                        aria-label={`${ability.key}: ${ability.name}`}
                        aria-describedby={`pv-special-${ability.id}`}
                    >
                        <kbd>{ability.key}</kbd>
                        <span>{ability.name}</span>
                        {status.remaining > 0 && <b>{status.remaining.toFixed(1)} с</b>}
                        <small id={`pv-special-${ability.id}`} role="tooltip">{ability.description}</small>
                    </button>
                );
            })}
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

function FloorComplete({ result, onContinue }) {
    const continueRef = useRef(null);

    useEffect(() => {
        if (result) continueRef.current?.focus();
    }, [result]);

    if (!result) return null;
    return (
        <section className="pv-overlay pv-floor-complete" role="dialog" aria-modal="true" aria-labelledby="floor-complete-title">
            <p className="pv-kicker">ЭТАЖ {result.floor} ЗАЧИЩЕН</p>
            <div className={`pv-grade grade-${result.grade.toLowerCase()}`} aria-label={`Оценка ${result.grade}`}>
                <strong>{result.grade}</strong>
                <span>{result.efficiency}%</span>
            </div>
            <h2 id="floor-complete-title">{result.label}</h2>
            <dl className="pv-floor-stats">
                <div><dt>Время</dt><dd>{result.time.toFixed(1)} с</dd></div>
                <div><dt>Точность</dt><dd>{result.accuracy}%</dd></div>
                <div><dt>Получено урона</dt><dd>{result.damageTaken}</dd></div>
                <div><dt>Очки этажа</dt><dd>+{result.floorScore.toLocaleString('ru-RU')}</dd></div>
            </dl>
            <div className="pv-total-score">
                <span>ОБЩИЙ СЧЁТ</span>
                <strong>{result.totalScore.toLocaleString('ru-RU')}</strong>
            </div>
            <button ref={continueRef} className="pv-primary" type="button" onClick={onContinue}>
                К ЛЕСТНИЦЕ <small>ENTER</small>
            </button>
        </section>
    );
}

function VoiceMessagePrompt({ state, onUse, onSave }) {
    const buttonRef = useRef(null);

    useEffect(() => {
        if (state?.prompt) buttonRef.current?.focus();
    }, [state]);

    if (!state?.prompt) return null;
    return (
        <section className="pv-voice-message" role="dialog" aria-modal="true" aria-labelledby="voice-message-title">
            <p className="pv-kicker">ЭТАЖ {state.unlockedFloor} · НОВЫЙ ЗАРЯД</p>
            <h2 id="voice-message-title">ПОРА ОТВЕТИТЬ</h2>
            <p>Паша достаёт телефон и записывает соседям всё, что накопилось.</p>
            <button ref={buttonRef} type="button" onClick={onUse}>
                <kbd>F</kbd>
                <strong>ЗАПИСАТЬ ГОЛОСОВУХУ</strong>
                <span>ОДНИМ УДАРОМ УБИВАЕТ ВСЕХ ВРАГОВ</span>
            </button>
            <button className="pv-voice-save" type="button" onClick={onSave}>СОХРАНИТЬ НА ПОТОМ</button>
        </section>
    );
}

function CodeChallenge({ challenge, onSubmit }) {
    const [source, setSource] = useState('');
    const [error, setError] = useState(null);
    const editorRef = useRef(null);

    useEffect(() => {
        if (!challenge) return;
        setSource(challenge.brokenCode);
        setError(null);
        window.requestAnimationFrame(() => editorRef.current?.focus());
    }, [challenge]);

    if (!challenge) return null;

    function submit(event) {
        event.preventDefault();
        const result = onSubmit(source);
        if (!result?.valid) setError(result?.error ?? 'В коде ещё есть ошибка.');
    }

    return (
        <section className="pv-code-challenge" role="dialog" aria-modal="true" aria-labelledby="code-challenge-title">
            <form onSubmit={submit}>
                <p className="pv-kicker">ЭТАЖ {challenge.floor} · СОСЕДИ ПОБЕЖДЕНЫ</p>
                <h2 id="code-challenge-title">ИСПРАВЬ PHP-КОД</h2>
                <p>В коде одна простая синтаксическая ошибка. Исправь её, чтобы открыть итоги этажа.</p>
                <label htmlFor="pv-code-editor">{challenge.title}</label>
                <textarea
                    ref={editorRef}
                    id="pv-code-editor"
                    value={source}
                    onChange={(event) => setSource(event.target.value)}
                    spellCheck="false"
                    aria-describedby="pv-code-hint"
                />
                <p id="pv-code-hint" className="pv-code-hint">Подсказка: {challenge.hint}</p>
                {error && <p className="pv-code-error" role="alert">{error}</p>}
                <button className="pv-primary" type="submit">ОКЕЙ, ПРОВЕРИТЬ</button>
            </form>
        </section>
    );
}

function SavedVoiceMessage({ state, onUse }) {
    if (!state?.available || state.prompt) return null;
    return (
        <button className="pv-saved-voice" type="button" onClick={onUse} aria-label="Использовать сохранённую голосовуху">
            <kbd>F</kbd>
            <span>ГОЛОСОВУХА ГОТОВА</span>
        </button>
    );
}

const TOUCH_CONTROLS = [
    { key: 'ArrowUp', label: '↑', aria: 'Двигаться вверх', className: 'up' },
    { key: 'ArrowLeft', label: '←', aria: 'Двигаться влево', className: 'left' },
    { key: 'ArrowDown', label: '↓', aria: 'Двигаться вниз', className: 'down' },
    { key: 'ArrowRight', label: '→', aria: 'Двигаться вправо', className: 'right' },
];

function TouchButton({ control, active, onDown, onUp }) {
    function press(event) {
        event.preventDefault();
        try {
            event.currentTarget.setPointerCapture?.(event.pointerId);
        } catch {
            // Synthetic pointer events used by tests do not own a native pointer capture.
        }
        onDown(control.key);
    }

    function release(event) {
        event.preventDefault();
        onUp(control.key);
    }

    return (
        <button
            className={`${control.className ?? ''} ${active ? 'active' : ''}`}
            type="button"
            aria-label={control.aria}
            onPointerDown={press}
            onPointerUp={release}
            onPointerCancel={release}
            onContextMenu={(event) => event.preventDefault()}
        >
            {control.label}
        </button>
    );
}

function TouchControls({ pressedKeys, onDown, onUp }) {
    const pressed = new Set(pressedKeys);
    return (
        <div className="pv-touch-controls" aria-label="Сенсорное управление">
            <div className="pv-touch-movement" aria-label="Движение левой рукой">
                {TOUCH_CONTROLS.map((control) => (
                    <TouchButton key={control.key} control={control} active={pressed.has(control.key)} onDown={onDown} onUp={onUp} />
                ))}
            </div>
            <TouchButton
                control={{ key: 'Escape', label: 'Ⅱ', aria: 'Пауза', className: 'pv-touch-pause' }}
                active={false}
                onDown={onDown}
                onUp={onUp}
            />
            <div className="pv-touch-attacks" aria-label="Удары правой рукой">
                {ABILITIES.map((ability) => (
                    <TouchButton
                        key={ability.key}
                        control={{ key: ability.key, label: ability.key.toUpperCase(), aria: `Удар: ${ability.name}` }}
                        active={pressed.has(ability.key)}
                        onDown={onDown}
                        onUp={onUp}
                    />
                ))}
            </div>
        </div>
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

function Victory({ result, onRestart, onMenu }) {
    if (!result) return null;
    return (
        <section className="pv-overlay pv-victory" role="dialog" aria-modal="true" aria-labelledby="victory-title">
            <p className="pv-kicker">15-Й ЭТАЖ ЗАЧИЩЕН</p>
            <h2 id="victory-title">В ДОМЕ НАКОНЕЦ ТИХО</h2>
            <p>Кузуб побеждён в третий раз. Катка, правда, почти закончилась без Паши.</p>
            <dl>
                <div><dt>Общий счёт</dt><dd>{result.score.toLocaleString('ru-RU')}</dd></div>
                <div><dt>Время</dt><dd>{result.time} сек.</dd></div>
                <div><dt>Лучшее комбо</dt><dd>×{result.bestCombo}</dd></div>
                <div><dt>Макс. шум</dt><dd>{result.maxNoise}%</dd></div>
                <div><dt>Кузубов</dt><dd>{result.bossesDefeated}</dd></div>
                <div><dt>Способностей</dt><dd>{result.abilitiesUsed}/4</dd></div>
                <div><dt>Голосовух</dt><dd>{result.voiceMessagesUsed}</dd></div>
                <div><dt>PHP исправлено</dt><dd>{result.codeChallengesSolved}</dd></div>
            </dl>
            <p className="pv-victory-dota">Трон: {result.dotaMatch.throneHealth}% · «{result.dotaMatch.message}»</p>
            <div className="pv-overlay-actions">
                <button className="pv-primary" type="button" onClick={onRestart}>ЕЩЁ РАЗ</button>
                <button type="button" onClick={onMenu}>В МЕНЮ</button>
            </div>
        </section>
    );
}

export default function App() {
    const [introStep, setIntroStep] = useState('birthday');
    const [phase, setPhase] = useState('menu');
    const [settings, setSettings] = useState(() => loadSettings());
    const [hud, setHud] = useState(EMPTY_HUD);
    const [paused, setPaused] = useState(false);
    const [qte, setQte] = useState(null);
    const [gameOver, setGameOver] = useState(null);
    const [pressedKeys, setPressedKeys] = useState([]);
    const [combatFeedback, setCombatFeedback] = useState(null);
    const [currentTrack, setCurrentTrack] = useState(null);
    const [floorComplete, setFloorComplete] = useState(null);
    const [voiceMessage, setVoiceMessage] = useState(null);
    const [codeChallenge, setCodeChallenge] = useState(null);
    const [victory, setVictory] = useState(null);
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
            onInputChange: setPressedKeys,
            onCombatFeedback: setCombatFeedback,
            onTrackChange: setCurrentTrack,
            onFloorComplete: setFloorComplete,
            onVoiceMessageChange: setVoiceMessage,
            onCodeChallenge: setCodeChallenge,
            onVictory: (result) => {
                setVictory(result);
                if (result) {
                    setSettings((current) => saveSettings({
                        ...current,
                        bestFloor: 15,
                        bestScore: Math.max(current.bestScore, result.score),
                    }));
                }
            },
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
        setCombatFeedback(null);
        setPressedKeys([]);
        setFloorComplete(null);
        setVoiceMessage(null);
        setCodeChallenge(null);
        setVictory(null);
        setPhase('game');
    }

    function returnToMenu() {
        setGameOver(null);
        setQte(null);
        setPaused(false);
        setCombatFeedback(null);
        setPressedKeys([]);
        setFloorComplete(null);
        setVoiceMessage(null);
        setCodeChallenge(null);
        setVictory(null);
        setPhase('menu');
    }

    return (
        <div className="pv-app">
            {phase === 'menu' ? (
                <MainMenu
                    settings={settings}
                    keyboardEnabled={!introStep}
                    onStart={startGame}
                    onToggleSound={toggleSound}
                    onToggleGore={toggleGore}
                />
            ) : (
                <main className="pv-game-page">
                    <canvas ref={canvasRef} className="pv-canvas" aria-label="Игровое поле: Паша Ворона поднимается по этажам" />
                    <BossBar boss={hud.boss} />
                    <RunStatus hud={hud} />
                    <SpecialAbilityBar
                        state={hud.specialAbilities}
                        onUse={(key) => controllerRef.current?.useSpecialAbility(key)}
                    />
                    <Hud
                        hud={hud}
                        pressedKeys={pressedKeys}
                        feedback={combatFeedback}
                        track={currentTrack}
                        soundEnabled={soundEnabled}
                        onToggleSound={toggleSound}
                        onNextTrack={() => controllerRef.current?.nextTrack()}
                    />
                    <TouchControls
                        pressedKeys={pressedKeys}
                        onDown={(key) => controllerRef.current?.pressControl(key)}
                        onUp={(key) => controllerRef.current?.releaseControl(key)}
                    />
                    <QteOverlay qte={qte} />
                    <VoiceMessagePrompt
                        state={voiceMessage}
                        onUse={() => controllerRef.current?.useVoiceMessage()}
                        onSave={() => controllerRef.current?.saveVoiceMessageForLater()}
                    />
                    <SavedVoiceMessage
                        state={voiceMessage}
                        onUse={() => controllerRef.current?.useVoiceMessage()}
                    />
                    <CodeChallenge
                        challenge={codeChallenge}
                        onSubmit={(source) => controllerRef.current?.submitCodeChallenge(source)}
                    />
                    <FloorComplete
                        result={floorComplete}
                        onContinue={() => controllerRef.current?.continueAfterFloor()}
                    />
                    {paused && !gameOver && !victory && !floorComplete && (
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
                    <Victory
                        result={victory}
                        onRestart={() => {
                            setVictory(null);
                            controllerRef.current?.restart();
                        }}
                        onMenu={returnToMenu}
                    />
                </main>
            )}
            {introStep === 'birthday' && <BirthdayModal onClose={() => setIntroStep('tutorial')} />}
            {introStep === 'tutorial' && <TutorialModal onClose={() => setIntroStep(null)} />}
        </div>
    );
}
