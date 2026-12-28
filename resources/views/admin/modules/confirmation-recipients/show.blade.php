@extends('admin.layouts.app')
@section('title', 'Confirmation recipients')
@section('content')
<x-admin.page-header :title="'Confirmation recipients'" :actions="[['label' => 'Back', 'href' => route('admin.confirmation-recipients.index')]]" />
<section class="admin-card profile-card"><h2>Email address</h2><p class="content-preview">{{ $record->email }}</p></section>
@endsection
