<?php

namespace App\Http\Requests\Finance;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardFiltersRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('from') && ! $this->filled('to')) {
            $start = CarbonImmutable::now()->startOfMonth();

            $this->merge([
                'from' => $start->toDateString(),
                'to' => $start->endOfMonth()->toDateString(),
            ]);
        }
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->getAuthIdentifier()),
            ],
            'type' => ['nullable', Rule::in(['income', 'expense'])],
            'q' => ['nullable', 'string', 'max:80'],
            'page' => ['nullable', 'integer', 'between:1,10000'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $start = CarbonImmutable::parse($this->input('from'));
            $end = CarbonImmutable::parse($this->input('to'));

            if ($start->diffInMonths($end) > 24) {
                $validator->errors()->add('to', 'O intervalo máximo é de 24 meses.');
            }
        });
    }
}
