<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class PlaceImagesRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $fileRules = ['bail', 'required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'];

        return [
            'revision' => $this->revisionRules(),
            'image_revision' => $this->revisionRules(),
            'images' => ['nullable', 'array', 'list', 'max:3'],
            'images.*' => $fileRules,
            'photo_editor' => ['sometimes', 'accepted'],
            'avatar' => array_merge(['nullable'], array_values(array_diff($fileRules, ['required']))),
            'remove_images' => ['nullable', 'array', 'list', 'max:4'],
            'remove_images.*' => ['required', 'integer', 'distinct', Rule::exists('anh_dia_diem', 'id')->where('place_id', $this->route('place')?->id ?? 0)],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'images.max' => 'Mỗi địa điểm tối đa 3 ảnh.',
            'images.*.max' => 'Mỗi ảnh tối đa 2 MB.',
            'images.*.image' => 'Vui lòng chọn tệp ảnh hợp lệ.',
            'images.*.mimes' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
            'images.*.extensions' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
            'images.*.dimensions' => 'Kích thước ảnh tối đa 6000 × 6000 pixel.',
            'remove_images.*.exists' => 'Ảnh đã chọn không thuộc địa điểm này hoặc đã bị xóa.',
            'image_revision.required' => 'Vui lòng tải lại trang trước khi cập nhật ảnh.',
            'image_revision.regex' => 'Vui lòng tải lại trang trước khi cập nhật ảnh.',
        ]);
    }
}
