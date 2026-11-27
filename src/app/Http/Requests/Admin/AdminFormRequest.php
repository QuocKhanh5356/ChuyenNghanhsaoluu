<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

abstract class AdminFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->isAdmin() ?? false;
    }

    protected function utf8(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
                $fail('Nội dung chứa ký tự bị lỗi mã hóa. Vui lòng nhập lại.');
            }
        };
    }

    protected function revisionRules(): array
    {
        return ['required', 'string', 'regex:/^[a-f0-9]{64}$/'];
    }

    public function attributes(): array
    {
        return [
            'name' => 'tên', 'slug' => 'mã danh mục', 'description' => 'mô tả',
            'category_id' => 'loại tiện ích', 'address' => 'địa chỉ',
            'latitude' => 'vị trí trên bản đồ', 'longitude' => 'vị trí trên bản đồ',
            'is_public' => 'trạng thái công khai', 'is_active' => 'trạng thái hoạt động',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'string' => ':attribute phải là văn bản.',
            'max' => ':attribute tối đa :max ký tự.',
            'min' => ':attribute cần ít nhất :min ký tự.',
            'integer' => ':attribute không hợp lệ.',
            'boolean' => ':attribute không hợp lệ.',
            'numeric' => 'Vui lòng chọn vị trí hợp lệ trên bản đồ.',
            'between' => 'Vị trí đã chọn nằm ngoài phạm vi tọa độ hợp lệ.',
            'category_id.exists' => 'Danh mục đã chọn không còn tồn tại. Vui lòng chọn lại.',
            'slug.unique' => 'Mã danh mục đã được sử dụng.',
            'slug.regex' => 'Mã danh mục chỉ gồm chữ thường không dấu, số và dấu gạch ngang.',
            'revision.required' => 'Thông tin phiên bản biểu mẫu bị thiếu. Vui lòng tải lại trang.',
            'revision.regex' => 'Thông tin phiên bản biểu mẫu không hợp lệ. Vui lòng tải lại trang.',
            'prohibited' => 'Biểu mẫu không được thay đổi trường :attribute.',
        ];
    }
}
