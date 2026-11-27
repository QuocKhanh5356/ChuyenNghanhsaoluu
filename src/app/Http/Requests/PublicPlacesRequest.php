<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicPlacesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['q', 'category'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => trim($this->input($key))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'region' => ['sometimes', 'string', Rule::in(['all', 'tra-vinh', 'hoa-thuan', 'nguyet-hoa', 'long-duc'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.string' => 'Từ khóa tìm kiếm không hợp lệ.',
            'q.max' => 'Từ khóa tối đa 200 ký tự.',
            'category.string' => 'Loại tiện ích không hợp lệ.',
            'category.regex' => 'Loại tiện ích không hợp lệ.',
            'category.max' => 'Loại tiện ích không hợp lệ.',
            'region.in' => 'Khu vực phải thuộc một trong bốn phường Trà Vinh, Hòa Thuận, Nguyệt Hóa hoặc Long Đức.',
            'page.integer' => 'Số trang phải là số nguyên.',
            'page.min' => 'Số trang bắt đầu từ 1.',
            'page.max' => 'Số trang quá lớn.',
            'per_page.integer' => 'Số địa điểm mỗi trang phải là số nguyên.',
            'per_page.min' => 'Mỗi trang cần ít nhất 1 địa điểm.',
            'per_page.max' => 'Mỗi trang tối đa 50 địa điểm.',
        ];
    }
}
