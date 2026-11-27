@extends('proposals.layout')
@section('title', 'Chi tiết đề xuất | StartMap')
@section('proposal-title', 'Chi tiết đề xuất')
@section('proposal-description', 'Thông tin bạn đã gửi và kết quả xử lý của admin.')
@section('proposal-content')
@include('proposals.partials.details')
<a class="cp-admin-btn" href="{{ route('proposals.create') }}">Gửi địa điểm mới</a>
@endsection
