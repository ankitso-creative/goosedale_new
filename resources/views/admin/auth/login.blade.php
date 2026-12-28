@extends('admin.layouts.auth')
@section('content')
<form method="POST" action="{{ route('admin.login.store') }}" class="admin-form">
    @csrf
    <div>
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" autocomplete="username" required autofocus value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email')<p class="field-error" id="email-error" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password">Password</label>
        <div class="password-field">
            <input id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-pressed="false" hidden>Show</button>
        </div>
        @error('password')<p class="field-error" id="password-error" role="alert">{{ $message }}</p>@enderror
    </div>
    <button class="admin-button" type="submit">Log in</button>
</form>
@endsection
