@extends('admin.layout')
@section('title', 'Quản lý tài khoản | StartMap')
@section('admin-title', 'Quản lý tài khoản')
@section('hide-admin-heading', '1')
@section('admin-content')
@foreach ([['title' => 'Tài khoản quản lý', 'accounts' => $managerAccounts, 'key' => 'managers'], ['title' => 'Tài khoản người dùng', 'accounts' => $userAccounts, 'key' => 'users']] as $group)
<section class="cp-admin-card cp-admin-table-card cp-account-group" aria-labelledby="accounts-{{ $group['key'] }}">
    <div class="cp-admin-table-top"><h2 id="accounts-{{ $group['key'] }}">{{ $group['title'] }}</h2><span>{{ $group['accounts']->total() }} tài khoản</span></div>
    <div class="cp-admin-table-wrap" tabindex="0" role="region" aria-label="{{ $group['title'] }}"><table class="cp-admin-table cp-account-table">
        <thead><tr><th scope="col">Tài khoản</th><th scope="col">Trạng thái</th><th scope="col">Ngày đăng ký</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
        @forelse ($group['accounts'] as $account)
            <tr data-account-id="{{ $account->id }}">
                <td><div class="cp-admin-account-identity">
                    <span class="cp-admin-account-avatar" aria-hidden="true"><span>{{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}</span>@if($account->avatar_path)<img src="{{ route('admin.accounts.avatar', ['user' => $account, 'v' => md5($account->avatar_path)]) }}" alt="" loading="lazy">@endif</span>
                    <div><strong>{{ $account->name }}</strong><small>{{ $account->email }}</small></div>
                </div></td>
                <td data-label="Trạng thái"><span @class(['cp-admin-badge', 'is-muted' => ! $account->is_active])>{{ $account->is_active ? 'Hoạt động' : 'Đã khóa' }}</span></td>
                <td data-label="Ngày đăng ký">{{ $account->created_at->format('d/m/Y') }}</td>
                <td data-label="Thao tác"><div class="cp-admin-row-actions">
                    @if ($account->id === auth('web')->id())
                        <span class="cp-admin-muted">Tài khoản của bạn</span>
                    @else
                        <form method="POST" action="{{ route('admin.accounts.update', $account) }}" data-confirm="{{ $account->is_active ? 'Khóa tài khoản này và thu hồi các phiên đăng nhập cũ?' : 'Mở khóa tài khoản này? Người dùng cần đăng nhập lại.' }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="revision" value="{{ \App\Support\AccountRecordVersion::token($account) }}">
                            <input type="hidden" name="is_active" value="{{ $account->is_active ? '0' : '1' }}">
                            <button type="submit" @class(['cp-admin-danger-link' => $account->is_active])>{{ $account->is_active ? 'Khóa tài khoản' : 'Mở khóa' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.accounts.destroy', $account) }}" data-confirm="Xóa vĩnh viễn tài khoản {{ $account->name }}? Không thể khôi phục tài khoản sau khi xóa.">
                            @csrf @method('DELETE')
                            <input type="hidden" name="revision" value="{{ \App\Support\AccountRecordVersion::token($account) }}">
                            <button type="submit" class="cp-admin-danger-link">Xóa vĩnh viễn</button>
                        </form>
                    @endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="cp-admin-empty">Chưa có tài khoản.</div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if ($group['accounts']->hasPages())<div class="cp-admin-pagination cp-account-group-pagination">{{ $group['accounts']->links('pagination::bootstrap-5') }}</div>@endif
</section>
@endforeach
@endsection
