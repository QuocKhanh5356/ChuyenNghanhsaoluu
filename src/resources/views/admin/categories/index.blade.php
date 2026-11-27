@extends('admin.layout')
@section('title', 'Dịch vụ | StartMap')
@section('admin-title', 'Dịch vụ')
@section('hide-admin-heading', '1')
@section('admin-content')
@include('admin.categories.list', ['serviceCategories' => $categories, 'placeCategories' => $categoryOptions, 'listRoute' => 'admin.categories.index', 'queryField' => 'place_q'])
@endsection
