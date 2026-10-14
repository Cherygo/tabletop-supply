<?php

namespace App\Http\Requests;

use App\Support\PriceInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CatalogueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('q'))) {
            $this->merge(['q' => trim($this->input('q'))]);
        }
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', Rule::exists('categories', 'slug')],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:10000', 'regex:/^\d{1,5}(\.\d{1,2})?$/'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:10000', 'regex:/^\d{1,5}(\.\d{1,2})?$/'],
            'sort' => ['nullable', Rule::in(['featured', 'price-asc', 'price-desc', 'name', 'newest'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['min_price', 'max_price'])) {
                return;
            }
            if ($this->filled('min_price') && $this->filled('max_price')
                && PriceInput::minorUnits((string) $this->input('min_price')) > PriceInput::minorUnits((string) $this->input('max_price'))) {
                $validator->errors()->add('max_price', 'Maximum price must be at least the minimum price.');
            }
        });
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'q' => $validated['q'] ?? '',
            'category' => $validated['category'] ?? '',
            'min_price' => $validated['min_price'] ?? '',
            'max_price' => $validated['max_price'] ?? '',
            'sort' => $validated['sort'] ?? 'featured',
        ];
    }
}
