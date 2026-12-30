<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { centsToBrazilianInput, parseBrazilianMoney } from '../lib/money.js';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    transaction: { type: Object, default: null },
    defaultCategoryId: { type: [String, Number], default: '' },
    defaultType: { type: String, default: 'expense' },
    onSave: { type: Function, required: true },
});

const emit = defineEmits(['close']);

function localDate() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

const form = reactive({
    category_id: props.transaction?.category?.id ?? props.defaultCategoryId ?? '',
    type: props.transaction?.type ?? props.defaultType ?? 'expense',
    description: props.transaction?.description ?? '',
    amount: props.transaction ? centsToBrazilianInput(props.transaction.amount_cents) : '',
    occurred_on: props.transaction?.occurred_on ?? localDate(),
});
const errors = reactive({});
const formError = ref('');
const saving = ref(false);
const dialog = ref(null);
const firstField = ref(null);
const title = computed(() => props.transaction ? 'Editar lançamento' : 'Novo lançamento');

function clearError(field) {
    delete errors[field];
    formError.value = '';
}

function localErrors() {
    const next = {};
    const amount = parseBrazilianMoney(form.amount);

    if (!form.description.trim()) next.description = 'Informe uma descrição.';
    if (!form.category_id) next.category_id = 'Selecione uma categoria.';
    if (amount.error) next.amount = amount.error;
    if (!form.occurred_on) next.occurred_on = 'Informe a data do lançamento.';
    else if (form.occurred_on > localDate()) next.occurred_on = 'A data não pode ser futura.';

    return { errors: next, amount };
}

async function submit() {
    if (saving.value) return;

    const validation = localErrors();
    Object.keys(errors).forEach((key) => delete errors[key]);
    Object.assign(errors, validation.errors);
    formError.value = '';

    if (Object.keys(validation.errors).length > 0) {
        return;
    }

    const payload = {
        category_id: Number(form.category_id),
        type: form.type,
        description: form.description.trim(),
        amount_cents: validation.amount.cents,
        occurred_on: form.occurred_on,
    };

    saving.value = true;

    try {
        await props.onSave(payload);
        emit('close');
    } catch (error) {
        if (error.status === 422 && error.data?.errors) {
            Object.entries(error.data.errors).forEach(([field, messages]) => {
                const localField = field === 'amount_cents' ? 'amount' : field;
                errors[localField] = messages[0];
            });
        } else {
            formError.value = error.message || 'Não foi possível salvar o lançamento.';
        }
    } finally {
        saving.value = false;
    }
}

function closeOnEscape(event) {
    if (event.key === 'Escape') emit('close');
    if (event.key !== 'Tab' || !dialog.value) return;

    const focusable = [...dialog.value.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled])')];
    const first = focusable[0];
    const last = focusable.at(-1);

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first?.focus();
    }
}

function focusFirstField() {
    firstField.value?.focus();
}

onMounted(() => {
    document.addEventListener('keydown', closeOnEscape);
    nextTick(focusFirstField);
});

onBeforeUnmount(() => document.removeEventListener('keydown', closeOnEscape));

defineExpose({ focusFirstField });
</script>

<template>
  <div
    class="modal-backdrop"
    @click.self="emit('close')"
  >
    <section
      ref="dialog"
      class="transaction-dialog"
      role="dialog"
      aria-modal="true"
      aria-labelledby="transaction-form-title"
    >
      <div class="dialog-heading">
        <div>
          <p class="eyebrow">
            LANÇAMENTO REALIZADO
          </p>
          <h2 id="transaction-form-title">
            {{ title }}
          </h2>
        </div>
        <button
          class="icon-button"
          type="button"
          aria-label="Fechar formulário"
          @click="emit('close')"
        >
          ×
        </button>
      </div>

      <p
        v-if="formError"
        class="alert alert-error"
        role="alert"
      >
        {{ formError }}
      </p>

      <form
        class="transaction-form"
        @submit.prevent="submit"
      >
        <div class="form-grid">
          <div class="field">
            <label for="type">Tipo</label>
            <select
              id="type"
              v-model="form.type"
              @change="clearError('type')"
            >
              <option value="income">
                Entrada
              </option>
              <option value="expense">
                Saída
              </option>
            </select>
            <p
              v-if="errors.type"
              id="type-error"
              class="field-error"
              role="alert"
            >
              {{ errors.type }}
            </p>
          </div>

          <div class="field">
            <label for="category">Categoria</label>
            <select
              id="category"
              v-model="form.category_id"
              required
              @change="clearError('category_id')"
            >
              <option value="">
                Selecione uma categoria
              </option>
              <option
                v-for="category in categories"
                :key="category.id"
                :value="String(category.id)"
              >
                {{ category.name }}
              </option>
            </select>
            <p
              v-if="errors.category_id"
              id="category-error"
              class="field-error"
              role="alert"
            >
              {{ errors.category_id }}
            </p>
          </div>

          <div class="field field-wide">
            <label for="description">Descrição</label>
            <input
              id="description"
              ref="firstField"
              v-model="form.description"
              type="text"
              maxlength="120"
              autocomplete="off"
              required
              @input="clearError('description')"
            >
            <p
              v-if="errors.description"
              id="description-error"
              class="field-error"
              role="alert"
            >
              {{ errors.description }}
            </p>
          </div>

          <div class="field">
            <label for="amount">Valor</label>
            <div class="amount-input-wrap">
              <span aria-hidden="true">R$</span>
              <input
                id="amount"
                v-model="form.amount"
                type="text"
                inputmode="decimal"
                autocomplete="off"
                placeholder="0,00"
                required
                :aria-invalid="Boolean(errors.amount)"
                aria-describedby="amount-help amount-error"
                @input="clearError('amount')"
              >
            </div>
            <p
              id="amount-help"
              class="field-help"
            >
              Use, por exemplo, 1.234,56.
            </p>
            <p
              v-if="errors.amount"
              id="amount-error"
              class="field-error"
              role="alert"
            >
              {{ errors.amount }}
            </p>
          </div>

          <div class="field">
            <label for="occurred-on">Data</label>
            <input
              id="occurred-on"
              v-model="form.occurred_on"
              type="date"
              :max="localDate()"
              required
              @change="clearError('occurred_on')"
            >
            <p
              v-if="errors.occurred_on"
              id="occurred-on-error"
              class="field-error"
              role="alert"
            >
              {{ errors.occurred_on }}
            </p>
          </div>
        </div>

        <div class="dialog-actions">
          <button
            class="button button-secondary"
            type="button"
            :disabled="saving"
            @click="emit('close')"
          >
            Cancelar
          </button>
          <button
            class="button button-primary"
            type="submit"
            :disabled="saving"
          >
            {{ saving ? 'Salvando…' : 'Salvar lançamento' }}
          </button>
        </div>
      </form>
    </section>
  </div>
</template>
