<script setup>
import { reactive, watch } from 'vue';

const props = defineProps({
    filters: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    searchText: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['apply', 'search', 'clear']);
const draft = reactive({ from: props.filters.from, to: props.filters.to, category_id: props.filters.category_id, type: props.filters.type });

watch(() => props.filters, (filters) => {
    Object.assign(draft, {
        from: filters.from,
        to: filters.to,
        category_id: filters.category_id,
        type: filters.type,
    });
}, { deep: true });

function apply() {
    emit('apply', { ...draft });
}
</script>

<template>
  <form
    class="filter-panel"
    aria-label="Filtros do painel"
    @submit.prevent="apply"
  >
    <div class="filter-grid">
      <div class="field">
        <label for="period-from">De</label>
        <input
          id="period-from"
          v-model="draft.from"
          type="date"
          :disabled="disabled"
          required
        >
      </div>
      <div class="field">
        <label for="period-to">Até</label>
        <input
          id="period-to"
          v-model="draft.to"
          type="date"
          :disabled="disabled"
          required
        >
      </div>
      <div class="field">
        <label for="filter-category">Categoria</label>
        <select
          id="filter-category"
          v-model="draft.category_id"
          :disabled="disabled"
        >
          <option value="">
            Todas
          </option>
          <option
            v-for="category in categories"
            :key="category.id"
            :value="String(category.id)"
          >
            {{ category.name }}
          </option>
        </select>
      </div>
      <div class="field">
        <label for="filter-type">Tipo</label>
        <select
          id="filter-type"
          v-model="draft.type"
          :disabled="disabled"
        >
          <option value="">
            Entradas e saídas
          </option>
          <option value="income">
            Entradas
          </option>
          <option value="expense">
            Saídas
          </option>
        </select>
      </div>
      <div class="field search-field">
        <label for="filter-search">Buscar lançamento</label>
        <input
          id="filter-search"
          type="search"
          :value="searchText"
          placeholder="Descrição ou categoria"
          :disabled="disabled"
          @input="emit('search', $event.target.value)"
        >
      </div>
      <div class="filter-actions">
        <button
          class="button button-secondary"
          type="button"
          :disabled="disabled"
          @click="emit('clear')"
        >
          Limpar filtros
        </button>
        <button
          class="button button-primary"
          type="submit"
          :disabled="disabled"
        >
          Aplicar
        </button>
      </div>
    </div>
  </form>
</template>
