@extends('admin.layout')
@section('title', 'Duyệt đóng góp | StartMap')
@section('admin-title', 'Duyệt đóng góp')
@section('hide-admin-heading', '1')
@section('page', 'admin-reviews')
@section('admin-content')
<div class="cp-review-workspace">
    <section class="cp-admin-card cp-review-toolbar">
        <h2>Duyệt đóng góp</h2>
        <nav class="cp-review-tabs" aria-label="Trạng thái đóng góp">
            @foreach (['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'all' => 'Tất cả'] as $key => $label)
            <a href="{{ route('admin.reviews.index', array_merge(request()->only('q', 'category_id', 'sort'), ['status' => $key])) }}" @class(['is-active' => $status === $key]) @if($status === $key) aria-current="page" @endif>{{ $label }}<span>{{ $counts[$key] ?? 0 }}</span></a>
            @endforeach
        </nav>
    </section>
    <div class="cp-review-columns">
        <section class="cp-admin-card cp-review-queue" aria-labelledby="review-queue-title">
            <div class="cp-review-queue-heading">
                <h2 id="review-queue-title"><span>{{ $places->total() }}</span> Danh sách đóng góp</h2>
                <form method="GET" action="{{ route('admin.reviews.index') }}" class="cp-review-sort">
                    <input type="hidden" name="status" value="{{ $status }}">
                    @foreach(request()->only('q', 'category_id') as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                    <select name="sort" aria-label="Sắp xếp đóng góp" data-review-sort>
                        <option value="newest" @selected($sort === 'newest')>Mới nhất</option>
                        <option value="oldest" @selected($sort === 'oldest')>Cũ nhất</option>
                    </select>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                </form>
            </div>
            <div class="cp-review-items">
            @forelse($places as $place)
                <a href="{{ route('admin.reviews.index', array_merge(request()->only('q', 'category_id', 'sort'), ['status' => $status, 'selected' => $place->id, 'page' => $places->currentPage()])) }}#review-detail" @class(['cp-review-item', 'is-selected' => $selected?->id === $place->id]) @if($selected?->id === $place->id) aria-current="true" @endif>
                    <span class="cp-review-thumbnail">@if($photo = $place->images->first())<img src="{{ route('place-images.show', $photo) }}" alt="" loading="lazy">@else<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>@endif</span>
                    <span class="cp-review-item-main"><strong>{{ $place->name }}</strong><span>{{ $place->category->name }}</span><small>{{ $place->submitter?->name ?? 'Tài khoản không còn tồn tại' }} · {{ ($status === 'approved' ? $place->reviewed_at : $place->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m H:i') }}</small>@if($place->status !== 'approved')<span @class(['cp-review-state', 'is-'.$place->status])>{{ $place->status === 'pending' ? 'Chờ duyệt' : 'Từ chối' }}</span>@endif</span>
                </a>
            @empty
                <div class="cp-review-empty"><span aria-hidden="true">✓</span><strong>{{ request()->filled('q') || request()->filled('category_id') ? 'Không tìm thấy đóng góp' : ($status === 'pending' ? 'Không có đóng góp chờ duyệt' : 'Chưa có đóng góp') }}</strong><p>{{ request()->filled('q') || request()->filled('category_id') ? 'Thử từ khóa hoặc dịch vụ khác.' : 'Đóng góp sẽ xuất hiện tại đây khi được gửi.' }}</p></div>
            @endforelse
            </div>
            @if($places->hasPages())<div class="cp-review-pagination">{{ $places->links('pagination::bootstrap-5') }}</div>@endif
        </section>
        <section class="cp-admin-card cp-review-detail" id="review-detail" aria-labelledby="review-detail-title">
            <div class="cp-review-detail-heading"><h2 id="review-detail-title">Chi tiết đóng góp</h2>@if($selected)<a href="{{ route('admin.places.edit', $selected) }}" class="cp-admin-btn cp-admin-btn-light">Chỉnh sửa</a>@endif</div>
            @if($selected)
                @include('admin.reviews.detail', ['place' => $selected])
            @else
                <div class="cp-review-empty"><strong>Chọn đóng góp để xem chi tiết</strong><p>Thông tin, ảnh và vị trí sẽ hiển thị ở đây.</p></div>
            @endif
        </section>
    </div>
</div>
@endsection
