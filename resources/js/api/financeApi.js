const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

async function request(url, { method = 'GET', body, signal } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-TOKEN'] = csrfToken();
    }

    const response = await fetch(url, {
        method,
        headers,
        credentials: 'same-origin',
        body: body === undefined ? undefined : JSON.stringify(body),
        signal,
    });

    if (response.status === 204) {
        return null;
    }

    const payload = await response.json();

    if (!response.ok) {
        const error = new Error(payload.message ?? 'Não foi possível concluir a solicitação.');
        error.status = response.status;
        error.data = payload;
        throw error;
    }

    return payload;
}

function queryString(filters) {
    const params = new URLSearchParams();
    ['from', 'to', 'category_id', 'type', 'q', 'page', 'per_page'].forEach((key) => {
        if (filters[key] !== undefined && filters[key] !== null && filters[key] !== '') {
            params.set(key, String(filters[key]));
        }
    });

    return params.toString();
}

export const financeApi = {
    async getCategories({ signal } = {}) {
        const payload = await request('/api/v1/categories', { signal });
        return payload.data;
    },

    async getDashboard(filters, { signal } = {}) {
        const payload = await request(`/api/v1/dashboard?${queryString(filters)}`, { signal });
        return payload.data;
    },

    async getTransactions(filters, { signal } = {}) {
        return request(`/api/v1/transactions?${queryString(filters)}`, { signal });
    },

    async createTransaction(data) {
        const payload = await request('/api/v1/transactions', { method: 'POST', body: data });
        return payload.data;
    },

    async updateTransaction(id, data) {
        const payload = await request(`/api/v1/transactions/${id}`, { method: 'PATCH', body: data });
        return payload.data;
    },

    deleteTransaction(id) {
        return request(`/api/v1/transactions/${id}`, { method: 'DELETE' });
    },
};
