import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

async function registerAndCreatePerson(page) {
    const unique = `${Date.now()}-${Math.random().toString(16).slice(2)}`;

    await page.goto('/register');
    await page.getByLabel('Name').fill('E2E Family Author');
    await page.getByLabel('Email').fill(`family-${unique}@example.test`);
    await page.getByLabel('Password', { exact: true }).fill('Local-only-password-123!');
    await page.getByLabel('Repeat password').fill('Local-only-password-123!');
    await page.getByRole('button', { name: 'Create account and continue' }).click();

    await expect(page).toHaveURL(/\/family-chronicles$/);
    await page.getByText('+ Добавить человека').click();
    await page.locator('#personForm').getByLabel('Имя').fill('Анна Тестовая');
    await page.locator('#personForm').getByLabel('Дата рождения').fill('1960-05-14');
    await page.locator('#personForm').getByRole('button', { name: 'Сохранить' }).click();

    await expect(page.locator('#workspace')).toBeVisible();
    await expect(page.locator('#questionText')).not.toHaveText('Выберите человека, чтобы начать.');
}

test('creates a private biography, uploads evidence and downloads portable exports', async ({ page }) => {
    await registerAndCreatePerson(page);

    await page.locator('#answerText').fill('Воспоминание, сохранённое браузерным smoke-тестом.');
    await page.getByRole('button', { name: 'Сохранить ответ' }).click();
    await expect(page.locator('#answerStatus')).toContainText('Отвечено');

    const uploadResponse = page.waitForResponse((response) =>
        response.url().includes('/attachments') && response.request().method() === 'POST',
    );
    await page.locator('#attachmentInput').setInputFiles({
        name: 'evidence.png',
        mimeType: 'image/png',
        buffer: Buffer.from(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            'base64',
        ),
    });
    expect((await uploadResponse).status()).toBe(201);

    await page.locator('#profileDetails summary').click();
    const jsonDownload = page.waitForEvent('download');
    await page.locator('#jsonExportLink').click();
    await expect((await jsonDownload).suggestedFilename()).toMatch(/\.json$/);

    const gedcomDownload = page.waitForEvent('download');
    await page.locator('#gedcomExportLink').click();
    await expect((await gedcomDownload).suggestedFilename()).toMatch(/\.ged$/);
});

test('has keyboard landmarks and no serious automated accessibility violations', async ({ page }) => {
    await registerAndCreatePerson(page);

    await page.reload();
    await page.keyboard.press('Tab');
    await expect(page.locator('.fc-skip-link')).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.locator('#familyChronicles')).toBeFocused();

    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    const blocking = results.violations.filter(({ impact }) => impact === 'critical' || impact === 'serious');

    expect(blocking, JSON.stringify(blocking, null, 2)).toEqual([]);
});
