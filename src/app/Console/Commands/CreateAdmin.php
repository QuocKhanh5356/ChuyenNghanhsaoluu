<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--email= : Email mới} {--name= : Họ tên}';

    protected $description = 'Tạo tài khoản admin mới qua terminal, không thay quyền tài khoản có sẵn';

    public function handle(): int
    {
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Email admin'))));
        $name = trim((string) ($this->option('name') ?: $this->ask('Họ tên admin')));
        $validator = Validator::make(compact('email', 'name'), [
            'email' => ['required', 'email:rfc', 'max:254', 'unique:nguoi_dung,email'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        if ($validator->fails()) {
            $this->error('Họ tên/email không hợp lệ hoặc email đã có tài khoản. Hãy dùng email mới.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Mật khẩu (ít nhất 8 ký tự)');
        $confirmation = (string) $this->secret('Nhập lại mật khẩu');
        $validator = Validator::make([
            'password' => $password, 'password_confirmation' => $confirmation,
        ], ['password' => ['required', 'string', 'confirmed', Password::min(8)]]);

        if ($validator->fails() || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('Mật khẩu phải khớp, ít nhất 8 ký tự và tối đa 72 byte.');

            return self::FAILURE;
        }

        $user = new User(compact('name', 'email'));
        $user->password = Hash::make($password);
        $user->role = 'admin';
        $user->is_active = true;
        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            $this->error('Email đã được đăng ký trong lúc tạo tài khoản. Không thay đổi tài khoản có sẵn.');

            return self::FAILURE;
        }

        $this->info('Đã tạo admin. Bạn có thể đăng nhập bằng email vừa nhập.');

        return self::SUCCESS;
    }
}
