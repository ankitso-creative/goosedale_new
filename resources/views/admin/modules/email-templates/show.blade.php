@extends('admin.layouts.app')
@section('title', 'Email templates')
@section('content')
<x-admin.page-header :title="'Email templates'" :actions="[['label' => 'Back', 'href' => route('admin.email-templates.index')]]" />
<section class="admin-card profile-card"><h2>Title</h2><p class="content-preview">{{ $record->title }}</p>
<h2>Subject</h2><p class="content-preview">{{ $record->subject }}</p>
<h2>Preview</h2>@include('admin.components.content-preview')
<details><summary>HTML source</summary><p class="content-preview">{{ $record->description }}</p></details>
<h2>Who receives it</h2><p class="content-preview">{{ $record->who_receive }}</p>
<h2>When it is received</h2><p class="content-preview">{{ $record->other }}</p></section>
@endsection
