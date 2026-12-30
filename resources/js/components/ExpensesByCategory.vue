<script setup>
import { formatMoney } from '../lib/money.js';

defineProps({
    categories: { type: Array, default: () => [] },
    totalCents: { type: Number, default: 0 },
});
</script>

<template>
  <section
    class="visual-card category-card"
    aria-labelledby="category-heading"
  >
    <div class="section-heading">
      <div>
        <p class="eyebrow">
          COMPOSIÇÃO
        </p><h2 id="category-heading">
          Despesas por categoria
        </h2>
      </div>
    </div>
    <p
      v-if="totalCents === 0"
      class="empty-chart"
    >
      Sem despesas no período selecionado.
    </p>
    <ol
      v-else
      class="category-list"
    >
      <li
        v-for="category in categories"
        :key="category.id"
        class="category-row"
      >
        <div class="category-name-line">
          <span class="category-name">{{ category.name }}</span>
          <span class="category-percent">{{ category.percentage.toLocaleString('pt-BR') }}%</span>
        </div>
        <div class="category-amount-line">
          <div
            class="category-meter"
            role="meter"
            :aria-label="`Participação de ${category.name}`"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="category.percentage"
          >
            <span :style="{ width: `${Math.min(category.percentage, 100)}%` }" />
          </div>
          <strong>{{ formatMoney(category.amount_cents) }}</strong>
        </div>
      </li>
    </ol>
  </section>
</template>
