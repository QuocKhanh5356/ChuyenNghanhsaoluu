@extends('layouts.map')
@section('title', 'Đóng góp | StartMap')
@section('page', 'contributions')
@section('panel-title', 'Đóng góp')
@section('personal-panel')
@php
    $statuses = ['all' => 'Tất cả', 'pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối'];
@endphp
<div class="cp-contributions">
    <svg class="cp-contrib-symbols" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <symbol id="contrib-pin" viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></symbol>
    </svg>
    <div class="cp-contrib-workspace">
        <section class="cp-contrib-panel" aria-label="Đóng góp của bạn">
            <a class="cp-contrib-primary cp-contrib-add" href="{{ route('proposals.create') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Thêm địa điểm</a>
            <form method="GET" action="{{ route('proposals.index') }}" class="cp-contrib-filter-form">
                <nav class="cp-contrib-tabs" aria-label="Lọc theo trạng thái">
                    @foreach ($statuses as $status => $label)
                        <a href="{{ route('proposals.index', ['status' => $status, 'q' => $filters['q'], 'sort' => $filters['sort']]) }}" @class(['is-active' => $filters['status'] === $status]) @if($filters['status'] === $status) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$status === 'all' ? 'total' : $status] }}</span></a>
                    @endforeach
                </nav>
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            </form>
            @include('auth.partials.errors')
            <div class="cp-contrib-list">
                @forelse ($places as $place)
                    <article class="cp-contrib-row"><button type="button" class="cp-personal-locate" data-lat="{{ $place->latitude }}" data-lng="{{ $place->longitude }}" data-name="{{ $place->name }}" aria-label="Xem vị trí {{ $place->name }}">⌖</button>
                        <span class="cp-contrib-category-icon" data-contribution-category="{{ $place->category->slug }}" data-category-name="{{ $place->category->name }}" data-category-image="{{ $place->category->imageUrl() }}" aria-hidden="true"><svg viewBox="0 0 24 24"><use href="#contrib-pin"/></svg></span>
                        <div class="cp-contrib-row-main"><h3><a href="{{ route('proposals.show', $place) }}">{{ $place->name }}</a></h3><p>{{ $place->category->name }} · {{ $place->address }}</p>
                            @if ($place->status === 'rejected' && $place->rejection_reason)<p class="cp-contrib-feedback">{{ \Illuminate\Support\Str::limit($place->rejection_reason, 150) }}</p>@endif
                        </div>
                        <div class="cp-contrib-row-status">@include('proposals.partials.status')<time datetime="{{ $place->created_at->toIso8601String() }}">{{ $place->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</time></div>
                        <a class="cp-contrib-detail" href="{{ route('proposals.show', $place) }}">{{ $place->status === 'rejected' ? 'Xem phản hồi' : 'Xem chi tiết' }} <span aria-hidden="true">→</span></a>
                    </article>
                @empty
                    <div class="cp-contrib-empty"><svg aria-hidden="true"><use href="#contrib-pin"/></svg><h3>{{ $counts['total'] ? 'Chưa có đóng góp trong mục này' : 'Chưa có đóng góp' }}</h3><p>{{ $counts['total'] ? 'Chọn trạng thái khác để xem đóng góp.' : 'Địa điểm bạn gửi sẽ xuất hiện tại đây.' }}</p>
                    </div>
                @endforelse
            </div>
            @if($places->hasPages())
                <nav class="cp-contrib-pagination" aria-label="Phân trang đóng góp">
                    <span>Hiển thị {{ $places->firstItem() }}–{{ $places->lastItem() }} trong {{ $places->total() }} đóng góp</span>
                    <div>
                        @if($places->onFirstPage())<span class="is-disabled" aria-disabled="true">‹</span>@else<a href="{{ $places->previousPageUrl() }}" rel="prev" aria-label="Trang trước">‹</a>@endif
                        @foreach(range(max(1, $places->currentPage() - 2), min($places->lastPage(), $places->currentPage() + 2)) as $page)
                            <a href="{{ $places->url($page) }}" @class(['is-active' => $page === $places->currentPage()]) @if($page === $places->currentPage()) aria-current="page" @endif aria-label="Trang {{ $page }}">{{ $page }}</a>
                        @endforeach
                        @if($places->hasMorePages())<a href="{{ $places->nextPageUrl() }}" rel="next" aria-label="Trang sau">›</a>@else<span class="is-disabled" aria-disabled="true">›</span>@endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</div>
@endsection


