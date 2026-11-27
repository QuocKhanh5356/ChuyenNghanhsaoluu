<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountStatusRequest;
use App\Http\Requests\Admin\DeleteAccountRequest;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountManagementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'role' => ['nullable', Rule::in(['all', 'user', 'admin'])],
            'status' => ['nullable', Rule::in(['all', 'active', 'locked'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'managers_page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'users_page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $query = User::query();
        if (($q = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(fn ($search) => $search->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (in_array($filters['role'] ?? 'all', ['user', 'admin'], true)) {
            $query->where('role', $filters['role']);
        }
        if (in_array($filters['status'] ?? 'all', ['active', 'locked'], true)) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        $columns = ['id', 'name', 'email', 'role', 'is_active', 'auth_version', 'avatar_path', 'created_at'];
        $managerAccounts = (clone $query)->where('role', 'admin')->orderByDesc('id')
            ->paginate(15, $columns, 'managers_page')->withQueryString();
        $userAccounts = (clone $query)->where('role', 'user')->orderByDesc('id')
            ->paginate(15, $columns, 'users_page')->withQueryString();

        return view('admin.accounts.index', compact('managerAccounts', 'userAccounts'));
    }

    public function avatar(User $user): StreamedResponse
    {
        $path = $user->avatar_path;
        abort_unless($path && Storage::disk('avatars')->exists($path), 404);

        return Storage::disk('avatars')->response($path, null, [
            'Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(AccountStatusRequest $request, User $user, AdminAccountService $service): RedirectResponse
    {
        $active = $request->boolean('is_active');
        $changed = $service->setActive($user, $active, $request->validated('revision'), $request->user('web'));

        // Không nhận URL quay lại từ request. Sau thay đổi, danh sách mới phản ánh trạng thái mới nhất.
        return to_route('admin.accounts.index')->with('status', ! $changed ? 'Trạng thái tài khoản đã đúng với yêu cầu.' : ($active ? 'Đã mở khóa tài khoản. Người dùng cần đăng nhập lại.' : 'Đã khóa tài khoản và thu hồi các phiên đăng nhập cũ.'));
    }

    public function destroy(DeleteAccountRequest $request, User $user, AdminAccountService $service): RedirectResponse
    {
        $service->delete($user, $request->validated('revision'), $request->user('web'));

        return to_route('admin.accounts.index')->with('status', 'Đã xóa vĩnh viễn tài khoản.');
    }
}
