@extends('admin.layouts.app')
@section('title','Customer details')
@section('content')
<x-admin.page-header :title="$record ? 'Edit customer' : 'Add customer'" :actions="[['label' => 'Cancel', 'href' => route('admin.customers.index')]]" />
<section class="admin-card profile-card">@include('admin.partials.alerts')<form class="admin-form profile-form" method="POST" action="{{ $record ? route('admin.customers.update',$record->id) : route('admin.customers.store') }}">@csrf @if($record) @method('PUT') @endif
@foreach(['first_name'=>'First name','last_name'=>'Last name','email'=>'Email address','phone'=>'Phone','address'=>'Address','address_two'=>'Address line two','post_code'=>'Postcode','city'=>'City','state'=>'State','country'=>'Country','mobile'=>'Mobile'] as $field=>$label)
<div><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" value="{{ old($field,$field === 'address' ? $record?->address_one : $record?->{$field}) }}" @required(in_array($field,['first_name','last_name','email','phone','address','post_code'],true)) maxlength="{{ in_array($field,['address','address_two'],true) ? 10000 : 255 }}"></div>
@endforeach
<div><label for="password">{{ $record ? 'Replacement password (optional)' : 'Password' }}</label><input type="password" id="password" name="password" autocomplete="new-password" @required(!$record) maxlength="72"></div>
<x-admin.form-actions label="Save customer" />
</form></section>
@endsection
