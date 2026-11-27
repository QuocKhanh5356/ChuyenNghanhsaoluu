<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SendPasswordResetLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email:rfc', 'max:254']];
    }

    public function messages(): array
    {
        return ['email.required' => 'Vui lòng nhập email.', 'email.email' => 'Email không hợp lệ.', 'email.string' => 'Email không hợp lệ.', 'email.max' => 'Email tối đa 254 ký tự.'];
    }
}
