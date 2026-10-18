import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';

function probe(command, json = false) {
    const output = execFileSync('bash', ['scripts/ci/release.sh', command], {
        encoding: 'utf8', timeout: 100000,
    });
    return json ? JSON.parse(output) : output;
}

test('scheduler discovers pending work and worker delivers mail and creates WebP images', async ({ request }) => {
    test.setTimeout(180000);
    try {
        probe('pause-worker');
        probe('prepare');
        await expect.poll(() => probe('status', true).scheduler_dispatched, {
            message: 'The running scheduler must discover pending restock and image work',
            timeout: 90000, intervals: [2000],
        }).toBe(true);
    } finally {
        probe('resume-worker');
    }

    await expect.poll(() => {
        const state = probe('status', true);
        return state.orders_sent && state.restock_sent && state.image_ready && state.pending_jobs === 0;
    }, { timeout: 30000, intervals: [1000] }).toBe(true);

    const state = probe('status', true);
    expect(state.failed_jobs).toBe(0);
    expect(state.dimensions).toEqual([[480, 300, 'image/webp'], [960, 600, 'image/webp']]);
    const image = await request.get(`/storage/${state.image_path}`);
    expect(image.ok()).toBe(true);
    expect(image.headers()['content-type']).toContain('image/webp');

    const mailURL = `http://127.0.0.1:${process.env.RELEASE_MAIL_PORT || '18026'}/api/v1/messages`;
    const inbox = async () => {
        const response = await request.get(mailURL);
        expect(response.ok()).toBe(true);
        return response.json();
    };
    const messages = await inbox();
    expect(messages.total).toBe(3);
    for (const order of state.orders) {
        expect(messages.messages.some(message => message.Subject.includes(order.number)
            && message.To.some(recipient => recipient.Address === order.email))).toBe(true);
    }
    expect(messages.messages.some(message => message.Subject.includes('available again')
        && message.To.some(recipient => recipient.Address === 'ci-scheduler@example.test'))).toBe(true);

    probe('redeliver');
    await expect.poll(() => probe('status', true).pending_jobs, { timeout: 30000 }).toBe(0);
    const repeated = probe('status', true);
    expect(repeated.orders_sent && repeated.restock_sent && repeated.image_ready).toBe(true);
    expect(repeated.failed_jobs).toBe(0);
    expect((await inbox()).total).toBe(3);
});
