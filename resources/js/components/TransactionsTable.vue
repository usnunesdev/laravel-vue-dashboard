<script setup>
import { formatDate, formatMoney } from '../lib/money.js';

defineProps({
    transactions: { type: Array, default: () => [] },
    pagination: { type: Object, required: true },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['edit', 'delete', 'page']);
</script>

<template>
  <section
    class="transactions-card"
    aria-labelledby="transactions-heading"
    :aria-busy="loading"
  >
    <div class="section-heading table-heading">
      <div>
        <p class="eyebrow">
          MOVIMENTAÇÕES
        </p><h2 id="transactions-heading">
          Lançamentos
        </h2>
      </div>
      <p class="section-caption">
        {{ pagination.total ?? 0 }} {{ pagination.total === 1 ? 'registro' : 'registros' }}
      </p>
    </div>

    <p
      v-if="loading"
      class="table-status"
      role="status"
    >
      Atualizando lançamentos…
    </p>
    <p
      v-else-if="transactions.length === 0"
      class="empty-table"
    >
      Nenhum lançamento encontrado para este período.
    </p>

    <div
      v-else
      class="table-wrap"
    >
      <table class="transaction-table">
        <thead>
          <tr>
            <th scope="col">
              Data
            </th><th scope="col">
              Descrição
            </th><th scope="col">
              Tipo
            </th><th
              scope="col"
              class="amount-column"
            >
              Valor
            </th><th
              scope="col"
              class="actions-column"
            >
              Ações
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="transaction in transactions"
            :key="transaction.id"
          >
            <td data-label="Data">
              {{ formatDate(transaction.occurred_on) }}
            </td>
            <td data-label="Descrição">
              <span class="transaction-description">{{ transaction.description }}</span>
              <span class="transaction-category">{{ transaction.category.name }}</span>
            </td>
            <td data-label="Tipo">
              <span
                class="type-label"
                :class="transaction.type === 'income' ? 'type-income' : 'type-expense'"
              >
                {{ transaction.type === 'income' ? 'Entrada' : 'Saída' }}
              </span>
            </td>
            <td
              data-label="Valor"
              class="amount-column"
              :class="transaction.type === 'income' ? 'money-positive' : 'money-negative'"
            >
              {{ transaction.type === 'income' ? '+' : '−' }}{{ formatMoney(transaction.amount_cents) }}
            </td>
            <td
              data-label="Ações"
              class="row-actions"
            >
              <button
                class="text-button"
                type="button"
                :aria-label="`Editar ${transaction.description}`"
                @click="emit('edit', transaction, $event.currentTarget)"
              >
                Editar
              </button>
              <button
                class="text-button danger-text"
                type="button"
                :aria-label="`Excluir ${transaction.description}`"
                @click="emit('delete', transaction)"
              >
                Excluir
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <nav
      v-if="pagination.last_page > 1"
      class="pagination"
      aria-label="Paginação dos lançamentos"
    >
      <button
        class="button button-secondary"
        type="button"
        :disabled="loading || pagination.current_page <= 1"
        @click="emit('page', pagination.current_page - 1)"
      >
        Anterior
      </button>
      <span>Página {{ pagination.current_page }} de {{ pagination.last_page }}</span>
      <button
        class="button button-secondary"
        type="button"
        :disabled="loading || pagination.current_page >= pagination.last_page"
        @click="emit('page', pagination.current_page + 1)"
      >
        Próxima
      </button>
    </nav>
  </section>
</template>
