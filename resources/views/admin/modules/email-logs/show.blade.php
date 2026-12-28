@extends('admin.layouts.app')
@section('title','Email content')
@section('content')
<x-admin.page-header :title="$record->subject" :actions="[['label' => 'Back to email logs', 'href' => route('admin.email-logs.index')]]" />
<section class="admin-card profile-card"><p>To: {{ $record->email_to }}</p><p class="content-preview">{{ $record->description }}</p></section>
@endsection
