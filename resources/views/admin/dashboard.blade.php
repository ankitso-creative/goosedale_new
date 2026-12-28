@extends('admin.layouts.app')
@section('content')
<div class="page-heading"><p class="eyebrow">Goosedale administration</p><h1>Dashboard</h1></div>
<section class="admin-card" aria-labelledby="workspace-title">
    <div class="workspace-mark" aria-hidden="true">G</div>
    <h2 id="workspace-title">Your workspace</h2>
    <p>You’re signed in to Goosedale administration.</p>
    <div class="account-details"><span>Signed in as</span><strong>{{ $administrator->name }}</strong><span>{{ $administrator->email }}</span></div>
</section>
@endsection
