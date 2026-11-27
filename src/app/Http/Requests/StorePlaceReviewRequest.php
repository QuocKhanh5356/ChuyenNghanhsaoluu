<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePlaceReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user('web')?->is_active;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'user_id' => ['prohibited'], 'place_id' => ['prohibited'], 'id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['rating.required' => 'Hãy chọn số sao.', 'rating.integer' => 'Điểm sao không hợp lệ.', 'rating.between' => 'Chọn từ 1 đến 5 sao.', 'comment.max' => 'Nhận xét tối đa 2000 ký tự.'];
    }
}
