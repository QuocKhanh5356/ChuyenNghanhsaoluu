<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends SendPasswordResetLinkRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'token' => ['required', 'string', 'max:128'],
            'password' => ['required', 'string', 'not_regex:/\x00/', 'confirmed', Password::min(8),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Mật khẩu tối đa 72 byte.');
                    }
                }],
            'password_confirmation' => ['required', 'string'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), ['token.required' => 'Liên kết đặt lại mật khẩu không hợp lệ.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.', 'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận chưa khớp.', 'password.not_regex' => 'Mật khẩu chứa ký tự không hợp lệ.',
            'password_confirmation.required' => 'Vui lòng nhập lại mật khẩu mới.']);
    }
}
