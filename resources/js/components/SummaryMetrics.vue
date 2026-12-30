<script setup>
import { formatMoney } from '../lib/money.js';

defineProps({
    summary: { type: Object, required: true },
});
</script>

<template>
  <section
    class="summary-grid"
    aria-label="Resumo do período"
  >
    <article class="metric-card">
      <div class="metric-heading">
        <span
          class="metric-dot dot-income"
          aria-hidden="true"
        /><h2>Receitas</h2>
      </div>
      <p class="metric-value">
        {{ formatMoney(summary.income_cents) }}
      </p>
      <p class="metric-note">
        Entradas realizadas no período
      </p>
    </article>
    <article class="metric-card">
      <div class="metric-heading">
        <span
          class="metric-dot dot-expense"
          aria-hidden="true"
        /><h2>Despesas</h2>
      </div>
      <p class="metric-value">
        {{ formatMoney(summary.expense_cents) }}
      </p>
      <p class="metric-note">
        Saídas realizadas no período
      </p>
    </article>
    <article class="metric-card metric-result">
      <div class="metric-heading">
        <span
          class="metric-dot dot-result"
          aria-hidden="true"
        /><h2>Resultado</h2>
      </div>
      <p class="metric-value">
        {{ formatMoney(summary.net_cents) }}
      </p>
      <p class="metric-note">
        Receitas menos despesas
      </p>
    </article>
  </section>
</template>
