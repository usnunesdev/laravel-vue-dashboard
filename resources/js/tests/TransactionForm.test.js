import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import TransactionForm from '../components/TransactionForm.vue';

const categories = [{ id: 1, name: 'Operação' }];

function fillValidForm(wrapper, amount = '1.234,56') {
    return Promise.all([
        wrapper.get('#description').setValue('Licença de software'),
        wrapper.get('#amount').setValue(amount),
        wrapper.get('#occurred-on').setValue('2026-12-18'),
        wrapper.get('#category').setValue('1'),
    ]);
}

describe('TransactionForm', () => {
    it('converts BRL to cents and submits the transaction fields', async () => {
        const onSave = vi.fn().mockResolvedValue(undefined);
        const wrapper = mount(TransactionForm, { props: { categories, onSave } });
        await fillValidForm(wrapper);
        await wrapper.get('form').trigger('submit');

        expect(onSave).toHaveBeenCalledWith({
            category_id: 1,
            type: 'expense',
            description: 'Licença de software',
            amount_cents: 123456,
            occurred_on: '2026-12-18',
        });
    });

    it('shows local money validation and keeps the entered value', async () => {
        const onSave = vi.fn();
        const wrapper = mount(TransactionForm, { props: { categories, onSave } });
        await fillValidForm(wrapper, '1,239');
        await wrapper.get('form').trigger('submit');

        expect(onSave).not.toHaveBeenCalled();
        expect(wrapper.get('#amount-error').text()).toContain('duas casas decimais');
        expect(wrapper.get('#amount').element.value).toBe('1,239');
    });

    it('shows field errors returned by the API without clearing the form', async () => {
        const error = Object.assign(new Error('Validation failed'), {
            status: 422,
            data: { errors: { description: ['A descrição precisa ser revisada.'] } },
        });
        const onSave = vi.fn().mockRejectedValue(error);
        const wrapper = mount(TransactionForm, { props: { categories, onSave } });
        await fillValidForm(wrapper);
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        expect(wrapper.get('#description-error').text()).toBe('A descrição precisa ser revisada.');
        expect(wrapper.get('#description').element.value).toBe('Licença de software');
    });

    it('blocks a second submission while the first request is pending', async () => {
        let resolveSave;
        const onSave = vi.fn(() => new Promise((resolve) => { resolveSave = resolve; }));
        const wrapper = mount(TransactionForm, { props: { categories, onSave } });
        await fillValidForm(wrapper);
        await wrapper.get('form').trigger('submit');
        await wrapper.get('form').trigger('submit');

        expect(onSave).toHaveBeenCalledTimes(1);
        resolveSave();
        await flushPromises();
    });
});
