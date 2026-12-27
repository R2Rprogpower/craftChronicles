const CHALLENGES = Object.freeze({
    2: Object.freeze({
        id: 'missing-semicolon',
        title: 'Пропущена точка с запятой',
        hint: 'В PHP простая команда обычно заканчивается знаком ;',
        brokenCode: `<?php
$noise = 100
echo "Сделайте потише!";`,
        solution: `<?php
$noise = 100;
echo "Сделайте потише!";`,
    }),
    12: Object.freeze({
        id: 'missing-parenthesis',
        title: 'Не закрыта скобка',
        hint: 'У условия if должна быть закрывающая круглая скобка.',
        brokenCode: `<?php
$noise = 12;

if ($noise > 10 {
    echo "Пора наверх!";
}`,
        solution: `<?php
$noise = 12;

if ($noise > 10) {
    echo "Пора наверх!";
}`,
    }),
    14: Object.freeze({
        id: 'missing-return-semicolon',
        title: 'Не завершён return',
        hint: 'Строка с return тоже должна заканчиваться знаком ;',
        brokenCode: `<?php
function verdict(): string
{
    return "Тишина"
}`,
        solution: `<?php
function verdict(): string
{
    return "Тишина";
}`,
    }),
});

function canonicalize(source) {
    return String(source).replace(/\s+/g, '');
}

export const CODE_CHALLENGE_FLOORS = Object.freeze(Object.keys(CHALLENGES).map(Number));

export function getCodeChallenge(floor) {
    return CHALLENGES[floor] ?? null;
}

export function validateCodeChallenge(challenge, source) {
    if (!challenge) return { valid: false, error: 'Задание не найдено.' };
    if (canonicalize(source) === canonicalize(challenge.solution)) return { valid: true, error: null };
    return { valid: false, error: `Код пока не исправлен. Подсказка: ${challenge.hint}` };
}
