<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProposalIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->query('q'))) {
            $this->merge(['q' => trim($this->query('q'))]);
        }
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'status' => ['sometimes', 'string', Rule::in(['all', 'pending', 'approved', 'rejected'])],
            'sort' => ['sometimes', 'string', Rule::in(['latest', 'oldest'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return ['q.string' => 'Từ khóa không hợp lệ.', 'q.max' => 'Từ khóa tối đa 200 ký tự.',
            'status.in' => 'Trạng thái đóng góp không hợp lệ.', 'sort.in' => 'Cách sắp xếp không hợp lệ.'];
    }
}
