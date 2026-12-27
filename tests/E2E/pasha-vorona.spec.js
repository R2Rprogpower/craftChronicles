import { expect, test } from '@playwright/test';

test.use({ viewport: { width: 1440, height: 900 } });

test('birthday message, menu and game canvas work without runtime errors', async ({ page }) => {
    const runtimeErrors = [];
    page.on('pageerror', (error) => runtimeErrors.push(error.message));

    await page.goto('/pashavorona');

    await expect(page.getByRole('heading', { name: /Паша Ворона, с днём рождения!/i })).toBeVisible();
    await expect(page.getByText('Я тебя очень люблю. Спасибо, что ты есть.')).toBeVisible();
    await page.getByRole('button', { name: 'Спасибо ❤️' }).click();

    await expect(page.getByRole('heading', { name: /ПАША ВОРОНА/i })).toBeVisible();
    await expect(page.getByText('Игра содержит стилизованное насилие и кровь.')).toBeVisible();
    await page.getByRole('button', { name: 'ПОДНЯТЬСЯ К СОСЕДЯМ' }).click();

    await expect(page.getByLabel(/Игровое поле/)).toBeVisible();
    await expect(page.getByText('ЗДОРОВЬЕ')).toBeVisible();
    await page.keyboard.press('ArrowUp');
    await page.keyboard.press('q');
    await page.keyboard.press('Escape');
    await expect(page.getByRole('heading', { name: 'ПАУЗА' })).toBeVisible();
    await page.getByRole('button', { name: 'ПРОДОЛЖИТЬ' }).click();

    expect(runtimeErrors).toEqual([]);
});
