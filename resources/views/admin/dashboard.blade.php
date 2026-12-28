@extends('admin.layouts.app')
@section('content-class', 'admin-module dashboard-overview')
@section('content')
<x-admin.page-header title="Dashboard" eyebrow="Goosedale administration" />
<div class="dashboard-summary">
@foreach(['users'=>'Active customers','orders'=>'Orders','events'=>'Event dates','deposit'=>'Deposit payments','pending'=>'Pending payments','total'=>'Total amount','discount'=>'Discounts'] as $key=>$label)
<section class="admin-card"><p>{{ $label }}</p><h2>{{ in_array($key,['users','orders','events'],true) ? $totals[$key] : '£'.number_format($totals[$key],2) }}</h2></section>
@endforeach
</div>
<form class="admin-report-form" method="GET" action="{{ route('admin.dashboard.financial-report') }}"><label>Report year<input name="year" type="number" min="1970" max="2037" value="{{ now(config('legacy.timezone'))->year }}" required></label><button class="admin-action admin-action-primary" type="submit">Download financial report</button></form>
<section class="admin-card" aria-labelledby="workspace-title">
    <div class="workspace-mark" aria-hidden="true">G</div>
    <h2 id="workspace-title">Your workspace</h2>
    <p>You’re signed in to Goosedale administration.</p>
    <div class="account-details"><span>Signed in as</span><strong>{{ $administrator->name }}</strong><span>{{ $administrator->email }}</span></div>
</section>
@endsection
