<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('web')?->is_active;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:200'],
            'address' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 ().-]{6,28}[0-9]$/'],
            'category_id' => ['required', 'integer', Rule::exists('loai_tien_ich', 'id')->where('is_active', true)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'images' => ['nullable', 'array', 'list', 'max:3'],
            'images.*' => ['bail', 'required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'submitted_by' => ['prohibited'], 'status' => ['prohibited'],
            'is_public' => ['prohibited'], 'reviewed_by' => ['prohibited'],
            'reviewed_at' => ['prohibited'], 'rejection_reason' => ['prohibited'],
            'role' => ['prohibited'], 'deleted_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute không được để trống.',
            'string' => ':attribute phải là văn bản.',
            'max.string' => ':attribute không được vượt quá :max ký tự.',
            'name.min' => 'Tên địa điểm cần ít nhất 2 ký tự.',
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'category_id.exists' => 'Loại tiện ích không còn hoạt động. Vui lòng chọn lại.',
            'latitude.required' => 'Hãy chọn vị trí trên bản đồ.',
            'longitude.required' => 'Hãy chọn vị trí trên bản đồ.',
            'numeric' => 'Vị trí trên bản đồ không hợp lệ.',
            'between' => 'Vị trí trên bản đồ không hợp lệ.',
            'images.max' => 'Mỗi đề xuất được gửi tối đa 3 ảnh.',
            'images.array' => 'Danh sách ảnh không hợp lệ.',
            'images.*.max' => 'Mỗi ảnh không được vượt quá 2 MB.',
            'images.*.uploaded' => 'Ảnh tải lên thất bại hoặc vượt 2 MB. Vui lòng chọn lại.',
            'images.*.image' => 'Chỉ nhận ảnh JPEG, PNG hoặc WebP hợp lệ.',
            'images.*.mimes' => 'Chỉ nhận ảnh JPEG, PNG hoặc WebP.',
            'images.*.extensions' => 'Tên tệp ảnh phải có đuôi jpg, jpeg, png hoặc webp.',
            'images.*.dimensions' => 'Chiều rộng và chiều cao ảnh không được vượt quá 6000 px.',
            'prohibited' => 'Bạn không được tự đặt :attribute.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Tên địa điểm', 'address' => 'Địa chỉ', 'description' => 'Mô tả',
            'category_id' => 'Loại tiện ích', 'status' => 'trạng thái duyệt',
            'submitted_by' => 'người gửi', 'is_public' => 'quyền công khai', 'role' => 'vai trò'];
    }
}
