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

test('creates a temporary test account with one clear action', async ({ page }) => {
    await page.goto('/login');
    await expect(page.getByText('Только вымышленные данные')).toBeVisible();
    await page.getByRole('button', { name: 'Начать с пустого аккаунта' }).click();

    await expect(page).toHaveURL(/\/family-chronicles$/);
    await expect(page.getByRole('heading', { name: 'Временный тестовый аккаунт' })).toBeVisible();
    await expect(page.getByRole('button', { name: /Тестировщик .* · Я/ })).toBeVisible();
    await expect(page.getByText('Для приглашения другого тестировщика создайте его вымышленную карточку и отправьте сгенерированную ссылку.')).toBeVisible();
    await expect(page.getByText('Не вводите ничего личного.')).toBeVisible();
});

test('opens a filled fictional family demo', async ({ page }) => {
    await page.goto('/login');
    await page.getByRole('button', { name: 'Открыть заполненное демо' }).click();

    await expect(page).toHaveURL(/\/family-chronicles$/);
    await expect(page.getByRole('heading', { name: 'Временный тестовый аккаунт' })).toBeVisible();

    const people = page.getByRole('group', { name: 'Профили людей' });
    await expect(people.getByRole('button')).toHaveCount(5);
    await expect(people.getByRole('button', { name: /Алекс Маркович Доу · Я/ })).toBeVisible();
    await expect(people.getByRole('button', { name: /Мира Элисовна Доу · мама/ })).toBeVisible();
    await expect(people.getByRole('button', { name: /Виктор Антонович Доу · папа/ })).toBeVisible();
    await expect(people.getByRole('button', { name: /Лина Викторовна Доу · сестра/ })).toBeVisible();
    await expect(people.getByRole('button', { name: /Тео Миронович Озёрный · дедушка/ })).toBeVisible();
    await expect(page.locator('[role="progressbar"]')).toHaveAccessibleName(/^10 из /);
});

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

test('creates a person-bound invitation without an email', async ({ page }) => {
    await registerAndCreatePerson(page);

    await page.getByText('+ Добавить человека').click();
    await page.locator('#personForm').getByLabel('Имя').fill('Карина Тестовая');
    await page.locator('#personForm').getByLabel('Кем приходится').fill('сестра');
    await page.locator('#personForm').getByRole('button', { name: 'Сохранить' }).click();
    await expect(page.locator('#toast')).toContainText('Человек добавлен');

    await page.locator('#familySpacesDetails summary').click();
    await page.locator('#inviteWorkspace').selectOption({ index: 1 });
    await page.locator('#invitePerson').selectOption({ label: 'Карина Тестовая — сестра' });
    await page.locator('#familyInviteForm').getByRole('button', { name: 'Создать приглашение' }).click();

    await expect(page.locator('#familyInviteResult')).toContainText('Приглашение для Карина Тестовая — сестра.');
    await expect(page.locator('#familyInviteResult a')).toHaveAttribute('href', /\/family-chronicles\/invitations\//);
});

test('has keyboard landmarks and no serious automated accessibility violations', async ({ page }) => {
    await registerAndCreatePerson(page);

    await page.reload();
    await expect(page.getByRole('main')).toHaveCount(1);
    await expect(page.getByRole('heading', { level: 1, name: 'Семейная летопись' })).toHaveCount(1);
    await page.keyboard.press('Tab');
    await expect(page.locator('.fc-skip-link')).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.locator('#familyChronicles')).toBeFocused();

    const people = page.getByRole('group', { name: 'Профили людей' });
    await expect(people).toBeVisible();
    const anna = people.getByRole('button', { name: 'Анна Тестовая' });
    await anna.click();
    await expect(anna).toHaveAttribute('aria-pressed', 'true');

    const storyMode = page.getByRole('button', { name: 'История по порядку' });
    await storyMode.click();
    await expect(storyMode).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByRole('button', { name: 'Вопрос дня' })).toHaveAttribute('aria-pressed', 'false');

    await expect(page.getByRole('textbox', { name: 'Ваш рассказ' })).toBeVisible();
    const progress = page.locator('[role="progressbar"]');
    await expect(progress).toHaveAccessibleName(/\d+ из \d+/);
    await expect(progress).toHaveAttribute('aria-valuenow', /^\d+$/);
    await expect(page.locator('#saveState')).toHaveAttribute('role', 'status');
    await expect(page.locator('#answerStatus')).toHaveAttribute('aria-live', 'polite');
    await expect(page.locator('#recordingState')).toHaveAttribute('aria-atomic', 'true');

    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    const blocking = results.violations.filter(({ impact }) => impact === 'critical' || impact === 'serious');

    expect(blocking, JSON.stringify(blocking, null, 2)).toEqual([]);
});
