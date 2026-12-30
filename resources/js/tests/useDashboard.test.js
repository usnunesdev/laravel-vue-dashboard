import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { useDashboard } from '../composables/useDashboard.js';

const emptyTransactions = { data: [], meta: { current_page: 1, last_page: 1, total: 0 } };
const response = (netCents) => ({
    summary: { income_cents: 0, expense_cents: 0, net_cents: netCents },
    monthly: [],
    expenses_by_category: [],
});

const transactions = (description = '') => ({
    ...emptyTransactions,
    data: description ? [{ description }] : [],
});

function deferred() {
    let resolve;
    let reject;
    const promise = new Promise((accept, fail) => {
        resolve = accept;
        reject = fail;
    });

    return { promise, resolve, reject };
}

function mountDashboard(api) {
    let controller;
    const Harness = defineComponent({
        setup() {
            controller = useDashboard({ api });
            return () => h('div');
        },
    });

    return { wrapper: mount(Harness), controller };
}

afterEach(() => {
    window.history.replaceState({}, '', '/dashboard');
    vi.useRealTimers();
});

describe('useDashboard', () => {
    it('ignores a late response after newer filters are applied', async () => {
        const oldDashboard = deferred();
        const oldTransactions = deferred();
        const newDashboard = deferred();
        const newTransactions = deferred();
        const api = {
            getCategories: vi.fn().mockResolvedValue([]),
            getDashboard: vi.fn()
                .mockReturnValueOnce(oldDashboard.promise)
                .mockReturnValueOnce(newDashboard.promise),
            getTransactions: vi.fn()
                .mockReturnValueOnce(oldTransactions.promise)
                .mockReturnValueOnce(newTransactions.promise),
        };
        const { wrapper, controller } = mountDashboard(api);
        await flushPromises();

        controller.setFilters({ category_id: '2' });
        expect(controller.filters.page).toBe(1);
        expect(api.getDashboard.mock.calls[0][1].signal.aborted).toBe(true);

        newDashboard.resolve(response(200));
        newTransactions.resolve(transactions('Novo filtro'));
        await flushPromises();
        expect(controller.state.summary.net_cents).toBe(200);
        expect(controller.state.transactions[0].description).toBe('Novo filtro');

        oldDashboard.resolve(response(100));
        oldTransactions.resolve(transactions('Resposta antiga'));
        await flushPromises();
        expect(controller.state.summary.net_cents).toBe(200);
        expect(controller.state.transactions[0].description).toBe('Novo filtro');
        wrapper.unmount();
    });

    it('clears stale data on failure and can retry', async () => {
        const api = {
            getCategories: vi.fn().mockResolvedValue([]),
            getDashboard: vi.fn()
                .mockRejectedValueOnce(new Error('Falha de rede'))
                .mockResolvedValueOnce(response(500)),
            getTransactions: vi.fn().mockResolvedValue(emptyTransactions),
        };
        const { wrapper, controller } = mountDashboard(api);
        await flushPromises();

        expect(controller.state.summary).toBeNull();
        expect(controller.state.error).toBeTruthy();

        await controller.retry();
        await flushPromises();
        expect(controller.state.summary.net_cents).toBe(500);
        expect(controller.state.error).toBeNull();
        wrapper.unmount();
    });

    it('syncs filters with browser history and resets pagination after a filter change', async () => {
        window.history.replaceState({}, '', '/dashboard?from=2026-12-01&to=2026-12-31&page=3');
        const api = {
            getCategories: vi.fn().mockResolvedValue([]),
            getDashboard: vi.fn().mockResolvedValue(response(0)),
            getTransactions: vi.fn().mockResolvedValue(emptyTransactions),
        };
        const { wrapper, controller } = mountDashboard(api);
        await flushPromises();
        expect(controller.filters.page).toBe(3);

        controller.setFilters({ category_id: '4' });
        await flushPromises();
        expect(controller.filters.page).toBe(1);
        expect(new URLSearchParams(window.location.search).get('category_id')).toBe('4');

        window.history.pushState({}, '', '/dashboard?from=2026-12-01&to=2026-12-31&page=2');
        window.dispatchEvent(new PopStateEvent('popstate'));
        await flushPromises();
        expect(controller.filters.page).toBe(2);
        expect(controller.filters.category_id).toBe('');
        wrapper.unmount();
    });
});
