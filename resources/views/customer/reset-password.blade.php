<x-layout title="Reset password">
<section class="mx-auto max-w-md rounded-xl border border-stone-200 bg-white p-8">
<h1 class="mb-6 text-3xl font-semibold">Reset password</h1>
<form method="POST" action="{{ route('customer.password.update') }}" class="space-y-5">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<div><label for="email" class="mb-2 block">Email address</label><input type="email" id="email" name="email" required autocomplete="username" value="{{ old('email',$email) }}" class="w-full rounded border p-3"></div>
<div><label for="password" class="mb-2 block">New password</label><input type="password" id="password" name="password" required autocomplete="new-password" maxlength="72" class="w-full rounded border p-3"></div>
<div><label for="password_confirmation" class="mb-2 block">Confirm new password</label><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" maxlength="72" class="w-full rounded border p-3"></div>
<button class="w-full rounded bg-emerald-950 p-3 text-white" type="submit">Reset password</button>
</form></section>
</x-layout>
