import { useEffect, useRef } from 'react';

const POEM = [
    'Вадим зажигает рассвет над землёй,',
    'Он смелость несёт и ведёт за собой.',
    'Adon бережёт в каждом облаке свет,',
    'И другу подскажет негромкий совет.',
    'Молодой учится небу и новым путям,',
    'Он радость полёта дарит всем друзьям.',
    'Дядя Говно — добрый шут и мудрец,',
    'Он грусть превращает в весёлый конец.',
    'Булсфарн собирает мечты в вышине,',
    'Чтоб каждый нашёл своё дело в судьбе.',
    'Пять птиц сквозь радугу вместе летят —',
    'И дружбой любые преграды победят.',
];

export function PoemModal({ onClose }) {
    const closeButton = useRef(null);

    useEffect(() => {
        closeButton.current?.focus();
        const onKeyDown = (event) => {
            if (event.key === 'Escape') onClose();
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [onClose]);

    return (
        <div className="poem-backdrop" role="presentation" onMouseDown={(event) => event.target === event.currentTarget && onClose()}>
            <section className="poem-card" role="dialog" aria-modal="true" aria-labelledby="poem-title">
                <button ref={closeButton} className="icon-button poem-close" type="button" onClick={onClose} aria-label="Закрыть стих">
                    ×
                </button>
                <span className="eyebrow">Сказание радужного неба</span>
                <h2 id="poem-title">Пять добрых птиц</h2>
                <div className="poem-lines">
                    {POEM.map((line) => <p key={line}>{line}</p>)}
                </div>
            </section>
        </div>
    );
}
