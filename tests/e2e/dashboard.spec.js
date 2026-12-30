import { expect, test } from '@playwright/test';

function displayedCents(text) {
    const value = text
        .replace('−', '-')
        .replace(/R\$/g, '')
        .replaceAll('.', '')
        .replace(',', '.')
        .replace(/\s/g, '');

    return Math.round(Number(value) * 100);
}

async function resultCents(page) {
    const value = await page.locator('.metric-card').nth(2).locator('.metric-value').textContent();

    return displayedCents(value ?? '0');
}

test('filters, records, edits and removes a didactic expense', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 1050 });
    await page.goto('/login');
    await page.getByLabel('E-mail').fill('docente@example.test');
    await page.getByLabel('Senha').fill('AulaDemo!2026');
    await page.getByRole('button', { name: 'Acessar painel' }).click();

    await expect(page).toHaveURL(/\/dashboard(?:\?.*)?$/);
    await expect(page.getByRole('heading', { name: 'Visão geral' })).toBeVisible();
    await expect(page.locator('.metric-card').nth(0).locator('.metric-value')).toContainText('15.000,00');
    await expect(page.locator('.metric-card').nth(1).locator('.metric-value')).toContainText('5.000,00');

    if (process.env.SAVE_DOC_SCREENSHOTS === '1') {
        await page.screenshot({ path: 'docs/img/painel-visao-geral.png', fullPage: true });
    }

    const categoryFilter = page.locator('#filter-category');
    await categoryFilter.selectOption({ label: 'Operação' });
    await page.getByRole('button', { name: 'Aplicar', exact: true }).click();
    await expect(page.getByRole('button', { name: 'Remover filtro de categoria Operação' })).toBeVisible();
    const categoryId = await categoryFilter.inputValue();
    const initialResult = await resultCents(page);
    expect(initialResult).toBe(-450_000);

    await page.getByRole('button', { name: 'Novo lançamento' }).click();
    let dialog = page.getByRole('dialog');
    await expect(dialog.getByRole('heading', { name: 'Novo lançamento' })).toBeVisible();
    await dialog.getByLabel('Descrição').fill('Despesa didática');
    await dialog.getByLabel('Valor').fill('250,00');
    await dialog.getByRole('button', { name: 'Salvar lançamento' }).click();

    await expect(dialog).toBeHidden();
    await expect.poll(() => resultCents(page)).toBe(initialResult - 25_000);
    await expect(page.getByRole('button', { name: 'Editar Despesa didática' })).toBeVisible();

    await page.getByRole('button', { name: 'Editar Despesa didática' }).click();
    dialog = page.getByRole('dialog');
    await expect(dialog.getByRole('heading', { name: 'Editar lançamento' })).toBeVisible();
    await page.keyboard.press('Tab');
    await expect(dialog.locator('#amount')).toBeFocused();
    await dialog.getByLabel('Valor').fill('300,00');
    await dialog.getByRole('button', { name: 'Salvar lançamento' }).click();

    await expect.poll(() => resultCents(page)).toBe(initialResult - 30_000);
    await page.reload();
    await expect(page.locator('#filter-category')).toHaveValue(categoryId);
    await expect.poll(() => resultCents(page)).toBe(initialResult - 30_000);

    await page.getByRole('button', { name: 'Novo lançamento' }).click();
    dialog = page.getByRole('dialog');
    await dialog.getByLabel('Descrição').fill('Valor fora do padrão');
    await dialog.getByLabel('Valor').fill('1,239');
    await dialog.getByRole('button', { name: 'Salvar lançamento' }).click();
    await expect(dialog.getByRole('alert')).toContainText('duas casas decimais');

    if (process.env.SAVE_DOC_SCREENSHOTS === '1') {
        await page.screenshot({ path: 'docs/img/validacao-lancamento.png', fullPage: true });
    }

    await dialog.getByRole('button', { name: 'Cancelar' }).click();
    await expect(page.getByRole('button', { name: 'Novo lançamento' })).toBeFocused();

    page.once('dialog', (confirm) => confirm.accept());
    await page.getByRole('button', { name: 'Excluir Despesa didática' }).click();
    await expect(page.getByRole('button', { name: 'Editar Despesa didática' })).toHaveCount(0);
    await expect.poll(() => resultCents(page)).toBe(initialResult);

    await page.getByRole('button', { name: 'Limpar filtros' }).click();
    await expect.poll(() => resultCents(page)).toBe(1_000_000);
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page.getByRole('heading', { name: 'Visão geral' })).toBeVisible();
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);

    if (process.env.SAVE_DOC_SCREENSHOTS === '1') {
        await page.screenshot({ path: 'docs/img/painel-mobile.png', fullPage: true });
    }
});
