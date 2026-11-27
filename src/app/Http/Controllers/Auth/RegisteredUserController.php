<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email']));
        $user->password = Hash::make($request->validated('password'));
        $user->role = 'user';
        $user->is_active = true;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            // UNIQUE trong MySQL vẫn bảo vệ khi hai request đăng ký cùng lúc.
            throw ValidationException::withMessages(['email' => 'Email này đã được đăng ký.']);
        }

        event(new Registered($user));
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', (int) $request->user('web')->auth_version);

        return to_route('account.show')->with('status', 'Đăng ký thành công. Chào mừng bạn!');
    }
}
