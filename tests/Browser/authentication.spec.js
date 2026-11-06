import { test, expect } from '@playwright/test';

for (const transition of ['registration', 'login']) {
    test(`${transition} prevents returning to guest forms through history, links, and direct URLs`, async ({ page, context }, testInfo) => {
        const email = `auth-history-${transition}-${testInfo.project.name}-${Date.now()}@example.test`;
        const password = 'demo1234';
        const loginTab = await context.newPage();
        const registerTab = await context.newPage();

        // Keep real guest links open in other tabs while this tab signs in.
        await loginTab.goto('/login');
        await registerTab.goto('/register');
        await expect(loginTab.getByRole('heading', { name: 'Sign in', exact: true })).toBeVisible();
        await expect(registerTab.getByRole('heading', { name: 'Create an account', exact: true })).toBeVisible();

        await page.goto('/account');
        await expect(page).toHaveURL(/\/login$/);
        await page.getByRole('link', { name: 'Create an account', exact: true }).click();
        await page.getByLabel('Name', { exact: true }).fill('Authentication History Demo');
        await page.getByLabel('Email', { exact: true }).fill(email);
        await page.getByLabel('Password', { exact: true }).fill(password);
        await page.getByLabel('Confirm password', { exact: true }).fill(password);
        await page.getByRole('button', { name: 'Create an account', exact: true }).click();
        await expect(page).toHaveURL(/\/account$/);

        if (transition === 'login') {
            await page.getByRole('button', { name: 'Sign out', exact: true }).click();
            await expect(page).toHaveURL(/\/$/);
            await page.goto('/account');
            await page.getByLabel('Email', { exact: true }).fill(email);
            await page.getByLabel('Password', { exact: true }).fill(password);
            await page.getByRole('button', { name: 'Sign in', exact: true }).click();
            await expect(page).toHaveURL(/\/account$/);
        }

        // Back must revalidate the cached guest page with the server.
        const historyRedirect = page.waitForResponse(response => response.request().method() === 'GET'
            && /\/(login|register)$/.test(new URL(response.url()).pathname)
            && response.status() === 302);
        await page.goBack();
        await historyRedirect;
        await expect(page).toHaveURL(/\/account$/);
        await expect(page.getByRole('heading', { name: 'Your account', exact: true })).toBeVisible();

        // Even guest links still visible in stale tabs must run the guest middleware.
        await loginTab.getByRole('link', { name: 'Create an account', exact: true }).click();
        await expect(loginTab).toHaveURL(/\/account$/);
        await expect(loginTab.getByRole('heading', { name: 'Your account', exact: true })).toBeVisible();
        await registerTab.getByRole('region', { name: 'Create an account', exact: true }).getByRole('link', { name: 'Sign in', exact: true }).click();
        await expect(registerTab).toHaveURL(/\/account$/);
        await expect(registerTab.getByRole('heading', { name: 'Your account', exact: true })).toBeVisible();
        await loginTab.close();
        await registerTab.close();

        for (const url of ['/login', '/register', '/forgot-password', '/reset-password/unused-token']) {
            await page.goto(url);
            await expect(page).toHaveURL(/\/account$/);
            await expect(page.getByRole('heading', { name: 'Your account', exact: true })).toBeVisible();
        }

        // Cache an authenticated page through Inertia, then cross the logout boundary.
        await page.getByRole('link', { name: 'Order history', exact: true }).click();
        await expect(page).toHaveURL(/\/orders$/);
        await page.goBack();
        await expect(page.getByRole('heading', { name: 'Your account', exact: true })).toBeVisible();
        await page.getByRole('button', { name: 'Sign out', exact: true }).click();
        await expect(page).toHaveURL(/\/$/);
        const logoutRedirect = page.waitForResponse(response => new URL(response.url()).pathname === '/account'
            && response.status() === 409
            && response.headers()['x-inertia-location'] === new URL('/account', page.url()).href);
        await page.goBack();
        await logoutRedirect;
        await expect(page).toHaveURL(/\/login$/);
        await expect(page.getByRole('heading', { name: 'Sign in', exact: true })).toBeVisible();
    });
}
