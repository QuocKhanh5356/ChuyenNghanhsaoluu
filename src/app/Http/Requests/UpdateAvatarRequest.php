<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('web')?->is_active;
    }

    public function rules(): array
    {
        return ['avatar' => ['bail', 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
            'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096']];
    }

    public function messages(): array
    {
        return ['avatar.required' => 'Vui lòng chọn ảnh đại diện.', 'avatar.image' => 'Tệp đã chọn không phải ảnh hợp lệ.',
            'avatar.mimes' => 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.', 'avatar.extensions' => 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.',
            'avatar.max' => 'Ảnh đại diện tối đa 2 MB.', 'avatar.dimensions' => 'Kích thước ảnh phải từ 64 đến 4096 pixel mỗi chiều.'];
    }
}
