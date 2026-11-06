import { test, expect } from '@playwright/test';

test('browse, choose a variant, merge a guest cart, and place a demo order', async ({ page }, testInfo) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/catalog');
    const card = page.locator('.product-card').filter({ hasText: 'Aether Dice Set' });
    await expect(card.getByRole('radio', { name: /Seven-piece set/ })).toBeChecked();
    await expect(card.getByRole('link')).toHaveAttribute('href', /variant=/);
    await card.getByRole('button', { name: 'Add Aether Dice Set to cart', exact: true }).click();
    const box = page.getByRole('dialog', { name: 'Your box' });
    await expect(box.getByRole('heading', { name: 'Aether Dice Set' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Cart, 1 items', exact: true })).toBeVisible();
    await box.getByRole('link', { name: 'View cart', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Your cart', exact: true })).toBeVisible();
    await page.getByRole('link', { name: /checkout/i }).click();
    await expect(page.getByRole('heading', { name: 'Sign in', exact: true })).toBeVisible();
    await page.getByRole('link', { name: 'Create an account', exact: true }).click();
    await page.getByLabel('Name', { exact: true }).fill('Browser Demo');
    const email = `browser-${testInfo.project.name}-${Date.now()}@example.test`;
    await page.getByLabel('Email', { exact: true }).fill(email);
    await page.getByLabel('Password', { exact: true }).fill('demo1234');
    await page.getByLabel('Confirm password', { exact: true }).fill('demo1234');
    await page.getByRole('button', { name: 'Create an account', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Checkout', exact: true })).toBeVisible();
    await page.getByRole('button', { name: /fictional|example/i }).click();
    await page.getByRole('checkbox').check();
    await page.getByRole('button', { name: /place demo order/i }).click();
    await expect(page).toHaveURL(/\/orders\/TS-/);
    await expect(page.getByRole('link', { name: 'Cart, 0 items', exact: true })).toBeVisible();
    const receiptUrl = page.url();
    if (testInfo.project.name === 'mobile') {
        await page.getByRole('button', { name: 'Open navigation', exact: true }).click();
    }
    await page.getByRole('link', { name: 'Account', exact: true }).filter({ visible: true }).click();
    await page.getByRole('button', { name: 'Sign out', exact: true }).click();
    await expect(page).toHaveURL(/\/$/);

    // Both Inertia revalidation and document history must land visibly on /login.
    for (const pathname of ['/account', new URL(receiptUrl).pathname]) {
        const redirect = page.waitForResponse(response => new URL(response.url()).pathname === pathname
            && [302, 409].includes(response.status()));
        await page.goBack();
        await redirect;
        await expect(page).toHaveURL(/\/login$/);
        await expect(page.getByRole('heading', { name: 'Sign in', exact: true })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Your demo order', exact: true })).toHaveCount(0);
    }

    // Keep the intended receipt so signing back in returns to the original order.
    await page.getByLabel('Email', { exact: true }).fill(email);
    await page.getByLabel('Password', { exact: true }).fill('demo1234');
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect(page).toHaveURL(receiptUrl);
    await expect(page.getByRole('heading', { name: 'Your demo order', exact: true })).toBeVisible();
    await page.goto('/cart');
    await expect(page.getByText('Your cart is empty.', { exact: true })).toBeVisible();
    await page.goto('/products/obsidian-dice-set');
    await expect(page.getByRole('button', { name: 'Add to cart', exact: true })).toHaveCount(0);
    await page.getByRole('button', { name: 'Notify when available', exact: true }).click();
    await expect(page.locator('.store-toast')).toHaveText(/We’ll email you when this option is in stock again/);
    await page.getByRole('button', { name: 'Dismiss notification', exact: true }).click();
    await expect(page.locator('.store-toast')).toHaveCount(0);
    await page.getByRole('button', { name: 'Cancel notification', exact: true }).click();
    await expect(page.getByRole('button', { name: 'Notify when available', exact: true })).toBeVisible();
    await page.goto('/catalog');
    const atlas = page.locator('.product-card').filter({ hasText: 'Atlas Playmat' });
    await atlas.hover();
    await atlas.getByRole('radio', { name: /Wide/ }).check({ force: true });
    await expect(atlas.getByRole('button', { name: 'Add Atlas Playmat to cart', exact: true })).toHaveCount(0);
    await atlas.getByRole('button', { name: 'Notify when available: Atlas Playmat', exact: true }).click();
    await expect(page.locator('.store-toast')).toHaveText(/We’ll email you/);
    await expect(atlas.getByRole('button', { name: 'Cancel notification for Atlas Playmat', exact: true })).toBeVisible();
    await atlas.getByRole('link', { name: /View Atlas Playmat/ }).click();
    await expect(page.locator('.variant-form').getByRole('radio', { name: /Wide/ })).toBeChecked();
    await page.getByRole('button', { name: 'Cancel notification', exact: true }).click();
    await page.locator('.variant-form').getByRole('radio', { name: /Standard/ }).check();
    await expect(page.getByRole('button', { name: 'Add to cart', exact: true })).toBeEnabled();
    expect(errors).toEqual([]);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
});

test('unavailable card options remain selectable and direct guests to sign in', async ({ page }) => {
    await page.goto('/catalog');
    const card = page.locator('.product-card').filter({ hasText: 'Atlas Playmat' });
    await card.hover();
    await card.getByRole('radio', { name: /Wide/ }).check({ force: true });
    await card.getByRole('link', { name: 'Notify when available: Atlas Playmat', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Sign in', exact: true })).toBeVisible();
});
