<script setup>
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { formatMoney } from '../lib/money.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const props = defineProps({
    monthly: { type: Array, default: () => [] },
});

const canvas = ref(null);
let chart = null;

function monthName(value) {
    const date = new Date(`${value}-01T12:00:00`);

    return new Intl.DateTimeFormat('pt-BR', { month: 'short', year: '2-digit' }).format(date).replace('.', '');
}

function renderChart() {
    if (!canvas.value || props.monthly.length === 0) return;
    chart?.destroy();

    chart = new Chart(canvas.value, {
        type: 'bar',
        data: {
            labels: props.monthly.map((item) => monthName(item.month)),
            datasets: [
                {
                    label: 'Receitas',
                    data: props.monthly.map((item) => item.income_cents / 100),
                    backgroundColor: '#197b69',
                    borderRadius: 5,
                    maxBarThickness: 28,
                },
                {
                    label: 'Despesas',
                    data: props.monthly.map((item) => item.expense_cents / 100),
                    backgroundColor: '#d98b55',
                    borderRadius: 5,
                    maxBarThickness: 28,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: '#52616d' } },
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${formatMoney(Math.round(context.raw * 100))}`,
                    },
                },
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#687781' } },
                y: { beginAtZero: true, grid: { color: '#e8edf0' }, ticks: { color: '#687781', callback: (value) => `R$ ${value.toLocaleString('pt-BR')}` } },
            },
        },
    });
}

onMounted(() => nextTick(renderChart));
watch(() => props.monthly, () => nextTick(renderChart), { deep: true });
onBeforeUnmount(() => chart?.destroy());
</script>

<template>
  <section
    class="visual-card cash-flow-card"
    aria-labelledby="cash-flow-heading"
  >
    <div class="section-heading">
      <div>
        <p class="eyebrow">
          EVOLUÇÃO
        </p><h2 id="cash-flow-heading">
          Fluxo mensal
        </h2>
      </div>
      <span class="section-caption">Valores em reais</span>
    </div>
    <div
      v-if="monthly.length"
      class="chart-wrap"
    >
      <canvas
        ref="canvas"
        aria-hidden="true"
      />
    </div>
    <p
      v-else
      class="empty-chart"
    >
      Não há movimentações para exibir neste período.
    </p>
    <ul
      v-if="monthly.length"
      class="chart-alternative"
      aria-label="Dados do fluxo mensal"
    >
      <li
        v-for="item in monthly"
        :key="item.month"
      >
        {{ monthName(item.month) }}: receitas {{ formatMoney(item.income_cents) }}, despesas {{ formatMoney(item.expense_cents) }}.
      </li>
    </ul>
  </section>
</template>
