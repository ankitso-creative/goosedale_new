@extends('admin.layouts.app')
@section('title', 'Pages')
@section('content')
<x-admin.page-header :title="'Pages'" :actions="[['label' => 'Back', 'href' => route('admin.pages.index')]]" />
<section class="admin-card profile-card"><h2>Title</h2><p class="content-preview">{{ $record->title }}</p>
<h2>Preview</h2>@include('admin.components.content-preview')
<details><summary>HTML source</summary><p class="content-preview">{{ $record->description }}</p></details></section>
@endsection
