@extends('admin.layouts.app')
@section('title', 'My profile')
@section('content')
<x-admin.page-header title="My profile" eyebrow="Account" />
<section class="admin-card profile-card">
    @if(session('status'))<p role="status" class="profile-alert">{{ session('status') }}</p>@endif
    @if($errors->any())<div role="alert" class="profile-alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('admin.profile.update') }}" class="admin-form profile-form">
        @csrf @method('PATCH')
        <div><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $administrator->name) }}" autocomplete="name" maxlength="255" required></div>
        <div><label for="email">Email address</label><input type="email" id="email" name="email" value="{{ old('email', $administrator->email) }}" autocomplete="email" maxlength="254" required></div>
        <div><label for="current_password">Current password (required for email or password changes)</label><input type="password" id="current_password" name="current_password" autocomplete="current-password"></div>
        <div><label for="password">New password (optional)</label><input type="password" id="password" name="password" autocomplete="new-password"></div>
        <div><label for="password_confirmation">Confirm new password</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"></div>
        <x-admin.form-actions label="Save changes" />
    </form>
</section>
@endsection
