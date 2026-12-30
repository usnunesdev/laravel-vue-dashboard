<script setup>
import { computed, nextTick, ref } from 'vue';
import CashFlowChart from '../components/CashFlowChart.vue';
import ExpensesByCategory from '../components/ExpensesByCategory.vue';
import PeriodFilters from '../components/PeriodFilters.vue';
import SummaryMetrics from '../components/SummaryMetrics.vue';
import TransactionForm from '../components/TransactionForm.vue';
import TransactionsTable from '../components/TransactionsTable.vue';
import { financeApi } from '../api/financeApi.js';
import { formatDate } from '../lib/money.js';
import { useDashboard } from '../composables/useDashboard.js';

const props = defineProps({
    userName: { type: String, default: 'Usuário' },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
const { filters, searchText, state, setFilters, setSearch, setPage, clearFilters, retry } = useDashboard();
const formOpen = ref(false);
const activeTransaction = ref(null);
const formTrigger = ref(null);
const transactionForm = ref(null);

const activeCategoryName = computed(() => state.categories.find((category) => String(category.id) === String(filters.category_id))?.name);
const activePeriod = computed(() => `${formatDate(filters.from)} a ${formatDate(filters.to)}`);
const totalExpenseCents = computed(() => state.summary?.expense_cents ?? 0);
const showActiveFilters = computed(() => Boolean(filters.category_id || filters.type || filters.q));

function openCreate(event) {
    formTrigger.value = event.currentTarget;
    activeTransaction.value = null;
    formOpen.value = true;
    nextTick(() => transactionForm.value?.focusFirstField());
}

function openEdit(transaction, trigger) {
    formTrigger.value = trigger;
    activeTransaction.value = transaction;
    formOpen.value = true;
    nextTick(() => transactionForm.value?.focusFirstField());
}

function closeForm() {
    formOpen.value = false;
    activeTransaction.value = null;
    nextTick(() => formTrigger.value?.focus());
}

async function saveTransaction(payload) {
    if (activeTransaction.value) {
        await financeApi.updateTransaction(activeTransaction.value.id, payload);
    } else {
        await financeApi.createTransaction(payload);
    }

    const page = filters.page;
    await retry();

    if (page > 1 && state.transactions.length === 0) {
        await setPage(page - 1);
    }
}

async function deleteTransaction(transaction) {
    const confirmed = window.confirm(`Excluir o lançamento “${transaction.description}”?`);
    if (!confirmed) return;

    try {
        await financeApi.deleteTransaction(transaction.id);
        const page = filters.page;
        await retry();

        if (page > 1 && state.transactions.length === 0) {
            await setPage(page - 1);
        }
    } catch (error) {
        state.error = error;
    }
}

function removeFilter(key) {
    void setFilters({ [key]: '' });
}
</script>

<template>
  <header class="app-header">
    <a
      class="brand"
      href="/dashboard"
      aria-label="Painel Financeiro"
    >
      <span class="brand-mark">PF</span>
      <span class="brand-name">Painel Financeiro</span>
    </a>
    <div class="account-menu">
      <span class="account-name">{{ props.userName }}</span>
      <form
        method="post"
        action="/logout"
      >
        <input
          type="hidden"
          name="_token"
          :value="csrfToken"
        >
        <button
          class="text-button logout-button"
          type="submit"
        >
          Sair
        </button>
      </form>
    </div>
  </header>

  <main class="dashboard-page">
    <section class="page-intro">
      <div>
        <p class="eyebrow">
          CONTROLE DO PERÍODO
        </p>
        <h1>Visão geral</h1>
        <p class="page-description">
          Receitas, despesas e lançamentos realizados em um só lugar.
        </p>
      </div>
      <button
        class="button button-primary new-transaction-button"
        type="button"
        @click="openCreate"
      >
        Novo lançamento
      </button>
    </section>

    <div class="demo-note">
      <span
        class="demo-note-dot"
        aria-hidden="true"
      /> Ambiente didático com dados fictícios
    </div>

    <PeriodFilters
      :filters="filters"
      :categories="state.categories"
      :search-text="searchText"
      @apply="(value) => setFilters(value)"
      @search="setSearch"
      @clear="clearFilters"
    />

    <section
      class="period-heading"
      aria-label="Período selecionado"
    >
      <div>
        <h2>Resumo financeiro</h2>
        <p>{{ activePeriod }}</p>
      </div>
      <div
        v-if="showActiveFilters"
        class="active-filter-list"
        aria-label="Filtros ativos"
      >
        <button
          v-if="activeCategoryName"
          class="filter-chip"
          type="button"
          :aria-label="`Remover filtro de categoria ${activeCategoryName}`"
          @click="removeFilter('category_id')"
        >
          {{ activeCategoryName }} <span aria-hidden="true">×</span>
        </button>
        <button
          v-if="filters.type"
          class="filter-chip"
          type="button"
          :aria-label="`Remover filtro de ${filters.type === 'income' ? 'entrada' : 'saída'}`"
          @click="removeFilter('type')"
        >
          {{ filters.type === 'income' ? 'Entradas' : 'Saídas' }} <span aria-hidden="true">×</span>
        </button>
        <button
          v-if="filters.q"
          class="filter-chip"
          type="button"
          aria-label="Remover busca"
          @click="removeFilter('q')"
        >
          Busca: {{ filters.q }} <span aria-hidden="true">×</span>
        </button>
      </div>
    </section>

    <div
      v-if="state.error"
      class="alert alert-error dashboard-alert"
      role="alert"
    >
      <span>Não foi possível atualizar os dados. Tente novamente.</span>
      <button
        class="text-button"
        type="button"
        @click="retry"
      >
        Tentar novamente
      </button>
    </div>

    <p
      v-if="state.loading && !state.summary"
      class="loading-note"
      role="status"
      aria-live="polite"
    >
      Atualizando indicadores e lançamentos…
    </p>
    <SummaryMetrics
      v-else-if="state.summary"
      :summary="state.summary"
    />

    <div class="visual-grid">
      <CashFlowChart :monthly="state.monthly" />
      <ExpensesByCategory
        :categories="state.expensesByCategory"
        :total-cents="totalExpenseCents"
      />
    </div>

    <TransactionsTable
      :transactions="state.transactions"
      :pagination="state.pagination"
      :loading="state.loading"
      @edit="openEdit"
      @delete="deleteTransaction"
      @page="setPage"
    />
  </main>

  <TransactionForm
    v-if="formOpen"
    :key="activeTransaction?.id ?? 'new'"
    ref="transactionForm"
    :categories="state.categories"
    :transaction="activeTransaction"
    :default-category-id="filters.category_id"
    :default-type="filters.type || 'expense'"
    :on-save="saveTransaction"
    @close="closeForm"
  />
</template>
