import { expect, test } from '@playwright/test';

test.use({ viewport: { width: 1440, height: 900 } });

test('birthday message, menu and game canvas work without runtime errors', async ({ page }) => {
    const runtimeErrors = [];
    page.on('pageerror', (error) => runtimeErrors.push(error.message));

    await page.goto('/pashavorona');

    await expect(page.getByRole('heading', { name: /Паша Ворона, с днём рождения!/i })).toBeVisible();
    await expect(page.getByText('Я тебя очень люблю. Спасибо, что ты есть.')).toBeVisible();
    await page.getByRole('button', { name: 'Спасибо ❤️' }).click();

    await expect(page.getByRole('heading', { name: 'КАК ИГРАТЬ' })).toBeVisible();
    await expect(page.getByText(/Зачищай этажи, поднимайся всё выше/)).toBeVisible();
    await expect(page.getByText(/крест слева на телефоне/)).toBeVisible();
    await page.getByRole('button', { name: 'ПОНЯЛ, В БОЙ' }).click();

    await expect(page.getByRole('heading', { name: /ПАША ВОРОНА/i })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'ФАБУЛА' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'КАК ДРАТЬСЯ' })).toBeVisible();
    await expect(page.getByText('Игра содержит стилизованное насилие и кровь.')).toBeVisible();
    await page.getByRole('button', { name: 'ПОДНЯТЬСЯ К СОСЕДЯМ' }).click();

    await expect(page.getByLabel(/Игровое поле/)).toBeVisible();
    await expect(page.getByText('ЗДОРОВЬЕ', { exact: true })).toBeVisible();
    await expect(page.getByText('КАТКА БЕЗ ПАШИ')).toBeVisible();
    await expect(page.getByText(/ШУМ ДОМА/)).toBeVisible();
    const tea = page.getByRole('button', { name: /Чай/ });
    await expect(tea).toBeVisible();
    await tea.hover();
    await expect(page.getByRole('tooltip').filter({ hasText: /Ускоряет движение/ })).toBeVisible();
    await page.keyboard.press('2');
    await expect(page.getByText(/ЧАЙ · СПОСОБНОСТЬ ПРИМЕНЕНА/)).toBeVisible();
    await expect(page.getByText(/Serge Quadrado — Russian Loop/)).toBeVisible();
    await page.getByRole('button', { name: 'Следующая песня' }).click();
    await expect(page.getByText(/Serge Quadrado — В руках зимы/)).toBeVisible();
    await page.keyboard.down('ArrowUp');
    await expect(page.locator('.pv-movement kbd.active')).toHaveText('↑');
    await page.keyboard.up('ArrowUp');
    await page.keyboard.down('q');
    await expect(page.locator('.pv-ability.active kbd')).toHaveText('Q');
    await page.keyboard.up('q');
    await expect(page.getByText(/СЛИШКОМ ДАЛЕКО|ПОПАДАНИЕ|ВРАГ НЕ ПЕРЕД/)).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('heading', { name: 'ПАУЗА' })).toBeVisible();
    await page.getByRole('button', { name: 'ПРОДОЛЖИТЬ' }).click();

    expect(runtimeErrors).toEqual([]);
});

test('mobile controls support both thumbs and pause', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/pashavorona');
    await page.getByRole('button', { name: 'Спасибо ❤️' }).click();
    await page.getByRole('button', { name: 'ПОНЯЛ, В БОЙ' }).click();
    await page.getByRole('button', { name: 'ПОДНЯТЬСЯ К СОСЕДЯМ' }).click();

    const moveUp = page.getByRole('button', { name: 'Двигаться вверх' });
    const jab = page.getByRole('button', { name: 'Удар: Джеб' });
    const football = page.getByRole('button', { name: /Поход на футбол/ });
    await expect(moveUp).toBeVisible();
    await expect(jab).toBeVisible();
    await expect(football).toBeVisible();

    await moveUp.dispatchEvent('pointerdown', { pointerId: 1, pointerType: 'touch' });
    await expect(moveUp).toHaveClass(/active/);
    await moveUp.dispatchEvent('pointerup', { pointerId: 1, pointerType: 'touch' });
    await expect(moveUp).not.toHaveClass(/active/);

    await jab.dispatchEvent('pointerdown', { pointerId: 2, pointerType: 'touch' });
    await expect(jab).toHaveClass(/active/);
    await expect(page.getByText(/СЛИШКОМ ДАЛЕКО|ПОПАДАНИЕ|ВРАГ НЕ ПЕРЕД/)).toBeVisible();
    await jab.dispatchEvent('pointerup', { pointerId: 2, pointerType: 'touch' });

    await page.getByRole('button', { name: 'Пауза' }).dispatchEvent('pointerdown', { pointerId: 3, pointerType: 'touch' });
    await expect(page.getByRole('heading', { name: 'ПАУЗА' })).toBeVisible();
});
