<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'email' => is_string($this->email) ? Str::lower(trim($this->email)) : $this->email,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'unique:nguoi_dung,email'],
            'password' => [
                'required', 'string', 'not_regex:/\x00/', 'confirmed', Password::min(8),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Mật khẩu tối đa 72 byte (ký tự có dấu có thể chiếm nhiều byte).');
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
            // Các trường này chỉ được gán bởi backend, không nhận từ biểu mẫu.
            'role' => ['prohibited'],
            'is_active' => ['prohibited'],
            'auth_version' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.string' => 'Họ tên không hợp lệ.',
            'name.min' => 'Họ tên cần ít nhất 2 ký tự.',
            'name.max' => 'Họ tên tối đa 100 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Địa chỉ email không hợp lệ.',
            'email.unique' => 'Email này đã được đăng ký.',
            'email.max' => 'Email tối đa 254 ký tự.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.not_regex' => 'Mật khẩu chứa ký tự không hợp lệ.',
            'password.confirmed' => 'Mật khẩu xác nhận chưa khớp.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password_confirmation.required' => 'Vui lòng nhập lại mật khẩu.',
            'role.prohibited' => 'Không được tự gán quyền tài khoản.',
            'auth_version.prohibited' => 'Không được tự gán phiên bản đăng nhập.',
            'is_active.prohibited' => 'Không được tự gán trạng thái tài khoản.',
        ];
    }
}
