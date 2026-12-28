@extends('admin.layouts.app')
@section('title','Drinks order')
@section('content')
<x-admin.page-header :title="($record ? 'Edit' : 'Add').' drinks order'" :actions="[['label' => 'Cancel', 'href' => route('admin.drinks-orders.index')]]" />
<section class="admin-card profile-card">@include('admin.partials.alerts')<form method="POST" class="profile-form" action="{{ $record ? route('admin.drinks-orders.update',$record->id) : route('admin.drinks-orders.store') }}">@csrf @if($record) @method('PUT') @endif
<label>Customer<select name="user_id" required>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('user_id',$record?->user_id)==$customer->id)>{{ $customer->name }}</option>@endforeach</select></label><label>Event date<input name="event_date" data-drinks-date type="date" required value="{{ old('event_date',$record ? \Carbon\Carbon::createFromTimestamp($record->event_date,config('legacy.timezone'))->format('Y-m-d') : '') }}"></label>
@foreach(['company_name'=>'Company name','booking_contact'=>'Booking contact','contact_email'=>'Contact email','contact_mobile'=>'Contact mobile','total_guests'=>'Total guests'] as $field=>$label)<label>{{ $label }}<input name="{{ $field }}" value="{{ old($field,$record?->$field) }}" @required($field!=='company_name')></label>@endforeach
<p>Choose the catalogue for the event date. Item prices can be adjusted by an administrator.</p>
@php($saved=collect(old('items',$record?->details('order_details') ?? []))->keyBy(fn($item)=>$item['section'].'|'.$item['name']))
@php($index=0)
<div class="table-scroll"><table class="admin-table"><thead><tr><th>Item</th><th>Price (£)</th><th>Units</th></tr></thead><tbody>
@foreach(config('admin_drinks') as $type=>$sections)@foreach($sections as $section=>$items)<tr data-drinks-catalogue="{{ $type }}"><th colspan="3">{{ ucfirst($type) }} · {{ $section }}</th></tr>@foreach($items as $item)
@php($existing=$saved->get($section.'|'.$item[0]))
<tr data-drinks-catalogue="{{ $type }}"><td>{{ $item[0] }}<br><small>{{ $item[1] }}</small><input type="hidden" name="items[{{ $index }}][section]" value="{{ $section }}"><input type="hidden" name="items[{{ $index }}][name]" value="{{ $item[0] }}"><input type="hidden" name="items[{{ $index }}][description]" value="{{ $item[1] }}"></td><td><input aria-label="Price {{ $item[0] }}" name="items[{{ $index }}][price]" type="number" min="0" step="0.01" value="{{ $existing['price'] ?? $item[2] }}"></td><td><input aria-label="Units {{ $item[0] }}" name="items[{{ $index }}][units]" type="number" min="0" value="{{ $existing['units'] ?? 0 }}"></td></tr>@php($index++)
@endforeach @endforeach @endforeach</tbody></table></div><x-admin.form-actions label="Save drinks order and PDF" /></form></section>
@if($record)<section class="admin-card"><h2>Customer confirmation</h2><form class="admin-action-form" method="POST" action="{{ route('admin.drinks-orders.email',$record->id) }}" data-confirm="Queue the drinks confirmation email?">@csrf<button type="submit" class="admin-action admin-action-primary">Send confirmation email</button></form></section>@endif
@endsection
