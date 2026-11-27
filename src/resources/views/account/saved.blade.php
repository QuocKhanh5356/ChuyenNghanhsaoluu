@extends('layouts.map')
@section('title', 'Đã lưu | StartMap')
@section('page', 'saved')
@section('panel-title', 'Đã lưu')
@section('personal-panel')
<div class="cp-saved-main">
    <div class="cp-saved-grid">
        @forelse ($places as $place)
            <article data-map-place="{{ $place->id }}" data-lat="{{ $place->latitude }}" data-lng="{{ $place->longitude }}" data-name="{{ $place->name }}" class="cp-saved-place" aria-labelledby="saved-title-{{ $place->id }}">
                <div class="cp-saved-card-top">
                    <div class="cp-saved-category">
                        <span class="cp-saved-icon-slot" data-saved-category="{{ $place->category->slug }}" data-category-name="{{ $place->category->name }}" data-category-image="{{ $place->category->imageUrl() }}" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h12v18l-6-4-6 4V3Z"/></svg></span>
                        <div><span class="cp-saved-category-name">{{ $place->category->name }}</span><span class="cp-saved-date">Đã lưu {{ \Illuminate\Support\Carbon::parse($place->pivot->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</span></div>
                    </div>
                    <form method="POST" action="{{ route('account.saved.destroy', $place) }}">
                        @csrf @method('DELETE')
                        <button class="cp-saved-remove" type="submit" title="Bỏ lưu {{ $place->name }}" aria-label="Bỏ lưu {{ $place->name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4V3Z"/><path d="m9 9 6 6m0-6-6 6"/></svg><span>Bỏ lưu</span></button>
                    </form>
                </div>
                <h2 id="saved-title-{{ $place->id }}"><a href="{{ route('home', ['place' => $place->id]) }}#explore">{{ $place->name }}</a></h2>
                <p class="cp-saved-address"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><span>{{ $place->address }}</span></p>
                <div class="cp-saved-card-bottom">
                    <a class="cp-saved-view" href="{{ route('home', ['place' => $place->id]) }}#explore">Xem địa điểm<span aria-hidden="true">→</span></a>
                </div>
            </article>
        @empty
            <section class="cp-saved-empty">
                <div class="cp-saved-empty-icon" aria-hidden="true"><svg viewBox="0 0 64 64"><path d="M19 10h26v43L32 44 19 53V10Z"/></svg></div>
                <h2>Chưa có địa điểm đã lưu</h2>
                <p class="cp-saved-empty-hint">Nhấn Lưu tại địa điểm yêu thích</p>
            </section>
        @endforelse
    </div>
    @if ($places->hasPages())<nav class="cp-saved-pagination" aria-label="Phân trang địa điểm đã lưu">{{ $places->links('pagination::bootstrap-5') }}</nav>@endif
</div>
@endsection

