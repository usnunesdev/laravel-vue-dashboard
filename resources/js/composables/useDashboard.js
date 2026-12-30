import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { financeApi } from '../api/financeApi.js';

function currentMonthRange() {
    const today = new Date();
    const year = today.getFullYear();
    const month = today.getMonth();
    const first = new Date(year, month, 1);
    const last = new Date(year, month + 1, 0);

    return {
        from: first.toISOString().slice(0, 10),
        to: last.toISOString().slice(0, 10),
    };
}

function readFilters() {
    const params = new URLSearchParams(window.location.search);
    const defaults = currentMonthRange();
    const page = Number.parseInt(params.get('page') ?? '1', 10);
    const perPage = Number.parseInt(params.get('per_page') ?? '12', 10);

    return {
        from: params.get('from') || defaults.from,
        to: params.get('to') || defaults.to,
        category_id: params.get('category_id') || '',
        type: params.get('type') || '',
        q: params.get('q') || '',
        page: Number.isSafeInteger(page) && page > 0 ? page : 1,
        per_page: Number.isSafeInteger(perPage) && perPage > 0 ? Math.min(perPage, 50) : 12,
    };
}

function writeFilters(filters, mode = 'push') {
    const params = new URLSearchParams();
    ['from', 'to', 'category_id', 'type', 'q', 'page', 'per_page'].forEach((key) => {
        const value = filters[key];
        if (value !== undefined && value !== null && value !== '') {
            params.set(key, String(value));
        }
    });

    const query = params.toString();
    const path = `${window.location.pathname}${query ? `?${query}` : ''}`;
    const method = mode === 'replace' ? 'replaceState' : 'pushState';
    window.history[method]({}, '', path);
}

export function useDashboard({ api = financeApi } = {}) {
    const filters = reactive(readFilters());
    const searchText = ref(filters.q);
    const state = reactive({
        categories: [],
        summary: null,
        monthly: [],
        expensesByCategory: [],
        transactions: [],
        pagination: { current_page: 1, last_page: 1, total: 0 },
        loading: false,
        error: null,
    });

    let requestNumber = 0;
    let activeController = null;
    let searchTimer = null;
    let categoriesLoaded = false;

    async function load() {
        const requestId = ++requestNumber;
        activeController?.abort();
        activeController = new AbortController();
        const { signal } = activeController;
        const snapshot = { ...filters };

        state.loading = true;
        state.error = null;
        state.summary = null;
        state.monthly = [];
        state.expensesByCategory = [];
        state.transactions = [];
        state.pagination = { current_page: snapshot.page, last_page: 1, total: 0 };

        try {
            const categoryRequest = categoriesLoaded
                ? Promise.resolve(null)
                : api.getCategories({ signal });
            const [categories, dashboard, transactionPage] = await Promise.all([
                categoryRequest,
                api.getDashboard(snapshot, { signal }),
                api.getTransactions(snapshot, { signal }),
            ]);

            if (requestId !== requestNumber) return;

            if (categories !== null) {
                state.categories = categories;
                categoriesLoaded = true;
            }

            state.summary = dashboard.summary;
            state.monthly = dashboard.monthly;
            state.expensesByCategory = dashboard.expenses_by_category;
            state.transactions = transactionPage.data;
            state.pagination = transactionPage.meta;
        } catch (error) {
            if (requestId === requestNumber && error.name !== 'AbortError') {
                state.summary = null;
                state.monthly = [];
                state.expensesByCategory = [];
                state.transactions = [];
                state.error = error;
            }
        } finally {
            if (requestId === requestNumber) {
                state.loading = false;
            }
        }
    }

    function setFilters(patch, { replace = false, resetPage = true } = {}) {
        window.clearTimeout(searchTimer);
        Object.assign(filters, patch);

        if (resetPage && !Object.hasOwn(patch, 'page')) {
            filters.page = 1;
        }

        if (Object.hasOwn(patch, 'q')) {
            searchText.value = patch.q ?? '';
        }

        writeFilters(filters, replace ? 'replace' : 'push');
        return load();
    }

    function setSearch(value) {
        searchText.value = value;
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => {
            void setFilters({ q: value });
        }, 300);
    }

    function setPage(page) {
        return setFilters({ page }, { resetPage: false });
    }

    function clearFilters() {
        searchText.value = '';
        return setFilters({ category_id: '', type: '', q: '' });
    }

    function handlePopState() {
        Object.assign(filters, readFilters());
        searchText.value = filters.q;
        void load();
    }

    function start() {
        window.addEventListener('popstate', handlePopState);
        if (!new URLSearchParams(window.location.search).has('from')) {
            writeFilters(filters, 'replace');
        }
        void load();
    }

    function stop() {
        window.removeEventListener('popstate', handlePopState);
        window.clearTimeout(searchTimer);
        activeController?.abort();
    }

    onMounted(start);
    onBeforeUnmount(stop);

    return {
        filters,
        searchText,
        state,
        setFilters,
        setSearch,
        setPage,
        clearFilters,
        retry: load,
    };
}
