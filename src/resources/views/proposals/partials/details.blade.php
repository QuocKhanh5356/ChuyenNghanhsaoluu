<section class="cp-admin-card cp-proposal-details">
    <div class="cp-proposal-toolbar">@include('proposals.partials.status')<span>{{ $place->created_at->format('d/m/Y H:i') }}</span></div>
    <h2>{{ $place->name }}</h2><p><strong>Loại tiện ích:</strong> {{ $place->category->name }}{{ $place->category->is_active ? '' : ' (đang tắt)' }}</p>
    <p><strong>Địa chỉ:</strong> {{ $place->address }}</p>
    <p class="cp-preserve-lines">{{ $place->description ?: 'Chưa có mô tả bổ sung.' }}</p>
    <a href="https://www.openstreetmap.org/?mlat={{ $place->latitude }}&mlon={{ $place->longitude }}#map=17/{{ $place->latitude }}/{{ $place->longitude }}" target="_blank" rel="noopener noreferrer">Xem vị trí đã chọn trên bản đồ ↗</a>
    @if ($place->images->isNotEmpty())
    <div class="cp-image-gallery">@foreach ($place->images as $image)<a href="{{ route('place-images.show', $image) }}" target="_blank" rel="noopener"><img src="{{ route('place-images.show', $image) }}" alt="Ảnh địa điểm {{ $place->name }} — {{ $loop->iteration }}" loading="lazy"></a>@endforeach</div>
    @else<p class="cp-admin-help">Đề xuất không kèm ảnh.</p>@endif
</section>
<section class="cp-admin-card"><h2>Kết quả kiểm duyệt</h2>
    @if ($place->status === 'pending')<p>Đang chờ admin kiểm tra thông tin và vị trí. Địa điểm chưa xuất hiện trên trang tra cứu.</p>
    @elseif ($place->status === 'rejected')<p><strong>Lý do từ chối:</strong></p><p class="cp-preserve-lines">{{ $place->rejection_reason }}</p><p>Bạn có thể gửi một đề xuất mới với thông tin đã bổ sung.</p>
    @else<p>Đề xuất đã được duyệt. {{ $place->is_public && $place->category->is_active ? 'Địa điểm đang hiển thị trên trang tra cứu.' : 'Địa điểm đang được giữ ẩn; admin có thể công khai sau.' }}</p>@endif
    @foreach ($place->moderationLogs as $review)<div class="cp-review-history"><strong>{{ $review->decision === 'approved' ? 'Đã duyệt' : 'Đã từ chối' }}</strong> · {{ $review->created_at->format('d/m/Y H:i') }}@if ($review->reason)<p class="cp-preserve-lines">{{ $review->reason }}</p>@endif</div>@endforeach
</section>
